# Locanda di Montagna

Sito di una locanda (camere, ristorante, attività) per il corso di Tecnologie Web. Contano validità W3C e accessibilità WCAG 2 AA.

Stato al 29/12/2026: frontend statico, database pronto, backend da scrivere.

## Stack

| Servizio | Indirizzo | Versione |
| --- | --- | --- |
| Web (Apache + PHP) | http://localhost:8080 | PHP 8.4.27, solo `pdo_mysql` |
| phpMyAdmin | http://localhost:8081 | 5.2 |
| MariaDB | `127.0.0.1:3307`, database `locanda` | 11.8.6 |

HTML, CSS e JavaScript senza framework né build. Dal container web il DB è `db:3306`.

## Comandi

- Avvio: `docker compose up -d --build`. Il rebuild serve solo se cambiano `Dockerfile` o `docker/`; il resto è montato.
- Reset del DB: `docker compose down -v`, poi l'avvio. **Cancella tutti i dati locali.** L'utente `claude_reader` usato da MCP torna solo se c'è lo script locale `db/init/91_claude_reader.sql`.
- Sintassi PHP: `docker exec locanda-web-1 php -l /var/www/html/php/db.php` (da Git Bash anteporre `MSYS_NO_PATHCONV=1`).
- Prova dell'ambiente: http://localhost:8080/php/test.php
- CSS: `npx stylelint "css/*.css"` (regole in `.stylelintrc.json`).

## Cartelle

```
index.html            home
html/                 accesso, registrazione, camere, ristorante, attivita
css/mobile-first.css  stili base
css/desktop.css       solo le differenze da 1024px
js/script.js          tema, menu, menu del ristorante
resources/            icone SVG; immagini in resources/img/
php/db.php            db() e transazione()
php/test.php          prova dell'ambiente, da non pubblicare
db/init/              script eseguiti in ordine a volume vuoto
db/ISTRUZIONI.md      regole di prenotazione, pagamento e rimborso
docker/               apache.conf, php.ini
.github/workflows/    controlli CI
```

- Account per la correzione, obbligatori: `user`/`user` (cliente) e `admin`/`admin`. Sono righe di `utenti`; le regole su email e password valgono solo in registrazione.
- `.mcp.json` e `db/init/91_claude_reader.sql` contengono una password e sono ignorati da Git.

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
- Connessione solo con `require __DIR__ . '/db.php';` e `db()`.
- Query con dati variabili solo con prepared statement. Non ripetere lo stesso segnaposto in una query: con `EMULATE_PREPARES=false` dà errore HY093. Usare `:a1`, `:a2`.
- Scritture multiple in `transazione(fn (PDO $pdo) => ...)`, mai annidata.
- Output sempre con `htmlspecialchars()`; numeri con cast.
- Ogni POST: token CSRF confrontato con `hash_equals`, validazione lato server, redirect dopo il successo.
- Password con `password_hash` e `password_verify`; `session_regenerate_id(true)` al login.
- Ruolo admin e proprietario della risorsa verificati lato server a ogni richiesta.
- Disponibilità, pagamenti e rimborsi: seguire `db/ISTRUZIONI.md`.

### HTML
- `lang="it"`; parole straniere in `<span lang="en">`.
- `alt=""` per le immagini decorative; `aria-current="page"` sulla voce di menu corrente, senza link.
- Ogni campo ha `label`, `name` e, dove serve, `autocomplete`, `required` e un `maxlength` coerente con la colonna.
- Header e footer sono copiati in sei pagine: finché non diventano include, ogni modifica va riportata in tutte, correggendo i percorsi relativi (la home è nella radice, le altre in `html/`).

### CSS
- Mobile-first con un solo breakpoint a 1024px, applicato con `media` sul `<link>`.
- Classi in kebab-case. Colori, font e raggi solo tramite variabili (`--color-*`, `--font-size-*`, `--font-family-*`, `--radius`).
- Temi con `data-theme="dark|light"` su `<html>`; ogni colore va definito e controllato in entrambi.
- Rispettare sezioni numerate e ordine delle proprietà descritti in testa ai file.
- Attenzione: `desktop.css` riporta `box-sizing` a `content-box`.

### JavaScript
- Vanilla, `const`/`let`, camelCase, apici singoli, punto e virgola.
- Una funzione `setupX()` per componente, con uscita anticipata se l'elemento non c'è.
- `js/script.js` va nel `<head>` senza `defer`, per applicare il tema prima del disegno della pagina.
- Testo inserito con `textContent`, non `innerHTML`. Le funzioni essenziali devono restare usabili senza JavaScript.
