<?php
if (!defined('DATALIFEENGINE')) die("Hacking attempt!");

class UniproKitPlugin
{
    private array $cfg;

    public function __construct()
    {
        $cfgPath = ROOT_DIR . '/unipro-kit.config.php';
        $this->cfg = is_file($cfgPath)
            ? require $cfgPath
            : require ROOT_DIR . '/unipro-kit.config.sample.php';

        if (isset($GLOBALS['news']) && !empty($GLOBALS['news']['id'])) {
            $this->load((int)$GLOBALS['news']['id']);
        }
    }

    private function load(int $newsId): void
    {
        global $db, $tpl;

        $row = $db->super_query(
            "SELECT xfields FROM " . PREFIX . "_post WHERE id = {$newsId}"
        );
        if (!$row) return;

        $xf = $this->parseXfields((string)$row['xfields']);
        $f  = $this->cfg['fields'];

        $variants    = $this->fetchByIds(
            $this->parseIds($xf[$f['variants']] ?? ''),
            [$f['size']]
        );
        $accessories = $this->fetchByIds(
            $this->parseIds($xf[$f['kit_items']] ?? ''),
            []
        );

        $tpl->set('kit_variants', $variants);
        $tpl->set('kit_accessories', $accessories);
        $tpl->set('kit_config', [
            'cart_url'    => $this->cfg['cart_url'],
            'cart_header' => $this->cfg['cart_header'],
        ]);
    }

    private function parseIds(string $str): array
    {
        return array_values(array_filter(array_map('intval', explode(',', $str))));
    }

    private function parseXfields(string $str): array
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

    private function fetchByIds(array $ids, array $extra): array
    {
        global $db;
        if (!$ids) return [];

        $f = $this->cfg['fields'];
        $idList = implode(',', $ids);

        $db->query(
            "SELECT id, title, xfields FROM " . PREFIX . "_post
             WHERE id IN ({$idList}) AND approve = '1'
             ORDER BY FIELD(id, {$idList})"
        );

        $items = [];
        while ($r = $db->get_row()) {
            $xf = $this->parseXfields((string)$r['xfields']);
            $item = [
                'id'           => (int)$r['id'],
                'title'        => $r['title'],
                'price'        => $xf[$f['price']]        ?? '0',
                'sku'          => $xf[$f['sku']]          ?? '',
                'image'        => $xf[$f['image']]        ?? '',
                'availability' => $xf[$f['availability']] ?? '',
            ];
            foreach ($extra as $field) {
                $item[$field] = $xf[$field] ?? '';
            }
            $items[] = $item;
        }
        return $items;
    }
}

new UniproKitPlugin();