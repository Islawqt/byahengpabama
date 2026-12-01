@php($admin = auth()->user()->isAdmin())
<x-dynamic-component :component="$admin ? 'layouts.admin' : 'layouts.staff'" title="Profile" active="profile" heading="{{ $admin ? 'Your profile' : '' }}">
    @unless ($admin)
        <h1 class="mb-5 text-2xl">Your profile</h1>
        @if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated']))
            <x-ui.alert tone="ok" class="mb-5" role="status">{{ session('status') }}</x-ui.alert>
        @endif
    @endunless

    <div class="grid max-w-2xl gap-6">
        @if ($admin)
            <section class="profile-hero">
                <span class="profile-hero-disc" aria-hidden="true">
                    @if ($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="" width="96" height="96">@else{{ $user->initials() }}@endif
                </span>
                <div class="min-w-0">
                    <p class="profile-hero-name">{{ $user->name }}</p>
                    <p class="profile-hero-meta">{{ __($user->role->label()) }} · {{ $user->email }}</p>
                    <p class="profile-hero-meta">Account since {{ $user->created_at?->format('F Y') ?? '—' }}</p>
                    {{-- Profile picture: pick a file and it uploads; cropped to a circle. --}}
                    <div class="profile-photo-actions">
                        <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" data-avatar-form>
                            @csrf
                            <label class="btn btn-secondary btn-sm btn-primary" for="avatar-file">
                                <span>{{ $user->avatar_path ? 'Change picture' : 'Add profile picture' }}</span>
                            </label>
                            <input id="avatar-file" class="sr-only" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-auto-submit>
                            <noscript><x-ui.button type="submit" size="sm">Upload</x-ui.button></noscript>
                        </form>
                        @if ($user->avatar_path)
                            <form method="POST" action="{{ route('profile.avatar.destroy') }}">
                                @csrf @method('DELETE')
                                <x-ui.button type="submit" variant="secondary" size="sm">Remove</x-ui.button>
                            </form>
                        @endif
                    </div>
                    @error('avatar')<p class="profile-hero-meta" style="color:#FF9494" role="alert">{{ $message }}</p>@enderror
                    @if (in_array(session('status'), ['avatar-updated', 'avatar-removed'], true))
                        <p class="profile-hero-meta" role="status">{{ session('status') === 'avatar-updated' ? 'Picture saved.' : 'Picture removed.' }}</p>
                    @endif
                    <p class="profile-hero-meta" style="font-size:12px">JPG, PNG or WebP, up to 4 MB. Only staff see it.</p>
                </div>
            </section>
        @endif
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
                <x-ui.field label="New password" name="password" :id="'pw-new'" revealable required autocomplete="new-password" hint="At least 10 characters." :error="$pw->first('password')" />
                <x-ui.field label="Confirm new password" name="password_confirmation" :id="'pw-confirm'" type="password" required autocomplete="new-password" :error="$pw->first('password_confirmation')" />
                <div><x-ui.button type="submit" data-busy-label="Saving…">Change password</x-ui.button></div>
            </form>
        </x-ui.card>

        <x-ui.card title="Removing your account">
            <p class="muted text-sm">Ask an admin to remove your account. Your reports keep your name so the records stay complete.</p>
        </x-ui.card>
    </div>
</x-dynamic-component>
