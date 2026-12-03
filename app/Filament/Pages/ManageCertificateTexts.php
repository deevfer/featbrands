<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ManageCertificateTexts extends ManageSiteContent
{
    protected static ?string $navigationLabel = 'Textos de certificados IA';

    protected static ?string $title = 'Administrar textos de certificados IA';

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Equipo';

    protected static array $contentKeys = ['certificate'];
}
