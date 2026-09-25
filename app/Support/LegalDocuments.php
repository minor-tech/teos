<?php

// app/Support/LegalDocuments.php

namespace App\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The terms and privacy notice: current versions, and their text for the current language.
 */
final class LegalDocuments
{
    public const TERMS = 'terms';

    public const PRIVACY = 'privacy';

    /**
     * @return array<string, string> document => current version
     */
    public static function currentVersions(): array
    {
        return [
            self::TERMS => (string) config('teos.legal.terms_version'),
            self::PRIVACY => (string) config('teos.legal.privacy_version'),
        ];
    }

    public static function isDraft(string $document): bool
    {
        return str_contains(self::currentVersions()[$document] ?? '', 'draft');
    }

    /**
     * The document as HTML. Markdown is written by TEOS, never by users; raw HTML in it is escaped anyway.
     */
    public static function html(string $document): string
    {
        $version = self::currentVersions()[$document] ?? throw new InvalidArgumentException("Unknown legal document [{$document}].");

        $path = collect([app()->getLocale(), config('app.fallback_locale')])
            ->unique()
            ->map(fn (string $locale) => resource_path("legal/{$locale}/{$document}-{$version}.md"))
            ->first(fn (string $path) => is_file($path))
            ?? throw new InvalidArgumentException("No text for [{$document}] version [{$version}].");

        return Str::markdown((string) file_get_contents($path), ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
