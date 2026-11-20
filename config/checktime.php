<?php

return [
    'base_url' => env('CHECKTIME_BASE_URL', 'http://195.110.34.126:8080'),
    'username' => env('CHECKTIME_USERNAME', 'CICA'),
    'password' => env('CHECKTIME_PASSWORD', 'CICA@2025'),
    
    'timeout' => env('CHECKTIME_TIMEOUT', 30),
    'retry_attempts' => env('CHECKTIME_RETRY_ATTEMPTS', 3),
    'retry_delay' => env('CHECKTIME_RETRY_DELAY', 100),
    
    'cache' => [
        'token_ttl' => env('CHECKTIME_TOKEN_TTL', 3500), // 58 minutes en secondes
        'response_ttl' => env('CHECKTIME_RESPONSE_TTL', 300), // 5 minutes
    ],

    /*
     * Statut des terminaux biometriques.
     *
     * offline_after : delai sans activite au-dela duquel un terminal est
     *   declare hors ligne.
     * sync_interval : frequence de rafraichissement depuis l'API. Doit rester
     *   nettement inferieur a offline_after, sinon la donnee comparee est deja
     *   perimee au moment du calcul et tous les appareils paraissent inactifs.
     * local_timezone : fuseau de l'etablissement. L'API renvoie last_activity
     *   dans le fuseau du terminal (et non en UTC) ; ce reglage sert de repli
     *   quand la reponse ne porte pas de champ terminal_tz, et pour l'affichage.
     */
    'devices' => [
        'offline_after' => env('CHECKTIME_DEVICE_OFFLINE_AFTER', 180),
        'sync_interval' => env('CHECKTIME_DEVICE_SYNC_INTERVAL', 60),
        'local_timezone' => env('CHECKTIME_DEVICE_TIMEZONE', 'Africa/Porto-Novo'),
    ],
];