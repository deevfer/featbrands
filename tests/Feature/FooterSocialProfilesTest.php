<?php

namespace Tests\Feature;

use App\Models\SeoSetting;
use App\Services\SiteIcons;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FooterSocialProfilesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_footer_has_no_social_links_while_the_seo_panel_has_no_profiles(): void
    {
        $this->get('/')->assertOk()->assertDontSee('footer-social', false);
    }

    public function test_footer_shows_the_social_profiles_of_the_seo_panel_in_their_order(): void
    {
        SeoSetting::forceCreate(['id' => 1, 'data' => ['same_as' => [
            'https://www.instagram.com/feat.brands/',
            'https://www.designrush.com/agency/profile/feat',
            'https://www.linkedin.com/company/featbrands/',
            'javascript:alert(1)',
            'https://www.facebook.com/FeatBrands',
        ]]]);

        foreach (['/', '/nosotros?lang=en'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSeeInOrder([
                    'class="footer-social"',
                    'href="https://www.instagram.com/feat.brands/"',
                    'aria-label="Instagram"',
                    'href="https://www.linkedin.com/company/featbrands/"',
                    'aria-label="LinkedIn"',
                    'href="https://www.facebook.com/FeatBrands"',
                    'aria-label="Facebook"',
                ], false)
                ->assertDontSee('designrush.com/agency/profile/feat" target', false)
                ->assertDontSee('javascript:alert', false);
        }
    }

    public function test_a_social_icon_can_be_replaced_from_the_icon_manager(): void
    {
        SeoSetting::forceCreate(['id' => 1, 'data' => ['same_as' => ['https://x.com/featbrands']]]);
        app(SiteIcons::class)->save(['footer' => ['social_x' => ['text' => '𝕏']]]);

        $this->get('/')->assertOk()->assertSee('aria-label="X" title="X" class="prototype-hover-12">𝕏</a>', false);
    }
}
