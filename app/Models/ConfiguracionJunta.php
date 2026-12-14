<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfiguracionJunta extends Model
{
    use HasFactory;

    protected $table = 'configuracion_junta';

    protected $fillable = [
        'nombre_junta',
        'ruc',
        'direccion',
        'banco_nombre',
        'tipo_cuenta',
        'numero_cuenta',
        'titular_cuenta',
        'correo_contacto',
    ];
}
