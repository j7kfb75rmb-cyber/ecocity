<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /** Защита от CSV-инъекций: ячейки, начинающиеся с = + - @, Excel воспринял бы как формулу. */
    public static function cell(mixed $value): string
    {
        $s = str_replace(["\r\n", "\r"], "\n", (string) ($value ?? ''));

        if ($s !== '' && preg_match('/^[=+\-@\t]/', $s)) {
            $s = "'".$s;
        }

        return $s;
    }

    public static function row($out, array $cells): void
    {
        fputcsv($out, array_map([self::class, 'cell'], $cells), ';', '"', '');
    }

    /** CSV для Excel: разделитель «;», UTF-8 с BOM. */
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            self::row($out, $header);
            foreach ($rows as $row) {
                self::row($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}