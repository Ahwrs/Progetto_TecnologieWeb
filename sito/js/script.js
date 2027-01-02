/*
    SCRIPT COMUNE A TUTTE LE PAGINE
    Va incluso nel <head> senza "defer": la parte sul tema deve girare
    prima che la pagina venga disegnata, altrimenti chi ha scelto il tema
    chiaro vedrebbe per un attimo quello scuro a ogni cambio di pagina.
*/

/*
    TEMA CHIARO/SCURO
    Il tema scelto viene salvato nel browser (localStorage),
    così resta lo stesso anche cambiando pagina.
*/

// il CSS mostra solo con questa classe ciò che senza JavaScript non funzionerebbe
document.documentElement.classList.add('js');

const THEME_KEY = 'tema';

// Il browser può vietare localStorage: in quel caso il tema vale solo per la pagina aperta
function readTheme() {
    try {
        return localStorage.getItem(THEME_KEY);
    } catch {
        return null;
    }
}

function saveTheme(theme) {
    try {
        localStorage.setItem(THEME_KEY, theme);
    } catch {
        // niente da fare: il tema è già cambiato
    }
}

const savedTheme = readTheme();
if (savedTheme === 'light' || savedTheme === 'dark') {
    document.documentElement.setAttribute('data-theme', savedTheme);
}

function setupThemeToggle() {
    const toggle = document.getElementById('DarkLight');
    if (!toggle) return;

    // casella selezionata = tema chiaro (sole), non selezionata = tema scuro (luna)
    toggle.checked = document.documentElement.getAttribute('data-theme') === 'light';

    toggle.addEventListener('change', () => {
        const theme = toggle.checked ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', theme);
        saveTheme(theme);
    });
}

/*
    MENU UTENTE E MENU DI NAVIGAZIONE
    Ogni pulsante indica con aria-controls l'id del menu che apre.
    Il menu si mostra aggiungendo la classe .active (vedi mobile-first.css),
    mentre aria-expanded comunica agli screen reader se è aperto o chiuso.
*/

function setupMenus() {
    const getMenu = (button) => document.getElementById(button.getAttribute('aria-controls'));
    const isOpen = (button) => button.getAttribute('aria-expanded') === 'true';

    const buttons = Array.from(document.querySelectorAll('header button[aria-controls]'))
        .filter((button) => getMenu(button) !== null);

    function closeMenu(button) {
        button.setAttribute('aria-expanded', 'false');
        getMenu(button).classList.remove('active');
    }

    function openMenu(button) {
        // un solo menu aperto alla volta
        buttons.forEach((other) => {
            if (other !== button) closeMenu(other);
        });
        button.setAttribute('aria-expanded', 'true');
        getMenu(button).classList.add('active');
    }

    buttons.forEach((button) => {
        const menu = getMenu(button);

        button.addEventListener('click', () => {
            if (isOpen(button)) {
                closeMenu(button);
            } else {
                openMenu(button);
            }
        });

        // da tastiera: se con Tab il focus esce dal menu, il menu si chiude
        menu.addEventListener('focusout', (event) => {
            const next = event.relatedTarget;
            if (next && next !== button && !menu.contains(next)) {
                closeMenu(button);
            }
        });
    });

    // click o tap fuori da pulsanti e menu: chiude il menu aperto
    document.addEventListener('click', (event) => {
        buttons.forEach((button) => {
            if (!button.contains(event.target) && !getMenu(button).contains(event.target)) {
                closeMenu(button);
            }
        });
    });

    // Esc: chiude il menu aperto e riporta il focus sul suo pulsante
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        buttons.forEach((button) => {
            if (isOpen(button)) {
                closeMenu(button);
                button.focus();
            }
        });
    });
}

/*
    MENU DEL RISTORANTE
*/

function setupMenuRistorante() {
    const slider = document.querySelector('.menu-slider');
    if (!slider) return;

    const contenitore = slider.querySelector('.menu-categorie');
    const categorie = Array.from(contenitore.querySelectorAll('.categoria'));
    const pulsanti = Array.from(document.querySelectorAll('.menu-nav a'));
    const precedente = slider.querySelector('.menu-prev');
    const successiva = slider.querySelector('.menu-next');

    if (categorie.length === 0) return;

    let corrente = 0;

    function mostra(indice) {
        corrente = (indice + categorie.length) % categorie.length; // dopo l'ultima si riparte dalla prima

        categorie.forEach((categoria, i) => {
            categoria.classList.toggle('attiva', i === corrente);
        });

        pulsanti.forEach((pulsante) => {
            const attivo = pulsante.getAttribute('href') === '#' + categorie[corrente].id;
            if (attivo) {
                pulsante.setAttribute('aria-current', 'true');
            } else {
                pulsante.removeAttribute('aria-current');
            }
        });
    }

    // Usata da frecce e link: porta il focus sul titolo, così lo screen reader legge la nuova categoria
    function vaiA(indice) {
        mostra(indice);

        const titolo = categorie[corrente].querySelector('h3');
        titolo.setAttribute('tabindex', '-1');
        setTimeout(() => titolo.focus({ preventScroll: true }), 100); // prima la categoria è ancora nascosta
    }

    precedente.addEventListener('click', () => vaiA(corrente - 1));
    successiva.addEventListener('click', () => vaiA(corrente + 1));

    // trascinando a sinistra si va alla categoria successiva, a destra alla precedente
    let inizioX = 0;
    let inizioY = 0;

    contenitore.addEventListener('touchstart', (event) => {
        inizioX = event.changedTouches[0].clientX;
        inizioY = event.changedTouches[0].clientY;
    }, { passive: true });

    contenitore.addEventListener('touchend', (event) => {
        const dx = event.changedTouches[0].clientX - inizioX;
        const dy = event.changedTouches[0].clientY - inizioY;
        // solo gesti chiaramente orizzontali, per non interferire con lo scorrimento della pagina
        if (Math.abs(dx) < 50 || Math.abs(dx) < Math.abs(dy) * 1.5) return;
        mostra(dx < 0 ? corrente + 1 : corrente - 1);
    }, { passive: true });

    pulsanti.forEach((pulsante) => {
        pulsante.addEventListener('click', (event) => {
            const indice = categorie.findIndex((c) => '#' + c.id === pulsante.getAttribute('href'));
            if (indice === -1) return;
            event.preventDefault();
            vaiA(indice);
        });
    });

    // se l'indirizzo contiene già una categoria (es. ristorante.php#dolci) parte da quella
    const iniziale = categorie.findIndex((c) => '#' + c.id === window.location.hash);
    mostra(iniziale === -1 ? 0 : iniziale);
}

/*
    RICERCA DELLE CAMERE
    Parte da sola quando cambia un filtro. Disponibilità, errori e totali li calcola
    sempre camere.php: qui si chiede la stessa pagina e se ne copiano i risultati,
    così campi, focus e posizione restano dove sono.
*/

// si scrive solo ciò che cambia: avvisi e riepilogo sono letti dagli screen reader
function scrivi(elemento, testo) {
    if (elemento.textContent !== testo) elemento.textContent = testo;
}

// da "2027-03-01" e 1 a "2027-03-02"
function aggiungiGiorni(data, giorni) {
    const risultato = new Date(data + 'T00:00:00Z');
    risultato.setUTCDate(risultato.getUTCDate() + giorni);
    return risultato.toISOString().slice(0, 10);
}

// scrivendo da tastiera l'anno passa da 0002, 0020 e 0202
function dataNonValida(campo) {
    return campo.validity.badInput || (campo.value !== '' && campo.value < '1000');
}

// che cosa manca per poter cercare; vuoto se non manca niente
function mancanza(arrivo, partenza) {
    if (dataNonValida(arrivo)) return 'La data di arrivo non è completa o non esiste.';
    if (dataNonValida(partenza)) return 'La data di partenza non è completa o non esiste.';
    if (arrivo.value && !partenza.value) return 'Ora scegli la data di partenza.';
    if (!arrivo.value && partenza.value) return 'Ora scegli la data di arrivo.';
    return '';
}

// solo quando cambia l'arrivo: toccare i limiti di un campo mentre ci si scrive lo svuota
function limitaPartenza(arrivo, partenza) {
    if (!arrivo.value || dataNonValida(arrivo)) return;
    partenza.min = aggiungiGiorni(arrivo.value, 1);
    partenza.max = aggiungiGiorni(arrivo.value, Number(partenza.dataset.nottiMassime));
}

// vero se il browser ha rimesso un valore diverso da quello scritto nella pagina
function ripristinato(campo) {
    if (campo.type === 'radio') return campo.checked !== campo.defaultChecked;
    if (campo.type === 'select-one') return !campo.selectedOptions[0].defaultSelected;
    return campo.value !== campo.defaultValue;
}

/*
    Segue i campi data, comprese le modifiche che il browser non segnala con 'input'.
    alCambio(daTastiera): una data è cambiata, scrivendola oppure dal calendario
    allUscita(): il focus ha lasciato uno dei campi
*/
function seguiDate(campiData, alCambio, allUscita) {
    let daTastiera = false;

    campiData.forEach((campo) => {
        let eraIncompleta = false;
        campo.addEventListener('pointerdown', () => { daTastiera = false; });
        campo.addEventListener('keydown', () => { daTastiera = true; });
        campo.addEventListener('input', () => alCambio(daTastiera));
        // da vuota a impossibile (30 febbraio) la data vale sempre '' e il browser non manda 'input'
        campo.addEventListener('keyup', (event) => {
            const incompleta = campo.validity.badInput;
            const modifica = event.key.length === 1 || ['ArrowUp', 'ArrowDown', 'Backspace', 'Delete'].includes(event.key);
            if (modifica && (incompleta || eraIncompleta)) alCambio(daTastiera);
            eraIncompleta = incompleta;
        });
        campo.addEventListener('blur', () => {
            if (campo.validity.badInput !== eraIncompleta) alCambio(daTastiera);
            eraIncompleta = campo.validity.badInput;
            allUscita();
        });
    });
}

function setupCamere() {
    const form = document.getElementById('ricerca-camere');
    if (!form) return;

    const ATTESA = 600; // millisecondi dall'ultima modifica, per non cercare a ogni tasto
    const arrivo = document.getElementById('arrivo');
    const partenza = document.getElementById('partenza');
    const avviso = document.getElementById('avviso-ricerca');
    const esito = document.querySelector('.esito-ricerca');
    const elenco = document.getElementById('room-list');
    const voci = Array.from(document.querySelectorAll('.summary-elenco [id]'));
    const campi = Array.from(form.elements).filter((campo) => campo.type !== 'submit');
    let timer = 0;
    let richiesta = null;
    let inSospeso = false;   // data cambiata da tastiera: si cerca all'uscita dal campo
    let daRileggere = false; // date cambiate: un errore va letto di nuovo anche se è uguale a prima

    function mostraScelta() {
        const scelta = elenco.querySelector('input:checked');
        scrivi(document.getElementById('summary-camera'), scelta ? scelta.dataset.camera : '-');
        scrivi(document.getElementById('summary-totale'), scelta ? scelta.dataset.totale : '-');
    }

    // le camere mostrate valgono per la ricerca precedente: non si possono più scegliere
    function sospendi() {
        elenco.querySelectorAll('input').forEach((camera) => {
            camera.checked = false;
            camera.disabled = true;
        });
        mostraScelta();
    }

    function aggiornaErrore(campo, pagina) {
        const nuovo = pagina ? pagina.getElementById(campo.id) : null;
        ['aria-invalid', 'aria-describedby'].forEach((nome) => {
            if (nuovo && nuovo.hasAttribute(nome)) {
                campo.setAttribute(nome, nuovo.getAttribute(nome));
            } else {
                campo.removeAttribute(nome);
            }
        });

        const vecchio = document.getElementById('errore-' + campo.id);
        const errore = pagina ? pagina.getElementById('errore-' + campo.id) : null;
        if (vecchio && errore && vecchio.textContent === errore.textContent && !daRileggere) return;
        if (vecchio) vecchio.remove();
        if (errore) {
            errore.setAttribute('role', 'alert');
            campo.after(errore);
        }
    }

    function mostraRisultati(pagina) {
        const nuovoEsito = pagina.querySelector('.esito-ricerca');
        if (esito.textContent !== nuovoEsito.textContent) esito.replaceChildren(...nuovoEsito.childNodes);
        elenco.replaceChildren(...pagina.getElementById('room-list').childNodes);
        elenco.closest('.rooms').scrollTop = 0;
        voci.forEach((voce) => scrivi(voce, pagina.getElementById(voce.id).textContent));
        aggiornaErrore(arrivo, pagina);
        aggiornaErrore(partenza, pagina);
        daRileggere = false;
    }

    async function cerca() {
        const messaggio = mancanza(arrivo, partenza);
        if (messaggio && daRileggere && avviso.textContent === messaggio) {
            // lo stesso testo viene riletto solo se prima sparisce
            avviso.textContent = '';
            timer = setTimeout(() => scrivi(avviso, messaggio), 100);
        } else {
            scrivi(avviso, messaggio);
        }
        if (messaggio) {
            daRileggere = false;
            // un solo messaggio: via gli errori e i dati della ricerca precedente
            aggiornaErrore(arrivo, null);
            aggiornaErrore(partenza, null);
            voci.forEach((voce) => scrivi(voce, '-'));
            if (elenco.querySelector('[data-totale]')) scrivi(esito, 'Camere della ricerca precedente.');
            return;
        }

        const valori = Array.from(new FormData(form)).filter(([, valore]) => valore !== '');
        const indirizzo = 'camere.php?' + new URLSearchParams(valori);
        richiesta = new AbortController();
        try {
            const risposta = await fetch(indirizzo, { signal: richiesta.signal });
            if (!risposta.ok) throw new Error('stato ' + risposta.status);
            mostraRisultati(new DOMParser().parseFromString(await risposta.text(), 'text/html'));
            history.replaceState(null, '', indirizzo); // ricaricando la pagina la ricerca resta
        } catch (errore) {
            if (errore.name === 'AbortError') return; // nel frattempo i filtri sono cambiati
            scrivi(avviso, 'Non riesco ad aggiornare le camere. Ricarica la pagina.');
        }
    }

    function fermaRicerca() {
        if (richiesta) richiesta.abort();
        clearTimeout(timer);
        sospendi();
    }

    function programmaRicerca(attesa) {
        fermaRicerca();
        inSospeso = false;
        timer = setTimeout(cerca, attesa);
    }

    // da tastiera si aspetta l'uscita dal campo: altrimenti gli errori verrebbero letti
    // a ogni cifra, prima di aver finito di correggere
    function dataCambiata(daTastiera) {
        daRileggere = true;
        if (daTastiera) {
            fermaRicerca();
            inSospeso = true;
        } else {
            programmaRicerca(ATTESA);
        }
    }

    arrivo.addEventListener('input', () => limitaPartenza(arrivo, partenza));
    campi.filter((campo) => campo.type !== 'date')
        .forEach((campo) => campo.addEventListener('input', () => programmaRicerca(ATTESA)));

    seguiDate([arrivo, partenza], dataCambiata, () => {
        if (inSospeso) programmaRicerca(0);
    });
    // con Invio in un campo la ricerca parte subito, senza ricaricare la pagina
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        daRileggere = true;
        programmaRicerca(0);
    });
    elenco.addEventListener('change', mostraScelta);

    // tornando indietro il browser può rimettere filtri diversi da quelli della pagina
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) return;
        limitaPartenza(arrivo, partenza);
        if (campi.some(ripristinato)) {
            programmaRicerca(ATTESA);
        } else {
            mostraScelta();
        }
    });
}

/*
    GIORNI DI CHIUSURA DEL RISTORANTE
    Il calendario non può escludere singoli giorni: l'avviso compare dopo la scelta.
*/

function setupChiusure() {
    const data = document.querySelector('input[data-chiusure]');
    if (!data) return;

    const avviso = document.getElementById('avviso-chiusura');
    const chiusure = data.dataset.chiusure.split(' ');

    data.addEventListener('change', () => {
        const chiuso = data.value !== '' && chiusure.includes(data.value);
        const messaggio = chiuso ? 'In questo giorno il ristorante è chiuso.' : '';
        avviso.textContent = messaggio;
        data.setCustomValidity(messaggio); // blocca anche l'invio del modulo
    });
}

/*
    CODICE QR DELLA VERIFICA IN DUE PASSAGGI
    Si disegna qui, con la libreria js/qrcode.js: la chiave non esce dal sito.
    Senza JavaScript resta la chiave da copiare, già scritta nella pagina.
*/

function setupQr() {
    const riquadro = document.getElementById('qr-totp');
    if (!riquadro || typeof qrcode !== 'function') return;

    const qr = qrcode(0, 'M'); // 0: la dimensione dipende dal testo
    qr.addData(riquadro.dataset.indirizzo);
    qr.make();

    const lato = qr.getModuleCount();
    const margine = 4; // bordo chiaro richiesto dai lettori
    let tracciato = '';
    for (let riga = 0; riga < lato; riga++) {
        for (let colonna = 0; colonna < lato; colonna++) {
            if (qr.isDark(riga, colonna)) {
                tracciato += `M${colonna + margine} ${riga + margine}h1v1h-1z`;
            }
        }
    }

    const SVG = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('viewBox', `0 0 ${lato + margine * 2} ${lato + margine * 2}`);
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', 'Codice QR da inquadrare con l\'app di autenticazione');
    const disegno = document.createElementNS(SVG, 'path');
    disegno.setAttribute('d', tracciato);
    svg.append(disegno);
    riquadro.append(svg);
    riquadro.hidden = false;
}

document.addEventListener('DOMContentLoaded', () => {
    setupThemeToggle();
    setupMenus();
    setupMenuRistorante();
    setupCamere();
    setupChiusure();
    setupQr();
});