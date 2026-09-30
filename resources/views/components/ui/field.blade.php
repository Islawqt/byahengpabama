@props([
    'label',
    'name',
    'type' => 'text',        // any input type, or "textarea"
    'value' => null,
    'hint' => null,
    'error' => null,         // defaults to the validation error for $name
    'id' => null,
    'size' => null,          // lg
    'revealable' => false,   // password with a Show/Hide button
])
@php
    $id ??= 'f-'.preg_replace('/[^a-z0-9]+/i', '-', $name);
    $error ??= $errors->first($name);
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->join(' ');
    $current = $type === 'password' ? null : old($name, $value);
    $classes = 'input'.($size ? ' input-'.$size : '');
@endphp
<div class="field">
    <label class="field-label" for="{{ $id }}">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => $classes]) }}>{{ $current }}</textarea>
    @elseif ($revealable)
        <div class="input-reveal">
            <input id="{{ $id }}" name="{{ $name }}" type="password" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => $classes]) }}>
            <button type="button" class="reveal-btn" data-reveal="{{ $id }}" data-show="{{ __('Show') }}" data-hide="{{ __('Hide') }}" aria-controls="{{ $id }}" aria-pressed="false">{{ __('Show') }}</button>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($current !== null) value="{{ $current }}" @endif @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => $classes]) }}>
    @endif
    @if ($hint)<p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @if ($error)<p class="field-error" id="{{ $id }}-error"><x-ui.icon name="alert" /><span>{{ $error }}</span></p>@endif
</div>
