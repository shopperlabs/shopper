<?php

declare(strict_types=1);

return [

    'tagline' => 'Herramienta de compras en línea',

    'customer' => [
        'subject' => 'Bienvenido a :name',
        'greeting' => 'Hola :name',
        'account_created' => 'Se ha creado una cuenta para ti en el sitio web :website',
        'set_password' => 'Elige una contraseña para iniciar sesión en tu cuenta.',
        'set_password_action' => 'Elegir mi contraseña',
        'link_expiry' => 'Este enlace caduca en :count minutos. Después, solicita uno nuevo desde la página de contraseña olvidada.',
    ],

    'admin' => [
        'subject' => 'Bienvenido a Shopper',
        'greeting' => 'Hola :name',
        'account_created' => 'Se ha creado una cuenta de administrador para ti en el sitio web :website',
        'set_password' => 'Elige una contraseña para iniciar sesión en la administración.',
        'set_password_action' => 'Elegir mi contraseña',
        'link_expiry' => 'Este enlace caduca en :count minutos. Después, solicita uno nuevo desde la página de contraseña olvidada.',
    ],

    'low_stock' => [
        'subject' => 'Stock bajo: :product',
        'body' => 'El stock de :product ha bajado a :stock. Su stock de seguridad es de :threshold.',
    ],

];
