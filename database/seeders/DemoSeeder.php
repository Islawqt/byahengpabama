<?php

namespace Database\Seeders;

use App\Enums\BusClass;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Bus;
use App\Models\LostItemReport;
use App\Models\BusRoute;
use App\Models\SampleRecord;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Demo data for demo.bat's separate database: fictional staff and buses on
 * the real route, 14 days of trips, and a "right now" with every bus
 * status. Times are relative to now, so the demo always looks live.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'demo1234';

    /**
     * @var list<array{0: string, 1: string, 2: Role}>
     */
    public const ACCOUNTS = [
        ['Demo Admin', 'admin@demo.test', Role::Admin],
        ['Ramon Dela Cruz', 'inspector1@demo.test', Role::Inspector],
        ['Liza Magbanua', 'inspector2@demo.test', Role::Inspector],
        ['Arnel Villaruz', 'inspector3@demo.test', Role::Inspector],
    ];

    /**
     * Which inspector (index into the inspectors) is posted at each checkpoint.
     */
    private const POSTS = ['CDO' => 0, 'MFT' => 0, 'MLY' => 1, 'VLC' => 1, 'MRG' => 2, 'DCR' => 2, 'KBW' => 2];

    /**
     * Fictional plates in LTO format. 8812 is in the shop.
     *
     * @var array<string, array{0: string, 1: BusClass, 2?: bool}>
     */
    private const BUSES = [
        '8801' => ['KAB 3101', BusClass::Ordinary],
        '8802' => ['KAB 3102', BusClass::Ordinary],
        '8803' => ['KAC 5103', BusClass::Aircon],
        '8804' => ['KAB 3104', BusClass::Ordinary],
        '8805' => ['KAB 3105', BusClass::Ordinary],
        '8806' => ['KAC 5106', BusClass::Aircon],
        '8807' => ['KAB 3107', BusClass::Ordinary],
        '8808' => ['KAB 3108', BusClass::Ordinary],
        '8809' => ['KAB 3109', BusClass::Ordinary],
        '8810' => ['KAC 5110', BusClass::Aircon],
        '8811' => ['KAB 3111', BusClass::Ordinary],
        '8812' => ['KAB 3112', BusClass::Ordinary, false],
    ];

    /**
     * Right now: [bus, direction (s/n), checkpoint code, minutes ago].
     * Covers in transit, incoming, at terminal, arrived, running late
     * (8808) and silent for 45+ minutes (8809).
     */
    private const NOW = [
        ['8801', 's', 'VLC', 3],
        ['8802', 's', 'MLY', 12],   // "Incoming" for someone waiting at Valencia
        ['8803', 'n', 'MRG', 8],
        ['8804', 'n', 'MFT', 6],
        ['8805', 's', 'CDO', 5],    // at the terminal
        ['8806', 'n', 'KBW', 10],   // at the terminal
        ['8807', 's', 'KBW', 20],   // finished its trip
        ['8808', 'n', 'DCR', 38],   // late: Don Carlos → Maramag takes about 25 min
        ['8809', 's', 'VLC', 55],   // late and silent for 55 min
        ['8810', 'n', 'VLC', 18],
        ['8811', 's', 'MFT', 30],
    ];

    /** @var Collection<int, User> */
    private Collection $inspectors;

    /** @var array<string, BusRoute> */
    private array $routes;

    /** @var list<array<string, mixed>> */
    private array $rows = [];

    public function run(): void
    {
        // Never on the real site: these accounts share one known password.
        abort_unless(config('app.demo') || app()->runningUnitTests(), 403, 'DemoSeeder runs only in demo mode.');
        mt_srand(20261001);
        $this->call(SampleShedSeeder::class);

        $users = collect(self::ACCOUNTS)->map(fn (array $a) => $this->remember(User::forceCreate([
            'name' => $a[0],
            'email' => $a[1],
            'role' => $a[2],
            'password' => self::PASSWORD,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ])));
        $this->inspectors = $users->filter(fn (User $u) => $u->role === Role::Inspector)->values();

        $buses = collect(self::BUSES)->map(fn (array $b, string $number) => $this->remember(Bus::create([
            'number' => $number,
            'plate_number' => $b[0],
            'class' => $b[1],
            'is_active' => $b[2] ?? true,
        ])));

        $this->routes = [
            's' => BusRoute::with('checkpoints')->where('name', 'CDO Agora Terminal → Kibawe')->firstOrFail(),
            'n' => BusRoute::with('checkpoints')->where('name', 'Kibawe → CDO Agora Terminal')->firstOrFail(),
        ];

        $this->history($buses);
        $this->rightNow($buses);

        foreach (array_chunk($this->rows, 500) as $chunk) {
            DB::table('checkpoint_reports')->insert($chunk);
        }

        $this->announcements($users->first());
        $this->lostItems($buses);
        // Complaints and an overdue lost item, so the admin bell has new and overdue items.
        \App\Support\Sample\DemoInbox::seed();
        // Sample forwarding contacts so Forward works on the demo. Clearly fake: not Pabama's.
        $settings = app(\App\Support\Settings::class);
        foreach (['forward.hr_email' => 'hr@demo.test', 'forward.hr_phone' => '0900 000 0001', 'forward.mechanic_email' => 'mechanic@demo.test', 'forward.mechanic_phone' => '0900 000 0002'] as $key => $value) {
            if ($settings->get($key) === '') {
                $settings->set($key, $value);
            }
        }

        // Only in the demo database: on a real one these would mix with
        // real passengers' lookups and could not be told apart later.
        if (config('app.demo')) {
            $this->lookups();
        }
    }

    /**
     * Two weeks of anonymous passenger lookups (busiest before work and
     * school, and again in the late afternoon) and some bulletin views.
     */
    private function lookups(): void
    {
        $hours = [4 => 2, 5 => 6, 6 => 9, 7 => 8, 8 => 5, 9 => 3, 10 => 3, 11 => 3, 12 => 4, 13 => 3, 14 => 4, 15 => 6, 16 => 8, 17 => 7, 18 => 4, 19 => 2, 20 => 1];
        $pool = [];
        foreach ($hours as $hour => $weight) {
            $pool = array_merge($pool, array_fill(0, $weight, $hour));
        }
        // Stop index on the route => how often people wait there.
        $popular = [0 => 3, 1 => 2, 2 => 6, 3 => 8, 4 => 5, 5 => 2];
        $stopPool = [];
        foreach ($popular as $index => $weight) {
            $stopPool = array_merge($stopPool, array_fill(0, $weight, $index));
        }

        $rows = [];
        for ($day = 13; $day >= 0; $day--) {
            $count = mt_rand(45, 95);
            for ($i = 0; $i < $count; $i++) {
                $at = now()->subDays($day)->setTime($pool[array_rand($pool)], mt_rand(0, 59), mt_rand(0, 59));
                if ($at->isFuture()) {
                    continue;
                }
                $route = $this->routes[mt_rand(0, 1) ? 's' : 'n'];
                $stops = $route->checkpoints->values();
                $from = min($stopPool[array_rand($stopPool)], $stops->count() - 2);
                $to = mt_rand(1, 100) <= 60 ? mt_rand($from + 1, $stops->count() - 1) : null;
                $rows[] = [
                    'bus_route_id' => $route->id,
                    'stop_id' => $stops[$from]->id,
                    'destination_id' => $to === null ? null : $stops[$to]->id,
                    'created_at' => $at,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('passenger_lookups')->insert($chunk);
        }

        Announcement::live()->get()
            ->each(fn (Announcement $post) => DB::table('announcements')->where('id', $post->id)->update(['view_count' => mt_rand(12, 240)]));
    }

    /**
     * 13 past days of service, 4:00 AM to 7:00 PM from both ends, with more
     * departures in the morning. The last 12 hours are left to rightNow().
     *
     * @param  Collection<string, Bus>  $buses
     */
    private function history(Collection $buses): void
    {
        $cutoff = now()->subHours(12);

        foreach (range(13, 1) as $daysAgo) {
            $day = today()->subDays($daysAgo);

            foreach ($buses->values() as $i => $bus) {
                if (mt_rand(1, 14) === 1) {
                    continue; // a day off
                }

                $direction = $i % 2 === 0 ? 's' : 'n';
                // Staggered first trips: most buses leave between 4:00 and 8:30 AM.
                $time = $day->copy()->setTime(4, 0)->addMinutes($i * 25 + mt_rand(0, 10));

                while ($time->lte($day->copy()->setTime(19, 0))) {
                    $times = $this->legTimes($direction, $time, $this->lastStop($direction));
                    $this->addReports($bus, $direction, $times, before: $cutoff);
                    $time = end($times)->copy()->addMinutes(mt_rand(20, 45));
                    $direction = $direction === 's' ? 'n' : 's';
                }
            }
        }
    }

    /**
     * Today: each bus's current trip ends where NOW says, and the trip before
     * it ran in the other direction.
     *
     * @param  Collection<string, Bus>  $buses
     */
    private function rightNow(Collection $buses): void
    {
        foreach (self::NOW as [$number, $direction, $code, $minutesAgo]) {
            $bus = $buses[$number];
            $upTo = $this->routes[$direction]->checkpoints->values()->search(fn ($c) => $c->code === $code);

            // The current trip, shifted so its last report is exactly $minutesAgo old.
            $current = $this->shiftToEndAt($this->legTimes($direction, now(), $upTo), now()->subMinutes($minutesAgo));

            // The trip before it, in the other direction, ending 25–40 minutes before this one left.
            $other = $direction === 's' ? 'n' : 's';
            $previous = $this->shiftToEndAt(
                $this->legTimes($other, now(), $this->lastStop($other)),
                $current[0]->copy()->subMinutes(mt_rand(25, 40)),
            );

            if ($previous[0]->gt(now()->subHours(12))) {
                $this->addReports($bus, $other, $previous);
            }

            $this->addReports($bus, $direction, $current);
        }

        // Bus 8812 went to the shop two days ago; its last report stays old.
    }

    /**
     * @param  array<int, Carbon>  $times
     */
    private function addReports(Bus $bus, string $direction, array $times, ?Carbon $before = null): void
    {
        $stops = $this->routes[$direction]->checkpoints->values();

        foreach ($times as $i => $time) {
            if (($before && $time->gte($before)) || $time->gt(now())) {
                break;
            }

            $this->rows[] = [
                'bus_id' => $bus->id,
                'bus_route_id' => $this->routes[$direction]->id,
                'checkpoint_id' => $stops[$i]->id,
                'user_id' => $this->inspectors[self::POSTS[$stops[$i]->code] ?? 0]->id,
                'reported_at' => $time,
                'created_at' => $time,
                'updated_at' => $time,
            ];
        }
    }

    /**
     * @param  array<int, Carbon>  $times
     * @return array<int, Carbon>
     */
    private function shiftToEndAt(array $times, Carbon $end): array
    {
        $shift = (int) end($times)->diffInSeconds($end, false);

        return array_map(fn (Carbon $t) => $t->copy()->addSeconds($shift), $times);
    }

    private function lastStop(string $direction): int
    {
        return $this->routes[$direction]->checkpoints->count() - 1;
    }

    /**
     * Arrival time at each stop: distance at 40–50 km/h, 2–5 minutes at each
     * stop, and now and then a delay.
     *
     * @return array<int, Carbon>
     */
    private function legTimes(string $direction, Carbon $start, int $lastStop): array
    {
        $stops = $this->routes[$direction]->checkpoints->values();
        $time = $start->copy();
        $times = [0 => $time->copy()];

        for ($i = 1; $i <= $lastStop; $i++) {
            $km = $stops[$i]->pivot->km_from_origin - $stops[$i - 1]->pivot->km_from_origin;
            $delay = match (true) {
                mt_rand(1, 100) <= 70 => mt_rand(0, 3),
                mt_rand(1, 100) <= 83 => mt_rand(4, 10),
                default => mt_rand(12, 25),
            };
            $time = $time->copy()->addMinutes((int) round($km / mt_rand(40, 50) * 60) + mt_rand(2, 5) + $delay);
            $times[$i] = $time;
        }

        return $times;
    }

    private function announcements(User $admin): void
    {
        $posts = [
            [
                'category' => 'Advisory', 'is_pinned' => true,
                'published_at' => now()->subDays(2)->setTime(7, 30), 'expires_at' => now()->addDays(12),
                'title' => 'Road repair near Maramag: expect delays',
                'title_fil' => 'May inaayos na daan malapit sa Maramag: asahan ang abala',
                'title_ceb' => "Gi-ayo ang dalan duol sa Maramag: paabot og delay",
                'body_ceb' => "Gi-ayo sa DPWH ang bahin sa national highway duol sa lungsod sa Maramag. Sirado ang usa ka lane gikan 7:00 AM hangtod 5:00 PM.\n\nPosibleng ma-late og 15–20 minutos ang mga byahe nga moagi sa Maramag hangtod mahuman ang trabaho. Salamat sa inyong pagpailub.",
                'body' => "DPWH is repairing part of the national highway near Maramag town proper. One lane is closed from 7:00 AM to 5:00 PM.\n\nTrips passing Maramag may run 15–20 minutes late until the work is done. Thank you for your patience.",
                'body_fil' => "May inaayos ang DPWH na bahagi ng national highway malapit sa bayan ng Maramag. Sarado ang isang lane mula 7:00 AM hanggang 5:00 PM.\n\nMaaaring mahuli nang 15–20 minuto ang mga biyaheng dadaan sa Maramag hanggang matapos ang ginagawa. Salamat sa inyong pasensya.",
            ],
            [
                'category' => 'Advisory', 'is_pinned' => false,
                'published_at' => now()->subHours(2), 'expires_at' => now()->addDay(),
                'title' => 'Heavy rain advisory for Bukidnon',
                'title_fil' => 'Abiso: malakas na ulan sa Bukidnon',
                'title_ceb' => "Pahibalo: kusog nga ulan sa Bukidnon",
                'body_ceb' => "Nagpagawas ang PAGASA og yellow rainfall warning sa Bukidnon. Mohinay ang among mga bus sa basa nga dalan, mao nga mas dugay ang byahe kaysa sa naandan. Pag-amping kitang tanan.",
                'body' => 'PAGASA has raised a yellow rainfall warning over Bukidnon. Our drivers will slow down on wet roads, so trips may take longer than usual. Please stay safe.',
                'body_fil' => 'Nagtaas ang PAGASA ng yellow rainfall warning sa Bukidnon. Babagal ang takbo ng aming mga bus sa basang daan, kaya maaaring mas matagal ang biyahe kaysa karaniwan. Mag-ingat po tayong lahat.',
            ],
            [
                'category' => 'Schedule', 'is_pinned' => false,
                'published_at' => now()->subDays(5)->setTime(9, 0), 'expires_at' => null,
                'title' => 'New 4:00 AM trip from Kibawe',
                'title_fil' => 'Bagong biyahe mula Kibawe, 4:00 AM',
                'title_ceb' => "Bag-ong byahe gikan Kibawe, 4:00 AM",
                'body_ceb' => "Sugod karong semanaha, naay bus nga mobiya sa Kibawe matag adlaw sa 4:00 AM. Moabot kini sa CDO Agora Terminal mga 8:00 AM.",
                'body' => 'Starting this week, a bus leaves Kibawe every day at 4:00 AM and reaches CDO Agora Terminal at about 8:00 AM.',
                'body_fil' => 'Simula ngayong linggo, may bus na aalis sa Kibawe araw-araw nang 4:00 AM. Darating ito sa CDO Agora Terminal nang mga 8:00 AM.',
            ],
            [
                'category' => 'Lost and Found', 'is_pinned' => false, 'bus_number' => '8804',
                'published_at' => now()->subDay()->setTime(16, 20), 'expires_at' => now()->addDays(14),
                'title' => 'Found: black backpack on Bus 8804',
                'title_fil' => 'Naiwang gamit: itim na backpack sa Bus 8804',
                'title_ceb' => "Nabilin nga gamit: itom nga backpack sa Bus 8804",
                'body_ceb' => "Naay nabilin nga itom nga backpack sa Bus 8804 (Kibawe → CDO) gahapon sa hapon. Makuha kini sa tag-iya sa ticket office sa CDO Agora Terminal. Pagdala lang og valid ID ug isulti unsay sulod niini.",
                'body' => 'A black backpack was left on Bus 8804 (Kibawe → CDO) yesterday afternoon. The owner can claim it at the CDO Agora Terminal ticket office. Please bring a valid ID and tell us what is inside.',
                'body_fil' => 'May naiwang itim na backpack sa Bus 8804 (Kibawe → CDO) kahapon ng hapon. Puwede itong kunin ng may-ari sa ticket office ng CDO Agora Terminal. Magdala lang ng valid ID at sabihin kung ano ang laman nito.',
            ],
            [
                'category' => 'Lost and Found', 'is_pinned' => false, 'bus_number' => '8810',
                'published_at' => now()->subHours(5), 'expires_at' => now()->addDays(14),
                'title' => 'Found: umbrella and school ID on Bus 8810',
                'title_fil' => 'Naiwang gamit: payong at school ID sa Bus 8810',
                'title_ceb' => "Nabilin nga gamit: payong ug school ID sa Bus 8810",
                'body_ceb' => "Naay nakit-an nga asul nga payong ug school ID sa Bus 8810 (CDO → Kibawe) ganina sa buntag. Makuha kini sa tag-iya sa opisina sa Valencia checkpoint.\n\nNaa pud kay nawala? Tawag sa among hotline ug isulti ang numero sa bus, imong byahe, ug oras sa imong pagsakay.",
                'body' => "A blue umbrella and a school ID were found on Bus 8810 (CDO → Kibawe) this morning. The owner can claim them at the Valencia checkpoint office.\n\nLost something too? Call our hotline and tell us the bus number, your trip, and the time you rode.",
                'body_fil' => "May nakitang asul na payong at school ID sa Bus 8810 (CDO → Kibawe) kaninang umaga. Puwede itong kunin ng may-ari sa opisina sa Valencia checkpoint.\n\nMay nawala ka rin ba? Tumawag sa aming hotline at sabihin ang numero ng bus, ang biyahe mo, at oras ng iyong sakay.",
            ],
            [
                'category' => 'Lost and Found', 'is_pinned' => false, 'bus_number' => '8807',
                'published_at' => now()->subDays(3)->setTime(18, 10), 'expires_at' => now()->addDays(11),
                'title' => 'Looking for: a phone left on Bus 8807',
                'title_fil' => 'Hinahanap: cellphone na naiwan sa Bus 8807',
                'title_ceb' => "Gipangita: cellphone nga nabilin sa Bus 8807",
                'body_ceb' => "Naay pasahero nga nakabilin og itom nga cellphone sa Bus 8807 (Kibawe → CDO), sa byahe sa 5:00 PM. Kung nakita nimo o napunit nimo kini nga wala tuyoa, tawag sa among hotline o ihatag sa bisan kinsang Line Inspector.",
                'body' => 'A passenger left a black phone on Bus 8807 (Kibawe → CDO) on the 5:00 PM trip. If you saw it or picked it up by mistake, please call our hotline or hand it to any Line Inspector.',
                'body_fil' => 'May pasaherong nakaiwan ng itim na cellphone sa Bus 8807 (Kibawe → CDO), sa biyahe ng 5:00 PM. Kung nakita mo o nadampot mo ito nang hindi sinasadya, tumawag sa aming hotline o iabot sa kahit sinong Line Inspector.',
            ],
            [
                'category' => 'Holiday', 'is_pinned' => false,
                'published_at' => now()->addDays(10)->setTime(8, 0), 'expires_at' => null, // scheduled
                'title' => 'Undas: extra trips from Oct 31 to Nov 2',
                'title_fil' => 'Undas: may dagdag na biyahe mula Okt 31 hanggang Nob 2',
                'title_ceb' => "Undas: dugang byahe gikan Okt 31 hangtod Nob 2",
                'body_ceb' => "Para sa Undas, naay dugang bus gikan CDO Agora Terminal ug Kibawe matag 30 minutos, gikan 4:00 AM hangtod 8:00 PM.\n\nPaabot og taas nga linya sa mga terminal. Pag-abot og sayo.",
                'body' => "For All Saints' Day and All Souls' Day, extra buses leave CDO Agora Terminal and Kibawe every 30 minutes from 4:00 AM to 8:00 PM.\n\nExpect long lines at the terminals. Please come early.",
                'body_fil' => "Para sa Undas, may dagdag na bus mula CDO Agora Terminal at Kibawe tuwing 30 minuto, mula 4:00 AM hanggang 8:00 PM.\n\nAsahan ang mahabang pila sa mga terminal. Pumunta po nang maaga.",
            ],
            [
                'category' => 'Fare Update', 'is_pinned' => false,
                'published_at' => null, 'expires_at' => null, // draft
                'title' => 'New fares from the LTFRB',
                'title_fil' => 'Bagong pamasahe mula sa LTFRB',
                'title_ceb' => "Bag-ong plete gikan sa LTFRB",
                'body_ceb' => "Sumala sa pinakabag-ong provincial fare adjustment sa LTFRB, ₱12.00 ang plete sa ordinaryong bus sa unang 5 km, ug ₱2.20 sa matag sunod nga km. Naa gihapoy 20% discount ang mga estudyante, senior citizen, ug PWD.",
                'body' => 'Following the latest LTFRB provincial fare adjustment, ordinary buses charge ₱12.00 for the first 5 km and ₱2.20 for every km after that. Students, senior citizens and PWDs still get 20% off.',
                'body_fil' => 'Ayon sa pinakabagong provincial fare adjustment ng LTFRB, ₱12.00 ang pamasahe sa ordinaryong bus para sa unang 5 km, at ₱2.20 sa bawat susunod na km. May 20% discount pa rin ang mga estudyante, senior citizen, at PWD.',
            ],
            [
                'category' => 'Advisory', 'is_pinned' => false,
                'published_at' => now()->subDays(10)->setTime(5, 0), 'expires_at' => now()->subDays(8), // expired
                'title' => 'Typhoon advisory: trips suspended',
                'title_fil' => 'Abiso sa bagyo: walang biyahe muna',
                'title_ceb' => "Pahibalo sa bagyo: wala sa'y byahe",
                'body_ceb' => "Gihunong sa usa ang tanang byahe samtang naa ang Signal No. 2 sa Bukidnon. Balik na sa normal ang mga byahe.",
                'body' => 'All trips were suspended while Signal No. 2 was up over Bukidnon. Trips are back to normal.',
                'body_fil' => 'Itinigil muna ang lahat ng biyahe habang nakataas ang Signal No. 2 sa Bukidnon. Balik na sa normal ang mga biyahe.',
            ],
        ];

        foreach ($posts as $post) {
            $this->remember(Announcement::create($post + ['created_by' => $admin->id]));
        }
    }

    /**
     * Three lost item reports, one at each stage, so Admin › Lost items has
     * something to show. No contact details: the demo never keeps them.
     */
    private function lostItems($buses): void
    {
        $bus = fn (string $number) => $buses->firstWhere('number', $number);
        $reports = [
            ['item' => 'bag', 'route' => 's', 'time_of_day' => 'afternoon', 'bus' => '8804', 'description' => 'Black backpack, Jansport, school ID inside', 'status' => 'looking', 'ago' => 120],
            ['item' => 'phone', 'route' => 'n', 'time_of_day' => 'evening', 'bus' => '8807', 'description' => 'Black Samsung phone with a cracked case', 'status' => 'found', 'ago' => 60 * 26],
            ['item' => 'wallet', 'route' => 's', 'time_of_day' => 'morning', 'bus' => null, 'description' => 'Brown wallet with a student ID', 'status' => 'claimed', 'ago' => 60 * 72],
        ];

        foreach ($reports as $r) {
            $report = LostItemReport::create([
                'item' => $r['item'], 'bus_route_id' => $this->routes[$r['route']]->id, 'time_of_day' => $r['time_of_day'],
                'bus_id' => $r['bus'] ? $bus($r['bus'])?->id : null, 'bus_number' => $r['bus'],
                'description' => $r['description'], 'contact' => null, 'status' => $r['status'], 'locale' => 'en',
            ]);
            $report->forceFill(['created_at' => now()->subMinutes($r['ago']), 'updated_at' => now()->subMinutes(intdiv($r['ago'], 2))])->save();
            $this->remember($report);
        }
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  T  $model
     * @return T
     */
    private function remember($model)
    {
        SampleRecord::remember($model);

        return $model;
    }
}
