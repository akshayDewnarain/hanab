<?php

namespace Domain\FieldService\Support;

use Domain\FieldService\Models\WorkOrderSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class WorkOrderNumber
{
    public static function next(): string
    {
        return DB::transaction(function (): string {
            $year = (int) now()->year;
            $sequence = WorkOrderSequence::query()->where('year', $year)->lockForUpdate()->first();

            if ($sequence === null) {
                $sequence = new WorkOrderSequence([
                    'year' => $year,
                    'last_number' => 0,
                ]);

                try {
                    $sequence->save();
                } catch (UniqueConstraintViolationException) {
                    $sequence = WorkOrderSequence::query()->where('year', $year)->lockForUpdate()->firstOrFail();
                }
            }

            $sequence->last_number++;
            $sequence->save();

            return sprintf('WO-%d-%06d', $year, $sequence->last_number);
        });
    }
}
