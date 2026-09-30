<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ByahengPabama — Track Your Bus</title>
<meta http-equiv="refresh" content="30">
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
  .route-picker .row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 12px; }
  header a { color: white; }
  .fare-card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 14px 16px;
    display: flex;
    justify-content: space-between;
    gap: 12px;
  }
  .fare-card .title { font-size: 12px; color: var(--ink-soft); }
  .fare-card .trip { font-size: 14px; font-weight: 500; margin-top: 2px; }
  .fare-card .amounts { text-align: right; flex-shrink: 0; }
  .fare-card .regular { font-family: 'IBM Plex Mono', monospace; font-size: 20px; font-weight: 600; }
  .fare-card .discounted { font-size: 11px; color: var(--ink-soft); margin-top: 2px; }
  .status-badge.terminal, .status-badge.arrived, .status-badge.none { background: var(--grey-bg); color: var(--grey); }
  .eta-value.now { font-size: 15px; }
  noscript button { margin-top: 12px; width: 100%; padding: 10px; font: inherit; font-weight: 600; border-radius: 8px; border: none; background: var(--primary); color: white; }
</style>
</head>
<body>
<div class="app">
  <header>
    <div class="brand"><a href="{{ route('welcome') }}">ByahengPabama</a></div>
    <div class="tagline">Pabama Corporation — bus tracking &amp; fares</div>
  </header>

  @if (! $route)
    <div class="empty-note">No routes have been set up yet.</div>
  @else
    <form class="route-picker" method="GET" action="{{ route('passenger') }}" id="picker">
      <label for="route">Route</label>
      <select class="route-select" id="route" name="route">
        @foreach ($routes as $option)
          <option value="{{ $option->id }}" @selected($option->is($route))>{{ $option->name }}</option>
        @endforeach
      </select>

      <div class="row">
        <div>
          <label for="from">I'm waiting at</label>
          <select class="route-select" id="from" name="from">
            @foreach ($route->checkpoints as $stop)
              <option value="{{ $stop->id }}" @selected($stop->is($from))>{{ $stop->name }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label for="to">Going to</label>
          <select class="route-select" id="to" name="to">
            <option value="">— for fare —</option>
            @foreach ($route->checkpoints as $stop)
              @if ($stop->pivot->sequence > $from->pivot->sequence)
                <option value="{{ $stop->id }}" @selected($to && $stop->is($to))>{{ $stop->name }}</option>
              @endif
            @endforeach
          </select>
        </div>
      </div>
      <noscript><button type="submit">Update</button></noscript>
    </form>

    <div class="list">
      @if ($fare)
        <div class="fare-card">
          <div>
            <div class="title">Fare · {{ rtrim(rtrim(number_format($fare['km'], 1), '0'), '.') }} km</div>
            <div class="trip">{{ $from->name }} → {{ $to->name }}</div>
          </div>
          <div class="amounts">
            <div class="regular">₱{{ number_format($fare['regular'], 2) }}</div>
            <div class="discounted">₱{{ number_format($fare['discounted'], 2) }} student / senior / PWD</div>
          </div>
        </div>
      @endif

      <div class="list-heading">
        <span>Buses coming to {{ $from->name }}</span>
        <span class="count">{{ $buses->count() }} {{ Str::plural('bus', $buses->count()) }}</span>
      </div>

      @forelse ($buses as $position)
        <div class="bus-card">
          <div class="bus-info">
            <div class="bus-id-row">
              <span class="bus-id">{{ $position->bus->label() }}</span>
              <span class="status-badge {{ $position->status }}">{{ $position->statusLabel() }}</span>
            </div>
            <div class="checkpoint-line">
              {{ $position->status === 'terminal' ? 'Waiting at' : 'Last seen at' }}
              <span class="cp-name">{{ $position->checkpoint->name }}</span>
            </div>
            <div class="updated">Reported {{ $position->report->reported_at->diffForHumans() }} by Line Inspector</div>
          </div>
          <div class="eta-block">
            @if ($position->etaMinutes === 0)
              <div class="eta-value now">Due now</div>
            @else
              <div class="eta-value">{{ $position->etaMinutes }}</div>
              <div class="eta-unit">{{ $position->status === 'terminal' ? 'min after it leaves' : 'min est.' }}</div>
            @endif
          </div>
        </div>
      @empty
        <div class="empty-note">
          No buses are on their way to {{ $from->name }} right now.<br>
          Buses appear here once a Line Inspector reports them before your stop.
        </div>
      @endforelse
    </div>
  @endif

  <footer>Estimates based on the last reported checkpoint, not live GPS. Page refreshes every 30 seconds.</footer>
</div>

<script>
  // Changing any picker reloads the list for that selection.
  (function () {
    var form = document.getElementById('picker');
    if (!form) return;
    form.addEventListener('change', function (event) {
      if (event.target.name === 'route') form.querySelector('[name=to]').value = '';
      form.submit();
    });
  })();
</script>
</body>
</html>
