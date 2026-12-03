<?php

namespace Database\Factories;

use App\Models\CertificateProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CertificateProfile>
 */
class CertificateProfileFactory extends Factory
{
    protected $model = CertificateProfile::class;

    public function definition(): array
    {
        $name = fake()->unique()->name();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'job_title_es' => 'Especialista en tecnología',
            'job_title_en' => 'Technology Specialist',
            'description_es' => 'Perfil de ejemplo para las pruebas de la landing de certificación en inteligencia artificial.',
            'description_en' => 'Example profile for testing the artificial intelligence certification landing page.',
            'photo_path' => 'certificates/ai/example-photo.jpg',
            'photo_alt' => null,
            'badge_path' => 'certificates/ai/badges/example-badge.png',
            'is_published' => false,
        ];
    }

    public function published(): static
    {
        return $this->state([
            'is_published' => true,
        ]);
    }

    public function unpublished(): static
    {
        return $this->state([
            'is_published' => false,
        ]);
    }
}
