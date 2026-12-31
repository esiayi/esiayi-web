<?php

namespace App\Domain\Payments\Support;

use Illuminate\Database\Eloquent\Model;

final class IdempotencyKey
{
    /**
     * A key for one Stripe write about this record. Ids repeat after a database reset while Stripe remembers keys for
     * 24 hours, so the record's creation time goes in too: a reused key with new details would be refused.
     */
    public static function for(Model $model, string $purpose, string|int ...$parts): string
    {
        return implode('-', [$purpose, $model->getKey(), $model->created_at->getTimestamp(), ...$parts]);
    }
}
