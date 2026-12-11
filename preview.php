<?php
/**
 * Лабораторна робота №8. Бонусне завдання 3.
 * preview.php — отримує JSON від json.php та перетворює його в HTML-таблицю.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$jsonUrl = getenv('LAB8_JSON_URL');
if ($jsonUrl === false || $jsonUrl === '') {
    $jsonUrl = absoluteUrl('json.php');
}

$response = httpGet($jsonUrl);
$rows = [];
$error = '';

if ($response['body'] === null) {
    $error = 'Не вдалося отримати дані з json.php: ' . $response['error'];
} else {
    $decoded = json_decode($response['body'], true);

    if (!is_array($decoded)) {
        $error = 'json.php повернув некоректний JSON: ' . json_last_error_msg();
    } elseif (isset($decoded['responses']) && is_array($decoded['responses'])) {
        $rows = array_values(array_filter($decoded['responses'], 'is_array'));
    } else {
        $rows = array_values(array_filter($decoded, 'is_array'));
    }
}

$count = count($rows);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ЛР8 — preview.php: анкети ЛР6 у таблиці</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <a href="index.php" class="brand">
        <span class="logo-badge">WEB</span> Лабораторна №8
    </a>
    <div class="nav-links">
        <a href="index.php">REST API → таблиця</a>
        <a href="json.php">json.php (ЛР6)</a>
        <a href="preview.php" class="active">preview.php</a>
    </div>
</nav>

<div class="wide-container">
    <div class="header-title">
        <span class="tag-badge">Бонусні завдання 1–3 — інтеграція з ЛР6</span>
        <h1>Попередній перегляд відповідей анкети</h1>
        <p>
            Сторінка <code>preview.php</code> за допомогою <code>file_get_contents()</code> або
            <code>cURL</code> отримує JSON від <code>json.php</code>, декодує його та будує HTML-таблицю
            з усіма анкетами лабораторної роботи №6.
        </p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-num"><?= $count ?></div>
            <div class="stat-label">анкет отримано</div>
        </div>
        <div class="stat-card">
            <div class="stat-num stat-num-small">JSON</div>
            <div class="stat-label">формат обміну</div>
        </div>
        <div class="stat-card">
            <div class="stat-num stat-num-small"><?= e($response['transport']) ?></div>
            <div class="stat-label">транспорт HTTP</div>
        </div>
    </div>

    <div class="card">
        <div class="table-toolbar">
            <div class="toolbar-left">
                <a href="preview.php" class="btn btn-inline btn-sm">↻ Оновити таблицю</a>
                <a href="json.php" class="btn btn-inline btn-secondary btn-sm" target="_blank" rel="noopener">Відкрити json.php</a>
                <a href="index.php" class="btn btn-inline btn-outline btn-sm">До REST API</a>
            </div>
            <span class="badge <?= $error === '' ? 'badge-green' : 'badge-red' ?>">
                <?= $error === '' ? 'Дані отримано' : 'Помилка' ?>
            </span>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error alert-visible">
                <strong>Помилка:</strong> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="source-line">
            <span>Джерело JSON: <code><?= e($jsonUrl) ?></code></span>
            <span>Запитів до json.php: 1</span>
        </div>

        <div class="table-responsive">
            <table class="preview-table">
                <colgroup>
                    <col style="width: 5%;">
                    <col style="width: 22%;">
                    <col style="width: 12%;">
                    <col style="width: 15%;">
                    <col style="width: 17%;">
                    <col style="width: 17%;">
                    <col style="width: 12%;">
                </colgroup>
                <thead>
                    <tr>
                        <th style="width: 48px;">#</th>
                        <th>Респондент</th>
                        <th>Час доби</th>
                        <th>Формат навчання</th>
                        <th>Хобі</th>
                        <th>Побажання</th>
                        <th>Дата / джерело</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="7" class="empty-cell">
                            Даних не знайдено. Перевірте, чи існує база ЛР6 або каталог <code>survey/</code>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $index => $row): ?>
                        <tr class="fade-in">
                            <td class="row-number"><?= $index + 1 ?></td>
                            <td>
                                <strong><?= e($row['name'] ?? 'Без імені') ?></strong><br>
                                <?php if (!empty($row['email'])): ?>
                                    <a href="mailto:<?= e($row['email']) ?>" class="cell-sub"><?= e($row['email']) ?></a>
                                <?php else: ?>
                                    <span class="muted cell-sub">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($row['q1'] ?? '—') ?></td>
                            <td><span class="badge badge-blue"><?= e($row['q2'] ?? '—') ?></span></td>
                            <td class="cell-wrap"><?= e($row['q3'] ?? '—') ?></td>
                            <td class="cell-wrap"><?= e($row['q4'] !== '' ? $row['q4'] : '—') ?></td>
                            <td class="date-cell">
                                <?= e($row['submitted_at'] ?? '—') ?><br>
                                <?php $sourceLabel = strpos((string)($row['source'] ?? ''), 'SQLite') === 0 ? 'SQLite' : 'JSON'; ?>
                                <span class="badge badge-gray cell-sub"><?= e($sourceLabel) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>Усього анкет: <strong><?= $count ?></strong></span>
            <span>Джерело даних: <strong>SQLite ЛР6 + збережені JSON-файли</strong></span>
        </div>
    </div>

    <p class="page-footer">
        Лабораторна робота №8 · Бонус: json.php → preview.php · ВНТУ
    </p>
</div>
</body>
</html>
