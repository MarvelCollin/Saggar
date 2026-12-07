<?php

$out = '/scripts/out';
foreach (SAGGAR_SHAPES as $shape) {
    foreach (array_keys(SAGGAR_GLAZES) as $glaze) {
        $svg = saggar_draw($shape, $glaze, ['field' => '#5a2519']);
        $svg = str_replace("<svg ", "<svg width='800' height='800' ", $svg);
        file_put_contents("{$out}/{$shape}-{$glaze}.svg", $svg);
    }
}
echo "exported\n";
