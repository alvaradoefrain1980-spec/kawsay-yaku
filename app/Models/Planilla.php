<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Planilla extends Model
{
    use HasFactory;

    protected $table = 'planillas';

    protected $fillable = [
        'medidor_id',
        'periodo',
        'lectura_anterior',
        'lectura_actual',
        'consumo_m3',
        'valor_total',
        'fecha_emision',
        'fecha_vencimiento',
        'estado',
    ];

    protected $casts = [
        'lectura_anterior' => 'integer',
        'lectura_actual' => 'integer',
        'consumo_m3' => 'integer',
        'valor_total' => 'decimal:2',
        'fecha_emision' => 'date',
        'fecha_vencimiento' => 'date',
    ];

    public function medidor(): BelongsTo
    {
        return $this->belongsTo(Medidor::class, 'medidor_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'planilla_id');
    }

    public function pagoAprobado(): HasOne
    {
        return $this->hasOne(Pago::class, 'planilla_id')->where('estado_validacion', 'Aprobado');
    }

    /**
     * Calcula el valor total de la planilla según la tarifa comunitaria configurable.
     */
    public static function calcularValor(
        int $consumoM3,
        float $tarifaBase = 3.00,
        int $metrosBase = 15,
        float $valorM3Adicional = 0.35
    ): float {
        if ($consumoM3 <= $metrosBase) {
            return round($tarifaBase, 2);
        }

        return round($tarifaBase + (($consumoM3 - $metrosBase) * $valorM3Adicional), 2);
    }
}
