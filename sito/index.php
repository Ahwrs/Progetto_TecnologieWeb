<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

$pagina = 'index';
$titolo = 'Home';
$descrizione = 'Locanda di montagna a Pratello, in Trentino: camere con vista, cucina del territorio e attività nella natura per ogni stagione.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" tabindex="-1">
            <section class="hero-section">
                <div class="hero-content">
                    <p class="eyebrow">LOCANDA DI MONTAGNA</p>
                    <h1>La montagna,<br><span>al tuo ritmo</span></h1>
                    <p class="hero-desc">
                        La nostra locanda ti accoglie tra natura, buon cibo e esperienze autentiche.
                        Qui ogni stagione ha il suo fascino, tra panorami mozzafiato, sapori del territorio
                        e attività per vivere la montagna in modo speciale.
                    </p>
                    <p class="hero-tagline"><span lang="en">Relax</span>, natura e tradizione ti aspettano!</p>
                </div>
            </section>

            <section id="sezione-scopri">
                <h2>Scopri la nostra locanda</h2>
                <p>Un luogo speciale, dove ogni dettaglio è pensato per farti sentire a casa.</p>
                <article class="card">
                    <div class="card-text">
                        <h3>Camere</h3>
                        <p><span lang="en">Comfort</span> e <span lang="en">relax</span> in ambienti caldi e accoglienti, con vista sulle montagne.</p>
                        <a href="camere.php">Scopri le camere</a>
                    </div>
                    <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                </article>
                <article class="card">
                    <div class="card-text">
                        <h3>Ristorante</h3>
                        <p>Piatti genuini e prodotti del territorio, per un'esperienza di gusto autentica.</p>
                        <a href="ristorante.php">Prenota un tavolo</a>
                    </div>
                    <?= immagine('resources/img/ristorante.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                </article>
                <article class="card">
                    <div class="card-text">
                        <h3>Attività</h3>
                        <p>Escursioni, sport e natura a portata di mano, per vivere la montagna ogni giorno.</p>
                        <a href="attivita.php">Vedi le attività</a>
                    </div>
                    <?= immagine('resources/img/attivita.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                </article>
            </section>

            <section id="sezione-pianifica">
                <div class="content">
                    <h2>itinerari personalizzati</h2>
                    <p class="sub-title">Pianifica il tuo soggiorno in modo unico</p>
                    <p class="description">Crea la tua esperienza in modo personalizzato, scegliendo tra le attività, le escursioni e i luoghi più suggestivi della nostra zona.</p>
                    <ol>
                        <li><span class="option">Scegli</span> <p>Attività, escursioni, e luoghi che ti ispirano.</p></li>
                        <li><span class="option">Componi</span> <p>Aggiungi camera e tavolo al ristorante al tuo programma.</p></li>
                        <li><span class="option">Ritrova</span> <p>Il tuo itinerario ti aspetta nell'area personale.</p></li>
                    </ol>
                </div>
                <?= immagine('resources/img/bussola.webp', 'Mappa e bussola sul tavolo con vista sulle montagne', '(min-width: 1024px) 30vw, 100vw') ?>
            </section>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
