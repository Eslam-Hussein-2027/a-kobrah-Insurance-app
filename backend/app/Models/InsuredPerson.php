<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\PersonRelationship;
use Carbon\CarbonImmutable;
use Database\Factories\InsuredPersonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Someone the customer insures (themselves or a family member).
 *
 * @property int $id
 * @property int $user_id
 * @property string $full_name the three names, as on the passport
 * @property string|null $surname family name (اللقب)
 * @property Gender|null $gender
 * @property string|null $nationality ISO 3166-1 alpha-2
 * @property PersonRelationship|null $relationship no longer asked
 * @property CarbonImmutable $birth_date
 * @property string|null $birth_place
 * @property string|null $passport_no
 * @property string|null $national_id
 */
class InsuredPerson extends Model
{
    /** @use HasFactory<InsuredPersonFactory> */
    use HasFactory;

    protected $table = 'insured_persons';

    protected $fillable = [
        'full_name',
        'surname',
        'gender',
        'nationality',
        'relationship',
        'birth_date',
        'birth_place',
        'passport_no',
        'national_id',
    ];

    protected function casts(): array
    {
        return [
            'relationship' => PersonRelationship::class,
            'gender' => Gender::class,
            'birth_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Three names and surname, as printed on the policy. */
    public function displayName(): string
    {
        return trim($this->full_name.' '.($this->surname ?? ''));
    }

    public function ageInYears(): int
    {
        return (int) $this->birth_date->diffInYears(CarbonImmutable::today());
    }
}
