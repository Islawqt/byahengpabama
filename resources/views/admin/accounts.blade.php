<x-admin-layout title="Accounts" active="accounts">
  <div class="page-header">
    <div>
      <div class="page-title">Accounts</div>
      <div class="page-sub">Only admins can create accounts. Line Inspectors log checkpoints; admins manage everything.</div>
    </div>
  </div>

  @error('account')<div class="flash bad">{{ $message }}</div>@enderror

  <div class="grid-2">
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Name</th><th>Email</th><th>Role</th><th>Reports</th><th></th></tr>
        </thead>
        <tbody>
          @foreach ($users as $user)
            <tr>
              <td>{{ $user->name }} @if ($user->is(Auth::user()))<span class="muted">(you)</span>@endif</td>
              <td class="mono">{{ $user->email }}</td>
              <td><span class="status-badge {{ $user->isAdmin() ? 'admin' : 'none' }}">{{ $user->role->label() }}</span></td>
              <td class="mono">{{ $user->checkpoint_reports_count }}</td>
              <td>
                @unless ($user->is(Auth::user()))
                  <form method="POST" action="{{ route('admin.accounts.destroy', $user) }}"
                        onsubmit="return confirm('Delete the account for {{ addslashes($user->name) }}? Their past reports are kept.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn-ghost" type="submit">Delete</button>
                  </form>
                @endunless
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <form class="card" method="POST" action="{{ route('admin.accounts.store') }}">
      @csrf
      <div class="section-title" style="margin-bottom:16px;">Create an account</div>
      <div class="field">
        <label for="name">Full name</label>
        <input id="name" name="name" value="{{ old('name') }}" required>
        @error('name')<div class="error">{{ $message }}</div>@enderror
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required>
        @error('email')<div class="error">{{ $message }}</div>@enderror
      </div>
      <div class="field">
        <label for="role">Role</label>
        <select id="role" name="role">
          @foreach ($roles as $role)
            <option value="{{ $role->value }}" @selected(old('role', 'inspector') === $role->value)>{{ $role->label() }}</option>
          @endforeach
        </select>
        @error('role')<div class="error">{{ $message }}</div>@enderror
      </div>
      <div class="field">
        <label for="password">Temporary password</label>
        <input id="password" type="password" name="password" required autocomplete="new-password">
        @error('password')<div class="error">{{ $message }}</div>@enderror
      </div>
      <div class="field">
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
      </div>
      <button class="btn" type="submit">Create account</button>
      <div class="page-sub" style="margin-top:10px;">Share the password with them directly. They can change it under Profile after logging in.</div>
    </form>
  </div>
</x-admin-layout>
