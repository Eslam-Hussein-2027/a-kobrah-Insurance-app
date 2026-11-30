<?php

namespace App\Models;

use App\Enums\LicensePurpose;
use App\Enums\LicensingAuthority;
use App\Enums\ManufactureCountry;
use App\Enums\PolicyStatus;
use App\Enums\VehicleColor;
use App\Services\Regulator\RegulatorMode;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $owner_name
 * @property string|null $owner_address
 * @property string $plate_no
 * @property string $vin
 * @property string $make
 * @property string $model
 * @property int $year
 * @property int $engine_cc
 * @property int|null $horsepower
 * @property VehicleColor|null $color
 * @property ManufactureCountry|null $country_of_origin
 * @property LicensePurpose|null $license_purpose
 * @property int|null $seats
 * @property string|null $payload_tons
 * @property LicensingAuthority|null $licensing_authority
 * @property array{type: array{id: string, number: int, name: string}, spec: array{id: string, name: string}, detail: array{id: string, name: string}|null}|null $regulator_class
 *                                                                                                                                                                                the authority's vehicle class (see App\Services\Regulator\RegulatorCatalog)
 */
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    protected $fillable = [
        'owner_name',
        'owner_address',
        'plate_no',
        'vin',
        'make',
        'model',
        'year',
        'engine_cc',
        'horsepower',
        'color',
        'country_of_origin',
        'license_purpose',
        'seats',
        'payload_tons',
        'licensing_authority',
        'regulator_class',
    ];

    /** Filled for every vehicle added from now on; older ones are completed before a new policy. */
    public const REGISTRATION_DETAILS = [
        'owner_name', 'owner_address', 'horsepower', 'color', 'country_of_origin', 'license_purpose', 'seats', 'licensing_authority',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'engine_cc' => 'integer',
            'color' => VehicleColor::class,
            'country_of_origin' => ManufactureCountry::class,
            'license_purpose' => LicensePurpose::class,
            'horsepower' => 'integer',
            'seats' => 'integer',
            'payload_tons' => 'decimal:2',
            'licensing_authority' => LicensingAuthority::class,
            'regulator_class' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class);
    }

    /**
     * Everything the policy needs. With the authority linked, the vehicle also needs its official class
     * (and goods vehicles / trailers their tonnage).
     */
    public function hasRegistrationDetails(): bool
    {
        if (! collect(self::REGISTRATION_DETAILS)->every(fn (string $field) => filled($this->{$field}))) {
            return false;
        }

        return ! RegulatorMode::current()->usesAuthority() || $this->hasRegulatorClass();
    }

    public function hasRegulatorClass(): bool
    {
        $class = $this->regulator_class;

        if (! is_array($class) || blank($class['type']['id'] ?? null) || blank($class['spec']['id'] ?? null)) {
            return false;
        }

        // A trailer (type 9) is priced by its declared tonnage.
        return (int) ($class['type']['number'] ?? 0) !== 9 || (float) $this->payload_tons > 0;
    }

    public function ageInYears(): int
    {
        return self::ageForYear($this->year);
    }

    public static function ageForYear(int $manufactureYear): int
    {
        return max(0, (int) now()->year - $manufactureYear);
    }

    /** True when the vehicle has a policy that is awaiting payment or in force. */
    public function hasBlockingPolicy(): bool
    {
        return $this->policies()->whereIn('status', PolicyStatus::blocking())->exists();
    }
}
