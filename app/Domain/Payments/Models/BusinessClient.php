<?php

namespace App\Domain\Payments\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['detailer_business_id', 'user_id', 'source'])]
class BusinessClient extends Model
{
    public const OWN = 'own';
}
