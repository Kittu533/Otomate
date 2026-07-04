<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class AdminLogin extends Login
{
    public function getSubheading(): string | Htmlable | null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getSubheading();
        }

        return new HtmlString(
            'Hanya untuk admin dan owner. '
            . 'Mekanik dan customer login di '
            . '<a href="/login" class="fi-link text-primary-600 hover:text-primary-500">/login</a>.'
        );
    }
}
