<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Models\BookingIssue;
use App\Domain\Bookings\Notifications\IssueResolved;
use App\Domain\Payments\Actions\RefundPayment;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Staff settle a reported problem, with an optional refund. The payout then goes ahead on the next run. */
final class ResolveIssue
{
    public function __construct(private RefundPayment $refund) {}

    public function __invoke(BookingIssue $issue, User $staff, string $resolution, int $refundPence = 0): void
    {
        $issue->loadMissing(['booking.customer', 'booking.payment']);

        if (! $staff->isStaff() || ! $issue->isOpen()) {
            throw new DomainException('Only staff can resolve an open problem.');
        }

        DB::transaction(function () use ($issue, $staff, $resolution, $refundPence) {
            if ($refundPence > 0) {
                ($this->refund)($issue->booking, $refundPence, 'Problem report: '.$resolution, $staff);
            }

            $issue->update([
                'status' => 'resolved',
                'resolution' => $resolution,
                'refund_pence' => $refundPence,
                'resolved_by' => $staff->id,
                'resolved_at' => now(),
            ]);
        });

        $issue->booking->customer->notify(new IssueResolved($issue));
    }
}
