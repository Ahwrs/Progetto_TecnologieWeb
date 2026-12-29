<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

$pagina = 'accesso';
$titolo = 'Accesso';
$descrizione = 'Accedi al tuo profilo della Locanda di Montagna per gestire le tue prenotazioni e i tuoi itinerari.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-form" tabindex="-1">
            <h1>Accedi al tuo profilo</h1>
            <form action="accesso.php" method="post" class="form-accesso">
                <!-- da mostrare (senza hidden) solo dopo un accesso fallito -->
                <p class="form-errore" hidden>Email o password non corretti</p>
                <div class="form-campo">
                    <label for="email-accesso"><span lang="en">Email</span></label>
                    <input type="text" id="email-accesso" name="email" inputmode="email" autocomplete="username" autocapitalize="none" maxlength="255" required>
                </div>
                <div class="form-campo">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button type="submit">Accedi</button>
            </form>
            <p>Non hai un account? <a href="registrazione.php">Registrati</a></p>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
