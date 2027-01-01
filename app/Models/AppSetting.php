<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Canonical payment instructions shown on /donasi and editable on /admin/transaksi.
     *
     * @return array{bank_name: string, bank_account: string, bank_holder: string, qris_url: ?string}
     */
    public static function paymentConfig(): array
    {
        $rows = static::query()
            ->whereIn('key', ['bank_name', 'bank_account', 'bank_holder', 'qris_url'])
            ->pluck('value', 'key');

        return [
            'bank_name' => $rows->get('bank_name') ?: 'BCA',
            'bank_account' => $rows->get('bank_account') ?: '1234567890',
            'bank_holder' => $rows->get('bank_holder') ?: 'Yayasan Green Planet Leaders',
            'qris_url' => $rows->get('qris_url') ?: null,
        ];
    }
}
