<?php

declare(strict_types=1);

return [

    'tagline' => 'Outil de vente en ligne',

    'customer' => [
        'subject' => 'Bienvenue sur :name',
        'greeting' => 'Bonjour :name',
        'account_created' => 'Un compte a été créé pour vous sur le site :website',
        'set_password' => 'Choisissez un mot de passe pour vous connecter à votre compte.',
        'set_password_action' => 'Choisir mon mot de passe',
        'link_expiry' => 'Ce lien expire dans :count minutes. Passé ce délai, demandez-en un nouveau depuis la page mot de passe oublié.',
    ],

    'admin' => [
        'subject' => 'Bienvenue sur Shopper',
        'greeting' => 'Bonjour :name',
        'account_created' => 'Un compte administrateur a été créé pour vous sur le site :website',
        'set_password' => 'Choisissez un mot de passe pour vous connecter à l\'administration.',
        'set_password_action' => 'Choisir mon mot de passe',
        'link_expiry' => 'Ce lien expire dans :count minutes. Passé ce délai, demandez-en un nouveau depuis la page mot de passe oublié.',
    ],

    'low_stock' => [
        'subject' => 'Stock bas : :product',
        'body' => 'Le stock de :product est descendu à :stock. Son stock de sécurité est de :threshold.',
    ],

];
