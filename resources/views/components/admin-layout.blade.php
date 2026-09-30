@props(['title', 'active' => null])
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ByahengPabama — {{ $title }}</title>
@isset($refresh)<meta http-equiv="refresh" content="{{ $refresh }}">@endisset
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #F5F5F2;
    --panel: #FFFFFF;
    --ink: #1A1A1A;
    --ink-soft: #6B6B65;
    --primary: #CC0000;
    --primary-dark: #A30000;
    --green: #1F7A4D;
    --green-bg: #E9F4EE;
    --amber: #92650B;
    --amber-bg: #FBF1DE;
    --grey: #8A8A85;
    --grey-bg: #EFEFEC;
    --border: #E2E0DB;
    --sidebar: #1A1A1A;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'IBM Plex Sans', sans-serif;
    background: var(--bg);
    color: var(--ink);
    -webkit-font-smoothing: antialiased;
  }
  a { color: inherit; text-decoration: none; }
  .layout { display: flex; min-height: 100vh; }

  .sidebar {
    width: 220px;
    background: var(--sidebar);
    color: #E8E8E5;
    padding: 24px 0;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
  }
  .sidebar .brand { padding: 0 20px 24px; font-weight: 700; font-size: 16px; border-bottom: 1px solid #333331; margin-bottom: 16px; }
  .sidebar .brand .sub { display: block; font-size: 11px; color: #A3A39D; font-weight: 400; margin-top: 2px; }
  .nav-item {
    padding: 11px 20px;
    font-size: 14px;
    font-weight: 500;
    color: #C7C7C3;
    display: flex;
    align-items: center;
    gap: 10px;
    border-left: 3px solid transparent;
    background: none;
    border-top: none; border-right: none; border-bottom: none;
    font-family: inherit;
    width: 100%;
    text-align: left;
    cursor: pointer;
  }
  .nav-item:hover { color: white; }
  .nav-item.active { background: #262626; color: white; border-left-color: var(--primary); }
  .nav-divider { border-top: 1px solid #333331; margin: 16px 0; }
  .nav-user { padding: 0 20px 8px; font-size: 12px; color: #A3A39D; }
  .nav-user strong { display: block; color: #E8E8E5; font-weight: 600; font-size: 13px; }
  .sidebar .spacer { flex: 1; }

  .main { flex: 1; padding: 28px 36px; overflow-x: auto; min-width: 0; }
  .page-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 24px; }
  .page-title { font-size: 22px; font-weight: 700; letter-spacing: -0.01em; }
  .section-title { font-size: 16px; font-weight: 700; }
  .page-sub { font-size: 13px; color: var(--ink-soft); margin-top: 4px; }
  .btn {
    padding: 10px 18px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 8px;
    font-family: inherit;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    white-space: nowrap;
  }
  .btn:hover { background: var(--primary-dark); }
  .btn-ghost { background: none; color: var(--primary); padding: 0; font-size: 13px; font-weight: 600; border: none; font-family: inherit; cursor: pointer; }

  .stat-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin-bottom: 24px; }
  .stat-card { background: var(--panel); border: 1px solid var(--border); border-radius: 10px; padding: 16px 18px; }
  .stat-value { font-family: 'IBM Plex Mono', monospace; font-size: 24px; font-weight: 600; }
  .stat-label { font-size: 12px; color: var(--ink-soft); margin-top: 4px; }

  .table-wrap { overflow-x: auto; background: var(--panel); border: 1px solid var(--border); border-radius: 10px; }
  table { width: 100%; border-collapse: collapse; }
  thead th {
    text-align: left;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--ink-soft);
    padding: 12px 16px;
    border-bottom: 1px solid var(--border);
    font-weight: 600;
    white-space: nowrap;
  }
  tbody td { padding: 13px 16px; font-size: 14px; border-bottom: 1px solid var(--border); }
  tbody tr:last-child td { border-bottom: none; }
  .mono { font-family: 'IBM Plex Mono', monospace; font-size: 13px; }
  .muted { color: var(--ink-soft); }
  .empty { padding: 28px 16px; text-align: center; color: var(--ink-soft); font-size: 13px; }

  .status-badge { font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 20px; white-space: nowrap; }
  .status-badge.transit { background: var(--green-bg); color: var(--green); }
  .status-badge.incoming { background: var(--amber-bg); color: var(--amber); }
  .status-badge.terminal, .status-badge.arrived, .status-badge.none { background: var(--grey-bg); color: var(--grey); }
  .status-badge.admin { background: #FDE8E8; color: var(--primary); }

  .section-gap { margin-top: 32px; }
  .grid-2 { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; align-items: start; }

  .card { background: var(--panel); border: 1px solid var(--border); border-radius: 10px; padding: 20px; }
  .field { margin-bottom: 14px; }
  .field label { display: block; font-size: 12px; font-weight: 600; color: var(--ink-soft); margin-bottom: 6px; }
  .field input, .field select {
    width: 100%;
    padding: 10px 12px;
    font-family: inherit;
    font-size: 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    background: var(--bg);
    color: var(--ink);
  }
  .field input:focus, .field select:focus { outline: none; border-color: var(--primary); }
  .error { color: var(--primary); font-size: 12px; margin-top: 4px; }

  .flash { padding: 12px 16px; border-radius: 8px; font-size: 14px; margin-bottom: 20px; }
  .flash.ok { background: var(--green-bg); color: var(--green); }
  .flash.bad { background: #FDE8E8; color: var(--primary); }

  @media (max-width: 860px) {
    .layout { flex-direction: column; }
    .sidebar { width: 100%; padding: 16px 0 8px; }
    .sidebar .brand { padding-bottom: 12px; margin-bottom: 8px; }
    .sidebar nav { display: flex; overflow-x: auto; }
    .nav-item { width: auto; white-space: nowrap; border-left: none; border-bottom: 3px solid transparent; }
    .nav-item.active { border-bottom-color: var(--primary); }
    .nav-divider, .nav-user, .sidebar .spacer { display: none; }
    .main { padding: 20px 16px; }
    .grid-2 { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand">ByahengPabama<span class="sub">Admin — Pabama Corp.</span></div>
    <nav>
      <a class="nav-item {{ $active === 'tracking' ? 'active' : '' }}" href="{{ route('admin') }}">Bus Tracking</a>
      <a class="nav-item {{ $active === 'buses' ? 'active' : '' }}" href="{{ route('admin.buses.index') }}">Buses</a>
      <a class="nav-item {{ $active === 'routes' ? 'active' : '' }}" href="{{ route('admin.routes') }}">Routes &amp; Fares</a>
      <a class="nav-item {{ $active === 'accounts' ? 'active' : '' }}" href="{{ route('admin.accounts.index') }}">Accounts</a>
      <a class="nav-item" href="{{ route('inspector') }}">Inspector view</a>
      <a class="nav-item" href="{{ route('passenger') }}" target="_blank">Passenger view ↗</a>
    </nav>
    <div class="spacer"></div>
    <div class="nav-divider"></div>
    <div class="nav-user"><strong>{{ Auth::user()->name }}</strong>{{ Auth::user()->email }}</div>
    <a class="nav-item" href="{{ route('profile.edit') }}">Profile</a>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="nav-item" type="submit">Log out</button>
    </form>
  </aside>

  <main class="main">
    @if (session('status'))
      <div class="flash ok">{{ session('status') }}</div>
    @endif

    {{ $slot }}
  </main>
</div>
</body>
</html>
