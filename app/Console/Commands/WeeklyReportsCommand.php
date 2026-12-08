<?php

namespace App\Console\Commands;

use App\Domain\Reporting\ProgressReportService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** Generates the weekly report of the last finished week for every user with activity (idempotent). */
class WeeklyReportsCommand extends Command
{
    protected $signature = 'reports:weekly {--user= : Only this user id} {--week= : Any date inside the week (Y-m-d), user timezone} {--no-ai : Skip the AI narrative}';

    protected $description = 'Genera los informes semanales de progreso';

    public function handle(ProgressReportService $reports): int
    {
        $query = User::query()->whereHas('attempts')->when($this->option('user'), fn ($q, $id) => $q->whereKey($id));
        $created = 0;
        $skipped = 0;

        $query->each(function (User $user) use ($reports, &$created, &$skipped) {
            $week = $this->option('week')
                ? CarbonImmutable::parse((string) $this->option('week'), $user->timezone())->startOfWeek()
                : $reports->lastCompletedWeek($user);
            $report = $reports->generateWeekly($user, $week, ! $this->option('no-ai'));
            $report ? $created++ : $skipped++;
        });

        $this->info("Informes generados: {$created}. Usuarios sin actividad esa semana: {$skipped}.");

        return self::SUCCESS;
    }
}
