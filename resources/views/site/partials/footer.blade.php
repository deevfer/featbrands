<footer id="contacto" style="border-top:1px solid rgba(0,0,0,.14);background:#000000;color:#FFFFFF">
    <div style="max-width:1320px;margin:0 auto;padding:70px 36px 44px">
      <div data-grid="footer" style="display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr;gap:32px">
        <div>
          <img src="{{ $brandAssets['logo_light'] }}" alt="Feat." style="height:48px;display:block;margin-bottom:22px"/>
          <p style="font-family:'Miller Text Italic',serif;font-style:italic;font-size:20px;color:#9E9E9E;max-width:26ch;line-height:1.4">{{ $t['footer']['tagline'] }}</p>
          @php
            $socialProfiles = app(\App\Services\SiteSeo::class)->socialProfiles();
            $socialIcons = [
                'linkedin' => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10.5V17M8 7.5v.01M12 17v-6.5M12 13.5a2.5 2.5 0 0 1 5 0V17"/>',
                'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5v.01"/>',
                'facebook' => '<path d="M14.5 21v-7.5h3l.5-3.5h-3.5V8.5c0-1 .5-1.5 1.5-1.5h2V4h-2.5C12.5 4 11 5.5 11 8.5V10H8v3.5h3V21"/>',
                'youtube' => '<rect x="2.5" y="5" width="19" height="14" rx="4"/><path d="m10 9 5 3-5 3z"/>',
                'x' => '<path d="M4 4h4.5L20 20h-4.5zM19.5 4l-6.2 7M10.7 13 4.5 20"/>',
                'tiktok' => '<path d="M14 3.5v11a4 4 0 1 1-4-4M14 3.5c.4 2.6 2.4 4.5 5 4.7"/>',
                'behance' => '<path d="M3 6.5h5a2.6 2.6 0 0 1 0 5.2H3zM3 11.7h5.6a2.9 2.9 0 0 1 0 5.8H3zM14.5 7.5h5M14.5 14h6.5a3.3 3.3 0 1 0-1 2.5"/>',
            ];
          @endphp
          @if ($socialProfiles !== [])
            <div class="footer-social">
              @foreach ($socialProfiles as $profile)
                <a href="{{ $profile['url'] }}" target="_blank" rel="noopener noreferrer me" aria-label="{{ $profile['label'] }}" title="{{ $profile['label'] }}" class="prototype-hover-12"><x-site-icon name="footer.social_{{ $profile['network'] }}"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $socialIcons[$profile['network']] !!}</svg></x-site-icon></a>
              @endforeach
            </div>
          @endif
        </div>
        @foreach ($footerColumns as $col)
          <div>
            <div style="font-size:11px;letter-spacing:.22em;text-transform:uppercase;color:#5C5C5C;margin-bottom:18px">{{ $col['head'] }}</div>
            <div style="display:flex;flex-direction:column;gap:10px">
              @foreach ($col['links'] as $link)
                <a href="{{ $link['href'] }}" style="font-size:15px;color:#9E9E9E;cursor:pointer" class="prototype-hover-12">{{ $link['label'] }}</a>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:60px;padding-top:26px;border-top:1px solid rgba(255,255,255,.1);font-size:13px;color:#5C5C5C">
        <span>{{ $t['footer']['legal'] }}@if (filled($t['footer']['ipCredit'] ?? null)) · <a href="https://db-ip.com" target="_blank" rel="noopener" style="color:inherit">{{ $t['footer']['ipCredit'] }}</a>@endif</span>
        <span>{{ $t['footer']['offices'] }}</span>
      </div>
    </div>
  </footer>
