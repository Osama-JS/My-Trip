<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\HyperPayConfig;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HyperPayConfigTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function test_stores_encrypted_tokens_and_switches_between_test_and_live(): void
    {
        HyperPayConfig::storeEncryptedToken('test', 'TEST_SECRET_TOKEN_123');
        HyperPayConfig::storeEncryptedToken('live', 'LIVE_SECRET_TOKEN_456');

        // Raw DB value must NOT contain plaintext token
        $rawLive = Setting::get('hyperpay_live_access_token');
        $rawTest = Setting::get('hyperpay_test_access_token');
        $this->assertNotSame('LIVE_SECRET_TOKEN_456', $rawLive);
        $this->assertNotSame('TEST_SECRET_TOKEN_123', $rawTest);
        $this->assertTrue(HyperPayConfig::hasStoredToken('live'));
        $this->assertTrue(HyperPayConfig::hasStoredToken('test'));

        Setting::set('hyperpay_test_base_url', HyperPayConfig::normalizeBaseUrl('eu-test.oppwa.com'));
        Setting::set('hyperpay_test_widget_url', HyperPayConfig::normalizeWidgetUrl('https://eu-test.oppwa.com/v1/'));
        Setting::set('hyperpay_test_entity_id_visa_master', 'TEST_ENTITY_VM');
        Setting::set('hyperpay_test_entity_id_mada', 'TEST_ENTITY_MADA');

        Setting::set('hyperpay_live_base_url', HyperPayConfig::normalizeBaseUrl('https://eu-prod.oppwa.com'));
        Setting::set('hyperpay_live_widget_url', HyperPayConfig::normalizeWidgetUrl('https://eu-prod.oppwa.com/v1/paymentWidgets.js'));
        Setting::set('hyperpay_live_entity_id_visa_master', 'LIVE_ENTITY_SHARED');
        Setting::set('hyperpay_live_entity_id_mada', 'LIVE_ENTITY_SHARED');

        // Switch to TEST
        Setting::set('hyperpay_active_mode', 'test');
        $test = HyperPayConfig::active();
        $this->assertTrue($test['test_mode']);
        $this->assertSame('https://eu-test.oppwa.com/v1/', $test['base_url']);
        $this->assertSame('eu-test.oppwa.com', HyperPayConfig::widgetUrl());
        $this->assertSame('TEST_SECRET_TOKEN_123', $test['access_token']);
        $this->assertSame('TEST_ENTITY_MADA', $test['entity_ids']['mada']);

        // Switch to LIVE
        Setting::set('hyperpay_active_mode', 'live');
        $live = HyperPayConfig::active();
        $this->assertFalse($live['test_mode']);
        $this->assertSame('https://eu-prod.oppwa.com/v1/', $live['base_url']);
        $this->assertSame('eu-prod.oppwa.com', HyperPayConfig::widgetUrl());
        $this->assertSame('LIVE_SECRET_TOKEN_456', $live['access_token']);
        $this->assertSame('LIVE_ENTITY_SHARED', $live['entity_ids']['visa_master']);
        $this->assertSame('LIVE_ENTITY_SHARED', $live['entity_ids']['mada']);
    }

    public function test_url_normalization_handles_common_admin_typos(): void
    {
        $this->assertSame('https://eu-prod.oppwa.com/v1/', HyperPayConfig::normalizeBaseUrl('https://eu-prod.oppwa.com'));
        $this->assertSame('https://eu-prod.oppwa.com/v1/', HyperPayConfig::normalizeBaseUrl('eu-prod.oppwa.com/v1'));
        $this->assertSame('https://eu-prod.oppwa.com/v1/', HyperPayConfig::normalizeBaseUrl('https://eu-prod.oppwa.com/v1/'));

        $this->assertSame('eu-prod.oppwa.com', HyperPayConfig::normalizeWidgetUrl('https://eu-prod.oppwa.com/v1/'));
        $this->assertSame('eu-test.oppwa.com', HyperPayConfig::normalizeWidgetUrl('eu-test.oppwa.com/v1'));
    }

    public function test_tabby_and_tamara_store_encrypted_secrets_and_switch_modes(): void
    {
        \App\Services\PaymentGatewayConfig::storeEncryptedSecret('tabby_live_secret_key', 'sk_live_tabby');
        \App\Services\PaymentGatewayConfig::storeEncryptedSecret('tabby_test_secret_key', 'sk_test_tabby');
        Setting::set('tabby_live_public_key', 'pk_live_tabby');
        Setting::set('tabby_test_public_key', 'pk_test_tabby');
        Setting::set('tabby_active_mode', 'live');

        $this->assertNotSame('sk_live_tabby', Setting::get('tabby_live_secret_key'));
        $this->assertSame('sk_live_tabby', \App\Services\PaymentGatewayConfig::tabby()['secret_key']);
        Setting::set('tabby_active_mode', 'test');
        $this->assertSame('sk_test_tabby', \App\Services\PaymentGatewayConfig::tabby()['secret_key']);

        \App\Services\PaymentGatewayConfig::storeEncryptedSecret('tamara_live_api_token', 'tok_live_tamara');
        \App\Services\PaymentGatewayConfig::storeEncryptedSecret('tamara_test_api_token', 'tok_test_tamara');
        Setting::set('tamara_active_mode', 'live');

        $this->assertNotSame('tok_live_tamara', Setting::get('tamara_live_api_token'));
        $this->assertSame('https://api.tamara.co', \App\Services\PaymentGatewayConfig::tamara()['base_url']);
        $this->assertSame('tok_live_tamara', \App\Services\PaymentGatewayConfig::tamara()['api_token']);
        Setting::set('tamara_active_mode', 'test');
        $this->assertSame('https://api-sandbox.tamara.co', \App\Services\PaymentGatewayConfig::tamara()['base_url']);
        $this->assertSame('tok_test_tamara', \App\Services\PaymentGatewayConfig::tamara()['api_token']);
    }

    public function test_travelopro_stores_encrypted_passwords_and_switches_modes(): void
    {
        \App\Services\TraveloproConfig::storeEncryptedPassword('live', 'TP_LIVE_PASS_789');
        \App\Services\TraveloproConfig::storeEncryptedPassword('test', 'TP_TEST_PASS_123');

        Setting::set('travelopro_live_user_id', 'live_user');
        Setting::set('travelopro_live_access', 'Production');
        Setting::set('travelopro_live_flight_url', \App\Services\TraveloproConfig::normalizeFlightBaseUrl('https://travelnext.works/api/aeroVE5/availability'));
        Setting::set('travelopro_live_hotel_url', \App\Services\TraveloproConfig::normalizeHotelBaseUrl('travelnext.works/api/hotel-api-v6/'));

        Setting::set('travelopro_test_user_id', 'test_user');
        Setting::set('travelopro_test_access', 'Test');

        $this->assertNotSame('TP_LIVE_PASS_789', Setting::get('travelopro_live_password'));
        $this->assertNotSame('TP_TEST_PASS_123', Setting::get('travelopro_test_password'));

        Setting::set('travelopro_active_mode', 'live');
        $live = \App\Services\TraveloproConfig::active();
        $this->assertTrue($live['is_live']);
        $this->assertSame('live_user', $live['user_id']);
        $this->assertSame('TP_LIVE_PASS_789', $live['password']);
        $this->assertSame('Production', $live['access']);
        $this->assertSame('https://travelnext.works/api/aeroVE5', $live['flight_url']);
        $this->assertSame('https://travelnext.works/api/hotel-api-v6', $live['hotel_url']);

        Setting::set('travelopro_active_mode', 'test');
        $test = \App\Services\TraveloproConfig::active();
        $this->assertFalse($test['is_live']);
        $this->assertSame('test_user', $test['user_id']);
        $this->assertSame('TP_TEST_PASS_123', $test['password']);
        $this->assertSame('Test', $test['access']);
    }
}
