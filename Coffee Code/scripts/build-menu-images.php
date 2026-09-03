<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$output = $root.'/public/images/menu';
$sheets = [
    'coffee-menu-sheet-01.png' => ['espresso', 'double-espresso', 'americano', 'cappuccino', 'caffe-latte', 'flat-white', 'mocha', 'iced-americano', 'iced-latte'],
    'coffee-menu-sheet-02.png' => ['iced-caramel-latte', 'iced-spanish-latte', 'iced-mocha', 'coffee-code-signature', 'pistachio-latte', 'lotus-latte', 'salted-caramel-latte', 'matcha-latte', 'iced-matcha-latte'],
    'coffee-menu-sheet-03.png' => ['hot-chocolate', 'iced-chocolate', 'butter-croissant', 'turkey-cheese-croissant', 'halloumi-sandwich', 'chicken-wrap', 'chocolate-brownie', 'cheesecake-slice', 'chocolate-chip-cookie'],
];

foreach ($sheets as $filename => $slugs) {
    $source = imagecreatefrompng($output.'/sources/'.$filename);
    if ($source === false) {
        throw new RuntimeException("Unable to decode {$filename}");
    }

    $cellWidth = intdiv(imagesx($source), 3);
    $cellHeight = intdiv(imagesy($source), 3);
    foreach ($slugs as $index => $slug) {
        $column = $index % 3;
        $row = intdiv($index, 3);
        $crop = imagecrop($source, [
            'x' => $column * $cellWidth + 4,
            'y' => $row * $cellHeight + 4,
            'width' => $cellWidth - 8,
            'height' => $cellHeight - 8,
        ]);
        if ($crop === false) {
            throw new RuntimeException("Unable to crop {$slug}");
        }

        $final = imagecreatetruecolor(900, 900);
        imagecopyresampled($final, $crop, 0, 0, 0, 0, 900, 900, imagesx($crop), imagesy($crop));
        if (! imagewebp($final, $output.'/'.$slug.'.webp', 86)) {
            throw new RuntimeException("Unable to encode {$slug}");
        }
        imagedestroy($crop);
        imagedestroy($final);
    }
    imagedestroy($source);
}

echo 'Built '.array_sum(array_map('count', $sheets))." menu images.\n";
