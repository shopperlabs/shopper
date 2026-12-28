<?php

declare(strict_types=1);

return [

    'menu' => 'Dashboard',
    'welcome_message' => 'Benvenuto su Shopper',
    'welcome_description' => 'Ecco cosa ti serve per avviare il tuo negozio.',

    'cards' => [
        'doc_title' => 'Documentazione',
    ],

    'guide' => [
        'title' => 'Guida alla configurazione',
        'description' => 'Completa questi passaggi per iniziare a vendere.',
        'progress' => 'di :total completati',
        'dismiss' => 'Chiudi',
        'footer_hint' => 'Potrai sempre accedere a queste impostazioni in seguito.',

        'steps' => [
            'add_product' => [
                'title' => 'Aggiungi il tuo primo prodotto',
                'description' => 'Aggiungi prodotti con prezzi, immagini e varianti per iniziare a costruire il tuo catalogo.',
                'action' => 'Aggiungi un prodotto',
            ],
            'create_collection' => [
                'title' => 'Crea una collezione',
                'description' => 'Organizza i tuoi prodotti in collezioni per permettere ai clienti di navigare facilmente nel tuo negozio.',
                'action' => 'Crea una collezione',
            ],
            'setup_zones' => [
                'title' => 'Configura le zone di spedizione',
                'description' => 'Configura le tue zone di spedizione per definire dove consegni e a quale costo.',
                'action' => 'Configura la spedizione',
            ],
            'setup_payments' => [
                'title' => 'Configura i metodi di pagamento',
                'description' => 'Aggiungi metodi di pagamento così che i tuoi clienti possano pagare i loro ordini.',
                'action' => 'Configura i pagamenti',
            ],
            'setup_taxes' => [
                'title' => 'Configura le imposte',
                'description' => 'Configura zone e aliquote fiscali per calcolare automaticamente le imposte sugli ordini.',
                'action' => 'Configura le imposte',
            ],
        ],
    ],

    'stats' => [
        'revenue' => 'Ricavi questo mese',
        'products' => 'Prodotti totali',
        'orders' => 'Ordini totali',
        'customers' => 'Clienti totali',
        'vs_last_month' => 'rispetto al mese scorso',
        'view_more' => 'Visualizza altro',
    ],

    'chart' => [
        'heading' => 'Prestazioni',
        'series_label' => 'Ricavi',
    ],

    'recent_orders' => [
        'heading' => 'Ordini recenti',
        'view_all' => 'Visualizza tutti',
        'empty' => 'Ancora nessun ordine.',
    ],

    'low_stock' => [
        'heading' => 'Scorte basse',
        'description' => 'Prodotti arrivati alla giacenza di sicurezza.',
    ],

    'top_products' => [
        'heading' => 'Prodotti più venduti',
        'view_all' => 'Visualizza tutti',
        'product' => 'Prodotto',
        'sales' => 'Vendite',
        'reviews' => 'Recensioni',
        'empty' => 'Ancora nessuna vendita.',
    ],

    'addons' => [
        'title' => 'Estendi il tuo negozio',
        'badge' => 'Componente aggiuntivo',
        'learn_more' => 'Scopri di più',
        'configure' => 'Configura i corrieri',

        'stripe' => [
            'title' => 'Stripe',
            'description' => 'Accetta carte di credito, Apple Pay e Google Pay con Stripe.',
        ],
        'carriers' => [
            'title' => 'Corrieri di spedizione',
            'description' => 'Collega UPS, FedEx, USPS e altri per tariffe di spedizione in tempo reale.',
        ],
    ],

];
