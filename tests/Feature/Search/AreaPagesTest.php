<?php

use App\Domain\Search\AreaPages;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    config(['seo.districts' => ['SW1A', 'SW4', 'E17']]);
    Http::fake([
        'api.postcodes.io/outcodes/SW1A' => Http::response(['status' => 200, 'result' => ['latitude' => 51.501, 'longitude' => -0.1416, 'admin_district' => ['Westminster']]]),
        'api.postcodes.io/outcodes/SW4' => Http::response(['status' => 200, 'result' => ['latitude' => 51.4618, 'longitude' => -0.1384, 'admin_district' => ['Lambeth']]]),
        'api.postcodes.io/outcodes/E17' => Http::response(['status' => 200, 'result' => ['latitude' => 51.95, 'longitude' => 0.45, 'admin_district' => ['Waltham Forest']]]),
    ]);
    $this->business = bookableBusiness();
});

it('lists the real detailers, prices and reviews for a district that has them', function () {
    $this->get('/car-valeting/sw1a')
        ->assertOk()
        ->assertSee('Car valeting in Westminster (SW1A)')
        ->assertSee($this->business->name)
        ->assertSee('from £60')
        ->assertSee('"@type":"ItemList"', false)
        ->assertDontSee('noindex');
});

it('keeps a district with no detailers out of search engines and offers the waitlist', function () {
    $this->get('/car-valeting/e17')
        ->assertOk()
        ->assertSee('No detailers cover E17 yet')
        ->assertSee('<meta name="robots" content="noindex">', false);
});

it("doesn't make pages for districts outside the list", function () {
    $this->get('/car-valeting/zz9')->assertNotFound();
});

it('publishes only districts with detailers in the sitemap', function () {
    app(AreaPages::class)->refresh();

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee(route('areas.show', 'sw1a'))
        ->assertDontSee(route('areas.show', 'e17'))
        ->assertSee(route('detailers.show', $this->business));
});

it('points crawlers at the sitemap and away from private pages', function () {
    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'))->assertSee('Disallow: /admin');
});
