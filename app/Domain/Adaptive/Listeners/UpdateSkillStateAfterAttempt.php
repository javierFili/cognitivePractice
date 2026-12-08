<?php

namespace App\Domain\Adaptive\Listeners;

use App\Domain\Adaptive\SkillStateService;
use App\Domain\Adaptive\TransferProbeService;
use App\Domain\Exercise\Events\AttemptGraded;

/** Runs synchronously inside the attempt transaction so state and history never diverge. */
class UpdateSkillStateAfterAttempt
{
    public function __construct(private readonly SkillStateService $states, private readonly TransferProbeService $probes) {}

    public function handle(AttemptGraded $event): void
    {
        $this->states->applyAttempt($event->attempt);
        $this->probes->afterAttempt($event->attempt);
    }
}
