// Registrazione, accesso e uscita.

const { test, expect, sql, nuovoVisitatore, datiAccount, DOMINIO, PASSWORD } = require('./aiuto');

let visitatore;
test.beforeEach(async ({ playwright, baseURL }) => {
    visitatore = await nuovoVisitatore(playwright, baseURL);
});

for (const nome of ['user', 'admin']) {
    test(`${nome}/${nome} entra ed esce`, async () => {
        await visitatore.token('accesso.php');
        const sessione = await visitatore.cookie();
        const risposta = await visitatore.compila('accesso.php', { email: nome, password: nome });
        expect(risposta).toMatchObject({ stato: 303, dove: 'index.php' });
        expect(await visitatore.cookie(), 'la sessione deve cambiare id').not.toBe(sessione);

        const home = await visitatore.apri('index.php');
        expect(home.testo).toContain('btn-uscita');
        expect(home.testo).not.toContain('href="accesso.php"');

        // un link o un modulo di un altro sito non deve scollegare nessuno
        await visitatore.apri('uscita.php');
        await visitatore.invia('uscita.php', { csrf: 'falso' });
        expect(await visitatore.collegato()).toBe(true);

        await visitatore.compila('uscita.php', {}, 'index.php');
        expect(await visitatore.collegato()).toBe(false);
    });
}

test('chi visita e basta non riceve cookie', async () => {
    for (const pagina of ['index.php', 'camere.php', 'ristorante.php', 'attivita.php']) await visitatore.apri(pagina);
    expect(await visitatore.cookie()).toBeUndefined();
});

test('senza token CSRF il modulo è rifiutato', async () => {
    const risposta = await visitatore.invia('accesso.php', { email: 'user', password: 'user' });
    expect(risposta.stato).toBe(200);
    expect(risposta.errori).toContain('aperta da troppo tempo');
});

test('dopo l\'accesso si torna solo alle pagine previste', async ({ playwright, baseURL }) => {
    const credenziali = { email: 'user', password: 'user' };
    expect((await visitatore.compila('accesso.php', { ...credenziali, ritorno: 'attivita' })).dove).toBe('attivita.php');
    const altro = await nuovoVisitatore(playwright, baseURL);
    expect((await altro.compila('accesso.php', { ...credenziali, ritorno: 'https://esempio.it/' })).dove).toBe('index.php');
});

test.describe('registrazione', () => {
    const casi = [
        ['email non valida', { email: 'user' }, 'email valida'],
        ['password corta', { password: 'corta', conferma: 'corta' }, 'almeno 8'],
        ['password troppo lunga', { password: 'à'.repeat(37), conferma: 'à'.repeat(37) }, 'troppo lunga'],
        ['conferma diversa', { conferma: 'un\'altra password' }, 'non coincidono'],
        ['informativa non letta', { informativa: '' }, 'informativa'],
        ['nome vuoto', { nome: ' ' }, 'Inserisci il nome'],
        ['telefono sbagliato', { telefono: 'abc' }, 'numero valido'],
    ];
    for (const [caso, campi, messaggio] of casi) {
        test(`rifiutata: ${caso}`, async () => {
            const risposta = await visitatore.compila('registrazione.php', datiAccount(campi));
            expect(risposta.stato).toBe(200);
            expect(risposta.errori).toContain(messaggio);
            expect(risposta.testo, 'la password non torna nella pagina').not.toContain(PASSWORD);
        });
    }

    test('account nuovo: accesso, nome protetto, sospensione', async ({ playwright, baseURL }) => {
        const account = datiAccount({ nome: '<b>Zoë</b>', password: 'finisce con uno spazio ', conferma: 'finisce con uno spazio ' });
        expect((await visitatore.compila('registrazione.php', account)).dove).toBe('accesso.php?registrato=1');

        const doppio = await visitatore.compila('registrazione.php', { ...account, email: account.email.toUpperCase() });
        expect(doppio.errori).toContain('Esiste già');

        const senzaSpazio = await visitatore.compila('accesso.php', { email: account.email, password: account.password.trim() });
        expect(senzaSpazio.errori).toContain('non corretti');
        expect((await visitatore.compila('accesso.php', { email: account.email, password: account.password })).stato).toBe(303);

        const { testo } = await visitatore.apri('index.php');
        expect(testo).toContain('&lt;b&gt;Zoë');
        expect(testo).not.toContain('<b>Zoë');

        sql(`UPDATE utenti SET stato = 'sospeso' WHERE email = '${account.email}'`);
        expect(await visitatore.collegato(), 'chi viene sospeso è scollegato subito').toBe(false);
        const altro = await nuovoVisitatore(playwright, baseURL);
        expect((await altro.compila('accesso.php', { email: account.email, password: account.password })).stato).toBe(200);
    });
});

test('blocco dopo cinque errori, per quindici minuti', async ({ playwright, baseURL }) => {
    const account = datiAccount();
    await visitatore.compila('registrazione.php', account);
    const entra = (password) => visitatore.compila('accesso.php', { email: account.email, password });

    for (let i = 0; i < 5; i++) expect((await entra('sbagliata')).errori).toContain('non corretti');
    expect((await entra(PASSWORD)).errori, 'bloccato anche con la password giusta').toContain('Troppi tentativi');

    const altro = await nuovoVisitatore(playwright, baseURL);
    expect((await altro.compila('accesso.php', { email: 'admin', password: 'admin' })).stato).toBe(303);

    sql(`UPDATE tentativi_accesso SET creato_il = creato_il - INTERVAL 16 MINUTE WHERE email = '${account.email}'`);
    expect((await entra(PASSWORD)).stato).toBe(303);
});

test('molte richieste insieme non superano il limite', async () => {
    const email = 'insieme-' + Date.now() + DOMINIO;
    const csrf = await visitatore.token('accesso.php');
    await Promise.all(Array.from({ length: 12 }, () => visitatore.invia('accesso.php', { csrf, email, password: 'no' })));
    expect(Number(sql(`SELECT COUNT(*) FROM tentativi_accesso WHERE email = '${email}'`))).toBeLessThanOrEqual(5);
});
