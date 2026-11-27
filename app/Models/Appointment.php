<?php

namespace App\Models;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use Carbon\CarbonInterface;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'walk_in_name',
        'barber_id',
        'appointment_date',
        'start_time',
        'end_time',
        'status',
        'source',
        'notes',
        'reminded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'status' => AppointmentStatus::class,
            'source' => AppointmentSource::class,
            'reminded_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)
            ->using(AppointmentService::class)
            ->withPivot('price')
            ->withTimestamps();
    }

    public function lines(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function scopeOnDate(Builder $query, CarbonInterface|string $date): Builder
    {
        return $query->whereDate('appointment_date', $date);
    }

    /**
     * Appointments that still reserve their barber's time.
     */
    public function scopeReservingSlot(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            AppointmentStatus::Cancelled->value,
            AppointmentStatus::NoShow->value,
        ]);
    }

    public function scopeChronological(Builder $query): Builder
    {
        return $query->orderBy('appointment_date')->orderBy('start_time');
    }

    public function isWalkIn(): bool
    {
        return $this->source === AppointmentSource::WalkIn;
    }

    public function isOnline(): bool
    {
        return $this->source === AppointmentSource::Online;
    }

    public function customerName(): string
    {
        return $this->customer?->name
            ?? $this->walk_in_name
            ?? 'Walk-in';
    }

    /**
     * The appointment start as a timezone-aware moment in the shop timezone.
     */
    public function startsAt(): Carbon
    {
        return $this->appointment_date->copy()->setTimeFromTimeString($this->start_time);
    }

    /**
     * The appointment end as a timezone-aware moment in the shop timezone.
     */
    public function endsAt(): Carbon
    {
        return $this->appointment_date->copy()->setTimeFromTimeString($this->end_time);
    }

    /**
     * The service names in booking order, for compact table cells.
     */
    public function serviceNames(): string
    {
        $names = $this->relationLoaded('services')
            ? $this->services->pluck('name')
            : $this->services()->pluck('name');

        return $names->isEmpty() ? 'No services' : $names->implode(', ');
    }
}
