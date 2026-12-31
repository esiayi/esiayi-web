<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

class InitialsAvatars implements AvatarProvider
{
    public function get(Model $record): string
    {
        return Ui::avatarDataUri(Filament::getNameForDefaultAvatar($record));
    }
}
