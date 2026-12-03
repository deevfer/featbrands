@extends('site.layout')

@section('content')
<main id="main-content" class="specialization certificate-page">
    <section class="certificate-not-found">
        <div class="service-width">
            <p class="service-eyebrow">404</p>

            <h1>{{ $certificateCopy['notFoundTitle'] }}</h1>

            <p>{{ $certificateCopy['notFoundBody'] }}</p>

            <a
                class="service-button"
                href="{{ route('home', ['lang' => $locale, 'market' => $market]) }}"
            >
                {{ $certificateCopy['backHome'] }}
                <span aria-hidden="true">↗</span>
            </a>
        </div>
    </section>
</main>
@endsection
