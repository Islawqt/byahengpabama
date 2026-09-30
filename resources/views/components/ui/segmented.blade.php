@props(['label', 'name', 'options' => [], 'selected' => null])
{{-- A radio group shown as connected buttons. options: value => label --}}
<fieldset {{ $attributes->merge(['class' => 'fieldset']) }}>
    <legend class="field-label">{{ $label }}</legend>
    <div class="segmented">
        @foreach ($options as $value => $text)
            <label>
                <input class="choice-input" type="radio" name="{{ $name }}" value="{{ $value }}" @checked((string) old($name, $selected) === (string) $value)>
                <span class="segment">{{ $text }}</span>
            </label>
        @endforeach
    </div>
    @error($name)<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
</fieldset>
