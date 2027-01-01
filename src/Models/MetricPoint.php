<?php

namespace Cachet\Models;

use Cachet\Database\Factories\MetricPointFactory;
use Cachet\Enums\MetricTypeEnum;
use Cachet\Events\Metrics\MetricPointCreated;
use Cachet\Events\Metrics\MetricPointDeleted;
use DateTime;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $metric_id
 * @property float $value
 * @property ?float $sum_value
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property int $counter
 * @property Metric $metric
 * @property-read float $calculated_value
 *
 * @method static MetricPointFactory factory($count = null, $state = [])
 */
class MetricPoint extends Model
{
    /** @use HasFactory<MetricPointFactory> */
    use HasFactory;

    /** @var array<string, string> */
    protected $casts = [
        'value' => 'float',
        'sum_value' => 'float',
    ];

    /** @var list<string> */
    protected $hidden = ['sum_value'];

    /** @var array<string, class-string> */
    protected $dispatchesEvents = [
        'created' => MetricPointCreated::class,
        'deleted' => MetricPointDeleted::class,
    ];

    /** @var list<string> */
    protected $fillable = [
        'value',
        'sum_value',
        'counter',
        'created_at',
    ];

    public function calculatedValue(): Attribute
    {
        return Attribute::make(
            get: function (): float {
                // Preserve the historical API result even for averages. Only the first reading survived.
                if ($this->sum_value === null) {
                    return $this->value * $this->counter;
                }

                return $this->counter > 1 && $this->metric->calc_type === MetricTypeEnum::average
                    ? $this->sum_value / $this->counter
                    : $this->sum_value;
            }
        );
    }

    /**
     * Override the created_at column to round the value into a 30-second interval.
     */
    public function createdAt(): Attribute
    {
        return Attribute::make(
            set: function ($createdAt) {
                if (! $createdAt) {
                    return;
                }

                if (! $createdAt instanceof DateTime) {
                    $createdAt = Carbon::parse($createdAt);
                }

                $timestamp = $createdAt->getTimestamp();
                $timestamp = 30 * round($timestamp / 30);

                return Carbon::createFromTimestamp($timestamp, config('app.timezone'));
            }
        );
    }

    /**
     * Get the metric the point belongs to.
     */
    public function metric(): BelongsTo
    {
        return $this->belongsTo(Metric::class);
    }

    /**
     * Determine if the metric point was created within the threshold.
     */
    public function withinThreshold(int $threshold, string|int|DateTime|null $timestamp = null): bool
    {
        if (blank($timestamp)) {
            $now = now();
        }

        $now ??= Carbon::parse($timestamp);

        return $this->created_at->startOfMinute()->diffInMinutes($now->startOfMinute(), true) < $threshold;
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): Factory
    {
        return MetricPointFactory::new();
    }
}
