<?php
declare(strict_types=1);

// Per il server universitario: copiare in config.php (ignorato da Git) e completare.
// In Docker non serve, perché i valori arrivano da docker-compose.yml.
return [
    'DB_HOST' => 'localhost',
    'DB_NAME' => '',
    'DB_USER' => '',
    'DB_PASSWORD' => '',
    // Cifra i segreti della verifica in due passaggi: 64 cifre esadecimali, da generare con
    //   php -r "echo bin2hex(random_bytes(32));"
    // Vuota: la verifica non si può attivare. Se cambia, chi l'ha attivata entra solo con i codici di recupero.
    'CHIAVE_2FA' => '',
];
