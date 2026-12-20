<?php

namespace Domain\FieldService\Support;

use Domain\FieldService\Models\ServiceRequestSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class ServiceRequestNumber
{
    public static function next(): string
    {
        return DB::transaction(function (): string {
            $year = (int) now()->year;
            $sequence = ServiceRequestSequence::query()->where('year', $year)->lockForUpdate()->first();

            if ($sequence === null) {
                $sequence = new ServiceRequestSequence([
                    'year' => $year,
                    'last_number' => 0,
                ]);

                try {
                    $sequence->save();
                } catch (UniqueConstraintViolationException) {
                    $sequence = ServiceRequestSequence::query()->where('year', $year)->lockForUpdate()->firstOrFail();
                }
            }

            $sequence->last_number++;
            $sequence->save();

            return sprintf('SR-%d-%06d', $year, $sequence->last_number);
        });
    }
}
