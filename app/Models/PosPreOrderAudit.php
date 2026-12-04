<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosPreOrderAudit extends Model
{
    use BelongsToCompanyUnit;

    protected $table = 'pos_preorder_audits';

    protected $fillable = ['company_unit_id', 'pos_preorder_id', 'user_id', 'changes'];

    protected $casts = ['changes' => 'array'];

    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PosPreOrder::class, 'pos_preorder_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
