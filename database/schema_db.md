# Documentazione Schema Database — Locanda di Montagna

- **DBMS:** MySQL 8+ (`InnoDB`, `utf8mb4_unicode_ci`)
- **Stack applicativo:** HTML5, CSS3, JavaScript, PHP (`PDO`), MySQL
- **Ambito:** Progetto di Tecnologie Web — Gestione locanda di montagna (utenti, 2FA, camere, ristorante, attività, prenotazioni, pagamenti simulati e itinerari personalizzati)

---

## 1. Panoramica dell'Architettura

Il database è progettato secondo i principi di normalizzazione relazionale ed è suddiviso in sei aree funzionali:

1. **Utenti, autenticazione e 2FA:** gestione anagrafica, credenziali hashate, verifica/cambio email, autenticazione a due fattori (TOTP o email), codici di recupero, token monouso e sessioni attive.
2. **Camere, foto e servizi:** catalogo camere, galleria fotografica con testi alternativi per l'accessibilità e relazione molti-a-molti (`N:M`) con i servizi tramite tabella associativa.
3. **Ristorante:** menu strutturato per categorie e gestione di degustazioni, serate a tema, percorsi gastronomici e news.
4. **Attività del territorio:** catalogo delle esperienze locali con livello di impegno, durata, dislivello, attrezzatura consigliata e partecipanti massimi.
5. **Prenotazioni unificate e pagamenti simulati:** tabella centrale `prenotazioni` per camere, ristorante ed esperienze, affiancata da `pagamenti` per tracciare transazioni simulate e rimborsi.
6. **Itinerari personalizzati:** programmi creati dagli utenti con ordinamento giornaliero delle attività, esportazione in PDF e collegamento opzionale alle prenotazioni.

---

## 2. Dettaglio delle Tabelle per Area

### 2.1 Utenti, Autenticazione e 2FA

| Tabella | Ruolo | Chiavi e relazioni principali |
| :--- | :--- | :--- |
| `utenti` | Dati profilo, credenziali, stato account e configurazione 2FA | `PK id`, `UNIQUE email` |
| `codici_recupero_utente` | Codici di backup hashizzati per l'accesso con 2FA | `PK id`, `FK utente_id -> utenti(id)` (`ON DELETE CASCADE`) |
| `token_autenticazione` | Token SHA-256 a scadenza per verifica/cambio email, reset password, sfida 2FA e "ricordami" | `PK id`, `UNIQUE hash_token`, `FK utente_id -> utenti(id)` (`ON DELETE CASCADE`) |
| `sessioni_utente` | Tracciamento e revoca delle sessioni/dispositivi autenticati | `PK id`, `UNIQUE hash_token_sessione`, `FK utente_id -> utenti(id)` (`ON DELETE CASCADE`) |

**Best practice adottate:**
- Le password (`password_hash`) e i codici di recupero (`hash_codice`) vengono salvati solo come hash generati lato PHP (`password_hash()`).
- I token (`hash_token`, `hash_token_sessione`) sono salvati come digest SHA-256 con data di scadenza (`scade_il`) e marca temporale di utilizzo/revoca.
- `email_in_attesa` evita la sovrascrittura immediata dell'email principale prima della conferma tramite token.
- `tentativi_accesso_falliti` e `bloccato_fino_a` supportano la protezione contro attacchi a forza bruta.

---

### 2.2 Camere, Foto e Servizi

| Tabella | Ruolo | Chiavi e relazioni principali |
| :--- | :--- | :--- |
| `camere` | Anagrafica camere, capienza, metratura e tariffa base a notte | `PK id`, `UNIQUE codice`, `UNIQUE slug` |
| `foto_camere` | Immagini associate alla camera, ordinamento, copertina e `testo_alternativo` | `PK id`, `FK camera_id -> camere(id)` (`ON DELETE CASCADE`) |
| `servizi` | Catalogo normalizzato dei servizi disponibili (es. Wi-Fi, balcone, sauna) | `PK id`, `UNIQUE nome` |
| `camera_servizi` | Tabella ponte per la relazione `N:M` tra camere e servizi | `PK (camera_id, servizio_id)`, `FK camera_id -> camere(id)`, `FK servizio_id -> servizi(id)` |

**Scelte progettuali:**
- I servizi sono in una tabella dedicata con tabella associativa `camera_servizi` anziché in un campo JSON, così da semplificare filtri, ricerche e coerenza dei dati.
- `testo_alternativo` su `foto_camere` supporta la redazione di contenuti accessibili (WCAG / screen reader).

---

### 2.3 Ristorante

| Tabella | Ruolo | Chiavi e relazioni principali |
| :--- | :--- | :--- |
| `voci_menu` | Piatti e bevande divisi per categoria (`antipasti`, `primi`, `secondi`, `dolci`, `bevande`, `degustazioni`) con allergeni e stagionalità | `PK id`, `INDEX (categoria, disponibile)` |
| `eventi_ristorante` | Degustazioni, serate a tema, percorsi gastronomici e news informative (`tipo_evento`) | `PK id`, `UNIQUE slug`, `INDEX (tipo_evento, data_evento, pubblicato)` |

**Scelte progettuali:**
- Quando `tipo_evento = 'news'`, campi come `data_evento`, `ora_inizio`, `prezzo_persona` e `posti_massimi` possono restare `NULL`.
- Quando `tipo_evento` indica un evento prenotabile (`degustazione`, `serata_tema`, `percorso_gastronomico`), può essere collegato alle righe di `prenotazioni` tramite `evento_ristorante_id`.

---

### 2.4 Attività del Territorio

| Tabella | Ruolo | Chiavi e relazioni principali |
| :--- | :--- | :--- |
| `attivita` | Esperienze locali con `livello_impegno` (`basso`, `medio`, `alto`), `icona_impegno`, durata, distanza, dislivello, `attrezzatura_consigliata`, prezzo e capienza | `PK id`, `UNIQUE slug`, `INDEX (attiva, livello_impegno)` |

---

### 2.5 Prenotazioni Unificate e Pagamenti Simulati

| Tabella | Ruolo | Chiavi e relazioni principali |
| :--- | :--- | :--- |
| `prenotazioni` | Gestione centralizzata delle prenotazioni di `camera`, `ristorante` e `attivita`, stati, annullamenti e rimborsi | `PK id`, `UNIQUE codice_prenotazione`, `FK utente_id -> utenti(id)`, `FK camera_id -> camere(id)`, `FK evento_ristorante_id -> eventi_ristorante(id)`, `FK attivita_id -> attivita(id)` |
| `pagamenti` | Storico delle transazioni simulate (metodo, riferimento, importo, stato e rimborso) collegate alla prenotazione | `PK id`, `UNIQUE riferimento_transazione`, `FK prenotazione_id -> prenotazioni(id)` (`ON DELETE CASCADE`) |

**Come `prenotazioni` gestisce i tre tipi:**
- **`camera`:** usa `camera_id`, `data_check_in`, `data_check_out`, `numero_ospiti` e `politica_annullamento_snapshot`.
- **`ristorante`:** usa `data_ora_prenotazione`, `numero_ospiti` e opzionalmente `evento_ristorante_id` (se la prenotazione riguarda un evento specifico anziché un tavolo generico).
- **`attivita`:** usa `attivita_id`, `data_check_in` e/o `data_ora_prenotazione` e `numero_ospiti`.

La validazione dei campi obbligatori in base a `tipo_prenotazione` e il controllo di sovrapposizione date per le camere avvengono a livello applicativo in PHP dentro transazioni (`BEGIN ... COMMIT / ROLLBACK`) con lock sulle righe (`FOR UPDATE`).

**Ruolo di `pagamenti`:**
- Separa i dettagli transazionali (`riferimento_transazione`, `metodo`, `dettagli_mascherati`, `pagato_il`, `rimborsato_il`) dallo stato della prenotazione, permettendo di mostrare ricevute/stati di pagamento e rimborso nella sezione *"Le mie prenotazioni"* e mantenere una struttura estensibile.

---

### 2.6 Itinerari Personalizzati

| Tabella | Ruolo | Chiavi e relazioni principali |
| :--- | :--- | :--- |
| `itinerari` | Testata dell'itinerario creato dall'utente (`titolo`, `data_inizio`, `numero_giorni`, `ultimo_export_pdf_il`) | `PK id`, `FK utente_id -> utenti(id)` (`ON DELETE CASCADE`) |
| `voci_itinerario` | Attività inserite nell'itinerario con `numero_giorno`, `ordine`, `ora_prevista`, `note_personalizzate` e `prenotazione_id` opzionale | `PK id`, `FK itinerario_id -> itinerari(id)` (`ON DELETE CASCADE`), `FK attivita_id -> attivita(id)` (`ON DELETE RESTRICT`), `FK prenotazione_id -> prenotazioni(id)` (`ON DELETE SET NULL`) |

**Rapporto tra itinerari e prenotazioni:**
- Un itinerario può esistere senza prenotazioni (bozza o pianificazione) ed essere comunque salvato ed esportato in PDF.
- Una prenotazione di attività può esistere anche senza far parte di un itinerario.
- `voci_itinerario.prenotazione_id` (`NULL`, `ON DELETE SET NULL`) collega facoltativamente la voce d'itinerario alla relativa prenotazione, mantenendo la voce nell'itinerario anche se una prenotazione viene annullata.

---
