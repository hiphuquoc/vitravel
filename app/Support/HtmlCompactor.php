<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Bỏ thụt lề và dòng trống trong HTML. Chỉ thay chuỗi xuống dòng + khoảng trắng
 * bằng một ký tự xuống dòng nên bố cục hiển thị không đổi.
 */
final class HtmlCompactor
{
    public static function compact(string $html): string
    {
        if ($html === '' || ! str_contains($html, "\n")) {
            return $html;
        }

        $parts = preg_split(
            '#(<(pre|textarea|script|style)\b[^>]*>.*?</\2>)#is',
            $html,
            -1,
            PREG_SPLIT_DELIM_CAPTURE,
        );
        if ($parts === false) {
            return $html;
        }

        $out = '';
        $count = count($parts);
        for ($i = 0; $i < $count; $i += 3) {
            $chunk = $parts[$i];
            $out .= preg_replace('/[ \t]*\r?\n\s*/', "\n", $chunk) ?? $chunk;
            if (isset($parts[$i + 1])) {
                $out .= $parts[$i + 1];
            }
        }

        return $out;
    }
}
