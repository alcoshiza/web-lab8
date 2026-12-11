<?php
/**
 * Лабораторна робота №8. Бонусні завдання 1–2.
 * json.php — виводить усі відповіді анкет ЛР6 у форматі JSON.
 *
 * Джерела:
 *   1) SQLite-база ЛР6 (таблиця responses);
 *   2) старі JSON-файли анкет із каталогу survey/ (парсинг збережених анкет).
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$responses = loadLab6Responses();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Total-Count: ' . count($responses));

echo json_encode(
    $responses,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
);
