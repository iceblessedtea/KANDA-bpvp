<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    public const FORM_TYPES = [
        'rapat' => 'Rapat / Notulensi',
        'tamu' => 'Kunjungan Tamu Perusahaan',
        'lainnya' => 'Kegiatan Lainnya',
    ];

    public const COLOR_OPTIONS = [
        'blue' => 'Biru Instansi',
        'amber' => 'Kuning / Terakota',
        'emerald' => 'Hijau Zamrud',
        'slate' => 'Abu-abu Batu',
        'rose' => 'Merah Bata',
        'violet' => 'Ungu Muda',
    ];

    protected $fillable = [
        'name',
        'slug',
        'form_type',
        'color',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function agendas(): HasMany
    {
        return $this->hasMany(Agenda::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function badgeClasses(): string
    {
        return match ($this->color) {
            'amber' => 'bg-amber-100 text-amber-900 border-amber-200 dark:bg-amber-950/70 dark:text-amber-200 dark:border-amber-800/70',
            'emerald' => 'bg-emerald-100 text-emerald-900 border-emerald-200 dark:bg-emerald-950/70 dark:text-emerald-200 dark:border-emerald-800/70',
            'slate' => 'bg-slate-200 text-slate-900 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
            'rose' => 'bg-rose-100 text-rose-900 border-rose-200 dark:bg-rose-950/70 dark:text-rose-200 dark:border-rose-800/70',
            'violet' => 'bg-violet-100 text-violet-900 border-violet-200 dark:bg-violet-950/70 dark:text-violet-200 dark:border-violet-800/70',
            default => 'bg-sky-100 text-sky-950 border-sky-200 dark:bg-sky-950/70 dark:text-sky-200 dark:border-sky-800/70',
        };
    }

    public function formTypeLabel(): string
    {
        return self::FORM_TYPES[$this->form_type] ?? $this->form_type;
    }
}
