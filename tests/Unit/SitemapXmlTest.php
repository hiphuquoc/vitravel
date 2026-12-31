<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Sitemap\SitemapXml;
use PHPUnit\Framework\TestCase;

final class SitemapXmlTest extends TestCase
{
    public function test_escape_drops_xml_control_characters(): void
    {
        $xml = SitemapXml::urlset([
            ['loc' => "https://example.com/a\x1cb"],
        ]);

        $this->assertStringNotContainsString("\x1c", $xml);
        $this->assertStringContainsString('https://example.com/ab', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
    }
}
