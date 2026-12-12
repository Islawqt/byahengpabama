<?php

namespace App\Support\Sample;

use App\Models\Bus;
use App\Models\BusRoute;
use App\Models\Complaint;
use App\Models\LostItemReport;
use App\Models\SampleRecord;
use Illuminate\Support\Carbon;

/**
 * DEMO ONLY: sample complaints and lost item reports that keep the admin bell
 * in step with the rest of the demo. Seeded with a mix of ages (some new, some
 * past the 3-day overdue line, some handled); during the day demo:tick now and
 * then files a new one (so the bell rings while presenting) and handles old
 * ones (so the list stays a realistic size). No contact details: the demo
 * never keeps them. Every record is remembered as a sample, so demo:reset and
 * sample:clear remove them.
 */
class DemoInbox
{
    /** About one new item per this many minutes of the day, on average. */
    public const EVERY_MINUTES = 40;

    /** Never more than this many open sample items at once. */
    public const MAX_OPEN = 9;

    private const COMPLAINTS = [
        ['no_stop', 'The bus did not stop at the waiting shed even if I waved.', 'This morning'],
        ['overcharging', 'I was charged the full fare even with my student ID.', 'Earlier today'],
        ['staff', 'The conductor was rude when I asked for my change.', 'Yesterday afternoon'],
        ['driving', 'The driver was overtaking on the curves near Impasugong.', 'This afternoon'],
        ['other', 'The aircon was not working the whole trip.', 'Last trip'],
        ['no_stop', 'Passed by Dologon without stopping, I waited 40 minutes.', 'Around 2 PM'],
        ['overcharging', 'Charged 10 pesos more than the fare on the website.', 'Today'],
    ];

    private const LOST = [
        ['item' => 'other', 'description' => 'Blue folding umbrella under the seat'],
        ['item' => 'phone', 'description' => 'White iPhone with a clear case'],
        ['item' => 'bag', 'description' => 'Small brown sling bag with keys inside'],
        ['item' => 'wallet', 'description' => 'Black wallet with a company ID'],
    ];

    /** The starting mix for a fresh demo: new, overdue and handled. */
    public static function seed(): void
    {
        $buses = Bus::query()->whereIn('id', SampleRecord::idsFor(Bus::class))->pluck('number')->values();
        $bus = fn (int $i) => $buses[$i % max(1, $buses->count())] ?? null;

        // [complaint index, status, minutes ago]
        $mix = [
            [0, 'new', 18],
            [1, 'new', 60 * 3],
            [4, 'new', 60 * 26],
            [2, 'in_progress', 60 * 24 * 4 + 90],   // overdue
            [5, 'new', 60 * 24 * 5],                 // overdue
            [3, 'resolved', 60 * 24 * 6],
        ];
        foreach ($mix as $n => [$i, $status, $ago]) {
            self::complaint($i, $status, now()->subMinutes($ago), $bus($n + 2));
        }

        // One lost item still being looked for after 4 days (overdue).
        self::lost(0, 'looking', now()->subDays(4)->subMinutes(40), $bus(4));
    }

    /** A minute of the demo day: sometimes a new item, and old ones get handled. */
    public static function tick(): ?string
    {
        $made = null;
        $open = Complaint::whereIn('id', SampleRecord::idsFor(Complaint::class))->whereIn('status', ['new', 'in_progress'])->count()
            + LostItemReport::whereIn('id', SampleRecord::idsFor(LostItemReport::class))->where('status', 'looking')->count();

        if ($open < self::MAX_OPEN && mt_rand(1, self::EVERY_MINUTES) === 1) {
            $buses = Bus::query()->whereIn('id', SampleRecord::idsFor(Bus::class))->pluck('number');
            $number = $buses->isNotEmpty() ? $buses->random() : null;
            if (mt_rand(1, 3) === 1) {
                $made = self::lost(mt_rand(0, count(self::LOST) - 1), 'looking', now(), $number)->ticket;
            } else {
                $made = self::complaint(mt_rand(0, count(self::COMPLAINTS) - 1), 'new', now(), $number)->ticket;
            }
        }

        // Staff "work" on the oldest ones, so the overdue list doesn't grow forever.
        Complaint::whereIn('id', SampleRecord::idsFor(Complaint::class))->where('status', 'new')
            ->where('created_at', '<', now()->subDays(6))->update(['status' => 'resolved']);
        Complaint::whereIn('id', SampleRecord::idsFor(Complaint::class))->where('status', 'in_progress')
            ->where('created_at', '<', now()->subDays(7))->update(['status' => 'resolved']);
        LostItemReport::whereIn('id', SampleRecord::idsFor(LostItemReport::class))->where('status', 'looking')
            ->where('created_at', '<', now()->subDays(6))->update(['status' => 'found']);

        return $made;
    }

    private static function complaint(int $i, string $status, Carbon $at, ?string $bus): Complaint
    {
        [$category, $details, $when] = self::COMPLAINTS[$i];
        $complaint = Complaint::create([
            'category' => $category, 'bus_number' => $bus, 'when' => $when, 'details' => $details,
            'contact' => null, 'status' => $status, 'locale' => 'en',
        ]);
        $complaint->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
        SampleRecord::remember($complaint);

        return $complaint;
    }

    private static function lost(int $i, string $status, Carbon $at, ?string $bus): LostItemReport
    {
        $item = self::LOST[$i];
        $route = BusRoute::query()->inRandomOrder()->first();
        $report = LostItemReport::create([
            'item' => $item['item'], 'bus_route_id' => $route->id,
            'time_of_day' => ['morning', 'afternoon', 'evening'][mt_rand(0, 2)],
            'bus_id' => $bus ? Bus::where('number', $bus)->value('id') : null, 'bus_number' => $bus,
            'description' => $item['description'], 'contact' => null, 'status' => $status, 'locale' => 'en',
        ]);
        $report->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
        SampleRecord::remember($report);

        return $report;
    }
}
