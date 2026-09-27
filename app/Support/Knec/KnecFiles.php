<?php

// app/Support/Knec/KnecFiles.php

namespace App\Support\Knec;

use App\Models\KnecDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * KNEC document PDFs on the private "local" disk (knec-documents/…), served only through TEOS's own
 * routes so the permission and grade checks always run. Official documents: never auto-deleted.
 */
final class KnecFiles
{
    private const DISK = 'local';

    public static function store(UploadedFile $file): string
    {
        $path = 'knec-documents/'.Str::uuid().'.pdf';
        Storage::disk(self::DISK)->put($path, (string) file_get_contents((string) $file->getRealPath()));

        return $path;
    }

    /**
     * Copies a PDF already on the server (the documents shipped in docs/knec).
     */
    public static function storeFrom(string $absolutePath): string
    {
        $path = 'knec-documents/'.Str::uuid().'.pdf';
        Storage::disk(self::DISK)->put($path, (string) file_get_contents($absolutePath));

        return $path;
    }

    public static function delete(string $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    public static function exists(KnecDocument $document): bool
    {
        return Storage::disk(self::DISK)->exists($document->file_path);
    }

    /**
     * @return array{media_type: string, data: string}|null base64, for the AI
     */
    public static function forAi(KnecDocument $document): ?array
    {
        $bytes = Storage::disk(self::DISK)->get($document->file_path);

        return $bytes === null ? null : ['media_type' => 'application/pdf', 'data' => base64_encode($bytes)];
    }

    /**
     * The PDF in the browser's own viewer, or as a download.
     */
    public static function response(KnecDocument $document, bool $download = false): StreamedResponse
    {
        abort_unless(self::exists($document), 404);

        $name = Str::slug($document->title).'.pdf';

        return Storage::disk(self::DISK)->response($document->file_path, $name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ], $download ? 'attachment' : 'inline');
    }

    /**
     * Pages in a PDF, counted from its page objects (good enough for a label; null when unsure).
     */
    public static function countPages(string $absolutePath): ?int
    {
        $bytes = (string) @file_get_contents($absolutePath);
        $count = preg_match_all('/\/Type\s*\/Page[^s]/', $bytes);

        return $count > 0 && $count < 5000 ? $count : null;
    }
}
