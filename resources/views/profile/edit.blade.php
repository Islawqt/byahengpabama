@php($admin = auth()->user()->isAdmin())
<x-dynamic-component :component="$admin ? 'layouts.admin' : 'layouts.staff'" title="Profile" heading="{{ $admin ? 'Your profile' : '' }}">
    @unless ($admin)
        <h1 class="mb-5 text-2xl">Your profile</h1>
        @if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated']))
            <x-ui.alert tone="ok" class="mb-5" role="status">{{ session('status') }}</x-ui.alert>
        @endif
    @endunless

    <div class="grid max-w-2xl gap-6">
        <x-ui.card title="Name and email">
            @if (session('status') === 'profile-updated')
                <x-ui.alert tone="ok" class="mb-4" role="status">Saved.</x-ui.alert>
            @endif
            <form method="POST" action="{{ route('profile.update') }}" class="grid gap-4">
                @csrf @method('PATCH')
                <x-ui.field label="Full name" name="name" :value="$user->name" required autocomplete="name" />
                <x-ui.field label="Email" name="email" type="email" :value="$user->email" required autocomplete="username" hint="You log in with this." />
                <div><x-ui.button type="submit" data-busy-label="Saving…">Save</x-ui.button></div>
            </form>
        </x-ui.card>

        <x-ui.card title="Password">
            @if (session('status') === 'password-updated')
                <x-ui.alert tone="ok" class="mb-4" role="status">Password changed.</x-ui.alert>
            @endif
            @php($pw = $errors->getBag('updatePassword'))
            <form method="POST" action="{{ route('password.update') }}" class="grid gap-4">
                @csrf @method('PUT')
                <x-ui.field label="Current password" name="current_password" :id="'pw-current'" revealable required autocomplete="current-password" :error="$pw->first('current_password')" />
                <x-ui.field label="New password" name="password" :id="'pw-new'" revealable required autocomplete="new-password" hint="At least 8 characters." :error="$pw->first('password')" />
                <x-ui.field label="Confirm new password" name="password_confirmation" :id="'pw-confirm'" type="password" required autocomplete="new-password" :error="$pw->first('password_confirmation')" />
                <div><x-ui.button type="submit" data-busy-label="Saving…">Change password</x-ui.button></div>
            </form>
        </x-ui.card>

        @php($del = $errors->getBag('userDeletion'))
        <x-ui.card title="Delete your account">
            <p class="muted text-sm">This removes your login. Reports you filed are kept. You can't undo this.</p>
            <details class="inline-details mt-4" @if ($del->any()) open @endif>
                <summary class="btn btn-danger">Delete my account…</summary>
                <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 grid max-w-sm gap-4">
                    @csrf @method('DELETE')
                    <x-ui.field label="Enter your password to confirm" name="password" :id="'delete-password'" type="password" required autocomplete="current-password" :error="$del->first('password')" />
                    <div><x-ui.button type="submit" variant="danger">Delete my account</x-ui.button></div>
                </form>
            </details>
        </x-ui.card>
    </div>
</x-dynamic-component>
