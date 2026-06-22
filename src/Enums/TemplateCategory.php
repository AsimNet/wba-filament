<?php

namespace Asimnet\WbaFilament\Enums;

use Filament\Support\Contracts\HasLabel;

enum TemplateCategory: string implements HasLabel
{
    case Marketing = 'MARKETING';
    case Utility = 'UTILITY';
    case Authentication = 'AUTHENTICATION';

    public function getLabel(): string
    {
        return match ($this) {
            self::Marketing => __('wba-filament::wba.categories.marketing'),
            self::Utility => __('wba-filament::wba.categories.utility'),
            self::Authentication => __('wba-filament::wba.categories.authentication'),
        };
    }
}
