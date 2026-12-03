<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Traveller covered by a travel policy (snapshot taken when the policy is created).
 *
 * @property int $id
 * @property int $policy_id
 * @property int|null $insured_person_id
 * @property string $full_name
 * @property string|null $first_name the three names (kept apart for Euro Assist)
 * @property string|null $last_name the surname
 * @property string|null $gender
 * @property string|null $nationality
 * @property CarbonImmutable $birth_date
 * @property string $passport_no
 */
class PolicyTraveller extends Model
{
    protected $fillable = ['insured_person_id', 'full_name', 'first_name', 'last_name', 'gender', 'nationality', 'birth_date', 'passport_no'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    /** The saved person this copy was taken from (gone if the customer deleted them). */
    public function insuredPerson(): BelongsTo
    {
        return $this->belongsTo(InsuredPerson::class);
    }
}
