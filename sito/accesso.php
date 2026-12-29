<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

// Pagina a cui tornare dopo l'accesso: solo quelle previste
$ritorno = campo(inviato() ? $_POST : $_GET, 'ritorno');
if (!in_array($ritorno, ['camere', 'ristorante', 'attivita', 'sicurezza'], true)) {
    $ritorno = 'index';
}

if (utenteCorrente() !== null) {
    reindirizza("$ritorno.php");
}

$email = '';
$errore = '';

if (inviato()) {
    $email = campo($_POST, 'email');
    $password = campoPassword($_POST, 'password');

    if (!csrfValido()) {
        $errore = 'La pagina era aperta da troppo tempo. Riprova.';
    } elseif ($email === '' || $password === '' || mb_strlen($email) > 255) {
        $errore = 'Email o password non corretti.';
    } else {
        $tentativo = nuovoTentativo($email, 'accesso');
        $utente = $tentativo === null ? null : verificaCredenziali($email, $password);
        if ($tentativo === null) {
            $errore = 'Troppi tentativi. Riprova tra ' . MINUTI_BLOCCO . ' minuti.';
        } elseif ($utente === null) {
            $errore = 'Email o password non corretti.';
        } else {
            tentativoRiuscito($tentativo);
            if ($utente['metodo_due_fattori'] === 'app') {
                attendiVerifica((int) $utente['id'], $ritorno);
                reindirizza('verifica.php');
            }
            accedi((int) $utente['id']);
            reindirizza("$ritorno.php");
        }
    }
}

$pagina = 'accesso';
$titolo = 'Accesso';
$descrizione = 'Accedi al tuo profilo della Locanda di Montagna per gestire le tue prenotazioni e i tuoi itinerari.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-form" tabindex="-1">
            <h1>Accedi al tuo profilo</h1>
            <form action="accesso.php" method="post" class="form-accesso">
                <?= campoCsrf() ?>

                <input type="hidden" name="ritorno" value="<?= $ritorno ?>">
                <?php if ($errore !== ''): ?>
                    <p class="form-errore" id="errore-accesso" role="alert"><?= htmlspecialchars($errore) ?></p>
                <?php elseif (campo($_GET, 'registrato') === '1'): ?>
                    <p role="status">Account creato. Ora puoi accedere.</p>
                <?php elseif (campo($_GET, 'scaduto') === '1'): ?>
                    <p role="status">Il tempo per inserire il codice è scaduto. Accedi di nuovo.</p>
                <?php endif; ?>
                <div class="form-campo">
                    <label for="email-accesso"><span lang="en">Email</span></label>
                    <input type="text" id="email-accesso" name="email" value="<?= htmlspecialchars($email) ?>" inputmode="email" autocomplete="username" autocapitalize="none" maxlength="255" required<?= $errore === '' ? '' : ' aria-describedby="errore-accesso" autofocus' ?>>
                </div>
                <div class="form-campo">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required<?= $errore === '' ? '' : ' aria-describedby="errore-accesso"' ?>>
                </div>
                <button type="submit" class="btn-accento">Accedi</button>
            </form>
            <p>Non hai un account? <a href="registrazione.php">Registrati</a></p>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
