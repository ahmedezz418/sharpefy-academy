<?php

namespace App\Services;

use ZipArchive;

/** A bounded first-sheet XLSX reader. No formulas, macros, DTDs, links or archive extraction. */
class CourseImportReader
{
    public function localPath(string $path): string
    {
        $real = realpath($path);
        $root = realpath(base_path()).DIRECTORY_SEPARATOR;
        if (! $real || ! str_starts_with(strtolower($real), strtolower($root))) {
            throw new \InvalidArgumentException('Import paths must be inside the platform folder.');
        }

        return $real;
    }

    public function archive(string $path): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('Invalid ZIP.');
        }
        $total = 0;
        try {
            if ($zip->numFiles > 2000) {
                throw new \InvalidArgumentException('Too many archive entries.');
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                $this->safeName($entry['name']);
                $total += $entry['size'];
                if ($entry['size'] > 10 * 1024 * 1024 || $total > 50 * 1024 * 1024 || ($entry['encryption_method'] ?? 0) !== 0) {
                    throw new \InvalidArgumentException('Archive exceeds safe limits or is encrypted.');
                }
            }
        } catch (\Throwable $e) {
            $zip->close();
            throw $e;
        }

        return $zip;
    }

    public function safeName(string $name): void
    {
        if ($name === '' || str_contains($name, '\\') || str_contains($name, ':') || str_contains($name, "\0") || str_starts_with($name, '/') || in_array('..', explode('/', $name), true)) {
            throw new \InvalidArgumentException('Unsafe asset/archive name.');
        }
    }

    private function xml(string|false $text): \SimpleXMLElement
    {
        if (! $text || preg_match('/<!DOCTYPE|<!ENTITY/i', $text)) {
            throw new \InvalidArgumentException('Invalid or unsafe XML.');
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($text, \SimpleXMLElement::class, LIBXML_NONET);
            if (! $xml) {
                throw new \InvalidArgumentException('Invalid XML.');
            }

            return $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    public function rows(string $path): array
    {
        $path = $this->localPath($path);
        if (! is_file($path) || filesize($path) > 10 * 1024 * 1024) {
            throw new \InvalidArgumentException('Catalogue must be a file up to 10 MiB.');
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension === 'json') {
            $rows = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
            if (! is_array($rows) || ! array_is_list($rows)) {
                throw new \InvalidArgumentException('JSON must be an array of courses.');
            }
        } elseif ($extension === 'csv') {
            $handle = fopen($path, 'rb');
            try {
                $header = fgetcsv($handle, 0, ',', '"', '');
                if (! $header) {
                    throw new \InvalidArgumentException('Missing header.');
                }
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
                $rows = [];
                while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                    if ($values === [null]) {
                        continue;
                    }
                    $rows[] = $this->combine($header, $values);
                    if (count($rows) > 200) {
                        throw new \InvalidArgumentException('At most 200 courses per batch.');
                    }
                }
            } finally {
                fclose($handle);
            }
        } elseif ($extension === 'xlsx') {
            $rows = $this->xlsx($path);
        } else {
            throw new \InvalidArgumentException('Use CSV, XLSX or JSON.');
        }
        if (! $rows || count($rows) > 200) {
            throw new \InvalidArgumentException('Use 1–200 courses per batch.');
        }

        return $rows;
    }

    private function combine(array $header, array $values): array
    {
        if (count($header) !== count(array_unique($header)) || in_array('', $header, true) || count($header) !== count($values)) {
            throw new \InvalidArgumentException('Duplicate/empty headers or mismatched columns.');
        }

        return array_combine($header, $values);
    }

    private function xlsx(string $path): array
    {
        $zip = $this->archive($path);
        try {
            $workbook = $this->xml($zip->getFromName('xl/workbook.xml'));
            $sheet = $workbook->sheets->sheet[0];
            if (! $sheet) {
                throw new \InvalidArgumentException('Missing sheet.');
            }
            $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id;
            $rels = $this->xml($zip->getFromName('xl/_rels/workbook.xml.rels'));
            $target = null;
            foreach ($rels->Relationship as $rel) {
                if ((string) $rel['Id'] === $rid && (string) $rel['TargetMode'] !== 'External') {
                    $target = ltrim((string) $rel['Target'], '/');
                }
            }
            $this->safeName($target ?? '');
            $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach ($this->xml($zip->getFromName('xl/sharedStrings.xml'))->si as $si) {
                    $strings[] = $this->cellText($si);
                }
            }
            $matrix = [];
            foreach ($this->xml($zip->getFromName($sheetPath))->sheetData->row as $row) {
                $values = [];
                foreach ($row->c as $cell) {
                    if (isset($cell->f) || (string) $cell['t'] === 'e') {
                        throw new \InvalidArgumentException('Formula/error cells are not accepted.');
                    }
                    if (! preg_match('/^([A-Z]+)[0-9]+$/', (string) $cell['r'], $m)) {
                        throw new \InvalidArgumentException('Invalid cell reference.');
                    }
                    $index = 0;
                    foreach (str_split($m[1]) as $char) {
                        $index = $index * 26 + ord($char) - 64;
                    }
                    if ($index > 100) {
                        throw new \InvalidArgumentException('At most 100 columns.');
                    }
                    $value = match ((string) $cell['t']) {
                        's' => $strings[(int) $cell->v] ?? throw new \InvalidArgumentException('Invalid shared string.'),
                        'inlineStr' => $this->cellText($cell->is),
                        default => (string) $cell->v,
                    };
                    $values[$index - 1] = $value;
                }
                if ($values) {
                    $matrix[] = array_replace(array_fill(0, max(array_keys($values)) + 1, ''), $values);
                }
                if (count($matrix) > 201) {
                    throw new \InvalidArgumentException('At most 200 courses.');
                }
            }
            $header = array_shift($matrix) ?? [];

            return array_map(fn ($values) => $this->combine($header, array_pad($values, count($header), '')), $matrix);
        } finally {
            $zip->close();
        }
    }

    private function cellText(\SimpleXMLElement $cell): string
    {
        $text = (string) $cell->t;
        foreach ($cell->r as $run) {
            $text .= (string) $run->t;
        }

        return $text;
    }

    public function image(?string $assets, string $name): string
    {
        $this->safeName($name);
        $assets = $this->localPath($assets ?? '');
        if (is_dir($assets)) {
            $file = realpath($assets.DIRECTORY_SEPARATOR.$name);
            if (! $file || ! str_starts_with(strtolower($file), strtolower($assets.DIRECTORY_SEPARATOR)) || ! is_file($file) || filesize($file) > 2 * 1024 * 1024) {
                throw new \InvalidArgumentException('Missing/oversized cover.');
            }
            $bytes = file_get_contents($file);
        } else {
            $zip = $this->archive($assets);
            try {
                $bytes = $zip->getFromName($name);
                if ($bytes === false || strlen($bytes) > 2 * 1024 * 1024) {
                    throw new \InvalidArgumentException('Missing/oversized cover.');
                }
            } finally {
                $zip->close();
            }
        }
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp']) || $info[0] > 4096 || $info[1] > 4096) {
            throw new \InvalidArgumentException('Invalid cover image.');
        }

        return $bytes;
    }
}
