<?php

use Anthropic\Client;
use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Data\AIRequest;
use App\Domain\AI\Exceptions\AIException;
use App\Domain\AI\Providers\AnthropicProvider;
use App\Domain\AI\Providers\NullProvider;
use App\Domain\AI\Providers\OpenAICompatibleProvider;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

function aiRequest(): AIRequest
{
    return new AIRequest('Sistema', [['role' => 'user', 'content' => 'Hola']], 'chat', 100);
}

it('maps an OpenAI chat-completions response and sends the key only server-side', function () {
    Http::fake(['api.openai.com/*' => Http::response([
        'id' => 'chatcmpl-1', 'model' => 'gpt-4o-mini-2024-07-18',
        'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => '¡Hola!'], 'finish_reason' => 'stop']],
        'usage' => ['prompt_tokens' => 12, 'completion_tokens' => 3, 'total_tokens' => 15],
    ])]);
    $provider = new OpenAICompatibleProvider('openai', ['api_key' => 'sk-test', 'base_url' => 'https://api.openai.com/v1', 'model' => 'gpt-4o-mini']);

    $r = $provider->complete(aiRequest());

    expect($r->text)->toBe('¡Hola!')->and($r->inputTokens)->toBe(12)->and($r->outputTokens)->toBe(3)->and($r->provider)->toBe('openai');
    Http::assertSent(fn ($req) => $req->url() === 'https://api.openai.com/v1/chat/completions'
        && $req->hasHeader('Authorization', 'Bearer sk-test')
        && $req['messages'][0] === ['role' => 'system', 'content' => 'Sistema']
        && $req['max_tokens'] === 100);
});

it('maps a DeepSeek response from its own base URL', function () {
    Http::fake(['api.deepseek.com/*' => Http::response([
        'model' => 'deepseek-chat',
        'choices' => [['message' => ['role' => 'assistant', 'content' => 'Respuesta'], 'finish_reason' => 'stop']],
        'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 5],
    ])]);
    $r = (new OpenAICompatibleProvider('deepseek', ['api_key' => 'k', 'base_url' => 'https://api.deepseek.com', 'model' => 'deepseek-chat']))->complete(aiRequest());
    expect($r->text)->toBe('Respuesta')->and($r->model)->toBe('deepseek-chat');
    Http::assertSent(fn ($req) => $req->url() === 'https://api.deepseek.com/chat/completions');
});

it('turns HTTP failures into safe AI exceptions without leaking provider details', function (int $status, string $code) {
    Http::fake(['*' => Http::response(['error' => ['message' => 'secret internal detail']], $status)]);
    $provider = new OpenAICompatibleProvider('openai', ['api_key' => 'k', 'base_url' => 'https://api.openai.com/v1', 'model' => 'gpt-4o-mini']);
    try {
        $provider->complete(aiRequest());
        $this->fail('Expected exception');
    } catch (AIException $e) {
        expect($e->errorCode)->toBe($code)->and($e->getMessage())->not->toContain('secret');
    }
})->with([[429, 'rate_limited'], [401, 'http_401'], [402, 'http_402'], [500, 'http_500']]);

it('flags content-filter refusals as refused with no text', function () {
    Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'parcial'], 'finish_reason' => 'content_filter']], 'usage' => []])]);
    $r = (new OpenAICompatibleProvider('openai', ['api_key' => 'k', 'base_url' => 'https://api.openai.com/v1', 'model' => 'm']))->complete(aiRequest());
    expect($r->refused)->toBeTrue()->and($r->text)->toBe('');
});

it('reports not configured without keys (no simulated answers)', function () {
    expect((new NullProvider)->isConfigured())->toBeFalse()
        ->and((new AnthropicProvider(['api_key' => null, 'model' => 'claude-opus-5-5']))->isConfigured())->toBeFalse()
        ->and(fn () => (new AnthropicProvider(['api_key' => null, 'model' => 'claude-opus-5-5']))->complete(aiRequest()))->toThrow(AIException::class)
        ->and(fn () => (new NullProvider)->complete(aiRequest()))->toThrow(AIException::class);
});

it('resolves the configured provider from the container', function () {
    config(['ai.provider' => 'deepseek']);
    app()->forgetInstance(AIProviderInterface::class);
    expect(app(AIProviderInterface::class)->name())->toBe('deepseek');
});

it('calls Claude through the official SDK with fallbacks and effort, and maps usage and refusals', function () {
    $captured = [];
    $transport = new class($captured) implements ClientInterface
    {
        public array $bodies = [];

        public array $responses = [];

        public function __construct(public array &$captured) {}

        public function sendRequest(RequestInterface $request): ResponseInterface
        {
            $this->captured[] = ['uri' => (string) $request->getUri(), 'beta' => $request->getHeaderLine('anthropic-beta'), 'key' => $request->getHeaderLine('x-api-key').' '.$request->getHeaderLine('authorization'), 'body' => json_decode((string) $request->getBody(), true)];

            return new Response(200, ['Content-Type' => 'application/json'], json_encode(array_shift($this->responses)));
        }
    };
    $transport->responses = [
        ['id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5',
            'content' => [['type' => 'thinking', 'thinking' => '', 'signature' => 'sig'], ['type' => 'text', 'text' => 'Piensa en la contrapositiva.']],
            'stop_reason' => 'end_turn', 'stop_sequence' => null, 'usage' => ['input_tokens' => 50, 'output_tokens' => 20]],
        ['id' => 'msg_2', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-opus-5-5', 'content' => [],
            'stop_reason' => 'refusal', 'stop_sequence' => null, 'usage' => ['input_tokens' => 10, 'output_tokens' => 0]],
    ];
    $provider = new AnthropicProvider(
        ['api_key' => 'sk-ant-test', 'model' => 'claude-opus-5-5', 'effort' => 'low', 'fallbacks' => true, 'fallbacks_beta' => 'server-side-fallback-2026-07-01'],
        fn () => new Client(apiKey: 'sk-ant-test', requestOptions: ['transporter' => $transport, 'maxRetries' => 0]),
    );

    $ok = $provider->complete(aiRequest());
    $refused = $provider->complete(aiRequest());

    expect($ok->text)->toBe('Piensa en la contrapositiva.')
        ->and($ok->inputTokens)->toBe(50)->and($ok->outputTokens)->toBe(20)->and($ok->refused)->toBeFalse()
        ->and($refused->refused)->toBeTrue()->and($refused->text)->toBe('');

    $sent = $transport->captured[0];
    expect($sent['uri'])->toContain('/v1/messages')
        ->and($sent['beta'])->toContain('server-side-fallback-2026-07-01')
        ->and($sent['key'])->toContain('sk-ant-test')
        ->and($sent['body']['fallbacks'])->toBe('default')
        ->and($sent['body']['output_config'])->toBe(['effort' => 'low'])
        ->and($sent['body']['system'])->toBe('Sistema')
        ->and($sent['body']['max_tokens'])->toBe(100);
});
