<?php

namespace App\Enums;

enum ServiceRequestStatus: string
{
    case Recibido = 'recibido';
    case EnRevision = 'en_revision';
    case Clasificado = 'clasificado';
    case Convertido = 'convertido';
    case Descartado = 'descartado';

    public function label(): string
    {
        return match ($this) {
            self::Recibido => 'Recibido',
            self::EnRevision => 'En revisión',
            self::Clasificado => 'Clasificado',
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
            self::Convertido => 'bg-green-100 text-green-700',
            self::Descartado => 'bg-gray-200 text-gray-600',
        };
    }

    /** Transiciones permitidas desde cada estado. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Recibido => [self::EnRevision, self::Clasificado, self::Convertido, self::Descartado],
            self::EnRevision => [self::Clasificado, self::Convertido, self::Descartado],
            self::Clasificado => [self::Convertido, self::Descartado],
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
