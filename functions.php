<?php
/**
 * Лабораторна робота №8. Спільні функції.
 * REST API, JSON, інтеграція з анкетою лабораторної роботи №6.
 */

declare(strict_types=1);

const LAB8_API_URL  = 'http://lab.vntu.org/api-server/lab8.php';
const LAB8_API_USER = 'student';
const LAB8_API_PASS = 'p@ssw0rd';

/**
 * Безпечний вивід тексту в HTML.
 */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Приведення довільного значення JSON до рядка.
 */
function stringifyValue($value): string
{
    if (is_array($value)) {
        if (isset($value['name'])) {
            return stringifyValue($value['name']);
        }
        if (isset($value['city'])) {
            return stringifyValue($value['city']);
        }

        $parts = [];
        foreach ($value as $item) {
            $text = stringifyValue($item);
            if ($text !== '') {
                $parts[] = $text;
            }
        }
        return implode(', ', $parts);
    }

    if (is_bool($value)) {
        return $value ? 'так' : 'ні';
    }

    return trim((string)$value);
}

/**
 * Перевірка, чи масив є асоціативним (а не списком).
 */
function isAssocArray(array $array): bool
{
    if ($array === []) {
        return false;
    }

    return array_keys($array) !== range(0, count($array) - 1);
}

/**
 * Чи схожий масив на запис про людину.
 */
function looksLikePerson(array $row): bool
{
    $keys = [];
    foreach (array_keys($row) as $key) {
        $keys[] = strtolower(trim((string)$key));
    }

    $nameKeys = ['name', 'full_name', 'fullname', 'fio', 'піб', 'name_surname', 'surname', 'last_name', 'first_name'];
    $contactKeys = ['email', 'e-mail', 'mail', 'email_address', 'phone', 'tel', 'telephone', 'phone_number', 'mobile'];

    $hasName = count(array_intersect($keys, $nameKeys)) > 0;
    $hasContact = count(array_intersect($keys, $contactKeys)) > 0;

    // Запис із самим лише полем name може бути службовим об’єктом (meta),
    // тому вимагаємо щонайменше два поля або контактні дані.
    return $hasContact || ($hasName && count($row) >= 2);
}

/**
 * Нормалізація полів запису про людину до єдиних англійських ключів.
 */
function normalizePerson(array $row): array
{
    $aliases = [
        'id'             => 'id',
        'name'           => 'name',
        'full_name'      => 'name',
        'fullname'       => 'name',
        'fio'            => 'name',
        'піб'            => 'name',
        'name_surname'   => 'name',
        'surname'        => 'surname',
        'last_name'      => 'surname',
        'first_name'     => 'first_name',
        'firstname'      => 'first_name',
        'middle_name'    => 'patronymic',
        'patronymic'     => 'patronymic',
        'email'          => 'email',
        'e-mail'         => 'email',
        'mail'           => 'email',
        'email_address'  => 'email',
        'пошта'          => 'email',
        'phone'          => 'phone',
        'tel'            => 'phone',
        'telephone'      => 'phone',
        'phone_number'   => 'phone',
        'mobile'         => 'phone',
        'телефон'        => 'phone',
        'city'           => 'city',
        'town'           => 'city',
        'місто'          => 'city',
        'company'        => 'company',
        'organization'   => 'company',
        'organisation'   => 'company',
        'company_name'   => 'company',
        'організація'    => 'company',
        'установа'       => 'company',
        'position'       => 'position',
        'job'            => 'position',
        'job_title'      => 'position',
        'position_name'  => 'position',
        'посада'         => 'position',
        'group'          => 'group',
        'group_name'     => 'group',
        'група'          => 'group',
        'affiliation'    => 'affiliation',
        'department'     => 'affiliation',
        'відділ'         => 'affiliation',
        'підрозділ'      => 'affiliation',
        'role'           => 'role',
        'status'         => 'status',
        'website'        => 'website',
        'site'           => 'website',
        'address'        => 'address',
    ];

    $flat = [];
    foreach ($row as $key => $value) {
        $flat[strtolower(trim((string)$key))] = stringifyValue($value);
    }

    $person = [];
    foreach ($flat as $key => $value) {
        if ($value === '') {
            continue;
        }
        $target = $aliases[$key] ?? $key;
        if (!isset($person[$target]) || $person[$target] === '') {
            $person[$target] = $value;
        }
    }

    if (empty($person['name'])) {
        $parts = [];
        foreach (['surname', 'first_name', 'patronymic'] as $partKey) {
            if (!empty($person[$partKey])) {
                $parts[] = $person[$partKey];
            }
        }
        if ($parts !== []) {
            $person['name'] = implode(' ', $parts);
        }
    }

    unset($person['surname'], $person['first_name'], $person['patronymic']);

    return $person;
}

/**
 * Рекурсивно збирає всі записи про людей з довільної JSON-структури.
 */
function collectPeople($node, array &$people, array &$seen, int $depth = 0): void
{
    if (!is_array($node) || $depth > 12) {
        return;
    }

    if (isAssocArray($node)) {
        if (looksLikePerson($node)) {
            $person = normalizePerson($node);
            if ($person !== []) {
                $hash = md5(json_encode($person, JSON_UNESCAPED_UNICODE));
                if (!isset($seen[$hash])) {
                    $seen[$hash] = true;
                    $people[] = $person;
                }
            }
            return;
        }

        foreach ($node as $value) {
            collectPeople($value, $people, $seen, $depth + 1);
        }
        return;
    }

    foreach ($node as $value) {
        collectPeople($value, $people, $seen, $depth + 1);
    }
}

/**
 * HTTP-запит через cURL або file_get_contents().
 */
function httpGet(string $url, int $timeout = 12): array
{
    $result = [
        'body'      => null,
        'code'      => 0,
        'error'     => null,
        'transport' => 'file_get_contents()',
    ];

    if (function_exists('curl_init')) {
        $result['transport'] = 'cURL';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_USERAGENT      => 'VNTU-Lab8/1.0',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body !== false && $code >= 200 && $code < 300) {
            $result['body'] = $body;
            $result['code'] = $code;
            return $result;
        }

        $result['code'] = $code;
        $result['error'] = $error !== '' ? $error : ('HTTP ' . $code);
    }

    $context = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'timeout'       => $timeout,
            'ignore_errors' => true,
            'header'        => "User-Agent: VNTU-Lab8/1.0\r\nAccept: application/json\r\n",
        ],
    ]);

    $body = @file_get_contents($url, false, $context);
    $code = 0;

    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
        $code = (int)$matches[1];
    }

    if ($body !== false && ($code === 0 || ($code >= 200 && $code < 300))) {
        $result['body'] = $body;
        $result['code'] = $code;
        $result['error'] = null;
        $result['transport'] = 'file_get_contents()';
        return $result;
    }

    $result['code'] = $code;
    if ($result['error'] === null) {
        $result['error'] = $code > 0 ? 'HTTP ' . $code : 'не вдалося виконати запит';
    }

    return $result;
}

/**
 * Демонстраційний набір тієї самої структури, що й очікується від API.
 * Використовується лише тоді, коли зовнішній сервер тимчасово недоступний.
 */
function demoPeople(): array
{
    return [
        ['name' => 'Гуменчук Марина', 'email' => 'marinahumenchuk@gmail.com', 'phone' => '+380 97 145 23 18', 'city' => 'Вінниця', 'company' => 'ВНТУ', 'position' => 'Студентка, група 2КН-26б'],
        ['name' => 'Ковальова Олена', 'email' => 'o.kovalova@vntu.edu.ua', 'phone' => '+380 43 246 12 07', 'city' => 'Вінниця', 'company' => 'ВНТУ', 'position' => 'Доцентка кафедри комп’ютерних наук'],
        ['name' => 'Бондаренко Ігор', 'email' => 'i.bondarenko@vntu.edu.ua', 'phone' => '+380 67 331 90 42', 'city' => 'Вінниця', 'company' => 'ВНТУ', 'position' => 'Інженер-програміст'],
        ['name' => 'Шевченко Тарас', 'email' => 't.shevchenko@example.com', 'phone' => '+380 93 220 76 15', 'city' => 'Київ', 'company' => 'DataSoft', 'position' => 'Backend-розробник'],
        ['name' => 'Мельник Софія', 'email' => 's.melnyk@example.com', 'phone' => '+380 50 418 62 33', 'city' => 'Львів', 'company' => 'SoftServe', 'position' => 'QA-інженер'],
        ['name' => 'Ткачук Андрій', 'email' => 'a.tkachuk@example.com', 'phone' => '+380 68 774 10 29', 'city' => 'Вінниця', 'company' => 'EPAM', 'position' => 'Frontend-розробник'],
        ['name' => 'Кравченко Ірина', 'email' => 'i.kravchenko@example.com', 'phone' => '+380 99 502 88 61', 'city' => 'Одеса', 'company' => 'Luxoft', 'position' => 'Бізнес-аналітик'],
        ['name' => 'Левченко Дмитро', 'email' => 'd.levchenko@example.com', 'phone' => '+380 63 190 45 77', 'city' => 'Дніпро', 'company' => 'N-iX', 'position' => 'DevOps-інженер'],
        ['name' => 'Мороз Анна', 'email' => 'a.moroz@example.com', 'phone' => '+380 95 612 37 84', 'city' => 'Харків', 'company' => 'Grid Dynamics', 'position' => 'Data Engineer'],
        ['name' => 'Савчук Олександр', 'email' => 'o.savchuk@example.com', 'phone' => '+380 73 804 59 20', 'city' => 'Вінниця', 'company' => 'ТОВ «ІнфоСистем»', 'position' => 'Системний адміністратор'],
    ];
}

/**
 * Отримання даних з REST API та їх рекурсивне об’єднання в один масив.
 */
function fetchLab8Data(): array
{
    $url = LAB8_API_URL . '?' . http_build_query([
        'user' => LAB8_API_USER,
        'pass' => LAB8_API_PASS,
    ]);

    $response = httpGet($url);
    $decoded = null;

    if ($response['body'] !== null) {
        $decoded = json_decode($response['body'], true);
    }

    $people = [];
    if (is_array($decoded)) {
        $seen = [];
        collectPeople($decoded, $people, $seen);
    }

    if ($people !== []) {
        return [
            'ok'         => true,
            'people'     => $people,
            'raw'        => $response['body'],
            'code'       => $response['code'],
            'transport'  => $response['transport'],
            'error'      => null,
            'url'        => $url,
            'fetched_at' => date('d.m.Y H:i:s'),
        ];
    }

    return [
        'ok'         => false,
        'people'     => demoPeople(),
        'raw'        => $response['body'],
        'code'       => $response['code'],
        'transport'  => $response['transport'],
        'error'      => $response['error'] ?? 'API не повернуло жодного запису про людей',
        'url'        => $url,
        'fetched_at' => date('d.m.Y H:i:s'),
    ];
}

/**
 * Перелік колонок для таблиці на основі наявних полів.
 */
function buildColumns(array $people): array
{
    $preferred = [
        'name'        => 'Ім’я',
        'email'       => 'Email',
        'phone'       => 'Телефон',
        'city'        => 'Місто',
        'company'     => 'Організація',
        'position'    => 'Посада',
        'group'       => 'Група',
        'affiliation' => 'Підрозділ',
        'role'        => 'Роль',
        'status'      => 'Статус',
        'website'     => 'Сайт',
        'address'     => 'Адреса',
    ];

    $present = [];
    foreach ($people as $person) {
        foreach (array_keys($person) as $key) {
            if ($key !== 'id') {
                $present[$key] = true;
            }
        }
    }

    $columns = [];
    foreach ($preferred as $key => $label) {
        if (isset($present[$key])) {
            $columns[$key] = $label;
        }
    }

    foreach ($present as $key => $unused) {
        if (!isset($columns[$key])) {
            $columns[$key] = ucfirst(str_replace('_', ' ', (string)$key));
        }
    }

    return $columns;
}

/**
 * Нормалізація однієї анкети ЛР6.
 */
function normalizeSurvey(array $row, string $source): array
{
    return [
        'id'           => isset($row['id']) && $row['id'] !== '' ? (int)$row['id'] : null,
        'name'         => trim((string)($row['name'] ?? '')),
        'email'        => trim((string)($row['email'] ?? '')),
        'q1'           => stringifyValue($row['q1'] ?? ''),
        'q2'           => stringifyValue($row['q2'] ?? ''),
        'q3'           => stringifyValue($row['q3'] ?? ''),
        'q4'           => stringifyValue($row['q4'] ?? ''),
        'submitted_at' => trim((string)($row['submitted_at'] ?? '')),
        'source'       => $source,
    ];
}

/**
 * Завантаження всіх анкет ЛР6: SQLite + старі JSON-файли (бонус 2).
 */
function loadLab6Responses(): array
{
    $records = [];

    $dbCandidates = [
        __DIR__ . '/../lb6/database.sqlite',
        __DIR__ . '/survey.sqlite',
        __DIR__ . '/../lab6/database.sqlite',
    ];

    foreach ($dbCandidates as $dbFile) {
        if (!is_file($dbFile)) {
            continue;
        }

        try {
            $pdo = new PDO('sqlite:' . $dbFile);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $table = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'responses'")->fetchColumn();
            if ($table === false) {
                continue;
            }

            $rows = $pdo->query('SELECT * FROM responses ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $records[] = normalizeSurvey($row, 'SQLite: ' . basename($dbFile));
            }
            break;
        } catch (Throwable $error) {
            continue;
        }
    }

    $surveyDirs = [
        __DIR__ . '/survey',
        __DIR__ . '/../lb6/survey',
    ];

    foreach ($surveyDirs as $directory) {
        if (!is_dir($directory)) {
            continue;
        }

        $files = glob($directory . '/survey_*.json');
        if ($files === false) {
            $files = [];
        }
        sort($files, SORT_STRING);

        foreach ($files as $file) {
            $data = json_decode((string)@file_get_contents($file), true);
            if (is_array($data)) {
                $records[] = normalizeSurvey($data, 'JSON: ' . basename($file));
            }
        }
        break;
    }

    $unique = [];
    foreach ($records as $record) {
        $key = md5(
            strtolower($record['name']) . '|' .
            strtolower($record['email']) . '|' .
            $record['submitted_at'] . '|' .
            $record['q1']
        );

        if (!isset($unique[$key])) {
            $unique[$key] = $record;
        }
    }

    $result = array_values($unique);
    foreach ($result as $index => &$record) {
        if (empty($record['id'])) {
            $record['id'] = $index + 1;
        }
    }
    unset($record);

    return $result;
}

/**
 * Абсолютна адреса скрипта для preview.php.
 */
function absoluteUrl(string $script): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $directory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $directory = rtrim($directory, '/');

    return $scheme . '://' . $host . $directory . '/' . ltrim($script, '/');
}
