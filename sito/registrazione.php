<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

if (utenteCorrente() !== null) {
    reindirizza('index.php');
}

const PASSWORD_MINIMA = 8;
const PASSWORD_BYTE_MASSIMI = 72; // oltre, bcrypt ignora il resto

$dati = [];
foreach (['nome', 'cognome', 'email', 'telefono'] as $nomeCampo) {
    $dati[$nomeCampo] = campo($_POST, $nomeCampo);
}
$informativa = campo($_POST, 'informativa') === '1';
$errori = [];
$errore = '';

if (inviato() && !csrfValido()) {
    $errore = 'La pagina era aperta da troppo tempo. Riprova.';
} elseif (inviato()) {
    $password = campoPassword($_POST, 'password');

    foreach (['nome' => 'il nome', 'cognome' => 'il cognome'] as $nomeCampo => $testo) {
        if ($dati[$nomeCampo] === '') {
            $errori[$nomeCampo] = "Inserisci $testo.";
        } elseif (mb_strlen($dati[$nomeCampo]) > 100) {
            $errori[$nomeCampo] = 'Al massimo 100 caratteri.';
        }
    }
    if (filter_var($dati['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errori['email'] = 'Inserisci un\'email valida, ad esempio nome@esempio.it.';
    }
    if ($dati['telefono'] !== '' && preg_match('/^' . FORMATO_TELEFONO . '$/', $dati['telefono']) !== 1) {
        $errori['telefono'] = 'Inserisci un numero valido, ad esempio +39 333 123 4567.';
    }
    if (mb_strlen($password) < PASSWORD_MINIMA) {
        $errori['password'] = 'Usa almeno ' . PASSWORD_MINIMA . ' caratteri.';
    } elseif (strlen($password) > PASSWORD_BYTE_MASSIMI || str_contains($password, "\0")) {
        $errori['password'] = 'La password è troppo lunga: usa al massimo ' . PASSWORD_BYTE_MASSIMI . ' caratteri.';
    } elseif ($password !== campoPassword($_POST, 'conferma')) {
        $errori['conferma'] = 'Le password non coincidono.';
    }
    if (!$informativa) {
        $errori['informativa'] = 'Per registrarti devi aver letto l\'informativa.';
    }

    if ($errori === []) {
        $adesso = date('Y-m-d H:i:s');
        try {
            db()->prepare(
                'INSERT INTO utenti (email, password_hash, nome, cognome, telefono, informativa_accettata_il, creato_il)
                 VALUES (:email, :hash, :nome, :cognome, :telefono, :informativa, :creato)'
            )->execute([
                'email' => $dati['email'],
                'hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                'nome' => $dati['nome'],
                'cognome' => $dati['cognome'],
                'telefono' => $dati['telefono'] === '' ? null : $dati['telefono'],
                'informativa' => $adesso,
                'creato' => $adesso,
            ]);
            reindirizza('accesso.php?registrato=1');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) !== 1062) { // 1062: valore UNIQUE già presente
                throw $e;
            }
            $errori['email'] = 'Esiste già un account con questa email.';
        }
    }
}

$pagina = 'registrazione';
$titolo = 'Registrazione';
$descrizione = 'Crea il tuo profilo della Locanda di Montagna per prenotare e conservare i tuoi itinerari.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-form" tabindex="-1">
            <h1>Registrati sul sito</h1>
            <form action="registrazione.php" method="post" class="form-accesso">
                <?= campoCsrf() ?>

                <?php if ($errore !== '' || $errori !== []): ?>
                    <p class="form-errore" role="alert"><?= $errore !== '' ? htmlspecialchars($errore) : 'Controlla i campi segnalati.' ?></p>
                <?php endif; ?>
                <div class="form-campo">
                    <label for="nome">Nome</label>
                    <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($dati['nome']) ?>" autocomplete="given-name" maxlength="100" required<?= attributiCampo($errori, 'nome') ?>>
                    <?= erroreCampo($errori, 'nome') ?>

                </div>
                <div class="form-campo">
                    <label for="cognome">Cognome</label>
                    <input type="text" id="cognome" name="cognome" value="<?= htmlspecialchars($dati['cognome']) ?>" autocomplete="family-name" maxlength="100" required<?= attributiCampo($errori, 'cognome') ?>>
                    <?= erroreCampo($errori, 'cognome') ?>

                </div>
                <div class="form-campo">
                    <label for="email-registrazione"><span lang="en">Email</span></label>
                    <input type="email" id="email-registrazione" name="email" value="<?= htmlspecialchars($dati['email']) ?>" autocomplete="email" maxlength="254" required<?= attributiCampo($errori, 'email') ?>>
                    <?= erroreCampo($errori, 'email') ?>

                </div>
                <div class="form-campo">
                    <label for="telefono">Telefono (facoltativo)</label>
                    <input type="tel" id="telefono" name="telefono" value="<?= htmlspecialchars($dati['telefono']) ?>" autocomplete="tel" maxlength="30" pattern="<?= FORMATO_TELEFONO ?>" title="Solo cifre, ad esempio +39 333 123 4567"<?= attributiCampo($errori, 'telefono') ?>>
                    <?= erroreCampo($errori, 'telefono') ?>

                </div>
                <div class="form-campo">
                    <label for="new-password">Password</label>
                    <input type="password" id="new-password" name="password" autocomplete="new-password" minlength="<?= PASSWORD_MINIMA ?>" maxlength="<?= PASSWORD_BYTE_MASSIMI ?>" required<?= attributiCampo($errori, 'password', 'nota-password') ?>>
                    <p class="form-nota" id="nota-password">Almeno <?= PASSWORD_MINIMA ?> caratteri.</p>
                    <?= erroreCampo($errori, 'password') ?>

                </div>
                <div class="form-campo">
                    <label for="confirm-password">Conferma password</label>
                    <input type="password" id="confirm-password" name="conferma" autocomplete="new-password" maxlength="<?= PASSWORD_BYTE_MASSIMI ?>" required<?= attributiCampo($errori, 'conferma') ?>>
                    <?= erroreCampo($errori, 'conferma') ?>

                </div>
                <div class="form-scelta">
                    <input type="checkbox" id="informativa" name="informativa" value="1" required<?= $informativa ? ' checked' : '' ?><?= attributiCampo($errori, 'informativa') ?>>
                    <label for="informativa">Ho letto l'<a href="privacy.php">informativa sulla privacy</a></label>
                    <?= erroreCampo($errori, 'informativa') ?>

                </div>
                <button type="submit" class="btn-accento">Registrati</button>
            </form>
            <p>Hai già un account? <a href="accesso.php">Accedi</a></p>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
