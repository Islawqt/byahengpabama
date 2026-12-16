<?php

namespace App\Support;

use Symfony\Component\Finder\Finder;

/**
 * The English phrases the translated pages use, found by scanning for __('…').
 * Admin and inspector screens stay English for now, so they are skipped.
 */
class TranslationKeys
{
    /** Phrases built at runtime (enum labels, categories), so a scan can't see them. */
    public const DYNAMIC = [
        'In Transit', 'Incoming', 'At Terminal', 'Arrived', 'No recent report',
        'Advisory', 'Schedule', 'Fare Update', 'Holiday', 'Route Change',
        'Ordinary', 'Aircon', 'Deluxe', 'Super Deluxe', 'Luxury', 'Admin', 'Line Inspector',
        'Breakdown', 'Flat tire', 'Other problem',
        // Ally (chat helper) complaints (App\Models\Complaint)
        'Overcharging', 'Rude driver or conductor', 'Reckless driving', 'Bus did not stop', 'Something else',
        'New', 'In progress', 'Resolved',
        // Lost something? form (App\Models\LostItemReport)
        'Bag', 'Phone', 'Wallet or ID', 'Morning', 'Afternoon', 'Evening', 'Looking', 'Found', 'Claimed',
        'Backpack, handbag, plastic bag', 'Or charger, earphones', 'Cards, money, documents', 'Umbrella, clothes, others',
    ];

    private const SKIP = ['admin/', 'layouts/admin', 'layouts/staff', 'profile/', 'styleguide', 'inspector.blade'];

    /** @return list<string> */
    public static function used(): array
    {
        $keys = self::DYNAMIC;
        $files = Finder::create()->files()->in(resource_path('views'))->name('*.blade.php');

        foreach ($files as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());
            foreach (self::SKIP as $skip) {
                if (str_contains($path, $skip)) {
                    continue 2;
                }
            }
            $keys = [...$keys, ...self::scan($file->getContents())];
        }

        foreach (['app/Support/Duration.php', 'app/Support/HelperText.php', 'app/Http/Controllers/HelperController.php', 'app/Http/Controllers/LostItemController.php', 'app/Http/Controllers/Auth/ChangePasswordController.php', 'app/Http/Controllers/Auth/PasswordResetLinkController.php', 'app/Http/Middleware/DemoGuard.php', 'app/Models/BusRoute.php'] as $php) {
            $keys = [...$keys, ...self::scan(file_get_contents(base_path($php)))];
        }

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    /** @return list<string> */
    private static function scan(string $source): array
    {
        preg_match_all("/(?:__|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", $source, $matches);

        // Skip group keys like 'auth.failed'; those live in lang/fil/*.php.
        return array_values(array_filter(
            array_map(fn ($key) => str_replace("\\'", "'", $key), $matches[1]),
            fn ($key) => ! preg_match('/^[a-z_]+\.[a-z_.]+$/', $key),
        ));
    }

    /** @return array<string, string> */
    public static function load(string $locale): array
    {
        $path = lang_path($locale.'.json');

        return is_file($path) ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
    }
}
