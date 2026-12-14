<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosPreOrderPayment extends Model
{
    use BelongsToCompanyUnit;

    protected $table = 'pos_preorder_payments';

    protected $fillable = [
        'company_unit_id',
        'pos_preorder_id',
        'pos_sale_id',
        'user_id',
        'payment_type',
        'payment_method',
        'amount',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PosPreOrder::class, 'pos_preorder_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(PosSale::class, 'pos_sale_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getRecognizedRevenueAttribute(): float
    {
        $order = $this->preOrder;
        $total = (float) ($order?->total ?? 0);
        if ($total <= 0) {
            return 0;
        }

        $recognizedTotal = max($total - (float) $order->material_talangan, 0);
        $previouslyPaid = $this->previousPaymentsAmount($order);
        $materialRemaining = max((float) $order->material_talangan - $previouslyPaid, 0);
        $recognizedPayment = max((float) $this->amount - $materialRemaining, 0);

        return round(min($recognizedPayment, max($recognizedTotal - max($previouslyPaid - (float) $order->material_talangan, 0), 0)), 2);
    }

    public function getRecognizedDiscountShareAttribute(): float
    {
        $order = $this->preOrder;
        $recognizedTotal = max((float) ($order?->total ?? 0) - (float) ($order?->material_talangan ?? 0), 0);
        if ($recognizedTotal <= 0) {
            return 0;
        }

        return (float) $order->discount * $this->recognized_revenue / $recognizedTotal;
    }

    public function getRecognizedMaterialTalanganAttribute(): float
    {
        $order = $this->preOrder;
        if (! $order) {
            return 0;
        }

        $materialTotal = min(max((float) $order->material_talangan, 0), max((float) $order->total, 0));

        return round(min((float) $this->amount, max($materialTotal - $this->previousPaymentsAmount($order), 0)), 2);
    }

    private function previousPaymentsAmount(PosPreOrder $order): float
    {
        if (! $this->paid_at || ! $this->exists) {
            return 0;
        }

        $isPreviousPayment = fn (self $payment): bool => $payment->paid_at->lessThan($this->paid_at)
            || ($payment->paid_at->equalTo($this->paid_at) && $payment->id < $this->id);

        if ($order->relationLoaded('payments')) {
            return (float) $order->payments
                ->filter($isPreviousPayment)
                ->sum(fn (self $payment) => (float) $payment->amount);
        }

        return (float) $order->payments()
            ->where(function ($query): void {
                $query->where('paid_at', '<', $this->paid_at)
                    ->orWhere(function ($query): void {
                        $query->where('paid_at', $this->paid_at)
                            ->where('id', '<', $this->id);
                    });
            })
            ->sum('amount');
    }
}
