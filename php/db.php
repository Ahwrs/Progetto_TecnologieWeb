<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Rome');

// In Docker i valori arrivano dall'ambiente.
// In universita' sostituisci i valori dopo ?: (senza pubblicare la password su Git).
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $host = getenv('DB_HOST') ?: 'localhost';
        $name = getenv('DB_NAME') ?: 'NOME_DATABASE';
        $pdo = new PDO(
            "mysql:host=$host;dbname=$name;charset=utf8mb4",
            getenv('DB_USER') ?: 'UTENTE',
            getenv('DB_PASSWORD') ?: 'PASSWORD',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $pdo->exec('SET time_zone = ' . $pdo->quote(date('P')));
    }
    return $pdo;
}

// Esegue $lavoro in una transazione e riprova in caso di errore 1020 o 1213.
function transazione(callable $lavoro): mixed
{
    $pdo = db();
    for ($tentativo = 1; ; $tentativo++) {
        try {
            $pdo->beginTransaction();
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
        }
    }
}
