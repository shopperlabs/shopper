<?php

declare(strict_types=1);

return [

    'discount_zone_frozen' => 'Impossibile modificare la zona di uno sconto a importo fisso già utilizzato. La zona resta bloccata per mantenere coerente la valuta.',

    'discount_terms_frozen' => 'Impossibile modificare codice, tipo o valore di uno sconto già utilizzato. Questi termini restano bloccati per mantenere corretti gli utilizzi passati.',

    'campaign_budget_exceeded' => 'La campagna ":name" ha raggiunto il budget e non può più essere applicata.',
    'payment_provider_unavailable' => 'Impossibile raggiungere il fornitore di pagamento. Riprova.',

    'discount_value' => [
        'not_positive' => 'Il valore dello sconto deve essere maggiore di zero.',
        'percentage_out_of_range' => 'Uno sconto percentuale non può superare il 100%.',
    ],

    'import' => [
        'invalid_number' => 'La colonna :column del prodotto ":handle" contiene ":value", che non è un numero valido.',
        'invalid_boolean' => 'La colonna :column del prodotto ":handle" contiene ":value", che non è né TRUE né FALSE.',
    ],

];
