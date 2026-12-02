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
<img src="https://cdn.example/x.jpg" alt="Ảnh" />
HTML;

        $blocks = ArticleHtmlToBlocks::convert($html);

        $this->assertSame('h2', $blocks[0]['type']);
        $this->assertSame('Mục một', $blocks[0]['text']);
        $this->assertNotEmpty($blocks[0]['id']);
        $this->assertSame('p', $blocks[1]['type']);
        $this->assertStringContainsString('đậm', $blocks[1]['text']);
        $this->assertSame('ul', $blocks[2]['type']);
        $this->assertSame(['A', 'B'], $blocks[2]['items']);
        $this->assertSame('image', $blocks[3]['type']);
        $this->assertSame('https://cdn.example/x.jpg', $blocks[3]['src']);
    }

    public function test_plain_text_becomes_paragraph(): void
    {
        $blocks = ArticleHtmlToBlocks::convert('Chỉ chữ thường');
        $this->assertSame([['type' => 'p', 'text' => 'Chỉ chữ thường']], $blocks);
    }

    public function test_json_blocks_passthrough(): void
    {
        $json = json_encode([['type' => 'p', 'text' => 'Đã sẵn']], JSON_UNESCAPED_UNICODE);
        $blocks = ArticleHtmlToBlocks::convert((string) $json);
        $this->assertSame('p', $blocks[0]['type']);
        $this->assertSame('Đã sẵn', $blocks[0]['text']);
    }
}
