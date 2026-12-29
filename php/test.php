<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$versione = db()->query('SELECT VERSION()')->fetchColumn();
$righe = db()->query(
    'SELECT t.esposizione, COUNT(c.id) AS camere
       FROM tipologie_camera t JOIN camere c ON c.tipologia_id = t.id
      GROUP BY t.esposizione'
)->fetchAll();
?>
<!doctype html>
<html lang="it">
<head><meta charset="utf-8"><title>Prova ambiente</title></head>
<body>
  <h1>Ambiente funzionante</h1>
  <p>PHP <?= htmlspecialchars(PHP_VERSION) ?>, database <?= htmlspecialchars((string) $versione) ?></p>
  <ul>
    <?php foreach ($righe as $r): ?>
      <li>Camere esposte a <?= htmlspecialchars($r['esposizione']) ?>: <?= (int) $r['camere'] ?></li>
    <?php endforeach; ?>
  </ul>
</body>
</html>
