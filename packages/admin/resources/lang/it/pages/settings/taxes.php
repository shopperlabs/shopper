<?php

declare(strict_types=1);

return [

    'title' => 'Imposte',
    'single' => 'Zona fiscale',
    'description' => 'Gestisci zone fiscali, aliquote e comportamento fiscale del tuo negozio.',
    'add_action' => 'Aggiungi zona fiscale',
    'empty_heading' => 'Nessuna zona fiscale',
    'empty_detail_heading' => 'Nessuna zona fiscale selezionata',
    'empty_detail_description' => 'Seleziona una zona fiscale per visualizzarne i dettagli e le aliquote.',
    'inclusive' => 'IVA inclusa',
    'exclusive' => 'IVA esclusa',
    'inclusive_help' => 'Abilita per prezzi con IVA inclusa in stile europeo (ad es. Europa, Africa).',
    'tax_behavior' => 'Comportamento fiscale',
    'provider' => 'Fornitore fiscale',
    'system_default' => 'Sistema (predefinito)',
    'province_code' => 'Codice provincia / stato',
    'province_code_help' => 'Codice di suddivisione ISO 3166-2 (ad es. US-CA, FR-IDF, GB-ENG).',
    'name_help' => 'Nome di visualizzazione facoltativo per questa zona (ad es. California, Île-de-France).',

    'rates' => [
        'title' => 'Aliquote fiscali',
        'add' => 'Aggiungi aliquota',
        'add_heading' => 'Aliquota fiscale per :name',
        'update' => 'Aggiorna :name',
        'rate' => 'Aliquota',
        'empty_heading' => 'Nessuna aliquota configurata',
        'default_help' => 'Utilizza questa aliquota quando non si applica alcuna deroga specifica per prodotto.',
        'combinable' => 'Combinabile',
        'combinable_help' => 'Consenti a questa aliquota di sommarsi alle aliquote della zona principale.',
    ],

    'overrides' => [
        'add' => 'Crea deroga',
        'add_heading' => 'Aliquota in deroga per :name',
        'update' => 'Aggiorna deroga :name',
        'description' => 'Una deroga applica un\'aliquota fiscale diversa a prodotti specifici, tipi di prodotto, categorie o alla spedizione.',
        'targets' => 'Destinatari',
        'targets_help' => 'Seleziona a quali prodotti, tipi di prodotto, categorie o spedizioni si applica questa deroga.',
        'target_type' => 'Tipo di destinatario',
        'target_value' => 'Valore destinatario',
        'add_target' => 'Aggiungi destinatario',
        'product_types' => 'Tipi di prodotto',
        'products' => 'Prodotti',
        'categories' => 'Categorie',
        'shipping' => 'Spedizione',
        'shipping_fees' => 'Tutte le spese di spedizione',
    ],

];
