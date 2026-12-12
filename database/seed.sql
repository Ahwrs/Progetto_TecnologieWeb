-- ============================================================================
-- SCRIPT DI POPOLAMENTO (SEED) - LOCANDA DI MONTAGNA
-- ============================================================================
USE locanda_montagna;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE voci_itinerario;
TRUNCATE TABLE itinerari;
TRUNCATE TABLE pagamenti;
TRUNCATE TABLE prenotazioni;
TRUNCATE TABLE attivita;
TRUNCATE TABLE eventi_ristorante;
TRUNCATE TABLE voci_menu;
TRUNCATE TABLE camera_servizi;
TRUNCATE TABLE servizi;
TRUNCATE TABLE foto_camere;
TRUNCATE TABLE camere;
TRUNCATE TABLE sessioni_utente;
TRUNCATE TABLE token_autenticazione;
TRUNCATE TABLE codici_recupero_utente;
TRUNCATE TABLE utenti;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. UTENTI DI PROVA
-- Nota: password_hash corrisponde a 'Password123!' (bcrypt compatibile PHP password_verify)
-- ============================================================================
INSERT INTO utenti (
  id, email, email_verificata_il, password_hash, nome, cognome, telefono,
  due_fattori_attivo, metodo_due_fattori, ruolo, stato, ultimo_accesso_il
) VALUES
(1, 'admin@locandamontagna.it', '2026-01-10 09:00:00', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marco', 'Bianchi', '+39 340 1112233', 0, 'nessuno', 'amministratore', 'attivo', '2026-12-08 18:30:00'),
(2, 'giulia.rossi@example.it', '2026-03-15 14:20:00', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Giulia', 'Rossi', '+39 347 4455667', 0, 'nessuno', 'cliente', 'attivo', '2026-12-09 10:15:00'),
(3, 'luca.verdi@example.it', '2026-05-02 11:05:00', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Luca', 'Verdi', '+39 333 9876543', 1, 'email', 'cliente', 'attivo', '2026-12-07 21:00:00');

-- ============================================================================
-- 2. CAMERE, FOTO E SERVIZI
-- ============================================================================
INSERT INTO camere (
  id, codice, nome, slug, descrizione, capienza_adulti, capienza_bambini, superficie_mq, tariffa_base_notte, attiva
) VALUES
(1, 'CAM-101', 'Camera Larice', 'camera-larice', 'Accogliente camera matrimoniale rivestita in legno di larice locale, con vista diretta sulle cime dolomitiche e atmosfera calda di montagna.', 2, 0, 22.5, 115.00, 1),
(2, 'CAM-102', 'Suite Abete Rosso', 'suite-abete-rosso', 'Ampia suite su due livelli con zona giorno, stufa in maiolica tradizionale e grande terrazza panoramica esposta a sud.', 2, 2, 42.0, 195.00, 1),
(3, 'CAM-201', 'Junior Suite Stella Alpina', 'junior-suite-stella-alpina', 'Camera luminosa ideale per coppie o piccole famiglie, arredata in stile alpino contemporaneo con angolo lettura e bagno con doccia emozionale.', 2, 1, 31.0, 150.00, 1),
(4, 'CAM-202', 'Camera Familiare Cirmolo', 'camera-familiare-cirmolo', 'Spaziosa camera quadrupla in profumato legno di cirmolo, perfetta per chi cerca riposo rigenerante dopo le escursioni.', 4, 1, 38.0, 175.00, 1);

INSERT INTO foto_camere (id, camera_id, url, testo_alternativo, ordine, copertina) VALUES
(1, 1, '/assets/img/camere/larice-1.jpg', 'Camera matrimoniale Larice con testiera in legno naturale e finestra sulle montagne', 1, 1),
(2, 1, '/assets/img/camere/larice-2.jpg', 'Bagno privato della Camera Larice con rivestimenti in pietra locale', 2, 0),
(3, 2, '/assets/img/camere/abete-1.jpg', 'Zona giorno della Suite Abete Rosso con stufa in maiolica e divano', 1, 1),
(4, 2, '/assets/img/camere/abete-2.jpg', 'Terrazza panoramica della Suite Abete Rosso al tramonto', 2, 0),
(5, 3, '/assets/img/camere/stella-1.jpg', 'Junior Suite Stella Alpina con letto matrimoniale e poltrona lettura', 1, 1),
(6, 4, '/assets/img/camere/cirmolo-1.jpg', 'Camera Familiare Cirmolo con letto matrimoniale e letti singoli in legno', 1, 1);

INSERT INTO servizi (id, nome, icona, descrizione) VALUES
(1, 'Wi-Fi ad alta velocità', 'wifi', 'Connessione fibra gratuita in tutta la camera'),
(2, 'Balcone panoramico', 'balcone', 'Affaccio diretto sulla valle e sulle vette'),
(3, 'Sauna privata', 'sauna', 'Cabina sauna finlandese ad uso esclusivo'),
(4, 'Colazione inclusa', 'colazione', 'Buffet dolce e salato con prodotti a km 0'),
(5, 'Deposito sci e bici', 'deposito', 'Locale riscaldato con rastrelliere e ricarica e-bike'),
(6, 'Bollitore e tisane alpine', 'tisane', 'Selezione di infusi di erbe di montagna');

INSERT INTO camera_servizi (camera_id, servizio_id) VALUES
(1, 1), (1, 4), (1, 5), (1, 6),
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 6),
(3, 1), (3, 2), (3, 4), (3, 5), (3, 6),
(4, 1), (4, 4), (4, 5), (4, 6);

-- ============================================================================
-- 3. RISTORANTE: MENU ED EVENTI / NEWS
-- ============================================================================
INSERT INTO voci_menu (id, categoria, nome, descrizione, prezzo, allergeni, stagionale, disponibile, ordine) VALUES
(1, 'antipasti', 'Tagliere del Malgaro', 'Selezione di formaggi di malga stagionati, speck affumicato al ginepro, confettura di mirtilli rossi e pane di segale.', 14.50, 'Glutine, Latte', 0, 1, 1),
(2, 'antipasti', 'Carpaccio di Cervo Marinato', 'Carne di cervo marinata alle erbe alpine, scaglie di formaggio vecchio, noci e emulsione al pino mugo.', 16.00, 'Latte, Frutta a guscio', 1, 1, 2),
(3, 'primi', 'Canederli allo Speck in Brodo di Manzo', 'Tre canederli tradizionali serviti in brodo ristretto con erba cipollina fresca.', 13.00, 'Glutine, Uova, Latte, Sedano', 0, 1, 1),
(4, 'primi', 'Tagliatelle fatte in casa al Ragù di Capriolo', 'Pasta fresca all''uovo trafilata al bronzo con ragù lento di selvaggina e bacche di ginepro.', 15.50, 'Glutine, Uova, Sedano', 1, 1, 2),
(5, 'secondi', 'Polenta di Storo e Funghi Porcini', 'Polenta gialla cotta nel paiolo di rame con porcini trifolati e formaggio fuso di alpeggio.', 17.00, 'Latte', 1, 1, 1),
(6, 'secondi', 'Guancia di Manzo Brasata al Teroldego', 'Cottura lenta per 6 ore nel vino rosso trentino, accompagnata da purè di patate di montagna.', 21.00, 'Latte, Solfiti', 0, 1, 2),
(7, 'dolci', 'Strudel di Mele della Val di Non', 'Pasta sfoglia sottile ripiena di mele renette, uvetta, pinoli e cannella, servito tiepido con salsa alla vaniglia.', 7.50, 'Glutine, Uova, Latte, Frutta a guscio', 0, 1, 1),
(8, 'bevande', 'Calice di Teroldego Rotaliano DOC', 'Vino rosso strutturato del territorio, ideale per carni rosse e formaggi stagionati.', 6.50, 'Solfiti', 0, 1, 1),
(9, 'degustazioni', 'Percorso Degustazione "Sapori d''Alta Quota"', 'Menu completo di 4 portate dall''antipasto al dolce con abbinamento di formaggi d''alpeggio.', 42.00, 'Glutine, Uova, Latte, Frutta a guscio', 1, 1, 1);

INSERT INTO eventi_ristorante (
  id, titolo, slug, tipo_evento, riassunto, testo, url_immagine, immagine_alt,
  data_evento, ora_inizio, prezzo_persona, posti_massimi, pubblicato, pubblicato_il
) VALUES
(1, 'Degustazione Formaggi di Malga e Vini Alpini', 'degustazione-formaggi-malga', 'degustazione',
 'Una serata dedicata ai migliori formaggi d''alpeggio abbinati a quattro etichette di montagna.',
 'In compagnia di un casaro locale e del nostro sommelier, assaggeremo 5 stagionature di formaggi di malga accompagnati da mieli di rododendro, mostarde artigianali e 4 calici selezionati.',
 '/assets/img/ristorante/evento-formaggi.jpg', 'Tagliere con formaggi stagionati e calici di vino rosso sul tavolo in legno',
 '2026-12-20', '20:00:00', 38.00, 24, 1, '2026-11-25 10:00:00'),
(2, 'Cena a Tema: Antiche Ricette del Bosco d''Inverno', 'cena-antiche-ricette-bosco', 'serata_tema',
 'Menu speciale a lume di candela ispirato alla cucina tradizionale dei rifugi storici.',
 'Un viaggio gastronomico tra zuppe d''orzo, selvaggina, erbe spontanee essiccate e dolci speziati della tradizione alpina invernale.',
 '/assets/img/ristorante/evento-bosco.jpg', 'Sala del ristorante illuminata con piatti tradizionali di montagna',
 '2026-12-28', '19:30:00', 48.00, 30, 1, '2026-12-01 09:30:00'),
(3, 'Nuovo Menu Invernale e Orari delle Festività', 'nuovo-menu-invernale-2026', 'news',
 'Scopri i nuovi piatti di stagione e gli orari di apertura del ristorante per le vacanze.',
 'Da questa settimana è attivo il nuovo menu invernale con ingredienti forniti dai produttori della valle. Il ristorante rimane aperto tutti i giorni a pranzo (12:00-14:30) e a cena (19:00-22:00).',
 '/assets/img/ristorante/news-menu.jpg', 'Piatto di tagliatelle ai funghi porcini appena impiattato',
 NULL, NULL, NULL, NULL, 1, '2026-12-05 12:00:00');

-- ============================================================================
-- 4. ATTIVITÀ DEL TERRITORIO
-- ============================================================================
INSERT INTO attivita (
  id, titolo, slug, descrizione_breve, descrizione, livello_impegno, icona_impegno,
  durata_minuti, distanza_km, dislivello_m, attrezzatura_consigliata, prezzo_persona,
  partecipanti_massimi, punto_ritrovo, url_immagine, immagine_alt, attiva
) VALUES
(1, 'Passeggiata Panoramica al Lago Alpino', 'passeggiata-lago-alpino',
 'Facile camminata nel bosco di abeti fino alle sponde del lago ghiacciato.',
 'Itinerario ad anello adatto a tutti, tra abeti secolari e radure soleggiate, con sosta panoramica sul lago alpino e spiegazione della flora locale.',
 'basso', '🥾', 150, 5.40, 180, 'Scarponcini da trekking impermeabili, giacca antivento, borraccia da 1L, guanti e berretto.', 15.00, 15,
 'Ingresso principale della Locanda', '/assets/img/attivita/lago-alpino.jpg', 'Sentiero innevato tra gli abeti verso il lago alpino', 1),
(2, 'Tour in E-MTB sui Sentieri dei Pascoli', 'tour-emtb-pascoli',
 'Escursione guidata in mountain bike elettrica tra malghe e strade forestali panoramici.',
 'Percorso vario su strade forestali e mulattiere ben battute con vista aperta sull''intera catena montuosa. Noleggio e-bike e casco inclusi su richiesta.',
 'medio', '🚴', 210, 24.50, 620, 'Abbigliamento tecnico traspirante, guanti da ciclismo, occhiali protettivi, zainetto leggero.', 45.00, 10,
 'Deposito Bici della Locanda', '/assets/img/attivita/emtb-pascoli.jpg', 'Ciclista su e-mountain bike lungo un sentiero panoramico di montagna', 1),
(3, 'Ascesa alla Cima del Corno Grande', 'ascesa-cima-corno-grande',
 'Trekking impegnativo fino a 2.450 metri di quota con vista a 360 gradi sulle vette.',
 'Salita tecnica accompagnati da guida alpina lungo creste rocciose e ghiaioni d''alta quota. Richiede buon allenamento aerobico e passo sicuro.',
 'alto', '🧗', 360, 13.80, 1150, 'Scarponi rigidi da alta montagna, bastoncini da trekking, guscio impermeabile, pile termico, almeno 2L d''acqua.', 60.00, 8,
 'Parcheggio Passo delle Croci (navetta inclusa)', '/assets/img/attivita/corno-grande.jpg', 'Escursionista in cresta verso la vetta rocciosa', 1),
(4, 'Ciaspolata al Tramonto nel Bosco Silenzioso', 'ciaspolata-tramonto-bosco',
 'Escursione con racchette da neve al crepuscolo con vin brulé finale in malga.',
 'Camminata suggestiva sulla neve fresca accompagnati da guida naturalistica mentre il sole cala dietro le cime, con rientro con lampade frontali.',
 'basso', '❄️', 180, 6.00, 240, 'Scarponi alti impermeabili, pantaloni da neve o ghette, giacca pesante, guanti e berretto (ciaspole e frontalino forniti).', 28.00, 12,
 'Terrazza della Locanda', '/assets/img/attivita/ciaspolata.jpg', 'Gruppo con ciaspole sulla neve al tramonto tra i pini', 1);

-- ============================================================================
-- 5. PRENOTAZIONI E PAGAMENTI SIMULATI
-- ============================================================================
INSERT INTO prenotazioni (
  id, codice_prenotazione, utente_id, tipo_prenotazione,
  camera_id, evento_ristorante_id, attivita_id,
  data_check_in, data_check_out, data_ora_prenotazione, numero_ospiti,
  importo_totale, valuta, stato,
  politica_annullamento_snapshot, importo_rimborso, stato_rimborso, note
) VALUES
-- Prenotazione Camera confermata per Giulia Rossi
(1, 'PRN-2026-000101', 2, 'camera',
 2, NULL, NULL,
 '2026-12-19', '2026-12-22', NULL, 2,
 585.00, 'EUR', 'confermata',
 'Rimborso 100% fino a 48 ore prima del check-in', 0.00, 'nessuno', 'Arrivo previsto verso le 16:30'),

-- Prenotazione Evento Ristorante confermata per Giulia Rossi
(2, 'PRN-2026-000102', 2, 'ristorante',
 NULL, 1, NULL,
 NULL, NULL, '2026-12-20 20:00:00', 2,
 76.00, 'EUR', 'confermata',
 'Rimborso 100% fino a 24 ore prima dell''evento', 0.00, 'nessuno', 'Un ospite intollerante al lattosio (solo formaggi stagionati)'),

-- Prenotazione Attività confermata per Giulia Rossi (collegata all'itinerario)
(3, 'PRN-2026-000103', 2, 'attivita',
 NULL, NULL, 1,
 '2026-12-20', NULL, '2026-12-20 09:30:00', 2,
 30.00, 'EUR', 'confermata',
 'Rimborso 100% fino a 24 ore prima dell''attività', 0.00, 'nessuno', NULL),

-- Prenotazione Camera annullata con rimborso simulato per Luca Verdi
(4, 'PRN-2026-000104', 3, 'camera',
 1, NULL, NULL,
 '2026-12-12', '2026-12-14', NULL, 2,
 230.00, 'EUR', 'rimborsata',
 'Rimborso 100% fino a 48 ore prima del check-in', 230.00, 'rimborsato_simulato', 'Annullata per cambio programma');

UPDATE prenotazioni
SET annullata_il = '2026-12-05 15:10:00',
    motivo_annullamento = 'Impegno lavorativo imprevisto',
    note_rimborso = 'Rimborso integrale accreditato sul metodo simulato'
WHERE id = 4;

INSERT INTO pagamenti (
  id, prenotazione_id, riferimento_transazione, simulato, provider, metodo,
  dettagli_mascherati, importo, valuta, stato, importo_rimborso, pagato_il, rimborsato_il
) VALUES
(1, 1, 'SIM-PAY-20261201-01', 1, 'gateway_simulato', 'carta_simulata', 'VISA •••• 4242', 585.00, 'EUR', 'riuscito', 0.00, '2026-12-01 11:20:00', NULL),
(2, 2, 'SIM-PAY-20261201-02', 1, 'gateway_simulato', 'carta_simulata', 'VISA •••• 4242', 76.00, 'EUR', 'riuscito', 0.00, '2026-12-01 11:25:00', NULL),
(3, 3, 'SIM-PAY-20261202-03', 1, 'gateway_simulato', 'carta_simulata', 'VISA •••• 4242', 30.00, 'EUR', 'riuscito', 0.00, '2026-12-02 17:40:00', NULL),
(4, 4, 'SIM-PAY-20261128-04', 1, 'gateway_simulato', 'carta_simulata', 'MASTERCARD •••• 8899', 230.00, 'EUR', 'rimborsato', 230.00, '2026-11-28 09:15:00', '2026-12-05 15:12:00');

-- ============================================================================
-- 6. ITINERARI PERSONALIZZATI E VOCI ITINERARIO
-- ============================================================================
INSERT INTO itinerari (id, utente_id, titolo, descrizione, data_inizio, numero_giorni) VALUES
(1, 2, 'Weekend Relax & Neve sulle Dolomiti',
 'Programma di 3 giorni tra camminate leggere, ciaspolata al tramonto e degustazione in locanda.',
 '2026-12-19', 3);

INSERT INTO voci_itinerario (
  id, itinerario_id, attivita_id, numero_giorno, ordine, ora_prevista, note_personalizzate, prenotazione_id
) VALUES
(1, 1, 4, 1, 1, '16:30:00', 'Subito dopo il check-in, ricordare di ritirare le ciaspole in reception.', NULL),
(2, 1, 1, 2, 1, '09:30:00', 'Attività già prenotata; portare thermos con tè caldo.', 3),
(3, 1, 2, 3, 1, '10:00:00', 'Da valutare in base al meteo della domenica mattina.', NULL);