<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ByahengPabama — Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #F5F5F2;
    --panel: #FFFFFF;
    --ink: #1A1A1A;
    --ink-soft: #6B6B65;
    --primary: #CC0000;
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
  .layout { display: flex; min-height: 100vh; }

  .sidebar {
    width: 220px;
    background: var(--sidebar);
    color: #E8E8E5;
    padding: 24px 0;
    flex-shrink: 0;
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
  }
  .nav-item.active { background: #262626; color: white; border-left-color: var(--primary); }

  .main { flex: 1; padding: 28px 36px; overflow-x: auto; }
  .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; }
  .page-title { font-size: 22px; font-weight: 700; letter-spacing: -0.01em; }
  .page-sub { font-size: 13px; color: var(--ink-soft); margin-top: 4px; }
  .add-btn {
    padding: 10px 18px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 8px;
    font-family: inherit;
    font-weight: 600;
    font-size: 13px;
  }

  .stat-row { display: flex; gap: 14px; margin-bottom: 24px; }
  .stat-card { background: var(--panel); border: 1px solid var(--border); border-radius: 10px; padding: 16px 18px; flex: 1; }
  .stat-value { font-family: 'IBM Plex Mono', monospace; font-size: 24px; font-weight: 600; }
  .stat-label { font-size: 12px; color: var(--ink-soft); margin-top: 4px; }

  table { width: 100%; border-collapse: collapse; background: var(--panel); border: 1px solid var(--border); border-radius: 10px; overflow: hidden; }
  thead th {
    text-align: left;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--ink-soft);
    padding: 12px 16px;
    border-bottom: 1px solid var(--border);
    font-weight: 600;
  }
  tbody td { padding: 13px 16px; font-size: 14px; border-bottom: 1px solid var(--border); }
  tbody tr:last-child td { border-bottom: none; }
  .mono { font-family: 'IBM Plex Mono', monospace; font-size: 13px; }

  .status-badge { font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 20px; }
  .status-badge.transit { background: var(--green-bg); color: var(--green); }
  .status-badge.incoming { background: var(--amber-bg); color: var(--amber); }
  .status-badge.terminal { background: var(--grey-bg); color: var(--grey); }

  .section-gap { margin-top: 32px; }
  .edit-link { color: var(--primary); font-size: 13px; font-weight: 600; }
</style>
</head>
<body>
<div class="layout">
  <div class="sidebar">
    <div class="brand">ByahengPabama<span class="sub">Admin — Pabama Corp.</span></div>
    <div class="nav-item active">Bus Tracking</div>
    <div class="nav-item">Routes &amp; Checkpoints</div>
    <div class="nav-item">Fare Matrix</div>
    <div class="nav-item">Line Inspectors</div>
    <div class="nav-item">Accounts</div>
  </div>

  <div class="main">
    <div class="page-header">
      <div>
        <div class="page-title">Bus Tracking</div>
        <div class="page-sub">Live status from Line Inspector checkpoint reports</div>
      </div>
      <button class="add-btn">+ Add Bus</button>
    </div>

    <div class="stat-row">
      <div class="stat-card"><div class="stat-value">18</div><div class="stat-label">Active buses today</div></div>
      <div class="stat-card"><div class="stat-value">6</div><div class="stat-label">Checkpoints on route</div></div>
      <div class="stat-card"><div class="stat-value">142</div><div class="stat-label">Reports logged today</div></div>
      <div class="stat-card"><div class="stat-value">4</div><div class="stat-label">Line Inspectors on duty</div></div>
    </div>

    <table>
      <thead>
        <tr>
          <th>Bus</th>
          <th>Route</th>
          <th>Status</th>
          <th>Last checkpoint</th>
          <th>Reported by</th>
          <th>Time</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="mono">Bus 14</td>
          <td>CDO → Kibawe</td>
          <td><span class="status-badge transit">In Transit</span></td>
          <td>Malaybalay</td>
          <td>J. Cañete</td>
          <td class="mono">10:42 AM</td>
          <td><a class="edit-link" href="#">Edit</a></td>
        </tr>
        <tr>
          <td class="mono">Bus 07</td>
          <td>CDO → Kibawe</td>
          <td><span class="status-badge incoming">Incoming</span></td>
          <td>Valencia</td>
          <td>R. Domingo</td>
          <td class="mono">10:46 AM</td>
          <td><a class="edit-link" href="#">Edit</a></td>
        </tr>
        <tr>
          <td class="mono">Bus 22</td>
          <td>Kibawe → CDO</td>
          <td><span class="status-badge terminal">At Terminal</span></td>
          <td>CDO Agora Terminal</td>
          <td>M. Villaflor</td>
          <td class="mono">10:34 AM</td>
          <td><a class="edit-link" href="#">Edit</a></td>
        </tr>
      </tbody>
    </table>

    <div class="section-gap">
      <div class="page-header">
        <div>
          <div class="page-title" style="font-size:16px;">Fare Matrix</div>
          <div class="page-sub">LTFRB-based — ₱2.45/km, ₱12 minimum fare</div>
        </div>
        <a class="edit-link" href="#">Edit rates</a>
      </div>
      <table>
        <thead>
          <tr><th>From</th><th>To</th><th>Distance</th><th>Regular fare</th><th>Discounted fare</th></tr>
        </thead>
        <tbody>
          <tr><td>CDO Agora Terminal</td><td>Manolo Fortich</td><td class="mono">28 km</td><td class="mono">₱68.60</td><td class="mono">₱54.88</td></tr>
          <tr><td>CDO Agora Terminal</td><td>Malaybalay</td><td class="mono">92 km</td><td class="mono">₱225.40</td><td class="mono">₱180.32</td></tr>
          <tr><td>CDO Agora Terminal</td><td>Valencia</td><td class="mono">108 km</td><td class="mono">₱264.60</td><td class="mono">₱211.68</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
