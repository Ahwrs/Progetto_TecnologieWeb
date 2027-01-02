// Alla fine cancella solo ciò che hanno creato le prove.

const { sql, DOMINIO } = require('./aiuto');

module.exports = () => {
    sql(`DELETE FROM utenti WHERE email LIKE '%${DOMINIO}';
         DELETE FROM tentativi_accesso WHERE email LIKE '%${DOMINIO}'`);
};
