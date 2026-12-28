<form class="availability-manager" method="POST" action="{{ route('photographer.availability.store') }}" data-availability-manager>
    @csrf
    <section class="panel availability-mode-panel">
        <div class="panel-heading"><div><span class="eyebrow">Your booking preferences</span><h2>Availability mode</h2></div></div>
        <div class="availability-mode-options">
            <label class="availability-mode-option"><input type="radio" name="availability_mode" value="always" @checked($availabilityMode === 'always')><span><strong>Always available</strong><small>Open every day, all hours. Block personal days in the calendar below.</small></span></label>
            <label class="availability-mode-option"><input type="radio" name="availability_mode" value="custom" @checked($availabilityMode === 'custom')><span><strong>Custom schedule</strong><small>Choose your working days and hours. Customers can book within those hours.</small></span></label>
        </div>
    </section>

    <section class="panel weekly-hours-panel" data-weekly-hours @if($availabilityMode !== 'custom') hidden @endif>
        <div class="panel-heading"><div><span class="eyebrow">Optional · Part-time mode</span><h2>Weekly working hours</h2></div></div>
        <div class="weekly-hours-list">
            @foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'] as $day => $label)
                @php($hours = $weeklySchedule[$day] ?? ['enabled' => false, 'start' => '09:00', 'end' => '17:00'])
                <div class="weekly-hours-row"><label class="weekly-day"><input type="checkbox" name="weekly_schedule[{{ $day }}][enabled]" value="1" @checked($hours['enabled'] ?? false)><span>{{ $label }}</span></label><label class="field"><span>From</span><input type="time" name="weekly_schedule[{{ $day }}][start]" value="{{ $hours['start'] ?? '09:00' }}"></label><label class="field"><span>Until</span><input type="time" name="weekly_schedule[{{ $day }}][end]" value="{{ $hours['end'] ?? '17:00' }}"></label></div>
            @endforeach
        </div>
    </section>

    <section class="panel availability-calendar-panel">
        <div class="panel-heading"><div><span class="eyebrow">Works with both modes</span><h2>Date overrides</h2><p>Mark personal days unavailable. Booked days are locked automatically once you accept a booking.</p></div><label class="field month-picker"><span>Month</span><input type="month" name="month" value="{{ $availabilityMonth }}" data-calendar-month></label></div>
        <div class="calendar-legend"><span><i class="legend-open"></i> Open</span><span><i class="legend-unavailable"></i> Unavailable</span><span><i class="legend-booked"></i> Booked · locked</span></div>
        <div class="availability-calendar" role="group" aria-label="Unavailable date overrides">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)<span class="calendar-weekday">{{ $weekday }}</span>@endforeach
            @foreach ($calendarWeeks as $week)
                @foreach ($week as $date)
                    <label class="calendar-day @if(!$date['in_month']) outside-month @endif @if($date['booked']) booked-day @elseif($date['unavailable']) unavailable-day @endif @if($date['disabled']) disabled-day @endif">
                        @if ($date['in_month'] && !$date['booked'] && !$date['disabled'])<input type="checkbox" name="unavailable_dates[]" value="{{ $date['date'] }}" @checked($date['unavailable'])>@endif
                        <span>{{ $date['number'] }}</span>
                        @if ($date['booked'])<small>Booked</small>@elseif ($date['unavailable'])<small>Unavailable</small>@elseif ($date['in_month'])<small>Open</small>@endif
                    </label>
                @endforeach
            @endforeach
        </div>
    </section>

    <div class="availability-save"><p>Changes apply to new bookings. Existing booked sessions stay protected.</p><button class="button button-dark" type="submit">Save Availability</button></div>
</form>
