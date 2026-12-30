<?php

namespace App\Domain\Accounts\Actions;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Accounts\Notifications\BusinessStatusChanged;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Notification;

/** ESIAYI staff approving, rejecting or suspending a detailer business. */
final class ChangeBusinessStatus
{
    public function __invoke(DetailerBusiness $business, BusinessStatus $to, User $staff, ?string $reason = null): void
    {
        if (! $staff->isStaff()) {
            throw new DomainException('Only ESIAYI staff can change a business status.');
        }

        if (! $business->status->canBecome($to)) {
            throw new DomainException("A {$business->status->value} business can't become {$to->value}.");
        }

        if ($to !== BusinessStatus::Approved && blank($reason)) {
            throw new DomainException('A reason is required.');
        }

        $business->update([
            'status' => $to,
            'status_reason' => $to === BusinessStatus::Approved ? null : $reason,
            'approved_at' => $to === BusinessStatus::Approved ? now() : $business->approved_at,
            'approved_by' => $to === BusinessStatus::Approved ? $staff->id : $business->approved_by,
        ]);

        Notification::send($business->owners, new BusinessStatusChanged($business));
    }
}
