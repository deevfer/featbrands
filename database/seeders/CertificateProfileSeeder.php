<?php

namespace Database\Seeders;

use App\Models\CertificateProfile;
use Illuminate\Database\Seeder;

class CertificateProfileSeeder extends Seeder
{
    /**
     * Sample unpublished profiles for local testing; their image paths do not exist, so production is skipped.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        CertificateProfile::factory()
            ->unpublished()
            ->count(3)
            ->create();
    }
}
