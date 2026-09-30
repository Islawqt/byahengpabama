<x-guest-layout>
    <style>
        :root {
            --bg: #F5F5F2;
            --panel: #FFFFFF;
            --ink: #1A1A1A;
            --ink-soft: #6B6B65;
            --primary: #CC0000;
            --primary-dark: #A30000;
            --border: #E2E0DB;
        }
        body { background: var(--bg) !important; font-family: 'IBM Plex Sans', sans-serif !important; }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <div style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px;">
        <div style="width:100%; max-width:380px;">

            <div style="text-align:center; margin-bottom:24px;">
                <div style="display:inline-block; background:var(--primary); color:white; font-weight:700; font-size:18px; padding:10px 20px; border-radius:8px; letter-spacing:-0.01em;">
                    ByahengPabama
                </div>
                <div style="font-size:13px; color:var(--ink-soft); margin-top:10px;">Admin &amp; Line Inspector Login</div>
            </div>

            <div style="background:var(--panel); border:1px solid var(--border); border-radius:14px; padding:28px;">

                @if (session('status'))
                    <div style="background:#E9F4EE; color:#1F7A4D; font-size:13px; padding:10px 14px; border-radius:8px; margin-bottom:18px;">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div style="background:#FBECEC; color:var(--primary-dark); font-size:13px; padding:10px 14px; border-radius:8px; margin-bottom:18px;">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div style="margin-bottom:16px;">
                        <label for="email" style="display:block; font-size:12px; color:var(--ink-soft); margin-bottom:6px;">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                            style="width:100%; padding:12px 14px; font-family:inherit; font-size:15px; border:1.5px solid var(--border); border-radius:8px; background:var(--bg); color:var(--ink);">
                    </div>

                    <div style="margin-bottom:12px;">
                        <label for="password" style="display:block; font-size:12px; color:var(--ink-soft); margin-bottom:6px;">Password</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                            style="width:100%; padding:12px 14px; font-family:inherit; font-size:15px; border:1.5px solid var(--border); border-radius:8px; background:var(--bg); color:var(--ink);">
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:22px;">
                        <label style="display:flex; align-items:center; gap:6px; font-size:13px; color:var(--ink-soft);">
                            <input type="checkbox" name="remember">
                            Remember me
                        </label>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" style="font-size:13px; color:var(--primary); font-weight:600; text-decoration:none;">
                                Forgot password?
                            </a>
                        @endif
                    </div>

                    <button type="submit"
                        style="width:100%; padding:13px; border:none; border-radius:8px; background:var(--primary); color:white; font-family:inherit; font-size:15px; font-weight:600; cursor:pointer;">
                        Log in
                    </button>
                </form>

            </div>

            <div style="text-align:center; font-size:12px; color:var(--ink-soft); margin-top:18px;">
                Pabama Corporation — for staff use only
            </div>

        </div>
    </div>
</x-guest-layout>