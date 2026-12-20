<?php

declare(strict_types=1);

return [

    'permissions' => [
        'new' => 'Nuovo permesso',
        'new_description' => 'Aggiungi un nuovo permesso e assegnalo direttamente a questo ruolo',
        'labels' => [
            'name' => 'Nome del permesso (in minuscolo)',
        ],
    ],

    'roles' => [
        'new' => 'Aggiungi nuovo ruolo',
        'new_description' => 'Aggiungi un nuovo ruolo e assegna i permessi per gli amministratori.',
        'labels' => [
            'name' => 'Nome (in minuscolo)',
        ],
        'confirm_delete_msg' => 'Sei sicuro di voler rimuovere questo ruolo? Tutti gli utenti con questo ruolo non potranno più accedere alle azioni consentite da questo ruolo',
    ],

    'attributes' => [
        'new_value' => 'Aggiungi nuovo valore per :attribute',
        'key_description' => 'La chiave sarà utilizzata per i valori salvati per i moduli (opzione, pulsante di opzione, ecc.). Deve essere in formato slug',
        'update_value' => 'Aggiorna valore per :name',
    ],

    'inventories' => [
        'confirm_delete_msg' => 'Sei sicuro di voler eliminare questo inventario? Tutti questi dati verranno rimossi. Questa azione non può essere annullata',
    ],

];
