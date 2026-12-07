<?php

const SAGGAR_GLAZES = [
    'celadon' => ['name' => 'Celadon', 'base' => '#9fb9a1', 'pool' => '#6c917c', 'break' => '#cfdcc9'],
    'tenmoku' => ['name' => 'Tenmoku', 'base' => '#2b1a12', 'pool' => '#150c08', 'break' => '#9a5226'],
    'shino'   => ['name' => 'Shino', 'base' => '#ecdcc7', 'pool' => '#d8bfa2', 'break' => '#e38a4f'],
    'ash'     => ['name' => 'Ash', 'base' => '#9a923f', 'pool' => '#5f6b2b', 'break' => '#cdbb63'],
    'iron'    => ['name' => 'Iron', 'base' => '#6b2817', 'pool' => '#4a190d', 'break' => '#b0603f'],
];

const SAGGAR_CLAY = ['raw' => '#a14a33', 'shade' => '#7a3220'];

const SAGGAR_SHAPES = ['dinner-plate', 'side-plate', 'breakfast-bowl', 'pasta-bowl', 'mug', 'yunomi', 'serving-platter', 'pouring-jug'];

function saggar_glaze_style(?string $glaze): string
{
    if ($glaze === null || !isset(SAGGAR_GLAZES[$glaze])) {
        return '';
    }
    $g = SAGGAR_GLAZES[$glaze];
    return sprintf('--g-base:%s;--g-pool:%s;--g-break:%s;--c-raw:%s;--c-shade:%s', $g['base'], $g['pool'], $g['break'], SAGGAR_CLAY['raw'], SAGGAR_CLAY['shade']);
}

function saggar_glaze_drip(float $left, float $right, float $y, int $drips, float $depth): string
{
    $width = $right - $left;
    $step = $width / $drips;
    $d = sprintf('L%.1f %.1f ', $right, $y);
    for ($i = $drips; $i > 0; $i--) {
        $x2 = $left + ($i - 1) * $step;
        $mid = $x2 + $step / 2;
        $drop = $depth * (0.45 + 0.55 * abs(sin($i * 1.7)));
        $d .= sprintf('Q%.1f %.1f %.1f %.1f ', $mid, $y + $drop, $x2, $y);
    }
    return $d;
}

function saggar_shape_body(string $shape): string
{
    $base = 'fill:var(--g-base)';
    $pool = 'fill:var(--g-pool)';
    $break = 'fill:var(--g-break)';
    $raw = 'fill:var(--c-raw)';
    $shade = 'fill:var(--c-shade)';

    switch ($shape) {
        case 'dinner-plate':
            return "<circle cx='200' cy='200' r='184' style='{$break}'/>"
                . "<circle cx='200' cy='200' r='174' style='{$base}'/>"
                . "<circle cx='200' cy='200' r='118' style='{$pool}'/>"
                . "<circle cx='200' cy='200' r='106' style='{$base}'/>"
                . "<ellipse cx='176' cy='214' rx='52' ry='40' style='{$pool}'/>";
        case 'side-plate':
            return "<circle cx='200' cy='200' r='150' style='{$break}'/>"
                . "<circle cx='200' cy='200' r='141' style='{$base}'/>"
                . "<circle cx='200' cy='200' r='88' style='{$pool}'/>"
                . "<circle cx='200' cy='200' r='79' style='{$base}'/>"
                . "<ellipse cx='214' cy='190' rx='34' ry='26' style='{$pool}'/>";
        case 'breakfast-bowl':
            return "<circle cx='200' cy='200' r='168' style='{$break}'/>"
                . "<circle cx='200' cy='200' r='158' style='{$base}'/>"
                . "<circle cx='206' cy='206' r='112' style='{$pool}'/>"
                . "<circle cx='210' cy='210' r='70' style='{$base}'/>"
                . "<circle cx='212' cy='212' r='38' style='{$pool}'/>";
        case 'pasta-bowl':
            return "<circle cx='200' cy='200' r='186' style='{$break}'/>"
                . "<circle cx='200' cy='200' r='177' style='{$base}'/>"
                . "<circle cx='200' cy='200' r='132' style='{$break}'/>"
                . "<circle cx='202' cy='202' r='126' style='{$pool}'/>"
                . "<circle cx='206' cy='206' r='84' style='{$base}'/>"
                . "<ellipse cx='190' cy='214' rx='40' ry='30' style='{$pool}'/>";
        case 'serving-platter':
            return "<ellipse cx='200' cy='200' rx='192' ry='128' style='{$break}'/>"
                . "<ellipse cx='200' cy='200' rx='182' ry='119' style='{$base}'/>"
                . "<ellipse cx='200' cy='202' rx='138' ry='82' style='{$pool}'/>"
                . "<ellipse cx='200' cy='204' rx='124' ry='70' style='{$base}'/>"
                . "<ellipse cx='168' cy='214' rx='58' ry='30' style='{$pool}'/>";
        case 'mug':
            $glaze = 'M104 92 L296 92 L290 268 ' . saggar_glaze_drip(110, 290, 268, 6, 18) . 'Z';
            return "<path d='M300 140 C368 140 372 252 296 252 L296 228 C340 228 340 164 300 164 Z' style='{$base}'/>"
                . "<path d='M104 92 L296 92 L286 318 Q200 330 114 318 Z' style='{$raw}'/>"
                . "<path d='M114 300 Q200 312 286 300 L286 318 Q200 330 114 318 Z' style='{$shade}'/>"
                . "<path d='{$glaze}' style='{$base}'/>"
                . "<path d='M108 182 L292 182 L291 214 L109 214 Z' style='{$pool}'/>"
                . "<path d='M100 84 L300 84 L298 98 L102 98 Z' style='{$break}'/>";
        case 'yunomi':
            $glaze = 'M140 70 L260 70 L256 262 ' . saggar_glaze_drip(144, 256, 262, 4, 22) . 'Z';
            return "<path d='M140 70 L260 70 L252 330 Q200 340 148 330 Z' style='{$raw}'/>"
                . "<path d='M150 312 Q200 322 250 312 L252 330 Q200 340 148 330 Z' style='{$shade}'/>"
                . "<path d='{$glaze}' style='{$base}'/>"
                . "<path d='M142 128 L258 128 L257 150 L143 150 Z' style='{$pool}'/>"
                . "<path d='M142 196 L257 196 L256 212 L143 212 Z' style='{$pool}'/>"
                . "<path d='M136 62 L264 62 L262 76 L138 76 Z' style='{$break}'/>";
        case 'pouring-jug':
            $glaze = 'M268 96 C274 160 296 214 284 268 ' . saggar_glaze_drip(116, 284, 268, 6, 20) . 'C104 214 126 160 132 96 Z';
            return "<path d='M268 120 C350 120 352 250 276 262 L272 238 C324 228 322 146 270 146 Z' style='{$base}'/>"
                . "<path d='M132 96 C126 160 100 230 118 320 Q200 334 282 320 C300 230 274 160 268 96 Z' style='{$raw}'/>"
                . "<path d='M118 304 Q200 318 282 304 L282 320 Q200 334 118 320 Z' style='{$shade}'/>"
                . "<path d='{$glaze}' style='{$base}'/>"
                . "<path d='M124 178 C160 186 240 186 276 178 L280 206 C240 214 160 214 120 206 Z' style='{$pool}'/>"
                . "<path d='M124 82 L272 82 L270 98 L130 98 L94 70 Z' style='{$break}'/>";
    }
    return '';
}

function saggar_draw(string $shape, ?string $glaze = null, array $args = []): string
{
    $label = $args['label'] ?? '';
    $class = trim('pot ' . ($args['class'] ?? ''));
    $field = $args['field'] ?? null;
    $style = saggar_glaze_style($glaze);
    $role = $label !== '' ? sprintf("role='img' aria-label='%s'", esc_attr($label)) : "aria-hidden='true'";
    $background = $field ? sprintf("<rect width='400' height='400' style='fill:%s'/>", esc_attr($field)) : '';
    return sprintf(
        "<svg class='%s' viewBox='0 0 400 400' xmlns='http://www.w3.org/2000/svg' %s style='%s' focusable='false'>%s<g class='pot__body'>%s</g></svg>",
        esc_attr($class),
        $role,
        esc_attr($style),
        $background,
        saggar_shape_body($shape)
    );
}
