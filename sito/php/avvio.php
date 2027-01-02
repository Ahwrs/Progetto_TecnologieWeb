<?php
declare(strict_types=1);

// Primo file incluso da ogni pagina: errori, intestazioni HTTP e funzioni comuni.

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
ob_start(); // in caso di errore si può scartare la pagina a metà

set_error_handler(function (int $livello, string $messaggio, string $file, int $riga): bool {
    if ((error_reporting() & $livello) === 0) {
        return false;
    }
    throw new ErrorException($messaggio, 0, $livello, $file, $riga);
});

// Il dettaglio va nel log del server, a chi visita il sito solo la pagina di errore
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    ob_start();
    try {
        $guasto = true;
        require dirname(__DIR__) . '/errore.php';
        return;
    } catch (Throwable $altro) {
        error_log((string) $altro);
        ob_end_clean();
    }
    // riserva, se non funziona nemmeno errore.php
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="it"><head><meta charset="utf-8"><title>Errore - Locanda di Montagna</title></head>',
        '<body><main><h1>Qualcosa non ha funzionato</h1><p>Riprova tra qualche minuto oppure ',
        '<a href="index.php">torna alla pagina iniziale</a>.</p></main></body></html>';
});

header_remove('X-Powered-By');
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache'); // il browser ricontrolla la pagina a ogni visita
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

require __DIR__ . '/db.php';
require __DIR__ . '/moduli.php';
require __DIR__ . '/utenti.php';

const NOME_LOCANDA = 'Locanda di Montagna';
const TELEFONO = '+390465123456';
const EMAIL = 'info@lalocanda.it';

function linkTelefono(): string
{
    return '<a href="tel:' . TELEFONO . '">' . TELEFONO . '</a>';
}

// Accanto ai pulsanti di prenotazione, finché restano disattivati
function notaPrenotazione(): string
{
    return 'La prenotazione online non è ancora attiva. Per prenotare chiama il ' . linkTelefono() . '.';
}

// Voci di un menu. La pagina corrente non è un link.
function vociMenu(array $voci, string $pagina, string $classe): string
{
    $html = '';
    foreach ($voci as $nome => $testo) {
        $html .= $nome === $pagina
            ? "<li class=\"$classe\" aria-current=\"page\">$testo</li>\n"
            : "<li><a href=\"$nome.php\">$testo</a></li>\n";
    }
    return $html;
}

// Indirizzo di un CSS o di uno script. La data di modifica fa scaricare di nuovo il file quando cambia.
function risorsa(string $url): string
{
    $file = dirname(__DIR__) . '/' . $url;
    return is_file($file) ? $url . '?v=' . filemtime($file) : $url;
}

// Tag <img> con dimensioni e versioni ridotte (nome-480.webp, nome-800.webp), se ci sono.
// $url è relativo alla cartella del sito, $sizes è lo spazio occupato nella pagina.
function immagine(string $url, string $alt, string $sizes): string
{
    $file = dirname(__DIR__) . '/' . $url;
    $attributi = ['src' => $url, 'alt' => $alt, 'loading' => 'lazy'];

    if (is_file($file) && ($misure = getimagesize($file)) !== false) {
        $versioni = [];
        foreach ([480, 800] as $larghezza) {
            $ridotta = preg_replace('/\.webp$/', "-$larghezza.webp", $url);
            if ($ridotta !== $url && is_file(dirname(__DIR__) . '/' . $ridotta)) {
                $versioni[] = "$ridotta {$larghezza}w";
            }
        }
        if ($versioni !== []) {
            $attributi['srcset'] = implode(', ', [...$versioni, "$url {$misure[0]}w"]);
            $attributi['sizes'] = $sizes;
        }
        $attributi['width'] = (string) $misure[0];
        $attributi['height'] = (string) $misure[1];
    }

    $html = '<img';
    foreach ($attributi as $nome => $valore) {
        $html .= " $nome=\"" . htmlspecialchars($valore) . '"';
    }
    return $html . '>';
}

// Un indirizzo come index.php/abc aprirebbe la pagina senza stili: vale come inesistente
if (($_SERVER['PATH_INFO'] ?? '') !== '') {
    require dirname(__DIR__) . '/errore.php';
    exit;
}
