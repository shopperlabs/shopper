<?php

declare(strict_types=1);

return [

    'menu' => 'Impostazioni',
    'single' => 'impostazione',
    'site' => 'Sito',

    'empty_country_selector' => 'Seleziona un paese',
    'logo_description' => 'Il logo del tuo negozio che sarà visibile sul sito. Queste risorse appariranno sulle tue fatture.',
    'confirm_password_content' => 'Per la tua sicurezza, conferma la password per continuare.',

    'general' => [
        'title' => 'Impostazioni negozio',
        'store_details' => 'Dettagli negozio',
        'store_detail_summary' => 'I tuoi clienti utilizzeranno queste informazioni per contattarti.',
        'email_helper' => 'I tuoi clienti utilizzeranno questo indirizzo se avranno bisogno di contattarti.',
        'phone_number_helper' => 'I tuoi clienti utilizzeranno questo numero di telefono se avranno bisogno di chiamarti direttamente.',
        'assets' => 'Risorse',
        'assets_summary' => 'Il logo e l\'immagine di copertina del tuo negozio che saranno visibili sul sito. Queste risorse appariranno sulle tue fatture.',
        'store_address' => 'Indirizzo negozio',
        'store_address_summary' => 'Questo indirizzo apparirà sulle tue fatture. Puoi modificare l\'indirizzo utilizzato.',
        'store_currency' => 'Valuta del negozio',
        'social_links' => 'Link social',
        'add_social_link' => 'Aggiungi link social',
        'social_links_summary' => 'Informazioni sui tuoi diversi account sui social network. Gli utenti potranno contattarti direttamente sulle tue pagine ufficiali.',
    ],

    'location' => [
        'menu' => 'Sedi',
        'single' => 'sede',
        'description' => 'Gestisci i luoghi in cui tieni l\'inventario, evadi gli ordini e vendi i prodotti.',
        'count' => 'Hai :count sede/i configurata/e.',
        'add' => 'Aggiungi sede',
        'detail' => 'Dettagli',
        'detail_summary' => 'Assegna a questa sede un nome breve per identificarla facilmente. Vedrai questo nome in aree come i prodotti.',
        'address' => 'Indirizzo sede',
        'address_summary' => 'Le informazioni complete della tua sede. Inserisci informazioni valide, che potranno essere accessibili ai tuoi clienti.',
        'set_default' => 'Imposta come sede predefinita',
        'set_default_summary' => 'L\'inventario di questa sede è disponibile per la vendita online e verrà utilizzato come predefinito',
        'priority_summary' => 'I valori più bassi vengono evasi per primi durante l\'assegnazione della giacenza tra più sedi.',
        'is_default' => 'Questa è la tua sede predefinita. Per modificare se evadere o meno gli ordini online da questa sede, seleziona prima un\'altra sede predefinita.',
        'remove_stock' => 'La giacenza presente in questa sede (:count unità) e il relativo storico della giacenza verranno eliminati.',
    ],

    'analytics' => [
        'google' => 'Google Analytics',
        'google_description' => 'Google Analytics ti consente di tracciare i visitatori del tuo sito e genera report che ti aiuteranno con il marketing.',
        'gtag' => 'Google Tag Manager',
        'gtag_description' => 'Google Tag Manager consente ai responsabili marketing di aggiungere facilmente tag (Analytics, remarketing, ecc.)',
        'pixel' => 'Facebook Pixel',
        'pixel_description' => 'Facebook Pixel ti aiuta a creare campagne pubblicitarie per trovare nuovi clienti più simili ai tuoi acquirenti.',
        'no_json' => 'Nessun file json aggiunto',
    ],

    'legal' => [
        'title' => 'Informative legali',
        'refund' => 'Politica di rimborso',
        'privacy' => 'Informativa sulla privacy',
        'shipping' => 'Politica di spedizione',
        'terms_of_use' => 'Termini di utilizzo',
        'summary' => 'Definisci :policy a cui saranno soggetti tutti gli utenti e i consumatori dei prodotti del tuo negozio.',
    ],
];
