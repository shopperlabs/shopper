<?php

declare(strict_types=1);

return [

    'menu' => 'Campagne',
    'single' => 'campagna',
    'title' => 'Gestisci campagne di marketing',
    'description' => 'Raggruppa le promozioni in una campagna con un budget facoltativo di spesa o di utilizzo.',

    'name' => 'Nome',
    'name_placeholder' => 'Saldi estivi 2026',
    'currency' => 'Valuta',
    'budget_type' => 'Tipo di budget',
    'budget_amount' => 'Importo del budget',
    'budget_count' => 'Budget di utilizzo',
    'budget' => 'Budget',
    'promotions' => 'Promozioni',
    'no_budget' => 'Nessun budget',
    'currency_frozen_helper' => 'La valuta non può essere modificata una volta che la campagna ha registrato movimenti di budget.',

    'create' => [
        'description' => 'Configura una nuova campagna. Il riepilogo a destra si aggiorna mentre compili il modulo.',
    ],

    'edit' => [
        'description' => 'Aggiorna questa campagna e verifica il consumo del suo budget.',
    ],

    'sections' => [
        'general' => 'Generale',
        'general_description' => 'Nome, valuta e visibilità della campagna.',
        'budget' => 'Budget',
        'budget_description' => 'Limita quanto questa campagna può spendere o quante volte può essere utilizzata.',
        'schedule' => 'Programmazione',
        'schedule_description' => 'Quando la campagna inizia e termina.',
        'advanced' => 'Avanzate',
        'advanced_description' => 'Metadati personalizzati associati alla campagna.',
    ],

    'summary' => [
        'title' => 'Riepilogo campagna',
        'empty' => 'Compila il modulo per vedere il riepilogo aggiornarsi in tempo reale.',
        'rows' => [
            'name' => 'Nome',
            'currency' => 'Valuta',
            'budget' => 'Budget',
            'schedule' => 'Programmazione',
            'visibility' => 'Visibilità',
        ],
        'visibility_public' => 'Attiva',
        'visibility_hidden' => 'Disabilitata',
    ],

    'budget_panel' => [
        'title' => 'Consumo del budget',
        'spend' => 'Spesa',
        'count' => 'Utilizzo',
        'none' => 'Questa campagna non ha un limite di budget.',
    ],

    'promotions_panel' => [
        'title' => 'Promozioni associate',
        'empty' => 'Nessuna promozione ancora associata a questa campagna.',
    ],

    'save' => 'Campagna :name salvata correttamente!',

];
