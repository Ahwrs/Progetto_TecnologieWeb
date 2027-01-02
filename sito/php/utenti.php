<?php
declare(strict_types=1);

// Sessione, utente collegato e limite ai tentativi di accesso.

const NOME_COOKIE = 'locanda';
const TENTATIVI_MASSIMI = 5;
const MINUTI_BLOCCO = 15;
const ERRORE_TENTATIVI = 'Troppi tentativi. Riprova tra ' . MINUTI_BLOCCO . ' minuti.';
const MINUTI_VERIFICA = 10; // tempo per inserire il secondo codice

function avviaSessione(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name(NOME_COOKIE);
    session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off',
        // solo la cartella del sito: sul server universitario ce ne sono altri
        'cookie_path' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/',
    ]);
}

// Utente collegato, riletto dal database a ogni richiesta: ruolo e stato sono sempre attuali.
// Senza cookie non apre la sessione, così chi visita e basta non riceve cookie.
function utenteCorrente(): ?array
{
    static $letto = false;
    static $utente = null;
    if ($letto) {
        return $utente;
    }
    $letto = true;

    if (!isset($_COOKIE[NOME_COOKIE])) {
        return null;
    }
    avviaSessione();
    if (!isset($_SESSION['utente_id'])) {
        return null;
    }
    $query = db()->prepare(
        "SELECT id, email, nome, cognome, telefono, ruolo, metodo_due_fattori
           FROM utenti WHERE id = :id AND stato = 'attivo'"
    );
    $query->execute(['id' => $_SESSION['utente_id']]);
    $utente = $query->fetch() ?: null;
    if ($utente === null) {
        unset($_SESSION['utente_id']);
    }
    return $utente;
}

// Utente con queste credenziali, oppure null. Vale per tutti, compresi user e admin.
function verificaCredenziali(string $email, string $password): ?array
{
    $query = db()->prepare("SELECT id, password_hash, metodo_due_fattori FROM utenti WHERE email = :email AND stato = 'attivo'");
    $query->execute(['email' => $email]);
    $utente = $query->fetch();

    // se l'utente non esiste si verifica comunque un hash, per rispondere nello stesso tempo
    $hash = $utente['password_hash'] ?? '$2y$12$hJPov8NCfmigR6HZBYJexO8qXb4wysBl4D1wU/eUPlGzAeJEsBVVi';
    $corretta = password_verify($password, $hash);
    return $utente !== false && $corretta ? $utente : null;
}

function accedi(int $id): void
{
    avviaSessione();
    session_regenerate_id(true);
    $_SESSION = ['utente_id' => $id];
    db()->prepare('UPDATE utenti SET ultimo_accesso_il = :adesso WHERE id = :id')
        ->execute(['adesso' => date('Y-m-d H:i:s'), 'id' => $id]);
}

// Password corretta, ma manca il secondo codice: l'utente non è ancora collegato
function attendiVerifica(int $id, string $ritorno): void
{
    avviaSessione();
    session_regenerate_id(true);
    $_SESSION = ['attesa_verifica' => [
        'utente_id' => $id, 'ritorno' => $ritorno, 'scade' => time() + MINUTI_VERIFICA * 60,
    ]];
}

function esci(): void
{
    avviaSessione();
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(NOME_COOKIE, '', ['expires' => 1, 'path' => $cookie['path'], 'secure' => $cookie['secure'],
        'httponly' => true, 'samesite' => 'Lax']);
    session_destroy();
}

// Uscire modifica la sessione, quindi è un modulo POST e non un link
function pulsanteUscita(): string
{
    return '<form action="uscita.php" method="post">' . campoCsrf()
        . '<button type="submit" class="btn-uscita">Esci</button></form>';
}

// Registra un tentativo e restituisce il suo id, oppure null se ce ne sono già troppi.
// Il tentativo nasce come fallito e si conferma con tentativoRiuscito(): scriverlo prima
// del controllo impedisce di superare il limite con molte richieste insieme.
function nuovoTentativo(string $email, string $azione): ?int
{
    // il secondo codice si limita per account e non per IP: chi arriva qui conosce già la password
    $ip = $azione === 'due_fattori' ? '' : $_SERVER['REMOTE_ADDR'];
    $pdo = db();
    $pdo->prepare('DELETE FROM tentativi_accesso WHERE creato_il < :limite')
        ->execute(['limite' => date('Y-m-d H:i:s', strtotime('-1 day'))]);
    $pdo->prepare('INSERT INTO tentativi_accesso (email, indirizzo_ip, azione, creato_il) VALUES (:email, :ip, :azione, :adesso)')
        ->execute(['email' => $email, 'ip' => $ip, 'azione' => $azione, 'adesso' => date('Y-m-d H:i:s')]);
    $id = (int) $pdo->lastInsertId();

    // errori degli ultimi minuti, successivi all'ultimo accesso riuscito
    $query = $pdo->prepare(
        'SELECT COUNT(*) FROM tentativi_accesso
          WHERE email = :email1 AND indirizzo_ip = :ip1 AND azione = :azione1 AND riuscito = 0
            AND creato_il > :limite
            AND id > COALESCE((SELECT MAX(r.id) FROM tentativi_accesso r
                 WHERE r.email = :email2 AND r.indirizzo_ip = :ip2 AND r.azione = :azione2 AND r.riuscito = 1), 0)'
    );
    $query->execute([
        'email1' => $email, 'ip1' => $ip, 'azione1' => $azione,
        'email2' => $email, 'ip2' => $ip, 'azione2' => $azione,
        'limite' => date('Y-m-d H:i:s', strtotime('-' . MINUTI_BLOCCO . ' minutes')),
    ]);
    if ((int) $query->fetchColumn() > TENTATIVI_MASSIMI) {
        // non conta, altrimenti riprovando il blocco non finirebbe mai
        $pdo->prepare('DELETE FROM tentativi_accesso WHERE id = :id')->execute(['id' => $id]);
        return null;
    }
    return $id;
}

function tentativoRiuscito(int $id): void
{
    db()->prepare('UPDATE tentativi_accesso SET riuscito = 1 WHERE id = :id')->execute(['id' => $id]);
}
