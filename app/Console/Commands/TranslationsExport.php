<?php

namespace App\Console\Commands;

use App\Support\TranslationKeys;
use Illuminate\Console\Command;

class TranslationsExport extends Command
{
    protected $signature = 'app:translations-export {--path=docs/translations-review.csv}';

    protected $description = 'Write every English, Tagalog and Bisaya phrase to a CSV the group can review in Excel';

    public function handle(): int
    {
        $english = TranslationKeys::load('en');
        $filipino = TranslationKeys::load('fil');
        $bisaya = TranslationKeys::load('ceb');
        $notes = json_decode((string) @file_get_contents(lang_path('fil.notes.json')), true) ?: [];

        $path = base_path($this->option('path'));
        $out = fopen($path, 'w');
        fwrite($out, "\u{FEFF}"); // Excel needs the BOM to read UTF-8 (₱, ↔, …)
        fputcsv($out, ['key', 'English', 'Tagalog', 'Bisaya', 'notes'], escape: '');

        foreach (TranslationKeys::used() as $key) {
            $note = $notes[$key] ?? '';
            if (! isset($filipino[$key]) || ! isset($bisaya[$key])) {
                $note = trim('MISSING. '.$note);
            }
            fputcsv($out, [$key, $english[$key] ?? $key, $filipino[$key] ?? '', $bisaya[$key] ?? '', $note], escape: '');
        }

        fclose($out);

        $checks = count(array_filter($notes, fn ($note) => str_starts_with($note, 'CHECK')));
        $this->info("Wrote {$this->option('path')} ({$checks} phrases marked CHECK).");

        return self::SUCCESS;
    }
}
