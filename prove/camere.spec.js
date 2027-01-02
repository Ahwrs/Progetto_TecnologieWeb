// Ricerca delle camere. I numeri (18 tipologie, 9 per 4 ospiti, 6 per luce) vengono da db/init/03_camere.sql.

const { test, expect, tra } = require('./aiuto');

const ARRIVO = tra(2, 1);
const PARTENZA = tra(2, 4); // 3 notti
const TROPPO_TARDI = tra(3, 20); // più di 30 notti
const ANNO = ARRIVO.slice(0, 4);
const indirizzo = (arrivo, partenza, altro = '') => `camere.php?arrivo=${arrivo}&partenza=${partenza}${altro}`;

const schede = (page) => page.locator('.room-card');
const selezionabili = (page) => page.locator('.room-card input:enabled');
const avviso = (page) => page.locator('#avviso-ricerca');
const esito = (page) => page.locator('.esito-ricerca');
const errori = (page) => page.locator('#errore-arrivo, #errore-partenza');
const riepilogo = (page, voce) => page.locator(`#summary-${voce}`);

// La ricerca automatica parte 0,6 secondi dopo la modifica: serve per verificare che NON succeda qualcosa
const aspetta = (page, millisecondi = 1100) => page.waitForTimeout(millisecondi);

// Come dal calendario: il valore cambia in un colpo solo
async function scegli(page, campo, data) {
    await page.locator(campo).dispatchEvent('pointerdown');
    await page.fill(campo, data);
}

const esci = (page) => page.evaluate(() => document.activeElement.blur());

// Una cifra alla volta, poi si esce dal campo. $data può anche non esistere, come il 30 febbraio
async function scrivi(page, campo, data) {
    const [anno, mese, giorno] = data.split('-');
    await esci(page);
    await page.focus(campo);
    await page.keyboard.type(await primaIlGiorno(page) ? giorno + mese + anno : mese + giorno + anno, { delay: 60 });
    await esci(page);
}

// L'ordine di giorno e mese nei campi data dipende dalla lingua del computer: si prova su una pagina a parte
async function primaIlGiorno(page) {
    const prova = await page.context().newPage();
    await prova.setContent('<input type="date" autofocus>');
    await prova.focus('input');
    await prova.keyboard.type('01022030');
    const data = await prova.inputValue('input');
    await prova.close();
    return data === '2030-02-01';
}

// Mette il cursore sul giorno della partenza, così le frecce su e giù lo cambiano
async function giornoDellaPartenza(page, giornoPrimo) {
    await page.focus('#partenza');
    if (!giornoPrimo) await page.keyboard.press('ArrowRight');
}

// Conta le ricerche fatte senza ricaricare la pagina
function contaRicerche(page) {
    const conta = { numero: 0 };
    page.on('request', (r) => {
        if (!r.isNavigationRequest() && r.url().includes('camere.php')) conta.numero++;
    });
    return conta;
}

// Ogni testo aggiunto in una zona viva è una lettura dello screen reader
async function ascolta(page) {
    await page.evaluate(() => {
        window.letture = [];
        new MutationObserver((modifiche) => modifiche.forEach((m) => m.addedNodes.forEach((nodo) => {
            const elemento = nodo.nodeType === 1 ? nodo : nodo.parentElement;
            const testo = nodo.textContent.trim();
            if (testo && elemento?.closest('[role=alert], [role=status], [aria-live]')) window.letture.push(testo);
        }))).observe(document.body, { childList: true, subtree: true });
    });
    return async () => (await page.evaluate(() => window.letture.splice(0)));
}
const diErrore = (letture) => letture.filter((t) => /30 notti|non è completa/.test(t));

async function catalogoBloccato(page, numero = 18) {
    await expect(schede(page)).toHaveCount(numero);
    await expect(selezionabili(page)).toHaveCount(0);
    for (const scheda of await schede(page).all()) await expect(scheda).toHaveCSS('opacity', '0.5');
}

test.describe('indirizzi con date sbagliate', () => {
    const casi = [
        ['passate', '2020-01-01', '2020-01-03', 'già passata'],
        ['invertite', PARTENZA, ARRIVO, 'dopo l\'arrivo'],
        ['più di 30 notti', ARRIVO, TROPPO_TARDI, '30 notti'],
        ['oltre 12 mesi', tra(14, 1), tra(14, 3), 'fino al'],
        ['solo arrivo', ARRIVO, '', 'partenza mancante'],
        ['30 febbraio', `${ANNO}-02-30`, `${ANNO}-03-02`, 'arrivo mancante o non valida'],
        ['carattere nullo nell\'indirizzo', ARRIVO.replace(/-(\d\d)$/, '%00-$1'), PARTENZA, 'arrivo mancante o non valida'],
    ];
    for (const javaScriptEnabled of [true, false]) {
        test.describe(javaScriptEnabled ? 'con JavaScript' : 'senza JavaScript', () => {
            test.use({ javaScriptEnabled });
            for (const [caso, arrivo, partenza, messaggio] of casi) {
                test(caso, async ({ page }) => {
                    await page.goto(indirizzo(arrivo, partenza));
                    await expect(errori(page)).toHaveCount(1);
                    await expect(errori(page)).toContainText(messaggio);
                    await expect(esito(page)).toContainText('Controlla le date per selezionare le camere libere.');
                    await expect(schede(page)).toHaveCount(18);
                    await expect(page.locator('.room-card input:not([disabled])')).toHaveCount(0);
                });
            }
        });
    }
});

test('senza JavaScript si cerca con il pulsante', async ({ browser, baseURL }) => {
    const page = await browser.newPage({ javaScriptEnabled: false, baseURL });
    await page.goto('camere.php');
    await page.fill('#arrivo', ARRIVO);
    await page.fill('#partenza', PARTENZA);
    await page.click('#aggiorna-disponibilita');
    await expect(page.locator('.room-card input:not([disabled])')).toHaveCount(18);
    await page.close();
});

test('dal catalogo al riepilogo', async ({ page }) => {
    const ricerche = contaRicerche(page);
    await page.goto('camere.php');
    await expect(esito(page)).toHaveText('18 tipi di camera. Scegli le date per selezionare le camere libere e prenotare.');
    await expect(page.locator('#aggiorna-disponibilita')).toBeHidden();
    await catalogoBloccato(page);
    const altezza = async () => (await page.locator('.fieldsets').boundingBox()).height;
    const iniziale = await altezza();

    await scegli(page, '#arrivo', ARRIVO);
    await expect(avviso(page)).toHaveText('Ora scegli la data di partenza.');
    await aspetta(page);
    expect(ricerche.numero).toBe(0);

    await scegli(page, '#partenza', PARTENZA);
    await expect(selezionabili(page)).toHaveCount(18);
    expect(ricerche.numero).toBe(1);
    await expect(schede(page).first()).toHaveCSS('opacity', '1');
    await expect(riepilogo(page, 'notti')).toHaveText('3');

    await schede(page).nth(1).click();
    await expect(riepilogo(page, 'camera')).toHaveText('Larice, alba sulle cime');
    await expect(riepilogo(page, 'totale')).toHaveText('€ 345');
    await expect(schede(page).nth(1)).toContainText('€ 115 a notte');
    await expect(page.locator('#prenota-button')).toBeDisabled();

    await page.selectOption('#ospiti', '4');
    await expect(selezionabili(page)).toHaveCount(9);
    await expect(riepilogo(page, 'camera'), 'la scelta precedente non vale più').toHaveText('-');

    await scegli(page, '#partenza', TROPPO_TARDI);
    await expect(errori(page)).toHaveText('Per soggiorni di più di 30 notti, chiamaci.');
    await expect(page.locator('#partenza')).toHaveAttribute('aria-invalid', 'true');
    await catalogoBloccato(page, 9);
    expect(await altezza(), 'la sezione non cambia altezza').toBe(iniziale);

    await scegli(page, '#partenza', PARTENZA);
    await expect(errori(page)).toHaveCount(0);
    await expect(selezionabili(page)).toHaveCount(9);
});

test('la luce filtra e la ricerca resta ricaricando', async ({ page }) => {
    await page.goto(indirizzo(ARRIVO, PARTENZA));
    await page.locator('#sezione-luci .card', { hasText: 'Tramonto sui monti' }).click({ position: { x: 20, y: 20 } });
    await expect(schede(page)).toHaveCount(6);
    await expect(page).toHaveURL(/luce=ovest/);
    await page.reload();
    await expect(selezionabili(page)).toHaveCount(6);
    await page.click('.esito-ricerca a');
    await expect(schede(page)).toHaveCount(18);
    await expect(page.locator('#arrivo')).toHaveValue('');
});

test.describe('date scritte da tastiera', () => {
    test('una data impossibile si segnala anche partendo da zero', async ({ page }) => {
        const ricerche = contaRicerche(page);
        await page.goto('camere.php');
        await scrivi(page, '#arrivo', ARRIVO);
        await expect(avviso(page)).toHaveText('Ora scegli la data di partenza.');
        await scrivi(page, '#partenza', `${ANNO}-02-30`);
        await expect(avviso(page)).toHaveText('La data di partenza non è completa o non esiste.');
        await scrivi(page, '#partenza', PARTENZA);
        await expect(avviso(page)).toHaveText('');
        await expect(selezionabili(page)).toHaveCount(18);
        expect(ricerche.numero).toBe(1);
    });

    test('una data a metà, poi cancellata', async ({ page }) => {
        await page.goto('camere.php');
        await page.focus('#arrivo');
        await page.keyboard.type('05');
        await esci(page);
        await expect(avviso(page)).toHaveText('La data di arrivo non è completa o non esiste.');
        await page.focus('#arrivo');
        await page.keyboard.press('Backspace');
        await esci(page);
        await expect(avviso(page)).toHaveText('');
        await catalogoBloccato(page);
    });

    test('passare con Tab non fa nulla', async ({ page }) => {
        const ricerche = contaRicerche(page);
        await page.goto('camere.php');
        await page.focus('#arrivo');
        for (let i = 0; i < 9; i++) await page.keyboard.press('Tab');
        await aspetta(page);
        await expect(avviso(page)).toHaveText('');
        expect(ricerche.numero).toBe(0);
    });

    test('l\'errore si legge all\'uscita dal campo, non a ogni modifica', async ({ page }) => {
        const ricerche = contaRicerche(page);
        const giornoPrimo = await primaIlGiorno(page);
        await page.goto(indirizzo(ARRIVO, TROPPO_TARDI));
        const letture = await ascolta(page);

        await giornoDellaPartenza(page, giornoPrimo);
        for (let i = 0; i < 4; i++) {
            await page.keyboard.press('ArrowUp');
            await aspetta(page, 700);
        }
        expect(await letture()).toEqual([]);
        expect(ricerche.numero).toBe(0);

        await esci(page);
        await aspetta(page);
        expect(diErrore(await letture())).toHaveLength(1);

        await giornoDellaPartenza(page, giornoPrimo);
        await page.keyboard.press('ArrowDown');
        await esci(page);
        await aspetta(page);
        expect(diErrore(await letture()), 'di nuovo sbagliata: si rilegge').toHaveLength(1);

        await giornoDellaPartenza(page, giornoPrimo);
        await page.keyboard.press('ArrowRight');
        await esci(page);
        await aspetta(page);
        expect(await letture(), 'nessuna modifica: silenzio').toEqual([]);

        await page.selectOption('#ospiti', '3');
        await aspetta(page);
        expect(diErrore(await letture()), 'cambiano gli ospiti: l\'errore non si rilegge').toEqual([]);
        await expect(errori(page)).toHaveCount(1);
    });

    test('Invio cerca subito e lascia il focus dov\'è', async ({ page }) => {
        const ricerche = contaRicerche(page);
        const giornoPrimo = await primaIlGiorno(page);
        await page.goto(indirizzo(ARRIVO, TROPPO_TARDI));
        const letture = await ascolta(page);
        await giornoDellaPartenza(page, giornoPrimo);
        await page.keyboard.press('ArrowUp');
        await page.keyboard.press('Enter');
        await aspetta(page);
        expect(diErrore(await letture())).toHaveLength(1);
        await expect(page.locator('#partenza')).toBeFocused();
        await esci(page);
        await aspetta(page);
        expect(await letture()).toEqual([]);
        expect(ricerche.numero).toBe(1);
    });
});

test('rete lenta, guasta e di nuovo buona', async ({ page }) => {
    await page.goto(indirizzo(ARRIVO, PARTENZA));
    let prima = true;
    await page.route(/camere\.php\?/, async (rotta) => {
        if (prima) {
            prima = false;
            await new Promise((fatto) => setTimeout(fatto, 2000));
        }
        await rotta.continue().catch(() => {}); // la prima richiesta viene annullata
    });
    await page.selectOption('#ospiti', '3');
    await aspetta(page, 800);
    await expect(selezionabili(page), 'durante il caricamento non si sceglie').toHaveCount(0);
    await page.selectOption('#ospiti', '4');
    await aspetta(page, 3000);
    await expect(riepilogo(page, 'ospiti'), 'vale l\'ultima richiesta').toHaveText('4');
    await page.unroute(/camere\.php\?/);

    await page.route(/camere\.php\?/, (rotta) => rotta.fulfill({ status: 500, body: '' }));
    await page.selectOption('#ospiti', '1');
    await expect(avviso(page)).toContainText('Non riesco ad aggiornare');
    await expect(selezionabili(page)).toHaveCount(0);
    await page.unroute(/camere\.php\?/);

    await page.selectOption('#ospiti', '4');
    await expect(selezionabili(page)).toHaveCount(9);
    await expect(avviso(page)).toHaveText('');
});

for (const larghezza of [320, 360, 768, 1024, 1280, 1700]) {
    test(`schede tutte uguali a ${larghezza}px`, async ({ page }) => {
        await page.setViewportSize({ width: larghezza, height: 900 });
        await page.goto(indirizzo(ARRIVO, PARTENZA));
        await page.evaluate(() => document.fonts.ready);
        const misure = await schede(page).evaluateAll((elenco) => {
            const diverse = (misura) => [...new Set(elenco.map(misura))];
            const altezzaDi = (scheda, selettore) => Math.round(
                scheda.querySelector(selettore).getBoundingClientRect().top - scheda.getBoundingClientRect().top);
            return {
                altezza: diverse((s) => s.offsetHeight),
                titolo: diverse((s) => altezzaDi(s, 'h3')),
                dati: diverse((s) => altezzaDi(s, '.meta')),
                prezzo: diverse((s) => altezzaDi(s, '.card-text p')),
                righe: diverse((s) => new Set([...s.querySelectorAll('.meta li:not(.riga-intera)')]
                    .map((voce) => Math.round((voce.querySelector('[aria-hidden]') ?? voce).getBoundingClientRect().bottom / 8))).size),
            };
        });
        for (const cosa of ['altezza', 'titolo', 'dati', 'prezzo']) expect(misure[cosa], cosa).toHaveLength(1);
        // sotto i 360px i servizi possono andare a capo
        if (larghezza >= 360) expect(misure.righe).toEqual([1]);
    });
}
