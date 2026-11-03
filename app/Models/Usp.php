<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProject;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Usp extends Model
{
    use BelongsToProject, HasTranslations;

    /** @var list<string> */
    protected array $translatable = ['title', 'description'];

    /** Alias seed / dữ liệu cũ → mã icon đang hỗ trợ. */
    public const ICON_ALIASES = [
        'ship' => 'boat',
    ];

    public static function iconOptions(): array
    {
        return [
            'expert' => 'Chuyên gia (expert)',
            'refund' => 'Hoàn tiền (refund)',
            'value' => 'Giá trị (value)',
            'support' => 'Hỗ trợ (support)',
            'shield' => 'Bảo vệ (shield)',
            'compass' => 'La bàn (compass)',
            'sparkles' => 'Nổi bật (sparkles)',
            'boat' => 'Tàu thuyền (boat)',
        ];
    }

    /** Chuẩn hoá mã icon seed/cũ (vd. ship → boat) trước validate / hiển thị admin. */
    public static function normalizeIcon(?string $icon): string
    {
        $icon = trim((string) $icon);
        if ($icon === '') {
            return 'expert';
        }

        return self::ICON_ALIASES[$icon] ?? $icon;
    }

    protected $fillable = ['project_id', 'icon', 'sort', 'is_active'];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected function translationClass(): string
    {
        return UspTranslation::class;
    }
}
