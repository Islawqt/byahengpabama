# Mobile app API (v1)

The native app (`mobile/`, Flutter) talks to Laravel through `routes/api.php`.
Passengers need no login: the API is read-only, apart from filing a complaint.
Everything is JSON. Bus times and fares come from the same code as the website
(`BusTracker`, `FareCalculator`), so the app and the site never disagree.

- **Base URL:** `https://demo.byahengpabama.site/api/v1` while testing, then
  `https://byahengpabama.site/api/v1`.
- **Language:** add `?lang=en`, `fil` or `ceb` (or send `Accept-Language`).
  Labels such as "Arriving now" and Tagalog/Bisaya news come back in that language.
- **Limits:** 120 requests a minute per IP address; complaints share the
  website's limit (5 every 10 minutes). Over the limit: HTTP 429.
- **Errors:** 404 for an unknown route, stop, post or ticket; 422 with
  `errors` for bad input.

| Method | Path | Gives |
|---|---|---|
| GET | `/app` | `minVersion` (tell older apps to update), `demo`, `serverTime`, `contacts`, `mapKey` (CARTO map pictures; null = OpenStreetMap) |
| GET | `/routes` | Routes with stops in order: `id`, `code`, `name`, `sequence`, `km`, `lat`, `lng` |
| GET | `/routes/{id}/road` | The saved road line as `[lat, lng]` points for the map (empty until an admin fetches it; then join the stops with straight lines) |
| GET | `/buses?route=1&from=4&at=0.3&type=all` | `stop`, `updatedAt`, `buses` (coming to the stop, soonest first), `onRoute` (every bus on the route with `position`) |
| GET | `/fares?route=1&from=1&to=7&type=all` | `km` and per bus type `regular` and `discounted` (student, senior, PWD) |
| GET | `/fares/matrix` | Every fare on every route, for offline use |
| GET | `/news?category=Advisory&page=1` | `categories`, `posts` (pinned first), `hasMore` |
| GET | `/news/{id}` | One post with `body` and its web `url` (add `prefetch=1` when not opened by the user, so it isn't counted as a view) |
| GET | `/complaints/categories` | Complaint categories with labels |
| POST | `/complaints` | `category`, `details` (5–1000 characters), optional `bus_number`, `when`, `contact` → `{ticket}` (HTTP 201) |
| GET | `/complaints/{ticket}` | `status`, `statusLabel`, `filedAt` only, never the details or contact |

## Fields in `buses`

- `status`: `terminal`, `transit`, `incoming`, `delayed`, `arrived`, `stopped`
  or `none`; `statusLabel` is the same in words.
- `etaMinutes`: whole minutes, `0` = arriving now, `null` when there is no
  estimate (not left yet, stopped). Show `etaLabel` for the words.
- `lastSeen`: the checkpoint and time of the latest inspector report.
- `at` (request): between two stops, how far along (0–0.95) from `from` to the
  next stop, from "Use my location". Only this share is sent, never the location.

## Notes for the app

- Refresh `/buses` every 30 seconds while the screen is open, and on pull-down,
  without clearing what is shown.
- Keep `/routes` and `/fares/matrix` on the phone; refresh them when the app starts.
- On the demo site, a complaint's contact detail is never stored.
- Raise `ANDROID_MIN_VERSION` in `.env` when an old app must update.
