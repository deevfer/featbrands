<?php

namespace App\Filament\Resources\CertificateProfiles\Pages;

use App\Filament\Resources\CertificateProfiles\CertificateProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCertificateProfiles extends ListRecords
{
    protected static string $resource = CertificateProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
