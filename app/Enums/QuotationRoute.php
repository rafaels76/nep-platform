<?php

namespace App\Enums;

enum QuotationRoute: string
{
    case Directa = 'directa';
    case Diagnostico = 'diagnostico';
    case Continuidad = 'continuidad';
    case Cambio = 'cambio';

    public function label(): string
    {
        return match ($this) {
            self::Directa => 'Oferta directa',
            self::Diagnostico => 'Diagnóstico inicial contratado',
            self::Continuidad => 'Continuidad',
            self::Cambio => 'Cambio de alcance',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $route) => [$route->value => $route->label()])
            ->all();
    }
}
