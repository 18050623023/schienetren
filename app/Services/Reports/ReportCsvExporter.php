<?php

namespace App\Services\Reports;

use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCsvExporter
{
    /**
     * Stream CSV dengan UTF-8 BOM agar karakter dan pemisah kolom terbaca rapi di Excel.
     *
     * @param  callable(resource): void  $writer
     */
    public static function stream(string $fileName, callable $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($writer): void {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM untuk kompatibilitas Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            $writer($handle);

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Stream CSV sederhana dari satu baris header dan daftar baris data.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, scalar|null>>  $rows
     */
    public static function fromRows(string $fileName, array $headers, iterable $rows): StreamedResponse
    {
        return static::stream($fileName, function ($handle) use ($headers, $rows): void {
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
        });
    }
}
