<?php
declare(strict_types=1);

// Inizio di ogni pagina, fino all'apertura di <main>.
// Prima di includerlo la pagina definisce:
//   $pagina       nome del file senza .php
//   $titolo       titolo breve, usato in <title> e nella breadcrumb
//   $descrizione  testo per i motori di ricerca
// Solo errore.php definisce $base, la cartella del sito da cui partono i percorsi relativi,
// e $guasto: se è vero il database può non rispondere, quindi non si legge l'utente
// e non si mostra il suo menu.

$menuPrincipale = [
    'index' => '<span lang="en">Home</span>',
    'camere' => 'Camere',
    'ristorante' => 'Ristorante',
    'attivita' => 'Attività',
];
$guasto ??= false;
$utente = $guasto ? null : utenteCorrente();
$menuUtente = match (true) {
    $guasto => [],
    $utente !== null => ['sicurezza' => 'Sicurezza'],
    default => ['accesso' => 'Accedi', 'registrazione' => 'Registrati'],
};
$home = $pagina === 'index';
// con <base> anche le ancore partirebbero da lì: serve l'indirizzo aperto
$indirizzo = isset($base) ? '/' . ltrim($_SERVER['REQUEST_URI'], '/') : '';
?>
<!DOCTYPE html>

<html lang="it" data-theme="dark">
    <head>
        <meta charset="utf-8">
        <?php if (isset($base)): ?>
            <base href="<?= htmlspecialchars($base) ?>">
        <?php endif; ?>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title><?= $home ? NOME_LOCANDA : htmlspecialchars($titolo) . ' - ' . NOME_LOCANDA ?></title>

        <meta name="description" content="<?= htmlspecialchars($descrizione) ?>">
        <meta name="keywords" content="locanda, montagna, Trentino, camere, ristorante, escursioni">

        <link rel="icon" type="image/svg+xml" href="resources/logo.svg">
        <link rel="apple-touch-icon" sizes="180x180" href="resources/icona-180.png">
        <link rel="stylesheet" href="<?= risorsa('css/mobile-first.css') ?>" media="screen">
        <link rel="stylesheet" href="<?= risorsa('css/desktop.css') ?>" media="screen and (min-width: 1024px)">
        <link rel="stylesheet" href="<?= risorsa('css/stampa.css') ?>" media="print">
        <script src="<?= risorsa('js/script.js') ?>"></script>
    </head>

    <body>
        <a class="jump-to-content" href="<?= htmlspecialchars($indirizzo) ?>#contenuto">Salta al contenuto</a>

        <header>
            <?php if (!$home): ?><a href="index.php"><?php endif; ?>
                <div class="logo">
                    <span class="logo-icona" aria-hidden="true"></span>
                    <span>La Locanda di Montagna</span>
                </div>
            <?php if (!$home): ?></a><?php endif; ?>

            <button class="header-button" id="nav-button" aria-label="Menù di navigazione" aria-controls="nav-menu" aria-expanded="false">
                <svg class="nav-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24" width="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <line x1="4" y1="6" x2="20" y2="6"/>
                    <line x1="4" y1="12" x2="20" y2="12"/>
                    <line x1="4" y1="18" x2="20" y2="18"/>
                </svg>
            </button>
            <nav class="header-menu" id="nav-menu" aria-label="Menù di navigazione">
                <ul>
                    <?= vociMenu($menuPrincipale, $pagina, 'current-link') ?>
                </ul>
            </nav>

            <div class="header-buttons">
                <label class="header-button" id="theme-button">
                    <span class="sr-only">Tema chiaro</span>
                    <input type="checkbox" id="DarkLight" name="DarkLight">
                    <span class="slider" aria-hidden="true"></span>
                </label>
                <?php if ($menuUtente !== []): ?>
                <button class="header-button" id="user-button" aria-label="Menù utente" aria-controls="user-menu" aria-expanded="false">
                    <svg class="user-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24" width="24" fill="currentColor" aria-hidden="true">
                        <path d="M9.18,10.83Q8,9.65 8,8T9.18,5.18T12,4t2.83,1.18T16,8t-1.17,2.82T12,12T9.18,10.83ZM4,20V17.2q0-0.85 0.44-1.56q0.44-0.71 1.16-1.09q1.55-0.78 3.15-1.16T12,13t3.25,0.39t3.15,1.16q0.72,0.38 1.16,1.09T20,17.2V20H4Zm2-2H18V17.2q0-0.27-0.14-0.5q-0.14-0.22-0.36-0.35q-1.35-0.68-2.72-1.01T12,15T9.23,15.34T6.5,16.35Q6.28,16.48 6.14,16.7Q6,16.93 6,17.2V18Zm7.41-8.59Q14,8.82 14,8T13.41,6.59T12,6T10.59,6.59Q10,7.18 10,8t0.59,1.41T12,10t1.41-0.59ZM12,8Zm0,10Z"/>
                    </svg>
                </button>
                <?php endif; ?>
            </div>

            <?php if ($menuUtente !== []): ?>
            <nav class="header-menu" id="user-menu" aria-label="Menù utente">
                <ul>
                    <?php if ($utente !== null): ?>
                        <li class="nome-utente"><?= htmlspecialchars($utente['nome']) ?></li>
                    <?php endif; ?>
                    <?= vociMenu($menuUtente, $pagina, 'current-link') ?>
                    <?php if ($utente !== null): ?>
                        <li><?= pulsanteUscita() ?></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </header>

        <nav aria-label="Percorso" id="breadcrumb">
            <ol>
                <?php if ($home): ?>
                    <li aria-current="page"><span lang="en">Home</span></li>
                <?php else: ?>
                    <li><a href="index.php"><span lang="en">Home</span></a></li>
                    <li aria-current="page"><?= htmlspecialchars($titolo) ?></li>
                <?php endif; ?>
            </ol>
        </nav>

