<?php

namespace App\Support;

class SafeCsv
{
    public static function download(string $name, array $headers, iterable $rows)
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ',', '"', '');
            foreach ($rows as $row) fputcsv($out, array_map(function ($v) {
                $s = (string) ($v ?? '');
                return preg_match('/^[\s\x00-\x1F]*[=+@-]/u', $s) || preg_match('/^[\t\r\n]/', $s) ? "'".$s : $s;
            }, $row), ',', '"', '');
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
