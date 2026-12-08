<?php

use App\Domain\Training\SessionService;
use Illuminate\Support\Str;

it('sends security headers and a nonce-based CSP on web pages', function () {
    $response = $this->get(route('login'))->assertOk();

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $csp = $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'self'")->toContain("frame-ancestors 'none'")->toContain("object-src 'none'")
        ->and(preg_match("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $csp, $m))->toBe(1)
        ->and($response->getContent())->toContain('nonce="'.$m[1].'"');
});

it('only accepts known appearance cookie values', function () {
    $this->withUnencryptedCookie('appearance', "dark';alert(1);//")->get(route('login'))
        ->assertOk()->assertDontSee('alert(1)', false);
});

it('does not expose another user\'s data through any personal route', function () {
    seedContent(['mathematics/math.arithmetic.json'], procedural: false);
    $owner = learner();
    $session = app(SessionService::class)->start($owner, 15);
    $session->items()->each(function ($item) use ($owner, $session) {
        app(SessionService::class)->present($session, $item);
        app(SessionService::class)->answer($owner, $session, $item, (string) Str::uuid(), correctResponseFor($item->exercise));
    });
    $attempt = $owner->attempts()->firstOrFail();
    $intruder = learner();

    $this->actingAs($intruder);
    $this->postJson(route('ai.explain', $attempt->uuid))->assertNotFound();
    $this->post(route('training.sessions.complete', $session->uuid))->assertNotFound();
    $this->post(route('training.sessions.abandon', $session->uuid))->assertNotFound();
    expect($this->get(route('export.json'))->getContent())->not->toContain($attempt->uuid);
});
