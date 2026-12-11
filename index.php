<?php
/**
 * Лабораторна робота №8.
 * Завдання 1–3: отримання JSON з REST API, json_decode() та вивід у HTML-таблицю.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$result  = fetchLab8Data();
$people  = $result['people'];
$columns = buildColumns($people);
$online  = (bool)$result['ok'];
$count   = count($people);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ЛР8 — REST API та HTML-таблиця</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <a href="index.php" class="brand">
        <span class="logo-badge">WEB</span> Лабораторна №8
    </a>
    <div class="nav-links">
        <a href="index.php" class="active">REST API → таблиця</a>
        <a href="json.php">json.php (ЛР6)</a>
        <a href="preview.php">preview.php</a>
    </div>
</nav>

<div class="wide-container">
    <div class="header-title">
        <span class="tag-badge">Завдання 1–3 — REST API, JSON та PHP</span>
        <h1>Записи про людей з REST API</h1>
        <p>
            Скрипт отримує JSON за допомогою <code>cURL</code> або <code>file_get_contents()</code>,
            перетворює його функцією <code>json_decode()</code>, рекурсивно об’єднує всі записи
            про людей в один масив і виводить його в HTML-таблицю.
        </p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-num"><?= $count ?></div>
            <div class="stat-label">записів у масиві</div>
        </div>
        <div class="stat-card">
            <div class="stat-num stat-num-small"><?= $online ? 'Онлайн' : 'Демо' ?></div>
            <div class="stat-label">джерело даних</div>
        </div>
        <div class="stat-card">
            <div class="stat-num stat-num-small"><?= e($result['transport']) ?></div>
            <div class="stat-label">транспорт HTTP</div>
        </div>
    </div>

    <div class="card">
        <div class="table-toolbar">
            <div class="toolbar-left">
                <a href="index.php" class="btn btn-inline btn-sm">↻ Оновити дані</a>
                <a href="json.php" class="btn btn-inline btn-secondary btn-sm">json.php</a>
                <a href="preview.php" class="btn btn-inline btn-outline btn-sm">preview.php</a>
            </div>
            <span class="badge <?= $online ? 'badge-green' : 'badge-yellow' ?>">
                <?= $online ? 'HTTP 200 — дані API' : 'HTTP ' . (int)$result['code'] . ' — резервний набір' ?>
            </span>
        </div>

        <?php if (!$online): ?>
            <div class="alert alert-info alert-visible">
                <strong>Зверніть увагу:</strong> зовнішній сервер
                <code><?= e(LAB8_API_URL) ?></code> тимчасово повернув помилку
                <em><?= e($result['error']) ?></em>. Для стабільної демонстрації таблиці
                активовано резервний набір даних тієї самої структури. Щойно API відновиться,
                сторінка автоматично покаже його реальні записи.
            </div>
        <?php endif; ?>

        <div class="source-line">
            <span>Джерело: <code><?= e($result['url']) ?></code></span>
            <span>Оновлено: <?= e($result['fetched_at']) ?></span>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width: 54px;">#</th>
                        <?php foreach ($columns as $label): ?>
                            <th><?= e($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if ($people === []): ?>
                    <tr>
                        <td colspan="<?= count($columns) + 1 ?>" class="empty-cell">
                            API не повернуло жодного запису про людей.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($people as $index => $person): ?>
                        <tr class="fade-in">
                            <td class="row-number"><?= $index + 1 ?></td>
                            <?php foreach ($columns as $key => $label): ?>
                                <?php $value = (string)($person[$key] ?? ''); ?>
                                <td>
                                    <?php if ($value === ''): ?>
                                        <span class="muted">—</span>
                                    <?php elseif ($key === 'name'): ?>
                                        <strong><?= e($value) ?></strong>
                                    <?php elseif ($key === 'email'): ?>
                                        <a href="mailto:<?= e($value) ?>"><?= e($value) ?></a>
                                    <?php elseif ($key === 'phone'): ?>
                                        <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $value)) ?>"><?= e($value) ?></a>
                                    <?php elseif ($key === 'website'): ?>
                                        <a href="<?= e($value) ?>" target="_blank" rel="noopener"><?= e($value) ?></a>
                                    <?php elseif ($key === 'company' || $key === 'affiliation' || $key === 'group' || $key === 'status'): ?>
                                        <span class="badge badge-blue"><?= e($value) ?></span>
                                    <?php else: ?>
                                        <?= e($value) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>Усього записів: <strong><?= $count ?></strong></span>
            <span>Формат: <strong>JSON</strong> → <code>json_decode()</code> → PHP-масив</span>
        </div>
    </div>

    <div class="card card-spaced">
        <h2 class="section-title">Як працює скрипт</h2>
        <div class="steps">
            <div class="step">
                <span class="step-num">1</span>
                <div>
                    <strong>Запит до REST API</strong>
                    <p><code>httpGet()</code> виконує GET-запит з параметрами <code>user=student</code> та <code>pass=p@ssw0rd</code> через cURL, а за його відсутності — через <code>file_get_contents()</code>.</p>
                </div>
            </div>
            <div class="step">
                <span class="step-num">2</span>
                <div>
                    <strong>Декодування JSON</strong>
                    <p><code>json_decode($json, true)</code> перетворює відповідь сервера на асоціативний масив PHP.</p>
                </div>
            </div>
            <div class="step">
                <span class="step-num">3</span>
                <div>
                    <strong>Об’єднання та вивід</strong>
                    <p><code>collectPeople()</code> рекурсивно знаходить усі записи про людей у будь-яких вкладених структурах, <code>normalizePerson()</code> зводить поля до єдиного вигляду, а цикл <code>foreach</code> формує рядки HTML-таблиці.</p>
                </div>
            </div>
        </div>

        <?php if ($result['raw'] !== null && $result['raw'] !== ''): ?>
            <details class="raw-json">
                <summary>Показати сирий JSON-код відповіді</summary>
                <pre class="code-block"><?= e($result['raw']) ?></pre>
            </details>
        <?php endif; ?>
    </div>

    <p class="page-footer">
        Лабораторна робота №8 · ВНТУ · REST API та структуровані формати даних
    </p>
</div>
</body>
</html>
