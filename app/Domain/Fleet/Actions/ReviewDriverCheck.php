<?php

namespace App\Domain\Fleet\Actions;

use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Domain\Fleet\Models\DriverCheck;
use App\Domain\Fleet\Notifications\DriverCheckDecided;
use App\Models\User;
use DomainException;

/** Staff decide a driver check against the insurer's rules in config('fleet.driver_rules'). */
final class ReviewDriverCheck
{
    public function approve(DriverCheck $check, User $staff): void
    {
        $this->guard($check, $staff);

        if ($check->ageOn(now()) < config('fleet.driver_rules.min_age')) {
            throw new DomainException('The driver is under '.config('fleet.driver_rules.min_age').', so the insurance doesn\'t cover them.');
        }

        $check->update([
            'status' => DriverCheckStatus::Approved,
            'approved_until' => today()->addMonths(config('fleet.driver_check_valid_months')),
            'reviewed_by' => $staff->id,
            'reviewed_at' => now(),
        ]);
        $check->user->notify(new DriverCheckDecided($check));
    }

    public function reject(DriverCheck $check, User $staff, string $reason): void
    {
        $this->guard($check, $staff);

        $check->update([
            'status' => DriverCheckStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_by' => $staff->id,
            'reviewed_at' => now(),
        ]);
        $check->user->notify(new DriverCheckDecided($check));
    }

    private function guard(DriverCheck $check, User $staff): void
    {
        if (! $staff->isStaff() || $check->status !== DriverCheckStatus::Pending) {
            throw new DomainException('Only staff can decide a driver check that is waiting.');
        }
    }
}
