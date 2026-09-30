<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ByahengPabama — Track Your Bus, Know Your Fare</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #FAFAF8;
    --ink: #1A1A1A;
    --ink-soft: #6B6B65;
    --primary: #CC0000;
    --primary-dark: #A30000;
    --border: #E2E0DB;
    --card: #FFFFFF;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'IBM Plex Sans', sans-serif;
    background: var(--bg);
    color: var(--ink);
    -webkit-font-smoothing: antialiased;
  }
  .wrap { max-width: 1040px; margin: 0 auto; padding: 0 24px; }

  nav {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 0;
  }
  .brand { font-weight: 700; font-size: 17px; letter-spacing: -0.01em; }
  .brand span { color: var(--primary); }
  .staff-link {
    font-size: 13px;
    font-weight: 600;
    color: var(--ink-soft);
    text-decoration: none;
    border: 1.5px solid var(--border);
    padding: 8px 16px;
    border-radius: 8px;
  }
  .staff-link:hover { border-color: var(--primary); color: var(--primary); }

  .hero {
    padding: 60px 0 50px;
    display: grid;
    grid-template-columns: 1.1fr 0.9fr;
    gap: 48px;
    align-items: center;
  }
  .hero h1 {
    font-size: 42px;
    line-height: 1.12;
    font-weight: 700;
    letter-spacing: -0.02em;
  }
  .hero .lede {
    font-size: 16px;
    color: var(--ink-soft);
    margin-top: 18px;
    max-width: 46ch;
    line-height: 1.55;
  }
  .cta-row { display: flex; gap: 12px; margin-top: 30px; }
  .btn-primary {
    background: var(--primary);
    color: white;
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
    padding: 14px 26px;
    border-radius: 9px;
  }
  .btn-secondary {
    background: transparent;
    color: var(--ink);
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
    padding: 14px 22px;
    border-radius: 9px;
    border: 1.5px solid var(--border);
  }

  .route-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 26px 24px;
  }
  .route-card .label { font-size: 12px; color: var(--ink-soft); margin-bottom: 18px; }
  .route-line { position: relative; padding-left: 4px; }
  .stop {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 9px 0;
    position: relative;
  }
  .stop .dot {
    width: 10px; height: 10px; border-radius: 50%;
    background: var(--border);
    border: 2px solid var(--card);
    box-shadow: 0 0 0 1.5px var(--border);
    flex-shrink: 0;
    z-index: 1;
  }
  .stop.active .dot { background: var(--primary); box-shadow: 0 0 0 1.5px var(--primary); }
  .route-line::before {
    content: '';
    position: absolute;
    left: 5px;
    top: 12px;
    bottom: 12px;
    width: 1.5px;
    background: var(--border);
  }
  .stop-name { font-size: 14px; font-weight: 500; }
  .stop.active .stop-name { color: var(--primary); font-weight: 600; }
  .stop-eta { margin-left: auto; font-family: 'IBM Plex Mono', monospace; font-size: 12px; color: var(--ink-soft); }

  .how {
    padding: 40px 0 60px;
    border-top: 1px solid var(--border);
  }
  .how h2 { font-size: 13px; text-transform: none; color: var(--ink-soft); margin-bottom: 24px; font-weight: 600; }
  .how-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
  }
  .how-item .num { font-family: 'IBM Plex Mono', monospace; font-size: 13px; color: var(--primary); font-weight: 600; margin-bottom: 8px; }
  .how-item .title { font-weight: 600; font-size: 15px; margin-bottom: 6px; }
  .how-item .desc { font-size: 13px; color: var(--ink-soft); line-height: 1.5; }

  footer {
    padding: 24px 0 36px;
    border-top: 1px solid var(--border);
    font-size: 12px;
    color: var(--ink-soft);
    display: flex;
    justify-content: space-between;
  }

  @media (max-width: 760px) {
    .hero { grid-template-columns: 1fr; padding: 32px 0 40px; }
    .hero h1 { font-size: 30px; }
    .how-grid { grid-template-columns: 1fr; gap: 22px; }
    footer { flex-direction: column; gap: 6px; }
  }
</style>
</head>
<body>
<div class="wrap">

  <nav>
    <div class="brand">Byaheng<span>Pabama</span></div>
    <a class="staff-link" href="{{ route('login') }}">Staff Login</a>
  </nav>

  <section class="hero">
    <div>
      <h1>Know where your bus is before you step outside.</h1>
      <p class="lede">Pabama Corporation's Line Inspectors report each bus's position at every checkpoint along the route — so you get a real update, not a guess.</p>
      <div class="cta-row">
        <a class="btn-primary" href="{{ route('passenger') ?? '/passenger' }}">Track a Bus</a>
        <a class="btn-secondary" href="#how">See how it works</a>
      </div>
    </div>

    <div class="route-card">
      <div class="label">CDO Agora Terminal → Kibawe</div>
      <div class="route-line">
        <div class="stop">
          <span class="dot"></span>
          <span class="stop-name">CDO Agora Terminal</span>
        </div>
        <div class="stop">
          <span class="dot"></span>
          <span class="stop-name">Manolo Fortich</span>
        </div>
        <div class="stop active">
          <span class="dot"></span>
          <span class="stop-name">Malaybalay</span>
          <span class="stop-eta">Bus 14 here</span>
        </div>
        <div class="stop">
          <span class="dot"></span>
          <span class="stop-name">Valencia</span>
        </div>
        <div class="stop">
          <span class="dot"></span>
          <span class="stop-name">Maramag</span>
        </div>
        <div class="stop">
          <span class="dot"></span>
          <span class="stop-name">Don Carlos</span>
        </div>
        <div class="stop">
          <span class="dot"></span>
          <span class="stop-name">Kibawe</span>
        </div>
      </div>
    </div>
  </section>

  <section class="how" id="how">
    <h2>How the tracking works</h2>
    <div class="how-grid">
      <div class="how-item">
        <div class="num">01</div>
        <div class="title">Inspector marks a checkpoint</div>
        <div class="desc">As each bus passes a checkpoint, the Line Inspector on duty logs it in real time.</div>
      </div>
      <div class="how-item">
        <div class="num">02</div>
        <div class="title">Your fare is calculated</div>
        <div class="desc">Fares follow LTFRB rates — ₱2.45/km with a ₱12 minimum — shown per stop, no guessing.</div>
      </div>
      <div class="how-item">
        <div class="num">03</div>
        <div class="title">You see the nearest bus</div>
        <div class="desc">Pick your route and see each bus's last reported checkpoint and estimated arrival.</div>
      </div>
    </div>
  </section>

  <footer>
    <span>Pabama Corporation — Kibawe, Bukidnon</span>
    <span>Estimates based on checkpoint reports, not live GPS</span>
  </footer>

</div>
</body>
</html>