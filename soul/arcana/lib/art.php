<?php
/**
 * Weird Arcana — the pictures. Gold line on the dusk sky, drawn by hand as SVG.
 * One picture per suit, a handful for the Majors, and one for the card back.
 */
declare(strict_types=1);

function arc_art(string $key): string
{
    static $star = '<path d="M0-9 L2-2 L9 0 L2 2 L0 9 L-2 2 L-9 0 L-2-2Z"/>';
    $s = fn(float $x, float $y, float $k = 1) => '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $k . ')">' . $star . '</g>';
    $art = [
        // Food: the bass.
        'food' => '<path d="M34 118 C54 82 122 76 152 110 L182 84 C176 106 176 126 182 150 L152 126 C122 160 56 156 34 118Z"/>'
            . '<path d="M34 118 L50 123"/><circle cx="58" cy="111" r="3.4"/><path d="M76 96 C86 110 86 128 76 142"/>'
            . '<path d="M88 88 L96 66 L104 82 L112 62 L120 80 L128 64 L134 92"/><path d="M96 128 C104 144 118 144 120 132"/>'
            . '<path d="M100 104 q6 6 0 12 M114 102 q6 6 0 12 M128 106 q5 5 0 10 M107 116 q6 6 0 12 M121 118 q5 5 0 10"/>'
            . '<path d="M30 186 q12 -10 24 0 t24 0 t24 0 t24 0 t24 0 t24 0" opacity=".7"/><path d="M52 202 q12 -10 24 0 t24 0 t24 0 t24 0" opacity=".45"/>'
            . $s(40, 52, .7) . $s(168, 44, .5) . $s(150, 182 - 150, .4),
        // Fun: the staff.
        'fun' => '<path d="M52 206 L142 34 L150 38 L60 210Z"/><path d="M86 142 L94 146 M90 134 L98 138 M94 126 L102 130 M98 118 L106 122 M102 110 L110 114"/>'
            . '<path d="M34 120 C30 78 58 40 104 32" opacity=".55"/><path d="M48 112 C48 84 66 60 96 52" opacity=".35"/>'
            . '<path d="M168 124 C172 166 144 204 98 212" opacity=".55"/><path d="M154 132 C154 160 136 184 106 192" opacity=".35"/>'
            . $s(164, 58, .8) . $s(38, 182, .6) . $s(176, 92, .4) . $s(28, 150, .35),
        // Home: the small ranch house.
        'home' => '<path d="M20 136 L50 106 L150 106 L180 136Z"/><path d="M30 136 V186 H170 V136"/><path d="M124 106 V92 H138 V106"/>'
            . '<path d="M90 186 V152 H110 V186 M105 170 h.5"/><path d="M42 150 H76 V170 H42Z M59 150 V170"/><path d="M122 148 H160 V172 H122Z M141 148 V172 M122 160 H160"/>'
            . '<path d="M84 186 H116 M80 192 H120"/><path d="M6 192 H194"/>'
            . '<path d="M14 192 q2 -10 5 0 M22 192 q3 -13 6 0 M176 192 q2 -10 5 0 M184 192 q3 -12 6 0 M64 192 q2 -7 4 0 M134 192 q2 -8 5 0"/>'
            . '<path d="M50 106 L150 106" opacity=".4" transform="translate(0 8)"/>'
            . $s(44, 56, .8) . $s(150, 40, .6) . $s(100, 64, .4) . $s(178, 76, .35),
        // Majors.
        'llama' => '<path d="M70 150 C66 120 70 96 74 74 C70 66 70 56 76 50 L74 36 L82 46 L88 34 L90 50 C98 56 100 66 96 74 C96 96 100 112 112 116 C136 118 156 120 162 138 C166 150 164 162 160 172"/>'
            . '<path d="M70 150 V204 M84 158 V204 M146 166 V204 M160 172 V204"/><path d="M84 158 C104 168 128 168 146 166"/><path d="M162 138 q10 2 10 14"/>'
            . '<circle cx="82" cy="58" r="1.8"/><path d="M76 66 q6 4 12 0"/><path d="M56 204 H176"/>' . $s(138, 64, .9) . $s(40, 100, .5) . $s(168, 96, .4),
        'star' => '<path d="M100 20 L108 64 L144 48 L124 82 L168 90 L124 98 L144 132 L108 116 L100 160 L92 116 L56 132 L76 98 L32 90 L76 82 L56 48 L92 64Z"/>'
            . '<circle cx="100" cy="90" r="9"/><path d="M78 204 V186 A22 22 0 0 1 122 186 V204Z"/><path d="M96 166 V186 M104 166 V186" opacity=".7"/>'
            . '<path d="M10 204 C50 196 70 204 78 204 M122 204 C140 204 160 196 190 204"/>' . $s(36, 36, .6) . $s(168, 34, .7) . $s(164, 150, .5) . $s(30, 150, .4),
        'world' => '<circle cx="100" cy="112" r="70"/><circle cx="100" cy="112" r="78" stroke-dasharray="2 7" opacity=".6"/>'
            . '<path d="M31 124 L52 96 L66 110 L84 74 L100 100 L112 88 L134 116 L150 100 L169 124"/>'
            . '<path d="M36 140 C70 132 84 150 104 146 C128 140 140 156 164 142" opacity=".8"/><path d="M48 158 C74 152 92 166 110 162 C128 158 138 166 152 160" opacity=".5"/>'
            . '<circle cx="128" cy="68" r="8"/>' . $s(66, 62, .5) . $s(100, 20, .7) . $s(100, 206, .7) . $s(14, 112, .5) . $s(186, 112, .5),
        'moon' => '<path d="M112 22 A52 52 0 1 0 160 106 A42 42 0 1 1 112 22Z"/>'
            . '<path d="M52 144 H66 L80 186 H138 L148 154 H70"/><path d="M74 166 H144 M78 176 H141 M92 154 L96 186 M110 154 V186 M128 154 L124 186"/>'
            . '<circle cx="88" cy="200" r="6"/><circle cx="132" cy="200" r="6"/><path d="M20 212 H180" opacity=".5"/>'
            . $s(48, 40, .7) . $s(170, 34, .5) . $s(34, 96, .4) . $s(176, 132, .6),
        'machine' => '<path d="M58 112 H142 V186 H58Z"/><circle cx="84" cy="140" r="14"/><path d="M84 140 L92 130"/><path d="M110 130 H132 M110 142 H132 M110 154 H124"/>'
            . '<path d="M70 172 v-8 M82 172 v-8 M94 172 v-8"/><path d="M66 186 V200 M134 186 V200 M52 200 H148"/>'
            . '<path d="M70 112 C66 92 44 96 40 78 M130 112 C134 92 156 96 160 78"/><path d="M30 78 H50 M150 78 H170 M40 78 V66 M160 78 V66"/>'
            . '<path d="M100 112 V84 M86 70 A14 14 0 0 1 114 70 M86 70 V78 M114 70 V78"/>'
            . '<path d="M92 50 L100 38 L96 34 L106 22" opacity=".8"/>' . $s(30, 36, .6) . $s(170, 36, .6) . $s(178, 150, .4) . $s(22, 150, .4),
        'figure' => '<path d="M196 18 C150 30 128 58 112 88" stroke-dasharray="1 5"/><circle cx="104" cy="98" r="9"/>'
            . '<path d="M92 112 H116 L120 146 H88Z"/><path d="M92 114 L70 104 L62 86 M116 114 L138 104 L146 86"/><path d="M58 82 h8 v8 h-8Z M142 82 h8 v8 h-8Z"/>'
            . '<path d="M90 146 L82 186 M118 146 L126 186 M74 186 H90 M118 186 H134"/><path d="M96 126 H112" opacity=".6"/>'
            . '<path d="M30 120 H52 M22 140 H48 M34 160 H56" opacity=".5"/><path d="M10 206 H190" opacity=".5"/>' . $s(40, 44, .7) . $s(164, 150, .5) . $s(150, 56, .4),
        'tetherball' => '<path d="M100 36 V204 M78 204 H122"/><circle cx="100" cy="32" r="4"/><path d="M100 38 C128 60 146 96 150 128"/>'
            . '<circle cx="152" cy="144" r="16"/><path d="M138 138 C148 146 158 146 167 140" opacity=".6"/>'
            . '<path d="M40 204 H160" opacity=".5"/><path d="M56 150 A60 40 0 0 1 80 116" opacity=".35" stroke-dasharray="2 6"/>'
            . $s(46, 56, .7) . $s(166, 60, .5) . $s(40, 170, .4),
    ];
    return $art[$key] ?? $art['llama'];
}

function arc_svg(string $key, string $label = ''): string
{
    return '<svg class="wa-art" viewBox="0 0 200 224" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"'
        . ($label === '' ? ' aria-hidden="true"' : ' role="img" aria-label="' . htmlspecialchars($label, ENT_QUOTES) . '"') . '>' . arc_art($key) . '</svg>';
}
