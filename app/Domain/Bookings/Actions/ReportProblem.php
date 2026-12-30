<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\BookingIssue;
use App\Domain\Bookings\Notifications\ProblemReported;
use App\Domain\Payments\Support\Staff;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Notification;

final class ReportProblem
{
    public function __invoke(Booking $booking, User $customer, string $description): BookingIssue
    {
        if ($booking->customer_id !== $customer->id || ! $booking->canReportProblem()) {
            throw new DomainException('Problems can be reported within '.config('bookings.problem_window_hours').' hours of the job finishing.');
        }

        $booking->loadMissing('business.owners');
        $issue = $booking->issues()->create(['raised_by' => $customer->id, 'description' => trim($description), 'status' => 'open']);

        Notification::send($booking->business->owners, new ProblemReported($issue));
        Staff::alert("Problem reported on {$booking->reference}", [
            "{$booking->business->name}, ".$booking->starts_at->setTimezone(config('app.display_timezone'))->format('D j M H:i').'.',
            "The customer said: {$issue->description}",
            'The detailer\'s payout is on hold until you resolve it in the admin panel.',
        ]);

        return $issue;
    }
}
