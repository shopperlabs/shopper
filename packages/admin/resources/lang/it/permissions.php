<?php

declare(strict_types=1);

return [

    'system' => [
        'dashboard' => [
            'display_name' => 'Accedi alla dashboard',
            'description' => 'Consente all\'utente di accedere alla dashboard di amministrazione.',
        ],
        'settings' => [
            'display_name' => 'Accedi alle impostazioni',
            'description' => 'Consente all\'utente di visualizzare e gestire le pagine delle impostazioni.',
        ],
        'users' => [
            'display_name' => 'Visualizza utenti',
            'description' => 'Consente all\'utente di accedere all\'area di gestione del team e dei ruoli.',
        ],
    ],

    'generate' => [
        'browse' => [
            'display_name' => 'Sfoglia :item',
            'description' => 'Consente di sfogliare tutti i record :item con ricerca, filtri e paginazione.',
        ],
        'read' => [
            'display_name' => 'Leggi :item',
            'description' => 'Consente di leggere i dettagli completi di un singolo record :item.',
        ],
        'edit' => [
            'display_name' => 'Modifica :item',
            'description' => 'Consente di modificare e aggiornare un record :item esistente.',
        ],
        'create' => [
            'display_name' => 'Crea :item',
            'description' => 'Consente di creare un nuovo record :item.',
        ],
        'delete' => [
            'display_name' => 'Elimina :item',
            'description' => 'Consente di eliminare definitivamente un record :item.',
        ],
    ],

];
