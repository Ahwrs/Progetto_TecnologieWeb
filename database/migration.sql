CREATE DATABASE IF NOT EXISTS locanda_montagna
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE locanda_montagna;

-- ============================================================================
-- 1. UTENTI, AUTENTICAZIONE E 2FA
-- ============================================================================

CREATE TABLE utenti (
  
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  email_in_attesa VARCHAR(255) NULL,
  email_verificata_il DATETIME NULL,
  password_hash VARCHAR(255) NOT NULL,
  nome VARCHAR(100) NOT NULL,
  cognome VARCHAR(100) NOT NULL,
  telefono VARCHAR(30) NULL,
  url_avatar VARCHAR(500) NULL,

  -- Autenticazione a due fattori (2FA)
  due_fattori_attivo TINYINT(1) NOT NULL DEFAULT 0,
  metodo_due_fattori ENUM('nessuno', 'totp', 'email') NOT NULL DEFAULT 'nessuno',
  segreto_due_fattori VARCHAR(255) NULL COMMENT 'Cifrato lato applicazione se TOTP',
  due_fattori_confermato_il DATETIME NULL,

  -- Sicurezza accesso e stato account
  ruolo ENUM('cliente', 'staff', 'amministratore') NOT NULL DEFAULT 'cliente',
  stato ENUM('attivo', 'sospeso', 'eliminato') NOT NULL DEFAULT 'attivo',
  tentativi_accesso_falliti INT UNSIGNED NOT NULL DEFAULT 0,
  bloccato_fino_a DATETIME NULL,
  ultimo_accesso_il DATETIME NULL,

  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

) ENGINE=InnoDB;

CREATE TABLE codici_recupero_utente (

  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utente_id BIGINT UNSIGNED NOT NULL,
  hash_codice VARCHAR(255) NOT NULL,
  usato_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_codici_recupero_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE,
  INDEX idx_codici_recupero_utente (utente_id)
  
) ENGINE=InnoDB;

CREATE TABLE token_autenticazione (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utente_id BIGINT UNSIGNED NOT NULL,
  hash_token CHAR(64) NOT NULL UNIQUE COMMENT 'SHA-256 del token casuale',
  scopo ENUM(
    'verifica_email',
    'reset_password',
    'cambio_email',
    'sfida_due_fattori',
    'ricordami'
  ) NOT NULL,
  dati_json JSON NULL COMMENT 'Es. nuova email o dati temporanei',
  scade_il DATETIME NOT NULL,
  utilizzato_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_token_autenticazione_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE,
  INDEX idx_token_utente_scopo (utente_id, scopo),
  INDEX idx_token_scadenza (scade_il)
) ENGINE=InnoDB;

CREATE TABLE sessioni_utente (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utente_id BIGINT UNSIGNED NOT NULL,
  hash_token_sessione CHAR(64) NOT NULL UNIQUE,
  indirizzo_ip VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  ultima_attivita_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  scade_il DATETIME NOT NULL,
  revocata_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sessioni_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE,
  INDEX idx_sessioni_utente (utente_id, revocata_il)
) ENGINE=InnoDB;

-- ============================================================================
-- 2. CAMERE, FOTO E SERVIZI (RELAZIONE N:M NORMALIZZATA)
-- ============================================================================

CREATE TABLE camere (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codice VARCHAR(20) NOT NULL UNIQUE COMMENT 'Es. CAM-101',
  nome VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL UNIQUE,
  descrizione TEXT NOT NULL,
  capienza_adulti TINYINT UNSIGNED NOT NULL DEFAULT 2,
  capienza_bambini TINYINT UNSIGNED NOT NULL DEFAULT 0,
  superficie_mq DECIMAL(5,1) NULL,
  tariffa_base_notte DECIMAL(10,2) NOT NULL,
  attiva TINYINT(1) NOT NULL DEFAULT 1,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE foto_camere (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  camera_id BIGINT UNSIGNED NOT NULL,
  url VARCHAR(500) NOT NULL,
  testo_alternativo VARCHAR(255) NOT NULL COMMENT 'Importante per accessibilità WCAG/ARIA',
  ordine INT NOT NULL DEFAULT 0,
  copertina TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_foto_camere_camera FOREIGN KEY (camera_id) REFERENCES camere(id) ON DELETE CASCADE,
  INDEX idx_foto_camere_camera (camera_id, ordine)
) ENGINE=InnoDB;

CREATE TABLE servizi (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL UNIQUE COMMENT 'Es. Balcone vista monti, Wi-Fi, Sauna privata',
  icona VARCHAR(40) NULL COMMENT 'Es. classe icona o emoji/identificatore UI',
  descrizione VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE camera_servizi (
  camera_id BIGINT UNSIGNED NOT NULL,
  servizio_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (camera_id, servizio_id),
  CONSTRAINT fk_camera_servizi_camera FOREIGN KEY (camera_id) REFERENCES camere(id) ON DELETE CASCADE,
  CONSTRAINT fk_camera_servizi_servizio FOREIGN KEY (servizio_id) REFERENCES servizi(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================================
-- 3. RISTORANTE: MENU ED EVENTI / NEWS GASTRONOMICHE
-- ============================================================================

CREATE TABLE voci_menu (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categoria ENUM('antipasti', 'primi', 'secondi', 'dolci', 'bevande', 'degustazioni') NOT NULL,
  nome VARCHAR(150) NOT NULL,
  descrizione TEXT NULL,
  prezzo DECIMAL(8,2) NOT NULL,
  allergeni VARCHAR(255) NULL,
  stagionale TINYINT(1) NOT NULL DEFAULT 0,
  disponibile TINYINT(1) NOT NULL DEFAULT 1,
  ordine INT NOT NULL DEFAULT 0,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_menu_categoria_disp (categoria, disponibile)
) ENGINE=InnoDB;

CREATE TABLE eventi_ristorante (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titolo VARCHAR(180) NOT NULL,
  slug VARCHAR(200) NOT NULL UNIQUE,
  tipo_evento ENUM('degustazione', 'serata_tema', 'percorso_gastronomico', 'news') NOT NULL,
  riassunto VARCHAR(400) NOT NULL,
  testo TEXT NOT NULL,
  url_immagine VARCHAR(500) NULL,
  immagine_alt VARCHAR(255) NULL,
  data_evento DATE NULL,
  ora_inizio TIME NULL,
  prezzo_persona DECIMAL(8,2) NULL,
  posti_massimi INT UNSIGNED NULL,
  pubblicato TINYINT(1) NOT NULL DEFAULT 1,
  pubblicato_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_eventi_tipo_data (tipo_evento, data_evento, pubblicato)
) ENGINE=InnoDB;

-- ============================================================================
-- 4. ATTIVITÀ DEL TERRITORIO
-- ============================================================================

CREATE TABLE attivita (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titolo VARCHAR(160) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  descrizione_breve VARCHAR(350) NOT NULL,
  descrizione TEXT NOT NULL,
  livello_impegno ENUM('basso', 'medio', 'alto') NOT NULL,
  icona_impegno VARCHAR(32) NOT NULL DEFAULT '🥾' COMMENT 'Es. 🥾, 🚴, 🧗',
  durata_minuti INT UNSIGNED NOT NULL,
  distanza_km DECIMAL(5,2) NULL,
  dislivello_m INT NULL COMMENT 'Dislivello positivo in metri',
  attrezzatura_consigliata TEXT NOT NULL,
  prezzo_persona DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  partecipanti_massimi INT UNSIGNED NULL,
  punto_ritrovo VARCHAR(255) NULL,
  url_immagine VARCHAR(500) NULL,
  immagine_alt VARCHAR(255) NULL,
  attiva TINYINT(1) NOT NULL DEFAULT 1,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_attivita_attiva_impegno (attiva, livello_impegno)
) ENGINE=InnoDB;

-- ============================================================================
-- 5. PRENOTAZIONI UNIFICATE (CAMERE, RISTORANTE/EVENTI, ATTIVITÀ) E PAGAMENTI
-- ============================================================================

CREATE TABLE prenotazioni (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codice_prenotazione VARCHAR(32) NOT NULL UNIQUE COMMENT 'Es. PRN-2026-000123',
  utente_id BIGINT UNSIGNED NOT NULL,
  tipo_prenotazione ENUM('camera', 'ristorante', 'attivita') NOT NULL,

  -- Riferimenti specifici in base a tipo_prenotazione
  camera_id BIGINT UNSIGNED NULL,
  evento_ristorante_id BIGINT UNSIGNED NULL COMMENT 'Valorizzato se la prenotazione riguarda un evento/degustazione',
  attivita_id BIGINT UNSIGNED NULL,

  -- Date e orari
  data_check_in DATE NULL COMMENT 'Per camere o attività',
  data_check_out DATE NULL COMMENT 'Per camere',
  data_ora_prenotazione DATETIME NULL COMMENT 'Per tavolo ristorante, evento o slot attività',
  numero_ospiti TINYINT UNSIGNED NOT NULL DEFAULT 1,

  -- Importi, stato e politica rimborso
  importo_totale DECIMAL(10,2) NOT NULL,
  valuta CHAR(3) NOT NULL DEFAULT 'EUR',
  stato ENUM('in_attesa_pagamento', 'confermata', 'annullata', 'completata', 'rimborsata')
    NOT NULL DEFAULT 'in_attesa_pagamento',
  politica_annullamento_snapshot VARCHAR(255) NULL COMMENT 'Es. Rimborso 100% fino a 48h prima',
  importo_rimborso DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  stato_rimborso ENUM('nessuno', 'idoneo', 'rimborsato_simulato', 'non_rimborsabile')
    NOT NULL DEFAULT 'nessuno',
  note_rimborso VARCHAR(400) NULL,
  annullata_il DATETIME NULL,
  motivo_annullamento VARCHAR(400) NULL,
  note TEXT NULL,

  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  CONSTRAINT fk_prenotazioni_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE RESTRICT,
  CONSTRAINT fk_prenotazioni_camera FOREIGN KEY (camera_id) REFERENCES camere(id) ON DELETE RESTRICT,
  CONSTRAINT fk_prenotazioni_evento FOREIGN KEY (evento_ristorante_id) REFERENCES eventi_ristorante(id) ON DELETE RESTRICT,
  CONSTRAINT fk_prenotazioni_attivita FOREIGN KEY (attivita_id) REFERENCES attivita(id) ON DELETE RESTRICT,

  INDEX idx_prenotazioni_utente_tipo_stato (utente_id, tipo_prenotazione, stato),
  INDEX idx_prenotazioni_camera_date (camera_id, data_check_in, data_check_out, stato),
  INDEX idx_prenotazioni_evento (evento_ristorante_id, stato),
  INDEX idx_prenotazioni_attivita_data (attivita_id, data_check_in, stato)
) ENGINE=InnoDB;

CREATE TABLE pagamenti (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  prenotazione_id BIGINT UNSIGNED NOT NULL,
  riferimento_transazione VARCHAR(64) NOT NULL UNIQUE COMMENT 'Es. SIM-PAY-987654',
  simulato TINYINT(1) NOT NULL DEFAULT 1,
  provider VARCHAR(50) NOT NULL DEFAULT 'gateway_simulato' COMMENT 'In futuro stripe, paypal, ecc.',
  metodo ENUM('carta_simulata', 'bonifico_simulato', 'in_struttura') NOT NULL DEFAULT 'carta_simulata',
  dettagli_mascherati VARCHAR(64) NULL COMMENT 'Es. VISA •••• 4242',
  importo DECIMAL(10,2) NOT NULL,
  valuta CHAR(3) NOT NULL DEFAULT 'EUR',
  stato ENUM('in_attesa', 'riuscito', 'fallito', 'rimborsato', 'parzialmente_rimborsato')
    NOT NULL DEFAULT 'in_attesa',
  importo_rimborso DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  pagato_il DATETIME NULL,
  rimborsato_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  CONSTRAINT fk_pagamenti_prenotazione FOREIGN KEY (prenotazione_id) REFERENCES prenotazioni(id) ON DELETE CASCADE,
  INDEX idx_pagamenti_prenotazione (prenotazione_id, stato)
) ENGINE=InnoDB;

-- ============================================================================
-- 6. ITINERARI PERSONALIZZATI E ATTIVITÀ ASSOCIATE
-- ============================================================================

CREATE TABLE itinerari (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utente_id BIGINT UNSIGNED NOT NULL,
  titolo VARCHAR(160) NOT NULL,
  descrizione TEXT NULL,
  data_inizio DATE NULL,
  numero_giorni SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  ultimo_export_pdf_il DATETIME NULL,
  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  CONSTRAINT fk_itinerari_utente FOREIGN KEY (utente_id) REFERENCES utenti(id) ON DELETE CASCADE,
  INDEX idx_itinerari_utente (utente_id, aggiornato_il)
) ENGINE=InnoDB;

CREATE TABLE voci_itinerario (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  itinerario_id BIGINT UNSIGNED NOT NULL,
  attivita_id BIGINT UNSIGNED NOT NULL,
  numero_giorno SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Giorno 1..N dell itinerario',
  ordine INT NOT NULL DEFAULT 0 COMMENT 'Ordine nella giornata',
  ora_prevista TIME NULL,
  note_personalizzate VARCHAR(400) NULL,

  -- Collegamento opzionale e disaccoppiato a una prenotazione di attività
  prenotazione_id BIGINT UNSIGNED NULL,

  creato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aggiornato_il DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  CONSTRAINT fk_voci_itinerario_itinerario FOREIGN KEY (itinerario_id) REFERENCES itinerari(id) ON DELETE CASCADE,
  CONSTRAINT fk_voci_itinerario_attivita FOREIGN KEY (attivita_id) REFERENCES attivita(id) ON DELETE RESTRICT,
  CONSTRAINT fk_voci_itinerario_prenotazione FOREIGN KEY (prenotazione_id) REFERENCES prenotazioni(id) ON DELETE SET NULL,

  INDEX idx_voci_itinerario_ordine (itinerario_id, numero_giorno, ordine),
  INDEX idx_voci_itinerario_prenotazione (prenotazione_id)
) ENGINE=InnoDB;