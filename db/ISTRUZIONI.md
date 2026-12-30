# Locanda di Montagna: database

## Installazione

**In locale (Docker):** gli script in `db/init/` partono da soli quando il database è vuoto.

```
docker compose down -v
docker compose up -d --build
```

`-v` cancella tutti i dati locali.

**In università (phpMyAdmin):** seleziona il tuo database, apri **Importa** ed esegui, una sola volta e in quest'ordine, `01_schema.sql`, `02_dati_base.sql`, `03_camere.sql`. Non serve `90_utente.sql`. Se esistono già tabelle con gli stessi nomi, `01_schema.sql` si ferma: fai un **Esporta** prima di toglierle.

Servono i privilegi CREATE, INDEX, REFERENCES, SELECT, INSERT, UPDATE, DELETE.

Gli script sono provati su MariaDB 11.8.6.

## Account per la correzione

| Email | Password | Ruolo |
| --- | --- | --- |
| `user` | `user` | cliente |
| `admin` | `admin` | admin |

Sono righe normali di `utenti`, con la password salvata come hash. Il login cerca il valore inserito così com'è; il formato dell'email e la lunghezza della password si controllano solo in registrazione. Le password sono note a tutti: chiunque raggiunga il sito può entrare come admin.

## Normalizzazione

Ogni tabella è in terza forma normale: valori atomici, nessuna dipendenza da una parte della chiave, nessuna dipendenza tra colonne che non sono chiave.

| Prima | Problema | Ora |
| --- | --- | --- |
| `servizio_1`, `servizio_2` | Gruppo ripetuto (1FN) | `servizi` e `tipologia_servizi`; il limite di due è nel database |
| Totale nella prenotazione di un'attività | Si calcola da partecipanti × prezzo | Colonna tolta |
| Pagamento nella prenotazione di un'attività | Pagamento → soggiorno, già presente nella riga | `pagamento_attivita` |
| Rimborso con pagamento e attività scollegati | Potevano non corrispondere | Chiave esterna doppia verso `pagamento_attivita` |
| `simulato` nei pagamenti | Si ricava da `provider` | Colonna tolta |
| `messaggio_errore` nei pagamenti | Si ricava da `codice_errore` | Colonna tolta, testo scelto da PHP |
| Soggiorno nella prenotazione del tavolo | Soggiorno → cliente, già presente nella riga | `tavolo_soggiorno` |

Da spiegare nella relazione, perché sembrano ridondanze:

- **Nomi, prezzi e ore di rimborso copiati nelle prenotazioni:** registrano il valore di quel momento, che può essere diverso da quello attuale.
- **`posti_occupati` e `coperti_occupati`:** si potrebbero ricalcolare dalle prenotazioni. Sono contatori voluti: permettono di occupare i posti con un solo aggiornamento, senza superare la capienza quando più clienti prenotano insieme.
- **`partenze.fine`:** ogni partenza conserva il proprio orario, così cambiare la durata di un'attività non sposta quelle già prenotate.
- **`bozza_attivita`:** la partenza determina l'attività, che però fa parte della chiave: la tabella è in 3FN, non in BCNF. PHP controlla che corrispondano.
- **`attrezzatura_consigliata`:** è un testo da mostrare intero, non un elenco su cui filtrare.

## Scelte da controllare

- **Camere:** 18 tipologie e 54 camere. La luce è uguale per tutte le camere di una tipologia. Nomi, prezzi, m² e foto sono di esempio.
- **News:** le ultime due (Epifania e chiusura 11-13 gennaio) sono inventate, da modificare o cancellare.
- **Partenze:** date di esempio per il 2027.
- **Ospiti:** da 1 a 4, senza distinzione; non possono superare `numero_ospiti`. Chi viaggia da solo vede anche le camere più grandi.
- **Rimborso camera:** le 48 ore si contano dalle 14:00 del giorno di arrivo (orario da confermare).
- Il tour in moto ha prezzo, ritrovo e date di esempio. La Cima Pratello è inventata.
- Foto: tutte le tipologie usano la stessa immagine, e così tutte le attività.
- I dati dimostrativi di prenotazioni del vecchio seed non sono stati riportati.

## Regole per il backend PHP

Il database non basta da solo: la disponibilità è corretta solo se PHP segue questi passaggi.

Ad ogni connessione (tutto è in ora italiana):

```php
date_default_timezone_set('Europe/Rome');
$pdo->exec("SET NAMES utf8mb4");
$pdo->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
$pdo->prepare("SET time_zone = ?")->execute([date('P')]);
```

Se una transazione fallisce con errore 1020 o 1213, fai rollback e ripetila, al massimo tre volte.
`:adesso` è sempre calcolato da PHP. Con i segnaposto PDO non ripetere lo stesso nome in una query.

### Elenco camere con i filtri

Date obbligatorie per sapere cosa è libero; luce e ospiti facoltativi (`NULL` = tutti). Regole sulle date in `erroriDate()` di `dati.php`: arrivo da oggi a 12 mesi, da 1 a 30 notti. Con date sbagliate non si mostra nessuna camera; senza date si vede il catalogo, ma non si può scegliere. **La prenotazione deve ripetere gli stessi controlli.**

```sql
SELECT t.id, t.nome, t.descrizione, t.esposizione, t.numero_ospiti,
       t.superficie_mq, t.prezzo_base, l.camere_libere,
       (SELECT GROUP_CONCAT(ts.servizio ORDER BY ts.posizione SEPARATOR ' · ')
          FROM tipologia_servizi ts WHERE ts.tipologia_id = t.id) AS servizi
  FROM tipologie_camera t
  JOIN (SELECT c.tipologia_id, COUNT(*) AS camere_libere
          FROM camere c
         WHERE c.eliminata_il IS NULL
           AND NOT EXISTS (SELECT 1 FROM soggiorni s WHERE s.camera_id = c.id
                AND (s.stato = 'confermato' OR (s.stato = 'in_attesa_pagamento' AND s.scade_il > :adesso))
                AND s.arrivo < :partenza1 AND s.partenza > :arrivo1)
           AND NOT EXISTS (SELECT 1 FROM blocchi_camera b
                WHERE b.camera_id = c.id AND b.dal < :partenza2 AND b.al > :arrivo2)
         GROUP BY c.tipologia_id) l ON l.tipologia_id = t.id
 WHERE t.attiva = 1 AND t.eliminata_il IS NULL
   AND (:luce1 IS NULL OR t.esposizione = :luce2)
   AND (:ospiti1 IS NULL OR t.numero_ospiti >= :ospiti2)
 ORDER BY t.prezzo_base, t.nome;
```

`servizi` arriva già pronto per la scheda, per esempio «Bagno privato · Balcone». Il popup aggiunge tutte le righe di `foto_tipologie`. Il prezzo mostrato è quello base: il totale va calcolato notte per notte con `prezzi_speciali`.

### Elenco attività con i filtri

Tipo, impegno e stagione facoltativi: «Tutte» si ottiene passando `NULL`.

```sql
SELECT a.*
  FROM attivita a
 WHERE a.eliminata_il IS NULL
   AND (:tipo1 IS NULL OR a.tipo = :tipo2)
   AND (:impegno1 IS NULL OR a.livello_impegno = :impegno2)
   AND (:stagione1 IS NULL OR EXISTS (SELECT 1 FROM attivita_stagioni st
        WHERE st.attivita_id = a.id AND st.stagione = :stagione2))
 ORDER BY a.titolo;
```

### Prenotare una camera

```sql
START TRANSACTION;
SELECT id FROM tipologie_camera
 WHERE id = :tipologia AND attiva = 1 AND eliminata_il IS NULL FOR UPDATE;

SELECT c.id FROM camere c
 WHERE c.tipologia_id = :tipologia2 AND c.eliminata_il IS NULL
   AND NOT EXISTS (SELECT 1 FROM soggiorni s
        WHERE s.camera_id = c.id
          AND (s.stato = 'confermato'
               OR (s.stato = 'in_attesa_pagamento' AND s.scade_il > :adesso))
          AND s.arrivo < :partenza1 AND s.partenza > :arrivo1)
   AND NOT EXISTS (SELECT 1 FROM blocchi_camera b
        WHERE b.camera_id = c.id AND b.dal < :partenza2 AND b.al > :arrivo2)
 ORDER BY c.numero LIMIT 1;
-- se c'e' una riga: INSERT in soggiorni (scade_il = adesso + 30 minuti)
COMMIT;
```

Solo per utenti registrati. In `nome_tipologia` salva anche l'esposizione, per esempio «Larice, sud», perché il solo nome vale per tre tipologie.

Blocchi, eliminazioni e spostamenti di camere bloccano la stessa riga della tipologia.

### Confermare un pagamento

```sql
UPDATE soggiorni SET stato = 'confermato', scade_il = NULL
 WHERE id = :id AND stato = 'in_attesa_pagamento' AND scade_il > :adesso;
```

Se non modifica una riga, il pagamento va rifiutato. Lo stesso vale per le attività. La `chiave_idempotenza` si crea quando si mostra il modulo, non a ogni invio.

### Prenotare un'attività

Serve un account con un soggiorno confermato, e la data dell'attività deve essere compresa in quel soggiorno.

1. Prima libera le prenotazioni scadute: per ciascuna, metti lo stato a `scaduta` con condizione sullo stato precedente e, solo se la riga cambia, sottrai i partecipanti da `posti_occupati`.
2. `SELECT ... FROM soggiorni WHERE id = ? AND utente_id = ? FOR UPDATE`.
3. Controlla: soggiorno `confermato`, data tra arrivo e partenza compresi, almeno 3 ore di preavviso, partecipanti non superiori agli ospiti, nessun orario sovrapposto (`p.inizio < :fine AND p.fine > :inizio`).
4. Occupa i posti e procedi solo se cambia una riga:

```sql
UPDATE partenze SET posti_occupati = posti_occupati + :n1
 WHERE id = :id AND stato = 'programmata'
   AND posti_occupati + :n2 <= posti_totali;
```

Annullando, restituisci i posti una sola volta (solo se lo stato passa davvero ad `annullata`).

**Annullare una data o eliminare l'attività:** per una sola data metti `annullata` in `partenze`. Per eliminare l'attività annulla prima tutte le partenze future, poi scrivi la data in `attivita.eliminata_il`. In entrambi i casi annulla e rimborsa le prenotazioni coinvolte.

### Pagare e rimborsare le attività

Crea il pagamento e, nella stessa transazione, una riga in `pagamento_attivita` per ogni attività compresa. PHP controlla che le attività siano dello stesso soggiorno e calcola l'importo:

```sql
SELECT SUM(partecipanti * prezzo_unitario) FROM prenotazioni_attivita
 WHERE soggiorno_id = :soggiorno AND stato = 'in_attesa_pagamento';
```

Un rimborso di un'attività indica il pagamento riuscito e la prenotazione; quello della camera lascia `prenotazione_attivita_id` a `NULL`. Prima di inserirlo, blocca la riga del pagamento e controlla che la somma dei rimborsi non superi l'importo pagato.

### Prenotare un tavolo

Anche senza account. Con l'account si salva solo `utente_id`; senza, `utente_id` resta `NULL` e servono `nome`, `cognome` e `telefono`. Il database rifiuta i casi misti. Un ospite senza account annulla con il codice e il telefono, e non può collegare il tavolo a un soggiorno.

Il modulo invia solo l'ora: il turno si ricava da `ORARI_TAVOLO` in `dati.php`, e un'ora che non è nell'elenco va rifiutata. PHP controlla anche che la data sia entro 12 mesi e che, per oggi, l'ora non sia passata. Un giorno di chiusura ha i coperti massimi a 0.

La capienza standard è una costante PHP.

```sql
INSERT IGNORE INTO turni (data, servizio, coperti_massimi) VALUES (:data, :servizio, :standard);
UPDATE turni SET coperti_occupati = coperti_occupati + :n1
 WHERE data = :data2 AND servizio = :servizio2
   AND coperti_occupati + :n2 <= coperti_massimi;
```

**Chiusura:** in una transazione crea o blocca i turni di tutte le date, annulla i tavoli, imposta coperti massimi e occupati a 0 e pubblica la news. Se la chiusura viene tolta, riporta i turni alla capienza standard.

### Sempre lato server

Ruolo admin verificato a ogni richiesta, proprietario verificato su ogni prenotazione, token CSRF nei moduli, codici di prenotazione casuali (`bin2hex(random_bytes(8))`).
