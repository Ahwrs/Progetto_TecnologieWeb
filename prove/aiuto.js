// Funzioni comuni alle prove.

const { execFileSync } = require('node:child_process');
const { randomUUID } = require('node:crypto');
const path = require('node:path');
const { test: base, expect } = require('@playwright/test');

const DOMINIO = '@prova-locale.it'; // solo questi account vengono cancellati alla fine
const PASSWORD = 'password di prova';

// Ogni prova fallisce se la pagina genera un errore JavaScript
const test = base.extend({
    page: async ({ page }, usa) => {
        const errori = [];
        page.on('pageerror', (errore) => errori.push(errore.message));
        await usa(page);
        expect(errori, 'errori JavaScript nella pagina').toEqual([]);
    },
});

// Query sul database locale, con lo stesso utente del sito
function sql(query) {
    return execFileSync('docker', ['compose', 'exec', '-T', 'db', 'mariadb', '-ustudente', '-pstudente_locale',
        '--default-character-set=utf8mb4', '--skip-column-names', 'locanda', '-e', query],
    { cwd: path.dirname(__dirname), encoding: 'utf8' }).trim();
}

// ---------- Date: sempre relative a oggi, così le prove non scadono ----------

const oggi = () => new Intl.DateTimeFormat('sv-SE', { timeZone: 'Europe/Rome' }).format(new Date());

// Un giorno di uno dei prossimi mesi, per esempio tra(2, 1): il primo del mese, tra due mesi
function tra(mesi, giorno) {
    const [anno, mese] = oggi().split('-').map(Number);
    return new Date(Date.UTC(anno, mese - 1 + mesi, giorno)).toISOString().slice(0, 10);
}

// ---------- Richieste senza browser ----------

// Un visitatore con i propri cookie. I reindirizzamenti non si seguono: fanno parte della prova.
async function nuovoVisitatore(playwright, baseURL) {
    const contesto = await playwright.request.newContext({ baseURL, maxRedirects: 0 });

    async function leggi(risposta) {
        const testo = await risposta.text();
        return {
            stato: risposta.status(),
            dove: risposta.headers().location,
            testo,
            errori: Array.from(testo.matchAll(/class="form-errore"[^>]*>([^<]*)/g), (m) => m[1]).join(' / '),
        };
    }

    return {
        apri: async (pagina) => leggi(await contesto.get(pagina)),
        // POST così com'è, senza aggiungere il token
        invia: async (pagina, campi) => leggi(await contesto.post(pagina, { form: campi })),
        async token(pagina) {
            const { testo } = await this.apri(pagina);
            return testo.match(/name="csrf" value="(\w+)"/)?.[1] ?? '';
        },
        // come farebbe il modulo: prende il token da $da e lo invia con i campi
        async compila(pagina, campi, da = pagina) {
            return this.invia(pagina, { csrf: await this.token(da), ...campi });
        },
        cookie: async () => (await contesto.storageState()).cookies.find((c) => c.name === 'locanda')?.value,
        collegato: async () => (await contesto.get('index.php')).text().then((t) => t.includes('btn-uscita')),
    };
}

function datiAccount(cambiati = {}) {
    return {
        nome: 'Prova',
        cognome: 'Automatica',
        email: randomUUID() + DOMINIO,
        telefono: '',
        password: PASSWORD,
        conferma: PASSWORD,
        informativa: '1',
        ...cambiati,
    };
}

module.exports = { test, expect, sql, tra, nuovoVisitatore, datiAccount, DOMINIO, PASSWORD };
