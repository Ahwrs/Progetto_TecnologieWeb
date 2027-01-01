<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';
require __DIR__ . '/php/dati.php';

// Ricerca: luce, date e ospiti arrivano dall'indirizzo e sono tutti facoltativi
$luce = scelta(campo($_GET, 'luce'), LUCI);
$ospiti = in_array(campo($_GET, 'ospiti'), ['1', '2', '3', '4'], true) ? (int) campo($_GET, 'ospiti') : 2;
$arrivoCampo = campo($_GET, 'arrivo');
$partenzaCampo = campo($_GET, 'partenza');

$errori = erroriDate($arrivoCampo, $partenzaCampo);
$conDate = $errori === [] && $arrivoCampo !== '';
$arrivo = $conDate ? dataDaCampo($arrivoCampo) : null;
$partenza = $conDate ? dataDaCampo($partenzaCampo) : null;
$notti = $conDate ? $arrivo->diff($partenza)->days : 0;

// Con date sbagliate non si sa che cosa è libero: nessuna camera
$tipologie = $errori === [] ? tipologieCamera($luce, $ospiti, $arrivo, $partenza) : [];
$trovate = count($tipologie);
$filtrata = $luce !== null || $ospiti !== 2 || $arrivoCampo !== '' || $partenzaCampo !== '';

if ($errori !== []) {
    $esito = 'Nessuna camera da mostrare: controlla le date.'; // il motivo è accanto al campo
} elseif ($trovate === 0) {
    $esito = 'Nessuna camera libera con queste scelte. Prova con altre date o un\'altra luce.';
} elseif ($conDate) {
    $esito = $trovate === 1 ? '1 tipo di camera libero' : "$trovate tipi di camera liberi";
} else {
    $esito = ($trovate === 1 ? '1 tipo di camera.' : "$trovate tipi di camera.") . ' Scegli le date per vedere le camere libere e prenotare.';
}

// Limiti dei calendari: la partenza dipende dall'arrivo, script.js li aggiorna quando cambia
$minPartenza = ($arrivo ?? new DateTimeImmutable('today'))->modify('+1 day');
$maxPartenza = ($arrivo ?? ultimaData())->modify('+' . NOTTI_MASSIME . ' days');

$pagina = 'camere';
$titolo = 'Camere';
$descrizione = 'Le camere della Locanda di Montagna: scegli la luce che preferisci, le date e il numero di ospiti.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" tabindex="-1">
            <!-- Sezione Hero -->
            <section class="hero-section">
                <div class="hero-content">
                    <p class="eyebrow">LE CAMERE</p>
                    <h1>Dormire con la<br><span>vista giusta</span></h1>
                    <p class="hero-desc">
                        Ogni camera della locanda è pensata per farti sentire a casa: ambienti caldi e accoglienti, con vista sulle montagne.
                        Cambiano la luce e il panorama: scegli quella che racconta meglio il tuo soggiorno.
                    </p>
                    <p class="hero-tagline">Goditi una vista mozzafiato!</p>
                </div>
            </section>

            <!-- I campi della ricerca stanno in due sezioni e si collegano qui con l'attributo form -->
            <!-- novalidate: gli errori sulle date li spiega il server, accanto ai campi -->
            <form id="ricerca-camere" action="camere.php#sezione-prenota" method="get" novalidate></form>

            <!-- Sezione "Scegli la luce che preferisci" -->
            <section id="sezione-luci">
                <h2>Scegli la luce che preferisci</h2>
                <p>Ogni camera ha la sua esposizione, quindi cambia il momento in cui il sole entra dalla finestra.</p>
                <fieldset>
                    <legend id="exposure" class="sr-only">Seleziona l'esposizione preferita</legend>
                    <article class="card">
                        <input type="radio" name="luce" value="est" form="ricerca-camere"<?= $luce === 'est' ? ' checked' : '' ?> aria-labelledby="sunrise">
                        <div class="card-text">
                            <svg class="sun-icon" viewBox="0 0 1230 220" aria-hidden="true">
                                <use href="resources/sunrise.svg#icona-alba"></use>
                            </svg>
                            <h3 id="sunrise">Alba sulle cime</h3>
                            <p>Il sole entra presto: ideale per chi si sveglia con la montagna.</p>
                        </div>
                        <?= immagine('resources/img/alba.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                    </article>
                    <article class="card">
                        <input type="radio" name="luce" value="sud" form="ricerca-camere"<?= $luce === 'sud' ? ' checked' : '' ?> aria-labelledby="midday">
                        <div class="card-text">
                            <svg class="sun-icon" viewBox="0 0 1230 220" aria-hidden="true">
                                <use href="resources/noon.svg#icona-mezzogiorno"></use>
                            </svg>
                            <h3 id="midday">Luce tutto il giorno</h3>
                            <p>Camera luminosa, anche nelle giornate corte d'inverno.</p>
                        </div>
                        <?= immagine('resources/img/mezzogiorno.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                    </article>
                    <article class="card">
                        <input type="radio" name="luce" value="ovest" form="ricerca-camere"<?= $luce === 'ovest' ? ' checked' : '' ?> aria-labelledby="sunset">
                        <div class="card-text">
                            <svg class="sun-icon" viewBox="0 0 1230 220" aria-hidden="true">
                                <use href="resources/sunset.svg#icona-tramonto"></use>
                            </svg>
                            <h3 id="sunset">Tramonto sui monti</h3>
                            <p>La luce arriva la sera, con i colori più caldi della giornata.</p>
                        </div>
                        <?= immagine('resources/img/tramonto.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                    </article>
                </fieldset>
            </section>

            <!-- Sezione Prenotazione -->
            <section id="sezione-prenota" aria-labelledby="booking-title">
                <h2 id="booking-title">Scegli date e camera</h2>
                <p>Tre passaggi: le date, la camera, il riepilogo.</p>

                <div class="fieldsets">
                    <!-- Step 1: Date e ospiti -->
                    <fieldset>
                        <legend>Date e ospiti</legend>
                        <div class="date-inputs">
                            <div class="field">
                                <label for="arrivo">Arrivo</label>
                                <input type="date" id="arrivo" name="arrivo" form="ricerca-camere" min="<?= date('Y-m-d') ?>" max="<?= ultimaData()->format('Y-m-d') ?>" value="<?= htmlspecialchars($arrivoCampo) ?>"<?= attributiCampo($errori, 'arrivo') ?>>
                                <?= erroreCampo($errori, 'arrivo') ?>

                            </div>
                            <div class="field">
                                <label for="partenza">Partenza</label>
                                <input type="date" id="partenza" name="partenza" form="ricerca-camere" min="<?= $minPartenza->format('Y-m-d') ?>" max="<?= $maxPartenza->format('Y-m-d') ?>" data-notti-massime="<?= NOTTI_MASSIME ?>" value="<?= htmlspecialchars($partenzaCampo) ?>"<?= attributiCampo($errori, 'partenza') ?>>
                                <?= erroreCampo($errori, 'partenza') ?>

                            </div>
                            <div class="field">
                                <label for="ospiti">Ospiti</label>
                                <select id="ospiti" name="ospiti" form="ricerca-camere">
                                    <?php foreach ([1, 2, 3, 4] as $numero): ?>
                                        <option value="<?= $numero ?>"<?= $numero === $ospiti ? ' selected' : '' ?>><?= $numero === 1 ? '1 ospite' : "$numero ospiti" ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <!-- nascosto con JavaScript: la ricerca parte da sola, vedere script.js -->
                        <button type="submit" class="btn-accento" id="aggiorna-disponibilita" form="ricerca-camere">Aggiorna</button>
                        <p class="avviso-ricerca" id="avviso-ricerca" role="status"></p>
                    </fieldset>

                    <!-- Step 2: Scelta della camera -->
                    <fieldset class="rooms">
                        <legend>Camera</legend>
                        <p class="esito-ricerca" role="status"><?= htmlspecialchars($esito) ?><?php if ($filtrata): ?> <a href="camere.php#sezione-prenota">Togli i filtri</a><?php endif; ?></p>
                        <div id="room-list">
                            <?php foreach ($tipologie as $t):
                                $id = (int) $t['id'];
                                $prezzo = '€ ' . numeroPrezzo($t['prezzo_base']) . ' a notte';
                                $totale = $t['totale'] === null ? null : '€ ' . numeroPrezzo($t['totale']);
                                ?>
                                <article class="room-card">
                                    <?php if ($conDate): ?>
                                        <input type="radio" name="tipologia" id="camera-<?= $id ?>" value="<?= $id ?>" aria-describedby="desc-camera-<?= $id ?>" data-camera="<?= htmlspecialchars($t['nome'] . ', ' . $t['esposizione']) ?>"<?= $totale === null ? '' : ' data-totale="' . htmlspecialchars($totale) . '"' ?>>
                                    <?php endif; ?>
                                    <div class="card">
                                        <?= immagine($t['foto'] ?? 'resources/img/camere.webp', '', '(min-width: 1024px) 16em, 90vw') ?>

                                        <div class="card-text">
                                            <h3><?= $conDate ? "<label for=\"camera-$id\">" . htmlspecialchars($t['nome']) . '</label>' : htmlspecialchars($t['nome']) ?></h3>
                                            <div id="desc-camera-<?= $id ?>">
                                                <?php $mq = numeroPrezzo($t['superficie_mq']); ?>
                                                <ul class="meta">
                                                    <li><span class="sr-only">Luce: </span><?= LUCI[$t['esposizione']] ?></li>
                                                    <li><span class="sr-only">Esposizione: </span><?= htmlspecialchars($t['esposizione']) ?></li>
                                                    <li><span class="sr-only">Capienza: </span>Fino a <?= (int) $t['numero_ospiti'] ?> ospiti</li>
                                                    <li><span class="sr-only">Superficie: <?= $mq ?> metri quadrati</span><span aria-hidden="true"><?= $mq ?> m²</span></li>
                                                    <?php if ($t['servizi'] !== null): ?>
                                                        <li><span class="sr-only">Servizi: <?= htmlspecialchars(str_replace(' · ', ', ', $t['servizi'])) ?></span><span aria-hidden="true"><?= htmlspecialchars($t['servizi']) ?></span></li>
                                                    <?php endif; ?>
                                                </ul>
                                                <p><span class="sr-only">Prezzo: </span><?= $totale === null ? $prezzo : "$totale per " . ($notti === 1 ? '1 notte' : "$notti notti") ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </div>

                <!-- Step 3: Riepilogo e prenotazione -->
                <div id="summary" class="card" aria-live="polite">
                    <h3>La tua prenotazione</h3>
                    <ul class="summary-elenco">
                        <li><span>Camera<span class="sr-only">:</span></span> <span id="summary-camera">-</span></li>
                        <li><span>Arrivo<span class="sr-only">:</span></span> <span id="summary-arrivo"><?= $conDate ? dataItaliana($arrivo) : '-' ?></span></li>
                        <li><span>Partenza<span class="sr-only">:</span></span> <span id="summary-partenza"><?= $conDate ? dataItaliana($partenza) : '-' ?></span></li>
                        <li><span>Notti<span class="sr-only">:</span></span> <span id="summary-notti"><?= $conDate ? $notti : '-' ?></span></li>
                        <li><span>Ospiti<span class="sr-only">:</span></span> <span id="summary-ospiti"><?= $ospiti ?></span></li>
                        <li><span>Totale<span class="sr-only">:</span></span> <span id="summary-totale">-</span></li>
                    </ul>
                    <button type="button" class="btn-accento" id="prenota-button" aria-describedby="nota-prenotazione" disabled>Prenota la camera</button>
                    <p id="nota-prenotazione">La prenotazione online non è ancora attiva. Per prenotare chiama il <a href="tel:<?= TELEFONO ?>"><?= TELEFONO ?></a>.</p>
                </div>
            </section>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
