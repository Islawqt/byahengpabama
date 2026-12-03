<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bus;
use App\Models\GpsDevice;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Devices: the GPS devices that send each bus's location. A new
 * device gets a key once; the tracker page on that phone keeps it.
 */
class DeviceController extends Controller
{
    public function index(Settings $settings): View
    {
        return view('admin.devices', [
            'devices' => GpsDevice::with(['bus', 'bus.latestLocation'])->orderBy('name')->get(),
            'buses' => Bus::active()->orderBy('number')->get(),
            'live' => (int) $settings->get('gps.live_seconds'),
            'keepDays' => (int) $settings->get('gps.keep_days'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'bus_id' => ['nullable', 'integer', 'exists:buses,id'],
        ]);
        $device = new GpsDevice($data);
        $key = $device->issueKey();
        $device->save();
        AuditLog::record('device.created', $device->name);

        return back()->with('device_key', ['name' => $device->name, 'link' => route('tracker').'#key='.$key]);
    }

    public function update(Request $request, GpsDevice $device): RedirectResponse
    {
        $data = $request->validate(['bus_id' => ['nullable', 'integer', 'exists:buses,id']]);
        $device->update($data);
        AuditLog::record('device.linked', $device->name.' → '.($device->bus?->label() ?? 'no bus'));

        return back()->with('status', $device->name.' is now linked to '.($device->bus?->label() ?? 'no bus').'.');
    }

    public function key(GpsDevice $device): RedirectResponse
    {
        $key = $device->issueKey();
        $device->save();
        AuditLog::record('device.key', $device->name);

        return back()->with('device_key', ['name' => $device->name, 'link' => route('tracker').'#key='.$key]);
    }

    public function destroy(GpsDevice $device): RedirectResponse
    {
        AuditLog::record('device.removed', $device->name);
        $device->delete();

        return back()->with('status', 'Device removed. Its old key no longer works.');
    }
}
