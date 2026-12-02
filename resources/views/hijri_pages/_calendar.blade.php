{{-- Interactive Hijri calendar. The server renders the current Umm al-Qura month;
     the script then follows the visitor's country (usual moon sighting offset),
     week start and lets them browse months. --}}
@php
    $first = $monthDays[0]['date'];
    $last = end($monthDays)['date'];
    $lead = $first->dayOfWeekIso - 1;
    $eventDays = collect(config('hijri_pages.events'))->filter(fn ($date) => $date[0] === $today['month'])
        ->mapWithKeys(fn ($date, $key) => [$date[1] => __("hijri_pages.events.$key")]);
    $weekdays = collect(range(0, 6))->map(fn ($i) => \Carbon\CarbonImmutable::create(2026, 1, 5 + $i)->locale($locale)->isoFormat('ddd'));
@endphp
@include('hijri_pages._styles')
<section class="section">
    <div class="container hc-layout">
        <div class="surface hc-card" id="hijri-calendar">
            <div class="hc-head">
                <button type="button" class="hc-nav" data-hc-prev aria-label="{{ __('hijri_pages.previous_month') }}" hidden>‹</button>
                <div class="hc-title" aria-live="polite">
                    <h2><a data-hc-title href="{{ $pages::url($locale, $today['year'], $today['month']) }}">{{ __('hijri_pages.months.'.$today['month']) }} {{ $today['year'] }}</a></h2>
                    <span data-hc-range>{{ $first->locale($locale)->isoFormat('D MMM') }} – {{ $last->locale($locale)->isoFormat('D MMM YYYY') }}</span>
                </div>
                <button type="button" class="hc-nav" data-hc-next aria-label="{{ __('hijri_pages.next_month') }}" hidden>›</button>
            </div>
            <div class="hc-tools" data-hc-tools hidden>
                <label>{{ __('hijri_pages.country_label') }}
                    <select data-hc-country>
                        @foreach($calendar['countries'] as [$code, $name])
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('hijri_pages.shift_label') }}
                    <select data-hc-shift>
                        <option value="2">{{ __('hijri_pages.shift_earlier_2') }}</option>
                        <option value="1">{{ __('hijri_pages.shift_earlier_1') }}</option>
                        <option value="0">{{ __('hijri_pages.shift_none') }}</option>
                        <option value="-1">{{ __('hijri_pages.shift_later_1') }}</option>
                        <option value="-2">{{ __('hijri_pages.shift_later_2') }}</option>
                    </select>
                </label>
                <button type="button" class="hc-today" data-hc-today>{{ __('hijri_pages.today') }}</button>
            </div>
            <p class="hc-note" data-hc-note>{{ __('hijri_pages.date_note') }}</p>
            <div class="hc-grid" data-hc-grid>
                @foreach($weekdays as $weekday)<div class="hc-wd">{{ $weekday }}</div>@endforeach
                @for($i = 0; $i < $lead; $i++)<div class="hc-pad"></div>@endfor
                @foreach($monthDays as $row)
                    <div @class(['hc-day', 'is-today' => $row['date']->equalTo($todayDate), 'is-friday' => $row['date']->isFriday(), 'has-event' => isset($eventDays[$row['day']])])>
                        <b>{{ $row['day'] }}</b>
                        <small>{{ $row['date']->locale($locale)->isoFormat($row['day'] === 1 || $row['date']->day === 1 ? 'D MMM' : 'D') }}</small>
                        @isset($eventDays[$row['day']])<em>{{ $eventDays[$row['day']] }}</em>@endisset
                    </div>
                @endforeach
            </div>
            <div class="hc-foot">
                <a data-hc-month-link href="{{ $pages::url($locale, $today['year'], $today['month']) }}">{{ __('hijri_pages.month_page') }} ›</a>
            </div>
        </div>
        <aside class="surface hc-events">
            <h2>{{ __('hijri_pages.upcoming') }}</h2>
            <ol data-hc-events>
                @foreach($upcoming as $event)
                    <li>
                        <strong>{{ __('hijri_pages.events.'.$event['key']) }}</strong>
                        <span>{{ $pages->label($event['year'], $event['month'], $event['day']) }}</span>
                        <span>{{ $event['date']->locale($locale)->isoFormat('dddd D MMMM YYYY') }}</span>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
</section>
<script type="application/json" id="hijri-calendar-data">{!! json_encode($calendar, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
<script>
(function () {
    var root = document.getElementById('hijri-calendar');
    var C = JSON.parse(document.getElementById('hijri-calendar-data').textContent);
    var DAY = 864e5, MIN_YEAR = 1400, MAX_YEAR = 1500;
    var lang = document.documentElement.lang || 'en';
    var tag = (lang === 'en' ? 'en-GB' : lang) + '-u-nu-latn';
    var fmt;
    try {
        fmt = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura-nu-latn', { timeZone: 'UTC', year: 'numeric', month: 'numeric', day: 'numeric' });
    } catch (e) { return; }
    if (fmt.resolvedOptions().calendar !== 'islamic-umalqura') return;

    var $ = function (sel) { return root.querySelector(sel); };
    var countrySelect = $('[data-hc-country]'), shiftSelect = $('[data-hc-shift]');
    var countryNames = {};
    C.countries.forEach(function (c) { countryNames[c[0]] = c[1]; });

    function store(value) {
        try {
            if (value === undefined) return JSON.parse(localStorage.getItem('salatime-hijri') || '{}') || {};
            localStorage.setItem('salatime-hijri', JSON.stringify(value));
        } catch (e) { return {}; }
    }
    function detectCountry() {
        var tz = '';
        try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
        if (C.timezones[tz]) return C.timezones[tz];
        var langs = navigator.languages || [navigator.language || ''];
        for (var i = 0; i < langs.length; i++) {
            var region = (langs[i].split('-')[1] || '').toUpperCase();
            if (countryNames[region]) return region;
        }
        return 'SA';
    }

    var saved = store();
    var country = countryNames[saved.country] ? saved.country : detectCountry();
    var offset = saved.country === country && typeof saved.shift === 'number' ? saved.shift : (C.offsets[country] || 0);

    function raw(t) {
        var p = {};
        fmt.formatToParts(new Date(t)).forEach(function (x) { p[x.type] = x.value; });
        return { y: parseInt(p.year || p.relatedYear, 10), m: +p.month, d: +p.day };
    }
    function hijri(t) { return raw(t + offset * DAY); }
    function todayUtc() { var n = new Date(); return Date.UTC(n.getFullYear(), n.getMonth(), n.getDate(), 12); }
    function startOf(y, m) {
        var target = y * 12 + m, t = todayUtc();
        for (var i = 0; i < 24; i++) {
            var h = hijri(t), k = h.y * 12 + h.m;
            if (k === target) { if (h.d === 1) return t; t -= (h.d - 1) * DAY; continue; }
            if (k === target - 1 && h.d >= 29) { t += DAY; continue; }
            t += (Math.round((target - k) * 29.53) - (h.d - 15)) * DAY;
        }
        return t;
    }
    function next(y, m) { return m === 12 ? [y + 1, 1] : [y, m + 1]; }
    function prev(y, m) { return m === 1 ? [y - 1, 12] : [y, m - 1]; }
    function greg(t, opts) { opts.timeZone = 'UTC'; return new Date(t).toLocaleDateString(tag, opts); }
    function label(y, m, d) { return C.text.dateFormat.replace(':day', d).replace(':month', C.months[m - 1]).replace(':year', y); }
    function escapeHtml(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function weekStart() {
        try {
            var loc = new Intl.Locale('und-' + country);
            var info = loc.getWeekInfo ? loc.getWeekInfo() : loc.weekInfo;
            if (info && info.firstDay) return info.firstDay % 7;
        } catch (e) {}
        if (['US', 'CA', 'SA', 'IN', 'BR', 'MX', 'JP', 'IL', 'PH', 'KR', 'PK', 'BD', 'YE'].indexOf(country) >= 0) return 0;
        if (['EG', 'AF', 'IR', 'DZ', 'LY', 'DJ', 'SY', 'IQ', 'OM', 'SD', 'AE', 'QA', 'KW', 'BH', 'JO'].indexOf(country) >= 0) return 6;
        return 1;
    }

    var shown;
    function render(y, m) {
        shown = [y, m];
        var start = startOf(y, m), n = next(y, m);
        var length = Math.round((startOf(n[0], n[1]) - start) / DAY);
        var end = start + (length - 1) * DAY, today = todayUtc(), first = weekStart();
        var events = {};
        C.events.forEach(function (e) { if (e.month === m) events[e.day] = e.name; });

        var title = $('[data-hc-title]'), page = C.monthPages[y + '-' + m];
        title.textContent = C.months[m - 1] + ' ' + y;
        title.href = page || '#hijri-calendar';
        $('[data-hc-range]').textContent = greg(start, { day: 'numeric', month: 'short' }) + ' – ' + greg(end, { day: 'numeric', month: 'short', year: 'numeric' });
        var monthLink = $('[data-hc-month-link]');
        monthLink.hidden = !page;
        if (page) monthLink.href = page;

        var html = '';
        for (var w = 0; w < 7; w++) html += '<div class="hc-wd">' + escapeHtml(greg(Date.UTC(2026, 0, 4 + (first + w) % 7, 12), { weekday: 'short' })) + '</div>';
        var lead = (new Date(start).getUTCDay() - first + 7) % 7;
        for (var p = 0; p < lead; p++) html += '<div class="hc-pad"></div>';
        for (var d = 1; d <= length; d++) {
            var t = start + (d - 1) * DAY, date = new Date(t);
            var cls = 'hc-day' + (t === today ? ' is-today' : '') + (date.getUTCDay() === 5 ? ' is-friday' : '') + (events[d] ? ' has-event' : '');
            var g = d === 1 || date.getUTCDate() === 1 ? greg(t, { day: 'numeric', month: 'short' }) : String(date.getUTCDate());
            html += '<div class="' + cls + '"' + (t === today ? ' aria-current="date"' : '') + '><b>' + d + '</b><small>' + escapeHtml(g) + '</small>' + (events[d] ? '<em>' + escapeHtml(events[d]) + '</em>' : '') + '</div>';
        }
        $('[data-hc-grid]').innerHTML = html;
        $('[data-hc-prev]').disabled = y <= MIN_YEAR && m === 1;
        $('[data-hc-next]').disabled = y >= MAX_YEAR && m === 12;
    }

    function renderEvents() {
        var today = todayUtc(), h = hijri(today), list = [];
        [h.y, h.y + 1].forEach(function (y) {
            C.events.forEach(function (e) {
                var t = startOf(y, e.month) + (e.day - 1) * DAY;
                if (t >= today) list.push({ t: t, e: e, y: y });
            });
        });
        list.sort(function (a, b) { return a.t - b.t; });
        document.querySelector('[data-hc-events]').innerHTML = list.slice(0, 6).map(function (x) {
            var days = Math.round((x.t - today) / DAY);
            var when = days === 0 ? C.text.today : days === 1 ? C.text.tomorrow : C.text.inDays.replace(':n', days);
            return '<li><strong>' + escapeHtml(x.e.name) + '</strong><span>' + escapeHtml(label(x.y, x.e.month, x.e.day)) + '</span><span>'
                + escapeHtml(greg(x.t, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })) + '</span><mark>' + escapeHtml(when) + '</mark></li>';
        }).join('');
    }

    function renderHero() {
        var today = todayUtc(), h = hijri(today);
        document.querySelectorAll('[data-hc-hero-hijri]').forEach(function (el) { el.textContent = label(h.y, h.m, h.d); });
        document.querySelectorAll('[data-hc-hero-numeric]').forEach(function (el) { el.textContent = h.d + '/' + h.m + '/' + h.y; });
        document.querySelectorAll('[data-hc-hero-gregorian]').forEach(function (el) { el.textContent = greg(today, { day: 'numeric', month: 'long', year: 'numeric' }); });
    }

    function renderAll(keepMonth) {
        countrySelect.value = country;
        shiftSelect.value = String(offset);
        $('[data-hc-note]').textContent = C.text.countryNote.replace(':country', countryNames[country] || country);
        var h = hijri(todayUtc());
        render.apply(null, keepMonth && shown ? shown : [h.y, h.m]);
        renderEvents();
        renderHero();
    }

    countrySelect.addEventListener('change', function () {
        country = countrySelect.value;
        offset = C.offsets[country] || 0;
        store({ country: country, shift: offset });
        renderAll(true);
    });
    shiftSelect.addEventListener('change', function () {
        offset = parseInt(shiftSelect.value, 10) || 0;
        store({ country: country, shift: offset });
        renderAll(true);
    });
    $('[data-hc-prev]').addEventListener('click', function () { render.apply(null, prev(shown[0], shown[1])); });
    $('[data-hc-next]').addEventListener('click', function () { render.apply(null, next(shown[0], shown[1])); });
    $('[data-hc-today]').addEventListener('click', function () { renderAll(false); });

    ['[data-hc-prev]', '[data-hc-next]', '[data-hc-tools]'].forEach(function (sel) { $(sel).hidden = false; });
    renderAll(false);
})();
</script>
