<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A doctor, chemist, stockist or hospital the field team (MR) visits. */
class FieldContact extends Model
{
    public const TYPES = ['doctor' => 'Doctor', 'chemist' => 'Chemist', 'stockist' => 'Stockist', 'hospital' => 'Hospital'];

    public const CLASSES = ['A' => 'A (most important)', 'B' => 'B', 'C' => 'C'];

    protected $fillable = ['type', 'name', 'speciality', 'qualification', 'class', 'firm', 'area', 'city', 'phone', 'email', 'birthday', 'anniversary',
        'lat', 'lng', 'owner_id', 'lead_id', 'notes', 'active'];

    protected function casts(): array
    {
        return ['phone' => 'encrypted', 'email' => 'encrypted', 'birthday' => 'date', 'anniversary' => 'date', 'active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (FieldContact $c) {
            if ($c->isDirty('phone')) {
                $c->phone_hash = filled($c->phone) ? Lead::hashPhone((string) $c->phone) : null;
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(DailyReportEntry::class);
    }

    /** Doctors etc. of this person (MR), their team (manager) or everyone (admin). */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        $ids = $user->visibleUserIds();

        return $ids === null ? $q : $q->whereIn('owner_id', $ids);
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->isAdmin() || $user->canSeeUser($this->owner_id);
    }

    /** How many times a month this class should be met. */
    public function monthlyTarget(): int
    {
        return CompanySetting::current()->fieldVisits($this->class);
    }

    public function label(): string
    {
        return ($this->type === 'doctor' && ! preg_match('/^dr\.?\s/i', (string) $this->name) ? 'Dr. ' : '').$this->name;
    }
}
