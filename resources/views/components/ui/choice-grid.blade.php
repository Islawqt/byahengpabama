@props([
    'label',
    'name',
    'options' => [],   // value => label, or value => ['label' => ..., 'sub' => ...]
    'selected' => null,
    'cols' => 3,
])
<fieldset {{ $attributes->merge(['class' => 'fieldset']) }}>
    <legend class="field-label">{{ $label }}</legend>
    <div class="choice-grid" style="--cols: {{ $cols }}">
        @foreach ($options as $value => $option)
            @php($option = is_array($option) ? $option : ['label' => $option])
            <label>
                <input class="choice-input" type="radio" name="{{ $name }}" value="{{ $value }}" @checked((string) old($name, $selected) === (string) $value)>
                <span class="choice">
                    <span>{{ $option['label'] }}</span>
                    @if (! empty($option['sub']))<span class="choice-sub">{{ $option['sub'] }}</span>@endif
                </span>
            </label>
        @endforeach
    </div>
    @error($name)<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
</fieldset>
