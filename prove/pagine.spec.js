// Ciò che vale per tutte le pagine: errori, tema, menu, tastiera, adattamento allo schermo.

const { test, expect } = require('./aiuto');

const PAGINE = ['index', 'camere', 'ristorante', 'attivita', 'accesso', 'registrazione', 'privacy', 'accessibilita'];

test.describe('indirizzi manipolati', () => {
    for (const indirizzo of [
        'camere.php?arrivo[]=1&luce[a]=sud&ospiti=99',
        'camere.php?luce=%FF&arrivo=99999-01-01&partenza=2',
        'attivita.php?tipo[a]=1&impegno=%00&stagione=boh',
        'accesso.php?ritorno=//esempio.it',
    ]) {
        test(indirizzo, async ({ request }) => {
            expect((await request.get(indirizzo)).status()).toBe(200);
        });
    }

    for (const indirizzo of ['cartella/inesistente', 'php/db.php', 'php/config.esempio.php', 'css/', 'index.php/abc', 'errore.php']) {
        test(`${indirizzo} mostra la pagina di errore`, async ({ page }) => {
            expect((await page.goto(indirizzo)).status()).toBe(404);
            await expect(page.locator('h1')).toHaveText('Pagina non trovata');
            await expect(page.locator('header')).toHaveCSS('position', 'fixed'); // gli stili ci sono
            await page.click('main a');
            await expect(page).toHaveURL(/\/index\.php$/);
        });
    }
});

test.describe('nessuno scorrimento orizzontale', () => {
    for (const larghezza of [320, 360, 768, 1024, 1280, 1700]) {
        test(`${larghezza}px`, async ({ page }) => {
            await page.setViewportSize({ width: larghezza, height: 800 });
            for (const pagina of PAGINE) {
                await page.goto(`${pagina}.php`);
                const sporge = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                expect(sporge, pagina).toBeLessThanOrEqual(0);
            }
        });
    }
});

test('«Salta al contenuto» compare con Tab, porta al contenuto e non copre nulla', async ({ page }) => {
    for (const larghezza of [360, 1024, 1699, 1700]) {
        await page.setViewportSize({ width: larghezza, height: 800 });
        await page.goto('camere.php');
        await page.keyboard.press('Tab');
        const link = page.locator('.jump-to-content');
        await expect(link).toBeFocused();
        if (larghezza >= 1024) {
            const [a, b] = await Promise.all([link.boundingBox(), page.locator('header').boundingBox()]);
            const separati = a.x >= b.x + b.width || a.y >= b.y + b.height;
            expect(separati, `copre l'header a ${larghezza}px`).toBe(true);
        }
        await page.keyboard.press('Enter');
        await expect(page.locator('#contenuto')).toBeFocused();
    }
});

test('le ancore non finiscono sotto l\'header', async ({ page }) => {
    for (const larghezza of [360, 1280]) {
        await page.setViewportSize({ width: larghezza, height: 800 });
        for (const [pagina, titolo] of [['camere.php#sezione-prenota', '#booking-title'],
            ['ristorante.php#menu-ristorante', '#titolo-menu'], ['privacy.php#cookie', '#cookie']]) {
            await page.goto('index.php');
            await page.goto(pagina);
            const [alto, header] = await Promise.all([page.locator(titolo).boundingBox(), page.locator('header').boundingBox()]);
            expect(alto.y, `${pagina} a ${larghezza}px`).toBeGreaterThanOrEqual(header.y + header.height - 1);
        }
    }
});

test.describe('tema', () => {
    const tema = (page) => page.locator('html');

    test('scuro all\'inizio, poi resta quello scelto', async ({ page }) => {
        await page.goto('index.php');
        await expect(tema(page)).toHaveAttribute('data-theme', 'dark');
        const interruttore = page.getByRole('checkbox', { name: 'Tema chiaro' });
        await interruttore.focus();
        await page.keyboard.press('Space');
        await expect(tema(page)).toHaveAttribute('data-theme', 'light');
        await page.goto('camere.php');
        await expect(tema(page)).toHaveAttribute('data-theme', 'light');
        await expect(interruttore).toBeChecked();
    });

    test('cambia anche se il browser vieta localStorage', async ({ page }) => {
        await page.addInitScript(() => Object.defineProperty(window, 'localStorage', {
            get() { throw new DOMException('vietato', 'SecurityError'); },
        }));
        await page.goto('index.php');
        await page.locator('#DarkLight').check();
        await expect(tema(page)).toHaveAttribute('data-theme', 'light');
    });
});

test('menu sul telefono, da tastiera', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 800 });
    await page.goto('camere.php');
    const pulsante = page.locator('#nav-button');
    await pulsante.focus();
    await page.keyboard.press('Enter');
    await expect(pulsante).toHaveAttribute('aria-expanded', 'true');
    await expect(page.locator('#nav-menu')).toHaveCSS('opacity', '1'); // aperto del tutto
    await page.keyboard.press('Tab');
    await expect(page.locator('#nav-menu a').first()).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(pulsante).toBeFocused();
    await expect(page.locator('#nav-menu')).toBeHidden();

    await pulsante.click();
    await page.click('#user-button');
    await expect(page.locator('.header-menu.active'), 'un solo menu aperto').toHaveCount(1);
    await page.mouse.click(180, 300);
    await expect(page.locator('.header-menu.active')).toHaveCount(0);
});

test.describe('menu del ristorante', () => {
    const titolo = (page, nome) => page.locator('.categoria h3', { hasText: nome });

    test('frecce e categorie', async ({ page }) => {
        await page.goto('ristorante.php#dolci');
        await expect(page.locator('.categoria:visible h3')).toHaveText('Dolci');
        await page.goto('index.php');
        await page.goto('ristorante.php');
        await page.focus('.menu-next');
        await page.keyboard.press('Enter');
        await expect(titolo(page, 'Primi')).toBeFocused();
        await page.click('.menu-prev');
        await page.click('.menu-prev'); // prima della prima c'è l'ultima
        await expect(titolo(page, 'Bevande')).toBeFocused();
        await page.click('.menu-nav a[href="#secondi"]');
        await expect(titolo(page, 'Secondi')).toBeFocused();
        await expect(page.locator('.menu-nav [aria-current]')).toHaveText('Secondi');
        await expect(page.locator('.categoria:visible')).toHaveCount(1);
    });

    test('senza JavaScript si vedono tutte', async ({ browser, baseURL }) => {
        const page = await browser.newPage({ javaScriptEnabled: false, baseURL });
        await page.goto('ristorante.php');
        await expect(page.locator('.categoria:visible')).toHaveCount(6);
        await expect(page.locator('.menu-next')).toBeHidden();
        await page.close();
    });
});

// I numeri vengono dalle sei attività di db/init/02_dati_base.sql
for (const [filtri, trovate] of [
    ['impegno=basso', 3], ['impegno=medio', 2], ['impegno=alto', 1],
    ['stagione=primavera', 2], ['stagione=estate', 4], ['tipo=a_piedi', 2], ['tipo=a_piedi&impegno=alto', 1],
    ['tipo=inventato', 6],
]) {
    test(`attività con ${filtri}`, async ({ page }) => {
        await page.goto(`attivita.php?${filtri}`);
        await expect(page.locator('.risultati')).toContainText(new RegExp(`^\\s*${trovate} attività`));
        await expect(page.locator('.attivita-grid > li')).toHaveCount(trovate);
    });
}

test('filtri delle attività', async ({ page }) => {
    await page.goto('attivita.php');
    await expect(page.locator('.risultati')).toHaveText('6 attività trovate');
    await page.selectOption('#filtro-tipo', 'moto');
    await page.click('.filtri button');
    await expect(page.locator('.risultati')).toHaveText('1 attività trovata');
    await expect(page.locator('#filtro-tipo')).toHaveValue('moto');
    await page.selectOption('#filtro-stagione', 'inverno');
    await page.click('.filtri button');
    await expect(page.locator('.risultati')).toHaveText('Nessuna attività con questi filtri');
});
