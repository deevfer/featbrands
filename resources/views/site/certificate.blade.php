@extends('site.layout')

@section('content')
<main id="main-content" class="specialization certificate-page">
    <section class="certificate-hero">
        <div class="service-width certificate-grid">

            <figure class="certificate-photo">
                <img
                    src="{{ $certificatePhotoUrl }}"
                    alt="{{ $certificate->photo_alt ?: ($locale === 'en' ? 'Photo of ' : 'Fotografía de ') . $certificate->name }}"
                    loading="eager"
                >
            </figure>

            <div class="certificate-information">

                <p class="service-eyebrow">
                    {{ $certificateCopy['eyebrow'] }}
                </p>

                <h1>{{ $certificate->name }}</h1>

                <p class="certificate-position">
                    {{ $certificate->{'job_title_'.$locale} }}
                </p>

                <div class="certificate-description">
                    {{ $certificate->{'description_'.$locale} }}
                </div>

                <div class="certificate-badge">
                    <img
                        src="{{ $certificateBadgeUrl }}"
                        alt="{{ $certificateCopy['badgeAlt'] }} — {{ $certificate->name }}"
                        loading="lazy"
                    >
                </div>

                <div class="certificate-actions">

                    <a
                        class="service-button"
                        href="{{ route('home', ['lang' => $locale, 'market' => $market]) }}#servicios"
                    >
                        {{ $certificateCopy['services'] }}
                        <span aria-hidden="true">↗</span>
                    </a>

                    <a
                        class="service-button"
                        href="{{ route('contact', ['lang' => $locale, 'market' => $market]) }}#solicitud"
                    >
                        {{ $certificateCopy['contact'] }}
                        <span aria-hidden="true">↗</span>
                    </a>

                </div>

            </div>
        </div>
    </section>
</main>
@endsection
