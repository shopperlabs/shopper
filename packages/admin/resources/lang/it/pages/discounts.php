<?php

declare(strict_types=1);

return [

    'menu' => 'Promozioni',
    'single' => 'sconto',
    'title' => 'Gestisci sconti e promozioni',
    'description' => 'Crea e gestisci codici sconto e promozionali applicabili al checkout o agli ordini dei clienti.',

    'empty_message' => 'Nessuno sconto trovato...',
    'search' => 'Cerca codice sconto',
    'name_helptext' => 'I clienti inseriranno questo codice sconto al checkout.',

    'method' => 'Metodo',
    'method_code' => 'Codice sconto',
    'method_code_description' => 'I clienti inseriscono un codice al checkout per utilizzare questo sconto.',
    'method_automatic' => 'Automatico',
    'method_automatic_description' => 'Applicato automaticamente quando il carrello corrisponde ai criteri, senza codice.',

    'type_percentage_description' => 'Una percentuale di sconto sull\'ordine o sui prodotti selezionati.',
    'type_fixed_description' => 'Un importo fisso di sconto sull\'ordine o sui prodotti selezionati.',
    'apply_to_order_description' => 'Sconta l\'intero totale dell\'ordine.',
    'apply_to_products_description' => 'Sconta solo i prodotti selezionati.',
    'eligibility_everyone_description' => 'Chiunque può utilizzare questa promozione.',
    'eligibility_customers_description' => 'Solo i clienti selezionati possono utilizzarla.',

    'exclusivity_class' => 'Classe di esclusività',
    'exclusivity_class_helptext' => 'Gli sconti della stessa classe non si cumulano mai tra loro.',
    'exclusivity_order' => 'Ordine',
    'exclusivity_product' => 'Prodotto',
    'exclusivity_shipping' => 'Spedizione',
    'combinable' => 'Cumulabile con altri sconti',
    'combinable_helptext' => 'Consenti a questo sconto di cumularsi con sconti di altre classi di esclusività.',
    'priority' => 'Priorità',
    'priority_helptext' => 'I numeri più bassi vengono valutati per primi quando più sconti sono in concorrenza.',

    'campaign' => 'Campagna',
    'campaign_description' => 'Collega questo sconto a una campagna per condividerne budget e limiti di utilizzo.',
    'campaign_helptext' => 'Gli sconti di una campagna condividono lo stesso budget e gli stessi limiti di utilizzo.',
    'campaign_locked_helper' => 'La campagna non può essere modificata una volta che la promozione è stata utilizzata, per mantenere coerente il monitoraggio del budget della campagna.',
    'campaign_none' => 'Nessuna campagna',
    'campaign_currency_mismatch' => 'La zona utilizza :zone e la campagna utilizza :campaign. Scegli una zona e una campagna con la stessa valuta.',

    'wizard' => [
        'type' => 'Tipo',
        'details' => 'Dettagli',
        'campaign' => 'Campagna',
    ],

    'percentage' => 'Percentuale',
    'percentage_description' => 'Sconto applicato in %',
    'fixed_amount' => 'Importo fisso',
    'fixed_amount_description' => 'Sconto in numeri interi',
    'configuration_description' => 'Il codice sconto si applica dal momento in cui premi il pulsante di pubblicazione e resta attivo se non viene modificato.',
    'condition_description' => 'Il codice sconto si applica a tutti i prodotti se non viene modificato.',
    'applies_to' => 'Si applica a',
    'entire_order' => 'Intero ordine',
    'specific_products' => 'Prodotti specifici',
    'select_products' => 'Seleziona prodotti',
    'min_requirement' => 'Requisiti minimi',
    'none' => 'Nessuno',
    'min_amount' => 'Importo minimo di acquisto (:currency)',
    'min_value' => 'Valore minimo richiesto',
    'applies_only_selected' => 'Si applica solo ai prodotti selezionati.',
    'min_quantity' => 'Quantità minima di articoli',
    'customer_eligibility' => 'Idoneità dei clienti',
    'everyone' => 'Tutti',
    'specific_customers' => 'Clienti specifici',
    'select_customers' => 'Seleziona clienti',
    'usage_limits' => 'Limiti di utilizzo',
    'usage_label' => 'Limita il numero totale di volte in cui questo sconto può essere utilizzato',
    'usage_label_description' => 'Questo limite si applica a tutti i clienti, non singolarmente.',
    'usage_value' => 'Valore del limite di utilizzo',
    'limit_one_per_user' => 'Limita a un utilizzo per cliente',
    'active_dates' => 'Date di attività',
    'active_dates_description' => 'Le date in cui lo sconto sarà disponibile per gli utenti.',
    'start_date' => 'Data di inizio',
    'choose_start_date' => 'Scegli il periodo di inizio',
    'end_date' => 'Data di fine',
    'choose_end_date' => 'Scegli la data di fine',
    'empty_code' => 'Ancora nessuna informazione inserita.',
    'count_items' => ':count articoli',
    'min_purchase' => 'Acquisto minimo di',

    'modals' => [
        'stock_available' => ':stock disponibili',
        'add_products' => 'Aggiungi prodotti',
        'add_selected_products' => 'Aggiungi prodotti selezionati',
        'search_product' => 'Cerca prodotto per nome',

        'add_customers' => 'Aggiungi clienti',
        'search_customer' => 'Cerca cliente per nome',
        'add_selected_customers' => 'Aggiungi clienti selezionati',

        'remove' => [
            'title' => 'Elimina questo codice',
            'description' => 'Sei sicuro di voler eliminare questo codice? Tutti questi dati saranno rimossi. Questa azione non può essere annullata.',
            'success_message' => 'Codice sconto rimosso correttamente!',
        ],
    ],

    'active_today' => 'Attivo oggi',
    'active_from_today' => 'Attivo da oggi',
    'active_from' => 'Attivo da :date',
    'active_date' => 'Attivo :date',
    'active_from_to' => 'Attivo da :start a :end',
    'one_per_customer' => 'uno per cliente',

    'save' => 'Codice sconto :code salvato correttamente!',
    'total_use' => 'Utilizzi',

    'create' => [
        'description' => 'Configura un nuovo codice sconto. Il riepilogo a destra si aggiorna mentre compili il modulo, così puoi vedere esattamente cosa otterranno i tuoi clienti.',
    ],

    'edit' => [
        'description' => 'Aggiorna questo sconto e verifica il suo utilizzo reale e l\'impatto sui ricavi.',
    ],

    'sections' => [
        'general' => 'Generale',
        'general_description' => 'Codice, tipo e visibilità dello sconto.',
        'configuration' => 'Configurazione',
        'configuration_description' => 'Quante volte lo sconto può essere utilizzato e quando è attivo.',
        'targeting' => 'Destinatari',
        'targeting_description' => 'Quali prodotti e clienti sono idonei per questo sconto.',
        'combinations' => 'Combinazioni',
        'combinations_description' => 'Controlla come questo sconto si cumula con gli altri e la sua priorità di valutazione.',
        'advanced' => 'Avanzate',
        'advanced_description' => 'Metadati personalizzati associati allo sconto.',
    ],

    'zone_frozen_helper' => 'La zona non può essere modificata una volta che uno sconto a importo fisso è stato utilizzato. La coerenza della valuta sugli ordini esistenti viene preservata.',

    'summary' => [
        'title' => 'Riepilogo delle regole',
        'empty' => 'Scegli un tipo e un valore per vedere il riepilogo aggiornarsi in tempo reale.',
        'uses_total' => 'utilizzi max',
        'type_percentage' => ':value% di sconto',
        'type_fixed_amount' => ':amount di sconto',
        'minimum_price' => 'Carrello ≥ :amount',
        'minimum_quantity' => 'Min :count articolo|Min :count articoli',
        'visibility_public' => 'Pubblico',
        'visibility_hidden' => 'Nascosto',
        'rows' => [
            'type' => 'Tipo',
            'code' => 'Codice',
            'zone' => 'Zona',
            'applies' => 'Si applica a',
            'for' => 'Per',
            'minimum' => 'Minimo',
            'usage' => 'Utilizzo',
            'usage_value' => '{1} max :count utilizzo|[2,*] max :count utilizzi',
            'active' => 'Attivo',
            'visibility' => 'Visibilità',
        ],
    ],

    'stats' => [
        'title' => 'Prestazioni',
        'usage' => 'Utilizzo',
        'orders' => 'Ordini',
        'gross_revenue' => 'Ricavi lordi',
        'discount_cost' => 'Costo dello sconto',
        'aov_with' => 'Valore medio ordine con codice',
        'disclaimer' => 'Le statistiche includono gli ordini pagati a partire dalla migrazione del tracciamento degli sconti. Gli importi considerano solo gli ordini in :currency.',
    ],

    'actions' => [
        'duplicate' => 'Duplica',
        'duplicate_confirm_heading' => 'Duplicare questo sconto?',
        'duplicate_confirm_description' => 'Verrà creata una copia con un nuovo codice con suffisso `_COPY`, l\'interruttore di attivazione disattivato e un contatore di utilizzo azzerato. Sarai reindirizzato al nuovo sconto per completare la modifica.',
        'duplicate_in_progress' => 'Una duplicazione è già in corso.',
        'duplicate_success' => 'Sconto duplicato come :code.',
    ],

    'products_picker' => [
        'title' => 'Scegli i prodotti a cui si applica questo sconto',
        'description' => 'Seleziona uno o più prodotti. Appariranno nel modulo dello sconto una volta confermata la selezione.',
        'button' => 'Sfoglia prodotti',
        'bulk_add' => 'Aggiungi prodotti selezionati',
        'empty' => 'Nessun prodotto corrispondente trovato.',
        'empty_field' => 'Nessun prodotto selezionato. Fai clic su "Sfoglia prodotti" per aggiungerne uno.',
        'required' => 'Scegli almeno un prodotto quando lo sconto si applica a prodotti specifici.',
    ],

    'customers_picker' => [
        'title' => 'Scegli i clienti idonei per questo sconto',
        'description' => 'Seleziona uno o più clienti. Appariranno nel modulo dello sconto una volta confermata la selezione.',
        'button' => 'Sfoglia clienti',
        'bulk_add' => 'Aggiungi clienti selezionati',
        'empty' => 'Nessun cliente corrispondente trovato.',
        'empty_field' => 'Nessun cliente selezionato. Fai clic su "Sfoglia clienti" per aggiungerne uno.',
        'required' => 'Scegli almeno un cliente quando lo sconto è rivolto a clienti specifici.',
    ],

    'apply_to_switch' => [
        'heading' => 'Passare all\'intero ordine?',
        'description' => 'Hai scelto prodotti specifici per questo sconto. Passando all\'intero ordine li rimuoverai dalla selezione.',
        'submit' => 'Sì, passa e cancella',
        'cancel' => 'Mantieni prodotti specifici',
    ],

    'eligibility_switch' => [
        'heading' => 'Passare a tutti?',
        'description' => 'Hai scelto clienti specifici. Passando a tutti li rimuoverai dalla selezione.',
        'submit' => 'Sì, passa e cancella',
        'cancel' => 'Mantieni clienti specifici',
    ],

    'eligibility_picker' => [
        'required' => 'Seleziona almeno un destinatario per questa modalità di idoneità.',
    ],
];
