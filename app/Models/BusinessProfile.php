<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessProfile extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'legal_name',
        'display_name',
        'owner_name',
        'email',
        'mobile',
        'alternate_phone',
        'website',
        'address_line_1',
        'address_line_2',
        'state',
        'district',
        'city',
        'pin_code',
        'country',
        'gstin',
        'pan_number',
        'registration_number',
        'license_number',
        'license_expiry_date',
        'license_details',
        'working_hours',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'license_expiry_date' => 'date',
            'license_details' => 'array',
            'working_hours' => 'array',
        ];
    }

    public function fullAddress(): string
    {
        return collect([
            $this->address_line_1,
            $this->address_line_2,
            $this->city,
            $this->district,
            $this->state,
            $this->pin_code,
        ])->filter()->implode(', ');
    }
}
