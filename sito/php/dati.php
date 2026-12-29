<?php
declare(strict_types=1);

// Lettura di camere, attività, menu e news dal database, e formati per mostrarli.
// Le regole di disponibilità sono spiegate in db/ISTRUZIONI.md.

const LUCI = [
    'est' => 'Alba sulle cime',
    'sud' => 'Luce tutto il giorno',
    'ovest' => 'Tramonto sui monti',
];

const TIPI_ATTIVITA = [
    'a_piedi' => 'A piedi',
    'bici' => 'In bici',
    'moto' => 'In moto',
    'neve' => 'Sulla neve',
    'sapori_locali' => 'Sapori locali',
];

const LIVELLI_IMPEGNO = [
    'basso' => 'Facile',
    'medio' => 'Media',
    'alto' => 'Difficile',
];

const STAGIONI = [
    'primavera' => 'Primavera',
    'estate' => 'Estate',
    'autunno' => 'Autunno',
    'inverno' => 'Inverno',
];

const CATEGORIE_MENU = [
    'antipasti' => 'Antipasti',
    'primi' => 'Primi',
    'secondi' => 'Secondi',
    'contorni' => 'Contorni',
    'dolci' => 'Dolci',
    'bevande' => 'Bevande',
];

const NOTTI_MASSIME = 30;

// ---------- Valori ricevuti dai moduli ----------

// Testo di un campo, senza spazi ai lati. Vuoto se manca o se arriva un elenco.
function campo(array $valori, string $nome): string
{
    $valore = $valori[$nome] ?? '';
    return is_string($valore) ? trim($valore) : '';
}

// Il valore, se è una chiave di $ammessi; altrimenti null.
function scelta(string $valore, array $ammessi): ?string
{
    return array_key_exists($valore, $ammessi) ? $valore : null;
}

// Data nel formato dei campi type="date"; null se non esiste.
function dataDaCampo(string $valore): ?DateTimeImmutable
{
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valore);
    return $data !== false && $data->format('Y-m-d') === $valore ? $data : null;
}

// Errori sulle date di un soggiorno, con il nome del campo come chiave.
// Lasciare vuote entrambe le date è ammesso: si cerca senza disponibilità.
function erroriDate(string $arrivo, string $partenza): array
{
    if ($arrivo === '' && $partenza === '') {
        return [];
    }
    $errori = [];
    $dal = dataDaCampo($arrivo);
    $al = dataDaCampo($partenza);

    if ($dal === null) {
        $errori['arrivo'] = 'Inserisci la data di arrivo.';
    } elseif ($dal < new DateTimeImmutable('today')) {
        $errori['arrivo'] = 'La data di arrivo è già passata.';
    }

    if ($al === null) {
        $errori['partenza'] = 'Inserisci la data di partenza.';
    } elseif ($dal !== null && $al <= $dal) {
        $errori['partenza'] = 'La partenza deve essere dopo l\'arrivo.';
    } elseif ($dal !== null && $dal->diff($al)->days > NOTTI_MASSIME) {
        $errori['partenza'] = 'Per soggiorni di più di ' . NOTTI_MASSIME . ' notti, chiamaci.';
    }
    return $errori;
}

// ---------- Formati ----------

// "115" oppure "1,50": i decimali compaiono solo se servono
function numeroPrezzo(string|float $importo): string
{
    $importo = (float) $importo;
    return number_format($importo, floor($importo) === $importo ? 0 : 2, ',', '.');
}

function dataItaliana(DateTimeInterface $data): string
{
    $mesi = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno',
        'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
    return $data->format('j') . ' ' . $mesi[(int) $data->format('n') - 1] . ' ' . $data->format('Y');
}

// "3 ore", "2 ore e 30 minuti", "45 minuti"
function durata(int $minuti): string
{
    $ore = intdiv($minuti, 60);
    $resto = $minuti % 60;
    $parti = [];
    if ($ore > 0) {
        $parti[] = $ore === 1 ? '1 ora' : "$ore ore";
    }
    if ($resto > 0) {
        $parti[] = "$resto minuti";
    }
    return implode(' e ', $parti);
}

// ---------- Letture ----------

// Tipologie di camera. Con le date restano solo quelle con almeno una camera libera
// e "totale" contiene il prezzo del soggiorno, notte per notte; senza date vale null.
function tipologieCamera(?string $luce, int $ospiti, ?DateTimeImmutable $arrivo, ?DateTimeImmutable $partenza): array
{
    $condizioni = ['t.attiva = 1', 't.eliminata_il IS NULL', 't.numero_ospiti >= :ospiti'];
    $valori = ['ospiti' => $ospiti];
    $totale = 'NULL';

    if ($luce !== null) {
        $condizioni[] = 't.esposizione = :luce';
        $valori['luce'] = $luce;
    }

    if ($arrivo !== null && $partenza !== null) {
        $dal = $arrivo->format('Y-m-d');
        $al = $partenza->format('Y-m-d');
        $totale = 't.prezzo_base * :notti + COALESCE((SELECT SUM(p.prezzo - t.prezzo_base)
                    FROM prezzi_speciali p
                   WHERE p.tipologia_id = t.id AND p.notte >= :arrivo1 AND p.notte < :partenza1), 0)';
        $condizioni[] = "EXISTS (SELECT 1 FROM camere c
             WHERE c.tipologia_id = t.id AND c.eliminata_il IS NULL
               AND NOT EXISTS (SELECT 1 FROM soggiorni s WHERE s.camera_id = c.id
                    AND (s.stato = 'confermato' OR (s.stato = 'in_attesa_pagamento' AND s.scade_il > :adesso))
                    AND s.arrivo < :partenza2 AND s.partenza > :arrivo2)
               AND NOT EXISTS (SELECT 1 FROM blocchi_camera b
                    WHERE b.camera_id = c.id AND b.dal < :partenza3 AND b.al > :arrivo3))";
        $valori += [
            'notti' => $arrivo->diff($partenza)->days,
            'arrivo1' => $dal, 'arrivo2' => $dal, 'arrivo3' => $dal,
            'partenza1' => $al, 'partenza2' => $al, 'partenza3' => $al,
            'adesso' => date('Y-m-d H:i:s'),
        ];
    }

    $query = db()->prepare(
        "SELECT t.id, t.nome, t.esposizione, t.numero_ospiti, t.superficie_mq, t.prezzo_base,
                $totale AS totale,
                (SELECT GROUP_CONCAT(ts.servizio ORDER BY ts.posizione SEPARATOR ' · ')
                   FROM tipologia_servizi ts WHERE ts.tipologia_id = t.id) AS servizi,
                (SELECT f.url FROM foto_tipologie f
                  WHERE f.tipologia_id = t.id ORDER BY f.ordine LIMIT 1) AS foto
           FROM tipologie_camera t
          WHERE " . implode(' AND ', $condizioni) . '
          ORDER BY t.prezzo_base, t.nome, t.id'
    );
    $query->execute($valori);
    return $query->fetchAll();
}

// Attività con la prossima partenza (inizio e posti_liberi null se non ce ne sono)
function attivita(?string $tipo, ?string $impegno, ?string $stagione): array
{
    $condizioni = ['a.eliminata_il IS NULL'];
    $valori = ['adesso' => date('Y-m-d H:i:s')];

    if ($tipo !== null) {
        $condizioni[] = 'a.tipo = :tipo';
        $valori['tipo'] = $tipo;
    }
    if ($impegno !== null) {
        $condizioni[] = 'a.livello_impegno = :impegno';
        $valori['impegno'] = $impegno;
    }
    if ($stagione !== null) {
        $condizioni[] = 'EXISTS (SELECT 1 FROM attivita_stagioni st
            WHERE st.attivita_id = a.id AND st.stagione = :stagione)';
        $valori['stagione'] = $stagione;
    }

    $query = db()->prepare(
        "SELECT a.id, a.titolo, a.tipo, a.descrizione, a.livello_impegno, a.durata_minuti,
                a.distanza_km, a.dislivello_m, a.prezzo_persona, a.url_immagine,
                (SELECT GROUP_CONCAT(st.stagione ORDER BY st.stagione SEPARATOR ',')
                   FROM attivita_stagioni st WHERE st.attivita_id = a.id) AS stagioni,
                p.inizio, p.posti_totali - p.posti_occupati AS posti_liberi
           FROM attivita a
           LEFT JOIN partenze p ON p.id = (SELECT p2.id FROM partenze p2
                WHERE p2.attivita_id = a.id AND p2.stato = 'programmata' AND p2.inizio > :adesso
                ORDER BY p2.inizio LIMIT 1)
          WHERE " . implode(' AND ', $condizioni) . '
          ORDER BY a.titolo'
    );
    $query->execute($valori);
    return $query->fetchAll();
}

// Voci del menu divise per categoria, solo per le categorie che ne hanno
function menuRistorante(): array
{
    $voci = db()->query(
        'SELECT categoria, nome, descrizione, prezzo
           FROM voci_menu WHERE disponibile = 1 ORDER BY categoria, ordine, id'
    )->fetchAll();

    $menu = [];
    foreach ($voci as $voce) {
        $menu[$voce['categoria']][] = $voce;
    }
    return $menu;
}

// News pubblicate, senza quelle già finite
function notizie(): array
{
    $query = db()->prepare(
        'SELECT titolo, testo, data_dal, data_al
           FROM notizie
          WHERE pubblicata = 1 AND (COALESCE(data_al, data_dal) IS NULL OR COALESCE(data_al, data_dal) >= :oggi)
          ORDER BY COALESCE(data_dal, DATE(pubblicata_il)), id'
    );
    $query->execute(['oggi' => date('Y-m-d')]);
    return $query->fetchAll();
}
