<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';
require __DIR__ . '/php/dati.php';

// Filtri facoltativi, ricevuti dall'indirizzo
$tipo = scelta(campo($_GET, 'tipo'), TIPI_ATTIVITA);
$impegno = scelta(campo($_GET, 'impegno'), LIVELLI_IMPEGNO);
$stagione = scelta(campo($_GET, 'stagione'), STAGIONI);

$elenco = attivita($tipo, $impegno, $stagione);
$trovate = count($elenco);

// Icona di ogni tipo: file, id del disegno e area visibile
$icone = [
    'a_piedi' => ['standing.svg#icona-piedi', '0 0 24 24'],
    'bici' => ['bike.svg#icona-bici', '0 0 24 24'],
    'moto' => ['motorcycle.svg#icona-moto', '0 0 512 512'],
    'neve' => ['snow.svg#icona-neve', '0 0 24 24'],
    'sapori_locali' => ['local_dining.svg#icona-sapori', '0 0 24 24'],
];

$pagina = 'attivita';
$titolo = 'Attività';
$descrizione = 'Escursioni a piedi, in bici, in moto e sulla neve, e degustazioni di sapori locali: le attività della Locanda di Montagna.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" tabindex="-1">
            <!-- Sezione Hero -->
            <section class="hero-section">
                <div class="hero-content">
                    <p class="eyebrow">LE ATTIVITÀ</p>
                    <h1>Vivi la montagna<br><span>a modo tuo</span></h1>
                    <p class="hero-desc">
                        A piedi, in bici, in moto o con le ciaspole: scegli le esperienze che ti piacciono e costruisci il tuo itinerario giorno per giorno.
                    </p>
                    <p class="hero-tagline">Un passo alla volta, fino in cima!</p>
                </div>
            </section>

            <div class="attivita-layout">
                <!-- Catalogo -->
                <section id="catalogo" aria-labelledby="catalogo-title">
                    <h2 id="catalogo-title">Scegli le tue attività</h2>
                    <p>Filtra per tipo, difficoltà e stagione, poi aggiungi le esperienze al tuo itinerario.</p>

                    <form class="filtri" action="attivita.php#catalogo" method="get" aria-label="Filtra le attività">
                        <div class="field">
                            <label for="filtro-tipo">Tipo</label>
                            <select id="filtro-tipo" name="tipo">
                                <option value="">Tutti</option>
                                <?php foreach (TIPI_ATTIVITA as $valore => $testo): ?>
                                    <option value="<?= $valore ?>"<?= $valore === $tipo ? ' selected' : '' ?>><?= $testo ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="filtro-difficolta">Difficoltà</label>
                            <select id="filtro-difficolta" name="impegno">
                                <option value="">Tutte</option>
                                <?php foreach (LIVELLI_IMPEGNO as $valore => $testo): ?>
                                    <option value="<?= $valore ?>"<?= $valore === $impegno ? ' selected' : '' ?>><?= $testo ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="filtro-stagione">Stagione</label>
                            <select id="filtro-stagione" name="stagione">
                                <option value="">Tutto l'anno</option>
                                <?php foreach (STAGIONI as $valore => $testo): ?>
                                    <option value="<?= $valore ?>"<?= $valore === $stagione ? ' selected' : '' ?>><?= $testo ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn-accento btn-attivita">Applica filtri</button>
                    </form>

                    <p class="risultati"><?= $trovate === 0 ? 'Nessuna attività con questi filtri' : ($trovate === 1 ? '1 attività trovata' : "$trovate attività trovate") ?></p>

                    <?php if ($trovate > 0): ?>
                        <ul class="attivita-grid" aria-label="Attività disponibili">
                            <?php foreach ($elenco as $a):
                                [$file, $area] = $icone[$a['tipo']];
                                $stagioni = $a['stagioni'] === null ? [] : explode(',', $a['stagioni']);
                                $nomiStagioni = implode(' · ', array_map(fn (string $s): string => STAGIONI[$s], $stagioni));
                                $liberi = (int) $a['posti_liberi'];
                                $km = $a['distanza_km'] === null ? null : rtrim(rtrim(number_format((float) $a['distanza_km'], 2, ',', '.'), '0'), ',');
                                ?>
                                <li>
                                    <article class="card">
                                        <?= immagine($a['url_immagine'] ?? 'resources/img/attivita.webp', '', '(min-width: 1024px) 26em, 100vw') ?>

                                        <div class="card-text">
                                            <h3><?= htmlspecialchars($a['titolo']) ?></h3>
                                            <p class="tipo"><svg class="icona-attivita" viewBox="<?= $area ?>" aria-hidden="true"><use href="resources/<?= $file ?>"></use></svg> <span class="sr-only">Tipo: </span><?= TIPI_ATTIVITA[$a['tipo']] ?></p>
                                            <p><?= htmlspecialchars($a['descrizione']) ?></p>
                                            <ul class="meta">
                                                <li><span class="sr-only">Durata: </span><?= durata((int) $a['durata_minuti']) ?></li>
                                                <li><span class="sr-only">Difficoltà: </span><?= LIVELLI_IMPEGNO[$a['livello_impegno']] ?></li>
                                                <?php if ($km !== null): ?>
                                                    <li><span class="sr-only">Distanza: <?= $km ?> chilometri</span><span aria-hidden="true"><?= $km ?> km</span></li>
                                                <?php endif; ?>
                                                <?php if ($a['dislivello_m'] !== null): ?>
                                                    <li><span class="sr-only">Dislivello: <?= (int) $a['dislivello_m'] ?> metri</span><span aria-hidden="true"><?= (int) $a['dislivello_m'] ?> m di dislivello</span></li>
                                                <?php endif; ?>
                                                <?php $periodo = count($stagioni) === count(STAGIONI) ? 'Tutto l\'anno' : $nomiStagioni; ?>
                                                <li><span class="sr-only">Stagione: <?= str_replace(' · ', ', ', $periodo) ?></span><span aria-hidden="true"><?= $periodo ?></span></li>
                                                <li><span class="sr-only">Prezzo: </span>€ <?= numeroPrezzo($a['prezzo_persona']) ?> a persona</li>
                                            </ul>
                                            <?php if ($a['inizio'] === null): ?>
                                                <p class="posti">Nessuna data in programma</p>
                                            <?php else: $inizio = new DateTimeImmutable($a['inizio']); ?>
                                                <p class="posti">Prossima data: <time datetime="<?= $inizio->format('Y-m-d\TH:i') ?>"><?= dataItaliana($inizio) ?>, ore <?= $inizio->format('H:i') ?></time><span aria-hidden="true">.</span>
                                                    <?= $liberi === 0 ? 'Posti esauriti' : ($liberi === 1 ? '1 posto libero' : "$liberi posti liberi") ?></p>
                                            <?php endif; ?>
                                            <div class="azione">
                                                <button type="button" class="btn-accento btn-attivita" aria-describedby="nota-itinerario" disabled>Aggiungi all'itinerario<span class="sr-only">: <?= htmlspecialchars($a['titolo']) ?></span></button>
                                            </div>
                                        </div>
                                    </article>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <!-- Itinerario: la bozza e la prenotazione non sono ancora attive -->
                <section id="itinerario" aria-labelledby="itinerario-title">
                    <div class="riquadro">
                        <h2 id="itinerario-title">Il tuo itinerario</h2>
                        <p class="descrizione">Per prenotare le attività servono un account e un soggiorno confermato: la data deve cadere nei giorni del soggiorno.</p>
                        <p class="avviso" id="nota-itinerario">La prenotazione online non è ancora attiva. Per prenotare chiama il <a href="tel:<?= TELEFONO ?>"><?= TELEFONO ?></a>.</p>
                        <?php if (utenteCorrente() === null): ?>
                            <a class="btn-accento btn-attivita" href="accesso.php?ritorno=attivita">Accedi</a>
                            <a class="btn-accento btn-attivita btn-secondario" href="registrazione.php">Registrati</a>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
