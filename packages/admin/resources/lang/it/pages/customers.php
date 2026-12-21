<?php

declare(strict_types=1);

return [

    'menu' => 'Clienti',
    'single' => 'cliente',
    'title' => 'Gestisci ordini e dettagli dei clienti',
    'description' => 'Consulta i profili, monitora l\'attività nel tempo e gestisci ogni account da un unico posto.',
    'content' => 'Qui puoi gestire le informazioni dei tuoi clienti e visualizzare il loro storico degli acquisti.',

    'overview' => 'Panoramica del profilo',
    'overview_description' => 'Usa un indirizzo permanente a cui il cliente possa ricevere posta.',
    'address_title' => 'Indirizzo',
    'address_description' => 'L\'indirizzo principale di questo cliente. Questo indirizzo sarà definito come indirizzo di spedizione predefinito.',
    'notification_title' => 'Notifiche',
    'notification_description' => 'Informa i tuoi clienti sul loro account.',
    'marketing_email' => 'Il cliente ha accettato di ricevere email di marketing.',
    'marketing_description' => 'Dovresti chiedere ai tuoi clienti il permesso prima di iscriverli alle tue email di marketing, se ne hai.',
    'send_invitation' => 'Invia un\'email di invito.',
    'invitation_description' => 'Il cliente riceve un link per scegliere la propria password. Senza, può usare la pagina di recupero password del tuo negozio.',
    'invitation_not_sent' => 'Il cliente è stato creato, ma l\'email di invito non è stata inviata.',

    'period' => 'Cliente da :period',

    'stats' => [
        'total' => 'Clienti totali',
        'total_subtitle' => 'Tutti gli account registrati',
        'new' => 'Nuovi clienti',
        'new_30_days' => 'negli ultimi 30 giorni',
        'new_empty' => 'Nessun nuovo cliente in 30 giorni',
        'active' => 'Clienti attivi',
        'active_subtitle' => 'hanno effettuato almeno un ordine pagato',
        'active_empty' => 'Ancora nessun cliente attivo',
        'avg_ltv' => 'Valore medio nel tempo',
        'avg_ltv_subtitle' => 'Ricavo medio per cliente attivo',
        'avg_ltv_empty' => 'In attesa del primo ordine pagato',
    ],

    'header' => [
        'since' => 'Cliente da :date',
        'orders_count' => '{0} nessun ordine|{1} :count ordine|[2,*] :count ordini',
        'id' => 'ID cliente #:id',
        'active' => 'Attivo',
        'inactive' => 'Inattivo',
        'previous' => 'Cliente precedente',
        'next' => 'Cliente successivo',
        'last_order' => 'Ultimo ordine :time',
    ],

    'details' => [
        'title' => 'Dettagli cliente',
        'id' => 'ID cliente',
        'copy_id' => 'Copia ID cliente',
        'copied' => 'Copiato negli appunti',
        'created' => 'Creato',
        'email_status' => 'Email',
        'email_verified' => 'Verificata',
        'email_unverified' => 'Non verificata',
        'marketing_on' => 'Iscritto',
        'marketing_off' => 'Non iscritto',
        'two_factor_on' => 'Abilitata',
        'two_factor_off' => 'Disabilitata',
    ],

    'contact' => [
        'title' => 'Informazioni di contatto',
        'no_phone' => 'Nessun numero di telefono registrato',
    ],

    'default_address' => [
        'title' => 'Indirizzo predefinito',
        'empty' => 'Questo cliente non ha alcun indirizzo registrato.',
    ],

    'create' => [
        'description' => 'Crea un account cliente e, facoltativamente, invia via email un link per scegliere la password.',
    ],

    'modal' => [
        'title' => 'Archivia questo cliente',
        'description' => 'Sei sicuro di voler disattivare questo cliente? Tutti i suoi dati (ordini e indirizzi) saranno rimossi definitivamente dal tuo negozio. Questa azione non può essere annullata.',
        'success_message' => 'Hai archiviato correttamente questo cliente, non è più presente nell\'elenco dei clienti.',
    ],

    'profile' => [
        'title' => 'Profilo',
        'description' => 'Tutte le informazioni pubbliche del tuo cliente si trovano qui.',
        'account' => 'Account',
        'account_description' => 'Gestisci come vengono utilizzate le informazioni sull\'account del cliente.',
        'marketing' => 'Email di marketing',
        'two_factor' => 'Autenticazione a due fattori',
    ],

    'addresses' => [
        'title' => 'Indirizzi',
        'shipping' => 'Indirizzo di spedizione',
        'billing' => 'Indirizzo di fatturazione',
        'shipping_section' => 'Indirizzi di spedizione',
        'billing_section' => 'Indirizzi di fatturazione',
        'default' => 'Predefinito',
        'customer' => 'Indirizzi del cliente',
        'empty_text' => 'Questo cliente non ha ancora un indirizzo di consegna o di fatturazione.',
        'shipping_empty_title' => 'Nessun indirizzo di spedizione',
        'shipping_empty' => 'Questo cliente non ha ancora registrato alcun indirizzo di spedizione.',
        'billing_empty_title' => 'Nessun indirizzo di fatturazione',
        'billing_empty' => 'Questo cliente non ha ancora registrato alcun indirizzo di fatturazione.',
    ],

    'orders' => [
        'placed' => 'Ordine effettuato',
        'total' => 'Totale',
        'ship_to' => 'Spedisci a',
        'order_number' => 'Ordine :number',
        'details' => 'Dettagli ordine',
        'items' => 'Articoli dell\'ordine',
        'view' => 'Visualizza ordine',
        'empty_text' => 'Nessun ordine trovato...',
        'no_shipping' => 'Nessun metodo di spedizione',
        'estimated' => 'Data di spedizione',
    ],

    'anonymize' => [
        'action' => 'Anonimizza cliente',
        'title' => 'Anonimizza questo cliente',
        'description' => 'Questa azione renderà anonimi in modo permanente tutti i dati personali di questo cliente (nome, email, telefono, indirizzi). Lo storico degli ordini sarà conservato per finalità contabili. Questa azione non può essere annullata.',
        'confirm' => 'Sì, anonimizza',
        'success' => 'Il cliente è stato anonimizzato correttamente.',
        'first_name' => 'Cliente',
        'last_name' => 'Eliminato',
    ],

    'picker' => [
        'title' => 'Seleziona clienti',
        'description' => 'Cerca e seleziona uno o più clienti.',
        'bulk_add' => 'Aggiungi clienti selezionati',
        'empty' => 'Nessun cliente corrispondente trovato.',
    ],
];
