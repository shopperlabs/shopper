<?php

declare(strict_types=1);

return [
    'title' => 'Webhook',
    'add_webhook' => 'Aggiungi webhook',
    'empty' => 'Nessuna sottoscrizione webhook',
    'no_webhook' => 'Nessuna sottoscrizione webhook al momento. Aggiungine una per notificare un sistema esterno quando si verificano eventi nel tuo negozio.',
    'events' => 'Eventi',
    'deliveries' => 'Consegne',
    'no_delivery' => 'Nessuna consegna al momento per questo webhook.',
    'attempt' => 'Tentativo :number',
    'redeliver' => 'Invia di nuovo',
    'redelivered' => 'La consegna è stata messa nuovamente in coda.',
    'redeliver_refused' => 'La risorsa di questo evento non esiste più: il payload non può essere inviato di nuovo.',
    'created' => 'Webhook creato',
    'updated' => 'Webhook aggiornato',
    'unsafe_url' => 'L\'URL del webhook deve utilizzare https e risolversi in un indirizzo pubblico.',
    'regenerate_secret' => 'Rigenera segreto',
    'regenerate_secret_warning' => 'Il segreto attuale smette di funzionare immediatamente. Aggiorna l\'endpoint ricevente con quello nuovo.',
    'secret_regenerated' => 'Segreto rigenerato',
    'secret_reveal' => 'Segreto di firma (copialo ora, non verrà mostrato di nuovo): :secret',
    'cap_reached' => 'È stato raggiunto il numero massimo di sottoscrizioni webhook.',
];
