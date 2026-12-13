<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TravelRequest extends Model
{
    public const CATEGORY_FOR_SELF = 'for_self';
    public const CATEGORY_ON_BEHALF = 'on_behalf';

    protected $fillable = [
        'user_id',
        'is_on_behalf',
        'booking_category',
        'traveler_name',
        'traveler_department',
        'phone_number',
        'project_id',
        'destination',
        'origin',
        'passenger_count',
        'additional_passengers',
        'flight_type',
        'travel_date',
        'return_date',
        'purpose',
        'status',
        'pm_id',
        'hod_id',
        'remarks',
        'rejection_reason',
        'pm_approved_at',
        'hod_approved_at',
        'archived_at',
        'archived_by',
    ];

    protected $casts = [
        'is_on_behalf' => 'boolean',
        'additional_passengers' => 'array',
        'pm_approved_at' => 'datetime',
        'hod_approved_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    /**
     * Full names of passengers other than the requester.
     *
     * @return array<int, string>
     */
    public function additionalPassengerNames(): array
    {
        return is_array($this->additional_passengers)
            ? array_values(array_filter($this->additional_passengers))
            : [];
    }

    public function isCategorized(): bool
    {
        return in_array($this->booking_category, [self::CATEGORY_FOR_SELF, self::CATEGORY_ON_BEHALF], true);
    }

    public function isForSelf(): bool
    {
        return $this->booking_category === self::CATEGORY_FOR_SELF;
    }

    public function isOnBehalfCategory(): bool
    {
        return $this->booking_category === self::CATEGORY_ON_BEHALF;
    }

    public function bookingCategoryLabel(): ?string
    {
        return match ($this->booking_category) {
            self::CATEGORY_FOR_SELF => 'For Self',
            self::CATEGORY_ON_BEHALF => 'On Behalf',
            default => null,
        };
    }

    public function primaryTravelerName(): string
    {
        if ($this->is_on_behalf && filled($this->traveler_name)) {
            return (string) $this->traveler_name;
        }

        return (string) ($this->user?->name ?? 'Unknown');
    }

    /**
     * Primary traveler plus any additional passengers (for display).
     *
     * @return array<int, string>
     */
    public function allPassengerNames(): array
    {
        $names = array_filter([$this->primaryTravelerName()]);

        return array_merge($names, $this->additionalPassengerNames());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function pm(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pm_id');
    }

    public function hod(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hod_id');
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function scopeForHeadOffice(Builder $query): Builder
    {
        return $query->whereHas('project', fn (Builder $q) => $q->headOffice());
    }
}
