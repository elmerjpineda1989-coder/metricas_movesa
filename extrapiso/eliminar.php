<?php
require_once __DIR__ . '/config/db.php';
if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    $pdo->prepare('DELETE FROM actividades WHERE id=?')->execute([(int)$_GET['id']]);
}
header('Location: index.php?msg=del');
