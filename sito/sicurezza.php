<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';
require __DIR__ . '/php/totp.php';

$utente = utenteCorrente();
if ($utente === null) {
    reindirizza('accesso.php?ritorno=sicurezza');
}

$id = (int) $utente['id'];
$attiva = $utente['metodo_due_fattori'] === 'app';
$condiviso = in_array($utente['email'], ACCOUNT_CONDIVISI, true);
$chiave = chiaveCifratura();
$attivabile = !$attiva && !$condiviso && $chiave !== null;

// Il segreto proposto resta in sessione finché un codice non lo conferma
if ($attivabile) {
    $_SESSION['segreto_proposto'] ??= random_bytes(20);
}

$errori = [];
$errore = '';

if (inviato()) {
    $azione = campo($_POST, 'azione');
    $codice = campo($_POST, 'codice');

    if (!csrfValido()) {
        $errore = 'La pagina era aperta da troppo tempo. Riprova.';
    } elseif ($azione === 'attiva' && $attivabile) {
        $segreto = $_SESSION['segreto_proposto'];
        $passo = passoDelCodice($segreto, preg_replace('/\s+/', '', $codice), time());
        if ($passo === null) {
            $errori['codice'] = 'Codice non corretto. Controlla che l\'ora del telefono sia giusta e usa il codice che vedi adesso.';
        } else {
            $codici = attivaDueFattori($id, $segreto, $passo, $chiave);
            unset($_SESSION['segreto_proposto']);
            if ($codici !== null) {
                $_SESSION['codici_da_mostrare'] = $codici;
            }
            reindirizza('sicurezza.php');
        }
    } elseif ($azione === 'disattiva' && $attiva) {
        $tentativo = nuovoTentativo($utente['email'], 'due_fattori');
        if ($tentativo === null) {
            $errore = 'Troppi tentativi. Riprova tra ' . MINUTI_BLOCCO . ' minuti.';
        } elseif (verificaCredenziali($utente['email'], campoPassword($_POST, 'password')) === null) {
            // prima la password, così un errore qui non consuma un codice di recupero
            $errori['password'] = 'Password non corretta.';
        } elseif (!secondoFattoreValido($id, $codice)) {
            $errori['codice'] = 'Codice non corretto o già usato.';
        } else {
            tentativoRiuscito($tentativo);
            disattivaDueFattori($id);
            reindirizza('sicurezza.php?disattivata=1');
        }
    } else {
        // per esempio un modulo inviato due volte: si mostra lo stato attuale
        reindirizza('sicurezza.php');
    }
}

// I codici di recupero si vedono una volta sola
$codiciNuovi = $_SESSION['codici_da_mostrare'] ?? [];
unset($_SESSION['codici_da_mostrare']);

$pagina = 'sicurezza';
$titolo = 'Sicurezza';
$descrizione = 'Attiva o disattiva la verifica in due passaggi del tuo profilo.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-form" tabindex="-1">
            <h1>Verifica in due passaggi</h1>
            <?php if ($codiciNuovi !== []): ?>
                <section class="form-accesso" aria-labelledby="titolo-codici">
                    <p role="status">La verifica è attiva.</p>
                    <h2 id="titolo-codici">Salva i codici di recupero</h2>
                    <p>Servono per entrare se perdi il telefono. Ognuno vale una volta sola e <strong>non li mostreremo più</strong>: stampali o scrivili in un posto sicuro.</p>
                    <ul class="codici-recupero">
                        <?php foreach ($codiciNuovi as $codice): ?>
                            <li><code><?= implode('-', str_split($codice, 4)) ?></code></li>
                        <?php endforeach; ?>
                    </ul>
                    <p><a href="sicurezza.php">Li ho salvati</a></p>
                </section>
            <?php elseif ($attiva): ?>
                <form action="sicurezza.php" method="post" class="form-accesso">
                    <?= campoCsrf() ?>

                    <input type="hidden" name="azione" value="disattiva">
                    <p>La verifica è <strong>attiva</strong>: a ogni accesso serve anche un codice dell'app. Codici di recupero rimasti: <?= codiciRecuperoRimasti($id) ?>.</p>
                    <p>Per avere codici nuovi, o per cambiare telefono, disattivala e attivala di nuovo.</p>
                    <?php if ($errore !== ''): ?>
                        <p class="form-errore" role="alert"><?= htmlspecialchars($errore) ?></p>
                    <?php endif; ?>
                    <div class="form-campo">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" autocomplete="current-password" required<?= attributiCampo($errori, 'password') ?>>
                        <?= erroreCampo($errori, 'password') ?>

                    </div>
                    <div class="form-campo">
                        <label for="codice">Codice dell'app o di recupero</label>
                        <input type="text" id="codice" name="codice" autocomplete="one-time-code" maxlength="20" required<?= attributiCampo($errori, 'codice') ?>>
                        <?= erroreCampo($errori, 'codice') ?>

                    </div>
                    <button type="submit" class="btn-accento">Disattiva</button>
                </form>
            <?php elseif ($attivabile): ?>
                <form action="sicurezza.php" method="post" class="form-accesso">
                    <?= campoCsrf() ?>

                    <input type="hidden" name="azione" value="attiva">
                    <?php if (campo($_GET, 'disattivata') === '1'): ?>
                        <p role="status">La verifica è stata disattivata.</p>
                    <?php endif; ?>
                    <p>Oltre alla password chiederemo un codice che cambia ogni <?= TOTP_SECONDI ?> secondi. Ti serve un'app di autenticazione, ad esempio Aegis o Google Authenticator.</p>
                    <?php if ($errore !== ''): ?>
                        <p class="form-errore" role="alert"><?= htmlspecialchars($errore) ?></p>
                    <?php endif; ?>
                    <h2>1. Aggiungi l'account all'app</h2>
                    <div id="qr-totp" data-indirizzo="<?= htmlspecialchars(indirizzoTotp($_SESSION['segreto_proposto'], $utente['email'])) ?>" hidden></div>
                    <p>Inquadra il codice QR, se lo vedi, oppure scrivi questa chiave nell'app:</p>
                    <p class="chiave-totp"><code><?= implode(' ', str_split(base32($_SESSION['segreto_proposto']), 4)) ?></code></p>
                    <h2>2. Conferma</h2>
                    <div class="form-campo">
                        <label for="codice">Codice dell'app</label>
                        <input type="text" id="codice" name="codice" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required<?= attributiCampo($errori, 'codice', 'nota-codice') ?>>
                        <p class="form-nota" id="nota-codice">Le <?= TOTP_CIFRE ?> cifre che vedi ora nell'app.</p>
                        <?= erroreCampo($errori, 'codice') ?>

                    </div>
                    <button type="submit" class="btn-accento">Attiva</button>
                    <script src="<?= risorsa('js/qrcode.js') ?>"></script>
                </form>
            <?php elseif ($condiviso): ?>
                <div class="form-accesso">
                    <p>Questo account è condiviso tra più persone, quindi la verifica in due passaggi non si può attivare. Per provarla <strong>registra un nuovo account</strong>.</p>
                </div>
            <?php else: ?>
                <div class="form-accesso">
                    <p>In questo momento la verifica in due passaggi non è disponibile.</p>
                </div>
            <?php endif; ?>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
