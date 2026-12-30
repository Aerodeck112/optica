<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class LocationSpecialist extends Pivot
{
    public $incrementing = true;

    protected $table = 'location_specialist';

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'is_active' => 'boolean',
            'online_enabled' => 'boolean',
            'online_paused' => 'boolean',
            'notify_on_online_booking' => 'boolean',
        ];
    }

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
