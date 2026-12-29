<?php

namespace App\Modules\Laboratory\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaboratoryTestParameter extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id', 'test_id', 'name', 'result_type', 'unit',
        'ref_min', 'ref_max', 'ref_male_min', 'ref_male_max',
        'ref_female_min', 'ref_female_max', 'critical_low', 'critical_high',
        'reference_text', 'sort_order',
    ];

    public function test(): BelongsTo { return $this->belongsTo(LaboratoryTest::class, 'test_id'); }

    /**
     * Resolves configured reference range strictly from DB (never hardcoded).
     *
     * @return array{min: ?float, max: ?float, label: string}
     */
    public function rangeForSex(?string $gender): array
    {
        $sex = strtolower((string) $gender);
        if ($sex === 'male' && ($this->ref_male_min !== null || $this->ref_male_max !== null)) {
            $min = $this->ref_male_min !== null ? (float) $this->ref_male_min : null;
            $max = $this->ref_male_max !== null ? (float) $this->ref_male_max : null;
        } elseif ($sex === 'female' && ($this->ref_female_min !== null || $this->ref_female_max !== null)) {
            $min = $this->ref_female_min !== null ? (float) $this->ref_female_min : null;
            $max = $this->ref_female_max !== null ? (float) $this->ref_female_max : null;
        } else {
            $min = $this->ref_min !== null ? (float) $this->ref_min : null;
            $max = $this->ref_max !== null ? (float) $this->ref_max : null;
        }

        $label = $this->reference_text ?: (($min !== null && $max !== null) ? "{$min} – {$max}" : ($min !== null ? "≥ {$min}" : ($max !== null ? "≤ {$max}" : 'N/A')));

        return ['min' => $min, 'max' => $max, 'label' => $label];
    }
}
