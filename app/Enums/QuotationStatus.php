<?php

namespace App\Enums;

enum QuotationStatus: string
{
    case Borrador = 'borrador';
    case EnRevision = 'en_revision';
    case PendienteAprobacion = 'pendiente_aprobacion';
    case Aprobada = 'aprobada';
    case Emitida = 'emitida';
    case Aceptada = 'aceptada';
    case Rechazada = 'rechazada';
    case CambiosSolicitados = 'cambios_solicitados';
    case Vencida = 'vencida';
    case Cancelada = 'cancelada';
    case Reemplazada = 'reemplazada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::EnRevision => 'En revisión',
            self::PendienteAprobacion => 'Pendiente de aprobación',
            self::Aprobada => 'Aprobada internamente',
            self::Emitida => 'Emitida al cliente',
            self::Aceptada => 'Aceptada por el cliente',
            self::Rechazada => 'Rechazada por el cliente',
            self::CambiosSolicitados => 'Cambios solicitados',
            self::Vencida => 'Vencida',
            self::Cancelada => 'Cancelada',
            self::Reemplazada => 'Reemplazada por nueva versión',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Borrador => 'bg-gray-200 text-gray-700',
            self::EnRevision => 'bg-amber-100 text-amber-700',
            self::PendienteAprobacion => 'bg-orange-100 text-orange-700',
            self::Aprobada => 'bg-indigo-100 text-indigo-700',
            self::Emitida => 'bg-sky-100 text-sky-700',
            self::Aceptada => 'bg-green-100 text-green-700',
            self::Rechazada => 'bg-red-100 text-red-700',
            self::CambiosSolicitados => 'bg-yellow-100 text-yellow-800',
            self::Vencida => 'bg-gray-300 text-gray-700',
            self::Cancelada => 'bg-gray-200 text-gray-600',
            self::Reemplazada => 'bg-gray-200 text-gray-500',
        };
    }

    /** Transiciones permitidas desde cada estado. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Borrador => [self::EnRevision, self::PendienteAprobacion, self::Cancelada],
            self::EnRevision => [self::Borrador, self::PendienteAprobacion, self::Cancelada],
            self::PendienteAprobacion => [self::Aprobada, self::Borrador, self::Cancelada],
            self::Aprobada => [self::Emitida, self::Cancelada, self::Reemplazada],
            self::Emitida => [
                self::Aceptada,
                self::Rechazada,
                self::CambiosSolicitados,
                self::Vencida,
                self::Cancelada,
                self::Reemplazada,
            ],
            self::Aceptada => [],
            self::Rechazada => [self::Reemplazada],
            self::CambiosSolicitados => [self::Reemplazada, self::Cancelada],
            self::Vencida => [self::Reemplazada, self::Cancelada],
            self::Cancelada => [self::Reemplazada],
            self::Reemplazada => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Borrador, self::EnRevision], true);
    }

    public function isVisibleToClient(): bool
    {
        return in_array($this, [
            self::Emitida,
            self::Aceptada,
            self::Rechazada,
            self::CambiosSolicitados,
            self::Vencida,
            self::Reemplazada,
        ], true);
    }

    public function isActive(): bool
    {
        return in_array($this, [
            self::Borrador,
            self::EnRevision,
            self::PendienteAprobacion,
            self::Aprobada,
            self::Emitida,
            self::CambiosSolicitados,
        ], true);
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
