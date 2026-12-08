<?php

use App\Http\Controllers\Admin\AiContentController;
use App\Http\Controllers\AI\TutorController;
use App\Http\Controllers\AI\UsageController;
use App\Http\Controllers\Learning\AssessmentController;
use App\Http\Controllers\Learning\DashboardController;
use App\Http\Controllers\Learning\EvaluationController;
use App\Http\Controllers\Learning\LibraryController;
use App\Http\Controllers\Learning\NotebookController;
use App\Http\Controllers\Learning\ProgramController;
use App\Http\Controllers\Learning\ProgressController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Settings\ExportController;
use App\Http\Controllers\Sync\SyncController;
use App\Http\Controllers\Training\SessionController;
use App\Http\Controllers\Training\TrainingController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('program', [ProgramController::class, 'show'])->name('program.show');
    Route::post('program', [ProgramController::class, 'store'])->name('program.store');
    Route::post('program/rebuild', [ProgramController::class, 'rebuild'])->name('program.rebuild');
    Route::post('program/days/{day}/reschedule', [ProgramController::class, 'reschedule'])->whereNumber('day')->name('program.days.reschedule');

    Route::get('train', [TrainingController::class, 'index'])->name('training.index');
    Route::get('train/history', [TrainingController::class, 'history'])->name('training.history');
    Route::middleware('throttle:training')->group(function () {
        Route::post('train/sessions', [TrainingController::class, 'store'])->name('training.sessions.store');
        Route::post('train/practice/{exercise}', [SessionController::class, 'practice'])->whereUuid('exercise')->name('training.practice');
        Route::post('train/practice-error/{attempt}', [SessionController::class, 'practiceError'])->whereUuid('attempt')->name('training.practice-error');
        Route::prefix('train/sessions/{session}')->whereUuid('session')->name('training.sessions.')->group(function () {
            Route::post('items/{item}/hint', [SessionController::class, 'hint'])->whereNumber('item')->name('hint');
            Route::post('items/{item}/reveal', [SessionController::class, 'reveal'])->whereNumber('item')->name('reveal');
            Route::post('items/{item}/plan', [SessionController::class, 'plan'])->whereNumber('item')->name('plan');
            Route::get('items/{item}/help', [SessionController::class, 'help'])->whereNumber('item')->name('help');
            Route::post('items/{item}/lesson', [SessionController::class, 'lesson'])->whereNumber('item')->name('lesson');
            Route::post('items/{item}/attempts', [SessionController::class, 'answer'])->whereNumber('item')->name('answer');
            Route::post('items/{item}/skip', [SessionController::class, 'skip'])->whereNumber('item')->name('skip');
            Route::post('pause', [SessionController::class, 'pause'])->name('pause');
            Route::post('resume', [SessionController::class, 'resume'])->name('resume');
            Route::post('complete', [SessionController::class, 'complete'])->name('complete');
            Route::post('abandon', [SessionController::class, 'abandon'])->name('abandon');
        });
    });
    Route::get('train/sessions/{session}', [SessionController::class, 'show'])->whereUuid('session')->name('training.sessions.show');

    Route::post('sync', [SyncController::class, 'store'])->middleware('throttle:sync')->name('sync.store');

    Route::get('library', [LibraryController::class, 'index'])->name('library.index');

    Route::get('notebook', [NotebookController::class, 'index'])->name('notebook.index');
    Route::post('notebook', [NotebookController::class, 'store'])->middleware('throttle:training')->name('notebook.store');
    Route::put('notebook/{entry}', [NotebookController::class, 'update'])->whereUuid('entry')->name('notebook.update');
    Route::delete('notebook/{entry}', [NotebookController::class, 'destroy'])->whereUuid('entry')->name('notebook.destroy');

    Route::get('progress', [ProgressController::class, 'index'])->name('progress.index');
    Route::get('progress/decisions', [ProgressController::class, 'decisions'])->name('progress.decisions');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('reports', [ReportController::class, 'store'])->middleware('throttle:exports')->name('reports.store');
    Route::get('reports/{report}', [ReportController::class, 'show'])->whereUuid('report')->name('reports.show');
    Route::post('reports/{report}/narrative', [ReportController::class, 'narrative'])->whereUuid('report')->middleware('throttle:ai')->name('reports.narrative');

    Route::get('settings/export', [ExportController::class, 'show'])->name('export.show');
    Route::middleware('throttle:exports')->group(function () {
        Route::get('settings/export/json', [ExportController::class, 'json'])->name('export.json');
        Route::get('settings/export/attempts.csv', [ExportController::class, 'csv'])->name('export.csv');
    });

    Route::get('assessments', [AssessmentController::class, 'index'])->name('assessments.index');
    Route::post('assessments/{code}/start', [AssessmentController::class, 'start'])->where('code', 'weekly|day30|day60|day90')->name('assessments.start');
    Route::get('assessments/attempts/{attempt}', [AssessmentController::class, 'show'])->whereUuid('attempt')->name('assessments.attempts.show');
    Route::middleware('throttle:training')->group(function () {
        Route::post('assessments/attempts/{attempt}/items/{item}/answer', [AssessmentController::class, 'answer'])->whereUuid('attempt')->whereNumber('item')->name('assessments.attempts.answer');
        Route::post('assessments/attempts/{attempt}/finish', [AssessmentController::class, 'finish'])->whereUuid('attempt')->name('assessments.attempts.finish');
    });

    // Cognitive Evaluation (docs/COGNITIVE_TEST_INTEGRATION.md).
    Route::get('evaluation', [EvaluationController::class, 'index'])->name('evaluation.index');
    Route::get('evaluation/compare', [EvaluationController::class, 'compare'])->name('evaluation.compare');
    Route::get('evaluation/{attempt}', [EvaluationController::class, 'show'])->whereUuid('attempt')->name('evaluation.show');
    Route::get('evaluation/{attempt}/run', [EvaluationController::class, 'run'])->whereUuid('attempt')->name('evaluation.run');
    Route::get('evaluation/{attempt}/review', [EvaluationController::class, 'review'])->whereUuid('attempt')->name('evaluation.review');
    Route::middleware('throttle:training')->group(function () {
        Route::post('evaluation', [EvaluationController::class, 'store'])->name('evaluation.store');
        Route::post('evaluation/{attempt}/state', [EvaluationController::class, 'state'])->whereUuid('attempt')->name('evaluation.state');
        Route::post('evaluation/{attempt}/finish', [EvaluationController::class, 'finish'])->whereUuid('attempt')->name('evaluation.finish');
        Route::post('evaluation/{attempt}/abandon', [EvaluationController::class, 'abandon'])->whereUuid('attempt')->name('evaluation.abandon');
    });
    Route::post('evaluation/import', [EvaluationController::class, 'import'])->middleware('throttle:exports')->name('evaluation.import');

    Route::get('tutor', [TutorController::class, 'index'])->name('tutor.index');
    Route::get('settings/ai-usage', UsageController::class)->name('ai-usage.show');
    Route::middleware('throttle:ai')->prefix('ai')->name('ai.')->group(function () {
        Route::post('chat', [TutorController::class, 'chat'])->name('chat');
        Route::post('analysis', [TutorController::class, 'analysis'])->name('analysis');
        Route::post('attempts/{attempt}/explain', [TutorController::class, 'explain'])->whereUuid('attempt')->name('explain');
        Route::post('sessions/{session}/items/{item}/hint', [TutorController::class, 'hint'])->whereUuid('session')->whereNumber('item')->name('hint');
        Route::post('sessions/{session}/items/{item}/reasoning', [TutorController::class, 'reasoning'])->whereUuid('session')->whereNumber('item')->name('reasoning');
        Route::post('attempts/{attempt}/methods', [TutorController::class, 'methods'])->whereUuid('attempt')->name('methods');
    });

    Route::prefix('admin/ai-content')->name('admin.ai-content.')->group(function () {
        Route::get('/', [AiContentController::class, 'index'])->name('index');
        Route::post('generate', [AiContentController::class, 'generate'])->middleware('throttle:ai')->name('generate');
        Route::post('{uuid}/approve', [AiContentController::class, 'approve'])->whereUuid('uuid')->name('approve');
        Route::post('{uuid}/reject', [AiContentController::class, 'reject'])->whereUuid('uuid')->name('reject');
    });
});

require __DIR__.'/settings.php';
