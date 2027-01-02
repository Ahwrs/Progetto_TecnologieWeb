# Locanda di Montagna

Sito di una locanda (camere, ristorante, attività) per il corso di Tecnologie Web.

## Avvio in locale

Serve Docker.

```
docker compose up -d --build
```

| Servizio | Indirizzo |
| --- | --- |
| Sito | http://localhost:8080 |
| phpMyAdmin | http://localhost:8081 |

Il database si crea da solo al primo avvio. Se cambiano gli script in `db/init/`, va ricreato:

```
docker compose down -v
docker compose up -d --build
```

**Attenzione:** `-v` cancella tutti i dati locali.

### Verifica in due passaggi (facoltativa)

Per attivarla serve una chiave in un file `.env`, che resta solo sul proprio computer:

1. Copiare `.env.example` in `.env`.
2. Generare la chiave con `docker exec locanda-web-1 php -r "echo bin2hex(random_bytes(32));"` e scriverla dopo `CHIAVE_2FA=`.
3. Eseguire `docker compose up -d`.

Si attiva dal menu utente, voce «Sicurezza», con un account registrato: per `user` e `admin` non è disponibile.

### Prove automatiche

Con il sito avviato e `CHIAVE_2FA` impostata, servono Node.js e Google Chrome:

```
cd prove
npm ci
npm test
```

Usano il sito come un visitatore, in circa 40 secondi. Creano account che finiscono in `@prova-locale.it` e alla fine cancellano solo quelli. Una parte sola: `npm test -- camere`. Le stesse prove partono su GitHub a ogni push.

## Account per la correzione

| Email | Password | Ruolo |
| --- | --- | --- |
| `user` | `user` | cliente |
| `admin` | `admin` | admin |

## Pubblicazione sul server universitario

1. Copiare il **contenuto** di `sito/` nella cartella pubblica. Le altre cartelle non vanno pubblicate.
2. Copiare `php/config.esempio.php` in `php/config.php` e completarlo, compresa `CHIAVE_2FA`.
3. Se il sito sta in una sottocartella, scrivere il percorso completo di `errore.php` nelle due righe `ErrorDocument` di `.htaccess`.
4. Creare le tabelle, poi controllare dal browser che `php/db.php` e un indirizzo inventato mostrino «Pagina non trovata».

La creazione delle tabelle e le regole del database sono in [db/ISTRUZIONI.md](db/ISTRUZIONI.md).
