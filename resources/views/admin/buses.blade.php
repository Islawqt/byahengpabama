<x-admin-layout title="Buses" active="buses">
  <div class="page-header">
    <div>
      <div class="page-title">Buses</div>
      <div class="page-sub">Buses out of service are hidden from inspectors and passengers but keep their history</div>
    </div>
  </div>

  <div class="grid-2">
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Bus</th><th>Plate</th><th>Status</th><th>Last seen</th><th>Reports</th><th></th></tr>
        </thead>
        <tbody>
          @forelse ($buses as $bus)
            <tr>
              <td class="mono">{{ $bus->label() }}</td>
              <td class="mono">{{ $bus->plate_number ?? '—' }}</td>
              <td>
                <span class="status-badge {{ $bus->is_active ? 'transit' : 'none' }}">{{ $bus->is_active ? 'In service' : 'Out of service' }}</span>
              </td>
              <td>
                @if ($bus->latestReport)
                  {{ $bus->latestReport->checkpoint->name }}
                  <span class="muted">· {{ $bus->latestReport->reported_at->diffForHumans(short: true) }}</span>
                @else
                  <span class="muted">Never reported</span>
                @endif
              </td>
              <td class="mono">{{ $bus->reports_count }}</td>
              <td>
                <form method="POST" action="{{ route('admin.buses.update', $bus) }}">
                  @csrf
                  @method('PATCH')
                  <input type="hidden" name="is_active" value="{{ $bus->is_active ? 0 : 1 }}">
                  <button class="btn-ghost" type="submit">{{ $bus->is_active ? 'Take out of service' : 'Return to service' }}</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="empty">No buses yet. Add the first one on the right.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <form class="card" method="POST" action="{{ route('admin.buses.store') }}">
      @csrf
      <div class="section-title" style="margin-bottom:16px;">Add a bus</div>
      <div class="field">
        <label for="number">Bus number</label>
        <input id="number" name="number" value="{{ old('number') }}" placeholder="e.g. 18" required>
        @error('number')<div class="error">{{ $message }}</div>@enderror
      </div>
      <div class="field">
        <label for="plate_number">Plate number (optional)</label>
        <input id="plate_number" name="plate_number" value="{{ old('plate_number') }}" placeholder="e.g. KVD 4118">
        @error('plate_number')<div class="error">{{ $message }}</div>@enderror
      </div>
      <button class="btn" type="submit">Add bus</button>
    </form>
  </div>
</x-admin-layout>
