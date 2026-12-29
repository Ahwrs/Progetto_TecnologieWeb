-- Eseguire UNA sola volta, dopo 01_schema.sql
SET NAMES utf8mb4;
START TRANSACTION;

-- Account richiesti per la correzione: user/user e admin/admin.
-- Non sono email valide, quindi la registrazione non puo' crearne altri simili.
INSERT INTO utenti (id, email, email_verificata_il, password_hash, nome, cognome, ruolo) VALUES
(1, 'admin', '2026-12-24 12:00:00', '$2y$12$fg3HtyXi3w9ASgCdzs8f/eHU0antx1PPKkxp8e/u78ojUhl7uoj6G', 'Admin', 'Locanda', 'admin'),
(2, 'user', '2026-12-24 12:00:00', '$2y$12$f2pP4zBJzX3bsdq8BH15u.kHBfaUUCvzskYetsqxtdEebOAE35Q5a', 'Utente', 'Prova', 'cliente');

INSERT INTO voci_menu (categoria, nome, descrizione, prezzo, ordine) VALUES
('antipasti', 'Tagliere di salumi e formaggi', 'Speck, salame, formaggio di malga, miele, pane', 14, 1),
('antipasti', 'Polenta e funghi', 'Farina di mais, funghi, burro, prezzemolo', 10, 2),
('antipasti', 'Carpaccio di manzo', 'Manzo, rucola, grana, limone, olio d''oliva', 12, 3),
('antipasti', 'Bruschette miste', 'Pane, pomodoro, basilico, aglio, olio d''oliva', 8, 4),
('primi', 'Canederli in brodo', 'Pane, uova, latte, speck, cipolla, farina, prezzemolo, brodo di manzo', 12, 1),
('primi', 'Tagliatelle ai funghi porcini', 'Farina, uova, funghi porcini, burro, aglio, prezzemolo', 14, 2),
('primi', 'Gnocchi al ragù', 'Patate, farina, uova, carne di manzo, pomodoro, carota, sedano, cipolla', 13, 3),
('primi', 'Lasagne al forno', 'Pasta all''uovo, ragù di manzo, besciamella, grana', 13, 4),
('primi', 'Risotto ai funghi', 'Riso, funghi, burro, cipolla, brodo vegetale, grana', 14, 5),
('secondi', 'Tagliata di manzo', 'Manzo, rosmarino, sale grosso, olio d''oliva', 20, 1),
('secondi', 'Trota alla griglia', 'Trota, limone, prezzemolo, olio d''oliva, sale', 18, 2),
('secondi', 'Cotoletta alla milanese', 'Vitello, uova, pangrattato, burro', 16, 3),
('secondi', 'Costine di maiale al forno', 'Maiale, rosmarino, aglio, vino bianco', 17, 4),
('secondi', 'Spezzatino con polenta', 'Manzo, cipolla, carota, sedano, vino rosso, farina di mais', 16, 5),
('contorni', 'Patate al forno', 'Patate, rosmarino, sale, olio d''oliva', 5, 1),
('contorni', 'Verdure grigliate', 'Zucchine, peperoni, melanzane, olio d''oliva, sale', 6, 2),
('contorni', 'Funghi trifolati', 'Funghi, aglio, prezzemolo, olio d''oliva', 6, 3),
('contorni', 'Insalata mista', 'Lattuga, pomodoro, carote, olio d''oliva, aceto', 5, 4),
('dolci', 'Strudel di mele', 'Mele, farina, burro, uvetta, pinoli, cannella, zucchero', 7, 1),
('dolci', 'Tiramisù', 'Mascarpone, uova, savoiardi, caffè, zucchero, cacao', 6, 2),
('dolci', 'Panna cotta ai frutti di bosco', 'Panna, latte, zucchero, gelatina, frutti di bosco', 6, 3),
('dolci', 'Torta di mele', 'Mele, farina, uova, burro, zucchero', 6, 4),
('bevande', 'Vino rosso, calice', NULL, 4, 1),
('bevande', 'Vino rosso, bottiglia', NULL, 18, 2),
('bevande', 'Vino bianco, calice', NULL, 4, 3),
('bevande', 'Vino bianco, bottiglia', NULL, 18, 4),
('bevande', 'Birra artigianale', '33 cl', 5, 5),
('bevande', 'Bibite in lattina', '33 cl', 3, 6),
('bevande', 'Acqua naturale o frizzante', '50 cl', 2, 7),
('bevande', 'Caffè', 'Espresso', 1.5, 8),
('bevande', 'Grappa', '4 cl', 4, 9);

INSERT INTO attivita (id, titolo, tipo, descrizione, livello_impegno, durata_minuti, distanza_km, dislivello_m, attrezzatura_consigliata, prezzo_persona, punto_ritrovo, url_immagine, immagine_alt) VALUES
(1, 'Passeggiata Panoramica al Lago Alpino', 'a_piedi', 'Facile camminata nel bosco di abeti fino alle sponde del lago ghiacciato.', 'basso', 150, 5.4, 180, 'Scarponcini da trekking impermeabili, giacca antivento, borraccia da 1L, guanti e berretto.', 15, 'Ingresso principale della Locanda', 'resources/img/attivita.webp', 'Escursionista con zaino davanti a un lago tra le montagne'),
(2, 'Tour in E-MTB sui Sentieri dei Pascoli', 'bici', 'Escursione guidata in mountain bike elettrica tra malghe e strade forestali panoramiche.', 'medio', 210, 24.5, 620, 'Abbigliamento tecnico traspirante, guanti da ciclismo, occhiali protettivi, zainetto leggero.', 45, 'Deposito Bici della Locanda', 'resources/img/attivita.webp', 'Escursionista con zaino davanti a un lago tra le montagne'),
(3, 'Ascesa alla Cima Pratello', 'a_piedi', 'Trekking impegnativo fino a 2.450 metri di quota con vista a 360 gradi sulle vette.', 'alto', 360, 13.8, 1150, 'Scarponi rigidi da alta montagna, bastoncini da trekking, guscio impermeabile, pile termico, almeno 2L d''acqua.', 60, 'Parcheggio Passo delle Croci (navetta inclusa)', 'resources/img/attivita.webp', 'Escursionista con zaino davanti a un lago tra le montagne'),
(4, 'Ciaspolata al Tramonto nel Bosco Silenzioso', 'neve', 'Escursione con racchette da neve al crepuscolo con vin brulé finale in malga.', 'basso', 180, 6.0, 240, 'Scarponi alti impermeabili, pantaloni da neve o ghette, giacca pesante, guanti e berretto (ciaspole e frontalino forniti).', 28, 'Terrazza della Locanda', 'resources/img/attivita.webp', 'Escursionista con zaino davanti a un lago tra le montagne'),
(5, 'Degustazione Formaggi di Malga e Vini Alpini', 'sapori_locali', 'Una serata dedicata ai migliori formaggi d''alpeggio abbinati a quattro etichette di montagna.', 'basso', 120, NULL, NULL, NULL, 38, 'Ingresso principale della Locanda', 'resources/img/attivita.webp', 'Escursionista con zaino davanti a un lago tra le montagne'),
(6, 'Tour dei Passi Alpini', 'moto', 'Tornanti panoramici e soste fotografiche lungo i passi più belli.', 'medio', 300, 90, NULL, 'Moto propria, casco omologato, giacca con protezioni, guanti e abbigliamento antipioggia.', 35, 'Parcheggio della Locanda', 'resources/img/attivita.webp', 'Escursionista con zaino davanti a un lago tra le montagne');

INSERT INTO attivita_stagioni (attivita_id, stagione) VALUES
(1, 'inverno'),
(2, 'primavera'),
(2, 'estate'),
(2, 'autunno'),
(3, 'estate'),
(3, 'autunno'),
(4, 'inverno'),
(5, 'primavera'),
(5, 'estate'),
(5, 'autunno'),
(5, 'inverno'),
(6, 'estate');

-- Partenze di esempio, modificabili dalla pagina admin
INSERT INTO partenze (attivita_id, inizio, fine, posti_totali) VALUES
(1, '2027-01-02 09:30:00', '2027-01-02 12:00:00', 15),
(1, '2027-01-09 09:30:00', '2027-01-09 12:00:00', 15),
(1, '2027-01-16 09:30:00', '2027-01-16 12:00:00', 15),
(1, '2027-01-23 09:30:00', '2027-01-23 12:00:00', 15),
(1, '2027-01-30 09:30:00', '2027-01-30 12:00:00', 15),
(1, '2027-02-06 09:30:00', '2027-02-06 12:00:00', 15),
(1, '2027-02-13 09:30:00', '2027-02-13 12:00:00', 15),
(1, '2027-02-20 09:30:00', '2027-02-20 12:00:00', 15),
(1, '2027-02-27 09:30:00', '2027-02-27 12:00:00', 15),
(4, '2027-01-01 16:30:00', '2027-01-01 19:30:00', 12),
(4, '2027-01-08 16:30:00', '2027-01-08 19:30:00', 12),
(4, '2027-01-15 16:30:00', '2027-01-15 19:30:00', 12),
(4, '2027-01-22 16:30:00', '2027-01-22 19:30:00', 12),
(4, '2027-01-29 16:30:00', '2027-01-29 19:30:00', 12),
(4, '2027-02-05 16:30:00', '2027-02-05 19:30:00', 12),
(4, '2027-02-12 16:30:00', '2027-02-12 19:30:00', 12),
(4, '2027-02-19 16:30:00', '2027-02-19 19:30:00', 12),
(4, '2027-02-26 16:30:00', '2027-02-26 19:30:00', 12),
(5, '2027-01-07 18:00:00', '2027-01-07 20:00:00', 24),
(5, '2027-01-14 18:00:00', '2027-01-14 20:00:00', 24),
(5, '2027-01-21 18:00:00', '2027-01-21 20:00:00', 24),
(5, '2027-01-28 18:00:00', '2027-01-28 20:00:00', 24),
(5, '2027-02-04 18:00:00', '2027-02-04 20:00:00', 24),
(5, '2027-02-11 18:00:00', '2027-02-11 20:00:00', 24),
(5, '2027-02-18 18:00:00', '2027-02-18 20:00:00', 24),
(5, '2027-02-25 18:00:00', '2027-02-25 20:00:00', 24),
(2, '2027-05-01 09:00:00', '2027-05-01 12:30:00', 10),
(2, '2027-05-08 09:00:00', '2027-05-08 12:30:00', 10),
(2, '2027-05-15 09:00:00', '2027-05-15 12:30:00', 10),
(2, '2027-05-22 09:00:00', '2027-05-22 12:30:00', 10),
(2, '2027-05-29 09:00:00', '2027-05-29 12:30:00', 10),
(2, '2027-06-05 09:00:00', '2027-06-05 12:30:00', 10),
(2, '2027-06-12 09:00:00', '2027-06-12 12:30:00', 10),
(2, '2027-06-19 09:00:00', '2027-06-19 12:30:00', 10),
(2, '2027-06-26 09:00:00', '2027-06-26 12:30:00', 10),
(3, '2027-07-04 07:00:00', '2027-07-04 13:00:00', 8),
(3, '2027-07-11 07:00:00', '2027-07-11 13:00:00', 8),
(3, '2027-07-18 07:00:00', '2027-07-18 13:00:00', 8),
(3, '2027-07-25 07:00:00', '2027-07-25 13:00:00', 8),
(3, '2027-08-01 07:00:00', '2027-08-01 13:00:00', 8),
(3, '2027-08-08 07:00:00', '2027-08-08 13:00:00', 8),
(3, '2027-08-15 07:00:00', '2027-08-15 13:00:00', 8),
(3, '2027-08-22 07:00:00', '2027-08-22 13:00:00', 8),
(3, '2027-08-29 07:00:00', '2027-08-29 13:00:00', 8),
(6, '2027-07-03 09:00:00', '2027-07-03 14:00:00', 6),
(6, '2027-07-10 09:00:00', '2027-07-10 14:00:00', 6),
(6, '2027-07-17 09:00:00', '2027-07-17 14:00:00', 6),
(6, '2027-07-24 09:00:00', '2027-07-24 14:00:00', 6),
(6, '2027-07-31 09:00:00', '2027-07-31 14:00:00', 6),
(6, '2027-08-07 09:00:00', '2027-08-07 14:00:00', 6),
(6, '2027-08-14 09:00:00', '2027-08-14 14:00:00', 6),
(6, '2027-08-21 09:00:00', '2027-08-21 14:00:00', 6),
(6, '2027-08-28 09:00:00', '2027-08-28 14:00:00', 6);

INSERT INTO notizie (slug, titolo, tipo, testo, data_dal, data_al, servizio, pubblicata, pubblicata_il) VALUES
('cena-d-inverno-2026', 'Cena d''inverno', 'evento', 'Menu di quattro portate con i prodotti della nostra azienda e le ricette della tradizione trentina.', '2026-12-12', '2026-12-12', 'cena', 1, '2026-12-01 10:00:00'),
('mercatino-prodotti-malga-2026', 'Mercatino dei prodotti di malga', 'evento', 'Formaggi, miele, salumi e confetture della nostra azienda, in vendita in sala dalle 10 alle 17.', '2026-12-20', '2026-12-20', 'pranzo', 1, '2026-12-05 10:00:00'),
('vigilia-di-natale-2026', 'Vigilia di Natale', 'evento', 'Menu speciale su prenotazione, fino a esaurimento dei posti.', '2026-12-24', '2026-12-24', 'cena', 1, '2026-12-10 10:00:00'),
('cenone-san-silvestro-2026', 'Cenone di San Silvestro', 'evento', 'Sei portate e brindisi di mezzanotte.', '2026-12-31', '2026-12-31', 'cena', 1, '2026-12-15 10:00:00'),
('pranzo-epifania-2027', 'Pranzo dell''Epifania', 'evento', 'Menu della festa con piatti della tradizione e dolci fatti in casa.', '2027-01-06', '2027-01-06', 'pranzo', 1, '2026-12-20 10:00:00'),
('chiusura-ammodernamenti-gennaio-2027', 'Ristorante chiuso per ammodernamenti', 'chiusura', 'Il ristorante resta chiuso dall''11 al 13 gennaio 2027 per lavori di ammodernamento.', '2027-01-11', '2027-01-13', 'entrambi', 1, '2026-12-24 10:00:00');

-- Turni a 0 coperti per la chiusura di esempio
INSERT INTO turni (data, servizio, coperti_massimi) VALUES
('2027-01-11', 'pranzo', 0),
('2027-01-11', 'cena', 0),
('2027-01-12', 'pranzo', 0),
('2027-01-12', 'cena', 0),
('2027-01-13', 'pranzo', 0),
('2027-01-13', 'cena', 0);

COMMIT;
