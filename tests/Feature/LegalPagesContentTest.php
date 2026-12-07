<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ShopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_terms_of_sale_seed_has_correct_identity_and_placeholders_per_locale(): void
    {
        $this->seed(\Database\Seeders\ShopSettingSeeder::class);

        $locales = [
            ShopSetting::KEY_TERMS_EN => ['Barcelona area', 'GENERAL TERMS'],
            ShopSetting::KEY_TERMS_CA => ['àrea de Barcelona', 'CONDICIONS GENERALS'],
            ShopSetting::KEY_TERMS_ES => ['área de Barcelona', 'CONDICIONES GENERALES'],
        ];

        foreach ($locales as $key => [$shippingPhrase, $heading]) {
            $text = (string) ShopSetting::get($key, '');
            $this->assertNotSame('', $text, $key.' should not be empty');
            $this->assertStringContainsString('SERRALLERIA SOLIDARIA S.L.', $text);
            $this->assertStringContainsString('B67344291', $text);
            $this->assertStringNotContainsString('B-67344291302', $text);
            $this->assertStringContainsString($shippingPhrase, $text);
            $this->assertStringContainsString($heading, $text);
            $this->assertStringContainsString('Stripe', $text);
            $this->assertStringContainsString('Revolut', $text);
            $this->assertStringContainsString('[POR ESPECIFICAR]', $text);
            $this->assertStringContainsString('https://ec.europa.eu/consumers/odr/', $text);
        }
    }

    public function test_locale_legal_identity_is_correct_for_en_ca_es(): void
    {
        foreach (['en', 'ca', 'es'] as $locale) {
            $path = resource_path('js/locales/'.$locale.'.json');
            $this->assertFileExists($path);
            /** @var array<string, string> $data */
            $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

            $this->assertSame('B67344291', $data['privacy.s1_nif_value'], $locale);
            $this->assertSame('B67344291', $data['legal_notice.s1_nif_value'], $locale);
            $this->assertSame('SERRALLERIA SOLIDARIA S.L.', $data['legal_notice.s1_legal_name_value'], $locale);
            $this->assertSame('[POR ESPECIFICAR]', $data['privacy.s1_dpo_value'], $locale);
            $this->assertArrayHasKey('cookie_policy.title', $data);
            $this->assertArrayHasKey('footer.legal_notice', $data);
            $this->assertArrayHasKey('footer.cookies', $data);
        }

        /** @var array<string, string> $en */
        $en = json_decode((string) file_get_contents(resource_path('js/locales/en.json')), true, 512, JSON_THROW_ON_ERROR);
        /** @var array<string, string> $ca */
        $ca = json_decode((string) file_get_contents(resource_path('js/locales/ca.json')), true, 512, JSON_THROW_ON_ERROR);
        /** @var array<string, string> $es */
        $es = json_decode((string) file_get_contents(resource_path('js/locales/es.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('not treated as consent', $en['cookies.description']);
        $this->assertStringContainsString('no es considera consentiment', $ca['cookies.description']);
        $this->assertStringContainsString('no se considera consentimiento', $es['cookies.description']);
        $this->assertStringContainsString('Responsable del tractament', $ca['privacy.s1_title']);
        $this->assertStringContainsString('Responsable del tratamiento', $es['privacy.s1_title']);
        $this->assertNotSame($en['privacy.lssi_note'], $ca['privacy.lssi_note']);
        $this->assertNotSame($en['privacy.lssi_note'], $es['privacy.lssi_note']);
        $this->assertNotSame($en['legal_notice.s2_body'], $ca['legal_notice.s2_body']);
        $this->assertNotSame($en['cookie_policy.intro_note'], $es['cookie_policy.intro_note']);
    }

    public function test_sitemap_lists_shop_legal_routes(): void
    {
        \Illuminate\Support\Facades\Cache::forget('sitemap.xml');

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $xml = $response->getContent();
        $shopBase = rtrim((string) config('seo.sitemap_base_url'), '/');

        $this->assertStringContainsString('<loc>'.$shopBase.'/legal-notice</loc>', $xml);
        $this->assertStringContainsString('<loc>'.$shopBase.'/privacy-policy</loc>', $xml);
        $this->assertStringContainsString('<loc>'.$shopBase.'/cookies</loc>', $xml);
        $this->assertStringContainsString('<loc>'.$shopBase.'/terms</loc>', $xml);

        $marketingBase = rtrim((string) config('seo.marketing_base_url'), '/');
        $this->assertStringNotContainsString('<loc>'.$marketingBase.'/avislegal</loc>', $xml);
        $this->assertStringNotContainsString('<loc>'.$marketingBase.'/privacitat</loc>', $xml);
        $this->assertStringNotContainsString('<loc>'.$marketingBase.'/cookies</loc>', $xml);
    }
}
