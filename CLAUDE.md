# Locanda di Montagna

Sito di una locanda (camere, ristorante, attività) per il corso di Tecnologie Web. Contano validità W3C e accessibilità WCAG 2 AA.

Stato al 30/12/2026: pagine in PHP con header e footer comuni, contenuti letti dal database, registrazione, accesso e verifica in due passaggi funzionanti. Prenotazioni, pagamenti e area admin da scrivere: i pulsanti di prenotazione sono disattivati.

## Stack

| Servizio | Indirizzo | Versione |
| --- | --- | --- |
| Web (Apache + PHP) | http://localhost:8080 | PHP 8.4.27, solo `pdo_mysql` |
| phpMyAdmin | http://localhost:8081 | 5.2 |
| MariaDB | `127.0.0.1:3307`, database `locanda` | 11.8.6 |

HTML, CSS e JavaScript senza framework né build. Dal container web il DB è `db:3306`.

## Comandi

- Avvio: `docker compose up -d --build`. Il rebuild serve solo se cambiano `Dockerfile` o `docker/`; `sito/` è montata in sola lettura.
- Reset del DB: `docker compose down -v`, poi l'avvio. **Cancella tutti i dati locali.** L'utente `claude_reader` usato da MCP torna solo se c'è lo script locale `db/init/91_claude_reader.sql`.
- Sintassi PHP: `docker exec locanda-web-1 php -l /var/www/html/php/db.php` (da Git Bash anteporre `MSYS_NO_PATHCONV=1`).
- Errori PHP: `docker compose logs web`. Il visitatore vede solo un messaggio generico.
- CSS: `npx stylelint "sito/css/*.css"` (regole in `.stylelintrc.json`).
- Prove nel browser: `npm ci` la prima volta, poi `npm test` dentro `prove/`, con il sito avviato e `CHIAVE_2FA` in `.env`. Una parte sola: `npm test -- camere`. `INDIRIZZO_SITO` cambia il sito da provare.

## Cartelle

```
sito/                 l'unica cartella visibile dal web
  *.php               pagine, tutte allo stesso livello: index, camere, ristorante, attivita, accesso, registrazione,
                      privacy, accessibilita; sicurezza (da collegati), verifica (secondo passaggio);
                      uscita (solo POST, senza pagina); errore (404 per indirizzi inesistenti o vietati, 500 per i guasti)
  .htaccess           manda gli errori a errore.php
  php/                file inclusi, non raggiungibili dal browser
    avvio.php         errori, intestazioni HTTP, TELEFONO, EMAIL, linkTelefono(), notaPrenotazione(), vociMenu(), risorsa(),
                      immagine(); incluso per primo da ogni pagina
    db.php            configurazione(), db(), transazione()
    moduli.php        campo(), scelta(), opzioni(), campoCsrf(), csrfValido(), attributiCampo(), erroreCampo(), reindirizza()
    utenti.php        sessione, utenteCorrente(), accedi(), esci(), limite ai tentativi
    totp.php          verifica in due passaggi: codici TOTP, codici di recupero, cifratura; si include a parte
    dati.php          letture di camere, attività, menu, news e chiusure; regole sulle date; ORARI_TAVOLO; formati;
                      etichette degli ENUM
    header.php        dal doctype alla breadcrumb; vuole $pagina, $titolo, $descrizione
    footer.php        footer e chiusura della pagina
    config.esempio.php  modello di config.php per il server universitario
  css/mobile-first.css  stili base
  css/desktop.css     solo le differenze da 1024px
  css/stampa.css      stampa; gli altri due valgono solo a schermo
  js/script.js        tema, menu, menu del ristorante, ricerca delle camere, chiusure, QR
  js/qrcode.js        libreria qrcode-generator 1.4.4 (MIT), non modificarla; solo in sicurezza.php
  resources/          icone SVG; img/ (WebP), fonts/ (woff2)
prove/                prove automatiche con Playwright: camere, accesso, due-fattori, pagine; aiuto.js ha le funzioni comuni
db/init/              script eseguiti in ordine a volume vuoto
db/ISTRUZIONI.md      regole di prenotazione, pagamento e rimborso
docker/               apache.conf, php.ini
.github/workflows/    controlli CI
```

- Account per la correzione, obbligatori: `user`/`user` (cliente) e `admin`/`admin`. Sono righe di `utenti`; le regole su email e password valgono solo in registrazione.
- `user` e `admin` non possono attivare la verifica in due passaggi: per provarla registrare un account.
- `CHIAVE_2FA` cifra i segreti dell'app: sta in `.env` (modello `.env.example`) o in `config.php`, mai nel DB. Senza, la verifica non si può attivare; se cambia, restano validi solo i codici di recupero.
- `.env`, `.mcp.json` e `db/init/91_claude_reader.sql` contengono segreti e sono ignorati da Git.

## Database

30 tabelle InnoDB, `utf8mb4_unicode_ci`. Salvo eccezioni la PK è `id BIGINT UNSIGNED AUTO_INCREMENT`. Schema completo in `db/init/01_schema.sql`.

**Utenti**
- `utenti`: `email` UNIQUE, `password_hash`, `nome`, `cognome`, `telefono`, `ruolo` (cliente, admin), `stato` (attivo, sospeso, eliminato)
- `sessioni_utente`, `token_autenticazione`, `codici_otp`, `codici_recupero_utente` → `utenti`
- `tentativi_accesso` (limite ai tentativi), `messaggi_prova` (email simulate)

**Camere**
- `tipologie_camera`: `nome`, `esposizione` (sud, est, ovest), `numero_ospiti` 1-4, `superficie_mq`, `prezzo_base`, `attiva`
- `camere` → `tipologie_camera`; `numero` UNIQUE
- `foto_tipologie` (copertina = `ordine` più basso), `prezzi_speciali` (PK `tipologia_id`, `notte`) → `tipologie_camera`
- `servizi` (PK `nome`); `tipologia_servizi` collega al massimo due servizi per tipologia
- `blocchi_camera` → `camere`
- `soggiorni` → `utenti`, `camere`: `codice` UNIQUE, `arrivo`, `partenza`, `ospiti`, `totale`, `stato` (in_attesa_pagamento, confermato, annullato, scaduto), `scade_il`

**Attività**
- `attivita`: `tipo` (a_piedi, bici, moto, neve, sapori_locali), `livello_impegno` (basso, medio, alto), `durata_minuti`, `prezzo_persona`
- `attivita_stagioni` (PK `attivita_id`, `stagione`: primavera, estate, autunno, inverno) → `attivita`
- `partenze` → `attivita`: `inizio`, `fine`, `posti_totali`, `posti_occupati`, `stato` (programmata, annullata)
- `bozza_attivita` (PK `utente_id`, `attivita_id`): itinerario non ancora prenotato
- `prenotazioni_attivita` → `soggiorni`, `partenze`: `partecipanti`, `prezzo_unitario`, `stato` (in_attesa_pagamento, confermata, annullata, scaduta), `scade_il`

**Pagamenti**
- `pagamenti` → `soggiorni`: `importo`, `metodo`, `stato` (in_attesa, riuscito, fallito, da_verificare), `chiave_idempotenza` UNIQUE
- `pagamento_attivita` collega `pagamenti` e `prenotazioni_attivita`
- `rimborsi` → `pagamenti`, con FK doppia verso `pagamento_attivita`

**Ristorante, news, sistema**
- `turni`: UNIQUE (`data`, `servizio`: pranzo, cena), `coperti_massimi`, `coperti_occupati`
- `prenotazioni_tavolo` → `utenti`, `turni`: `utente_id` oppure `nome`, `cognome`, `telefono` dell'ospite senza account; `persone`, `ora_arrivo`, `stato` (confermata, annullata)
- `tavolo_soggiorno` collega `prenotazioni_tavolo` e `soggiorni`
- `voci_menu`: `categoria` (antipasti, primi, secondi, contorni, dolci, bevande), `prezzo`, `stagionale`, `disponibile`
- `notizie`: `slug` UNIQUE, `tipo` (news, evento, chiusura), `data_dal`, `data_al`, `pubblicata`
- `storico_stati` (log senza FK sull'oggetto), `versioni_schema`

Gli orari salvati sono in ora italiana. Il server MCP li mostra convertiti in UTC: usare `CAST(colonna AS CHAR)`.

## Convenzioni

### Generali
- Italiano per nomi di dominio, commenti e testi. Indentazione di 4 spazi.
- Tabelle e colonne in `snake_case`. I `value` dei form che corrispondono a un ENUM usano esattamente il valore dell'ENUM.
- Camere, attività, menu e news si leggono dal DB, non si scrivono nell'HTML.

### PHP
- `declare(strict_types=1);` in testa, tipi su parametri e valori di ritorno, array `[]`.
- Prima la logica, poi l'HTML. Nei template `foreach (...): ... endforeach;`.
- Ogni pagina inizia con `require __DIR__ . '/php/avvio.php';`, che carica anche `db.php`, `moduli.php` e `utenti.php`; `dati.php` si include a parte. Avvisi e notice diventano eccezioni.
- Ogni file nuovo in `sito/` è pubblico; i file da includere vanno in `sito/php/`. Nessuno script, stile o font esterno: la CSP li blocca, come gli attributi `style`.
- Query con dati variabili solo con prepared statement. Non ripetere lo stesso segnaposto in una query: con `EMULATE_PREPARES=false` dà errore HY093. Usare `:a1`, `:a2`.
- Scritture multiple in `transazione(fn (PDO $pdo) => ...)`, mai annidata.
- Output sempre con `htmlspecialchars()`; numeri con cast.
- Ogni POST: `campoCsrf()` nel modulo e `csrfValido()` prima di agire, validazione lato server, `reindirizza()` dopo il successo.
- Errori accanto ai campi con `attributiCampo()` ed `erroreCampo()`. I messaggi usati in più pagine sono costanti: `ERRORE_CSRF`, `ERRORE_TENTATIVI`, `ERRORE_CODICE`.
- Voci dei `<select>` con `opzioni()`. Schede ripetute: un array e un `foreach`.
- Utente collegato solo da `utenteCorrente()`, che rilegge ruolo e stato dal DB. La sessione si apre solo dove serve: chi visita e basta non riceve cookie.
- Date e limiti di prenotazione solo da `erroriDate()`, `ultimaData()`, `NOTTI_MASSIME` e `ORARI_TAVOLO`. Con date mancanti o sbagliate si mostra il catalogo, ma le camere non si possono scegliere.
- Chi non è collegato va al login con `ritorno`; chi è collegato ma non ha i permessi riceve `errore.php` (`require` ed `exit`).
- Password con `password_hash` e `password_verify`; login solo tramite `accedi()`, che rigenera la sessione. Prima di verificare una password o un codice chiamare `nuovoTentativo()`.
- Ruolo admin e proprietario della risorsa verificati lato server a ogni richiesta.
- Disponibilità, pagamenti e rimborsi: seguire `db/ISTRUZIONI.md`.

### HTML
- Un pulsante che apre un menu sta subito prima del menu, con `aria-expanded` e un'etichetta che non cambia.
- `lang="it"`; parole straniere in `<span lang="en">`.
- `alt=""` per le immagini decorative; `aria-current="page"` sulla voce di menu corrente, senza link.
- Dati brevi (durata, difficoltà, ingredienti) con un'etichetta in `.sr-only`. Le unità abbreviate vanno in `aria-hidden="true"`, con accanto la forma estesa in `.sr-only`.
- In una scheda il titolo viene prima di tipo e data; l'ordine a schermo si cambia con `order` nel CSS.
- Ogni campo ha `label`, `name` e, dove serve, `autocomplete`, `required` e un `maxlength` coerente con la colonna.
- Percorsi relativi senza `/` iniziale: il sito può stare in una sottocartella. Solo `errore.php` usa `<base>`, perché risponde a qualsiasi indirizzo.
- Campi telefono: `type="tel"` con `pattern="<?= FORMATO_TELEFONO ?>"`.
- CSS e script si collegano con `risorsa()`, che aggiunge la data di modifica: senza, il browser può usare la copia vecchia.
- Immagini con `immagine()`; le versioni ridotte si chiamano `nome-480.webp` e `nome-800.webp`.
- In `camere.php` i campi della ricerca stanno in due sezioni e si collegano al form con l'attributo `form`. Con JavaScript la ricerca parte da sola: `setupCamere()` richiede la pagina e copia i risultati, `seguiDate()` si occupa dei due campi data. Se la data si scrive da tastiera parte solo all'uscita dal campo o con Invio, così lo screen reader non legge gli errori a ogni cifra. Il pulsante «Aggiorna» serve solo senza JavaScript: lo nasconde la classe `.js`, ma resta nell'HTML perché un form senza pulsante di invio non passa pa11y.
- Senza date valide i radio delle camere sono `disabled`, e il CSS rende la scheda semitrasparente. Le schede sono tutte alte uguali (`grid-auto-rows: 1fr`) e mostrano il prezzo base per notte; il totale sta solo nel riepilogo.
- Un messaggio compare in un solo posto: il motivo di un errore accanto al campo, l'esito sopra l'elenco.
- Icone SVG con `<use href="resources/file.svg#id">` e il `viewBox` sul tag `<svg>`.
- Una pagina nuova va aggiunta anche a `PAGINE` in `controlli.yml`. Quelle riservate (`sicurezza`, `verifica`) il validatore e pa11y non le vedono: validarle a mano dopo l'accesso.

### CSS
- Mobile-first con un solo breakpoint a 1024px, applicato con `media` sul `<link>`. Unica eccezione: lo skip link cambia posto a 1700px.
- Classi in kebab-case. Colori, font e raggi solo tramite variabili (`--color-*`, `--font-size-*`, `--font-family-*`, `--radius`).
- Temi con `data-theme="dark|light"` su `<html>`; ogni colore va definito e controllato in entrambi.
- Rispettare sezioni numerate e ordine delle proprietà descritti in testa ai file.
- Ciò che funziona solo con JavaScript si mostra o si nasconde con la classe `.js`, che `script.js` aggiunge subito a `<html>`.
- `scroll-padding-top` di `html` deve restare maggiore dell'altezza dell'header, altrimenti copre i titoli raggiunti con un'ancora.
- `box-sizing: border-box` ovunque: larghezze e altezze comprendono padding e bordo.
- I puntini tra le voci di `.meta` li aggiunge il CSS e spariscono a fine riga: non scriverli nell'HTML. Le stagioni sono una voce sola, separate da virgole.
- Pulsanti con sfondo accento: classe `.btn-accento`, più una regola per ciò che cambia. Un campo con l'etichetta sul bordo va aggiunto ai gruppi comuni nella sezione 3, per l'etichetta e per il campo; un pulsante tondo a quello dei pulsanti tondi.
- Velatura e ombra dei testi sulle foto: `--hero-velatura` e `--hero-ombra-testo`.
- Le regole di `#itinerario` senza riscontro nelle pagine servono alle prenotazioni: non toglierle.

### Prove
- Date sempre relative a oggi con `tra()`, mai fisse: scadrebbero.
- Account solo con `datiAccount()`: finiscono in `@prova-locale.it` e `pulizia.js` li cancella. `user` e `admin` non si modificano.
- Un comportamento nuovo o corretto ha la sua prova. I numeri attesi (18 camere, 6 attività) dipendono da `db/init/`.

### JavaScript
- Vanilla, `const`/`let`, camelCase, apici singoli, punto e virgola.
- Una funzione `setupX()` per componente, con uscita anticipata se l'elemento non c'è. Si chiamano tutte dall'unico `DOMContentLoaded`, in fondo al file.
- `js/script.js` va nel `<head>` senza `defer`, per applicare il tema prima del disegno della pagina.
- Testo inserito con `textContent`, non `innerHTML`. Le funzioni essenziali devono restare usabili senza JavaScript.
