<?php
declare(strict_types=1);

// Verifica in due passaggi: codici dell'app (TOTP, RFC 6238), codici di recupero
// e cifratura del segreto. Incluso solo dalle pagine che ne hanno bisogno.

const TOTP_SECONDI = 30;
const TOTP_CIFRE = 6;
const CODICI_RECUPERO = 10;
const ERRORE_CODICE = 'Codice non corretto o già usato.';
// Account per la correzione: tutti ne conoscono la password, quindi chiunque
// potrebbe attivare la verifica e chiudere fuori gli altri
const ACCOUNT_CONDIVISI = ['user', 'admin'];
const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

// Base32 senza riempimento: è il formato della chiave nelle app
function base32(string $byte): string
{
    $bit = '';
    foreach (str_split($byte) as $carattere) {
        $bit .= str_pad(decbin(ord($carattere)), 8, '0', STR_PAD_LEFT);
    }
    $testo = '';
    foreach (str_split($bit, 5) as $gruppo) {
        $testo .= BASE32[bindec(str_pad($gruppo, 5, '0'))];
    }
    return $testo;
}

// Il codice di un passo; un passo dura 30 secondi e si conta dal 1970
function codiceTotp(string $segreto, int $passo, int $cifre = TOTP_CIFRE): string
{
    $hmac = hash_hmac('sha1', pack('J', $passo), $segreto, true);
    $inizio = ord($hmac[19]) & 0x0F;
    $numero = unpack('N', substr($hmac, $inizio, 4))[1] & 0x7FFFFFFF;
    return str_pad((string) ($numero % 10 ** $cifre), $cifre, '0', STR_PAD_LEFT);
}

// Il passo a cui corrisponde il codice, oppure null. Accetta anche il passo prima e quello
// dopo, perché l'orologio del telefono può essere spostato di qualche secondo.
function passoDelCodice(string $segreto, string $codice, int $adesso): ?int
{
    $corrente = intdiv($adesso, TOTP_SECONDI);
    foreach ([$corrente, $corrente - 1, $corrente + 1] as $passo) {
        if (hash_equals(codiceTotp($segreto, $passo), $codice)) {
            return $passo;
        }
    }
    return null;
}

// Indirizzo da mettere nel QR
function indirizzoTotp(string $segreto, string $email): string
{
    return 'otpauth://totp/' . rawurlencode(NOME_LOCANDA . ':' . $email)
        . '?secret=' . base32($segreto) . '&issuer=' . rawurlencode(NOME_LOCANDA);
}

// Chiave che cifra i segreti: 64 cifre esadecimali, fuori dal database. Null se manca.
function chiaveCifratura(): ?string
{
    $chiave = configurazione('CHIAVE_2FA');
    if ($chiave === null) {
        return null;
    }
    if (strlen($chiave) !== 64 || !ctype_xdigit($chiave)) {
        error_log('CHIAVE_2FA non valida: servono 64 cifre esadecimali');
        return null;
    }
    return hex2bin($chiave);
}

// L'id dell'utente è legato al testo cifrato: copiato su un'altra riga non si decifra
function cifraSegreto(string $segreto, int $utenteId, string $chiave): string
{
    $iv = random_bytes(12);
    $cifrato = openssl_encrypt($segreto, 'aes-256-gcm', $chiave, OPENSSL_RAW_DATA, $iv, $controllo, (string) $utenteId);
    if ($cifrato === false) {
        throw new RuntimeException('Cifratura del segreto non riuscita');
    }
    return $iv . $controllo . $cifrato;
}

function decifraSegreto(?string $dati, int $utenteId): ?string
{
    $chiave = chiaveCifratura();
    if ($chiave === null || $dati === null || strlen($dati) <= 28) {
        return null;
    }
    $segreto = openssl_decrypt(
        substr($dati, 28), 'aes-256-gcm', $chiave, OPENSSL_RAW_DATA,
        substr($dati, 0, 12), substr($dati, 12, 16), (string) $utenteId
    );
    return $segreto === false ? null : $segreto;
}

// I codici sono casuali e lunghi (60 bit), quindi basta un hash veloce
function hashRecupero(string $codice): string
{
    return hash('sha256', $codice);
}

// Attiva la verifica e restituisce i codici di recupero, da mostrare una volta sola.
// Null se era già attiva.
function attivaDueFattori(int $utenteId, string $segreto, int $passo, string $chiave): ?array
{
    $codici = [];
    for ($i = 0; $i < CODICI_RECUPERO; $i++) {
        $codice = '';
        for ($j = 0; $j < 12; $j++) {
            $codice .= BASE32[random_int(0, 31)];
        }
        $codici[] = $codice;
    }
    $cifrato = cifraSegreto($segreto, $utenteId, $chiave);

    $attivata = transazione(function (PDO $pdo) use ($utenteId, $cifrato, $passo, $codici): bool {
        $adesso = date('Y-m-d H:i:s');
        $modifica = $pdo->prepare(
            "UPDATE utenti SET metodo_due_fattori = 'app', segreto_totp = :segreto,
                    ultimo_passo_totp = :passo, due_fattori_confermato_il = :adesso
              WHERE id = :id AND metodo_due_fattori = 'nessuno'"
        );
        $modifica->execute(['segreto' => $cifrato, 'passo' => $passo, 'adesso' => $adesso, 'id' => $utenteId]);
        if ($modifica->rowCount() !== 1) {
            return false;
        }
        $pdo->prepare('DELETE FROM codici_recupero_utente WHERE utente_id = :id')->execute(['id' => $utenteId]);
        $nuovo = $pdo->prepare(
            'INSERT INTO codici_recupero_utente (utente_id, hash_codice, creato_il) VALUES (:id, :hash, :adesso)'
        );
        foreach ($codici as $codice) {
            $nuovo->execute(['id' => $utenteId, 'hash' => hashRecupero($codice), 'adesso' => $adesso]);
        }
        return true;
    });
    return $attivata ? $codici : null;
}

function disattivaDueFattori(int $utenteId): void
{
    transazione(function (PDO $pdo) use ($utenteId): void {
        $pdo->prepare(
            "UPDATE utenti SET metodo_due_fattori = 'nessuno', segreto_totp = NULL,
                    ultimo_passo_totp = NULL, due_fattori_confermato_il = NULL
              WHERE id = :id"
        )->execute(['id' => $utenteId]);
        $pdo->prepare('DELETE FROM codici_recupero_utente WHERE utente_id = :id')->execute(['id' => $utenteId]);
    });
}

function codiciRecuperoRimasti(int $utenteId): int
{
    $query = db()->prepare('SELECT COUNT(*) FROM codici_recupero_utente WHERE utente_id = :id AND usato_il IS NULL');
    $query->execute(['id' => $utenteId]);
    return (int) $query->fetchColumn();
}

// Controlla un codice dell'app o di recupero e lo consuma. Gli UPDATE con la condizione nel
// WHERE fanno passare una sola richiesta anche se lo stesso codice arriva due volte insieme.
function secondoFattoreValido(int $utenteId, string $codice): bool
{
    $codice = strtoupper(preg_replace('/[\s-]+/', '', $codice));

    if (preg_match('/^\d{' . TOTP_CIFRE . '}$/D', $codice) === 1) {
        $query = db()->prepare("SELECT segreto_totp FROM utenti WHERE id = :id AND metodo_due_fattori = 'app'");
        $query->execute(['id' => $utenteId]);
        $segreto = decifraSegreto($query->fetchColumn() ?: null, $utenteId);
        $passo = $segreto === null ? null : passoDelCodice($segreto, $codice, time());
        if ($passo === null) {
            return false;
        }
        $consuma = db()->prepare(
            'UPDATE utenti SET ultimo_passo_totp = :passo1 WHERE id = :id AND COALESCE(ultimo_passo_totp, 0) < :passo2'
        );
        $consuma->execute(['passo1' => $passo, 'id' => $utenteId, 'passo2' => $passo]);
        return $consuma->rowCount() === 1;
    }

    $consuma = db()->prepare(
        'UPDATE codici_recupero_utente SET usato_il = :adesso
          WHERE utente_id = :id AND hash_codice = :hash AND usato_il IS NULL'
    );
    $consuma->execute(['adesso' => date('Y-m-d H:i:s'), 'id' => $utenteId, 'hash' => hashRecupero($codice)]);
    return $consuma->rowCount() === 1;
}
