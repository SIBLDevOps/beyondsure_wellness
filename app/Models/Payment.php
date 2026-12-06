<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Scopes\AdminRegionScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([AdminRegionScope::class])]
class Payment extends Model
{
    use Audited;

    /** The fields whose changes by staff are written to the audit log. */
    public function auditFields(): array
    {
        return ['status', 'method'];
    }

    /** How a payment was made, as shown to people. */
    public const METHODS = ['upi' => 'UPI', 'bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'razorpay' => 'Online (Razorpay)'];

    protected $fillable = ['order_id', 'method', 'reference', 'status', 'verified_by', 'verified_at', 'paid_at'];

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst(str_replace('_', ' ', (string) $this->method));
    }

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
