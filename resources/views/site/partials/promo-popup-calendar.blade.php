{{-- Popup de campanie (Setări → Site, aspect „Campanie”): prețul nou mare, prețul vechi tăiat și luna campaniei
     ca o pardoseală de arenă — zilele rămase luminează, cele trecute se sting. Apare o dată pe zi. --}}
<dialog class="cal-pop" id="promo-popup" data-opening-popup data-key="{{ $pop['key'] }}" aria-labelledby="cal-pop-title">
    <button type="button" class="cal-pop__close" data-pop-close aria-label="{{ __('site.popup.close') }}"><x-aw-icon name="close"/></button>

    <div class="cal-pop__body">
        @if ($pop['kicker'])<p class="cal-pop__kicker">{{ $pop['kicker'] }}</p>@endif
        <h2 id="cal-pop-title" class="cal-pop__title">
            @if ($pop['price'])<del class="cal-pop__old"><span class="visually-hidden">{{ __('site.packages.old_price') }}: </span>{{ $pop['price'] }}</del>@endif
            <span class="cal-pop__new">{{ $pop['title'] }}</span>
        </h2>
        @if ($pop['subtitle'])<p class="cal-pop__subtitle">{{ $pop['subtitle'] }}</p>@endif
        <div class="cal-pop__actions">
            <a class="btn btn--primary" href="{{ $pop['url'] }}" data-track-click="cta_book" data-track-params='{"position":"promo_popup"}'>{{ $pop['cta'] }}</a>
            <button type="button" class="btn btn--ghost" data-pop-close>{{ __('site.popup.later') }}</button>
        </div>
    </div>

    @if ($pop['calendar'])
        <div class="cal-pop__month">
            <p class="cal-pop__left"><strong>{{ trans_choice('site.popup.days_left', $pop['calendar']['left']) }}</strong> <span>{{ $pop['calendar']['month'] }}</span></p>
            <div class="cal-pop__floor" aria-hidden="true">
                <ol class="cal-pop__grid" role="list" style="--offset: {{ $pop['calendar']['offset'] }}">
                    @foreach ($pop['calendar']['days'] as $d)
                        <li class="is-{{ $d['state'] }}">{{ $d['day'] }}</li>
                    @endforeach
                </ol>
            </div>
        </div>
    @endif

    @if ($pop['note'])<p class="cal-pop__note">{{ $pop['note'] }}</p>@endif
</dialog>
