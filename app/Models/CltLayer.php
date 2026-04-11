<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CltLayer extends Model {
    use HasFactory;
    protected $table = 'clt_layers';
    protected $fillable = [
        'clt_layup_id', 
        'layer_order', 
        'thickness', 
        'width', 
        'angle'
    ];

    protected $casts = [
        'thickness' => 'decimal:2',
        'width'     => 'decimal:2',
        'angle'     => 'decimal:2',
    ];

    public function layup(): BelongsTo
    {
        return $this->belongsTo(CltLayup::class, 'clt_layup_id');
    }

    public function getOrientationAttribute(): string
    {
        return abs((float) $this->angle) >= 45 ? 'Transverse' : 'Longitudinal';
    }
}
