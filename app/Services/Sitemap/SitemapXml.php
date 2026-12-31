<?php

declare(strict_types=1);

namespace App\Services\Sitemap;

/**
 * XML builders cho sitemap index / urlset (Google sitemap protocol).
 */
final class SitemapXml
{
    /** Đổi origin của mọi <loc> sang base URL hiện tại. */
    public static function rebase(string $xml, string $baseUrl): string
    {
        $base = self::escape(rtrim($baseUrl, '/'));
        if ($base === '') {
            return $xml;
        }

        return preg_replace_callback(
            '#<loc>\s*https?://[^/<]+#i',
            static fn (): string => '<loc>'.$base,
            $xml,
        ) ?? $xml;
    }

    public static function storedBaseUrl(string $xml): ?string
    {
        return preg_match('#<loc>\s*(https?://[^/<]+)#i', $xml, $m) ? $m[1] : null;
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars(self::xmlText($value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public static function xmlText(string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (! mb_check_encoding($value, 'UTF-8')) {
            $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
            $value = is_string($converted) ? $converted : '';
        }
        $clean = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);

        return is_string($clean) ? $clean : '';
    }

    public static function sitemapIndex(array $entries): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($entries as $entry) {
            $lines[] = '  <sitemap>';
            $lines[] = '    <loc>'.self::escape((string) $entry['loc']).'</loc>';
            if (! empty($entry['lastmod'])) {
                $lines[] = '    <lastmod>'.self::escape((string) $entry['lastmod']).'</lastmod>';
            }
            $lines[] = '  </sitemap>';
        }

        $lines[] = '</sitemapindex>';

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  list<array{loc: string, lastmod?: string, changefreq?: string, priority?: string}>  $urls
     */
    public static function urlset(array $urls): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $url) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.self::escape((string) $url['loc']).'</loc>';
            if (! empty($url['lastmod'])) {
                $lines[] = '    <lastmod>'.self::escape((string) $url['lastmod']).'</lastmod>';
            }
            if (! empty($url['changefreq'])) {
                $lines[] = '    <changefreq>'.self::escape((string) $url['changefreq']).'</changefreq>';
            }
            if (! empty($url['priority'])) {
                $lines[] = '    <priority>'.self::escape((string) $url['priority']).'</priority>';
            }
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    public static function urlsetOpen(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    }

    public static function urlsetClose(): string
    {
        return '</urlset>'."\n";
    }

    /**
     * @param  array{loc: string, lastmod?: string, changefreq?: string, priority?: string}  $url
     */
    public static function urlEntry(array $url): string
    {
        $xml = "  <url>\n";
        $xml .= '    <loc>'.self::escape((string) $url['loc'])."</loc>\n";
        if (! empty($url['lastmod'])) {
            $xml .= '    <lastmod>'.self::escape((string) $url['lastmod'])."</lastmod>\n";
        }
        if (! empty($url['changefreq'])) {
            $xml .= '    <changefreq>'.self::escape((string) $url['changefreq'])."</changefreq>\n";
        }
        if (! empty($url['priority'])) {
            $xml .= '    <priority>'.self::escape((string) $url['priority'])."</priority>\n";
        }
        $xml .= "  </url>\n";

        return $xml;
    }
}
