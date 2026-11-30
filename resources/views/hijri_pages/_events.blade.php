<div class="surface table-wrap is-compact">
    <table>
        <thead><tr><th>{{ __('hijri_pages.occasion_col') }}</th><th>{{ __('hijri_pages.hijri_col') }}</th><th>{{ __('hijri_pages.gregorian_col') }}</th></tr></thead>
        <tbody>
        @foreach($events as $event)
            <tr>
                <td><strong>{{ __('hijri_pages.events.'.$event['key']) }}</strong></td>
                <td><a href="{{ $pages::url($locale, $event['year'], $event['month']) }}">{{ $pages->label($event['year'], $event['month'], $event['day']) }}</a></td>
                <td>{{ $event['date']->locale($locale)->isoFormat('dddd D MMMM YYYY') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
