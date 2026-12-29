<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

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
                        <li><a href="#antipasti" aria-current="true">Antipasti</a></li>
                        <li><a href="#primi">Primi</a></li>
                        <li><a href="#secondi">Secondi</a></li>
                        <li><a href="#contorni">Contorni</a></li>
                        <li><a href="#dolci">Dolci</a></li>
                        <li><a href="#bevande">Bevande</a></li>
                    </ul>
                </nav>

                <div class="menu-slider">
                    <!-- Freccia precedente -->
                    <button type="button" class="menu-freccia menu-prev" aria-label="Categoria precedente">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="15 5 8 12 15 19"></polyline>
                        </svg>
                    </button>
                    <!-- Varie sezioni del menu -->
                    <div class="menu-categorie">
                        <section class="categoria attiva" id="antipasti">
                            <h3>Antipasti</h3>
                            <ul>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Tagliere di salumi e formaggi</span><span class="prezzo">14€</span></p>
                                    <p class="descrizione">Speck, salame, formaggio di malga, miele, pane</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Polenta e funghi</span><span class="prezzo">10€</span></p>
                                    <p class="descrizione">Farina di mais, funghi, burro, prezzemolo</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Carpaccio di manzo</span><span class="prezzo">12€</span></p>
                                    <p class="descrizione">Manzo, rucola, grana, limone, olio d'oliva</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Bruschette miste</span><span class="prezzo">8€</span></p>
                                    <p class="descrizione">Pane, pomodoro, basilico, aglio, olio d'oliva</p>
                                </li>
                            </ul>
                        </section>

                        <section class="categoria" id="primi">
                            <h3>Primi</h3>
                            <ul>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Canederli in brodo</span><span class="prezzo">12€</span></p>
                                    <p class="descrizione">Pane, uova, latte, speck, cipolla, farina, prezzemolo, brodo di manzo</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Tagliatelle ai funghi porcini</span><span class="prezzo">14€</span></p>
                                    <p class="descrizione">Farina, uova, funghi porcini, burro, aglio, prezzemolo</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Gnocchi al ragù</span><span class="prezzo">13€</span></p>
                                    <p class="descrizione">Patate, farina, uova, carne di manzo, pomodoro, carota, sedano, cipolla</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Lasagne al forno</span><span class="prezzo">13€</span></p>
                                    <p class="descrizione">Pasta all'uovo, ragù di manzo, besciamella, grana</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Risotto ai funghi</span><span class="prezzo">14€</span></p>
                                    <p class="descrizione">Riso, funghi, burro, cipolla, brodo vegetale, grana</p>
                                </li>
                            </ul>
                        </section>

                        <section class="categoria" id="secondi">
                            <h3>Secondi</h3>
                            <ul>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Tagliata di manzo</span><span class="prezzo">20€</span></p>
                                    <p class="descrizione">Manzo, rosmarino, sale grosso, olio d'oliva</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Trota alla griglia</span><span class="prezzo">18€</span></p>
                                    <p class="descrizione">Trota, limone, prezzemolo, olio d'oliva, sale</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Cotoletta alla milanese</span><span class="prezzo">16€</span></p>
                                    <p class="descrizione">Vitello, uova, pangrattato, burro</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Costine di maiale al forno</span><span class="prezzo">17€</span></p>
                                    <p class="descrizione">Maiale, rosmarino, aglio, vino bianco</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Spezzatino con polenta</span><span class="prezzo">16€</span></p>
                                    <p class="descrizione">Manzo, cipolla, carota, sedano, vino rosso, farina di mais</p>
                                </li>
                            </ul>
                        </section>

                        <section class="categoria" id="contorni">
                            <h3>Contorni</h3>
                            <ul>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Patate al forno</span><span class="prezzo">5€</span></p>
                                    <p class="descrizione">Patate, rosmarino, sale, olio d'oliva</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Verdure grigliate</span><span class="prezzo">6€</span></p>
                                    <p class="descrizione">Zucchine, peperoni, melanzane, olio d'oliva, sale</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Funghi trifolati</span><span class="prezzo">6€</span></p>
                                    <p class="descrizione">Funghi, aglio, prezzemolo, olio d'oliva</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Insalata mista</span><span class="prezzo">5€</span></p>
                                    <p class="descrizione">Lattuga, pomodoro, carote, olio d'oliva, aceto</p>
                                </li>
                            </ul>
                        </section>

                        <section class="categoria" id="dolci">
                            <h3>Dolci</h3>
                            <ul>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Strudel di mele</span><span class="prezzo">7€</span></p>
                                    <p class="descrizione">Mele, farina, burro, uvetta, pinoli, cannella, zucchero</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Tiramisù</span><span class="prezzo">6€</span></p>
                                    <p class="descrizione">Mascarpone, uova, savoiardi, caffè, zucchero, cacao</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Panna cotta ai frutti di bosco</span><span class="prezzo">6€</span></p>
                                    <p class="descrizione">Panna, latte, zucchero, gelatina, frutti di bosco</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Torta di mele</span><span class="prezzo">6€</span></p>
                                    <p class="descrizione">Mele, farina, uova, burro, zucchero</p>
                                </li>
                            </ul>
                        </section>

                        <section class="categoria" id="bevande">
                            <h3>Bevande</h3>
                            <ul>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Vino rosso</span><span class="prezzo">4€ / 18€</span></p>
                                    <p class="descrizione">Calice / bottiglia</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Vino bianco</span><span class="prezzo">4€ / 18€</span></p>
                                    <p class="descrizione">Calice / bottiglia</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Birra artigianale</span><span class="prezzo">5€</span></p>
                                    <p class="descrizione">33 cl</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Bibite in lattina</span><span class="prezzo">3€</span></p>
                                    <p class="descrizione">33 cl</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Acqua naturale o frizzante</span><span class="prezzo">2€</span></p>
                                    <p class="descrizione">50 cl</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Caffè</span><span class="prezzo">1,50€</span></p>
                                    <p class="descrizione">Espresso</p>
                                </li>
                                <li>
                                    <p class="piatto"><span class="nome-piatto">Grappa</span><span class="prezzo">4€</span></p>
                                    <p class="descrizione">4 cl</p>
                                </li>
                            </ul>
                        </section>
                    </div>
                    <!-- Freccia successivo -->
                    <button type="button" class="menu-freccia menu-next" aria-label="Categoria successiva">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="9 5 16 12 9 19"></polyline>
                        </svg>
                    </button>
                    <p class="sr-only" id="menu-stato" aria-live="polite"></p>
                </div>

                <!-- Riquadro sotto il menu -->
                <p class="menu-note">Per allergie o intolleranze, chiedi al nostro personale.</p>

                <!-- News -->
                <aside id="news-section" aria-labelledby="titolo-news">
                    <h2 id="titolo-news">News</h2>
                    <p>Eventi, serate a tema e novità dalla nostra azienda agricola.</p>

                    <div class="news-lista" tabindex="0" role="region" aria-labelledby="titolo-news">
                        <article class="news-item">
                            <p class="news-date"><time datetime="2026-12-12">12 dicembre 2026</time></p>
                            <h3>Cena d'inverno</h3>
                            <p>Menu di quattro portate con i prodotti della nostra azienda e le ricette della tradizione trentina.</p>
                        </article>

                        <article class="news-item">
                            <p class="news-date"><time datetime="2026-12-20">20 dicembre 2026</time></p>
                            <h3>Mercatino dei prodotti di malga</h3>
                            <p>Formaggi, miele, salumi e confetture della nostra azienda, in vendita in sala dalle 10 alle 17.</p>
                        </article>

                        <article class="news-item">
                            <p class="news-date"><time datetime="2026-12-24">24 dicembre 2026</time></p>
                            <h3>Vigilia di Natale</h3>
                            <p>Menu speciale su prenotazione, fino a esaurimento dei posti.</p>
                        </article>

                        <article class="news-item">
                            <p class="news-date"><time datetime="2026-12-31">31 dicembre 2026</time></p>
                            <h3>Cenone di San Silvestro</h3>
                            <p>Sei portate e brindisi di mezzanotte.</p>
                        </article>
                    </div>
                </aside>
            </section>

            <!-- Prenotazione -->
            <section id="prenotazione" aria-labelledby="titolo-prenotazione">
                <div class="content">
                    <p class="pre-title">Prenotazione</p>
                    <h2 id="titolo-prenotazione">Prenota il tuo tavolo</h2>
                    <p class="description">Scegli giorno, turno e numero di persone. Ti confermeremo la prenotazione il prima possibile.</p>
                    <form action="prenotazioni.php" method="post">
                        <fieldset>
                            <legend>La tua prenotazione</legend>
                            <div class="campo">
                                <label for="data">Data</label>
                                <input type="date" id="data" name="data" required aria-describedby="hint-data">
                                <p class="hint" id="hint-data">Ad esempio: 28/12/2026</p>
                            </div>
                            <div class="campo">
                                <label for="ospiti">Numero di persone</label>
                                <input type="number" id="ospiti" name="ospiti" min="1" max="12" inputmode="numeric" required aria-describedby="hint-ospiti">
                                <p class="hint" id="hint-ospiti">Per gruppi di più di 12 persone, chiamaci.</p>
                            </div>
                            <fieldset class="campo-largo">
                                <legend>Turno</legend>
                                <div class="opzioni">
                                    <label for="pranzo"><input type="radio" id="pranzo" name="turno" value="pranzo" required> Pranzo</label>
                                    <label for="cena"><input type="radio" id="cena" name="turno" value="cena"> Cena</label>
                                </div>
                            </fieldset>
                        </fieldset>
                        <fieldset>
                            <legend>I tuoi dati</legend>
                            <div class="campo campo-nome">
                                <label for="nome">Nome</label>
                                <input type="text" id="nome" name="nome" maxlength="30" aria-describedby="hint-nome" required autocomplete="given-name">
                                <p class="hint" id="hint-nome">Ad esempio: Mario</p>
                            </div>
                            <div class="campo campo-cognome">
                                <label for="cognome">Cognome</label>
                                <input type="text" id="cognome" name="cognome" maxlength="30" aria-describedby="hint-cognome" required autocomplete="family-name">
                                <p class="hint" id="hint-cognome">Ad esempio: Rossi</p>
                            </div>
                            <div class="campo campo-telefono">
                                <label for="telefono">Telefono</label>
                                <input type="tel" id="telefono" name="telefono" maxlength="20" aria-describedby="hint-telefono" required autocomplete="tel">
                                <p class="hint" id="hint-telefono">Ad esempio +39 333 123 4567</p>
                            </div>
                            <div class="campo campo-largo">
                                <label for="richieste">Richieste particolari <span class="optional-field">(Opzionale)</span></label>
                                <textarea id="richieste" name="richieste" rows="4" cols="40" maxlength="300" aria-describedby="hint-richieste"></textarea>
                                <p class="hint" id="hint-richieste">Ad esempio allergie, intolleranze o seggiolone.</p>
                            </div>
                        </fieldset>
                        <button type="submit">Invia la richiesta</button>
                    </form>
                </div>
                <?= immagine('resources/img/ristorante.webp', '', '(min-width: 1024px) 30vw, 100vw') ?>
            </section>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
