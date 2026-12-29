<?php

namespace App\Modules\Clinical\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientTransfer extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'admission_id', 'from_ward_id', 'from_bed_id',
        'to_ward_id', 'to_bed_id', 'reason', 'transferred_by', 'transferred_at',
    ];

    protected function casts(): array { return ['transferred_at' => 'datetime']; }

    public function fromWard(): BelongsTo { return $this->belongsTo(HospitalWard::class, 'from_ward_id'); }
    public function toWard(): BelongsTo { return $this->belongsTo(HospitalWard::class, 'to_ward_id'); }
    public function fromBed(): BelongsTo { return $this->belongsTo(HospitalBed::class, 'from_bed_id'); }
    public function toBed(): BelongsTo { return $this->belongsTo(HospitalBed::class, 'to_bed_id'); }
}
