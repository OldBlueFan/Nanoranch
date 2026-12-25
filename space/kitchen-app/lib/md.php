<?php
/**
 * Kitchen — a small, escape-first Markdown renderer for archive bodies.
 * All text is HTML-escaped before any markup is added. Links are limited to
 * http(s); images are never loaded from outside — an image only renders when
 * $image() maps its file name to one of this record's own previews.
 */
declare(strict_types=1);

function md_inline(string $raw, callable $image): string
{
    $s = htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $hold = [];
    $keep = function (string $html) use (&$hold): string { $hold[] = $html; return "\x02" . (count($hold) - 1) . "\x03"; };
    $s = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) use ($image, $keep) {
        return $keep($image(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'), $m[1]));
    }, $s);
    $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) use ($keep) {
        $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if (!preg_match('#^https?://#i', $url)) return $m[1];
        return $keep('<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" rel="noopener noreferrer nofollow" target="_blank">')
            . $m[1] . $keep('<span class="k-ext" aria-hidden="true"> ↗</span><span class="k-sr"> (opens in new window)</span></a>');
    }, $s);
    $s = preg_replace('/\\\\([\\\\`*_{}\[\]()#+\-.!|>~])/', '&#92;$1', $s);   // park escapes
    $s = preg_replace('/\*\*\*(?=\S)(.+?)(?<=\S)\*\*\*/s', '<strong><em>$1</em></strong>', $s);
    $s = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/s', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![\w*])\*(?=\S)([^*]+?)(?<=\S)\*(?![\w*])/s', '<em>$1</em>', $s);
    $s = preg_replace('/(?<![\w_])_(?=\S)([^_]+?)(?<=\S)_(?![\w_])/s', '<em>$1</em>', $s);
    $s = preg_replace('/&#92;(.)/', '$1', $s);
    $s = preg_replace('/\*{2,}/', '', $s);                                     // stray emphasis markers
    return preg_replace_callback('/\x02(\d+)\x03/', fn($m) => $hold[(int) $m[1]], $s);
}

function md_render(string $md, callable $image, bool $dropFirstH1 = true): string
{
    $out = []; $para = []; $list = null;
    $flushPara = function () use (&$para, &$out, $image) {
        if (!$para) return;
        $html = [];
        foreach ($para as $l) $html[] = md_inline(rtrim($l), $image);
        $joined = trim(implode("<br>\n", array_filter($html, fn($h) => trim($h) !== '')));
        if ($joined !== '') $out[] = '<p>' . $joined . '</p>';
        $para = [];
    };
    $closeList = function () use (&$list, &$out) { if ($list) { $out[] = "</$list>"; $list = null; } };
    $first = true;
    foreach (preg_split('/\r\n|\n|\r/', $md) as $line) {
        if (preg_match('/^(#{1,6})\s*(.*?)\s*#*\s*$/', $line, $m)) {
            $flushPara(); $closeList();
            $isFirst = $first; $first = false;
            if ($isFirst && $dropFirstH1 && strlen($m[1]) === 1) continue;
            $inner = trim(md_inline($m[2], $image));
            if ($inner === '') continue;
            if (preg_match('/^<figure|^<span class="k-noimg"/', $inner)) { $out[] = $inner; continue; }
            $lvl = min(6, max(2, strlen($m[1]) + 1));        // page h1 is the title; body starts at h2
            $out[] = "<h$lvl>$inner</h$lvl>";
            continue;
        }
        if (trim($line) !== '') $first = false;
        if (preg_match('/^\s*([-*])\s+(.*)$/', $line, $m) || preg_match('/^\s*(\d+)[.)]\s+(.*)$/', $line, $m)) {
            $flushPara();
            $want = ctype_digit($m[1]) ? 'ol' : 'ul';
            if ($list !== $want) { $closeList(); $out[] = "<$want>"; $list = $want; }
            $out[] = '<li>' . md_inline(rtrim($m[2]), $image) . '</li>';
            continue;
        }
        if (preg_match('/^\s*(---+|\*\*\*+|___+)\s*$/', $line)) { $flushPara(); $closeList(); $out[] = '<hr>'; continue; }
        if (trim($line) === '') { $flushPara(); $closeList(); continue; }
        $closeList();
        if (preg_match('/^>\s?(.*)$/', $line, $m)) { $flushPara(); $out[] = '<blockquote><p>' . md_inline($m[1], $image) . '</p></blockquote>'; continue; }
        $para[] = $line;
    }
    $flushPara(); $closeList();
    return implode("\n", $out);
}
