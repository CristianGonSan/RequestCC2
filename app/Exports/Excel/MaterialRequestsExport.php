<?php

namespace App\Exports\Excel;

use App\Models\MaterialRequests\MaterialRequest;

class MaterialRequestsExport extends QueryExport
{
    public static function columnFormatters(): array
    {
        return [
            'id' => [
                'header' => 'id',
            ],
            'created_at' => [
                'header' => 'Creado el',
                'format' => fn (MaterialRequest $item) => $item->created_at?->format('Y-m-d h:i:s a'),
            ],
            'updated_at' => [
                'header' => 'Actualizado el',
                'format' => fn (MaterialRequest $item) => $item->updated_at?->format('Y-m-d h:i:s a'),
            ],
            'user' => [
                'header' => 'Solicita',
                'format' => fn (MaterialRequest $item) => $item->user->name,
            ],
            'cost_center' => [
                'header' => 'Centro de Costos',
                'format' => fn (MaterialRequest $item) => $item->costCenter->name,
            ],
            'customer' => [
                'header' => 'Cliente',
                'format' => fn (MaterialRequest $item) => $item->customer->name,
            ],
            'type' => [
                'header' => 'Tipo',
                'format' => fn (MaterialRequest $item) => $item->type->name,
            ],
            'notes' => [
                'header' => 'Notas',
            ],
            'subtotal' => [
                'header' => 'Subtotal',
            ],
            'charge_type' => [
                'header' => 'Tipo de Cargo',
                'format' => fn (MaterialRequest $item) => $item->charge_type->label(),
            ],
            'charge_rate' => [
                'header' => 'Porcentaje de Cargo',
            ],
            'charge_amount' => [
                'header' => 'Monto del Cargo',
            ],
            'total' => [
                'header' => 'Total',
            ],
            'status' => [
                'header' => 'Estatus',
                'format' => fn (MaterialRequest $item) => $item->status_label,
            ],
        ];
    }
}
