<?php

declare(strict_types=1);

return [

    'save' => ':item guardado exitosamente',
    'create' => ':item creado exitosamente',
    'update' => ':item actualizado exitosamente',
    'delete' => ':item eliminado exitosamente',
    'enabled' => ':item habilitado exitosamente',
    'disabled' => ':item deshabilitado exitosamente',
    'verified' => ':item verificado exitosamente',
    'approved' => ':item aprobado exitosamente',
    'disapproved' => ':item desaprobado exitosamente',
    'visibility' => ':item ha actualizado exitosamente su visibilidad',
    'saved' => 'Guardado',

    'attributes' => [
        'remove' => 'El atributo se ha eliminado exitosamente',
        'enable' => 'El atributo se ha habilitado exitosamente',
        'disable' => 'El atributo se ha deshabilitado exitosamente',
    ],

    'auth' => [
        'password' => 'La contraseña no coincide con nuestros registros.',
    ],

    'store_info' => 'La información de la tienda se ha actualizado exitosamente',

    'inventory' => [
        'removed' => 'Inventario eliminado exitosamente.',
        'updated' => 'Stock actualizado correctamente.',
    ],

    'initialize' => 'Tienda configurada exitosamente, ahora puedes gestionar todo.',

    'legal' => 'Tu política legal se ha actualizado exitosamente',

    'users_roles' => [
        'role_added' => 'Se ha creado un rol exitosamente',
        'role_deleted' => 'Rol eliminado exitosamente.',
        'admin_deleted' => 'Administrador eliminado exitosamente',
        'user_id_copied' => 'ID de usuario copiado al portapapeles',
        'permission_add' => 'Se ha creado un nuevo permiso y se ha añadido a este rol',
        'permission_revoke' => 'El permiso :permission ha sido revocado de este rol',
        'permission_allow' => 'El permiso :permission ha sido otorgado a este rol',
        'password_changed' => 'Has actualizado exitosamente tu contraseña',
        'current_password' => 'Esa no es tu contraseña actual.',
        'profile_update' => 'Tu perfil se ha actualizado exitosamente',
        'two_factor_enabled' => 'Has habilitado exitosamente la autenticación de dos factores',
        'two_factor_disabled' => 'Has deshabilitado exitosamente la autenticación de dos factores',
        'two_factor_generate' => 'Has regenerado exitosamente tus códigos de recuperación de autenticación de dos factores.',
    ],

    'passkeys' => [
        'registered' => 'Tu llave de acceso se ha registrado correctamente',
        'deleted' => 'Tu llave de acceso se ha eliminado correctamente',
        'failed' => 'No se pudo registrar tu llave de acceso',
    ],

    'orders' => [
        'archived' => 'Pedido archivado exitosamente',
    ],

    'payment' => [
        'add' => '¡El método de pago se ha guardado correctamente!',
        'update' => 'Tu método de pago se ha actualizado correctamente',
    ],

    'carrier' => [
        'add' => '¡El transportista se ha añadido exitosamente!',
        'update' => 'El transportista se ha actualizado exitosamente.',
    ],

    'products' => [
        'remove' => 'El :item se ha eliminado correctamente.',
    ],

    'shipments' => [
        'label_created' => 'Etiqueta de envío creada',
    ],

    'unauthorized' => [
        'title' => 'No autorizado',
        'body' => 'No tienes permiso para realizar esta acción.',
        'administrator_role' => 'Solo un administrador puede gestionar el rol de administrador.',
        'customer_role' => 'El rol de cliente no se puede gestionar desde los ajustes del equipo.',
        'administrator_only' => 'Solo un administrador puede crear o eliminar un permiso.',
        'permission_scope' => 'Solo puedes conceder un permiso que tú mismo posees.',
        'protected_permission' => 'El panel necesita este permiso y no se puede eliminar.',
    ],

    'database' => [
        'view_product' => 'Ver producto',
        'view_products' => 'Ver productos',
        'product_import' => [
            'title' => 'Importación de productos finalizada',
            'body' => ':imported productos importados, :failed fallidos.',
        ],
        'low_stock' => [
            'title' => 'Stock bajo',
            'body' => ':product: quedan :stock, para un stock de seguridad de :threshold.',
        ],
        'open' => 'Abrir notificaciones',
        'view_order' => 'Ver pedido',
        'order_created' => [
            'title' => 'Nuevo pedido recibido',
            'body' => 'El pedido :number acaba de realizarse.',
        ],
        'order_paid' => [
            'title' => 'Pedido pagado',
            'body' => 'Se ha recibido el pago del pedido :number.',
        ],
        'payment_failed' => [
            'title' => 'Pago fallido',
            'body' => 'Un intento de pago para el pedido :number ha fallado.',
        ],
        'payment_voided' => [
            'title' => 'Autorización de pago anulada',
            'body' => 'La autorización de pago del pedido :number se anuló después del envío. Cobra el pago por otra vía y luego marca el pedido como pagado.',
        ],
        'refund_failed' => [
            'title' => 'Reembolso fallido',
            'body' => 'Un intento de reembolso para el pedido :number ha fallado.',
        ],
    ],

];
