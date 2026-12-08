# ByahengPabama database

The app runs on **MySQL / MariaDB** (XAMPP ships MariaDB 10.4). The schema is
built only by Laravel migrations in `database/migrations`, which are safe to
run again and never delete data. The automated tests use an in-memory SQLite
copy of the same schema. A separate test runs every migration on MariaDB 10.4.

This document describes the application tables. Laravel's own housekeeping
tables (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`,
`failed_jobs`, `password_reset_tokens`, `migrations`) are listed at the end.

## Entity-relationship diagram

```mermaid
erDiagram
    users ||--o{ checkpoint_reports : "files (user_id)"
    users ||--o{ fare_schedules : "enters (created_by)"
    users ||--o{ announcements : "writes (created_by)"
    users ||--o{ settings : "last changed (updated_by)"

    bus_routes ||--|{ route_stops : "has ordered stops"
    checkpoints ||--o{ route_stops : "appears on"

    buses ||--o{ checkpoint_reports : "is reported in"
    bus_routes ||--o{ checkpoint_reports : "direction of travel"
    checkpoints ||--o{ checkpoint_reports : "reported at"

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar role "admin | inspector"
        varchar password "bcrypt hash"
        tinyint must_change_password
        timestamp email_verified_at
    }
    buses {
        bigint id PK
        varchar number UK
        varchar plate_number UK "nullable"
        varchar class "ordinary | aircon"
        tinyint is_active
    }
    checkpoints {
        bigint id PK
        varchar code UK
        varchar name
        varchar location "nullable"
    }
    bus_routes {
        bigint id PK
        varchar name
        json road_line "nullable"
        timestamp road_line_updated_at "nullable"
    }
    route_stops {
        bigint id PK
        bigint bus_route_id FK
        bigint checkpoint_id FK
        int sequence
        decimal km_from_origin
        smallint minutes_from_origin "nullable"
    }
    checkpoint_reports {
        bigint id PK
        bigint bus_id FK
        bigint bus_route_id FK
        bigint checkpoint_id FK
        bigint user_id FK "nullable"
        timestamp reported_at
    }
    fare_schedules {
        bigint id PK
        varchar bus_class
        decimal base_fare
        decimal base_km
        decimal rate_per_succeeding_km
        decimal discount_rate
        varchar rounding "none | quarter | peso"
        varchar source_reference
        date effective_date
        varchar official_pdf_url "nullable"
        bigint created_by FK "nullable"
    }
    announcements {
        bigint id PK
        varchar title
        varchar title_fil "nullable"
        text body
        text body_fil "nullable"
        varchar category
        tinyint is_pinned
        timestamp published_at "nullable"
        timestamp expires_at "nullable"
        bigint created_by FK "nullable"
    }
    settings {
        varchar key PK
        varchar value
        bigint updated_by FK "nullable"
    }
    sample_records {
        bigint id PK
        varchar record_type
        bigint record_id
    }
```

`sample_records` points at rows in several tables by type and id (a
polymorphic link), so it has no foreign key.

## How the tables work together

- **Where is a bus?** Its newest `checkpoint_reports` row, as long as it is
  newer than the "too old" setting (default 4 hours).
- **How far, how long?** `route_stops` gives each stop's km and, optionally,
  its scheduled minutes from the route's first stop. The distance between two
  stops is the difference of their `km_from_origin`. The ETA uses the
  difference of their `minutes_from_origin` when both are set, and otherwise
  distance ÷ the average-speed setting.
- **What does it cost?** The `fare_schedules` row in force for the bus class
  (the latest `effective_date` that has already arrived) gives:
  `fare = km ≤ base_km ? base_fare : base_fare + (km − base_km) × rate_per_succeeding_km`,
  rounded by `rounding`. The discounted fare is that fare × (1 − `discount_rate`),
  rounded again. Fares are always calculated and never stored per stop.
- **Two directions:** each direction is its own `bus_routes` row with the same
  checkpoints in reverse order, so a report records which way the bus was
  heading.

## Data dictionary

Every table also has `created_at` / `updated_at` timestamps (nullable), set by
the app, except `sample_records`, which has only `created_at`.

### users
Staff accounts. There is no public sign-up: setup creates the first admin, and
admins create everyone else.

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | no | auto | Primary key |
| name | varchar(255) | no | | Full name, shown on reports |
| email | varchar(255) | no | | **Unique.** Login name, stored lowercase |
| role | varchar(255) | no | `inspector` | `admin` or `inspector` |
| email_verified_at | timestamp | yes | | Set when an admin creates the account |
| password | varchar(255) | no | | bcrypt hash, never the plain password |
| must_change_password | tinyint(1) | no | 0 | 1 = temporary password, must change at next login |
| remember_token | varchar(100) | yes | | "Keep me logged in" token |

### buses
| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | no | auto | Primary key |
| number | varchar(255) | no | | **Unique.** Shown as "Bus {number}" |
| plate_number | varchar(255) | yes | | **Unique** when set |
| class | varchar(20) | no | `ordinary` | `ordinary` or `aircon`; picks the fare schedule. Indexed |
| is_active | tinyint(1) | no | 1 | 0 = out of service: hidden from inspectors and passengers, history kept |

### checkpoints
Places along the road where Line Inspectors report buses.

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | no | auto | Primary key |
| code | varchar(255) | no | | **Unique** short code, e.g. `MLY` |
| name | varchar(255) | no | | e.g. Malaybalay |
| location | varchar(255) | yes | | Town / city |

### bus_routes
One direction of travel, e.g. "CDO Agora Terminal → Kibawe".

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | no | auto | Primary key |
| name | varchar(255) | no | | Shown to passengers and inspectors |
| road_line | json | yes | null | The road the route follows, as [lat, lng] points, for the passenger map. Fetched from OpenStreetMap routing only when the admin clicks "Refresh road line" |
| road_line_updated_at | timestamp | yes | null | When the road line was last fetched |

### route_stops
The ordered stops of a route. Admins edit these under Routes & fares.

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | no | auto | Primary key |
| bus_route_id | bigint unsigned | no | | FK → `bus_routes.id`, **cascade on delete** |
| checkpoint_id | bigint unsigned | no | | FK → `checkpoints.id`, **cascade on delete** |
| sequence | int unsigned | no | | 1 = first stop |
| km_from_origin | decimal(6,1) | no | | 0 at the first stop, increasing along the route |
| minutes_from_origin | smallint unsigned | yes | | Optional scheduled travel time, increasing |

Unique: (`bus_route_id`, `checkpoint_id`) and (`bus_route_id`, `sequence`).

### checkpoint_reports
The core record: "inspector X saw bus Y at checkpoint Z, heading this way, at time T".

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | no | auto | Primary key |
| bus_id | bigint unsigned | no | | FK → `buses.id`, cascade on delete |
| bus_route_id | bigint unsigned | no | | FK → `bus_routes.id`, cascade on delete (the direction) |
| checkpoint_id | bigint unsigned | no | | FK → `checkpoints.id`, cascade on delete |
| user_id | bigint unsigned | yes | | FK → `users.id`, **set null on delete** (report kept if the account is deleted) |
| reported_at | timestamp | no | current time | When the bus passed. Asia/Manila. Indexed |

Index (`bus_id`, `reported_at`) makes "latest report per bus" fast. A repeat
tap for the same bus and checkpoint within the duplicate window (default 2
minutes) is not saved.

### fare_schedules
LTFRB fare rules, entered by hand from the memorandum circular. A change is a
new row with a new effective date; older rows stay as history.

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | no | auto | Primary key |
| bus_class | varchar(20) | no | | `ordinary` or `aircon` |
| base_fare | decimal(8,2) | no | | ₱ for the first `base_km` |
| base_km | decimal(5,1) | no | 5.0 | km covered by the base fare |
| rate_per_succeeding_km | decimal(6,2) | no | | ₱ per km after `base_km` |
| discount_rate | decimal(4,3) | no | 0.200 | Students, seniors, PWDs (0.200 = 20%) |
| rounding | varchar(10) | no | `none` | `none` (centavo), `quarter` (₱0.25), `peso` (₱1) |
| source_reference | varchar(255) | no | | LTFRB memorandum circular number |
| effective_date | date | no | | In force from this date |
| official_pdf_url | varchar(500) | yes | | Link to the official PDF |
| created_by | bigint unsigned | yes | | FK → `users.id`, set null on delete |

Unique: (`bus_class`, `effective_date`).

### announcements
Bulletin board posts, managed under Admin → Bulletins and shown on the landing
page and `/announcements`. Only live posts are public (published, not expired).

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | no | auto | Primary key |
| title | varchar(120) | no | | English title |
| title_fil | varchar(150) | yes | | Optional Filipino title, shown when the reader picks FIL |
| body | text | no | | Plain text, no HTML or images |
| body_fil | text | yes | | Optional Filipino body; English is shown if empty |
| category | varchar(20) | no | | Advisory, Schedule, Fare Update, Holiday, Route Change. Indexed |
| is_pinned | tinyint(1) | no | 0 | Pinned posts show first |
| published_at | timestamp | yes | | Null = draft; future = scheduled. Indexed |
| expires_at | timestamp | yes | | Hidden after this. Indexed |
| created_by | bigint unsigned | yes | | FK → `users.id`, set null on delete |

### settings
Operational values admins change under Settings. A key with no row uses the
default in `app/Support/Settings.php`.

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| key | varchar(64) | no | | Primary key |
| value | varchar(255) | no | | Stored as text |
| updated_by | bigint unsigned | yes | | FK → `users.id`, set null on delete |

| Key | Default | Meaning |
| --- | --- | --- |
| `eta.average_speed_kph` | 40 | Speed for ETAs between stops without scheduled minutes |
| `eta.incoming_within_minutes` | 15 | A moving bus this close is shown as "Incoming" |
| `eta.stale_after_minutes` | 240 | Reports older than this are ignored |
| `eta.dwell_minutes` | 5 | A bus reported at your own stop this long ago has left |
| `reports.duplicate_minutes` | 2 | Repeat taps within this window aren't saved again |
| `routes.distances_verified` | 0 | Set once the km match Pabama's official fare matrix |

### sample_records
Rows created by `php artisan sample:load` (rehearsal data), so that
`sample:clear` removes exactly those and nothing real.

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| id | bigint unsigned | no | auto | Primary key |
| record_type | varchar(50) | no | | Model class, e.g. `App\Models\Bus` |
| record_id | bigint unsigned | no | | The row's id in that table |

Unique: (`record_type`, `record_id`).

## Framework tables

| Table | Used for |
| --- | --- |
| `sessions` | Logged-in sessions (`SESSION_DRIVER=database`). An admin password reset deletes that user's sessions |
| `cache`, `cache_locks` | Cache (`CACHE_STORE=database`), e.g. login rate limiting |
| `jobs`, `job_batches`, `failed_jobs` | Queue tables. Unused, because `QUEUE_CONNECTION=sync` |
| `password_reset_tokens` | "Forgot password" email links (only when email is set up) |
| `migrations` | Which migrations have run |

## Reference data

`php artisan db:seed` (run by setup) adds only what is missing, and never
changes anything an admin has edited:

- 7 checkpoints from CDO Agora Terminal to Kibawe, and the two routes (southbound, northbound).
- **VERIFY:** the km for Manolo Fortich (28), Malaybalay (92) and Valencia (108)
  come from the old fare matrix; Maramag (131), Don Carlos (150) and Kibawe (178)
  are estimates until Pabama's official matrix is entered.
- One ordinary fare: ₱12.00 for the first 5 km, ₱2.20 per succeeding km,
  effective 19 Mar 2026, source "LTFRB provincial fare adjustment, eff.
  19 Mar 2026 — VERIFY MC no."

No accounts, buses, reports or posts are seeded.
