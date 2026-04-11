<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CltLayup extends Model {
    use HasFactory;
    protected $table = 'clt_layups';
    protected $fillable = [
        'supplier_id', 
        'name'
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function layers(): HasMany
    {
        return $this->hasMany(CltLayer::class, 'clt_layup_id')->orderBy('layer_order');
    }

    public function getTotalThicknessAttribute(): float
    {
        return (float) $this->layers()->sum('thickness');
    }

    public function getPlyCountAttribute(): int
    {
        return $this->layers()->count();
    }
}
