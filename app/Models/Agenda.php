<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Agenda extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'location',
        'started_at',
        'ended_at',
        'is_ai_draft',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'is_ai_draft' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::forceDeleting(function (Agenda $agenda): void {
            foreach ($agenda->photos as $photo) {
                Storage::disk('public')->delete([$photo->path, $photo->thumbnail_path]);
            }
            foreach ($agenda->documents as $document) {
                Storage::disk('local')->delete($document->path);
            }
            foreach ($agenda->vacancyFlyers as $flyer) {
                Storage::disk('public')->delete([$flyer->path, $flyer->thumbnail_path]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function meeting(): HasOne
    {
        return $this->hasOne(AgendaMeeting::class);
    }

    public function guestVisit(): HasOne
    {
        return $this->hasOne(AgendaGuestVisit::class);
    }

    public function otherActivity(): HasOne
    {
        return $this->hasOne(AgendaOtherActivity::class);
    }

    public function jobVacancies(): HasMany
    {
        return $this->hasMany(JobVacancy::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(AgendaPhoto::class)->orderBy('uploaded_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AgendaDocument::class)->orderBy('uploaded_at');
    }

    public function vacancyFlyers(): HasMany
    {
        return $this->hasMany(AgendaVacancyFlyer::class)->orderBy('uploaded_at');
    }
}
