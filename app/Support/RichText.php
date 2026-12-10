<?php

namespace App\Support;

class RichText
{
    public const SIZES = [10, 12, 14, 16, 18, 20, 24, 28, 32, 36, 48];
    public const ALIGNS = ['left', 'center', 'right', 'justify'];

    private const INLINE = ['strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em', 'u' => 'u'];
    private const BLOCKS = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'blockquote', 'section', 'article', 'header', 'footer', 'ul', 'ol'];
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'head', 'title', 'meta', 'link', 'form', 'input', 'button', 'select', 'textarea', 'img', 'video', 'audio'];

    public static function clean($value, int $max = 6000): string
    {
        $html = is_string($value) ? mb_substr($value, 0, $max * 8) : '';
        if (trim($html) === '') return '';
        if (!preg_match('/<\s*\/?\s*[a-z][a-z0-9]*[\s>\/]/i', $html)) {
            return self::fromPlain($html, $max);
        }

        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = null;
        foreach ($doc->childNodes as $node) {
            if ($node instanceof \DOMElement) { $root = $node; break; }
        }
        if (!$root) return '';

        $paragraphs = [];
        self::blocks($root, null, $paragraphs);

        while ($paragraphs && end($paragraphs)['html'] === '') array_pop($paragraphs);
        while ($paragraphs && $paragraphs[0]['html'] === '') array_shift($paragraphs);
        if (!$paragraphs) return '';

        $out = '';
        foreach ($paragraphs as $p) {
            $inner = $p['html'] === '' ? '<br>' : $p['html'];
            $out .= $p['align'] ? '<p style="text-align: ' . $p['align'] . ';">' . $inner . '</p>' : '<p>' . $inner . '</p>';
        }

        return $out;
    }

    public static function text(string $html): string
    {
        $text = preg_replace('/<\/p>\s*<p[^>]*>/i', "\n\n", $html);
        $text = preg_replace('/<br\s*\/?>/i', "\n", (string) $text);
        return trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function fromPlain(string $text, int $max): string
    {
        $text = mb_substr(str_replace(["\r\n", "\r"], "\n", $text), 0, $max);
        $parts = array_filter(array_map('trim', preg_split('/\n\s*\n/', $text)), fn ($p) => $p !== '');
        $out = '';
        foreach ($parts as $p) {
            $out .= '<p>' . str_replace("\n", '<br>', htmlspecialchars($p, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>';
        }
        return $out;
    }

    private static function blocks(\DOMNode $node, ?string $align, array &$paragraphs): void
    {
        $line = '';
        $flush = function () use (&$line, &$paragraphs, $align) {
            if (trim(str_replace('<br>', '', $line)) !== '' || str_contains($line, '<br>')) {
                $paragraphs[] = ['align' => $align, 'html' => self::trimBreaks($line)];
            }
            $line = '';
        };

        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, self::DROP, true)) continue;
                if (in_array($tag, self::BLOCKS, true)) {
                    $flush();
                    $own = self::align($child) ?? $align;
                    if (self::hasBlockChild($child)) {
                        self::blocks($child, $own, $paragraphs);
                    } else {
                        $paragraphs[] = ['align' => $own, 'html' => self::trimBreaks(self::inline($child))];
                    }
                    continue;
                }
            }
            $line .= self::inline($child, true);
        }
        $flush();
    }

    private static function hasBlockChild(\DOMElement $el): bool
    {
        foreach ($el->childNodes as $c) {
            if ($c instanceof \DOMElement && in_array(strtolower($c->tagName), self::BLOCKS, true)) return true;
        }
        return false;
    }

    private static function inline(\DOMNode $node, bool $self = false): string
    {
        if ($self) return self::node($node);

        $out = '';
        foreach ($node->childNodes as $child) $out .= self::node($child);
        return $out;
    }

    private static function node(\DOMNode $n): string
    {
        if ($n instanceof \DOMText) {
            return htmlspecialchars(str_replace("\u{00A0}", ' ', $n->nodeValue), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if (!$n instanceof \DOMElement) return '';

        $tag = strtolower($n->tagName);
        if (in_array($tag, self::DROP, true)) return '';
        if ($tag === 'br') return '<br>';

        $inner = self::inline($n);
        if (isset(self::INLINE[$tag])) {
            $t = self::INLINE[$tag];
            if (trim(strip_tags($inner)) === '') return $inner;
            $size = self::size($n);
            return $size ? '<span style="font-size: ' . $size . 'px;"><' . $t . '>' . $inner . '</' . $t . '></span>' : "<$t>$inner</$t>";
        }
        if ($tag === 'span') {
            $size = self::size($n);
            return $size && trim(strip_tags($inner)) !== '' ? '<span style="font-size: ' . $size . 'px;">' . $inner . '</span>' : $inner;
        }
        if (in_array($tag, self::BLOCKS, true)) return $inner . '<br>';

        return $inner;
    }

    private static function align(\DOMElement $el): ?string
    {
        if (preg_match('/(?:^|;)\s*text-align\s*:\s*(left|center|right|justify)\b/i', $el->getAttribute('style'), $m)) {
            return strtolower($m[1]);
        }
        if (preg_match('/\bql-align-(center|right|justify)\b/', $el->getAttribute('class'), $m)) {
            return $m[1];
        }
        return null;
    }

    private static function size(\DOMElement $el): ?int
    {
        if (preg_match('/(?:^|;)\s*font-size\s*:\s*(\d+)px\b/i', $el->getAttribute('style'), $m) && in_array((int) $m[1], self::SIZES, true)) {
            return (int) $m[1];
        }
        return null;
    }

    private static function trimBreaks(string $html): string
    {
        $html = preg_replace('/^(?:\s|<br>)+|(?:\s|<br>)+$/', '', $html);
        return trim(strip_tags($html)) === '' && !str_contains($html, '<br>') ? '' : $html;
    }
}
