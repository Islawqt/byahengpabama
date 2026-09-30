<?php

namespace App\Support\Setup;

/**
 * The outcome of one environment check, with the fix to show if it failed.
 */
final class CheckResult
{
    public const OK = 'ok';

    public const WARN = 'warn';

    public const FAIL = 'fail';

    private function __construct(
        public readonly string $status,
        public readonly string $label,
        public readonly ?string $fix = null,
    ) {}

    public static function ok(string $label): self
    {
        return new self(self::OK, $label);
    }

    public static function warn(string $label, string $fix): self
    {
        return new self(self::WARN, $label, $fix);
    }

    public static function fail(string $label, string $fix): self
    {
        return new self(self::FAIL, $label, $fix);
    }

    public function failed(): bool
    {
        return $this->status === self::FAIL;
    }

    /**
     * Plain-ASCII lines, so the output reads correctly in any Windows console.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $tag = match ($this->status) {
            self::OK => '[ OK ]',
            self::WARN => '[WARN]',
            default => '[FAIL]',
        };

        $lines = ["  {$tag} {$this->label}"];

        foreach ($this->fix ? explode("\n", $this->fix) : [] as $line) {
            $lines[] = '         '.$line;
        }

        return $lines;
    }
}
