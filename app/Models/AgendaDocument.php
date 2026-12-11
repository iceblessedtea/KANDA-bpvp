<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaDocument extends Model
{
    protected $fillable = [
        'agenda_id',
        'uploaded_by',
        'path',
        'original_name',
        'extension',
        'mime_type',
        'size_bytes',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isPdf(): bool
    {
        return strtolower($this->extension) === 'pdf' || $this->mime_type === 'application/pdf';
    }

    public function formattedSize(): string
    {
        if ($this->size_bytes < 1024) {
            return $this->size_bytes.' B';
        }
        if ($this->size_bytes < 1024 * 1024) {
            return number_format($this->size_bytes / 1024, 1).' KB';
        }

        return number_format($this->size_bytes / (1024 * 1024), 2).' MB';
    }

    public function badgeClasses(): string
    {
        return match (strtolower($this->extension)) {
            'pdf' => 'bg-rose-100 text-rose-900 border-rose-200 dark:bg-rose-950/70 dark:text-rose-200 dark:border-rose-800',
            'doc', 'docx' => 'bg-sky-100 text-sky-950 border-sky-200 dark:bg-sky-950/70 dark:text-sky-200 dark:border-sky-800',
            'xls', 'xlsx', 'csv' => 'bg-emerald-100 text-emerald-900 border-emerald-200 dark:bg-emerald-950/70 dark:text-emerald-200 dark:border-emerald-800',
            'ppt', 'pptx' => 'bg-amber-100 text-amber-900 border-amber-200 dark:bg-amber-950/70 dark:text-amber-200 dark:border-amber-800',
            default => 'bg-slate-200 text-slate-900 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
        };
    }
}
