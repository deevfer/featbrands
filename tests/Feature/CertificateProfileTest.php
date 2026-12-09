<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageCertificateTexts;
use App\Models\CertificateProfile;
use App\Models\PageSection;
use App\Models\User;
use App\Services\SiteContent;
use App\Services\SiteSeo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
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

    public function test_certificate_program_is_shared_and_localized_with_each_profile_name(): void
    {
        $first = CertificateProfile::factory()->published()->create(['name' => 'Ana Pérez']);
        $second = CertificateProfile::factory()->published()->create(['name' => 'Luis López']);

        foreach ([$first, $second] as $profile) {
            $path = '/certificate/ai/'.$profile->slug;
            $this->get($path.'?lang=es')
                ->assertOk()
                ->assertSeeText('Equipo certificado en pensamiento crítico con inteligencia artificial')
                ->assertSeeText($profile->name.' forma parte del equipo de Feat.')
                ->assertSeeText('Lo que '.$profile->name.' domina después del programa')
                ->assertSeeText('Entender el problema antes de resolverlo.')
                ->assertSeeText('Certificado: AI Thinking Lab.')
                ->assertDontSee('[Nombre]');

            $this->get($path.'?lang=en')
                ->assertOk()
                ->assertSeeText('Team certified in critical thinking with artificial intelligence')
                ->assertSeeText($profile->name.' is part of the Feat. team')
                ->assertSeeText('What '.$profile->name.' has mastered after the program')
                ->assertSeeText('Understand the problem before solving it.')
                ->assertSeeText('Certificate: AI Thinking Lab.')
                ->assertDontSee('[Nombre]');
        }
    }

    public function test_certificate_program_defaults_preserve_existing_cms_copy_and_can_be_edited(): void
    {
        $profile = CertificateProfile::factory()->published()->create(['name' => 'Ana Pérez']);
        PageSection::create([
            'page' => SiteContent::PAGE,
            'section' => 'certificate',
            'content_es' => ['eyebrow' => 'Certificado personalizado'],
            'content_en' => ['eyebrow' => 'Custom certificate'],
        ]);
        $path = '/certificate/ai/'.$profile->slug;

        $this->get($path.'?lang=es')
            ->assertSeeText('Certificado personalizado')
            ->assertSeeText('Equipo certificado en pensamiento crítico con inteligencia artificial');

        $this->actingAs(User::factory()->create());
        Livewire::test(ManageCertificateTexts::class)
            ->set('data.c0.es.programIntro', '[Nombre] — texto editado desde el CMS.')
            ->set('data.c0.en.programSkillsTitle', 'Skills acquired by [Nombre]')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get($path.'?lang=es')
            ->assertSeeText('Certificado personalizado')
            ->assertSeeText('Ana Pérez — texto editado desde el CMS.');
        $this->get($path.'?lang=en')
            ->assertSeeText('Custom certificate')
            ->assertSeeText('Skills acquired by Ana Pérez');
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

    public function test_certificate_page_loads_the_shared_site_styles(): void
    {
        $profile = CertificateProfile::factory()->published()->create();

        $this->get('/certificate/ai/'.$profile->slug)->assertSee('css/specializations.css', false)->assertSee('css/certificate.css', false);
        $this->get('/certificate/ai')->assertNotFound()->assertSee('css/specializations.css', false);
    }

    public function test_replacing_the_photo_or_badge_deletes_the_previous_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('certificates/ai/old-photo.jpg', 'photo');
        Storage::disk('public')->put('certificates/ai/badges/badge.png', 'badge');
        $profile = CertificateProfile::factory()->create(['photo_path' => 'certificates/ai/old-photo.jpg', 'badge_path' => 'certificates/ai/badges/badge.png']);

        $profile->update(['photo_path' => 'certificates/ai/new-photo.jpg']);

        Storage::disk('public')->assertMissing('certificates/ai/old-photo.jpg');
        Storage::disk('public')->assertExists('certificates/ai/badges/badge.png');
    }

    public function test_language_switch_on_the_certificate_404_stays_on_the_same_url(): void
    {
        $this->get('/certificate/ai/no-existe?market=cr')
            ->assertNotFound()
            ->assertSee('href="'.url('/certificate/ai/no-existe').'?lang=en&amp;market=cr" data-language="en"', false);

        $this->get('/certificate/ai?lang=en')
            ->assertNotFound()
            ->assertSeeText('Certificate not found')
            ->assertSee('href="'.url('/certificate/ai').'?lang=es&amp;market=gt" data-language="es"', false);
    }
}
