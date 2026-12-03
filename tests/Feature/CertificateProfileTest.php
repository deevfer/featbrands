<?php

namespace Tests\Feature;

use App\Models\CertificateProfile;
use App\Services\SiteSeo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CertificateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_certificate_is_accessible(): void
    {
        $profile = CertificateProfile::factory()
            ->published()
            ->create();

        $this->get('/certificate/ai/'.$profile->slug)
            ->assertOk()
            ->assertSeeText($profile->name)
            ->assertSeeText($profile->job_title_es);
    }

    public function test_unpublished_certificate_returns_404(): void
    {
        $profile = CertificateProfile::factory()
            ->unpublished()
            ->create();

        $this->get('/certificate/ai/'.$profile->slug)
            ->assertNotFound();
    }

    public function test_unknown_certificate_returns_404(): void
    {
        $this->get('/certificate/ai/no-existe')
            ->assertNotFound()
            ->assertSeeText('Certificado no encontrado');
    }

    public function test_certificate_supports_english(): void
    {
        $profile = CertificateProfile::factory()
            ->published()
            ->create();

        $this->get(
            '/certificate/ai/'.$profile->slug.'?lang=en&market=us'
        )
            ->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSeeText($profile->job_title_en)
            ->assertSeeText($profile->description_en);
    }

    public function test_changing_published_slug_creates_301_redirect(): void
    {
        $profile = CertificateProfile::factory()
            ->published()
            ->create([
                'slug' => 'certificado-anterior',
            ]);

        $profile->update([
            'slug' => 'certificado-nuevo',
        ]);

        $this->assertDatabaseHas('certificate_slug_redirects', [
            'certificate_profile_id' => $profile->id,
            'slug' => 'certificado-anterior',
        ]);

        $this->get('/certificate/ai/certificado-anterior')
            ->assertStatus(301)
            ->assertRedirect(
                route('certificate.ai.show', [
                    'slug' => 'certificado-nuevo',
                ])
            );
    }

    public function test_redirect_preserves_language_and_market(): void
    {
        $profile = CertificateProfile::factory()
            ->published()
            ->create([
                'slug' => 'url-original',
            ]);

        $profile->update([
            'slug' => 'url-nueva',
        ]);

        $this->get('/certificate/ai/url-original?lang=en&market=cr')
            ->assertStatus(301)
            ->assertRedirect(
                route('certificate.ai.show', [
                    'slug' => 'url-nueva',
                    'lang' => 'en',
                    'market' => 'cr',
                ])
            );
    }

    public function test_redirect_is_not_accessible_after_unpublishing(): void
    {
        $profile = CertificateProfile::factory()
            ->published()
            ->create([
                'slug' => 'perfil-viejo',
            ]);

        $profile->update([
            'slug' => 'perfil-nuevo',
        ]);

        $profile->update([
            'is_published' => false,
        ]);

        $this->get('/certificate/ai/perfil-viejo')
            ->assertNotFound();

        $this->get('/certificate/ai/perfil-nuevo')
            ->assertNotFound();
    }

    public function test_slug_must_be_unique(): void
    {
        CertificateProfile::factory()->create([
            'slug' => 'slug-ocupado',
        ]);

        $this->expectException(ValidationException::class);

        CertificateProfile::factory()->create([
            'slug' => 'slug-ocupado',
        ]);
    }

    public function test_invalid_slug_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        CertificateProfile::factory()->create([
            'slug' => 'SLUG INVÁLIDO',
        ]);
    }

    public function test_description_cannot_exceed_3000_characters(): void
    {
        $this->expectException(ValidationException::class);

        CertificateProfile::factory()->create([
            'description_es' => str_repeat('A', 3001),
        ]);
    }

    public function test_certificates_are_not_indexed_by_default(): void
    {
        $profile = CertificateProfile::factory()
            ->published()
            ->create();

        $this->get('/certificate/ai/'.$profile->slug)
            ->assertOk()
            ->assertSee(
                'name="robots" content="noindex, follow"',
                false
            );

        $entries = app(SiteSeo::class)->sitemapEntries('pages');

        $this->assertNotContains(
            '/certificate/ai/'.$profile->slug,
            array_column($entries, 'path')
        );
    }
}
