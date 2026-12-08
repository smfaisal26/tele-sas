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
        $map = null; // column map from a header row: ['name'=>[i..], 'phone'=>[i..], 'address'=>[i..]]
        $out = [];
        foreach ($rows as $r) {
            $r = array_map(fn ($v) => trim((string) $v), $r);
            $phoneIdx = null;
            if ($map && $map['phone']) {
                foreach ($map['phone'] as $i) if (\App\Models\Lead::normalize($r[$i] ?? '')) { $phoneIdx = $i; break; }
            }
            if ($phoneIdx === null) {
                foreach ($r as $i => $v) if (\App\Models\Lead::normalize($v)) { $phoneIdx = $i; break; }
            }
            if ($phoneIdx === null) {
                if (!$out && ($m = self::header($r))) $map = $m; // header row
                continue;
            }
            $phone = $r[$phoneIdx];
            if ($map && ($map['name'] || $map['address'])) {
                $pick = fn ($cols) => implode(', ', array_filter(array_map(fn ($i) => $r[$i] ?? '', $cols), fn ($v) => $v !== ''));
                $name = $pick($map['name']) ?: null;
                $addr = $pick($map['address']) ?: null;
            } else {
                [$name, $addr] = self::split(array_diff_key($r, [$phoneIdx => 1]));
            }
            $out[] = [$name, $phone, $addr];
        }
        return $out;
    }

    /** no header: first text cell = name, everything else = address */
    public static function split(array $cells): array
    {
        $rest = array_values(array_filter($cells, fn ($v) => trim((string) $v) !== ''));
        $name = $rest[0] ?? null;
        $addr = count($rest) > 1 ? implode(', ', array_slice($rest, 1)) : null;
        return [$name, $addr];
    }

    protected static function header(array $r): ?array
    {
        $map = ['name' => [], 'phone' => [], 'address' => []];
        foreach ($r as $i => $v) {
            $h = mb_strtolower(trim($v));
            if ($h === '') continue;
            if (preg_match('/phone|mobile|number|contact|cell|whatsapp|নাম্বার|নম্বর|মোবাইল|ফোন/u', $h)) $map['phone'][] = $i;
            elseif (preg_match('/address|addr|area|thana|upazila|district|city|zilla|zila|location|ঠিকানা|এলাকা|থানা|জেলা|উপজেলা/u', $h)) $map['address'][] = $i;
            elseif (preg_match('/name|customer|client|নাম|কাস্টমার/u', $h)) $map['name'][] = $i;
        }
        return ($map['name'] || $map['phone'] || $map['address']) ? $map : null;
    }

    protected static function text(string $path): array
    {
        $raw = file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (!mb_check_encoding($raw, 'UTF-8')) $raw = mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE, Windows-1252');
        $first = strtok($raw, "\n");
        $sep = str_contains($first, "\t") ? "\t" : (str_contains($first, ';') && !str_contains($first, ',') ? ';' : ',');
        $fh = fopen('php://temp', 'r+'); fwrite($fh, $raw); rewind($fh);
        $rows = [];
        while (($r = fgetcsv($fh, 0, $sep, '"', '')) !== false) {
            if ($r === [null]) continue;
            $rows[] = $r;
        }
        fclose($fh);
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
                $col = count($r);
                if (preg_match('/^([A-Z]+)/', (string) $c['r'], $m)) {
                    $col = 0; foreach (str_split($m[1]) as $ch) $col = $col * 26 + ord($ch) - 64; $col--;
                }
                $v = (string) $c->v;
                if ((string) $c['t'] === 's') $v = $shared[(int) $v] ?? '';
                elseif ((string) $c['t'] === 'inlineStr') $v = (string) $c->is->t;
                elseif (is_numeric($v) && str_contains(strtolower($v), 'e')) $v = number_format((float) $v, 0, '', '');
                $r[$col] = $v;
            }
            if ($r) { $max = max(array_keys($r)); $r += array_fill(0, $max + 1, ''); ksort($r); }
            $rows[] = $r;
        }
        return $rows;
    }
}
