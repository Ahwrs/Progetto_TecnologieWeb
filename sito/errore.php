<?php
declare(strict_types=1);
require_once __DIR__ . '/php/avvio.php';

// Pagina di errore per indirizzi inesistenti o vietati, vedere .htaccess.
// Il messaggio è lo stesso nei due casi, così non rivela quali file esistono.
http_response_code(404);

// L'indirizzo richiesto può stare in un'altra cartella: i percorsi relativi partono da qui
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';

$pagina = 'errore';
$titolo = 'Pagina non trovata';
$descrizione = 'La pagina richiesta non esiste o non è disponibile.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-testo" tabindex="-1">
            <h1>Pagina non trovata</h1>
            <p>L'indirizzo che hai aperto non esiste o non è disponibile. Controlla di averlo scritto bene.</p>
            <p><a href="index.php">Torna alla pagina iniziale</a></p>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
