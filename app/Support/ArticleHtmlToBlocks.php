<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Chuyển body HTML (BaseOS Connect body_html) → mảng block guide / ViewDataService.
 *
 * Block types: p | h2 | h3 | ul | ol | image | html
 *
 * `html` giữ nguyên outerHTML cho table / figure phức tạp / code / iframe /
 * infographic / wrapper có class·style — không flatten thành một đoạn chữ.
 */
final class ArticleHtmlToBlocks
{
    /** Tag luôn giữ nguyên cả cây (không tách con). */
    private const PRESERVE_TAGS = [
        'table', 'thead', 'tbody', 'tfoot', 'colgroup',
        'pre', 'iframe', 'video', 'audio', 'canvas', 'svg', 'object', 'embed',
        'form', 'style', 'details', 'blockquote',
        'hr',
    ];

    /** class gợi ý widget / layout — giữ nguyên wrapper. */
    private const PRESERVE_CLASS_RE = '/\b(infographic|table|code|embed|chart|widget|callout|box|gallery|media|figure|card|panel|quote|highlight|promo|cta|grid|flex|prose|rich|custom|wp-|align|has-)\b/i';

    /**
     * @return list<array<string, mixed>>
     */
    public static function convert(string $html): array
    {
        $html = trim($html);
        if ($html === '') {
            return [];
        }

        // Đã là JSON blocks
        if ($html[0] === '[' || $html[0] === '{') {
            $decoded = json_decode($html, true);
            if (is_array($decoded)) {
                return array_is_list($decoded) ? $decoded : [];
            }
        }

        if (! str_contains($html, '<')) {
            $text = trim(html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return $text === '' ? [] : [['type' => 'p', 'text' => htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')]];
        }

        $wrapped = '<!DOCTYPE html><html><body>'.$html.'</body></html>';
        $dom = new \DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return [['type' => 'html', 'html' => $html]];
        }

        $blocks = [];
        self::walk($body, $blocks);

        if ($blocks === []) {
            return [['type' => 'html', 'html' => $html]];
        }

        return self::mergeAdjacentHtml($blocks);
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array<string, mixed>>
     */
    private static function mergeAdjacentHtml(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $block) {
            if (
                ($block['type'] ?? '') === 'html'
                && $out !== []
                && ($out[array_key_last($out)]['type'] ?? '') === 'html'
            ) {
                $out[array_key_last($out)]['html'] =
                    rtrim((string) $out[array_key_last($out)]['html'])."\n".ltrim((string) ($block['html'] ?? ''));

                continue;
            }
            $out[] = $block;
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private static function walk(\DOMNode $node, array &$blocks): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof \DOMElement) {
                if ($child instanceof \DOMText) {
                    $t = trim(preg_replace('/\s+/u', ' ', $child->textContent) ?? '');
                    if ($t !== '') {
                        $blocks[] = ['type' => 'p', 'text' => htmlspecialchars($t, ENT_QUOTES | ENT_HTML5, 'UTF-8')];
                    }
                }

                continue;
            }

            $tag = strtolower($child->tagName);

            if ($tag === 'script' || $tag === 'noscript') {
                continue;
            }

            if (self::shouldPreserve($child)) {
                $raw = self::outerHtml($child);
                if (trim($raw) !== '') {
                    $blocks[] = ['type' => 'html', 'html' => $raw];
                }

                continue;
            }

            if (in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
                // H1 trong body BaseOS thường là tiêu đề bài (trùng H1 trang) — bỏ, không đưa vào TOC.
                if ($tag === 'h1') {
                    continue;
                }
                $text = self::innerText($child);
                if ($text === '') {
                    continue;
                }
                $level = $tag === 'h2' ? 'h2' : 'h3';
                $blocks[] = [
                    'type' => $level,
                    'id' => self::slug($text) ?: ('sec-'.count($blocks)),
                    'text' => $text,
                ];

                continue;
            }

            if ($tag === 'p') {
                if (self::paragraphLooksRich($child)) {
                    $raw = self::outerHtml($child);
                    if (trim($raw) !== '') {
                        $blocks[] = ['type' => 'html', 'html' => $raw];
                    }

                    continue;
                }
                $text = self::innerHtmlInline($child);
                if (trim(strip_tags($text)) !== '') {
                    $blocks[] = ['type' => 'p', 'text' => $text];
                } elseif ($child->getElementsByTagName('img')->length > 0) {
                    $blocks[] = ['type' => 'html', 'html' => self::outerHtml($child)];
                }

                continue;
            }

            if ($tag === 'ul' || $tag === 'ol') {
                if (self::listLooksRich($child)) {
                    $blocks[] = ['type' => 'html', 'html' => self::outerHtml($child)];

                    continue;
                }
                $items = [];
                foreach ($child->childNodes as $li) {
                    if ($li instanceof \DOMElement && strtolower($li->tagName) === 'li') {
                        $item = self::innerHtmlInline($li);
                        if (trim(strip_tags($item)) !== '') {
                            $items[] = $item;
                        }
                    }
                }
                if ($items !== []) {
                    $blocks[] = ['type' => $tag, 'items' => $items];
                }

                continue;
            }

            if ($tag === 'img') {
                $src = trim((string) $child->getAttribute('src'));
                if ($src === '') {
                    continue;
                }
                if ($child->hasAttribute('class') || $child->hasAttribute('style') || $child->hasAttribute('width')) {
                    $blocks[] = ['type' => 'html', 'html' => self::outerHtml($child)];
                } else {
                    $blocks[] = [
                        'type' => 'image',
                        'src' => $src,
                        'caption' => trim((string) ($child->getAttribute('alt') ?: $child->getAttribute('title'))),
                    ];
                }

                continue;
            }

            if ($tag === 'figure') {
                // Figure có class/style/data hoặc cấu trúc phức tạp → giữ HTML (CSS / infographic).
                if (! self::isSimpleImageFigure($child)
                    || $child->hasAttribute('class')
                    || $child->hasAttribute('style')
                    || $child->hasAttribute('data-media-status')
                    || $child->hasAttribute('data-slot')
                ) {
                    $blocks[] = ['type' => 'html', 'html' => self::outerHtml($child)];

                    continue;
                }
                $img = $child->getElementsByTagName('img')->item(0);
                $src = $img instanceof \DOMElement ? trim((string) $img->getAttribute('src')) : '';
                $caption = '';
                $cap = $child->getElementsByTagName('figcaption')->item(0);
                if ($cap) {
                    $caption = self::innerText($cap);
                } elseif ($img instanceof \DOMElement) {
                    $caption = trim((string) $img->getAttribute('alt'));
                }
                if ($src !== '') {
                    $blocks[] = ['type' => 'image', 'src' => $src, 'caption' => $caption];
                }

                continue;
            }

            // Wrapper trần (không class/style) → đi sâu; còn lại giữ HTML.
            if (in_array($tag, ['div', 'section', 'article', 'main', 'span', 'aside'], true)
                && ! self::shouldPreserve($child)) {
                self::walk($child, $blocks);

                continue;
            }

            $raw = self::outerHtml($child);
            if (trim(strip_tags($raw)) !== '' || preg_match('/<(img|table|iframe|svg|video|pre|figure)\b/i', $raw)) {
                $blocks[] = ['type' => 'html', 'html' => $raw];
            }
        }
    }

    private static function shouldPreserve(\DOMElement $el): bool
    {
        $tag = strtolower($el->tagName);

        if ($tag === 'code') {
            $parent = $el->parentNode;
            if ($parent instanceof \DOMElement && in_array(strtolower($parent->tagName), ['p', 'li', 'span', 'a', 'em', 'strong'], true)) {
                return false;
            }

            return true;
        }

        if (in_array($tag, self::PRESERVE_TAGS, true)) {
            return true;
        }

        if (in_array($tag, ['div', 'section', 'aside', 'article'], true)) {
            if ($el->hasAttribute('style')) {
                return true;
            }
            $class = (string) $el->getAttribute('class');
            if ($class !== '' && preg_match(self::PRESERVE_CLASS_RE, $class)) {
                return true;
            }
            if ($el->getElementsByTagName('table')->length > 0
                || $el->getElementsByTagName('pre')->length > 0
                || $el->getElementsByTagName('iframe')->length > 0
                || $el->getElementsByTagName('svg')->length > 0
                || $el->getElementsByTagName('video')->length > 0) {
                return true;
            }
        }

        return false;
    }

    private static function isSimpleImageFigure(\DOMElement $figure): bool
    {
        $imgs = 0;
        $otherBlocks = 0;
        foreach ($figure->childNodes as $child) {
            if (! $child instanceof \DOMElement) {
                continue;
            }
            $t = strtolower($child->tagName);
            if ($t === 'img' || $t === 'picture' || $t === 'source') {
                $imgs++;
            } elseif ($t === 'figcaption') {
                continue;
            } elseif ($t === 'a' && $child->getElementsByTagName('img')->length > 0) {
                $imgs++;
            } else {
                $otherBlocks++;
            }
        }

        return $imgs >= 1 && $otherBlocks === 0;
    }

    private static function paragraphLooksRich(\DOMElement $p): bool
    {
        foreach (['table', 'pre', 'iframe', 'svg', 'video', 'figure'] as $tag) {
            if ($p->getElementsByTagName($tag)->length > 0) {
                return true;
            }
        }

        return $p->hasAttribute('style') || $p->hasAttribute('class');
    }

    private static function listLooksRich(\DOMElement $list): bool
    {
        foreach (['table', 'pre', 'iframe', 'img', 'figure'] as $tag) {
            if ($list->getElementsByTagName($tag)->length > 0) {
                return true;
            }
        }

        return $list->hasAttribute('class') || $list->hasAttribute('style');
    }

    private static function outerHtml(\DOMElement $el): string
    {
        return trim($el->ownerDocument?->saveHTML($el) ?? '');
    }

    private static function slug(string $text): string
    {
        $trimmed = trim($text);
        $s = function_exists('mb_strtolower')
            ? \mb_strtolower($trimmed, 'UTF-8')
            : strtolower($trimmed);
        $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s) ?? '';
        $s = trim($s, '-');

        return function_exists('mb_substr') ? \mb_substr($s, 0, 80) : substr($s, 0, 80);
    }

    private static function innerText(\DOMNode $node): string
    {
        return trim(preg_replace('/\s+/u', ' ', $node->textContent) ?? '');
    }

    private static function innerHtmlInline(\DOMElement $el): string
    {
        $html = '';
        foreach ($el->childNodes as $child) {
            $html .= $el->ownerDocument?->saveHTML($child) ?? '';
        }
        $html = trim($html);
        $html = preg_replace('#</?(div|section|article)[^>]*>#i', '', $html) ?? $html;

        return trim($html);
    }
}
