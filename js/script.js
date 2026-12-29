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

const THEME_KEY = 'tema';

const savedTheme = localStorage.getItem(THEME_KEY);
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
        localStorage.setItem(THEME_KEY, theme);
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

    const buttons = Array.from(document.querySelectorAll('.header-buttons button[aria-controls]'))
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

document.addEventListener('DOMContentLoaded', () => {
    setupThemeToggle();
    setupMenus();
});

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

    // usata da frecce e link: porta il focus sul titolo della nuova categoria
    function vaiA(indice) {
        mostra(indice);

        const titolo = categorie[corrente].querySelector('h3');
        titolo.setAttribute('tabindex', '-1');
        setTimeout(() => titolo.focus({ preventScroll: true }), 100);
    }

    // da qui in poi il menu mostra una categoria alla volta
    slider.classList.add('attivo');
    precedente.hidden = false;
    successiva.hidden = false;
    // senza scorrimento interno il contenitore non deve più ricevere il focus
    contenitore.removeAttribute('tabindex');
    contenitore.removeAttribute('role');
    contenitore.removeAttribute('aria-label');

    precedente.addEventListener('click', () => vaiA(corrente - 1));
    successiva.addEventListener('click', () => vaiA(corrente + 1));

    pulsanti.forEach((pulsante) => {
        pulsante.addEventListener('click', (event) => {
            const indice = categorie.findIndex((c) => '#' + c.id === pulsante.getAttribute('href'));
            if (indice === -1) return;
            event.preventDefault();
            vaiA(indice);
        });
    });

    // se l'indirizzo contiene già una categoria (es. ristorante.html#dolci) parte da quella
    const iniziale = categorie.findIndex((c) => '#' + c.id === window.location.hash);
    mostra(iniziale === -1 ? 0 : iniziale);
}

document.addEventListener('DOMContentLoaded', setupMenuRistorante);