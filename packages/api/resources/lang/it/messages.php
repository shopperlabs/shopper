<?php

declare(strict_types=1);

return [

    'cart' => [
        'empty' => 'Il carrello è vuoto.',
        'nothing_to_collect' => 'Il carrello non ha alcun importo da riscuotere.',
        'no_zone' => 'Il carrello non ha una zona di spedizione, quindi nessuna opzione di spedizione è applicabile.',
        'email_required' => 'Fornisci un indirizzo email prima di completare il carrello.',
        'billing_address_required' => 'Imposta un indirizzo di fatturazione sul carrello prima di completare l\'acquisto: determina le imposte di un carrello che non viene spedito.',
        'metadata_invalid' => 'I metadati devono essere JSON senza caratteri NUL.',
        'metadata_too_large' => 'Il payload dei metadati è troppo grande.',
    ],

    'purchasable' => [
        'not_available' => 'Questo prodotto non è disponibile per l\'acquisto.',
        'sold_through_variants' => 'Questo prodotto è venduto tramite le sue varianti: aggiungine una.',
        'missing_price' => 'Questo prodotto non ha un prezzo per la valuta :currency.',
    ],

    'shipping' => [
        'method_required' => 'Imposta un metodo di spedizione sul carrello prima di completare il checkout.',
        'address_required' => 'Imposta un indirizzo di spedizione sul carrello prima di completare il checkout.',
        'option_not_available' => 'Questa opzione di spedizione non è disponibile per il carrello.',
        'option_gone' => 'L\'opzione di spedizione selezionata non è più disponibile.',
        'price_changed' => 'Il prezzo di spedizione è cambiato da quando è stato selezionato. Imposta di nuovo il metodo di spedizione per confermare il nuovo prezzo.',
        'origin_missing' => 'Le tariffe live dei corrieri non sono disponibili: nessuna sede di inventario può fungere da origine della spedizione.',
        'carrier_unavailable' => 'Le tariffe di ":carrier" sono temporaneamente non disponibili.',
        'currency_mismatch' => 'Le opzioni con prezzo in :currency sono state rimosse: il carrello ha prezzi in :cart_currency.',
        'outside_zone' => 'L\'indirizzo di spedizione è fuori dalla zona del carrello. Scegli la zona del suo Paese.',
        'provider_unavailable' => 'Le tariffe del corriere selezionato sono temporaneamente non disponibili. Riprova tra un momento.',
    ],

    'payment' => [
        'method_required' => 'Imposta un metodo di pagamento sul carrello prima di completarlo.',
        'method_required_for_session' => 'Imposta un metodo di pagamento sul carrello prima di aprire una sessione di pagamento.',
        'method_not_available' => 'Questo metodo di pagamento non è disponibile per il carrello.',
        'method_not_configured' => 'Il metodo di pagamento ":method" non è configurato. Scegli un altro metodo di pagamento.',
        'provider_unavailable' => 'Il fornitore di pagamento non è riuscito ad aprire la sessione di pagamento. Riprova tra un momento.',
        'session_mismatch' => 'La sessione di pagamento non corrisponde più al totale del carrello. Crea una nuova sessione di pagamento e riprova.',
        'session_in_progress' => 'Un\'altra richiesta sta aprendo la sessione di pagamento per questo carrello. Riprova tra un momento.',
        'session_required' => 'Apri una sessione di pagamento prima di completare il carrello.',
        'released' => 'Parte del carrello è rimasta senza giacenza prima che l\'ordine potesse essere effettuato. Il pagamento è stato restituito: aggiorna il carrello e paga di nuovo.',
    ],

    'order' => [
        'restricted_includes' => 'Solo `items` può essere incluso nella ricerca di conferma dell\'ordine. Usa l\'endpoint degli ordini dell\'account per l\'ordine completo.',
        'files_unavailable' => 'I file di questo ordine sono disponibili una volta pagato.',
    ],

    'catalog' => [
        'unknown_currency' => 'La valuta ":code" è sconosciuta o non è abilitata in questo negozio.',
        'no_currency' => 'L\'ordinamento e il filtro per prezzo richiedono una valuta configurata nel negozio.',
        'filter_too_wide' => 'Un filtro accetta al massimo :max valori.',
    ],

    'promotion' => [
        'not_found' => 'Questo codice promozionale non è valido.',
        'not_applicable' => 'Questo codice promozionale non è applicabile al carrello.',
    ],

];
