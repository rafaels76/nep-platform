<?php

namespace App\Services;

use App\Models\QuotationProfessionalLine;
use App\Models\ServiceQuotation;

class QuotationCalculator
{
    /**
     * Recalcula líneas, costos, precio, margen y control aritmético conforme a
     * las fórmulas del Generador de Ofertas OP03 Control 002 (F4 Control 045).
     */
    public function recalculate(ServiceQuotation $quotation, bool $save = true): ServiceQuotation
    {
        $quotation->loadMissing(['professionalLines', 'costs']);

        $notes = [];
        $honorarios = 0.0;
        $referenceSale = 0.0;
        $hoursTotal = 0.0;

        if ($quotation->professionalLines->isEmpty()) {
            $notes[] = 'Agrega al menos una línea de recurso profesional (HH).';
        }

        foreach ($quotation->professionalLines as $line) {
            $hours = (float) $line->hours;
            $honorario = (float) $line->honorario_usd_hh;
            $tarifa = (float) $line->tarifa_usd_hh;
            $lineNotes = [];

            if (trim((string) $line->specialty) === '') {
                $lineNotes[] = 'Falta la especialidad en una línea de HH.';
            }

            if (! isset(QuotationProfessionalLine::CATEGORIES[$line->category])) {
                $lineNotes[] = 'Categoría de perfil no válida en una línea de HH.';
            }

            if ($hours <= 0) {
                $lineNotes[] = 'Las HH de cada línea deben ser mayores que cero.';
            }

            if ($honorario < 0 || $tarifa < 0) {
                $lineNotes[] = 'El honorario y la tarifa no pueden ser negativos.';
            }

            $cost = round($hours * $honorario, 2);
            $sale = round($hours * $tarifa, 2);
            $lineIsOk = $lineNotes === [];

            $line->fill([
                'cost_total' => $cost,
                'sale_reference_total' => $sale,
                'control' => $lineIsOk ? 'ok' : 'revisar',
            ]);

            if ($save && $line->exists) {
                $line->save();
            }

            foreach ($lineNotes as $note) {
                $notes[] = $note;
            }

            $honorarios += $cost;
            $referenceSale += $sale;
            $hoursTotal += $hours;
        }

        if (! empty($quotation->professionalLines) && $hoursTotal <= 0) {
            $notes[] = 'El total de HH debe ser mayor que cero.';
        }

        $direct = 0.0;
        $indirect = 0.0;

        foreach ($quotation->costs as $cost) {
            $quantity = (float) $cost->quantity;
            $unit = (float) $cost->unit_cost_usd;
            $costNotes = [];

            if (trim((string) $cost->concept) === '') {
                $costNotes[] = 'Falta el concepto de un costo.';
            }

            if ($quantity < 0 || $unit < 0) {
                $costNotes[] = 'La cantidad y el costo unitario no pueden ser negativos.';
            }

            if (! in_array($cost->type, ['directo', 'indirecto'], true)) {
                $costNotes[] = 'Tipo de costo no válido.';
            }

            $total = round($quantity * $unit, 2);
            $cost->fill([
                'total_usd' => $total,
                'control' => $costNotes === [] ? 'ok' : 'revisar',
            ]);

            if ($save && $cost->exists) {
                $cost->save();
            }

            foreach ($costNotes as $note) {
                $notes[] = $note;
            }

            if ($cost->type === 'indirecto') {
                $indirect += $total;
            } else {
                $direct += $total;
            }
        }

        $supplement = (float) ($quotation->commercial_supplement ?? 0);
        $alternate = $quotation->alternate_base_price !== null && $quotation->alternate_base_price !== ''
            ? (float) $quotation->alternate_base_price
            : null;
        $discount = (float) ($quotation->discount_usd ?? 0);
        $coordinationPct = (float) ($quotation->coordination_pct ?? 0.05);
        $otherChargesPct = (float) ($quotation->other_charges_pct ?? 0.02);
        $advancePct = (float) ($quotation->advance_pct ?? 0.5);
        $taxRate = (float) ($quotation->tax_rate ?? 0);

        if ($supplement < 0) {
            $notes[] = 'El suplemento comercial no puede ser negativo.';
        }

        if ($alternate !== null && $alternate <= 0) {
            $notes[] = 'El precio base alternativo debe ser mayor que cero.';
        }

        $basePrice = $alternate !== null
            ? round($alternate, 2)
            : round($referenceSale + $supplement, 2);

        if ($basePrice <= 0) {
            $notes[] = 'El precio base calculado debe ser mayor que cero.';
        }

        if ($discount < 0) {
            $notes[] = 'El descuento no puede ser negativo.';
        }

        if ($basePrice > 0 && $discount >= $basePrice) {
            $notes[] = 'El descuento debe ser menor que el precio base.';
        }

        if ($coordinationPct < 0 || $otherChargesPct < 0 || ($coordinationPct + $otherChargesPct) >= 1) {
            $notes[] = 'Los porcentajes de coordinación y otras cargas deben ser válidos y sumar menos de 100 %.';
        }

        if ($advancePct < 0 || $advancePct > 1) {
            $notes[] = 'El porcentaje de anticipo debe estar entre 0 % y 100 %.';
        }

        if ($taxRate < 0 || $taxRate > 1) {
            $notes[] = 'La tasa de impuesto debe estar entre 0 % y 100 %.';
        }

        $priceModified = $alternate !== null || abs($supplement) > 0.0001 || $discount > 0.0001;

        if ($priceModified && trim((string) $quotation->price_justification) === '') {
            $notes[] = 'Justifica el cambio de precio o descuento antes de continuar.';
        }

        $netPrice = round($basePrice - $discount, 2);
        $charges = round($netPrice * ($coordinationPct + $otherChargesPct), 2);
        $totalCost = round($honorarios + $direct + $indirect + $charges, 2);
        $result = round($netPrice - $totalCost, 2);
        $margin = $netPrice > 0 ? round($result / $netPrice, 4) : 0.0;
        $markup = $totalCost > 0 ? round($result / $totalCost, 4) : 0.0;
        $taxAmount = round($netPrice * $taxRate, 2);
        $clientTotal = round($netPrice + $taxAmount, 2);
        $advanceAmount = round($clientTotal * $advancePct, 2);
        $balance = round($clientTotal - $advanceAmount, 2);

        $quotation->fill([
            'reference_sale_total' => round($referenceSale, 2),
            'honorarios_total' => round($honorarios, 2),
            'direct_costs_total' => round($direct, 2),
            'indirect_costs_total' => round($indirect, 2),
            'base_price' => $basePrice,
            'net_price' => $netPrice,
            'total_cost' => $totalCost,
            'estimated_result' => $result,
            'margin_on_sale' => $margin,
            'markup_on_cost' => $markup,
            'tax_amount' => $taxAmount,
            'client_total' => $clientTotal,
            'advance_amount' => $advanceAmount,
            'balance_amount' => $balance,
            'calculation_notes' => array_values(array_unique($notes)),
            'calculation_status' => $notes === [] ? 'ok' : 'revisar',
        ]);

        if ($save) {
            $quotation->save();
        }

        return $quotation;
    }
}
