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

$tipologie = tipologieCamera($luce, $ospiti, $arrivo, $partenza);
$trovate = count($tipologie);
$filtrata = $_GET !== [];

if ($errori !== []) {
    $esito = 'Controlla le date: per ora vedi tutte le camere adatte, anche occupate.';
} elseif ($trovate === 0) {
    $esito = 'Nessuna camera libera con queste scelte. Prova con altre date o un\'altra luce.';
} elseif ($conDate) {
    $esito = $trovate === 1 ? '1 tipo di camera libero' : "$trovate tipi di camera liberi";
} else {
    $esito = ($trovate === 1 ? '1 tipo di camera.' : "$trovate tipi di camera.") . ' Scegli le date per vedere quali sono liberi.';
}

// Attributi di un campo data, con il suo eventuale errore
$attributiData = function (string $nome, string $valore) use ($errori): string {
    $html = ' value="' . htmlspecialchars($valore) . '"';
    if (isset($errori[$nome])) {
        $html .= " aria-invalid=\"true\" aria-describedby=\"errore-$nome\"";
    }
    return $html;
};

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
            <form id="ricerca-camere" action="camere.php#sezione-prenota" method="get"></form>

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
                                <input type="date" id="arrivo" name="arrivo" form="ricerca-camere" min="<?= date('Y-m-d') ?>"<?= $attributiData('arrivo', $arrivoCampo) ?>>
                                <?php if (isset($errori['arrivo'])): ?>
                                    <p class="form-errore" id="errore-arrivo"><?= htmlspecialchars($errori['arrivo']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="field">
                                <label for="partenza">Partenza</label>
                                <input type="date" id="partenza" name="partenza" form="ricerca-camere" min="<?= date('Y-m-d', strtotime('tomorrow')) ?>"<?= $attributiData('partenza', $partenzaCampo) ?>>
                                <?php if (isset($errori['partenza'])): ?>
                                    <p class="form-errore" id="errore-partenza"><?= htmlspecialchars($errori['partenza']) ?></p>
                                <?php endif; ?>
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
                        <button type="submit" id="aggiorna-disponibilita" form="ricerca-camere">Aggiorna</button>
                    </fieldset>

                    <!-- Step 2: Scelta della camera -->
                    <fieldset class="rooms">
                        <legend>Camera</legend>
                        <p class="esito-ricerca"><?= htmlspecialchars($esito) ?><?php if ($filtrata): ?> <a href="camere.php#sezione-prenota">Togli i filtri</a><?php endif; ?></p>
                        <div id="room-list">
                            <?php foreach ($tipologie as $t):
                                $id = (int) $t['id'];
                                $prezzo = '€ ' . numeroPrezzo($t['prezzo_base']) . ' a notte';
                                $totale = $t['totale'] === null ? null : '€ ' . numeroPrezzo($t['totale']);
                                ?>
                                <article class="room-card">
                                    <input type="radio" name="tipologia" id="camera-<?= $id ?>" value="<?= $id ?>" aria-describedby="desc-camera-<?= $id ?>" data-camera="<?= htmlspecialchars($t['nome'] . ', ' . $t['esposizione']) ?>"<?= $totale === null ? '' : ' data-totale="' . htmlspecialchars($totale) . '"' ?>>
                                    <div class="card">
                                        <?= immagine($t['foto'] ?? 'resources/img/camere.webp', '', '(min-width: 1024px) 16em, 90vw') ?>

                                        <div class="card-text">
                                            <h3><label for="camera-<?= $id ?>"><?= htmlspecialchars($t['nome']) ?></label></h3>
                                            <div id="desc-camera-<?= $id ?>">
                                                <p><?= htmlspecialchars(LUCI[$t['esposizione']] . ' · ' . $t['esposizione']) ?></p>
                                                <p>Fino a <?= (int) $t['numero_ospiti'] ?> ospiti · <?= numeroPrezzo($t['superficie_mq']) ?> m² · <?= htmlspecialchars((string) $t['servizi']) ?></p>
                                                <p><?= $totale === null ? $prezzo : "$totale per " . ($notti === 1 ? '1 notte' : "$notti notti") ?></p>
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
                    <dl>
                        <dt>Camera</dt>
                        <dd id="summary-camera">-</dd>
                        <dt>Arrivo</dt>
                        <dd id="summary-arrivo"><?= $conDate ? dataItaliana($arrivo) : '-' ?></dd>
                        <dt>Partenza</dt>
                        <dd id="summary-partenza"><?= $conDate ? dataItaliana($partenza) : '-' ?></dd>
                        <dt>Notti</dt>
                        <dd id="summary-notti"><?= $conDate ? $notti : '-' ?></dd>
                        <dt>Ospiti</dt>
                        <dd id="summary-ospiti"><?= $ospiti ?></dd>
                        <dt>Totale</dt>
                        <dd id="summary-totale">-</dd>
                    </dl>
                    <button type="button" id="prenota-button" aria-describedby="nota-prenotazione" disabled>Prenota la camera</button>
                    <p id="nota-prenotazione">La prenotazione online non è ancora attiva. Per prenotare chiama il <a href="tel:<?= TELEFONO ?>"><?= TELEFONO ?></a>.</p>
                </div>
            </section>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
