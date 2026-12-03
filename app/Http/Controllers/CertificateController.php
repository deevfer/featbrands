<?php

namespace App\Http\Controllers;

use App\Models\CertificateProfile;
use App\Models\CertificateSlugRedirect;
use App\Services\SiteContent;
use App\Services\SiteSeo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CertificateController extends Controller
{
    public function show(Request $request, string $slug): Response
    {
        $profile = CertificateProfile::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->first();

        if ($profile === null) {
            $previous = CertificateSlugRedirect::query()
                ->with('profile')
                ->where('slug', $slug)
                ->first();

            if ($previous?->profile?->is_published) {
                $parameters = ['slug' => $previous->profile->slug];

                foreach (['lang', 'market'] as $key) {
                    if ($request->query->has($key)) {
                        $parameters[$key] = $request->query($key);
                    }
                }

                return redirect()->route(
                    'certificate.ai.show',
                    $parameters,
                    301
                );
            }

            return $this->notFound($request);
        }

        $market = $this->market($request);

        $languageUrls = [
            'es' => route('certificate.ai.show', [
                'slug' => $profile->slug,
                'lang' => 'es',
                'market' => $market,
            ]),
            'en' => route('certificate.ai.show', [
                'slug' => $profile->slug,
                'lang' => 'en',
                'market' => $market,
            ]),
        ];

        $view = app(SiteController::class)->render(
            $request,
            'home',
            [
                'viewName' => 'site.certificate',
                'languageUrls' => $languageUrls,
            ]
        );

        $data = $view->getData();
        $locale = $data['locale'];

        $copy = app(SiteContent::class)->get('certificate', $locale);
        $siteSeo = app(SiteSeo::class);

        $photoPath = Storage::disk('public')->url($profile->photo_path);
        $badgePath = Storage::disk('public')->url($profile->badge_path);

        $photoUrl = $this->absoluteMediaUrl($photoPath, $siteSeo);
        $badgeUrl = $this->absoluteMediaUrl($badgePath, $siteSeo);

        $title = $profile->name.(
            $locale === 'en'
                ? ' — AI Certification | Feat.'
                : ' — Certificación en IA | Feat.'
        );

        $description = $siteSeo->plain(
            $profile->{'description_'.$locale},
            160
        );

        $path = '/certificate/ai/'.$profile->slug;

        $canonical = $siteSeo->absolute(
            $path.($locale === 'en' ? '?lang=en' : '')
        );

        $indexable = $siteSeo->publicIndexingEnabled()
            && (bool) config('seo.indexing_enabled')
            && (bool) (
                $siteSeo->settings()['certificates_indexing_enabled']
                ?? false
            );

        $seo = $data['seo'];

        $seo['title'] = $title;
        $seo['description'] = $description;
        $seo['og_title'] = $title;
        $seo['og_description'] = $description;
        $seo['canonical'] = $canonical;
        $seo['image'] = $photoUrl;
        $seo['image_alt'] = $profile->photo_alt
            ?: (
                $locale === 'en'
                    ? 'Photo of '.$profile->name
                    : 'Fotografía de '.$profile->name
            );
        $seo['alternates'] = [
            'es' => $siteSeo->absolute($path),
            'en' => $siteSeo->absolute($path.'?lang=en'),
        ];
        $seo['locale'] = $locale;
        $seo['type'] = 'profile';
        $seo['robots'] = $indexable
            ? 'index, follow'
            : 'noindex, follow';

        $seo['schema'] = [
            '@context' => 'https://schema.org',
            '@graph' => [
                $siteSeo->organization($siteSeo->settings()),
                [
                    '@type' => 'ProfilePage',
                    '@id' => $canonical.'#webpage',
                    'url' => $canonical,
                    'name' => $title,
                    'description' => $description,
                    'inLanguage' => $locale,
                    'about' => [
                        '@type' => 'Person',
                        'name' => $profile->name,
                        'jobTitle' => $profile->{'job_title_'.$locale},
                        'image' => $photoUrl,
                    ],
                ],
            ],
        ];

        $view->with([
            'page' => 'certificate',
            'certificate' => $profile,
            'certificateCopy' => $copy,
            'certificatePhotoUrl' => $photoUrl,
            'certificateBadgeUrl' => $badgeUrl,
            'seo' => $seo,
        ]);

        $request->attributes->set('seo_robots', $seo['robots']);

        return response($view, 200);
    }

    public function index(Request $request): Response
    {
        return $this->notFound($request);
    }

    private function notFound(Request $request): Response
    {
        $market = $this->market($request);

        $view = app(SiteController::class)->render(
            $request,
            'home',
            [
                'viewName' => 'site.certificate-404',
                'languageUrls' => [
                    'es' => route('home', [
                        'lang' => 'es',
                        'market' => $market,
                    ]),
                    'en' => route('home', [
                        'lang' => 'en',
                        'market' => $market,
                    ]),
                ],
            ]
        );

        $data = $view->getData();
        $copy = app(SiteContent::class)->get(
            'certificate',
            $data['locale']
        );

        $seo = $data['seo'];
        $seo['title'] = $copy['notFoundTitle'].' | Feat.';
        $seo['description'] = $copy['notFoundBody'];
        $seo['robots'] = 'noindex, nofollow';

        $view->with([
            'page' => 'certificate',
            'certificateCopy' => $copy,
            'seo' => $seo,
        ]);

        $request->attributes->set('seo_robots', $seo['robots']);

        return response($view, 404);
    }

    private function market(Request $request): string
    {
        $market = $request->query('market');

        return in_array($market, ['gt', 'cr', 'sv', 'us'], true)
            ? $market
            : 'gt';
    }

    private function absoluteMediaUrl(
        string $path,
        SiteSeo $siteSeo
    ): string {
        if (
            str_starts_with($path, 'https://')
            || str_starts_with($path, 'http://')
        ) {
            return $path;
        }

        return $siteSeo->absolute($path);
    }
}
