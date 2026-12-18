<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationHistory extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'from_status' => RegistrationStatus::class,
            'to_status' => RegistrationStatus::class,
        ];
    }

    public const ACTIONS = [
        'registro' => 'Registro recibido',
        'verificacion' => 'Verificación automática',
        'reenvio' => 'Corrección reenviada',
        'aprobar' => 'Aprobado por el administrador',
        'pedir_correccion' => 'Corrección solicitada',
        'lista_de_espera' => 'Enviado a lista de espera',
        'rechazar' => 'Rechazado por el administrador',
        'cancelar' => 'Lugar cancelado',
        'promocion_automatica' => 'Promoción automática desde la lista de espera',
        'vencimiento' => 'Venció el plazo de reenvío',
        'ejemplo' => 'Dato de ejemplo',
    ];

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? str_replace('_', ' ', $this->action);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
