@php
    $selectedTime = old($name, $default);
    $selectedHour = substr($selectedTime, 0, 2);
    $selectedMinute = substr($selectedTime, 3, 2);
@endphp
<div data-shift-time-select role="group" aria-labelledby="{{ $name }}_label">
    <label id="{{ $name }}_label" for="{{ $name }}_hour">{{ $label }}</label>
    <div style="display:flex;align-items:center;gap:8px;margin-top:6px">
        <select id="{{ $name }}_hour" data-hour aria-label="{{ $label }}: giờ" required>
            @for ($hour = 0; $hour < 24; $hour++)
                @php($value = sprintf('%02d', $hour))
                <option value="{{ $value }}" @selected($selectedHour === $value)>{{ $value }}</option>
            @endfor
        </select>
        <span aria-hidden="true">:</span>
        <select id="{{ $name }}_minute" data-minute aria-label="{{ $label }}: phút" required>
            @for ($minute = 0; $minute < 60; $minute++)
                @php($value = sprintf('%02d', $minute))
                <option value="{{ $value }}" @selected($selectedMinute === $value)>{{ $value }}</option>
            @endfor
        </select>
    </div>
    <input type="hidden" name="{{ $name }}" value="{{ $selectedTime }}">
    <small class="muted">Chọn giờ (00–23) và phút (00–59).</small>
</div>
