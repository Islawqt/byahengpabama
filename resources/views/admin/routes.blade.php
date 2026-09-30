<x-admin-layout title="Routes & Fares" active="routes">
  <div class="page-header">
    <div>
      <div class="page-title">Routes &amp; Fares</div>
      <div class="page-sub">
        LTFRB-based — ₱{{ number_format(config('byahe.fare_per_km'), 2) }}/km,
        ₱{{ number_format(config('byahe.minimum_fare'), 0) }} minimum fare,
        {{ (int) round(config('byahe.discount_rate') * 100) }}% off for students, seniors and PWDs.
        Rates are set in <span class="mono">config/byahe.php</span>.
      </div>
    </div>
  </div>

  @foreach ($routes as $route)
    <div class="{{ $loop->first ? '' : 'section-gap' }}">
      <div class="section-title" style="margin-bottom:12px;">{{ $route->name }}</div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>#</th><th>From</th><th>To</th><th>Distance</th><th>Regular fare</th><th>Discounted fare</th></tr>
          </thead>
          <tbody>
            @foreach ($route->checkpoints->skip(1) as $stop)
              @php($km = $route->distanceBetween($route->origin(), $stop))
              <tr>
                <td class="mono muted">{{ $stop->pivot->sequence }}</td>
                <td>{{ $route->origin()->name }}</td>
                <td>{{ $stop->name }}</td>
                <td class="mono">{{ rtrim(rtrim(number_format($km, 1), '0'), '.') }} km</td>
                <td class="mono">₱{{ number_format($fares->regular($km), 2) }}</td>
                <td class="mono">₱{{ number_format($fares->discounted($km), 2) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endforeach

  @if ($routes->isEmpty())
    <div class="card empty">No routes yet. Run <span class="mono">php artisan db:seed</span> to load the CDO ↔ Kibawe corridor.</div>
  @endif
</x-admin-layout>
