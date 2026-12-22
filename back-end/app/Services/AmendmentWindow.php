<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Saved entries may be amended by the person or office that works on them for
 * 3 working days after the entry. After that the entry is locked, and a later
 * amendment is sent to the Chairman for approval. The Chairman is not limited
 * by this window.
 *
 * Working days are Monday to Friday.
 */
class AmendmentWindow
{
    public const WORKING_DAYS = 3;

    public function isExempt(?User $user): bool
    {
        return $user !== null && $user->hasRole('CHAIRMAN');
    }

    public function deadline(CarbonInterface|string $enteredAt): Carbon
    {
        $day = Carbon::parse($enteredAt)->startOfDay();
        $added = 0;

        while ($added < self::WORKING_DAYS) {
            $day->addDay();
            if (! $day->isWeekend()) {
                $added++;
            }
        }

        return $day->endOfDay();
    }

    public function isOpen(CarbonInterface|string|null $enteredAt, ?CarbonInterface $at = null): bool
    {
        if ($enteredAt === null) {
            return true;
        }

        return ($at ? Carbon::instance($at) : now())->lte($this->deadline($enteredAt));
    }

    public function canAmendDirectly(?User $user, CarbonInterface|string|null $enteredAt): bool
    {
        return $this->isExempt($user) || $this->isOpen($enteredAt);
    }
}
