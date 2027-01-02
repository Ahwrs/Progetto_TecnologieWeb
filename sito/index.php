<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

// Schede di «Scopri la nostra locanda»: la chiave è il nome della pagina e della foto
$schede = [
    'camere' => ['Camere', '<span lang="en">Comfort</span> e <span lang="en">relax</span> in ambienti caldi e accoglienti, con vista sulle montagne.', 'Scopri le camere'],
    'ristorante' => ['Ristorante', 'Piatti genuini e prodotti del territorio, per un\'esperienza di gusto autentica.', 'Prenota un tavolo'],
    'attivita' => ['Attività', 'Escursioni, sport e natura a portata di mano, per vivere la montagna ogni giorno.', 'Vedi le attività'],
];

$pagina = 'index';
$titolo = 'Home';
$descrizione = 'Locanda di montagna a Pratello, in Trentino: camere con vista, cucina del territorio e attività nella natura per ogni stagione.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" tabindex="-1">
            <section class="hero-section">
                <div class="hero-content">
                    <p class="eyebrow">Locanda di Montagna</p>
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
                <?php foreach ($schede as $nome => [$titoloScheda, $testo, $link]): ?>
                    <article class="card">
                        <div class="card-text">
                            <h3><?= $titoloScheda ?></h3>
                            <p><?= $testo ?></p>
                            <a href="<?= $nome ?>.php"><?= $link ?></a>
                        </div>
                        <?= immagine("resources/img/$nome.webp", '', '(min-width: 1024px) 36em, 100vw') ?>

                    </article>
                <?php endforeach; ?>
            </section>

            <section id="sezione-pianifica">
                <div class="content">
                    <h2>Itinerari personalizzati</h2>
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
