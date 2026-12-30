<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NumberGenerator
{
    public static function next(string $prefix, string $table, string $column, bool $withYear = true): string
    {
        $prefixMap = [
            'BK' => 'booking_prefix',
            'INV' => 'invoice_prefix',
            'RCP' => 'receipt_prefix',
            'AGR' => 'agreement_prefix',
        ];
        if (isset($prefixMap[strtoupper($prefix)])) {
            $configured = trim((string) \App\Models\Setting::getValue($prefixMap[strtoupper($prefix)], $prefix));
            if ($configured !== '') {
                $prefix = preg_replace('/[^A-Za-z0-9]/', '', $configured) ?: $prefix;
            }
        }
        $yearPart = $withYear ? now()->format('Y') . '-' : '';
        $fullPrefix = strtoupper($prefix) . '-' . $yearPart;

        $last = DB::table($table)
            ->where($column, 'like', $fullPrefix . '%')
            ->orderByDesc('id')
            ->value($column);

        $nextSeq = 1;
        if ($last) {
            $suffix = Str::afterLast($last, '-');
            if (is_numeric($suffix)) {
                $nextSeq = ((int) $suffix) + 1;
            }
        }

        $candidate = $fullPrefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
        while (DB::table($table)->where($column, $candidate)->exists()) {
            $nextSeq++;
            $candidate = $fullPrefix . str_pad((string) $nextSeq, 5, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }
}
