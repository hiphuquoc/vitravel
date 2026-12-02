<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Chuyển body HTML (BaseOS Connect body_html) → mảng block mà guide show / ViewDataService kỳ vọng.
 *
 * Block types: p | h2 | h3 | ul | ol | image
 */
final class ArticleHtmlToBlocks
{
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

            return $text === '' ? [] : [['type' => 'p', 'text' => $text]];
        }

        $wrapped = '<!DOCTYPE html><html><body>'.$html.'</body></html>';
        $dom = new \DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            $text = trim(strip_tags($html));

            return $text === '' ? [] : [['type' => 'p', 'text' => $text]];
        }

        $blocks = [];
        self::walk($body, $blocks);

        if ($blocks === []) {
            $text = trim(preg_replace('/\s+/u', ' ', strip_tags($html)) ?? '');
            if ($text !== '') {
                $blocks[] = ['type' => 'p', 'text' => $text];
            }
        }

        return $blocks;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private static function walk(\DOMNode $node, array &$blocks): void
    {
        foreach ($node->childNodes as $child) {
            if (! $child instanceof \DOMElement) {
                if ($child instanceof \DOMText) {
                    $t = trim(preg_replace('/\s+/u', ' ', $child->textContent) ?? '');
                    if ($t !== '') {
                        $blocks[] = ['type' => 'p', 'text' => $t];
                    }
                }

                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'noscript'], true)) {
                continue;
            }

            if (in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
                $text = self::innerText($child);
                if ($text === '') {
                    continue;
                }
                $level = $tag === 'h1' || $tag === 'h2' ? 'h2' : 'h3';
                $blocks[] = [
                    'type' => $level,
                    'id' => self::slug($text) ?: ('sec-'.count($blocks)),
                    'text' => $text,
                ];

                continue;
            }

            if ($tag === 'p') {
                $text = self::innerHtmlInline($child);
                if (trim(strip_tags($text)) !== '') {
                    $blocks[] = ['type' => 'p', 'text' => $text];
                }

                continue;
            }

            if ($tag === 'ul' || $tag === 'ol') {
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
                if ($src !== '') {
                    $blocks[] = [
                        'type' => 'image',
                        'src' => $src,
                        'caption' => trim((string) ($child->getAttribute('alt') ?: $child->getAttribute('title'))),
                    ];
                }

                continue;
            }

            if ($tag === 'figure') {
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

            if (in_array($tag, ['div', 'section', 'article', 'main', 'blockquote', 'span'], true)) {
                self::walk($child, $blocks);

                continue;
            }

            // Fallback: treat as paragraph if it has text
            $text = self::innerHtmlInline($child);
            if (trim(strip_tags($text)) !== '') {
                $blocks[] = ['type' => 'p', 'text' => $text];
            }
        }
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
        // Keep simple inline tags; strip block wrappers if any slipped in
        $html = preg_replace('#</?(div|section|article|p)[^>]*>#i', '', $html) ?? $html;

        return trim($html);
    }
}
