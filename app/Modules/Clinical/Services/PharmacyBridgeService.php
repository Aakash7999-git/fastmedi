<?php

namespace App\Modules\Clinical\Services;

use App\Models\Pharmacy\Medicine;
use Illuminate\Support\Collection;

/**
 * Clean read-only bridge to Phase 2 Pharmacy catalog.
 * Never auto-dispenses prescriptions without authorized pharmacist verification.
 */
class PharmacyBridgeService
{
    public function searchAvailableMedicines(string $term, int $limit = 15): Collection
    {
        if (! class_exists(Medicine::class)) {
            return collect();
        }

        return Medicine::where('is_active', true)
            ->when(trim($term) !== '', function ($q) use ($term) {
                $q->where(fn ($sub) => $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('generic_name', 'like', "%{$term}%")
                    ->orWhere('brand_name', 'like', "%{$term}%"));
            })
            ->withSum(['batches as sellable_stock' => fn ($q) => $q->where('status', 'active')->whereDate('expiry_date', '>=', now()->toDateString())], 'available_quantity')
            ->orderBy('name')
            ->take($limit)
            ->get()
            ->map(fn (Medicine $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'generic_name' => $m->generic_name,
                'strength' => $m->strength,
                'prescription_category' => $m->prescription_category,
                'available_stock' => (int) ($m->sellable_stock ?? 0),
            ]);
    }
}
