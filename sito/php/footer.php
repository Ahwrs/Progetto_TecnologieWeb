<?php
declare(strict_types=1);

// Fine di ogni pagina, da dopo </main>. Usa le variabili definite in header.php.
?>

        <footer>
            <div class="sez-logo">
                <span class="logo-icona logo-footer" aria-hidden="true"></span>
            </div>

            <span>La Locanda di Montagna</span>

            <div class="nav-footer">
                <nav aria-label="Menù di navigazione del footer">
                    <h2>Navigazione</h2>
                    <ul>
                        <?= vociMenu($menuPrincipale, $pagina, 'current-footer') ?>
                    </ul>
                </nav>
                <?php if ($menuUtente !== []): ?>
                <nav aria-label="Menù dell'area personale">
                    <h2>Area personale</h2>
                    <ul>
                        <?= vociMenu($menuUtente, $pagina, 'current-footer') ?>
                        <?php if ($utente !== null): ?>
                            <li><?= pulsanteUscita() ?></li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>

                <section id="contatti" aria-label="Contatti">
                    <h2>Contatti</h2>
                    <address>
                        <p>Via della Montagna, 12</p>
                        <p>Pratello (TN)</p>
                        <p><a href="tel:<?= TELEFONO ?>">Tel: <?= TELEFONO ?></a></p>
                        <p><a href="mailto:info@lalocanda.it"><span lang="en">Email</span>: info@lalocanda.it</a></p>
                    </address>
                </section>
            </div>

            <div class="disclaimers">
                <p>© <?= date('Y') ?> La Locanda di Montagna - Tutti i diritti riservati</p>
                <nav aria-label="Informazioni sul sito">
                    <ul>
                        <?= vociMenu(['privacy' => '<span lang="en">Privacy</span>', 'accessibilita' => 'Accessibilità'], $pagina, 'current-footer') ?>
                    </ul>
                </nav>
            </div>
        </footer>
    </body>
</html>
