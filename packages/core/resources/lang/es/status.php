<?php

declare(strict_types=1);

return [
    'archived' => 'Archivado',
    'awaiting' => 'En espera',
    'cancelled' => 'Cancelado',
    'completed' => 'Completado',
    'new' => 'Nuevo',
    'not_paid' => 'No pagado',
    'not_refunded' => 'No reembolsado',
    'partial-refund' => 'Reembolsado parcialmente',
    'pending' => 'Pendiente',
    'processing' => 'En proceso',
    'treatment' => 'Tratamiento',
    'refunded' => 'Reembolsado',
    'rejected' => 'Rechazado',

    'payment' => [
        'partially_paid' => 'Parcialmente pagado',
        'pending' => 'Pago pendiente',
        'authorized' => 'Autorizado',
        'paid' => 'Pagado',
        'partially_refunded' => 'Parcialmente reembolsado',
        'refunded' => 'Reembolsado',
        'voided' => 'Anulado',
    ],

    'shipping' => [
        'unfulfilled' => 'No enviado',
        'partially_shipped' => 'Parcialmente enviado',
        'shipped' => 'Enviado',
        'partially_delivered' => 'Parcialmente entregado',
        'delivered' => 'Entregado',
        'partially_returned' => 'Parcialmente devuelto',
        'returned' => 'Devuelto',
    ],

    'fulfillment' => [
        'pending' => 'Pendiente de envío',
        'forwarded' => 'Reenviado al Proveedor',
        'processing' => 'En preparación',
        'shipped' => 'Enviado',
        'delivered' => 'Entregado',
        'cancelled' => 'Cancelado',
    ],

    'shipment' => [
        'pending' => 'Etiqueta creada',
        'picked_up' => 'Recogido',
        'in_transit' => 'En tránsito',
        'at_sorting_center' => 'En centro de clasificación',
        'out_for_delivery' => 'En reparto',
        'delivered' => 'Entregado',
        'delivery_failed' => 'Entrega fallida',
        'returned' => 'Devuelto',
    ],

    'stock' => [
        'reserved' => 'Reservado para pedido',
        'cancelled' => 'Liberado por cancelación de pedido',
    ],

    'discount' => [
        'draft' => 'Borrador',
        'scheduled' => 'Programado',
        'active' => 'Activo',
        'disabled' => 'Deshabilitado',
        'expired' => 'Expirado',
        'limit_reached' => 'Límite alcanzado',
        'inapplicable' => 'Inaplicable',
    ],

    'campaign' => [
        'draft' => 'Borrador',
        'scheduled' => 'Programado',
        'active' => 'Activo',
        'disabled' => 'Deshabilitado',
        'expired' => 'Expirado',
        'budget_exhausted' => 'Presupuesto agotado',
    ],
];
