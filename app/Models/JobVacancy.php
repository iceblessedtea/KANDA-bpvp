<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobVacancy extends Model
{
    protected $fillable = [
        'agenda_id',
        'position',
        'quota',
        'qualifications',
        'work_location',
        'deadline',
    ];

    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'deadline' => 'date',
        ];
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }
}
