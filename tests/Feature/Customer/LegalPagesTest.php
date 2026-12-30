<?php

dataset('legal pages', [
    'customer terms' => ['legal.terms', 'Customer terms'],
    'detailer terms' => ['legal.detailers', 'Detailer terms'],
    'privacy policy' => ['legal.privacy', 'Privacy policy'],
    'cookie policy' => ['legal.cookies', 'Cookie policy'],
    'courtesy car hire terms' => ['legal.hire', 'Courtesy car hire terms'],
]);

it('shows each legal page, marked as a draft until a solicitor signs it off', function (string $route, string $title) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee($title)
        ->assertSee('Draft for legal review. Not yet in force.');
})->with('legal pages');

it('drops the draft notice and highlights once the pages are final', function (string $route) {
    config(['legal.draft' => false, 'legal.company_name' => 'Esiayi Ltd', 'legal.effective_date' => '1 March 2027']);

    $this->get(route($route))
        ->assertOk()
        ->assertDontSee('Draft for legal review')
        ->assertDontSee('<mark', false)
        ->assertSee('1 March 2027');
})->with('legal pages');

it('quotes the same numbers the booking and payment code use', function () {
    config([
        'bookings.cancellation.full_refund_until_hours_before' => 36,
        'bookings.cancellation.late_refund_percent' => 40,
        'bookings.problem_window_hours' => 72,
        'payments.fee_percent' => 12.5,
        'fleet.deposit_pence' => 30000,
    ]);

    $this->get(route('legal.terms'))->assertSee('More than 36 hours before')->assertSee('we refund 40% of the price')->assertSee('within 72 hours');
    $this->get(route('legal.detailers'))->assertSee('is 12.5% of the price');
    $this->get(route('legal.hire'))->assertSee('is £300, held on your card');
});

it('links every legal page from the footer', function () {
    $page = $this->get('/')->assertOk();

    foreach (['legal.terms', 'legal.detailers', 'legal.privacy', 'legal.cookies', 'legal.hire'] as $route) {
        $page->assertSee(route($route), false);
    }
});
