<x-layouts.admin title="Settings" active="settings" heading="Settings" intro="Values used for arrival estimates and reports. Changes apply right away.">
    <x-ui.card class="max-w-3xl">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-5">
            @csrf @method('PUT')
            @foreach ($definitions as $key => $definition)
                @php($field = str_replace('.', '_', $key))
                @if (is_bool($definition['default']))
                    <div class="field">
                        <label class="check">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $values[$key]))>
                            <span class="font-semibold">{{ $definition['label'] }}</span>
                        </label>
                        <p class="field-hint">{{ $definition['hint'] }}</p>
                    </div>
                @else
                    <x-ui.field :label="$definition['label'].' ('.$definition['unit'].')'" :name="$field" type="number" inputmode="numeric"
                        :value="$values[$key]" :min="$definition['min']" :max="$definition['max']" required
                        :hint="$definition['hint'].' Default: '.$definition['default'].'.'" class="max-w-40" />
                @endif
            @endforeach
            <div><x-ui.button type="submit" data-busy-label="Saving…">Save settings</x-ui.button></div>
        </form>
    </x-ui.card>
</x-layouts.admin>
