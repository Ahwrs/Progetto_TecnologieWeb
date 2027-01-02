<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';
require __DIR__ . '/php/dati.php';

$menu = menuRistorante();
$notizie = notizie();
$chiusure = giorniChiusura();

$pagina = 'ristorante';
$titolo = 'Ristorante';
$descrizione = 'Il menu e le news del ristorante della Locanda di Montagna, con prodotti della valle e ricette di famiglia. Prenota un tavolo.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="ristorante" tabindex="-1">
            <!-- Presentazione -->
            <section class="hero-section" id="intro-ristorante">
                <div class="hero-content">
                    <p class="eyebrow">Ristorante</p>
                    <h1>Il sapore della montagna,<br><span>a tavola</span></h1>
                    <p class="hero-desc">
                        La nostra cucina racconta il territorio: ingredienti stagionali,
                        ricette di famiglia e prodotti di malghe e produttori locali,
                        serviti in una sala calda e accogliente.
                    </p>
                    <p class="hero-tagline">Un tavolo ti aspetta: prenotalo e lasciati conquistare dai nostri sapori!</p>
                </div>
            </section>

            <!-- Menu ristorante -->
            <section id="menu-ristorante" aria-labelledby="titolo-menu">
                <div id="menu-intro">
                    <h2 id="titolo-menu">Il nostro menu</h2>
                    <p>Un menu che cambia con le stagioni, preparato con ciò che produciamo e con ciò che offre la valle.</p>
                </div>

                <nav class="menu-nav" aria-label="Categorie del menu">
                    <ul>
                        <?php foreach (array_keys($menu) as $i => $categoria): ?>
                            <li><a href="#<?= $categoria ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><?= CATEGORIE_MENU[$categoria] ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <div class="menu-slider">
                    <!-- Freccia precedente -->
                    <button type="button" class="menu-freccia menu-prev" aria-label="Categoria precedente">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="15 5 8 12 15 19"></polyline>
                        </svg>
                    </button>
                    <!-- Freccia successivo -->
                    <button type="button" class="menu-freccia menu-next" aria-label="Categoria successiva">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="9 5 16 12 9 19"></polyline>
                        </svg>
                    </button>
                    <!-- Varie sezioni del menu -->
                    <div class="menu-categorie">
                        <?php foreach ($menu as $categoria => $voci): ?>
                            <section class="categoria<?= $categoria === array_key_first($menu) ? ' attiva' : '' ?>" id="<?= $categoria ?>">
                                <h3><?= CATEGORIE_MENU[$categoria] ?></h3>
                                <ul>
                                    <?php foreach ($voci as $voce): ?>
                                        <li>
                                            <p class="piatto"><span class="nome-piatto"><?= htmlspecialchars($voce['nome']) ?></span><span class="prezzo">€ <?= numeroPrezzo($voce['prezzo']) ?></span></p>
                                            <?php if ($voce['descrizione'] !== null): ?>
                                                <?php if ($categoria !== 'bevande'): ?>
                                                    <p class="descrizione"><span class="sr-only">Ingredienti: </span><?= htmlspecialchars($voce['descrizione']) ?></p>
                                                <?php elseif (str_ends_with($voce['descrizione'], ' cl')): ?>
                                                    <p class="descrizione"><span class="sr-only"><?= htmlspecialchars(substr($voce['descrizione'], 0, -2)) ?>centilitri</span><span aria-hidden="true"><?= htmlspecialchars($voce['descrizione']) ?></span></p>
                                                <?php else: ?>
                                                    <p class="descrizione"><?= htmlspecialchars($voce['descrizione']) ?></p>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </section>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Riquadro sotto il menu -->
                <p class="menu-note">Per allergie o intolleranze, chiedi al nostro personale.</p>

                <!-- News -->
                <aside id="news-section" aria-labelledby="titolo-news">
                    <h2 id="titolo-news">News</h2>
                    <p>Eventi, serate a tema e novità dalla nostra azienda agricola.</p>

                    <?php if ($notizie === []): ?>
                        <p>Nessuna novità in programma.</p>
                    <?php else: ?>
                        <div class="news-lista" tabindex="0" role="region" aria-labelledby="titolo-news">
                            <?php foreach ($notizie as $n): ?>
                                <article class="news-item">
                                    <h3><?= htmlspecialchars($n['titolo']) ?></h3>
                                    <?php if ($n['data_dal'] !== null): ?>
                                        <p class="news-date">
                                            <time datetime="<?= $n['data_dal'] ?>"><?= dataItaliana(new DateTimeImmutable($n['data_dal'])) ?></time>
                                            <?php if ($n['data_al'] !== null && $n['data_al'] !== $n['data_dal']): ?>
                                                – <time datetime="<?= $n['data_al'] ?>"><?= dataItaliana(new DateTimeImmutable($n['data_al'])) ?></time>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                    <p><?= htmlspecialchars($n['testo']) ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </aside>
            </section>

            <!-- Prenotazione -->
            <section id="prenotazione" aria-labelledby="titolo-prenotazione">
                <div class="content">
                    <p class="pre-title">Prenotazione</p>
                    <h2 id="titolo-prenotazione">Prenota il tuo tavolo</h2>
                    <p class="description">Scegli giorno, orario e numero di persone. Non serve un account.</p>
                    <form action="ristorante.php" method="post">
                        <fieldset>
                            <legend>La tua prenotazione</legend>
                            <div class="campo">
                                <label for="data">Data</label>
                                <input type="date" id="data" name="data" min="<?= date('Y-m-d') ?>" max="<?= ultimaData()->format('Y-m-d') ?>" data-chiusure="<?= implode(' ', $chiusure) ?>" required aria-describedby="hint-data">
                                <p class="hint" id="hint-data">Ad esempio: <?= date('d/m/Y', strtotime('+7 days')) ?></p>
                                <p class="form-errore" id="avviso-chiusura" role="status"></p>
                            </div>
                            <div class="campo">
                                <label for="persone">Numero di persone</label>
                                <input type="number" id="persone" name="persone" min="1" max="12" inputmode="numeric" required aria-describedby="hint-persone">
                                <p class="hint" id="hint-persone">Per gruppi di più di 12 persone, chiamaci.</p>
                            </div>
                            <div class="campo">
                                <label for="ora_arrivo">Ora di arrivo</label>
                                <select id="ora_arrivo" name="ora_arrivo" required>
                                    <option value="" selected disabled hidden>Scegli un orario</option>
                                    <?php foreach (ORARI_TAVOLO as $servizio => $orari): ?>
                                        <optgroup label="<?= ucfirst($servizio) ?>">
                                            <?php foreach ($orari as $ora): ?>
                                                <option value="<?= $ora ?>"><?= $ora ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend>I tuoi dati</legend>
                            <div class="campo campo-nome">
                                <label for="nome">Nome</label>
                                <input type="text" id="nome" name="nome" maxlength="100" aria-describedby="hint-nome" required autocomplete="given-name">
                                <p class="hint" id="hint-nome">Ad esempio: Mario</p>
                            </div>
                            <div class="campo campo-cognome">
                                <label for="cognome">Cognome</label>
                                <input type="text" id="cognome" name="cognome" maxlength="100" aria-describedby="hint-cognome" required autocomplete="family-name">
                                <p class="hint" id="hint-cognome">Ad esempio: Rossi</p>
                            </div>
                            <div class="campo campo-telefono">
                                <label for="telefono">Telefono</label>
                                <input type="tel" id="telefono" name="telefono" maxlength="30" pattern="<?= FORMATO_TELEFONO ?>" title="Solo cifre, ad esempio +39 333 123 4567" aria-describedby="hint-telefono" required autocomplete="tel">
                                <p class="hint" id="hint-telefono">Ad esempio +39 333 123 4567</p>
                            </div>
                            <div class="campo campo-largo">
                                <label for="note">Richieste particolari <span class="optional-field">(Opzionale)</span></label>
                                <textarea id="note" name="note" rows="4" cols="40" maxlength="400" aria-describedby="hint-note"></textarea>
                                <p class="hint" id="hint-note">Ad esempio allergie, intolleranze o seggiolone.</p>
                            </div>
                        </fieldset>
                        <button type="submit" class="btn-accento" aria-describedby="nota-tavolo" disabled>Prenota il tavolo</button>
                        <p class="hint" id="nota-tavolo">La prenotazione online non è ancora attiva. Per prenotare chiama il <a href="tel:<?= TELEFONO ?>"><?= TELEFONO ?></a>.</p>
                    </form>
                </div>
                <?= immagine('resources/img/ristorante.webp', '', '(min-width: 1024px) 30vw, 100vw') ?>
            </section>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
