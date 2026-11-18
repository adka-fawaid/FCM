<?php

namespace App\Services\Cmf;

use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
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

        $number = $sequence->current_number + 1;

        DB::table('document_sequences')
            ->where('id', $sequence->id)
            ->update(['current_number' => $number, 'updated_at' => $date]);

        $month = (int) $date->format('n');
        $roman = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$month];

        return sprintf('%03d/%s/TI/%s/%d', $number, $type, $roman, $year);
    }
}
