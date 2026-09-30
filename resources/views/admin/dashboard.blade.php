<x-admin-layout title="Admin" active="tracking">
  <x-slot:refresh>30</x-slot:refresh>

  <div class="page-header">
    <div>
      <div class="page-title">Bus Tracking</div>
      <div class="page-sub">Live status from Line Inspector checkpoint reports · refreshes every 30 seconds</div>
    </div>
    <a class="btn" href="{{ route('admin.buses.index') }}">+ Add Bus</a>
  </div>

  <div class="stat-row">
    <div class="stat-card"><div class="stat-value">{{ $stats['active_buses'] }}</div><div class="stat-label">Buses in service</div></div>
    <div class="stat-card"><div class="stat-value">{{ $stats['on_the_road'] }}</div><div class="stat-label">In transit now</div></div>
    <div class="stat-card"><div class="stat-value">{{ $stats['checkpoints'] }}</div><div class="stat-label">Checkpoints on route</div></div>
    <div class="stat-card"><div class="stat-value">{{ $stats['reports_today'] }}</div><div class="stat-label">Reports logged today</div></div>
    <div class="stat-card"><div class="stat-value">{{ $stats['inspectors_today'] }}</div><div class="stat-label">Inspectors reporting today</div></div>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Bus</th>
          <th>Route</th>
          <th>Status</th>
          <th>Last checkpoint</th>
          <th>Reported by</th>
          <th>Time</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($positions as $position)
          <tr>
            <td class="mono">{{ $position->bus->label() }}</td>
            <td>{{ $position->route?->name ?? '—' }}</td>
            <td><span class="status-badge {{ $position->status }}">{{ $position->statusLabel() }}</span></td>
            <td>{{ $position->report?->checkpoint->name ?? '—' }}</td>
            <td>{{ $position->report?->inspector?->name ?? '—' }}</td>
            <td class="mono">
              @if ($position->report)
                {{ $position->report->reported_at->format('g:i A') }}
                <span class="muted">· {{ $position->report->reported_at->diffForHumans(short: true) }}</span>
              @else
                —
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="empty">No buses in service. <a class="btn-ghost" href="{{ route('admin.buses.index') }}">Add one</a>.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="section-gap">
    <div class="page-header">
      <div>
        <div class="section-title">Latest checkpoint reports</div>
        <div class="page-sub">The ten most recent reports from all inspectors</div>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Time</th><th>Bus</th><th>Checkpoint</th><th>Direction</th><th>Inspector</th></tr>
        </thead>
        <tbody>
          @forelse ($recent as $report)
            <tr>
              <td class="mono">{{ $report->reported_at->format('M j, g:i A') }}</td>
              <td class="mono">{{ $report->bus->label() }}</td>
              <td>{{ $report->checkpoint->name }}</td>
              <td>{{ $report->busRoute->name }}</td>
              <td>{{ $report->inspector?->name ?? 'Deleted account' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="empty">No reports yet. They appear here as inspectors mark buses.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</x-admin-layout>
