<?php

use Illuminate\Support\Facades\DB;

it('answers the health check', function () {
    $this->get('/up')->assertOk();
});

it('has the Postgres extension that double-booking constraints rely on', function () {
    expect(DB::scalar("select count(*) from pg_extension where extname = 'btree_gist'"))->toBe(1);
});
