<?php

namespace App\Models;

use Database\Factories\CertificateProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CertificateProfile extends Model
{
    /** @use HasFactory<CertificateProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'job_title_es',
        'job_title_en',
        'description_es',
        'description_en',
        'photo_path',
        'photo_alt',
        'badge_path',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function slugRedirects(): HasMany
    {
        return $this->hasMany(CertificateSlugRedirect::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $profile): void {
            if (! $profile->exists && blank($profile->slug)) {
                $profile->slug = Str::slug($profile->name);
            }

            $errors = [];

            if (
                blank($profile->name)
                || mb_strlen($profile->name) > 120
            ) {
                $errors['name'] = 'El nombre es obligatorio y admite hasta 120 caracteres.';
            }

            if (
                ! is_string($profile->slug)
                || mb_strlen($profile->slug) > 150
                || preg_match(
                    '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    $profile->slug
                ) !== 1
            ) {
                $errors['slug'] = 'El slug solo puede contener letras minúsculas, números y guiones.';
            } else {
                $exists = self::query()
                    ->where('slug', $profile->slug)
                    ->where('id', '!=', $profile->getKey() ?? 0)
                    ->exists();

                $reserved = CertificateSlugRedirect::query()
                    ->where('slug', $profile->slug)
                    ->where(
                        'certificate_profile_id',
                        '!=',
                        $profile->getKey() ?? 0
                    )
                    ->exists();

                if ($exists || $reserved) {
                    $errors['slug'] = 'Este slug ya está en uso o reservado por una URL anterior.';
                }
            }

            foreach (['es', 'en'] as $locale) {
                $job = 'job_title_'.$locale;
                $description = 'description_'.$locale;

                if (
                    blank($profile->{$job})
                    || mb_strlen($profile->{$job}) > 120
                ) {
                    $errors[$job] = 'El puesto es obligatorio y admite hasta 120 caracteres.';
                }

                if (
                    blank($profile->{$description})
                    || mb_strlen($profile->{$description}) > 3000
                ) {
                    $errors[$description] = 'La descripción es obligatoria y admite hasta 3.000 caracteres.';
                }
            }

            if (blank($profile->photo_path)) {
                $errors['photo_path'] = 'La fotografía es obligatoria.';
            }

            if (blank($profile->badge_path)) {
                $errors['badge_path'] = 'El badge o diploma es obligatorio.';
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        });

        static::updated(function (self $profile): void {
            $replacedFiles = [];

            foreach (['photo_path', 'badge_path'] as $fileField) {
                if ($profile->wasChanged($fileField) && filled($profile->getOriginal($fileField))) {
                    $replacedFiles[] = $profile->getOriginal($fileField);
                }
            }

            if ($replacedFiles !== []) {
                Storage::disk('public')->delete($replacedFiles);
            }

            if (! $profile->wasChanged('slug')) {
                return;
            }

            $oldSlug = $profile->getOriginal('slug');

            CertificateSlugRedirect::query()
                ->where('certificate_profile_id', $profile->id)
                ->where('slug', $profile->slug)
                ->delete();

            if (
                $profile->is_published
                || $profile->getOriginal('is_published')
            ) {
                CertificateSlugRedirect::updateOrCreate(
                    ['slug' => $oldSlug],
                    ['certificate_profile_id' => $profile->id]
                );
            }
        });

        static::deleted(function (self $profile): void {
            Storage::disk('public')->delete(
                array_filter([
                    $profile->photo_path,
                    $profile->badge_path,
                ])
            );
        });
    }
}
