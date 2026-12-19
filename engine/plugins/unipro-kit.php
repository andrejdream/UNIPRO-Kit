<?php
declare(strict_types=1);

require_once __DIR__ . '/engine/inc/include.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Метод не поддерживается']);
    exit;
}

if (empty($_SERVER['HTTP_X_UNIPRO_KIT'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Forbidden']);
    exit;
}

$cfgPath = __DIR__ . '/unipro-kit.config.php';
$cfg = is_file($cfgPath)
    ? require $cfgPath
    : require __DIR__ . '/unipro-kit.config.sample.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input) || empty($input['ids']) || !is_array($input['ids'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Некорректный запрос']);
    exit;
}

$ids = array_values(array_unique(array_filter(array_map('intval', $input['ids']))));
if (!$ids || count($ids) > $cfg['max_items']) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Слишком много позиций']);
    exit;
}

$f = $cfg['fields'];
$idList = implode(',', $ids);

$GLOBALS['db']->query(
    "SELECT id, title, xfields FROM " . PREFIX . "_post
     WHERE id IN ({$idList}) AND approve = '1'"
);

$items = [];
while ($r = $GLOBALS['db']->get_row()) {
    $xf = parseXfieldsKit((string)$r['xfields']);
    $price = $xf[$f['price']] ?? '0';
    $availability = $xf[$f['availability']] ?? '';

    if (!$price || $availability === 'Нет в наличии') continue;

    $items[] = [
        'id'    => (int)$r['id'],
        'title' => $r['title'],
        'price' => $price,
        'sku'   => $xf[$f['sku']] ?? '',
    ];
}

if (!$items) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Нет доступных позиций']);
    exit;
}

echo json_encode([
    'ok'    => true,
    'items' => $items,
    'cart'  => [
        'url'    => $cfg['cart_url'],
        'header' => $cfg['cart_header'],
    ],
]);

function parseXfieldsKit(string $str): array
{
    $out = [];
    if ($str === '') return $out;
    foreach (explode('||', $str) as $part) {
        if (strpos($part, '|') !== false) {
            [$k, $v] = explode('|', $part, 2);
            $out[$k] = $v;
        }
    }
    return $out;
}