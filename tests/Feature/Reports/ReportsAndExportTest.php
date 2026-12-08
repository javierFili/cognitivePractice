<?php

use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\Export\UserDataExporter;
use App\Domain\Reporting\ProgressReportService;
use App\Domain\Training\SessionService;
use App\Models\AuditLog;
use App\Models\ProgressReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeAIProvider;

beforeEach(fn () => seedContent(['mathematics/math.arithmetic.json', 'cognitive/logic.propositions.json'], procedural: false));

/** Answers $correct items right and the rest wrong (an empty response), then completes the session. */
function practiseSession(User $user, int $correct = 2, int $wrong = 1): void
{
    $service = app(SessionService::class);
    $session = $service->start($user, 15);
    for ($i = 0; $i < $correct + $wrong; $i++) {
        $item = $service->currentItem($session->fresh());
        if (! $item) {
            break;
        }
        $service->present($session, $item);
        if ($i < $correct) {
            $service->answer($user, $session, $item, (string) Str::uuid(), correctResponseFor($item->exercise));
        } else {
            $service->skip($user, $session, $item);
        }
    }
    $service->complete($user, $session->fresh(), 'Reflexión de prueba');
}

it('does not create a report for a week without activity', function () {
    $user = learner();
    $report = app(ProgressReportService::class)->generateWeekly($user, CarbonImmutable::now($user->timezone())->startOfWeek(), false);

    expect($report)->toBeNull()->and(ProgressReport::count())->toBe(0);
});

it('builds the weekly report from real attempts and is idempotent', function () {
    $user = learner();
    practiseSession($user, correct: 3, wrong: 0);
    $service = app(ProgressReportService::class);
    $week = CarbonImmutable::now($user->timezone())->startOfWeek();

    $report = $service->generateWeekly($user, $week, false);
    $again = $service->generateWeekly($user, $week, false);

    expect($report)->not->toBeNull()
        ->and($again->id)->toBe($report->id)
        ->and(ProgressReport::where('user_id', $user->id)->count())->toBe(1)
        ->and($report->data['attempts'])->toBe(3)
        ->and($report->data['correct'])->toBe(3)
        ->and($report->data['accuracy'])->toEqual(1.0)
        ->and($report->data['sessions_completed'])->toBe(1)
        ->and($report->data['active_days'])->toBe(1)
        ->and($report->data['previous']['attempts'])->toBe(0)
        ->and($report->data['skill_changes'])->not->toBeEmpty()
        ->and($report->narrative)->toBeNull();
});

it('adds an AI narrative using only aggregate metrics when AI is available', function () {
    config(['ai.enabled' => true]);
    $fake = new FakeAIProvider(['Buena semana: 2 de 2 correctas.']);
    app()->instance(AIProviderInterface::class, $fake);
    $user = learner(['ai_enabled' => true]);
    practiseSession($user, correct: 2, wrong: 0);

    $report = app(ProgressReportService::class)->generateWeekly($user, CarbonImmutable::now($user->timezone())->startOfWeek());

    $sent = json_encode($fake->requests[0]->messages);
    expect($report->narrative)->toBe('Buena semana: 2 de 2 correctas.')
        ->and($report->ai_interaction_id)->not->toBeNull()
        ->and($sent)->not->toContain($user->email)->not->toContain($user->name);
});

it('generates reports from the command and skips users without activity in that week', function () {
    $active = learner();
    practiseSession($active, correct: 1, wrong: 1);
    learner();

    $this->artisan('reports:weekly', ['--week' => now()->toDateString(), '--no-ai' => true])
        ->expectsOutputToContain('Informes generados: 1')
        ->assertSuccessful();

    expect(ProgressReport::where('user_id', $active->id)->count())->toBe(1);
});

it('lists and shows own reports over HTTP and hides other users\' reports', function () {
    $user = learner();
    practiseSession($user);

    $this->actingAs($user)->post(route('reports.store'), ['week' => now()->toDateString()])->assertRedirect();
    $report = ProgressReport::where('user_id', $user->id)->firstOrFail();

    $this->get(route('reports.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('reports/Index')->has('reports', 1));
    $this->get(route('reports.show', $report->uuid))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('reports/Show')->where('report.data.attempts', $report->data['attempts']));

    $this->actingAs(learner())->get(route('reports.show', $report->uuid))->assertNotFound();
});

it('rejects future weeks and explains empty weeks when generating on demand', function () {
    $user = learner();
    $this->actingAs($user)->post(route('reports.store'), ['week' => now()->addWeeks(2)->toDateString()])->assertStatus(422);
    $this->post(route('reports.store'), ['week' => now()->toDateString()])->assertRedirect();
    expect(ProgressReport::count())->toBe(0);
});

it('exports all personal data as JSON without secrets or other users\' data', function () {
    $user = learner();
    practiseSession($user, correct: 2, wrong: 0);
    $other = learner();
    practiseSession($other, correct: 1, wrong: 0);

    $response = $this->actingAs($user)->get(route('export.json'))->assertOk();
    $response->assertHeader('Content-Disposition');
    $data = $response->json();
    $raw = $response->getContent();

    expect($data['format'])->toBe('cognitive-x-export')
        ->and($data['account']['email'])->toBe($user->email)
        ->and($data['attempts'])->toHaveCount(2)
        ->and($data['sessions'])->toHaveCount(1)
        ->and($data['skill_states'])->not->toBeEmpty()
        ->and($data)->toHaveKeys(['topic_states', 'self_classifications', 'notebook', 'lesson_views'])
        ->and($data['attempts'][0])->toHaveKeys(['error_category', 'item_mode', 'notes_used'])
        ->and($raw)->not->toContain('password')->not->toContain('two_factor')->not->toContain('device_key_hash')
        ->not->toContain('remember_token')->not->toContain($other->email);
    expect(AuditLog::where('user_id', $user->id)->where('action', 'data.exported')->count())->toBe(1);
});

it('exports attempts as CSV with one row per attempt', function () {
    $user = learner();
    practiseSession($user, correct: 2, wrong: 0);

    $response = $this->actingAs($user)->get(route('export.csv'))->assertOk();
    $lines = array_values(array_filter(explode("\n", trim(str_replace("\xEF\xBB\xBF", '', $response->streamedContent())))));

    expect(str_getcsv($lines[0], escape: ''))->toBe(UserDataExporter::CSV_COLUMNS)
        ->and($lines)->toHaveCount(3);
});

it('neutralises spreadsheet formulas in CSV cells', function () {
    expect(UserDataExporter::csvCell('=HYPERLINK("x")'))->toBe('\'=HYPERLINK("x")')
        ->and(UserDataExporter::csvCell('-2+3'))->toBe("'-2+3")
        ->and(UserDataExporter::csvCell(true))->toBe('1')
        ->and(UserDataExporter::csvCell(null))->toBe('')
        ->and(UserDataExporter::csvCell(['a' => 1]))->toBe('{"a":1}');
});

it('requires authentication for exports and reports', function () {
    $this->get(route('export.json'))->assertRedirect(route('login'));
    $this->get(route('reports.index'))->assertRedirect(route('login'));
});
