@props([
    'label',
    'name',
    'options' => [],         // value => label
    'selected' => null,
    'placeholder' => null,   // first, empty option
    'hint' => null,
    'error' => null,
    'id' => null,
    'size' => null,          // lg
])
@php
    $id ??= 'f-'.preg_replace('/[^a-z0-9]+/i', '-', $name);
    $error ??= $errors->first($name);
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->join(' ');
    $current = (string) old($name, $selected);
@endphp
<div class="field">
    <label class="field-label" for="{{ $id }}">{{ $label }}</label>
    <div class="select-wrap">
        <select id="{{ $id }}" name="{{ $name }}" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => 'select'.($size ? ' select-'.$size : '')]) }}>
            @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $value => $text)
                <option value="{{ $value }}" @selected($current === (string) $value)>{{ $text }}</option>
            @endforeach
        </select>
    </div>
    @if ($hint)<p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @if ($error)<p class="field-error" id="{{ $id }}-error"><x-ui.icon name="alert" /><span>{{ $error }}</span></p>@endif
</div>
