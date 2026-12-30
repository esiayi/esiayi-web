<?php

namespace App\Filament\Partner\Pages\Auth;

use App\Domain\Accounts\Enums\UserRole;
use Filament\Auth\Pages\Register as BaseRegister;
use SensitiveParameter;

class Register extends BaseRegister
{
    protected function mutateFormDataBeforeRegister(#[SensitiveParameter] array $data): array
    {
        $data['role'] = UserRole::Detailer;

        return $data;
    }
}
