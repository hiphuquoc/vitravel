<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class BlogHtmlBlockTest extends TestCase
{
    public function test_wraps_table_and_strips_fixed_image_height(): void
    {
        $html = '<p>Hi</p><table><tr><th>A</th></tr></table><img src="https://ex.com/a.jpg" height="200" style="height:120px;color:red" alt="x">';
        $out = blog_html_block($html);

        $this->assertStringContainsString('blog-table-wrap', $out);
        $this->assertStringNotContainsString('height="200"', $out);
        $this->assertStringNotContainsString('height:120px', $out);
        $this->assertStringContainsString('loading="lazy"', $out);
        $this->assertStringContainsString('style="color:red"', $out);
    }
}
