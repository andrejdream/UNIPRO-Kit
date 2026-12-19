<?php
return [
    // API UNIPRO-Cart (см. README модуля корзины)
    'cart_url'    => '/unipro-cart.php',
    'cart_header' => 'X-UNIPRO-Cart',

    // Поля новостей DLE
    'fields' => [
        'kit_items'    => 'kit_items',    // ID аксессуаров (через запятую)
        'variants'     => 'variants',     // ID размеров-вариантов (через запятую)
        'size'         => 'size',         // поле размера у варианта
        'price'        => 'price',
        'sku'          => 'sku',
        'image'        => 'image',
        'availability' => 'availability',
    ],

    // Ограничения
    'max_items'   => 20,
    'allow_guest' => true,
];