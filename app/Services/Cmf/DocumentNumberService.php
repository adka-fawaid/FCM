<?php

namespace App\Services\Cmf;

use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    public function preview($type)
    {
        $date = now();
        $year = (int) $date->format('Y');
        $current = DB::table('document_sequences')
            ->where('document_type', $type)
            ->where('document_year', $year)
            ->value('current_number');
        $current = max((int) $current, $this->highestPersistedNumber($type, $year));
        $month = (int) $date->format('n');
        $roman = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$month];

        return sprintf('%03d/%s/TI/%s/%d', ((int) $current) + 1, $type, $roman, $year);
    }

    public function next($type)
    {
        $date = now();
        $year = (int) $date->format('Y');

        DB::table('document_sequences')->insertOrIgnore([
            'document_type' => $type,
            'document_year' => $year,
            'current_number' => 0,
            'created_at' => $date,
            'updated_at' => $date,
        ]);

        $sequence = DB::table('document_sequences')
            ->where('document_type', $type)
            ->where('document_year', $year)
            ->lockForUpdate()
            ->first();

        $number = max((int) $sequence->current_number, $this->highestPersistedNumber($type, $year)) + 1;

        DB::table('document_sequences')
            ->where('id', $sequence->id)
            ->update(['current_number' => $number, 'updated_at' => $date]);

        $month = (int) $date->format('n');
        $roman = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$month];

        return sprintf('%03d/%s/TI/%s/%d', $number, $type, $roman, $year);
    }

    private function highestPersistedNumber($type, $year)
    {
        $meta = collect(config('cmf.documents', []))->first(function ($document) use ($type) {
            return strtoupper($document['code']) === strtoupper($type);
        });
        if (!$meta) return 0;

        $highest = 0;
        foreach ($meta['model']::query()
            ->where('document_number', 'like', '%/' . $meta['code'] . '/TI/%/' . (int) $year)
            ->pluck('document_number') as $documentNumber) {
            if (preg_match('/^(\d+)\/' . preg_quote($meta['code'], '/') . '\/TI\/[IVX]+\/' . (int) $year . '$/', $documentNumber, $matches)) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return $highest;
    }
}
