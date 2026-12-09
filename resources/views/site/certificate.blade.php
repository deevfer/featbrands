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

    <section class="certificate-program" aria-labelledby="certificate-program-title">
        <div class="service-width certificate-program-inner">
            <h2 id="certificate-program-title">{{ $certificateCopy['programTitle'] }}</h2>
            <p>{{ str_replace('[Nombre]', $certificate->name, $certificateCopy['programIntro']) }}</p>
            <p>{{ $certificateCopy['programApproach'] }}</p>

            <h3>{{ str_replace('[Nombre]', $certificate->name, $certificateCopy['programSkillsTitle']) }}</h3>
            <ul class="certificate-program-skills">
                @foreach ($certificateCopy['programSkills'] as $skill)
                    <li>
                        <strong>{{ $skill['title'] }}</strong> {{ $skill['body'] }}
                    </li>
                @endforeach
            </ul>

            <p class="certificate-program-label">{{ $certificateCopy['programCertificate'] }}</p>
        </div>
    </section>
</main>
@endsection
