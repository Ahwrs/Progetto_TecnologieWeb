<?php
declare(strict_types=1);

// Moduli: lettura dei campi, token CSRF, errori accanto ai campi.

// Numero di telefono: vale sia per preg_match sia per l'attributo pattern
const FORMATO_TELEFONO = '\+?[0-9][0-9 .\/\-]{4,28}';

// Da mostrare quando csrfValido() dice di no
const ERRORE_CSRF = 'La pagina era aperta da troppo tempo. Riprova.';

// Testo di un campo, senza spazi ai lati. Vuoto se manca o se non è un testo valido.
// Il carattere nullo non si può scrivere in un campo, ma si può mettere nell'indirizzo.
function campo(array $valori, string $nome): string
{
    $valore = $valori[$nome] ?? '';
    $valido = is_string($valore) && mb_check_encoding($valore, 'UTF-8') && !str_contains($valore, "\0");
    return $valido ? trim($valore) : '';
}

// Password: come campo(), ma gli spazi contano
function campoPassword(array $valori, string $nome): string
{
    $valore = $valori[$nome] ?? '';
    return is_string($valore) ? $valore : '';
}

// Il valore, se è una chiave di $ammessi; altrimenti null.
function scelta(string $valore, array $ammessi): ?string
{
    return array_key_exists($valore, $ammessi) ? $valore : null;
}

// Voci di un <select>: le chiavi di $voci sono i valori, $scelta è quella selezionata.
function opzioni(array $voci, string $scelta): string
{
    $html = '';
    foreach ($voci as $valore => $testo) {
        $valore = (string) $valore; // PHP trasforma in numeri le chiavi come '1'
        $html .= '<option value="' . htmlspecialchars($valore) . '"' . ($valore === $scelta ? ' selected' : '') . '>'
            . htmlspecialchars($testo) . "</option>\n";
    }
    return $html;
}

function inviato(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function reindirizza(string $indirizzo): never
{
    header('Location: ' . $indirizzo, true, 303);
    exit;
}

// Campo nascosto da mettere in ogni modulo POST
function campoCsrf(): string
{
    avviaSessione();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function csrfValido(): bool
{
    avviaSessione();
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], campo($_POST, 'csrf'));
}

// Attributi che collegano un campo al suo errore e all'eventuale nota
function attributiCampo(array $errori, string $nome, string $nota = ''): string
{
    $descrizioni = array_filter([isset($errori[$nome]) ? "errore-$nome" : '', $nota]);
    return (isset($errori[$nome]) ? ' aria-invalid="true"' : '')
        . (array_key_first($errori) === $nome ? ' autofocus' : '')
        . ($descrizioni === [] ? '' : ' aria-describedby="' . implode(' ', $descrizioni) . '"');
}

function erroreCampo(array $errori, string $nome): string
{
    return isset($errori[$nome])
        ? "<p class=\"form-errore\" id=\"errore-$nome\">" . htmlspecialchars($errori[$nome]) . '</p>'
        : '';
}
