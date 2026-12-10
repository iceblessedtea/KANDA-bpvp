<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaGuestVisit extends Model
{
    protected $fillable = [
        'agenda_id',
        'company_name',
        'representative_name',
        'representative_contact',
        'representative_position',
        'purpose',
        'has_job_vacancy',
    ];

    protected function casts(): array
    {
        return [
            'has_job_vacancy' => 'boolean',
        ];
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }
}
