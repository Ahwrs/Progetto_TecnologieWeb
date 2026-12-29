<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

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

                    <form class="filtri" action="attivita.php" method="get" aria-label="Filtra le attività">
                        <div class="field">
                            <label for="filtro-tipo">Tipo</label>
                            <select id="filtro-tipo" name="tipo">
                                <option value="" selected>Tutti</option>
                                <option value="piedi">A piedi</option>
                                <option value="bici">In bici</option>
                                <option value="moto">In moto</option>
                                <option value="neve">Sulla neve</option>
                                <option value="sapori">Sapori locali</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="filtro-difficolta">Difficoltà</label>
                            <select id="filtro-difficolta" name="difficolta">
                                <option value="" selected>Tutte</option>
                                <option value="facile">Facile</option>
                                <option value="media">Media</option>
                                <option value="difficile">Difficile</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="filtro-stagione">Stagione</label>
                            <select id="filtro-stagione" name="stagione">
                                <option value="" selected>Tutto l'anno</option>
                                <option value="primavera">Primavera</option>
                                <option value="estate">Estate</option>
                                <option value="autunno">Autunno</option>
                                <option value="inverno">Inverno</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-attivita">Applica filtri</button>
                    </form>

                    <p class="risultati" aria-live="polite">6 attività trovate</p>

                    <ul class="attivita-grid">
                        <li>
                            <article class="card">
                                <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 26em, 100vw') ?>
                                <div class="card-text">
                                    <p class="tipo"><svg class="icona-attivita" aria-hidden="true"><use href="#i-piedi"></use></svg> A piedi</p>
                                    <h3>Sentiero dei Larici</h3>
                                    <p>Un anello tra i boschi con vista sulle cime, ideale per chi inizia.</p>
                                    <ul class="meta">
                                        <li>3 ore</li>
                                        <li>Facile</li>
                                        <li>350 m di dislivello</li>
                                        <li>Estate · Autunno</li>
                                    </ul>
                                    <p class="posti">12 posti disponibili</p>
                                    <form method="post" action="itinerario-azione.php">
                                        <!-- PHP: campo nascosto con il token CSRF -->
                                        <input type="hidden" name="attivita" value="1">
                                        <button type="submit" name="azione" value="rimuovi" class="btn-attivita" aria-pressed="true">Nell'itinerario</button>
                                    </form>
                                </div>
                            </article>
                        </li>
                        <li>
                            <article class="card">
                                <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 26em, 100vw') ?>
                                <div class="card-text">
                                    <p class="tipo"><svg class="icona-attivita" aria-hidden="true"><use href="#i-bici"></use></svg> In bici</p>
                                    <h3>Anello in MTB in Val Prutello</h3>
                                    <p>Sterrati e single track con rifornimento in malga a metà percorso.</p>
                                    <ul class="meta">
                                        <li>4 ore</li>
                                        <li>Media</li>
                                        <li>700 m di dislivello</li>
                                        <li>Primavera · Estate</li>
                                    </ul>
                                    <p class="posti">8 posti disponibili</p>
                                    <form method="post" action="itinerario-azione.php">
                                        <!-- PHP: campo nascosto con il token CSRF -->
                                        <input type="hidden" name="attivita" value="2">
                                        <button type="submit" name="azione" value="aggiungi" class="btn-attivita" aria-pressed="false">Aggiungi all'itinerario</button>
                                    </form>
                                </div>
                            </article>
                        </li>
                        <li>
                            <article class="card">
                                <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 26em, 100vw') ?>
                                <div class="card-text">
                                    <p class="tipo"><svg class="icona-attivita" aria-hidden="true"><use href="#i-moto"></use></svg> In moto</p>
                                    <h3>Tour dei passi alpini</h3>
                                    <p>Tornanti panoramici e soste fotografiche lungo i passi più belli.</p>
                                    <ul class="meta">
                                        <li>5 ore</li>
                                        <li>Media</li>
                                        <li>90 km</li>
                                        <li>Estate</li>
                                    </ul>
                                    <p class="posti">6 posti disponibili</p>
                                    <form method="post" action="itinerario-azione.php">
                                        <!-- PHP: campo nascosto con il token CSRF -->
                                        <input type="hidden" name="attivita" value="3">
                                        <button type="submit" name="azione" value="aggiungi" class="btn-attivita" aria-pressed="false">Aggiungi all'itinerario</button>
                                    </form>
                                </div>
                            </article>
                        </li>
                        <li>
                            <article class="card">
                                <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 26em, 100vw') ?>
                                <div class="card-text">
                                    <p class="tipo"><svg class="icona-attivita" aria-hidden="true"><use href="#i-neve"></use></svg> Sulla neve</p>
                                    <h3>Ciaspolata all'alba</h3>
                                    <p>Si parte prima del sole per vedere le cime accendersi, con tè caldo finale.</p>
                                    <ul class="meta">
                                        <li>2 ore 30</li>
                                        <li>Facile</li>
                                        <li>150 m di dislivello</li>
                                        <li>Inverno</li>
                                    </ul>
                                    <p class="posti">10 posti disponibili</p>
                                    <form method="post" action="itinerario-azione.php">
                                        <!-- PHP: campo nascosto con il token CSRF -->
                                        <input type="hidden" name="attivita" value="4">
                                        <button type="submit" name="azione" value="aggiungi" class="btn-attivita" aria-pressed="false">Aggiungi all'itinerario</button>
                                    </form>
                                </div>
                            </article>
                        </li>
                        <li>
                            <article class="card">
                                <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 26em, 100vw') ?>
                                <div class="card-text">
                                    <p class="tipo"><svg class="icona-attivita" aria-hidden="true"><use href="#i-sapori"></use></svg> Sapori locali</p>
                                    <h3>Degustazione in malga</h3>
                                    <p>Formaggi, salumi e vini del territorio, raccontati da chi li produce.</p>
                                    <ul class="meta">
                                        <li>2 ore</li>
                                        <li>Facile</li>
                                        <li>Tutto l'anno</li>
                                    </ul>
                                    <p class="posti">Ultimi 3 posti</p>
                                    <form method="post" action="itinerario-azione.php">
                                        <!-- PHP: campo nascosto con il token CSRF -->
                                        <input type="hidden" name="attivita" value="5">
                                        <button type="submit" name="azione" value="rimuovi" class="btn-attivita" aria-pressed="true">Nell'itinerario</button>
                                    </form>
                                </div>
                            </article>
                        </li>
                        <li>
                            <article class="card">
                                <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 26em, 100vw') ?>
                                <div class="card-text">
                                    <p class="tipo"><svg class="icona-attivita" aria-hidden="true"><use href="#i-piedi"></use></svg> A piedi</p>
                                    <h3>Trekking al lago alpino</h3>
                                    <p>Una giornata intera fino al lago, per escursionisti allenati.</p>
                                    <ul class="meta">
                                        <li>6 ore</li>
                                        <li>Difficile</li>
                                        <li>950 m di dislivello</li>
                                        <li>Estate</li>
                                    </ul>
                                    <p class="posti">9 posti disponibili</p>
                                    <form method="post" action="itinerario-azione.php">
                                        <!-- PHP: campo nascosto con il token CSRF -->
                                        <input type="hidden" name="attivita" value="6">
                                        <button type="submit" name="azione" value="aggiungi" class="btn-attivita" aria-pressed="false">Aggiungi all'itinerario</button>
                                    </form>
                                </div>
                            </article>
                        </li>
                    </ul>
                </section>

                <!-- Itinerario: PHP sceglie quale dei 4 stati mostrare (vedi stati-itinerario/) -->
                <section id="itinerario" aria-labelledby="itinerario-title">
                    <form class="riquadro" method="post" action="itinerario-azione.php">
                        <!-- PHP: campo nascosto con il token CSRF -->
                        <h2 id="itinerario-title">Il tuo itinerario</h2>
                        <p class="stato"><span class="badge-stato">Bozza</span> <!-- PHP: numero --> 2 attività salvate</p>
                        <ol class="tappe">
                            <!-- PHP: un <li> per ogni voce della bozza -->
                            <li>
                                <span class="tappa-nome"><svg class="icona-attivita" aria-hidden="true"><use href="#i-piedi"></use></svg> Sentiero dei Larici</span>
                                <button type="submit" name="rimuovi" value="1" class="btn-rimuovi" aria-label="Rimuovi Sentiero dei Larici">Rimuovi</button>
                                <span class="durata">3 ore</span>
                            </li>
                            <li>
                                <span class="tappa-nome"><svg class="icona-attivita" aria-hidden="true"><use href="#i-sapori"></use></svg> Degustazione in malga</span>
                                <button type="submit" name="rimuovi" value="5" class="btn-rimuovi" aria-label="Rimuovi Degustazione in malga">Rimuovi</button>
                                <span class="durata">2 ore</span>
                            </li>
                        </ol>
                        <div class="avviso" role="note">
                            <p><strong>Non hai ancora effettuato l'accesso.</strong> Accedi per conservare l'itinerario e ritrovarlo da qualsiasi dispositivo.</p>
                        </div>
                        <a class="btn-attivita" href="accesso.php">Accedi</a>
                        <a class="btn-attivita btn-secondario" href="registrazione.php">Registrati</a>
                        <p class="nota">I posti non sono riservati: la disponibilità viene verificata quando confermi.</p>
                    </form>
                </section>
            </div>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
