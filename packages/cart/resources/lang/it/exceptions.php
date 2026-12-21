<?php

declare(strict_types=1);

return [

    'cart_completed' => 'Il carrello è già stato completato.',
    'cart_not_found' => 'Carrello non trovato.',
    'cart_owned_by_another_customer' => 'Questo carrello appartiene a un altro cliente.',
    'payment_session_collected' => 'Questo carrello è già stato pagato. Completa il checkout per effettuare l\'ordine.',
    'insufficient_stock' => 'Giacenza insufficiente per questo articolo.',
    'price_changed' => 'Il prezzo di un articolo nel carrello è cambiato. Controlla il carrello prima di completare il checkout.',
    'missing_price' => 'Questo articolo non ha un prezzo in :currency.',
    'quantity_minimum' => 'La quantità deve essere almeno 1.',
    'line_locked' => 'Questo articolo ha un prezzo negoziato e la sua quantità non può essere modificata.',
    'line_metadata_conflict' => 'Questo articolo è già nel carrello con metadati diversi: aggiorna quella riga o rimuovila prima.',
    'price_negative' => 'Un prezzo non può essere negativo.',
    'quantity_rule' => [
        'minimum' => 'Questo articolo deve essere ordinato in quantità di almeno :minimum.',
        'maximum' => 'Questo articolo non può essere ordinato in quantità superiore a :maximum.',
        'increment' => 'Questo articolo deve essere ordinato in multipli di :increment.',
    ],
    'discount_not_found' => 'Codice sconto non trovato.',

    'discount_limit' => [
        'global' => 'Lo sconto ":code" ha raggiunto il limite di utilizzo e non può più essere applicato.',
        'per_user' => 'Hai già utilizzato lo sconto ":code", limitato a un utilizzo per cliente.',
        'automatic' => 'promozione automatica',
    ],

];
