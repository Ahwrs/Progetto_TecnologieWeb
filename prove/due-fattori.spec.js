// Verifica in due passaggi: serve CHIAVE_2FA, vedere README.md.

const { createHmac } = require('node:crypto');
const { test, expect, sql, nuovoVisitatore, datiAccount, PASSWORD } = require('./aiuto');

const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

// Il codice che mostrerebbe l'app (RFC 6238). Con passi = 1 quello successivo.
function codiceApp(chiave, passi = 0) {
    const bit = Array.from(chiave, (c) => BASE32.indexOf(c).toString(2).padStart(5, '0')).join('');
    const segreto = Buffer.from(bit.match(/.{8}/g).map((b) => parseInt(b, 2)));
    const contatore = Buffer.alloc(8);
    contatore.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000) + passi));
    const hmac = createHmac('sha1', segreto).update(contatore).digest();
    const numero = hmac.readUInt32BE(hmac[19] & 15) & 0x7fffffff;
    return String(numero % 1e6).padStart(6, '0');
}

test('le pagine riservate mandano all\'accesso', async ({ playwright, baseURL }) => {
    const visitatore = await nuovoVisitatore(playwright, baseURL);
    expect((await visitatore.apri('sicurezza.php')).dove).toBe('accesso.php?ritorno=sicurezza');
    expect((await visitatore.apri('verifica.php')).dove).toBe('accesso.php');
});

for (const nome of ['user', 'admin']) {
    test(`${nome} non può attivarla, perché è condiviso`, async ({ playwright, baseURL }) => {
        const visitatore = await nuovoVisitatore(playwright, baseURL);
        await visitatore.compila('accesso.php', { email: nome, password: nome });
        expect((await visitatore.apri('sicurezza.php')).testo).toContain('condiviso');
        await visitatore.compila('sicurezza.php', { azione: 'attiva', codice: '123456' }, 'index.php');
        expect(sql(`SELECT metodo_due_fattori FROM utenti WHERE email = '${nome}'`)).toBe('nessuno');
    });
}

test('attivazione, accesso con i codici e disattivazione', async ({ playwright, baseURL }) => {
    test.setTimeout(60_000);
    const account = datiAccount();
    const riga = `WHERE email = '${account.email}'`;
    // dimentica i codici usati e gli errori, per non aspettare 30 secondi o 15 minuti
    const azzera = () => sql(`UPDATE utenti SET ultimo_passo_totp = 0 ${riga};
        DELETE FROM tentativi_accesso ${riga}`);
    const entra = async () => {
        const nuovo = await nuovoVisitatore(playwright, baseURL);
        const { dove } = await nuovo.compila('accesso.php', { email: account.email, password: PASSWORD, ritorno: 'camere' });
        return Object.assign(nuovo, { dove });
    };

    let visitatore = await nuovoVisitatore(playwright, baseURL);
    await visitatore.compila('registrazione.php', account);
    visitatore = await entra();
    let chiave;
    let recupero;

    await test.step('si attiva solo con un codice giusto', async () => {
        const { testo } = await visitatore.apri('sicurezza.php');
        expect(testo, 'manca CHIAVE_2FA: vedere README.md').toContain('chiave-totp');
        chiave = testo.match(/chiave-totp"><code>([A-Z2-7 ]+)/)[1].replaceAll(' ', '');
        expect(chiave).toHaveLength(32);
        expect(testo, 'il QR contiene la stessa chiave').toContain(`secret=${chiave}&amp;`);

        const attiva = (codice) => visitatore.compila('sicurezza.php', { azione: 'attiva', codice });
        expect((await attiva('000000')).errori).toContain('non corretto');
        expect((await attiva(codiceApp(chiave, -4))).errori).toContain('non corretto');
        expect((await attiva(codiceApp(chiave).replace(/(...)/, '$1 '))).stato).toBe(303);
    });

    await test.step('i codici di recupero si vedono una volta sola', async () => {
        const { testo } = await visitatore.apri('sicurezza.php');
        recupero = Array.from(testo.matchAll(/<li><code>([A-Z2-7-]{14})/g), (m) => m[1]);
        expect(new Set(recupero).size).toBe(10);
        expect((await visitatore.apri('sicurezza.php')).testo).not.toContain(recupero[0]);
    });

    await test.step('con la sola password non si entra', async () => {
        visitatore = await entra();
        expect(visitatore.dove).toBe('verifica.php');
        expect(await visitatore.collegato()).toBe(false);
        expect((await visitatore.apri('sicurezza.php')).dove).toBe('accesso.php?ritorno=sicurezza');
    });

    await test.step('un codice dell\'app vale una volta', async () => {
        azzera();
        const codice = codiceApp(chiave);
        const risposta = await visitatore.compila('verifica.php', { codice });
        expect(risposta).toMatchObject({ stato: 303, dove: 'camere.php' });
        expect(await visitatore.collegato()).toBe(true);
        visitatore = await entra();
        expect((await visitatore.compila('verifica.php', { codice })).errori).toContain('già usato');
    });

    await test.step('un codice di recupero vale una volta, anche minuscolo', async () => {
        expect((await visitatore.compila('verifica.php', { codice: recupero[0].toLowerCase(), recupero: '1' })).stato).toBe(303);
        visitatore = await entra();
        expect((await visitatore.compila('verifica.php', { codice: recupero[0], recupero: '1' })).errori).toContain('già usato');
    });

    await test.step('lo stesso codice in tre richieste insieme entra una volta', async () => {
        azzera();
        const tre = await Promise.all([entra(), entra(), entra()]);
        const token = await Promise.all(tre.map((v) => v.token('verifica.php')));
        const codice = codiceApp(chiave);
        const esiti = await Promise.all(tre.map((v, i) => v.invia('verifica.php', { csrf: token[i], codice })));
        expect(esiti.filter((e) => e.stato === 303)).toHaveLength(1);
    });

    await test.step('blocco dopo cinque errori, anche rientrando', async () => {
        azzera();
        visitatore = await entra();
        for (let i = 0; i < 5; i++) await visitatore.compila('verifica.php', { codice: '000000' });
        visitatore = await entra();
        expect((await visitatore.compila('verifica.php', { codice: codiceApp(chiave) })).errori).toContain('Troppi tentativi');
    });

    await test.step('per disattivarla servono password e codice', async () => {
        azzera();
        visitatore = await entra();
        await visitatore.compila('verifica.php', { codice: recupero[1], recupero: '1' });
        const disattiva = (password, codice) => visitatore.compila('sicurezza.php', { azione: 'disattiva', password, codice });
        const errata = await disattiva('sbagliata', recupero[2]);
        expect(errata.errori).toContain('Password non corretta');
        expect(errata.testo, 'una password sbagliata non consuma il codice').toContain('rimasti: 8');
        expect((await disattiva(PASSWORD, '000000')).errori).toContain('non corretto');
        expect((await disattiva(PASSWORD, recupero[2])).dove).toBe('sicurezza.php?disattivata=1');
        expect(sql(`SELECT metodo_due_fattori, segreto_totp IS NULL FROM utenti ${riga}`)).toBe('nessuno\t1');
        expect((await entra()).dove).toBe('camere.php');
    });
});
