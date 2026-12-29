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

## Account per la correzione

| Email | Password | Ruolo |
| --- | --- | --- |
| `user` | `user` | cliente |
| `admin` | `admin` | admin |

## Pubblicazione sul server universitario

1. Copiare il **contenuto** di `sito/` nella cartella pubblica. Le altre cartelle non vanno pubblicate.
2. Copiare `php/config.esempio.php` in `php/config.php` e completarlo.
3. Creare le tabelle e controllare che `php/db.php` non si apra dal browser.

La creazione delle tabelle e le regole del database sono in [db/ISTRUZIONI.md](db/ISTRUZIONI.md).
