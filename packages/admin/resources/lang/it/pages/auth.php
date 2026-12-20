<?php

declare(strict_types=1);

return [

    'login' => [
        'title' => 'Accedi con email',
        'subtitle' => 'Accedi al pannello di amministrazione Shopper',
        'or' => 'Oppure',
        'return_landing' => 'Torna alla pagina principale',
        'forgot_password' => 'Hai dimenticato la password?',
        'action' => 'Accedi',
        'failed' => 'Queste credenziali non corrispondono ai nostri record.',
        'throttled' => 'Troppi tentativi di accesso. Riprova tra :seconds secondi.',
        'return_login' => 'Torna all\'accesso',
        'passkey_action' => 'Accedi con una passkey',
    ],

    'session_expired' => [
        'title' => 'Riprendi la tua sessione',
        'description' => 'La tua sessione è scaduta. Inserisci la password per riprendere da dove avevi interrotto.',
        'submit' => 'Accedi',
        'submitting' => 'Accesso in corso…',
    ],

    'reset' => [
        'title' => 'Reimposta password',
        'message' => 'Inserisci la tua email e la nuova password che desideri utilizzare per accedere al tuo account.',
        'action' => 'Aggiorna password',
    ],

    'email' => [
        'title' => 'Reimposta la tua password',
        'message' => 'Inserisci la tua email qui sotto e ti invieremo le istruzioni su come reimpostare la password.',
        'action' => 'Invia email di reimpostazione password',
        'return_to_login' => 'Torna alla pagina di accesso',
        'mail' => [
            'subject' => 'Reimposta password',
            'content' => 'Stai ricevendo questa email perché abbiamo ricevuto una richiesta di reimpostazione della password per il tuo account.',
            'action' => 'Reimposta password',
            'message' => 'Se non hai richiesto la reimpostazione della password, non è necessaria alcuna ulteriore azione.',
        ],
    ],

    'two_factor' => [
        'title' => 'Accesso con autenticazione a due fattori',
        'subtitle' => 'Autentica il tuo account',
        'authentication_code' => 'Conferma l\'accesso al tuo account inserendo il codice di autenticazione fornito dalla tua applicazione di autenticazione.',
        'recovery_code' => 'Conferma l\'accesso al tuo account inserendo uno dei tuoi codici di recupero di emergenza.',
        'remember' => 'Non ricordi questo codice?',
        'use_recovery_code' => 'Usa un codice di recupero',
        'use_authentication_code' => 'Usa un codice di autenticazione',
        'action' => 'Accedi',
        'recovery_not_enabled' => 'I codici di recupero non sono abilitati per questo account.',
        'invalid_recovery_code' => 'Il codice di recupero a due fattori fornito non era valido.',
        'invalid_code' => 'Il codice di autenticazione a due fattori fornito non era valido.',
    ],

    'account' => [
        'meta_title' => 'Account profilo',
        'title' => 'Il mio profilo',

        'device_title' => 'Dispositivi',
        'device_description' => 'Attualmente hai effettuato l\'accesso su questi dispositivi. Se non riconosci un dispositivo, esci per mantenere sicuro il tuo account.',
        'empty_device' => 'Se necessario, puoi disconnettere tutte le altre sessioni del browser su tutti i tuoi dispositivi.',
        'current_device' => 'Questo dispositivo',
        'device_last_activity' => 'Ultima attività',
        'device_location' => 'Impossibile recuperare questa posizione.',
        'device_enabled_feature' => 'Per abilitare questa funzionalità è necessario il driver di sessione su database.',

        'password_title' => 'Aggiorna password',
        'password_description' => 'Assicurati che il tuo account utilizzi una password lunga e casuale per rimanere sicuro.',
        'password_helper_validation' => 'La tua password deve essere lunga più di 8 caratteri e deve contenere almeno 1 maiuscola, 1 minuscola e 1 cifra.',

        'two_factor_title' => 'Autenticazione a due fattori',
        'two_factor_description' => 'Dopo aver inserito la password, verifica la tua identità con un secondo metodo di autenticazione.',
        'two_factor_enabled' => 'Hai abilitato l\'autenticazione a due fattori.',
        'two_factor_disabled' => 'Non hai abilitato l\'autenticazione a due fattori.',
        'two_factor_install_message' => 'Per utilizzare l\'autenticazione a due fattori, devi installare l\'applicazione Google Authenticator sul tuo smartphone.',
        'two_factor_secure' => 'Con l\'autenticazione a due fattori, solo tu puoi accedere al tuo account, anche se qualcun altro conosce la tua password.',
        'two_factor_activation_message' => 'Quando l\'autenticazione a due fattori è abilitata, ti verrà richiesto un token sicuro e casuale durante l\'autenticazione. Puoi recuperarlo dall\'applicazione Google Authenticator del tuo telefono.',
        'two_factor_is_enabled' => 'L\'autenticazione a due fattori è ora abilitata. Scansiona il seguente codice QR utilizzando l\'applicazione di autenticazione del tuo telefono.',
        'two_factor_store_recovery_codes' => 'Conserva questi codici di recupero in un gestore di password sicuro. Possono essere utilizzati per recuperare l\'accesso al tuo account se perdi il dispositivo per l\'autenticazione a due fattori.',

        'passkeys_title' => 'Passkey',
        'passkeys_description' => 'Accedi senza password utilizzando Face ID, Touch ID, Windows Hello o una chiave di sicurezza hardware.',
        'passkeys_count' => '{0} Nessuna passkey registrata|{1} :count passkey registrata|[2,*] :count passkey registrate',
        'passkeys_secure' => 'Le passkey sono credenziali resistenti al phishing salvate sul tuo dispositivo. Solo tu puoi approvare un accesso, utilizzando l\'impronta digitale, il volto o il PIN del dispositivo.',
        'passkeys_unsupported' => 'Il tuo browser non supporta le passkey.',
        'passkey_add' => 'Aggiungi passkey',
        'passkey_add_description' => 'Assegna un nome a questa passkey in modo da poterla riconoscere in seguito, quindi segui le istruzioni del browser.',
        'passkey_name_placeholder' => 'ad es. MacBook Pro',
        'passkey_added' => 'Aggiunta il :date',
        'passkey_last_used' => 'Ultimo utilizzo il :date',
        'passkey_never_used' => 'Mai utilizzata',
        'passkey_delete' => 'Elimina passkey',
        'passkey_delete_confirmation' => 'Questa passkey non sarà più utilizzabile per accedere al tuo account. Inserisci la password per confermare.',
        'passkey_password_confirmation_required' => 'Conferma la password prima di gestire le passkey.',

        'profile_title' => 'Informazioni sul profilo',
        'profile_description' => 'Aggiorna le informazioni sul profilo e l\'indirizzo email del tuo account.',
    ],

];
