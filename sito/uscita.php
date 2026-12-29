<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

// Solo POST con token: un link o un'immagine su un altro sito non deve poter scollegare nessuno
if (inviato() && csrfValido()) {
    esci();
}
reindirizza('index.php');
