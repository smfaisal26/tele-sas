<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

/** Reads phone rows from CSV / TXT / XLSX without extra packages. Returns [[name, phone, address], ...] */
class LeadImporter
{
    public static function read(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $rows = $ext === 'xlsx' ? self::xlsx($file->getRealPath()) : self::text($file->getRealPath());
        $out = [];
        foreach ($rows as $r) {
            $r = array_values(array_map(fn ($v) => trim((string) $v), $r));
            // find phone column (first cell that looks like a phone)
            $phone = null; $name = null; $addr = null;
            foreach ($r as $i => $v) {
                if (!$phone && \App\Models\Lead::normalize($v)) { $phone = $v; unset($r[$i]); break; }
            }
            if (!$phone) continue;
            $rest = array_values(array_filter($r, fn ($v) => $v !== ''));
            $name = $rest[0] ?? null; $addr = $rest[1] ?? null;
            $out[] = [$name, $phone, $addr];
        }
        return $out;
    }

    protected static function text(string $path): array
    {
        $rows = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
            $sep = str_contains($line, "\t") ? "\t" : (str_contains($line, ';') && !str_contains($line, ',') ? ';' : ',');
            $rows[] = str_getcsv($line, $sep);
        }
        return $rows;
    }

    protected static function xlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return [];
        $shared = [];
        if (($s = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $x = simplexml_load_string($s);
            foreach ($x->si as $si) {
                $shared[] = isset($si->t) ? (string) $si->t : implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if (!$sheet) return [];
        $x = simplexml_load_string($sheet);
        $rows = [];
        foreach ($x->sheetData->row as $row) {
            $r = [];
            foreach ($row->c as $c) {
                $v = (string) $c->v;
                if ((string) $c['t'] === 's') $v = $shared[(int) $v] ?? '';
                elseif ((string) $c['t'] === 'inlineStr') $v = (string) $c->is->t;
                elseif (is_numeric($v) && str_contains(strtolower($v), 'e')) $v = number_format((float) $v, 0, '', '');
                $r[] = $v;
            }
            $rows[] = $r;
        }
        return $rows;
    }
}
