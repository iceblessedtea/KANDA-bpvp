<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaMeeting extends Model
{
    protected $fillable = [
        'agenda_id',
        'chairperson',
        'participants',
        'discussion',
        'decisions',
        'follow_ups',
    ];

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }
}
