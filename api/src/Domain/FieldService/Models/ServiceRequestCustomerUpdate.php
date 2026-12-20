<?php

namespace Domain\FieldService\Models;

use Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRequestCustomerUpdate extends Model
{
    /** {@inheritdoc} */
    protected $fillable = [
        'service_request_id',
        'message',
        'created_by',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'service_request_id' => 'integer',
        'created_by' => 'integer',
    ];

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
