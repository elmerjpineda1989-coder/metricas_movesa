<?php
require 'app/Core/Database.php';
$db = app\Core\Database::getInstance()->getConnection();

// Check PT_VW_USUARIOS columns
$stmt = $db->query("SELECT TOP 1 * FROM MOVESA..PT_VW_USUARIOS");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo "=== PT_VW_USUARIOS columns ===\n";
echo implode(", ", array_keys($row)) . "\n\n";

// Check a sample row
echo "Sample: " . json_encode($row, JSON_PRETTY_PRINT) . "\n";
