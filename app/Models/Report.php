<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    public const CATEGORIES = ['SERVICE', 'DRIVER', 'CUSTOMER', 'PAYMENT', 'APP', 'OTHER'];
    public const STATUSES = ['OPEN', 'IN_REVIEW', 'RESOLVED'];

    protected $table = 'REPORTS';
    protected $primaryKey = 'ID';
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'CREATED_AT' => 'datetime',
            'UPDATED_AT' => 'datetime',
            'RESOLVED_AT' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'REPORTER_USER_ID', 'ID');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'BOOKING_ID', 'ID');
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'HANDLED_BY_USER_ID', 'ID');
    }
}
