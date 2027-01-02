<?php
declare(strict_types=1);
require_once __DIR__ . '/php/avvio.php';

// Unica pagina di errore del sito:
//   404  indirizzi inesistenti o vietati, vedere .htaccess. Il messaggio è lo stesso
//        nei due casi, così non rivela quali file esistono.
//   500  guasti, ad esempio il database spento: avvio.php la include con $guasto = true.
$guasto ??= false;
http_response_code($guasto ? 500 : 404);

// L'indirizzo richiesto può stare in un'altra cartella: i percorsi relativi partono da qui
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';

$pagina = 'errore';
$titolo = $guasto ? 'Errore' : 'Pagina non trovata';
$descrizione = $guasto ? 'Il sito ha un problema temporaneo.' : 'La pagina richiesta non esiste o non è disponibile.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-testo" tabindex="-1">
            <?php if ($guasto): ?>
                <h1>Qualcosa non ha funzionato</h1>
                <p>Il sito ha un problema temporaneo. Riprova tra qualche minuto oppure chiama il <a href="tel:<?= TELEFONO ?>"><?= TELEFONO ?></a>.</p>
            <?php else: ?>
                <h1>Pagina non trovata</h1>
                <p>L'indirizzo che hai aperto non esiste o non è disponibile. Controlla di averlo scritto bene.</p>
            <?php endif; ?>
            <p><a href="index.php">Torna alla pagina iniziale</a></p>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
