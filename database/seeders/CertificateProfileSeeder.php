<?php

namespace Database\Seeders;

use App\Models\CertificateProfile;
use Illuminate\Database\Seeder;

class CertificateProfileSeeder extends Seeder
{
    public function run(): void
    {
        CertificateProfile::factory()
            ->unpublished()
            ->count(3)
            ->create();
    }
}
