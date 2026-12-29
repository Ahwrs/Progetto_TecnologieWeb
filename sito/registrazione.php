<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

$pagina = 'registrazione';
$titolo = 'Registrazione';
$descrizione = 'Crea il tuo profilo della Locanda di Montagna per prenotare e conservare i tuoi itinerari.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-form" tabindex="-1">
            <h1>Registrati sul sito</h1>
            <form action="registrazione.php" method="post" class="form-accesso">
                <!-- da mostrare (senza hidden) solo dopo una registrazione fallita -->
                <p class="form-errore" hidden>Le password non coincidono</p>
                <div class="form-campo">
                    <label for="email-registrazione"><span lang="en">Email</span></label>
                    <input type="email" id="email-registrazione" name="email" autocomplete="email" maxlength="255" required>
                </div>
                <div class="form-campo">
                    <label for="new-password">Password</label>
                    <input type="password" id="new-password" name="new-password" autocomplete="new-password" required>
                </div>
                <div class="form-campo">
                    <label for="confirm-password">Conferma password</label>
                    <input type="password" id="confirm-password" name="confirm-password" autocomplete="new-password" required>
                </div>
                <button type="submit">Registrati</button>
            </form>
            <p>Hai già un account? <a href="accesso.php">Accedi</a></p>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
