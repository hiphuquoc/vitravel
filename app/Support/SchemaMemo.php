<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ghi nhớ kết quả Schema::hasTable/hasColumn trong một request public.
 * Chỉ memo khi bật (request web) để CLI/test tạo bảng giữa chừng vẫn thấy đúng.
 * Kết quả "có" được lưu ra file để các request sau không phải hỏi information_schema.
 */
final class SchemaMemo
{
    private const TTL = 3600;

    private static bool $enabled = false;

    /** @var array<string, bool> */
    private static array $memo = [];

    private static ?string $file = null;

    private static bool $dirty = false;

    public static function enable(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        self::$enabled = true;
        self::$memo = [];
        self::$file = null;
        self::$dirty = false;

        if (app()->runningInConsole()) {
            return;
        }

        $db = (string) DB::connection()->getDatabaseName();
        self::$file = storage_path('framework/schema-memo-'.md5($db).'.json');
        $mtime = @filemtime(self::$file);
        if ($mtime !== false && time() - $mtime < self::TTL) {
            $known = json_decode((string) @file_get_contents(self::$file), true);
            if (is_array($known)) {
                self::$memo = array_fill_keys(array_map('strval', $known), true);
            }
        }
    }

    public static function hasTable(string $table): bool
    {
        if (! self::$enabled) {
            return Schema::hasTable($table);
        }

        return self::$memo[$table] ?? self::store($table, Schema::hasTable($table));
    }

    public static function hasColumn(string $table, string $column): bool
    {
        if (! self::$enabled) {
            return Schema::hasColumn($table, $column);
        }
        $key = $table.'.'.$column;

        return self::$memo[$key] ?? self::store($key, Schema::hasColumn($table, $column));
    }

    public static function persist(): void
    {
        if (! self::$dirty || self::$file === null) {
            return;
        }
        self::$dirty = false;
        $known = array_keys(array_filter(self::$memo));
        $tmp = self::$file.'.'.getmypid().'.tmp';
        if (@file_put_contents($tmp, json_encode($known)) !== false && ! @rename($tmp, self::$file)) {
            @unlink($tmp);
        }
    }

    private static function store(string $key, bool $found): bool
    {
        self::$memo[$key] = $found;
        if ($found && self::$file !== null && ! self::$dirty) {
            self::$dirty = true;
            app()->terminating(static fn () => self::persist());
        }

        return $found;
    }
}
