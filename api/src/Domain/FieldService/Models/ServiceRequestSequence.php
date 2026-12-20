<?php

namespace Domain\FieldService\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRequestSequence extends Model
{
    /** {@inheritdoc} */
    protected $fillable = [
        'year',
        'last_number',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'year' => 'integer',
        'last_number' => 'integer',
    ];
}
