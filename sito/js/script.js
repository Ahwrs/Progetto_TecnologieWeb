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
    const stato = document.getElementById('menu-stato');

    if (categorie.length === 0) return;

    let corrente = 0;

    function mostra(indice, annuncia) {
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

        // annuncio per gli screen reader (non alla prima visualizzazione)
        if (annuncia && stato) {
            const titolo = categorie[corrente].querySelector('h3').textContent;
            stato.textContent = titolo + ', categoria ' + (corrente + 1) + ' di ' + categorie.length;
        }
    }

    precedente.addEventListener('click', () => mostra(corrente - 1, true));
    successiva.addEventListener('click', () => mostra(corrente + 1, true));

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
        mostra(dx < 0 ? corrente + 1 : corrente - 1, true);
    }, { passive: true });

    pulsanti.forEach((pulsante) => {
        pulsante.addEventListener('click', (event) => {
            const indice = categorie.findIndex((c) => '#' + c.id === pulsante.getAttribute('href'));
            if (indice === -1) return;
            event.preventDefault();
            mostra(indice, true);
        });
    });

    // se l'indirizzo contiene già una categoria (es. ristorante.php#dolci) parte da quella
    const iniziale = categorie.findIndex((c) => '#' + c.id === window.location.hash);
    mostra(iniziale === -1 ? 0 : iniziale, false);
}

/*
    RIEPILOGO DELLA CAMERA SCELTA
    Date, notti e ospiti li scrive il server dopo la ricerca. Qui si aggiungono
    solo la camera e il totale, letti dagli attributi data- del radio.
*/

function setupRiepilogoCamera() {
    const elenco = document.getElementById('room-list');
    if (!elenco) return;

    function aggiorna() {
        const scelta = elenco.querySelector('input[name="tipologia"]:checked');
        if (!scelta) return;
        document.getElementById('summary-camera').textContent = scelta.dataset.camera;
        document.getElementById('summary-totale').textContent = scelta.dataset.totale || 'Scegli le date';
    }

    elenco.addEventListener('change', aggiorna);
    aggiorna(); // il browser può ripristinare la scelta tornando indietro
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
    setupRiepilogoCamera();
    setupQr();
});