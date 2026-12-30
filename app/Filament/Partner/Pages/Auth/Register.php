<?php

namespace App\Filament\Partner\Pages\Auth;

use App\Domain\Accounts\Enums\UserRole;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\Checkbox;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use SensitiveParameter;

class Register extends BaseRegister
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getNameFormComponent(),
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
            Checkbox::make('terms')
                // Inline styles: Filament's compiled CSS has no underline utility.
                ->label(new HtmlString('I agree to the <a href="'.e(route('legal.detailers')).'" target="_blank" style="text-decoration: underline">detailer terms</a> and have read the <a href="'.e(route('legal.privacy')).'" target="_blank" style="text-decoration: underline">privacy policy</a>.'))
                ->accepted()
                ->validationMessages(['accepted' => 'Please agree to the detailer terms to list your business.'])
                ->dehydrated(false),
        ]);
    }

    protected function mutateFormDataBeforeRegister(#[SensitiveParameter] array $data): array
    {
        $data['role'] = UserRole::Detailer;
        $data['terms_accepted_at'] = now();

        return $data;
    }
}
