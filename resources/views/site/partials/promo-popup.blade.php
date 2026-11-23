{{-- Popup promoțional din Setări → Site: apare o dată pe zi; se închide cu X, „Mai târziu”, Esc sau clic în afara lui.
     Ilustrația (apus, soare în dungi, palmieri, siluetă de oraș) este desenată de noi — nu folosește logo-uri sau imagini oficiale ale jocului. --}}
<dialog class="gta-pop" id="promo-popup" data-opening-popup data-key="{{ $pop['key'] }}" aria-labelledby="gta-pop-title">
    <button type="button" class="gta-pop__close" data-pop-close aria-label="{{ __('site.popup.close') }}"><x-aw-icon name="close"/></button>
    <div class="gta-pop__scene" aria-hidden="true">
        <svg class="gta-pop__art" viewBox="0 0 800 420" preserveAspectRatio="xMidYMax slice" focusable="false">
            <defs>
                <linearGradient id="gta-sun" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#ffe066"/><stop offset=".55" stop-color="#ff8a3d"/><stop offset="1" stop-color="#ff3d7f"/>
                </linearGradient>
                <mask id="gta-sun-stripes">
                    <rect width="800" height="420" fill="#fff"/>
                    @foreach ([0, 1, 2, 3, 4, 5] as $i)
                        <rect x="0" y="{{ 222 + $i * 17 }}" width="800" height="{{ 3 + $i * 1.6 }}" fill="#000"/>
                    @endforeach
                </mask>
                <linearGradient id="gta-sea" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#ff5fa2" stop-opacity=".55"/><stop offset="1" stop-color="#2a0f4f" stop-opacity="0"/>
                </linearGradient>
            </defs>
            <circle cx="560" cy="250" r="150" fill="url(#gta-sun)" mask="url(#gta-sun-stripes)"/>
            {{-- oraș --}}
            <path class="gta-pop__city" d="M300 330V306h18v-22h14v22h10v-48h26v48h8v-30h20v30h12v-66l14-12 14 12v66h10v-40h22v40h8v-24h16v24h14v-58h24v58h10v-34h18v34h12v-20h20v20h16v-44h22v44h10v-28h18v28h14v-14h20V330z"/>
            {{-- palmieri --}}
            <g class="gta-pop__palms">
                <path d="M118 420c6-70 4-150-14-232l9-2c20 84 22 166 15 234z"/>
                <path d="M110 190c-30-18-70-20-104 4 34-4 66 2 98 14zM110 190c-14-34-46-56-88-58 34 14 60 34 80 64zM110 190c10-36 40-62 82-68-30 20-52 44-70 72zM112 190c34-12 74-6 104 22-34-10-66-12-98-8zM112 192c4 30-6 62-30 86 10-30 14-58 14-84z"/>
                <path d="M226 420c2-46-2-96-16-150l8-2c16 54 20 104 17 152z"/>
                <path d="M212 272c-22-12-50-12-74 4 24-2 46 2 68 10zM212 272c-8-24-30-40-60-42 24 10 42 24 56 46zM214 272c8-24 30-42 60-46-22 14-38 30-50 50zM214 272c24-8 52-2 72 18-24-8-46-8-68-6z"/>
            </g>
            <rect class="gta-pop__sea" x="0" y="330" width="800" height="90" fill="url(#gta-sea)"/>
            @foreach ([[470, 346, 180], [500, 362, 120], [525, 378, 70]] as [$x, $y, $w])
                <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="4" rx="2" fill="#ffd27a" opacity=".55"/>
            @endforeach
        </svg>
    </div>

    <div class="gta-pop__body">
        @if ($pop['kicker'])<p class="gta-pop__kicker">{{ $pop['kicker'] }}</p>@endif
        <h2 id="gta-pop-title" class="gta-pop__title">{{ $pop['title'] }}</h2>
        @if ($pop['subtitle'])<p class="gta-pop__subtitle">{{ $pop['subtitle'] }}</p>@endif
        @if ($pop['price'])
            <p class="gta-pop__price"><span>{{ $pop['price'] }}</span></p>
        @endif
        <div class="gta-pop__actions">
            <a class="btn gta-pop__cta" href="{{ $pop['url'] }}" data-track-click="cta_book" data-track-params='{"position":"promo_popup"}'>{{ $pop['cta'] }}</a>
            <button type="button" class="btn btn--ghost" data-pop-close>{{ __('site.popup.later') }}</button>
        </div>
        @if ($pop['note'])<p class="gta-pop__note">{{ $pop['note'] }}</p>@endif
    </div>
</dialog>
