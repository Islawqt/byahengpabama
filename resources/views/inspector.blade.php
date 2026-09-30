<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ByahengPabama — Line Inspector</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #121212;
    --panel: #1C1C1C;
    --ink: #F2F2F0;
    --ink-soft: #A3A39D;
    --primary: #E53E3E;
    --primary-dark: #C53030;
    --green: #34A570;
    --border: #333331;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'IBM Plex Sans', sans-serif;
    background: var(--bg);
    color: var(--ink);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
  }
  .app { max-width: 480px; margin: 0 auto; min-height: 100vh; display: flex; flex-direction: column; }

  header { padding: 18px 20px; border-bottom: 1px solid var(--border); }
  header .role { font-size: 11px; color: var(--primary); font-weight: 600; }
  header .brand { font-weight: 700; font-size: 17px; margin-top: 2px; }

  .field-group { padding: 20px 20px 0; }
  .field-label { font-size: 12px; color: var(--ink-soft); margin-bottom: 8px; display: block; }

  .select-big {
    width: 100%;
    padding: 16px;
    font-family: inherit;
    font-size: 17px;
    font-weight: 600;
    border: 1.5px solid var(--border);
    border-radius: 10px;
    background: var(--panel);
    color: var(--ink);
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' stroke='%23A3A39D' stroke-width='1.8' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 16px center;
  }

  .checkpoint-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-top: 8px;
  }
  .checkpoint-btn {
    padding: 20px 12px;
    border-radius: 10px;
    border: 1.5px solid var(--border);
    background: var(--panel);
    color: var(--ink);
    font-family: inherit;
    font-size: 15px;
    font-weight: 600;
    text-align: center;
  }
  .checkpoint-btn.selected {
    border-color: var(--primary);
    background: rgba(229, 62, 62, 0.12);
    color: var(--primary);
  }

  .confirm-btn {
    margin: 28px 20px 12px;
    padding: 20px;
    border: none;
    border-radius: 12px;
    background: var(--primary);
    color: white;
    font-family: inherit;
    font-size: 17px;
    font-weight: 700;
    letter-spacing: -0.01em;
  }

  .log-section { padding: 8px 20px 32px; flex: 1; }
  .log-heading { font-size: 12px; color: var(--ink-soft); margin-bottom: 10px; }
  .log-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 0;
    border-bottom: 1px solid var(--border);
    font-size: 14px;
  }
  .log-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--green); flex-shrink: 0; }
  .log-text { flex: 1; }
  .log-text .log-bus { font-weight: 600; }
  .log-time { font-family: 'IBM Plex Mono', monospace; font-size: 12px; color: var(--ink-soft); }
</style>
</head>
<body>
<div class="app">
  <header>
    <div class="role">LINE INSPECTOR</div>
    <div class="brand">ByahengPabama Checkpoint Report</div>
  </header>

  <div class="field-group">
    <span class="field-label">Bus number</span>
    <select class="select-big">
      <option>Bus 14</option>
      <option>Bus 07</option>
      <option>Bus 22</option>
    </select>
  </div>

  <div class="field-group">
    <span class="field-label">Checkpoint passed</span>
    <div class="checkpoint-grid">
      <button class="checkpoint-btn">Manolo Fortich</button>
      <button class="checkpoint-btn selected">Malaybalay</button>
      <button class="checkpoint-btn">Valencia</button>
      <button class="checkpoint-btn">Maramag</button>
      <button class="checkpoint-btn">Don Carlos</button>
      <button class="checkpoint-btn">Kibawe</button>
    </div>
  </div>

  <button class="confirm-btn">Mark Bus 14 at Malaybalay</button>

  <div class="log-section">
    <div class="log-heading">Your recent reports today</div>
    <div class="log-item">
      <span class="log-dot"></span>
      <span class="log-text"><span class="log-bus">Bus 07</span> — Valencia</span>
      <span class="log-time">2 min ago</span>
    </div>
    <div class="log-item">
      <span class="log-dot"></span>
      <span class="log-text"><span class="log-bus">Bus 22</span> — CDO Agora Terminal</span>
      <span class="log-time">14 min ago</span>
    </div>
    <div class="log-item">
      <span class="log-dot"></span>
      <span class="log-text"><span class="log-bus">Bus 14</span> — Manolo Fortich</span>
      <span class="log-time">31 min ago</span>
    </div>
  </div>
</div>
</body>
</html>
