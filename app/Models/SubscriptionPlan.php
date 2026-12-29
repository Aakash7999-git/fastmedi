<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubscriptionPlan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'slug',
        'description',
        'currency',
        'monthly_price',
        'yearly_price',
        'trial_days',
        'max_users',
        'max_branches',
        'storage_limit_mb',
        'is_featured',
        'is_custom',
        'is_active',
        'sort_order',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'yearly_price' => 'decimal:2',
            'trial_days' => 'integer',
            'max_users' => 'integer',
            'max_branches' => 'integer',
            'storage_limit_mb' => 'integer',
            'is_featured' => 'boolean',
            'is_custom' => 'boolean',
            'is_active' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(SubscriptionFeature::class)->orderBy('sort_order');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function hasFeature(string $key): bool
    {
        $feature = $this->features->firstWhere('feature_key', $key);

        return $feature ? (bool) $feature->is_enabled : false;
    }

    public function priceForCycle(string $cycle): float
    {
        return $cycle === 'yearly' ? (float) $this->yearly_price : (float) $this->monthly_price;
    }

    public function userLimitLabel(): string
    {
        return $this->max_users < 0 ? 'Unlimited' : (string) $this->max_users;
    }

    public function branchLimitLabel(): string
    {
        return $this->max_branches < 0 ? 'Unlimited' : (string) $this->max_branches;
    }
}
