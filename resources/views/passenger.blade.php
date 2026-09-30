<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ByahengPabama — Track Your Bus</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #FAFAF8;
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
    --card-bg: #FFFFFF;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'IBM Plex Sans', sans-serif;
    background: var(--bg);
    color: var(--ink);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
  }
  .app { max-width: 480px; margin: 0 auto; min-height: 100vh; background: var(--bg); display: flex; flex-direction: column; }

  header {
    padding: 20px 20px 16px;
    background: var(--primary);
    color: white;
  }
  header .brand { font-weight: 700; font-size: 18px; letter-spacing: -0.01em; }
  header .tagline { font-size: 13px; opacity: 0.85; margin-top: 2px; }

  .route-picker {
    padding: 16px 20px;
    background: white;
    border-bottom: 1px solid var(--border);
  }
  .route-picker label { font-size: 12px; color: var(--ink-soft); display: block; margin-bottom: 6px; }
  .route-select {
    width: 100%;
    padding: 12px 14px;
    font-family: inherit;
    font-size: 15px;
    font-weight: 500;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    background: var(--bg);
    color: var(--ink);
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%236B6B65' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
  }

  .list { flex: 1; padding: 16px 20px 32px; display: flex; flex-direction: column; gap: 12px; }
  .list-heading { font-size: 13px; color: var(--ink-soft); margin-bottom: 2px; display: flex; justify-content: space-between; align-items: baseline; }
  .list-heading .count { font-weight: 500; }

  .bus-card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
  }
  .bus-info { flex: 1; min-width: 0; }
  .bus-id-row { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
  .bus-id { font-weight: 600; font-size: 15px; }
  .status-badge {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 20px;
  }
  .status-badge.transit { background: var(--green-bg); color: var(--green); }
  .status-badge.incoming { background: var(--amber-bg); color: var(--amber); }
  .status-badge.terminal { background: var(--grey-bg); color: var(--grey); }

  .checkpoint-line { font-size: 13px; color: var(--ink-soft); }
  .checkpoint-line .cp-name { color: var(--ink); font-weight: 500; }
  .updated { font-size: 11px; color: var(--ink-soft); margin-top: 6px; }

  .eta-block { text-align: right; flex-shrink: 0; }
  .eta-value { font-family: 'IBM Plex Mono', monospace; font-size: 22px; font-weight: 600; color: var(--primary); line-height: 1; }
  .eta-unit { font-size: 11px; color: var(--ink-soft); margin-top: 3px; }

  .empty-note {
    text-align: center;
    padding: 40px 20px;
    color: var(--ink-soft);
    font-size: 13px;
  }

  footer {
    padding: 14px 20px;
    text-align: center;
    font-size: 11px;
    color: var(--ink-soft);
    border-top: 1px solid var(--border);
  }
</style>
</head>
<body>
<div class="app">
  <header>
    <div class="brand">ByahengPabama</div>
    <div class="tagline">Pabama Corporation — bus tracking &amp; fares</div>
  </header>

  <div class="route-picker">
    <label for="route">Route</label>
    <select class="route-select" id="route">
      <option>CDO Agora Terminal → Kibawe</option>
      <option>Kibawe → CDO Agora Terminal</option>
    </select>
  </div>

  <div class="list">
    <div class="list-heading">
      <span>Nearest buses on this route</span>
      <span class="count">3 active</span>
    </div>

    <div class="bus-card">
      <div class="bus-info">
        <div class="bus-id-row">
          <span class="bus-id">Bus 14</span>
          <span class="status-badge transit">In Transit</span>
        </div>
        <div class="checkpoint-line">Last seen at <span class="cp-name">Malaybalay</span></div>
        <div class="updated">Reported 6 min ago by Line Inspector</div>
      </div>
      <div class="eta-block">
        <div class="eta-value">18</div>
        <div class="eta-unit">min est.</div>
      </div>
    </div>

    <div class="bus-card">
      <div class="bus-info">
        <div class="bus-id-row">
          <span class="bus-id">Bus 07</span>
          <span class="status-badge incoming">Incoming</span>
        </div>
        <div class="checkpoint-line">Last seen at <span class="cp-name">Valencia</span></div>
        <div class="updated">Reported 2 min ago by Line Inspector</div>
      </div>
      <div class="eta-block">
        <div class="eta-value">6</div>
        <div class="eta-unit">min est.</div>
      </div>
    </div>

    <div class="bus-card">
      <div class="bus-info">
        <div class="bus-id-row">
          <span class="bus-id">Bus 22</span>
          <span class="status-badge terminal">At Terminal</span>
        </div>
        <div class="checkpoint-line">Waiting at <span class="cp-name">CDO Agora Terminal</span></div>
        <div class="updated">Reported 14 min ago by Line Inspector</div>
      </div>
      <div class="eta-block">
        <div class="eta-value">45</div>
        <div class="eta-unit">min est.</div>
      </div>
    </div>
  </div>

  <footer>Estimates based on the last reported checkpoint, not live GPS.</footer>
</div>
</body>
</html>
