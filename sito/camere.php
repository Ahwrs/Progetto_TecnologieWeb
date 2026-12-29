<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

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

            <!-- Sezione "Scegli la luce che preferisci" -->
            <section id="sezione-luci">
                <h2>Scegli la luce che preferisci</h2>
                <p>Ogni camera ha la sua esposizione, quindi cambia il momento in cui il sole entra dalla finestra.</p>
                <fieldset>
                    <legend id="exposure" class="sr-only">Seleziona l'esposizione preferita</legend>
                    <article class="card">
                        <input type="radio" name="light-preference" value="est" aria-labelledby="sunrise">
                        <div class="card-text">
                            <svg class="sun-icon" aria-hidden="true">
                                <use href="resources/sunrise.svg"></use>
                            </svg>
                            <h3 id="sunrise">Alba sulle cime</h3>
                            <p>Il sole entra presto: ideale per chi si sveglia con la montagna.</p>
                        </div>
                        <?= immagine('resources/img/alba.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                    </article>
                    <article class="card">
                        <input type="radio" name="light-preference" value="sud" aria-labelledby="midday">
                        <div class="card-text">
                            <svg class="sun-icon" aria-hidden="true">
                                <use href="resources/noon.svg"></use>
                            </svg>
                            <h3 id="midday">Luce tutto il giorno</h3>
                            <p>Camera luminosa, anche nelle giornate corte d'inverno.</p>
                        </div>
                        <?= immagine('resources/img/mezzogiorno.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                    </article>
                    <article class="card">
                        <input type="radio" name="light-preference" value="ovest" aria-labelledby="sunset">
                        <div class="card-text">
                            <svg class="sun-icon" aria-hidden="true">
                                <use href="resources/sunset.svg"></use>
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
                                <input type="date" id="arrivo" name="arrivo" required>
                            </div>
                            <div class="field">
                                <label for="partenza">Partenza</label>
                                <input type="date" id="partenza" name="partenza" required>
                            </div>
                            <div class="field">
                                <label for="ospiti">Ospiti</label>
                                <select id="ospiti" name="ospiti">
                                    <option value="1">1 ospite</option>
                                    <option value="2" selected>2 ospiti</option>
                                    <option value="3">3 ospiti</option>
                                    <option value="4">4 ospiti</option>
                                </select>
                            </div>
                        </div>
                        <button type="button" id="aggiorna-disponibilita">Aggiorna</button>
                        <div id="disponibilita-message" aria-live="polite" class="sr-only"></div>
                    </fieldset>

                    <!-- Step 2: Scelta della camera -->
                    <fieldset class="rooms">
                        <legend>Camera</legend>
                        <div id="room-list" aria-live="polite">
                            <article class="room-card">
                                <input type="radio" name="camera" id="camera-doppia-comfort" value="doppia-comfort" aria-describedby="desc-doppia-comfort">
                                <div class="card">
                                    <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                                    <div class="card-text">
                                        <span><label for="camera-doppia-comfort">Doppia Comfort</label></span>
                                        <div id="desc-doppia-comfort">
                                            <p>Vista sulla valle · sud</p>
                                            <p>2 ospiti · 20 m² · Bagno privato · Balcone</p>
                                            <p>€ [prezzo] a notte</p>
                                        </div>
                                    </div>
                                </div>
                            </article>
                            <article class="room-card">
                                <input type="radio" name="camera" id="camera-doppia-vista-cime" value="doppia-vista-cime" aria-describedby="desc-doppia-vista-cime">
                                <div class="card">
                                    <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                                    <div class="card-text">
                                        <span><label for="camera-doppia-vista-cime">Doppia Vista Cime</label></span>
                                        <div id="desc-doppia-vista-cime">
                                            <p>Cime innevate · est</p>
                                            <p>2 ospiti · 24 m² · Balcone · Camino</p>
                                            <p>€ [prezzo] a notte</p>
                                        </div>
                                    </div>
                                </div>
                            </article>
                            <article class="room-card">
                                <input type="radio" name="camera" id="camera-famiglia" value="camera-famiglia" aria-describedby="desc-camera-famiglia">
                                <div class="card">
                                    <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                                    <div class="card-text">
                                        <span><label for="camera-famiglia">Camera Famiglia</label></span>
                                        <div id="desc-camera-famiglia">
                                            <p>Vista sul bosco · sud</p>
                                            <p>Fino a 4 ospiti · 32 m² · Due ambienti</p>
                                            <p>€ [prezzo] a notte</p>
                                        </div>
                                    </div>
                                </div>
                            </article>
                            <article class="room-card">
                                <input type="radio" name="camera" id="camera-suite" value="suite" aria-describedby="desc-suite">
                                <div class="card">
                                    <?= immagine('resources/img/camere.webp', '', '(min-width: 1024px) 36em, 100vw') ?>
                                    <div class="card-text">
                                        <span><label for="camera-suite">Suite della Locanda</label></span>
                                        <div id="desc-suite">
                                            <p>Tramonto sulle cime · ovest</p>
                                            <p>2-3 ospiti · 40 m² · Camino · Vasca</p>
                                            <p>€ [prezzo] a notte</p>
                                        </div>
                                    </div>
                                </div>
                            </article>

                        </div>
                        <div id="room-availability-message" aria-live="polite" class="sr-only"></div>
                    </fieldset>
                </div>

                <!-- Step 3: Riepilogo e prenotazione -->
                <div id="summary" class="card" aria-live="polite">
                    <h3>La tua prenotazione</h3>
                    <dl>
                        <dt>Camera</dt>
                        <dd id="summary-camera">-</dd>
                        <dt>Arrivo</dt>
                        <dd id="summary-arrivo">-</dd>
                        <dt>Partenza</dt>
                        <dd id="summary-partenza">-</dd>
                        <dt>Notti</dt>
                        <dd id="summary-notti">-</dd>
                        <dt>Ospiti</dt>
                        <dd id="summary-ospiti">-</dd>
                        <dt>Totale</dt>
                        <dd id="summary-totale">€ [totale]</dd>
                    </dl>
                    <fieldset>
                        <legend>Titolare della prenotazione</legend>
                        <div class="field">
                            <label for="nome">Nome</label>
                            <input type="text" id="nome" name="nome" required>
                        </div>
                        <div class="field">
                            <label for="cognome">Cognome</label>
                            <input type="text" id="cognome" name="cognome" required>
                        </div>
                    </fieldset>
                    <button type="submit" id="prenota-button">Prenota la camera</button>
                    <p>Accedi per completare. Cancellazione gratuita secondo le condizioni.</p>
                </div>
            </section>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
