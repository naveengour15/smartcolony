<?php

namespace App\Models;

use App\Models\Concerns\HasTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankDetail extends Model
{
    use HasTenant;

    protected $fillable = [
        'tenant_id',
        'bank_account_name',
        'bank',
        'bank_account_no',
        'ifsc_no',
        'qr_code_photo',
        'status',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
