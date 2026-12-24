<?php

declare(strict_types=1);

return [

    'cart' => [
        'empty' => 'El carrito está vacío.',
        'nothing_to_collect' => 'El carrito no tiene ningún importe que cobrar.',
        'no_zone' => 'El carrito no tiene zona de envío, ninguna opción de envío se le aplica.',
        'email_required' => 'Indica una dirección de correo electrónico antes de finalizar el carrito.',
        'billing_address_required' => 'Indica una dirección de facturación en el carrito antes de finalizar la compra: determina los impuestos de un carrito que no se envía.',
        'metadata_invalid' => 'Los metadatos deben ser JSON sin caracteres NUL.',
        'metadata_too_large' => 'Los metadatos son demasiado grandes.',
    ],

    'purchasable' => [
        'not_available' => 'Este producto no está disponible para la venta.',
        'sold_through_variants' => 'Este producto se vende a través de sus variantes, añade una de ellas.',
        'missing_price' => 'Este producto no tiene precio para la moneda :currency.',
    ],

    'shipping' => [
        'method_required' => 'Selecciona un método de envío antes de finalizar la compra.',
        'address_required' => 'Añade una dirección de envío antes de finalizar la compra.',
        'option_not_available' => 'Esta opción de envío no está disponible para el carrito.',
        'option_gone' => 'La opción de envío seleccionada ya no está disponible.',
        'price_changed' => 'El precio del envío cambió desde su selección. Vuelve a seleccionar el método de envío para confirmar el nuevo precio.',
        'origin_missing' => 'Las tarifas en vivo de los transportistas no están disponibles: ningún almacén puede actuar como origen del envío.',
        'carrier_unavailable' => 'Las tarifas de «:carrier» no están disponibles temporalmente.',
        'currency_mismatch' => 'Las opciones en :currency fueron retiradas: el carrito está en :cart_currency.',
        'outside_zone' => 'La dirección de envío está fuera de la zona del carrito. Elige la zona de su país.',
        'provider_unavailable' => 'Las tarifas del transportista seleccionado no están disponibles temporalmente. Inténtalo de nuevo en un momento.',
    ],

    'payment' => [
        'method_required' => 'Selecciona un método de pago antes de completar el carrito.',
        'method_required_for_session' => 'Selecciona un método de pago antes de abrir una sesión de pago.',
        'method_not_available' => 'Este método de pago no está disponible para el carrito.',
        'method_not_configured' => 'El método de pago «:method» no está configurado. Elige otro método de pago.',
        'provider_unavailable' => 'El proveedor de pagos no pudo abrir la sesión de pago. Inténtalo de nuevo en un momento.',
        'session_mismatch' => 'La sesión de pago ya no coincide con el total del carrito. Crea una nueva sesión de pago e inténtalo de nuevo.',
        'session_in_progress' => 'Otra solicitud está abriendo la sesión de pago de este carrito. Inténtalo de nuevo en un momento.',
        'session_required' => 'Abre una sesión de pago antes de completar el carrito.',
        'released' => 'Parte del carrito se agotó antes de poder realizar el pedido. El pago ha sido devuelto: actualiza el carrito y vuelve a pagar.',
    ],

    'order' => [
        'restricted_includes' => 'Solo `items` puede incluirse en la consulta de confirmación del pedido. Usa el endpoint de pedidos de la cuenta para el pedido completo.',
        'files_unavailable' => 'Los archivos de este pedido están disponibles una vez pagado.',
    ],

    'catalog' => [
        'unknown_currency' => 'La moneda ":code" es desconocida o no está habilitada en esta tienda.',
        'no_currency' => 'Ordenar y filtrar por precio requiere una moneda configurada en la tienda.',
        'filter_too_wide' => 'Un filtro acepta como máximo :max valores.',
    ],

    'promotion' => [
        'not_found' => 'Este código promocional no es válido.',
        'not_applicable' => 'Este código promocional no se aplica a tu carrito.',
    ],

];
