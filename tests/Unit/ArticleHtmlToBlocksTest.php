<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ArticleHtmlToBlocks;
use PHPUnit\Framework\TestCase;

class ArticleHtmlToBlocksTest extends TestCase
{
    public function test_converts_headings_paragraphs_and_lists(): void
    {
        $html = <<<'HTML'
<h2>Mục một</h2>
<p>Đoạn <strong>đậm</strong> đầu.</p>
<ul><li>A</li><li>B</li></ul>
HTML;

        $blocks = ArticleHtmlToBlocks::convert($html);

        $this->assertSame('h2', $blocks[0]['type']);
        $this->assertSame('Mục một', $blocks[0]['text']);
        $this->assertNotEmpty($blocks[0]['id']);
        $this->assertSame('p', $blocks[1]['type']);
        $this->assertStringContainsString('đậm', $blocks[1]['text']);
        $this->assertSame('ul', $blocks[2]['type']);
        $this->assertSame(['A', 'B'], $blocks[2]['items']);
    }

    public function test_preserves_table_as_html_block(): void
    {
        $html = '<h2>Giá</h2><table class="price"><tr><th>Hạng</th><td>1.200.000đ</td></tr></table><p>Ghi chú.</p>';
        $blocks = ArticleHtmlToBlocks::convert($html);

        $this->assertSame('h2', $blocks[0]['type']);
        $this->assertSame('html', $blocks[1]['type']);
        $this->assertStringContainsString('<table', $blocks[1]['html']);
        $this->assertStringContainsString('1.200.000', $blocks[1]['html']);
        $this->assertSame('p', $blocks[2]['type']);
    }

    public function test_preserves_infographic_wrapper_and_pre_code(): void
    {
        $html = <<<'HTML'
<div class="infographic custom-box"><svg viewBox="0 0 10 10"><circle cx="5" cy="5" r="4"/></svg></div>
<pre><code>echo "hi";</code></pre>
HTML;
        $blocks = ArticleHtmlToBlocks::convert($html);
        $types = array_column($blocks, 'type');
        $this->assertContains('html', $types);
        $joined = implode("\n", array_map(fn ($b) => (string) ($b['html'] ?? ''), $blocks));
        $this->assertStringContainsString('infographic', $joined);
        $this->assertStringContainsString('<pre>', $joined);
        $this->assertStringContainsString('echo', $joined);
    }

    public function test_preserves_figure_with_media_attrs(): void
    {
        $html = '<figure class="cws-media" data-media-status="resolved"><img src="https://cdn.example/x.jpg" alt="Ảnh"></figure>';
        $blocks = ArticleHtmlToBlocks::convert($html);
        $this->assertCount(1, $blocks);
        $this->assertSame('html', $blocks[0]['type']);
        $this->assertStringContainsString('data-media-status', $blocks[0]['html']);
        $this->assertStringContainsString('cdn.example/x.jpg', $blocks[0]['html']);
    }

    public function test_plain_text_becomes_paragraph(): void
    {
        $blocks = ArticleHtmlToBlocks::convert('Chỉ chữ thường');
        $this->assertSame('p', $blocks[0]['type']);
        $this->assertStringContainsString('Chỉ chữ thường', $blocks[0]['text']);
    }

    public function test_json_blocks_passthrough(): void
    {
        $json = json_encode([['type' => 'p', 'text' => 'Đã sẵn']], JSON_UNESCAPED_UNICODE);
        $blocks = ArticleHtmlToBlocks::convert((string) $json);
        $this->assertSame('p', $blocks[0]['type']);
        $this->assertSame('Đã sẵn', $blocks[0]['text']);
    }

    public function test_skips_h1_from_baseos_body(): void
    {
        $html = '<h1>Tiêu đề bài trùng H1 trang</h1><h2>Mục thật</h2><p>Nội dung.</p>';
        $blocks = ArticleHtmlToBlocks::convert($html);

        $this->assertSame('h2', $blocks[0]['type']);
        $this->assertSame('Mục thật', $blocks[0]['text']);
        $this->assertSame('p', $blocks[1]['type']);
        $types = array_column($blocks, 'type');
        $this->assertNotContains('h1', $types);
        $texts = array_column($blocks, 'text');
        $this->assertNotContains('Tiêu đề bài trùng H1 trang', $texts);
    }
}
