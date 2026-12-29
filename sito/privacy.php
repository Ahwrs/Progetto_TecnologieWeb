<?php
declare(strict_types=1);
require __DIR__ . '/php/avvio.php';

$pagina = 'privacy';
$titolo = 'Privacy';
$descrizione = 'Quali dati raccoglie il sito della Locanda di Montagna, perché, per quanto tempo e quali cookie usa.';
require __DIR__ . '/php/header.php';
?>
        <main id="contenuto" class="pagina-testo" tabindex="-1">
            <h1>Privacy e <span lang="en">cookie</span></h1>
            <p>Questo sito è un progetto didattico per il corso di Tecnologie Web. La locanda e i suoi recapiti sono inventati: per provarlo ti consigliamo di non usare dati personali reali.</p>

            <h2>Dati che raccogliamo</h2>
            <ul>
                <li><strong>Account:</strong> nome, cognome, email e, se lo inserisci, telefono. Servono a riconoscerti e a gestire le prenotazioni.</li>
                <li><strong>Password:</strong> non la conserviamo in chiaro, ma solo in una forma da cui non si può risalire all'originale.</li>
                <li><strong>Verifica in due passaggi:</strong> solo se la attivi, la chiave condivisa con la tua app, cifrata, e i codici di recupero, in una forma da cui non si può risalire all'originale. Si cancellano quando la disattivi.</li>
                <li><strong>Tentativi di accesso:</strong> email inserita, indirizzo IP e ora. Servono a bloccare chi prova a indovinare password e codici, e si cancellano al primo accesso al sito dopo 24 ore.</li>
            </ul>
            <p>Si può visitare il sito senza account e senza lasciare dati. Non li cediamo ad altri e non usiamo servizi esterni di statistica o pubblicità.</p>

            <h2 id="cookie"><span lang="en">Cookie</span></h2>
            <p>Usiamo un solo <span lang="en">cookie</span> tecnico, chiamato <code>locanda</code>. Si crea quando apri le pagine di accesso o registrazione, serve a riconoscerti mentre navighi e si cancella alla chiusura del <span lang="en">browser</span>. Non richiede consenso.</p>
            <p>La scelta tra tema chiaro e scuro resta salvata solo nel tuo <span lang="en">browser</span>.</p>

            <h2>I tuoi diritti</h2>
            <p>Puoi chiedere di vedere, correggere o cancellare i tuoi dati scrivendo a <a href="mailto:info@lalocanda.it">info@lalocanda.it</a>.</p>
        </main>
<?php require __DIR__ . '/php/footer.php'; ?>
