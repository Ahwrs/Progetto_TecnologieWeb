<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';
require __DIR__ . '/php/totp.php';

// Secondo passaggio dell'accesso. La password è già stata controllata, ma fino al codice
// corretto l'utente non è collegato: in sessione c'è solo la richiesta in attesa.
if (utenteCorrente() !== null) {
    reindirizza('index.php');
}
avviaSessione();
$attesa = $_SESSION['attesa_verifica'] ?? null;
if ($attesa === null) {
    reindirizza('accesso.php');
}
if ($attesa['scade'] < time()) {
    unset($_SESSION['attesa_verifica']);
    reindirizza('accesso.php?scaduto=1');
}

$recupero = campo(inviato() ? $_POST : $_GET, 'recupero') === '1';
$errore = '';

if (inviato()) {
    $codice = campo($_POST, 'codice');
    $query = db()->prepare("SELECT email FROM utenti WHERE id = :id AND stato = 'attivo'");
    $query->execute(['id' => $attesa['utente_id']]);
    $email = $query->fetchColumn();

    if ($email === false) {
        unset($_SESSION['attesa_verifica']);
        reindirizza('accesso.php');
    }
    if (!csrfValido()) {
        $errore = 'La pagina era aperta da troppo tempo. Riprova.';
    } elseif ($codice === '') {
        $errore = 'Inserisci il codice.';
    } else {
        $tentativo = nuovoTentativo($email, 'due_fattori');
        if ($tentativo === null) {
            $errore = 'Troppi tentativi. Riprova tra ' . MINUTI_BLOCCO . ' minuti.';
        } elseif (!secondoFattoreValido($attesa['utente_id'], $codice)) {
            $errore = 'Codice non corretto o già usato.';
        } else {
            tentativoRiuscito($tentativo);
            accedi($attesa['utente_id']);
            reindirizza($attesa['ritorno'] . '.php');
        }
    }
}

$pagina = 'verifica';
$titolo = 'Verifica';
$descrizione = 'Secondo passaggio dell\'accesso al sito della Locanda di Montagna.';
$descrizioni = ($errore === '' ? '' : 'errore-verifica ') . 'nota-codice';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-form" tabindex="-1">
            <h1>Verifica in due passaggi</h1>
            <form action="verifica.php" method="post" class="form-accesso">
                <?= campoCsrf() ?>

                <?php if ($recupero): ?>
                    <input type="hidden" name="recupero" value="1">
                <?php endif; ?>
                <?php if ($errore !== ''): ?>
                    <p class="form-errore" id="errore-verifica" role="alert"><?= htmlspecialchars($errore) ?></p>
                <?php endif; ?>
                <div class="form-campo">
                    <?php if ($recupero): ?>
                        <label for="codice">Codice di recupero</label>
                        <input type="text" id="codice" name="codice" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="20" required autofocus aria-describedby="<?= $descrizioni ?>">
                        <p class="form-nota" id="nota-codice">Uno di quelli salvati quando hai attivato la verifica. Ogni codice vale una volta sola.</p>
                    <?php else: ?>
                        <label for="codice">Codice dell'app</label>
                        <input type="text" id="codice" name="codice" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required autofocus aria-describedby="<?= $descrizioni ?>">
                        <p class="form-nota" id="nota-codice">Le <?= TOTP_CIFRE ?> cifre che vedi ora nell'app di autenticazione.</p>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn-accento">Verifica</button>
            </form>
            <?php if ($recupero): ?>
                <p><a href="verifica.php">Usa il codice dell'app</a></p>
            <?php else: ?>
                <p>Non hai il telefono? <a href="verifica.php?recupero=1">Usa un codice di recupero</a></p>
            <?php endif; ?>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
