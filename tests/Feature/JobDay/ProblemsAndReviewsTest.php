<?php

use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Actions\ReportProblem;
use App\Domain\Bookings\Actions\ResolveIssue;
use App\Domain\Bookings\Notifications\IssueResolved;
use App\Domain\Bookings\Notifications\ProblemReported;
use App\Domain\Payments\Actions\PayDetailer;
use App\Domain\Payments\Notifications\StaffAlert;
use App\Domain\Reviews\Actions\LeaveReview;
use App\Domain\Search\FindDetailers;
use App\Filament\Resources\Issues\Pages\ListIssues;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    $this->staff = User::factory()->staff()->create();
    [$this->booking, $this->stripe] = paidBooking();
    $owner = $this->booking->business->owners()->first();
    atLondonTime('2027-03-02 10:00');
    app(JobProgress::class)->start($this->booking, $owner, ['job-photos/b.jpg']);
    atLondonTime('2027-03-02 13:00');
    app(JobProgress::class)->complete($this->booking, $owner, ['job-photos/a.jpg']);
    $this->booking->refresh();
});

it('holds the payout while a reported problem is open', function () {
    app(ReportProblem::class)($this->booking, $this->booking->customer, 'The wheels were not cleaned at all.');
    $this->travel(49)->hours();

    expect(PayDetailer::due()->pluck('id')->all())->toBe([]);
    Notification::assertSentTo($this->booking->business->owners, ProblemReported::class);
    Notification::assertSentTo($this->staff, StaffAlert::class);
});

it('pays the detailer less after staff refund part of a problem', function () {
    $issue = app(ReportProblem::class)($this->booking, $this->booking->customer, 'The wheels were not cleaned at all.');
    $this->travel(49)->hours();

    app(ResolveIssue::class)($issue, $this->staff, 'Sorry about the wheels. We have refunded £20.', 2000);
    app(PayDetailer::class)(PayDetailer::due()->sole());

    expect($issue->refresh()->status)->toBe('resolved')
        ->and($this->stripe->callsTo('createTransfer')[0]['params']['amount'])->toBe(3400); // 5100 x 4000 / 6000
    Notification::assertSentTo($this->booking->customer, IssueResolved::class);
});

it('lets staff resolve a problem from the admin panel', function () {
    $issue = app(ReportProblem::class)($this->booking, $this->booking->customer, 'The wheels were not cleaned at all.');
    actingAsStaff();

    Livewire::test(ListIssues::class)
        ->assertCanSeeTableRecords([$issue])
        ->callAction(TestAction::make('resolve')->table($issue), ['resolution' => 'Detailer will come back tomorrow.', 'refund_pence' => '0'])
        ->assertHasNoActionErrors();

    expect($issue->refresh()->status)->toBe('resolved');
});

it('only takes problem reports within 48 hours, one at a time', function () {
    app(ReportProblem::class)($this->booking, $this->booking->customer, 'First report about the job.');

    expect(fn () => app(ReportProblem::class)($this->booking, $this->booking->customer, 'Second report.'))->toThrow(DomainException::class);
    $this->travel(49)->hours();
    expect($this->booking->refresh()->canReportProblem())->toBeFalse();
});

it('takes one review per finished job and shows it on the detailer page and in search', function () {
    app(LeaveReview::class)($this->booking, $this->booking->customer, 5, 'Spotless, and on time.');

    expect(fn () => app(LeaveReview::class)($this->booking, $this->booking->customer, 1, 'Changed my mind'))->toThrow(DomainException::class);

    $this->get(route('detailers.show', $this->booking->business))
        ->assertSeeText('5.0 · 1 review')
        ->assertSeeText('Spotless, and on time.');

    $found = app(FindDetailers::class)(51.4965, -0.1447)->first();
    expect((float) $found->rating)->toBe(5.0)->and($found->review_count)->toBe(1);
});

it('does not take reviews before the job is done', function () {
    [$upcoming] = paidBooking();

    app(LeaveReview::class)($upcoming, $upcoming->customer, 5, 'Great');
})->throws(DomainException::class);

it('keeps hidden reviews off the public page', function () {
    $review = app(LeaveReview::class)($this->booking, $this->booking->customer, 1, 'Call me on 07700 900000');
    $review->update(['hidden_at' => now()]);

    $this->get(route('detailers.show', $this->booking->business))->assertDontSee('07700 900000')->assertSeeText('No reviews yet');
});

it('lets the customer review and report from the booking page', function () {
    $customer = $this->booking->customer;

    $this->actingAs($customer)->post(route('bookings.review', $this->booking), ['rating' => 4, 'comment' => 'Good job'])->assertRedirect();
    $this->actingAs($customer)->post(route('bookings.problem', $this->booking), ['description' => 'Missed the boot entirely.'])->assertRedirect();

    expect($this->booking->review->rating)->toBe(4)
        ->and($this->booking->issues()->sole()->description)->toBe('Missed the boot entirely.');
});
