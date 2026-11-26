/*
 * "Use my location": finds where the passenger is along a route, on the phone
 * itself. Only the result (a stop, and how far along to the next stop) is used
 * by the site; the exact location never leaves the phone.
 */

const NEAR_STOP_KM = 1.5; // closer than this to a stop: you are at that stop
const FAR_KM = 15; // further than this from the road: not on the route

export const canLocate = () => 'geolocation' in navigator && window.isSecureContext;

export function here() {
    return new Promise((resolve, reject) => {
        navigator.geolocation.getCurrentPosition(
            (p) => resolve({ lat: p.coords.latitude, lng: p.coords.longitude, acc: p.coords.accuracy }),
            (e) => reject(e.code === 1 ? 'denied' : 'failed'),
            { enableHighAccuracy: false, timeout: 12000, maximumAge: 120000 },
        );
    });
}

/**
 * Where a point sits along a route's stops (in travel order).
 * Returns { stop, next, along } — along is 0 at a stop, or 0–0.95 of the way
 * from stop to next — or null when the point is far from the route.
 */
export function placeOnRoute(point, stops) {
    const pins = stops.filter((s) => s.lat != null && s.lng != null);
    if (pins.length < 2) return null;

    // Flat map around the passenger (fine over a few hundred km): x, y in km.
    const k = Math.cos((point.lat * Math.PI) / 180);
    const xy = (s) => [(s.lng - point.lng) * 111.32 * k, (s.lat - point.lat) * 110.57];

    let best = null;
    for (let i = 0; i < pins.length - 1; i += 1) {
        const [ax, ay] = xy(pins[i]);
        const [bx, by] = xy(pins[i + 1]);
        const dx = bx - ax;
        const dy = by - ay;
        const len = Math.hypot(dx, dy) || 1e-6;
        // Closest point on the segment to the passenger (who is at 0, 0).
        const t = Math.max(0, Math.min(1, -(ax * dx + ay * dy) / (len * len)));
        const dist = Math.hypot(ax + t * dx, ay + t * dy);
        if (!best || dist < best.dist) best = { i, t, len, dist };
    }

    if (best.dist > FAR_KM) return null;
    const { i, t, len } = best;
    if (t * len <= NEAR_STOP_KM) return { stop: pins[i], next: null, along: 0 };
    if ((1 - t) * len <= NEAR_STOP_KM) return { stop: pins[i + 1], next: null, along: 0 };
    return { stop: pins[i], next: pins[i + 1], along: Math.min(0.95, Math.round(t * 100) / 100) };
}

/** The stop nearest to the passenger, for picking where they get on. */
export function nearestStop(point, stops) {
    const placed = placeOnRoute(point, stops);
    if (!placed) return null;
    if (!placed.next) return placed.stop;
    return placed.along < 0.5 ? placed.stop : placed.next;
}
