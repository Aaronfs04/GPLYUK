<?php

namespace Tests\Unit\Models;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_value_returns_default_when_missing(): void
    {
        $this->assertNull(AppSetting::getValue('missing_key'));
        $this->assertSame('fallback', AppSetting::getValue('missing_key', 'fallback'));
    }

    public function test_set_value_creates_and_updates_idempotently(): void
    {
        AppSetting::setValue('bank_name', 'Mandiri');
        $this->assertSame('Mandiri', AppSetting::getValue('bank_name'));
        $this->assertDatabaseCount('app_settings', 1);

        AppSetting::setValue('bank_name', 'BNI');
        $this->assertSame('BNI', AppSetting::getValue('bank_name'));
        $this->assertDatabaseCount('app_settings', 1);
    }

    public function test_payment_config_returns_defaults_when_empty(): void
    {
        $this->assertSame([
            'bank_name' => 'BCA',
            'bank_account' => '1234567890',
            'bank_holder' => 'Yayasan Green Planet Leaders',
            'qris_url' => null,
        ], AppSetting::paymentConfig());
    }

    public function test_payment_config_overrides_defaults_from_database(): void
    {
        AppSetting::setValue('bank_name', 'BSI');
        AppSetting::setValue('bank_account', '7123456789');
        AppSetting::setValue('bank_holder', 'GPL Indonesia');
        AppSetting::setValue('qris_url', '/storage/settings/qris.png');

        $this->assertSame([
            'bank_name' => 'BSI',
            'bank_account' => '7123456789',
            'bank_holder' => 'GPL Indonesia',
            'qris_url' => '/storage/settings/qris.png',
        ], AppSetting::paymentConfig());

        AppSetting::setValue('bank_name', '');
        $this->assertSame('BCA', AppSetting::paymentConfig()['bank_name']);
    }
}
