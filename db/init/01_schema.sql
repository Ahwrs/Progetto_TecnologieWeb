-- Locanda di Montagna - schema completo in terza forma normale (MariaDB 11.8)
-- Sostituisce tutti gli script precedenti (01-07).
-- Importare in un database SENZA le vecchie tabelle: se "utenti" esiste gia',
-- lo script si ferma alla prima istruzione e non modifica nulla.
-- Niente CREATE DATABASE, trigger, procedure o eventi.
-- Intervalli di date: il giorno finale (partenza, "al") NON e' occupato.
-- Orari: tutti i DATETIME sono in ora italiana (Europe/Rome).

SET NAMES utf8mb4;

-- ---------- UTENTI E SICUREZZA ----------
CREATE TABLE utenti (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL,
  email_verificata_il DATETIME NULL,
  password_hash VARCHAR(255) NOT NULL,
  nome VARCHAR(100) NOT NULL,
  cognome VARCHAR(100) NOT NULL,
  telefono VARCHAR(30) NULL,
  url_avatar VARCHAR(500) NULL,
  ruolo ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
  stato ENUM('attivo','sospeso','eliminato') NOT NULL DEFAULT 'attivo',
  metodo_due_fattori ENUM('nessuno','app','email') NOT NULL DEFAULT 'nessuno',
  segreto_totp VARBINARY(255) NULL COMMENT 'Cifrato da PHP; la chiave sta fuori dal database',
  ultimo_passo_totp BIGINT UNSIGNED NULL COMMENT 'Impedisce di riusare un codice',
  due_fattori_confermato_il DATETIME NULL,
  informativa_accettata_il DATETIME NULL,
  bloccato_fino_a DATETIME NULL,
  ultimo_accesso_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_utenti_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE codici_recupero_utente (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utente_id BIGINT UNSIGNED NOT NULL,
  hash_codice VARCHAR(255) NOT NULL,
  usato_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_recupero_utente (utente_id),
  CONSTRAINT fk_recupero_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE token_autenticazione (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utente_id BIGINT UNSIGNED NOT NULL,
  hash_token CHAR(64) NOT NULL,
  scopo ENUM('verifica_email','reset_password','cambio_email','sfida_due_fattori','ricordami') NOT NULL,
  nuova_email VARCHAR(255) NULL,
  scade_il DATETIME NOT NULL,
  utilizzato_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_token_hash UNIQUE (hash_token),
  INDEX idx_token_utente (utente_id, scopo),
  INDEX idx_token_scadenza (scade_il),
  CONSTRAINT fk_token_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Codici di 6 cifre: HMAC con una chiave dell'applicazione, non univoci, con limite di tentativi
CREATE TABLE codici_otp (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utente_id BIGINT UNSIGNED NOT NULL,
  scopo ENUM('accesso','attivazione_2fa') NOT NULL,
  hash_codice CHAR(64) NOT NULL,
  tentativi TINYINT UNSIGNED NOT NULL DEFAULT 0,
  scade_il DATETIME NOT NULL,
  usato_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_otp_utente (utente_id, scopo),
  CONSTRAINT fk_otp_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tentativi_accesso (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL,
  indirizzo_ip VARCHAR(45) NOT NULL,
  azione ENUM('accesso','reset_password','due_fattori') NOT NULL,
  riuscito TINYINT(1) NOT NULL DEFAULT 0,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentativi_email (email, azione, creato_il),
  INDEX idx_tentativi_ip (indirizzo_ip, azione, creato_il)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sessioni_utente (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utente_id BIGINT UNSIGNED NOT NULL,
  hash_token_sessione CHAR(64) NOT NULL,
  indirizzo_ip VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  ultima_attivita_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  scade_il DATETIME NOT NULL,
  revocata_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_sessione_hash UNIQUE (hash_token_sessione),
  INDEX idx_sessioni_utente (utente_id, revocata_il),
  INDEX idx_sessioni_scadenza (scade_il),
  CONSTRAINT fk_sessioni_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Email in modalita' di prova
CREATE TABLE messaggi_prova (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  destinatario VARCHAR(255) NOT NULL,
  oggetto VARCHAR(255) NOT NULL,
  corpo TEXT NOT NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_messaggi_data (creato_il)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- CAMERE ----------
CREATE TABLE tipologie_camera (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  descrizione TEXT NOT NULL,
  esposizione ENUM('sud','est','ovest') NOT NULL,
  numero_ospiti TINYINT UNSIGNED NOT NULL,
  superficie_mq DECIMAL(5,1) NOT NULL,
  prezzo_base DECIMAL(8,2) NOT NULL,
  attiva TINYINT(1) NOT NULL DEFAULT 1,
  eliminata_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_tipologia_nome UNIQUE (nome, esposizione),
  INDEX idx_tipologie_filtro (esposizione, numero_ospiti),
  CONSTRAINT ck_tipologia_valori CHECK (numero_ospiti BETWEEN 1 AND 4 AND superficie_mq > 0 AND prezzo_base >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La copertina e' la foto con "ordine" piu' basso
CREATE TABLE foto_tipologie (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipologia_id BIGINT UNSIGNED NOT NULL,
  url VARCHAR(500) NOT NULL,
  testo_alternativo VARCHAR(255) NOT NULL,
  ordine INT NOT NULL DEFAULT 0,
  CONSTRAINT uq_foto_ordine UNIQUE (tipologia_id, ordine),
  CONSTRAINT fk_foto_tipologia FOREIGN KEY (tipologia_id) REFERENCES tipologie_camera(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE servizi (
  nome VARCHAR(50) PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Al massimo due servizi per tipologia: la posizione puo' essere solo 1 o 2
CREATE TABLE tipologia_servizi (
  tipologia_id BIGINT UNSIGNED NOT NULL,
  posizione TINYINT UNSIGNED NOT NULL COMMENT 'Ordine nella scheda: 1 o 2',
  servizio VARCHAR(50) NOT NULL,
  PRIMARY KEY (tipologia_id, posizione),
  CONSTRAINT uq_tipologia_servizio UNIQUE (tipologia_id, servizio),
  INDEX idx_ts_servizio (servizio),
  CONSTRAINT ck_ts_posizione CHECK (posizione IN (1, 2)),
  CONSTRAINT fk_ts_tipologia FOREIGN KEY (tipologia_id) REFERENCES tipologie_camera(id) ON DELETE CASCADE,
  CONSTRAINT fk_ts_servizio FOREIGN KEY (servizio) REFERENCES servizi(nome) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE camere (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipologia_id BIGINT UNSIGNED NOT NULL,
  numero VARCHAR(10) NOT NULL,
  eliminata_il DATETIME NULL,
  CONSTRAINT uq_camera_numero UNIQUE (numero),
  INDEX idx_camere_tipologia (tipologia_id),
  CONSTRAINT fk_camere_tipologia FOREIGN KEY (tipologia_id) REFERENCES tipologie_camera(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE blocchi_camera (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  camera_id BIGINT UNSIGNED NOT NULL,
  dal DATE NOT NULL,
  al DATE NOT NULL,
  motivo VARCHAR(255) NOT NULL,
  creato_da BIGINT UNSIGNED NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_blocchi_camera (camera_id, dal, al),
  CONSTRAINT ck_blocco_date CHECK (al > dal),
  CONSTRAINT fk_blocchi_camera FOREIGN KEY (camera_id) REFERENCES camere(id) ON DELETE CASCADE,
  CONSTRAINT fk_blocchi_autore FOREIGN KEY (creato_da) REFERENCES utenti(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Se per una notte manca la riga, vale tipologie_camera.prezzo_base
CREATE TABLE prezzi_speciali (
  tipologia_id BIGINT UNSIGNED NOT NULL,
  notte DATE NOT NULL,
  prezzo DECIMAL(8,2) NOT NULL,
  PRIMARY KEY (tipologia_id, notte),
  CONSTRAINT ck_prezzo_speciale CHECK (prezzo >= 0),
  CONSTRAINT fk_prezzi_tipologia FOREIGN KEY (tipologia_id) REFERENCES tipologie_camera(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE soggiorni (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codice VARCHAR(20) NOT NULL COMMENT 'Casuale, generato da PHP',
  utente_id BIGINT UNSIGNED NOT NULL,
  camera_id BIGINT UNSIGNED NOT NULL,
  nome_tipologia VARCHAR(120) NOT NULL COMMENT 'Copia al momento della prenotazione',
  arrivo DATE NOT NULL,
  partenza DATE NOT NULL,
  ospiti TINYINT UNSIGNED NOT NULL,
  totale DECIMAL(10,2) NOT NULL,
  stato ENUM('in_attesa_pagamento','confermato','annullato','scaduto') NOT NULL DEFAULT 'in_attesa_pagamento',
  scade_il DATETIME NULL COMMENT 'Creazione + 30 minuti',
  ore_rimborso SMALLINT UNSIGNED NOT NULL DEFAULT 48,
  titolo_itinerario VARCHAR(160) NULL,
  ultimo_export_pdf_il DATETIME NULL,
  annullato_il DATETIME NULL,
  annullato_da ENUM('cliente','locanda') NULL,
  motivo_annullamento VARCHAR(400) NULL,
  note VARCHAR(1000) NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_soggiorno_codice UNIQUE (codice),
  INDEX idx_soggiorni_camera (camera_id, arrivo, partenza),
  INDEX idx_soggiorni_utente (utente_id, creato_il),
  INDEX idx_soggiorni_scadenza (stato, scade_il),
  INDEX idx_soggiorni_arrivo (arrivo),
  CONSTRAINT ck_soggiorno_valori CHECK (partenza > arrivo AND ospiti > 0 AND totale >= 0),
  CONSTRAINT ck_soggiorno_scadenza CHECK (stato <> 'in_attesa_pagamento' OR scade_il IS NOT NULL),
  CONSTRAINT fk_soggiorni_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE RESTRICT,
  CONSTRAINT fk_soggiorni_camera FOREIGN KEY (camera_id) REFERENCES camere(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- ATTIVITA' ----------
-- eliminata_il NULL = visibile sul sito. Una singola data si annulla in "partenze".
CREATE TABLE attivita (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titolo VARCHAR(160) NOT NULL,
  tipo ENUM('a_piedi','bici','moto','neve','sapori_locali') NOT NULL COMMENT '"Tutte" e'' una scelta del filtro, non un tipo',
  descrizione VARCHAR(255) NOT NULL COMMENT 'Circa due righe',
  livello_impegno ENUM('basso','medio','alto') NOT NULL,
  durata_minuti INT UNSIGNED NOT NULL,
  distanza_km DECIMAL(5,2) NULL,
  dislivello_m INT UNSIGNED NULL,
  attrezzatura_consigliata TEXT NULL,
  prezzo_persona DECIMAL(8,2) NOT NULL,
  punto_ritrovo VARCHAR(255) NOT NULL,
  url_immagine VARCHAR(500) NULL,
  immagine_alt VARCHAR(255) NULL,
  eliminata_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT ck_attivita_valori CHECK (durata_minuti > 0 AND prezzo_persona >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attivita_stagioni (
  attivita_id BIGINT UNSIGNED NOT NULL,
  stagione ENUM('primavera','estate','autunno','inverno') NOT NULL,
  PRIMARY KEY (attivita_id, stagione),
  CONSTRAINT fk_stagioni_attivita FOREIGN KEY (attivita_id) REFERENCES attivita(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE partenze (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attivita_id BIGINT UNSIGNED NOT NULL,
  inizio DATETIME NOT NULL,
  fine DATETIME NOT NULL,
  posti_totali INT UNSIGNED NOT NULL,
  posti_occupati INT UNSIGNED NOT NULL DEFAULT 0,
  stato ENUM('programmata','annullata') NOT NULL DEFAULT 'programmata',
  motivo_annullamento VARCHAR(400) NULL,
  CONSTRAINT uq_partenza UNIQUE (attivita_id, inizio),
  INDEX idx_partenze_inizio (inizio),
  CONSTRAINT ck_partenza_valori CHECK (fine > inizio AND posti_occupati <= posti_totali),
  CONSTRAINT fk_partenze_attivita FOREIGN KEY (attivita_id) REFERENCES attivita(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bozza_attivita (
  utente_id BIGINT UNSIGNED NOT NULL,
  attivita_id BIGINT UNSIGNED NOT NULL,
  partenza_id BIGINT UNSIGNED NULL,
  partecipanti TINYINT UNSIGNED NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (utente_id, attivita_id),
  INDEX idx_bozza_attivita (attivita_id),
  INDEX idx_bozza_partenza (partenza_id),
  CONSTRAINT fk_bozza_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE,
  CONSTRAINT fk_bozza_attivita FOREIGN KEY (attivita_id) REFERENCES attivita(id) ON DELETE CASCADE,
  CONSTRAINT fk_bozza_partenza FOREIGN KEY (partenza_id) REFERENCES partenze(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- PAGAMENTI ----------
CREATE TABLE pagamenti (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  soggiorno_id BIGINT UNSIGNED NOT NULL,
  riferimento VARCHAR(64) NOT NULL,
  chiave_idempotenza VARCHAR(64) NOT NULL,
  provider VARCHAR(50) NOT NULL DEFAULT 'gateway_simulato' COMMENT 'Dice anche se il pagamento e'' simulato',
  metodo ENUM('carta','bonifico') NOT NULL DEFAULT 'carta',
  dettagli_mascherati VARCHAR(64) NULL COMMENT 'Mai il numero completo della carta',
  importo DECIMAL(10,2) NOT NULL,
  valuta CHAR(3) NOT NULL DEFAULT 'EUR',
  stato ENUM('in_attesa','riuscito','fallito','da_verificare') NOT NULL DEFAULT 'in_attesa',
  codice_errore VARCHAR(50) NULL COMMENT 'Il testo da mostrare lo sceglie PHP',
  pagato_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_pagamento_riferimento UNIQUE (riferimento),
  CONSTRAINT uq_pagamento_idempotenza UNIQUE (chiave_idempotenza),
  INDEX idx_pagamenti_soggiorno (soggiorno_id, stato),
  CONSTRAINT ck_pagamento_importo CHECK (importo > 0),
  CONSTRAINT fk_pagamenti_soggiorno FOREIGN KEY (soggiorno_id) REFERENCES soggiorni(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prenotazioni_attivita (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codice VARCHAR(20) NOT NULL,
  soggiorno_id BIGINT UNSIGNED NOT NULL,
  partenza_id BIGINT UNSIGNED NOT NULL,
  titolo_attivita VARCHAR(160) NOT NULL COMMENT 'Copia al momento della prenotazione',
  partecipanti TINYINT UNSIGNED NOT NULL,
  prezzo_unitario DECIMAL(8,2) NOT NULL COMMENT 'Totale = partecipanti * prezzo_unitario',
  stato ENUM('in_attesa_pagamento','confermata','annullata','scaduta') NOT NULL DEFAULT 'in_attesa_pagamento',
  scade_il DATETIME NULL,
  ore_rimborso SMALLINT UNSIGNED NOT NULL DEFAULT 24,
  annullata_il DATETIME NULL,
  annullata_da ENUM('cliente','locanda') NULL,
  motivo_annullamento VARCHAR(400) NULL,
  note VARCHAR(400) NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_pren_attivita_codice UNIQUE (codice),
  INDEX idx_pa_soggiorno (soggiorno_id, stato),
  INDEX idx_pa_partenza (partenza_id, stato),
  INDEX idx_pa_scadenza (stato, scade_il),
  CONSTRAINT ck_pa_valori CHECK (partecipanti > 0 AND prezzo_unitario >= 0),
  CONSTRAINT ck_pa_scadenza CHECK (stato <> 'in_attesa_pagamento' OR scade_il IS NOT NULL),
  CONSTRAINT fk_pa_soggiorno FOREIGN KEY (soggiorno_id) REFERENCES soggiorni(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pa_partenza FOREIGN KEY (partenza_id) REFERENCES partenze(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Attivita' comprese in un pagamento. Un pagamento senza righe qui e' quello della camera.
-- N:M: un pagamento copre piu' attivita'; un'attivita' puo' avere piu' tentativi di pagamento.
CREATE TABLE pagamento_attivita (
  pagamento_id BIGINT UNSIGNED NOT NULL,
  prenotazione_attivita_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (pagamento_id, prenotazione_attivita_id),
  INDEX idx_pagatt_prenotazione (prenotazione_attivita_id),
  CONSTRAINT fk_pagatt_pagamento FOREIGN KEY (pagamento_id) REFERENCES pagamenti(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pagatt_prenotazione FOREIGN KEY (prenotazione_attivita_id) REFERENCES prenotazioni_attivita(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- prenotazione_attivita_id NULL = rimborso della camera.
-- Altrimenti la chiave esterna doppia garantisce che quel pagamento comprendesse quell'attivita'.
CREATE TABLE rimborsi (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pagamento_id BIGINT UNSIGNED NOT NULL,
  prenotazione_attivita_id BIGINT UNSIGNED NULL,
  importo DECIMAL(10,2) NOT NULL,
  motivo VARCHAR(400) NOT NULL,
  chiave_idempotenza VARCHAR(64) NOT NULL,
  creato_da BIGINT UNSIGNED NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_rimborso_idempotenza UNIQUE (chiave_idempotenza),
  INDEX idx_rimborsi_pagamento (pagamento_id, prenotazione_attivita_id),
  CONSTRAINT ck_rimborso_importo CHECK (importo > 0),
  CONSTRAINT fk_rimborsi_pagamento FOREIGN KEY (pagamento_id) REFERENCES pagamenti(id) ON DELETE RESTRICT,
  CONSTRAINT fk_rimborsi_attivita FOREIGN KEY (pagamento_id, prenotazione_attivita_id)
    REFERENCES pagamento_attivita(pagamento_id, prenotazione_attivita_id) ON DELETE RESTRICT,
  CONSTRAINT fk_rimborsi_autore FOREIGN KEY (creato_da) REFERENCES utenti(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- RISTORANTE E NEWS ----------
CREATE TABLE turni (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  data DATE NOT NULL,
  servizio ENUM('pranzo','cena') NOT NULL,
  coperti_massimi INT UNSIGNED NOT NULL,
  coperti_occupati INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT uq_turno UNIQUE (data, servizio),
  CONSTRAINT ck_turno_coperti CHECK (coperti_occupati <= coperti_massimi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Si prenota con un account oppure lasciando nome, cognome e telefono, mai entrambi
CREATE TABLE prenotazioni_tavolo (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codice VARCHAR(20) NOT NULL,
  utente_id BIGINT UNSIGNED NULL COMMENT 'NULL = ospite senza account',
  nome VARCHAR(100) NULL,
  cognome VARCHAR(100) NULL,
  telefono VARCHAR(30) NULL,
  turno_id BIGINT UNSIGNED NOT NULL,
  persone TINYINT UNSIGNED NOT NULL,
  ora_arrivo TIME NOT NULL,
  stato ENUM('confermata','annullata') NOT NULL DEFAULT 'confermata',
  annullata_il DATETIME NULL,
  annullata_da ENUM('cliente','locanda') NULL,
  motivo_annullamento VARCHAR(400) NULL,
  note VARCHAR(400) NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_tavolo_codice UNIQUE (codice),
  INDEX idx_tavoli_turno (turno_id, stato),
  INDEX idx_tavoli_utente (utente_id, creato_il),
  CONSTRAINT ck_tavolo_persone CHECK (persone > 0),
  CONSTRAINT ck_tavolo_cliente CHECK (
    (utente_id IS NOT NULL AND nome IS NULL AND cognome IS NULL AND telefono IS NULL)
    OR (utente_id IS NULL AND nome IS NOT NULL AND cognome IS NOT NULL AND telefono IS NOT NULL)),
  CONSTRAINT fk_tavoli_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tavoli_turno FOREIGN KEY (turno_id) REFERENCES turni(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Collegamento facoltativo di un tavolo al soggiorno (stesso cliente: lo controlla PHP)
CREATE TABLE tavolo_soggiorno (
  prenotazione_tavolo_id BIGINT UNSIGNED PRIMARY KEY,
  soggiorno_id BIGINT UNSIGNED NOT NULL,
  INDEX idx_tavsog_soggiorno (soggiorno_id),
  CONSTRAINT fk_tavsog_tavolo FOREIGN KEY (prenotazione_tavolo_id) REFERENCES prenotazioni_tavolo(id) ON DELETE CASCADE,
  CONSTRAINT fk_tavsog_soggiorno FOREIGN KEY (soggiorno_id) REFERENCES soggiorni(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notizie (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(200) NOT NULL,
  titolo VARCHAR(180) NOT NULL,
  tipo ENUM('news','evento','chiusura') NOT NULL DEFAULT 'news',
  testo TEXT NOT NULL,
  data_dal DATE NULL,
  data_al DATE NULL COMMENT 'Ultimo giorno COMPRESO (uguale a data_dal se dura un giorno)',
  servizio ENUM('pranzo','cena','entrambi') NULL,
  url_immagine VARCHAR(500) NULL,
  immagine_alt VARCHAR(255) NULL,
  pubblicata TINYINT(1) NOT NULL DEFAULT 0,
  pubblicata_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_notizia_slug UNIQUE (slug),
  INDEX idx_notizie_pubblicate (pubblicata, pubblicata_il),
  INDEX idx_notizie_date (data_dal, data_al),
  CONSTRAINT ck_notizia_date CHECK (
    tipo = 'news' OR (data_dal IS NOT NULL AND data_al IS NOT NULL AND servizio IS NOT NULL)),
  CONSTRAINT ck_notizia_ordine_date CHECK (data_dal IS NULL OR data_al IS NULL OR data_al >= data_dal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE voci_menu (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categoria ENUM('antipasti','primi','secondi','contorni','dolci','bevande') NOT NULL,
  nome VARCHAR(150) NOT NULL,
  descrizione TEXT NULL,
  prezzo DECIMAL(8,2) NOT NULL,
  stagionale TINYINT(1) NOT NULL DEFAULT 0,
  disponibile TINYINT(1) NOT NULL DEFAULT 1,
  ordine INT NOT NULL DEFAULT 0,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_menu_categoria (categoria, disponibile, ordine),
  CONSTRAINT ck_menu_prezzo CHECK (prezzo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- STORICO E VERSIONE ----------
CREATE TABLE storico_stati (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  oggetto ENUM('soggiorno','prenotazione_attivita','prenotazione_tavolo','partenza','camera','attivita') NOT NULL,
  oggetto_id BIGINT UNSIGNED NOT NULL,
  stato_precedente VARCHAR(40) NULL,
  stato_nuovo VARCHAR(40) NOT NULL,
  autore_id BIGINT UNSIGNED NULL,
  motivo VARCHAR(400) NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_storico_oggetto (oggetto, oggetto_id, creato_il),
  INDEX idx_storico_autore (autore_id),
  CONSTRAINT fk_storico_autore FOREIGN KEY (autore_id) REFERENCES utenti(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE versioni_schema (
  versione VARCHAR(20) PRIMARY KEY,
  applicata_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO versioni_schema (versione) VALUES ('007');
