<?php

namespace App\Enums;

enum ServiceRequestStatus: string
{
    case Recibido = 'recibido';
    case EnRevision = 'en_revision';
    case Clasificado = 'clasificado';
    case EnCotizacion = 'en_cotizacion';
    case CotizacionAceptada = 'cotizacion_aceptada';
    case CotizacionRechazada = 'cotizacion_rechazada';
    case Convertido = 'convertido';
    case Descartado = 'descartado';

    public function label(): string
    {
        return match ($this) {
            self::Recibido => 'Recibido',
            self::EnRevision => 'En revisión',
            self::Clasificado => 'Clasificado',
            self::EnCotizacion => 'En cotización OP03',
            self::CotizacionAceptada => 'Cotización aceptada',
            self::CotizacionRechazada => 'Cotización rechazada',
            self::Convertido => 'Convertido en caso',
            self::Descartado => 'Descartado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Recibido => 'bg-sky-100 text-sky-700',
            self::EnRevision => 'bg-amber-100 text-amber-700',
            self::Clasificado => 'bg-indigo-100 text-indigo-700',
            self::EnCotizacion => 'bg-orange-100 text-orange-700',
            self::CotizacionAceptada => 'bg-teal-100 text-teal-700',
            self::CotizacionRechazada => 'bg-red-100 text-red-700',
            self::Convertido => 'bg-green-100 text-green-700',
            self::Descartado => 'bg-gray-200 text-gray-600',
        };
    }

    /** Transiciones permitidas desde cada estado. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Recibido => [
                self::EnRevision,
                self::Clasificado,
                self::EnCotizacion,
                self::Convertido,
                self::Descartado,
            ],
            self::EnRevision => [
                self::Clasificado,
                self::EnCotizacion,
                self::Convertido,
                self::Descartado,
            ],
            self::Clasificado => [
                self::EnCotizacion,
                self::Convertido,
                self::Descartado,
            ],
            self::EnCotizacion => [
                self::CotizacionAceptada,
                self::CotizacionRechazada,
                self::Clasificado,
                self::Descartado,
            ],
            self::CotizacionAceptada => [self::Convertido, self::Descartado],
            self::CotizacionRechazada => [self::EnCotizacion, self::Clasificado, self::Descartado],
            self::Convertido, self::Descartado => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
