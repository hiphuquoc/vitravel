<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

final class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function error(
        string $message,
        string $code = 'ERROR',
        int $status = 400,
        mixed $details = null,
    ): JsonResponse {
        $payload = [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];

        if ($details !== null) {
            $payload['error']['details'] = $details;
        }

        return response()->json($payload, $status);
    }

    public static function fromValidation(ValidationException $exception): JsonResponse
    {
        $errors = $exception->errors();
        $lines = [];

        foreach ($errors as $attr => $msgs) {
            $label = self::fieldLabel((string) $attr);
            foreach ((array) $msgs as $raw) {
                $msg = is_string($raw) ? trim($raw) : '';
                if ($msg === '') {
                    continue;
                }
                $lines[] = self::humanizeValidationLine((string) $attr, $label, $msg, $exception);
            }
        }

        $lines = array_values(array_unique(array_filter($lines)));
        $message = $lines !== []
            ? implode(' ', $lines)
            : ($exception->getMessage() ?: 'Dữ liệu không hợp lệ.');

        return self::error($message, 'VALIDATION_ERROR', 422, $errors);
    }

    private static function humanizeValidationLine(
        string $attribute,
        string $label,
        string $message,
        ValidationException $exception,
    ): string {
        // Thiếu lang validation → Laravel trả key thô (validation.unique, …)
        if (str_starts_with($message, 'validation.')) {
            $invalid = self::invalidInputPreview($attribute, $exception);
            $message = match ($message) {
                'validation.unique' => 'Giá trị đã được dùng trong dự án khác hoặc bản ghi khác. Kiểm tra mã / slug.',
                'validation.in' => $invalid !== ''
                    ? "Giá trị «{$invalid}» không nằm trong danh sách cho phép."
                    : 'Giá trị không nằm trong danh sách cho phép.',
                'validation.required' => 'Trường bắt buộc còn trống.',
                'validation.max.string', 'validation.max.array' => 'Vượt quá độ dài / số lượng cho phép.',
                'validation.min.array' => 'Chưa đủ số mục tối thiểu.',
                'validation.exists' => 'Tham chiếu không tồn tại (đã xoá hoặc sai dự án).',
                'validation.string' => 'Phải là chuỗi, không phải danh sách.',
                'validation.integer', 'validation.numeric' => 'Phải là số.',
                'validation.size.string' => 'Mã tiền tệ phải đúng 3 ký tự (vd. VND).',
                default => 'Dữ liệu không hợp lệ.',
            };
        }

        // Tránh lặp nhãn nếu message đã nêu rõ trường
        if ($label === '' || str_contains(mb_strtolower($message), mb_strtolower($label))) {
            return $message;
        }

        return "{$label}: {$message}";
    }

    private static function invalidInputPreview(string $attribute, ValidationException $exception): string
    {
        try {
            $data = $exception->validator->getData();
            $value = data_get($data, $attribute);
        } catch (\Throwable) {
            return '';
        }

        if ($value === null || $value === '' || is_array($value) || is_object($value)) {
            return '';
        }

        $text = trim((string) $value);

        return mb_strlen($text) > 80 ? mb_substr($text, 0, 77).'…' : $text;
    }

    private static function fieldLabel(string $attribute): string
    {
        if ($attribute === '') {
            return '';
        }

        // usps.0.icon → Điểm nổi bật #1 → Mã icon
        if (preg_match('/^usps\.(\d+)\.(.+)$/', $attribute, $m)) {
            $n = ((int) $m[1]) + 1;
            $field = match ($m[2]) {
                'icon' => 'Mã icon',
                'title' => 'Tiêu đề',
                'description' => 'Mô tả',
                'id' => 'ID',
                default => $m[2],
            };

            return "Điểm nổi bật #{$n} → {$field}";
        }

        if (preg_match('/^sections\.(\d+)\.(.+)$/', $attribute, $m)) {
            $n = ((int) $m[1]) + 1;
            $field = match ($m[2]) {
                'title' => 'Tiêu đề',
                'subtitle' => 'Phụ đề',
                'body' => 'Nội dung',
                'eyebrow' => 'Nhãn nhỏ',
                'cta_label' => 'Nhãn CTA',
                'cta_url' => 'URL CTA',
                'image_alt' => 'Alt ảnh',
                'image_media_id' => 'Ảnh',
                default => $m[2],
            };

            return "Khối trang chủ #{$n} → {$field}";
        }

        if (preg_match('/^featured_(\w+)\.(\d+)\.(.+)$/', $attribute, $m)) {
            $group = match ($m[1]) {
                'tours' => 'Tour nổi bật',
                'cruises' => 'Du thuyền nổi bật',
                'countries' => 'Điểm đến',
                'platforms' => 'Nền tảng đánh giá',
                'transport' => 'Vận chuyển',
                'support' => 'Dịch vụ bổ trợ',
                'team_members' => 'Đội ngũ',
                'reviews' => 'Cảm nhận',
                'videos' => 'Video',
                default => 'Danh sách nổi bật',
            };
            $n = ((int) $m[2]) + 1;

            return "{$group} #{$n}";
        }

        $base = (string) preg_replace('/\.\d+/', '', $attribute);
        $base = explode('.', $base)[0] ?? $base;

        return match ($base) {
            'usps' => 'Điểm nổi bật (USP)',
            'sections' => 'Khối trang chủ',
            'featured_quote_text' => 'Trích dẫn nổi bật',
            'featured_quote_author' => 'Tác giả trích dẫn',
            'seo_title' => 'Tiêu đề SEO',
            'seo_description' => 'Mô tả SEO',
            'seo_slug' => 'Slug',
            'title' => 'Tiêu đề',
            'itinerary' => 'Lịch trình',
            'faqs' => 'FAQ',
            'meals_included' => 'Bữa ăn',
            'currency' => 'Tiền tệ',
            'duration_days' => 'Số ngày',
            'country_id' => 'Điểm đến',
            'cruise_type' => 'Loại du thuyền',
            'content' => 'Nội dung',
            default => $attribute !== '' ? $attribute : '',
        };
    }
}
