<?php

namespace App\Console\Commands;

use App\Domain\Assessment\AssessmentBuilder;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('assessments:build {email : User whose personal form is built} {kind=weekly : weekly, day30, day60 or day90}')]
#[Description('Pre-builds a personal assessment form (weekly review or monthly parallel form). Existing forms are never modified.')]
class BuildAssessmentsCommand extends Command
{
    public function handle(AssessmentBuilder $builder): int
    {
        $user = User::where('email', strtolower((string) $this->argument('email')))->first();
        if (! $user) {
            $this->error('Usuario no encontrado.');

            return self::FAILURE;
        }
        $kind = (string) $this->argument('kind');
        $assessment = $kind === 'weekly' ? $builder->weekly($user) : $builder->monthly($user, $kind);
        if (! $assessment) {
            $this->warn('No hay ejercicios nuevos suficientes para construir la evaluación.');

            return self::FAILURE;
        }
        $items = $assessment->sections()->withCount('items')->get()->sum('items_count');
        $this->line("{$assessment->code}: {$assessment->sections()->count()} secciones, {$items} ítems");

        return self::SUCCESS;
    }
}
