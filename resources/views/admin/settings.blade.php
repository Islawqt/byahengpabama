<x-layouts.admin title="Settings" active="settings" heading="Settings" intro="Values used for arrival estimates and reports, and Pabama's details shown to passengers. Changes apply right away.">
    <x-ui.card title="Your profile" subtitle="Your picture, name, email and password." class="max-w-3xl mb-5">
        <div class="flex flex-wrap items-center gap-4">
            <span class="admin-avatar" style="width:56px;height:56px;font-size:1.25rem;overflow:hidden" aria-hidden="true">@if (auth()->user()->avatarUrl())<img src="{{ auth()->user()->avatarUrl() }}" alt="" width="56" height="56" style="width:100%;height:100%;object-fit:cover">@else{{ auth()->user()->initials() }}@endif</span>
            <div class="min-w-0 flex-1"><p class="font-semibold">{{ auth()->user()->name }}</p><p class="muted text-sm">{{ auth()->user()->email }}</p></div>
            <x-ui.button variant="secondary" :href="route('profile.edit')">Edit profile</x-ui.button>
        </div>
    </x-ui.card>
    <x-ui.card title="This device" subtitle="Only for this phone or computer. Nothing is saved to the system." class="max-w-3xl mb-5">
        <div class="grid gap-5">
            <div>
                <p class="field-label">Theme</p>
                <div class="pref-pills" role="group" aria-label="Theme">
                    <button type="button" data-pref-theme="light">Light</button>
                    <button type="button" data-pref-theme="dark">Dark</button>
                    <button type="button" data-pref-theme="system">Same as device</button>
                </div>
                <p class="field-hint">Like the switch at the top: lasts until the browser is closed.</p>
            </div>
            <div>
                <p class="field-label">Text size</p>
                <div class="pref-pills" role="group" aria-label="Text size">
                    <button type="button" data-pref-text="s" style="font-size:.85rem">S</button>
                    <button type="button" data-pref-text="m">M</button>
                    <button type="button" data-pref-text="l" style="font-size:1.1rem">L</button>
                    <button type="button" data-pref-text="xl" style="font-size:1.25rem">XL</button>
                </div>
                <p class="field-hint">Bigger text on every page of ByahengPabama on this device, for easier reading.</p>
            </div>
        </div>
    </x-ui.card>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-5 max-w-3xl">
        @csrf @method('PUT')
        @foreach ($groups as $group => $keys)
            <x-ui.card :title="$group" :id="\Illuminate\Support\Str::slug($group)">
                <div class="grid gap-5">
                    @foreach ($keys as $key)
                        @php($definition = $definitions[$key])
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
                        @elseif (is_string($definition['default']))
                            <x-ui.field :label="$definition['label']" :name="$field" :value="$values[$key]" :maxlength="$definition['max']"
                                :hint="$definition['hint'].' Leave empty to show: '.$definition['default'].'.'" />
                        @else
                            <x-ui.field :label="$definition['label'].' ('.$definition['unit'].')'" :name="$field" type="number" inputmode="numeric"
                                :value="$values[$key]" :min="$definition['min']" :max="$definition['max']" required
                                :hint="$definition['hint'].' Default: '.$definition['default'].'.'" class="max-w-40" />
                        @endif
                    @endforeach
                </div>
            </x-ui.card>
        @endforeach
        <div><x-ui.button type="submit" data-busy-label="Saving…">Save settings</x-ui.button></div>
    </form>
</x-layouts.admin>
