<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medidor extends Model
{
    use HasFactory;

    protected $table = 'medidores';

    protected $fillable = [
        'user_id',
        'codigo_medidor',
        'numero_serie',
        'estado',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function planillas(): HasMany
    {
        return $this->hasMany(Planilla::class, 'medidor_id');
    }
}
