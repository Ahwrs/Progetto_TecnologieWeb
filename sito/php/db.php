<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Rome');

// Valore di configurazione: dall'ambiente (Docker) oppure da config.php (università).
// Restituisce null se manca in entrambi.
function configurazione(string $chiave): ?string
{
    static $file = null;
    $file ??= is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];

    $valore = getenv($chiave);
    if ($valore === false || $valore === '') {
        $valore = $file[$chiave] ?? '';
    }
    return $valore === '' ? null : (string) $valore;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $valori = [];
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $chiave) {
            $valori[$chiave] = configurazione($chiave)
                ?? throw new RuntimeException("Configurazione mancante: $chiave. Vedere php/config.esempio.php");
        }
        $connessione = new PDO(
            "mysql:host={$valori['DB_HOST']};dbname={$valori['DB_NAME']};charset=utf8mb4",
            $valori['DB_USER'],
            $valori['DB_PASSWORD'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $connessione->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $connessione->exec('SET time_zone = ' . $connessione->quote(date('P')));
        $pdo = $connessione;
    }
    return $pdo;
}

// Esegue $lavoro in una transazione e riprova in caso di errore 1020 o 1213.
// Non si può chiamare dentro un'altra transazione.
function transazione(callable $lavoro): mixed
{
    $pdo = db();
    if ($pdo->inTransaction()) {
        throw new LogicException('transazione() non può essere annidata');
    }
    for ($tentativo = 1; ; $tentativo++) {
        $pdo->beginTransaction();
        try {
            $risultato = $lavoro($pdo);
            $pdo->commit();
            return $risultato;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $codice = $e instanceof PDOException ? ($e->errorInfo[1] ?? 0) : 0;
            if ($tentativo >= 3 || !in_array($codice, [1020, 1213], true)) {
                throw $e;
            }
            usleep(random_int(20_000, 100_000)); // evita che due richieste riprovino insieme
        }
    }
}
