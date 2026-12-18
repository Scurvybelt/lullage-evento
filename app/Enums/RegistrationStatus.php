<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Enviado = 'ENVIADO';
    case EnRevision = 'EN_REVISION';
    case Aprobado = 'APROBADO';
    case FaltaInformacion = 'FALTA_INFORMACION';
    case ListaDeEspera = 'LISTA_DE_ESPERA';
    case Rechazado = 'RECHAZADO';
    case Cancelado = 'CANCELADO';

    public function label(): string
    {
        return match ($this) {
            self::Enviado => 'Enviado',
            self::EnRevision => 'En revisión',
            self::Aprobado => 'Aprobado',
            self::FaltaInformacion => 'Falta información',
            self::ListaDeEspera => 'Lista de espera',
            self::Rechazado => 'Rechazado',
            self::Cancelado => 'Cancelado',
        };
    }

    /** Clases Tailwind para la etiqueta. */
    public function badge(): string
    {
        return match ($this) {
            self::Enviado, self::EnRevision => 'bg-sage text-ink',
            self::Aprobado => 'bg-emerald-100 text-emerald-900',
            self::FaltaInformacion => 'bg-amber-100 text-amber-900',
            self::ListaDeEspera => 'bg-sky-100 text-sky-900',
            self::Rechazado => 'bg-red-100 text-red-900',
            self::Cancelado => 'bg-stone-200 text-stone-700',
        };
    }

    /** ¿Cuenta como registro activo para la regla "un correo, un registro"? */
    public function isActive(): bool
    {
        return ! in_array($this, [self::Rechazado, self::Cancelado], true);
    }

    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
