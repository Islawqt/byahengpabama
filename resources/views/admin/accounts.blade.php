<x-layouts.admin title="Accounts" active="accounts" heading="Accounts" intro="Only admins create accounts. New accounts get a temporary password that the person must change when they first log in.">
    @error('account')<x-ui.alert tone="danger" class="mb-5" role="alert">{{ $message }}</x-ui.alert>@enderror

    <div class="bento">
        <x-ui.card flush class="span-8" title="Staff accounts">
            <table class="data-table" data-stack="md">
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th class="num">Reports</th><th></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        @php($bag = $errors->getBag('reset'.$user->id))
                        <tr>
                            <td data-label="Name">
                                <span class="font-semibold">{{ $user->name }}</span>
                                @if ($user->is(auth()->user()))<span class="muted">(you)</span>@endif
                                @if ($user->must_change_password)<br><x-ui.badge tone="warn">Temporary password</x-ui.badge>@endif
                            </td>
                            <td data-label="Email" style="overflow-wrap: anywhere">{{ $user->email }}</td>
                            <td data-label="Role"><x-ui.badge :tone="$user->isAdmin() ? 'brand' : 'neutral'">{{ $user->role->label() }}</x-ui.badge></td>
                            <td data-label="Reports" class="num">{{ $user->checkpoint_reports_count }}</td>
                            <td>
                                @unless ($user->is(auth()->user()))
                                    <details class="inline-details" @if ($bag->any()) open @endif>
                                        <summary class="btn btn-secondary btn-sm">Manage</summary>
                                        <form method="POST" action="{{ route('admin.accounts.password', $user) }}" class="mt-3 grid gap-3" style="min-width: 230px">
                                            @csrf @method('PUT')
                                            <p class="field-hint">Forgot their password? Set a temporary one; they choose their own at next login.</p>
                                            <x-ui.field label="Temporary password" name="password" :id="'reset-'.$user->id" revealable required autocomplete="new-password" :error="$bag->first('password')" />
                                            <x-ui.field label="Confirm" name="password_confirmation" :id="'reset-c-'.$user->id" type="password" required autocomplete="new-password" />
                                            <x-ui.button type="submit" size="sm">Reset password</x-ui.button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.accounts.destroy', $user) }}" class="mt-3"
                                              onsubmit="return confirm('Delete the account for {{ addslashes($user->name) }}? Their past reports are kept.');">
                                            @csrf @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="sm">Delete account</x-ui.button>
                                        </form>
                                    </details>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        <x-ui.card class="span-4" title="Create an account">
            <form method="POST" action="{{ route('admin.accounts.store') }}" class="grid gap-4">
                @csrf
                <x-ui.field label="Full name" name="name" required />
                <x-ui.field label="Email" name="email" type="email" required inputmode="email" hint="They log in with this." />
                <x-ui.select label="Role" name="role" :options="collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" selected="inspector" />
                <x-ui.field label="Temporary password" name="password" revealable required autocomplete="new-password" hint="At least 10 characters. Give it to them in person; they'll change it at first login." />
                <x-ui.field label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" />
                <x-ui.button type="submit" data-busy-label="Creating…">Create account</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.admin>
