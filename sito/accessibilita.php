<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

$pagina = 'accessibilita';
$titolo = 'Accessibilità';
$descrizione = 'Come è stato reso accessibile il sito della Locanda di Montagna, i limiti noti e come segnalare un problema.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-testo" tabindex="-1">
            <h1>Accessibilità</h1>
            <p>Vogliamo che il sito si possa usare con qualsiasi dispositivo, da tastiera e con le tecnologie assistive. Il riferimento sono le linee guida <abbr title="Web Content Accessibility Guidelines" lang="en">WCAG</abbr> 2, livello AA.</p>

            <h2>Che cosa abbiamo fatto</h2>
            <ul>
                <li>Un collegamento all'inizio di ogni pagina porta subito al contenuto.</li>
                <li>Menu, ricerche e moduli funzionano da tastiera.</li>
                <li>Ogni campo ha un'etichetta, e gli errori sono scritti accanto al campo a cui si riferiscono.</li>
                <li>Durata, difficoltà, ingredienti e altri dati brevi hanno un'etichetta letta dagli <span lang="en">screen reader</span>.</li>
                <li>I colori hanno un contrasto sufficiente sia nel tema scuro sia in quello chiaro.</li>
                <li>Le pagine si adattano allo schermo e al testo ingrandito.</li>
                <li>La ricerca delle camere, i filtri delle attività e il menu del ristorante funzionano anche senza JavaScript.</li>
            </ul>

            <h2>Limiti noti</h2>
            <ul>
                <li>Senza JavaScript non si può cambiare tema e i menu a comparsa non ci sono: gli stessi collegamenti si trovano in fondo a ogni pagina.</li>
                <li>Le foto di camere e attività sono di esempio, uguali per tutte, e non aggiungono informazioni al testo.</li>
                <li>Finché non scegli le date le camere non si possono selezionare e sono semitrasparenti: il contrasto dei loro testi è ridotto.</li>
                <li>La prenotazione online non è ancora attiva: si può prenotare solo per telefono.</li>
            </ul>

            <h2>Segnala un problema</h2>
            <p>Se qualcosa non funziona scrivi a <a href="mailto:info@lalocanda.it">info@lalocanda.it</a>, indicando la pagina e il dispositivo che stai usando.</p>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
