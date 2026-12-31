<?php

namespace App\Filament\Auth;

use App\Support\Sms\PhoneNumber;
use Closure;
use Filament\Forms\Components\TextInput;

/** The mobile number texts go to, on the portals' sign-up and profile pages. */
final class MobileField
{
    public static function make(string $hint): TextInput
    {
        return TextInput::make('phone')
            ->label('Mobile number')
            ->tel()
            ->placeholder('07700 900123')
            ->helperText($hint)
            ->maxLength(30)
            ->rule(fn () => function (string $attribute, mixed $value, Closure $fail) {
                if (filled($value) && PhoneNumber::ukMobile($value) === null) {
                    $fail('Enter a UK mobile number, like 07700 900123.');
                }
            });
    }
}
