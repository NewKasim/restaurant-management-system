<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'start_time', 'end_time', 'grace_minutes', 'half_day_minutes', 'is_active'])]
class Shift extends Model
{
    protected function casts(): array
    {
        return [
            'grace_minutes' => 'integer',
            'half_day_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Shift start and end on a given date. A shift whose end time is not after
     * its start (e.g. 18:00–02:00) ends on the next day.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function windowFor(CarbonInterface $date): array
    {
        $day = CarbonImmutable::parse($date->toDateString());
        $start = $day->setTimeFromTimeString($this->start_time);
        $end = $day->setTimeFromTimeString($this->end_time);

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return [$start, $end];
    }

    public function durationMinutes(): int
    {
        [$start, $end] = $this->windowFor(now());

        return (int) $start->diffInMinutes($end);
    }

    /** "10:00 AM – 06:00 PM" */
    public function timing(): string
    {
        return CarbonImmutable::parse($this->start_time)->format('h:i A').' – '.CarbonImmutable::parse($this->end_time)->format('h:i A');
    }
}
