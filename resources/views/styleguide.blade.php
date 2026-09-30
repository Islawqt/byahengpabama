<x-layouts.public title="Design system" width="page" description="ByahengPabama design tokens and components">
    <div class="section">
        <p class="eyebrow">Local only</p>
        <h1 class="mt-2 text-3xl">Design system</h1>
        <p class="lede mt-2 max-w-2xl">
            One set of tokens and components for the passenger, Line Inspector and admin screens.
            Switch the theme in the header to check both. Every colour pair below is also checked by
            <code>tests/Unit/DesignTokensTest.php</code>.
        </p>
        <nav class="mt-4 flex flex-wrap gap-2" aria-label="Sections">
            @foreach (['colours' => 'Colours', 'contrast' => 'Contrast', 'type' => 'Type', 'space' => 'Space & shape', 'buttons' => 'Buttons', 'status' => 'Status', 'forms' => 'Forms', 'feedback' => 'Feedback', 'layout' => 'Cards & bento', 'tables' => 'Tables', 'icons' => 'Icons'] as $id => $text)
                <a class="badge badge-brand" href="#{{ $id }}">{{ $text }}</a>
            @endforeach
        </nav>
    </div>

    {{-- Colours --}}
    <section class="section" id="colours" aria-labelledby="colours-h">
        <div class="section-header">
            <div>
                <h2 id="colours-h">Colours</h2>
                <p class="muted text-sm">The first swatch uses the live token, so it follows the theme menu.</p>
            </div>
        </div>
        <div class="card card-flush">
            <table class="data-table">
                <thead>
                    <tr><th>Live</th><th>Token</th><th>Light</th><th>Dark</th><th>Used for</th></tr>
                </thead>
                <tbody>
                    @foreach ($uses as $token => $use)
                        <tr>
                            <td data-label="Live"><span class="inline-block h-8 w-12 rounded-md border border-line-strong" style="background: var(--{{ $token }})"></span></td>
                            <td data-label="Token"><code>--{{ $token }}</code></td>
                            <td data-label="Light" class="num"><span class="inline-flex items-center gap-2"><span class="inline-block h-4 w-4 rounded border border-line-strong" style="background: {{ $themes['light'][$token] }}"></span>{{ $themes['light'][$token] }}</span></td>
                            <td data-label="Dark" class="num"><span class="inline-flex items-center gap-2"><span class="inline-block h-4 w-4 rounded border border-line-strong" style="background: {{ $themes['dark'][$token] }}"></span>{{ $themes['dark'][$token] }}</span></td>
                            <td data-label="Used for" class="muted">{{ $use }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Contrast --}}
    <section class="section" id="contrast" aria-labelledby="contrast-h">
        <div class="section-header">
            <div>
                <h2 id="contrast-h">Contrast (WCAG AA)</h2>
                <p class="muted text-sm">Text needs 4.5:1. Outlines and focus rings need 3:1.</p>
            </div>
        </div>
        <div class="card card-flush">
            <table class="data-table">
                <thead>
                    <tr><th>Sample</th><th>Pair</th><th>Used for</th><th class="num">Light</th><th class="num">Dark</th><th class="num">Needs</th></tr>
                </thead>
                <tbody>
                    @foreach ($contrast as $row)
                        <tr>
                            <td data-label="Sample">
                                <span class="inline-flex h-9 min-w-14 items-center justify-center rounded-md px-3 font-bold"
                                      style="color: var(--{{ $row['fg'] }}); background: var(--{{ $row['bg'] }}); {{ $row['min'] < 4.5 ? 'box-shadow: inset 0 0 0 3px var(--'.$row['fg'].')' : '' }}">Aa</span>
                            </td>
                            <td data-label="Pair"><code>{{ $row['fg'] }}</code> on <code>{{ $row['bg'] }}</code></td>
                            <td data-label="Used for" class="muted">{{ $row['use'] }}</td>
                            @foreach (['light', 'dark'] as $theme)
                                <td data-label="{{ ucfirst($theme) }}" class="num">
                                    <x-ui.badge :tone="$row[$theme] >= $row['min'] ? 'ok' : 'danger'">{{ number_format($row[$theme], 2) }}:1</x-ui.badge>
                                </td>
                            @endforeach
                            <td data-label="Needs" class="num">{{ number_format($row['min'], 1) }}:1</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Type --}}
    <section class="section" id="type" aria-labelledby="type-h">
        <div class="section-header"><h2 id="type-h">Type</h2></div>
        <div class="card">
            <p class="muted text-sm">System fonts only (Roboto on Android, Segoe UI on Windows): nothing to download. Numbers use tabular figures.</p>
            <dl class="mt-4 grid gap-4">
                @foreach ([['3xl', '32 / Bold', 'ETA 18 min'], ['2xl', '24 / Bold', 'Page title'], ['xl', '20 / Bold', 'Section title'], ['lg', '18 / Semibold', 'Card title, controls'], ['base', '16 / Regular', 'Body text: buses coming to Valencia'], ['sm', '14 / Regular', 'Secondary text: reported 6 min ago'], ['xs', '13 / Semibold caps', 'Eyebrow label']] as [$size, $spec, $sample])
                    <div class="grid gap-1 sm:grid-cols-[120px_1fr] sm:items-baseline">
                        <dt class="muted text-sm num">{{ $size }} · {{ $spec }}</dt>
                        <dd class="{{ $size === 'xs' ? 'eyebrow' : 'text-'.$size }} {{ in_array($size, ['3xl', '2xl', 'xl']) ? 'font-bold' : ($size === 'lg' ? 'font-semibold' : '') }}">{{ $sample }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Space & shape --}}
    <section class="section" id="space" aria-labelledby="space-h">
        <div class="section-header"><h2 id="space-h">Space &amp; shape</h2></div>
        <div class="bento">
            <div class="tile span-6">
                <h3>Spacing (4 px grid)</h3>
                <div class="mt-4 grid gap-2">
                    @foreach ([1 => 4, 2 => 8, 3 => 12, 4 => 16, 5 => 24, 6 => 32, 7 => 48] as $step => $px)
                        <div class="flex items-center gap-3 text-sm">
                            <code class="w-14">--s-{{ $step }}</code>
                            <span class="inline-block h-3 rounded-sm" style="width: var(--s-{{ $step }}); background: var(--brand)"></span>
                            <span class="muted num">{{ $px }} px</span>
                        </div>
                    @endforeach
                </div>
                <p class="field-hint mt-4">Tap targets: 48 px minimum, 56 px for inspector controls. Page gutter: 16 px.</p>
            </div>
            <div class="tile span-6">
                <h3>Radius &amp; elevation</h3>
                <div class="mt-4 flex flex-wrap gap-4">
                    @foreach (['sm' => '8 · inputs, buttons', 'md' => '12 · cards', 'lg' => '16 · bento tiles', 'pill' => 'pill · badges'] as $r => $label)
                        <div class="flex flex-col items-center gap-2 text-center">
                            <span class="block h-14 w-20 border-2 border-line-strong bg-surface-2" style="border-radius: var(--r-{{ $r }})"></span>
                            <span class="text-xs muted">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="field-hint mt-4">One shadow only, on admin tiles. No blur or glass effects.</p>
            </div>
        </div>
    </section>

    {{-- Buttons --}}
    <section class="section" id="buttons" aria-labelledby="buttons-h">
        <div class="section-header"><h2 id="buttons-h">Buttons</h2></div>
        <div class="card grid gap-5">
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button>Primary</x-ui.button>
                <x-ui.button variant="secondary">Secondary</x-ui.button>
                <x-ui.button variant="quiet">Quiet</x-ui.button>
                <x-ui.button variant="danger">Delete</x-ui.button>
                <x-ui.button disabled>Disabled</x-ui.button>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button size="sm" variant="secondary" icon="refresh">Small · 40 px</x-ui.button>
                <x-ui.button icon="bus">Default · 48 px</x-ui.button>
                <x-ui.button size="lg" icon-after="arrow-right">Large · 56 px</x-ui.button>
            </div>
            <div class="max-w-sm">
                <button class="btn btn-primary btn-lg btn-block" type="button" disabled aria-busy="true">
                    <span class="spinner" aria-hidden="true"></span><span>Saving…</span>
                </button>
                <p class="field-hint mt-2">Full width with a loading state: the inspector's confirm button after a tap.</p>
            </div>
        </div>
    </section>

    {{-- Status --}}
    <section class="section" id="status" aria-labelledby="status-h">
        <div class="section-header">
            <div>
                <h2 id="status-h">Status</h2>
                <p class="muted text-sm">Every tone also has its own marker shape, so status never relies on colour alone.</p>
            </div>
        </div>
        <div class="card grid gap-4">
            <div class="flex flex-wrap gap-2">
                @foreach ($statuses as $status)
                    <x-ui.status-badge :status="$status" />
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.badge tone="ok">ok</x-ui.badge>
                <x-ui.badge tone="warn">warn</x-ui.badge>
                <x-ui.badge tone="info">info</x-ui.badge>
                <x-ui.badge tone="neutral">neutral</x-ui.badge>
                <x-ui.badge tone="danger">danger</x-ui.badge>
                <x-ui.badge tone="brand">brand</x-ui.badge>
            </div>
        </div>
    </section>

    {{-- Forms --}}
    <section class="section" id="forms" aria-labelledby="forms-h">
        <div class="section-header"><h2 id="forms-h">Forms</h2></div>
        <div class="bento">
            <div class="tile span-6 grid gap-4">
                <x-ui.field label="Full name" name="sg_name" value="Jose Cañete" />
                <x-ui.field label="Email" name="sg_email" type="email" placeholder="name@example.com" hint="Used to log in. Never shown to passengers." />
                <x-ui.field label="Bus number" name="sg_bus" value="14" error="That bus number is already taken." />
                <x-ui.select label="I'm waiting at" name="sg_stop" :options="['1' => 'CDO Agora Terminal', '2' => 'Manolo Fortich', '3' => 'Malaybalay', '4' => 'Valencia']" selected="4" />
                <x-ui.field label="Message" name="sg_body" type="textarea" hint="Plain text, up to 2,000 characters." />
            </div>
            <div class="tile span-6 grid content-start gap-5">
                <x-ui.segmented label="Direction" name="sg_direction" :options="['1' => 'CDO → Kibawe', '2' => 'Kibawe → CDO']" selected="1" />
                <x-ui.choice-grid label="Bus" name="sg_bus_tile" :options="['07' => 'Bus 07', '14' => ['label' => 'Bus 14', 'sub' => 'last: Malaybalay'], '22' => 'Bus 22', '31' => 'Bus 31', '45' => 'Bus 45', '52' => 'Bus 52']" selected="14" :cols="3" />
                <x-ui.choice-grid label="Checkpoint passed" name="sg_checkpoint" :options="['MFT' => 'Manolo Fortich', 'MLY' => 'Malaybalay', 'VLC' => 'Valencia', 'MRG' => 'Maramag']" selected="MLY" :cols="2" />
            </div>
        </div>
    </section>

    {{-- Feedback --}}
    <section class="section" id="feedback" aria-labelledby="feedback-h">
        <div class="section-header"><h2 id="feedback-h">Alerts &amp; empty states</h2></div>
        <div class="bento">
            <div class="tile span-6 grid content-start gap-3">
                <x-ui.alert tone="ok" title="Bus 22 marked at Manolo Fortich" role="status">Passengers see it right away.</x-ui.alert>
                <x-ui.alert tone="info">Estimates are based on the last reported checkpoint, not live GPS.</x-ui.alert>
                <x-ui.alert tone="warn" title="Showing info from 2:14 PM">
                    <span class="inline-flex items-center gap-1">Connection lost. We'll keep trying.</span>
                </x-ui.alert>
                <x-ui.alert tone="danger" title="Couldn't save the report" role="alert">Check your connection and tap Mark again.</x-ui.alert>
            </div>
            <div class="tile span-6">
                <x-ui.empty title="No buses on their way yet" icon="bus">
                    Buses appear here once a Line Inspector reports them before your stop.
                    <x-slot:actions><x-ui.button variant="secondary" size="sm" icon="refresh">Check again</x-ui.button></x-slot:actions>
                </x-ui.empty>
            </div>
        </div>
    </section>

    {{-- Cards & bento --}}
    <section class="section" id="layout" aria-labelledby="layout-h">
        <div class="section-header">
            <div>
                <h2 id="layout-h">Cards &amp; bento</h2>
                <p class="muted text-sm">Bento tiles: 12 columns from 1024 px, 2 from 600 px, stacked on phones.</p>
            </div>
        </div>
        <div class="bento">
            <x-ui.stat class="span-3" label="Buses in service" value="10" />
            <x-ui.stat class="span-3" label="In transit now" value="4" tone="ok" />
            <x-ui.stat class="span-3" label="Reports today" value="37" />
            <x-ui.stat class="span-3" label="Need attention" value="3" tone="danger" hint="No report for 4+ hours" />
            <div class="tile span-8">
                <div class="card-header">
                    <div><p class="eyebrow">span-8</p><h3 class="card-title">Wide tile</h3></div>
                    <x-ui.button variant="secondary" size="sm">Action</x-ui.button>
                </div>
                <p class="muted text-sm">The corridor map and the bus table sit in tiles like this one.</p>
            </div>
            <div class="tile span-4">
                <p class="eyebrow">span-4</p>
                <h3 class="card-title">Narrow tile</h3>
                <p class="muted mt-2 text-sm">Alerts and the recent-reports feed.</p>
            </div>
        </div>
    </section>

    {{-- Tables --}}
    <section class="section" id="tables" aria-labelledby="tables-h">
        <div class="section-header">
            <div>
                <h2 id="tables-h">Tables</h2>
                <p class="muted text-sm">Below 600 px each row becomes a card with labels, so nothing scrolls sideways.</p>
            </div>
        </div>
        <div class="card card-flush">
            <table class="data-table">
                <thead><tr><th>Bus</th><th>Status</th><th>Last checkpoint</th><th>Reported by</th><th class="num">Time</th></tr></thead>
                <tbody>
                    @foreach ([['Bus 07', 'transit', 'Valencia', 'Rosa Domingo', '2:35 AM'], ['Bus 14', 'incoming', 'Malaybalay', 'Jose Cañete', '2:28 AM'], ['Bus 22', 'terminal', 'CDO Agora Terminal', 'Jose Cañete', '2:33 AM'], ['Bus 63', 'none', 'Maramag', 'Rosa Domingo', '9:37 PM']] as [$bus, $status, $where, $who, $time])
                        <tr>
                            <td data-label="Bus" class="font-semibold">{{ $bus }}</td>
                            <td data-label="Status"><x-ui.status-badge :status="$status" /></td>
                            <td data-label="Last checkpoint">{{ $where }}</td>
                            <td data-label="Reported by">{{ $who }}</td>
                            <td data-label="Time" class="num">{{ $time }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Icons --}}
    <section class="section" id="icons" aria-labelledby="icons-h">
        <div class="section-header"><h2 id="icons-h">Icons</h2></div>
        <div class="card">
            <ul class="grid grid-cols-3 gap-4 sm:grid-cols-6 lg:grid-cols-8">
                @foreach (['bus', 'pin', 'clock', 'refresh', 'check', 'check-circle', 'alert', 'info', 'wifi-off', 'arrow-right', 'chevron-down', 'x', 'sun', 'moon', 'monitor', 'theme'] as $icon)
                    <li class="flex flex-col items-center gap-2 text-center text-xs">
                        <x-ui.icon :name="$icon" class="h-6 w-6" />
                        <code>{{ $icon }}</code>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <x-slot:footer>
        <p>ByahengPabama design system · tokens in <code>resources/css/tokens.css</code>, components in <code>resources/views/components/ui</code></p>
    </x-slot:footer>
</x-layouts.public>
