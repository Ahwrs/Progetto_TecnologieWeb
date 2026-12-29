-- Solo per l'ambiente locale: utente dell'applicazione, senza permessi sulla struttura
CREATE USER 'studente'@'%' IDENTIFIED BY 'studente_locale';
GRANT SELECT, INSERT, UPDATE, DELETE ON locanda.* TO 'studente'@'%';
