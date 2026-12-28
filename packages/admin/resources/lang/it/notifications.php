<?php

declare(strict_types=1);

return [

    'save' => 'Salvataggio di :item completato',
    'create' => 'Creazione di :item completata',
    'update' => 'Aggiornamento di :item completato',
    'delete' => 'Eliminazione di :item completata',
    'enabled' => 'Attivazione di :item completata',
    'disabled' => 'Disattivazione di :item completata',
    'verified' => 'Verifica di :item completata',
    'approved' => 'Approvazione di :item completata',
    'disapproved' => 'Rifiuto di :item completato',
    'visibility' => 'Aggiornamento della visibilità di :item completato',
    'saved' => 'Salvato',

    'attributes' => [
        'remove' => 'L\'attributo è stato rimosso correttamente',
        'enable' => 'L\'attributo è stato abilitato correttamente',
        'disable' => 'L\'attributo è stato disabilitato correttamente',
    ],

    'auth' => [
        'password' => 'Questa password non corrisponde ai nostri record.',
    ],

    'store_info' => 'Le informazioni del negozio sono state aggiornate correttamente',

    'inventory' => [
        'removed' => 'Inventario rimosso correttamente.',
        'updated' => 'Giacenza aggiornata correttamente.',
    ],

    'initialize' => 'Negozio configurato correttamente, ora puoi gestire tutto.',

    'legal' => 'La tua informativa legale è stata aggiornata correttamente',

    'users_roles' => [
        'role_added' => 'Un ruolo è stato creato correttamente',
        'role_deleted' => 'Ruolo eliminato correttamente.',
        'admin_deleted' => 'Amministratore eliminato correttamente',
        'user_id_copied' => 'ID utente copiato negli appunti',
        'permission_add' => 'Un nuovo permesso è stato creato e aggiunto a questo ruolo',
        'permission_revoke' => 'Il permesso :permission è stato revocato a questo ruolo',
        'permission_allow' => 'Il permesso :permission è stato concesso a questo ruolo',
        'password_changed' => 'Hai aggiornato correttamente la tua password',
        'current_password' => 'Questa non è la tua password attuale.',
        'profile_update' => 'Il tuo profilo è stato aggiornato correttamente',
        'two_factor_enabled' => 'Hai abilitato correttamente l\'autenticazione a due fattori',
        'two_factor_disabled' => 'Hai disabilitato correttamente l\'autenticazione a due fattori',
        'two_factor_generate' => 'Hai rigenerato correttamente i codici di recupero per l\'autenticazione a due fattori.',
    ],

    'passkeys' => [
        'registered' => 'La tua passkey è stata registrata correttamente',
        'deleted' => 'La tua passkey è stata eliminata correttamente',
        'failed' => 'Impossibile registrare la tua passkey',
    ],

    'orders' => [
        'archived' => 'Ordine archiviato correttamente',
    ],

    'payment' => [
        'add' => 'Il metodo di pagamento è stato salvato correttamente!',
        'update' => 'Il tuo metodo di pagamento è stato aggiornato correttamente',
    ],

    'carrier' => [
        'add' => 'Il corriere è stato aggiunto correttamente!',
        'update' => 'Il corriere è stato aggiornato correttamente.',
    ],

    'products' => [
        'remove' => ':item è stato rimosso correttamente.',
    ],

    'shipments' => [
        'label_created' => 'Etichetta di spedizione creata',
    ],

    'unauthorized' => [
        'title' => 'Non autorizzato',
        'body' => 'Non hai il permesso di eseguire questa azione.',
        'administrator_role' => 'Solo un amministratore può gestire il ruolo di amministratore.',
        'customer_role' => 'Il ruolo cliente non può essere gestito dalle impostazioni del team.',
        'administrator_only' => 'Solo un amministratore può creare o eliminare un permesso.',
        'permission_scope' => 'Puoi concedere solo un permesso che possiedi tu stesso.',
        'protected_permission' => 'Questo permesso è richiesto dal pannello e non può essere eliminato.',
    ],

    'database' => [
        'view_product' => 'Vedi prodotto',
        'view_products' => 'Visualizza prodotti',
        'product_import' => [
            'title' => 'Importazione prodotti completata',
            'body' => ':imported prodotti importati, :failed non riusciti.',
        ],
        'low_stock' => [
            'title' => 'Giacenza bassa',
            'body' => ':product: ne restano :stock, per una giacenza di sicurezza di :threshold.',
        ],
        'open' => 'Apri notifiche',
        'view_order' => 'Visualizza ordine',
        'order_created' => [
            'title' => 'Nuovo ordine ricevuto',
            'body' => 'L\'ordine :number è appena stato effettuato.',
        ],
        'order_paid' => [
            'title' => 'Ordine pagato',
            'body' => 'Il pagamento per l\'ordine :number è stato ricevuto.',
        ],
        'payment_failed' => [
            'title' => 'Pagamento non riuscito',
            'body' => 'Un tentativo di pagamento per l\'ordine :number non è riuscito.',
        ],
        'payment_voided' => [
            'title' => 'Pagamento annullato',
            'body' => 'L\'autorizzazione di pagamento per l\'ordine :number è stata annullata dopo la spedizione dell\'ordine. Riscuoti il pagamento in un altro modo, quindi contrassegna l\'ordine come pagato.',
        ],
        'refund_failed' => [
            'title' => 'Rimborso non riuscito',
            'body' => 'Un tentativo di rimborso per l\'ordine :number non è riuscito.',
        ],
    ],

];
