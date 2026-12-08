{{-- Temporary, for testing: quick links between the passenger, inspector and
     admin views. Admins only, and only when TEST_LINKS=true in .env. --}}
@if (config('app.test_links') && auth()->user()?->isAdmin() && ! request()->routeIs('admin', 'admin.*'))
    <aside class="test-links" data-test-links hidden aria-label="Test links">
        <p class="test-links-head"><span>Test links · admins only</span>
            <button type="button" data-test-links-close aria-label="Hide test links">×</button></p>
        <nav>
            <a href="{{ route('welcome') }}" @if (request()->routeIs('welcome')) aria-current="page" @endif>Home</a>
            <a href="{{ route('passenger') }}" @if (request()->routeIs('passenger')) aria-current="page" @endif>Track a bus</a>
            <a href="{{ route('fares') }}" @if (request()->routeIs('fares')) aria-current="page" @endif>Fares</a>
            <a href="{{ route('announcements.index') }}" @if (request()->routeIs('announcements.*')) aria-current="page" @endif>News</a>
            <a href="{{ route('inspector') }}" @if (request()->routeIs('inspector', 'inspector.*')) aria-current="page" @endif>Inspector</a>
            <a href="{{ route('admin') }}">Admin</a>
        </nav>
    </aside>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var box = document.querySelector('[data-test-links]'), key = 'bp-test-links-hidden';
        try { if (sessionStorage.getItem(key)) return; } catch (e) {}
        box.hidden = false;
        box.querySelector('[data-test-links-close]').addEventListener('click', function () {
            box.hidden = true;
            try { sessionStorage.setItem(key, '1'); } catch (e) {}
        });
    })();
    </script>
@endif
