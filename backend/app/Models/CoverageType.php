<?php

namespace App\Models;

use App\Enums\InsuranceProduct;
use Database\Factories\CoverageTypeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $name_en
 * @property string $base_price
 * @property bool $is_mandatory
 * @property bool $is_active
 */
class CoverageType extends Model
{
    /** @use HasFactory<CoverageTypeFactory> */
    use HasFactory;

    public const THIRD_PARTY = 'THIRD_PARTY';

    public const COMPREHENSIVE = 'COMPREHENSIVE';

    /**
     * وثيقة تأمين المركبات الآلية الموحدة: the compulsory cover plus part of the supplementary cover
     * (third-party property). Its price is the compulsory premium plus its base_price (the addition).
     * Numbered by the company only: it is not issued at the authority.
     */
    public const UNIFIED = 'UNIFIED';

    /** The unified policy as first set up (migration and seeder); the dashboard can change it afterwards. */
    public const UNIFIED_DEFAULTS = [
        'name' => 'وثيقة تأمين المركبات الآلية الموحدة',
        'name_en' => 'Unified Motor Vehicle Policy',
        'description' => 'تضم التأمين الإجباري وجزءًا من التأمين التكميلي: إصابة ووفاة الغير بالكامل، والأضرار المادية لممتلكات الغير حتى 10,000 د.ل. السعر الأساسي هنا هو الإضافة على قسط الإجباري.',
        'base_price' => 100.00,
        'is_mandatory' => false,
        'is_active' => true,
    ];

    protected $fillable = [
        'code',
        'name',
        'name_en',
        'description',
        'base_price',
        'is_mandatory',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function policies(): HasMany
    {
        return $this->hasMany(Policy::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isUnified(): bool
    {
        return $this->code === self::UNIFIED;
    }

    /** Can be bought: switched on here, and the unified policy only while its product is offered. */
    public function isAvailable(): bool
    {
        return $this->is_active && (! $this->isUnified() || InsuranceProduct::UnifiedMotor->isOffered());
    }

    /** The product a policy with this cover belongs to. */
    public function product(): InsuranceProduct
    {
        return $this->isUnified() ? InsuranceProduct::UnifiedMotor : InsuranceProduct::Motor;
    }

    /** The compulsory (third-party) cover: priced on its own, and the base of the unified policy. */
    public static function compulsory(): self
    {
        return self::query()->where('code', self::THIRD_PARTY)->firstOrFail();
    }

    /** Name in the current request locale (Arabic is the primary language). */
    public function localizedName(): string
    {
        return app()->getLocale() === 'en' && filled($this->name_en) ? $this->name_en : $this->name;
    }
}
