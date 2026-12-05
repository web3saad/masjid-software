<?php

namespace App\Core\Export;

use App\Core\Audit\AuditLogger;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a UTF-8 CSV (with BOM, so Excel shows Kannada/Malayalam correctly).
 * Rows are written as they are read, so large registers use little memory.
 */
final class CsvExport
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, mixed>>  $rows
     */
    public static function download(string $name, array $headers, iterable $rows): StreamedResponse
    {
        app(AuditLogger::class)->record('exported', null, null, ['export' => $name]);

        $filename = $name.'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, escape: '');

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row), escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection (=, +, -, @ at the start of a cell). */
    private static function cell(mixed $value): string
    {
        $value = $value instanceof \BackedEnum ? (method_exists($value, 'label') ? $value->label() : $value->value) : $value;
        $value = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) ($value ?? '');

        return preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'".$value : $value;
    }
}
