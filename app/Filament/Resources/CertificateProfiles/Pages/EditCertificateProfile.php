<?php

namespace App\Filament\Resources\CertificateProfiles\Pages;

use App\Filament\Resources\CertificateProfiles\CertificateProfileResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCertificateProfile extends EditRecord
{
    protected static string $resource = CertificateProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->requiresConfirmation(),
        ];
    }
}
