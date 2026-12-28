<?php

declare(strict_types=1);

return [

    'tagline' => 'Strumento per lo shopping online',

    'customer' => [
        'subject' => 'Benvenuto su :name',
        'greeting' => 'Ciao :name',
        'account_created' => 'È stato creato un account per te sul sito :website',
        'set_password' => 'Scegli una password per accedere al tuo account.',
        'set_password_action' => 'Scegli la mia password',
        'link_expiry' => 'Questo link scade tra :count minuti. Dopodiché, richiedine uno nuovo dalla pagina di recupero password.',
    ],

    'admin' => [
        'subject' => 'Benvenuto su Shopper',
        'greeting' => 'Ciao :name',
        'account_created' => 'È stato creato un account amministratore per te sul sito :website',
        'set_password' => 'Scegli una password per accedere all\'amministrazione.',
        'set_password_action' => 'Scegli la mia password',
        'link_expiry' => 'Questo link scade tra :count minuti. Dopodiché, richiedine uno nuovo dalla pagina di recupero password.',
    ],

    'low_stock' => [
        'subject' => 'Giacenza bassa: :product',
        'body' => 'La giacenza di :product è scesa a :stock. La sua giacenza di sicurezza è :threshold.',
    ],

];
