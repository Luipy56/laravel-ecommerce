<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ShopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_terms_of_sale_en_seed_has_correct_identity_and_placeholders(): void
    {
        $this->seed(\Database\Seeders\ShopSettingSeeder::class);

        $text = (string) ShopSetting::get(ShopSetting::KEY_TERMS_EN, '');

        $this->assertNotSame('', $text);
        $this->assertStringContainsString('SERRALLERIA SOLIDARIA S.L.', $text);
        $this->assertStringContainsString('B67344291', $text);
        $this->assertStringNotContainsString('B-67344291302', $text);
        $this->assertStringContainsString('Barcelona area', $text);
        $this->assertStringContainsString('Stripe', $text);
        $this->assertStringContainsString('Revolut', $text);
        $this->assertStringContainsString('[POR ESPECIFICAR]', $text);
        $this->assertStringContainsString('https://ec.europa.eu/consumers/odr/', $text);
    }

    public function test_en_locale_legal_identity_is_correct(): void
    {
        $enPath = resource_path('js/locales/en.json');
        $this->assertFileExists($enPath);
        /** @var array<string, string> $en */
        $en = json_decode((string) file_get_contents($enPath), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('B67344291', $en['privacy.s1_nif_value']);
        $this->assertSame('B67344291', $en['legal_notice.s1_nif_value']);
        $this->assertSame('SERRALLERIA SOLIDARIA S.L.', $en['legal_notice.s1_legal_name_value']);
        $this->assertSame('[POR ESPECIFICAR]', $en['privacy.s1_dpo_value']);
        $this->assertArrayHasKey('cookie_policy.title', $en);
        $this->assertArrayHasKey('footer.legal_notice', $en);
        $this->assertArrayHasKey('footer.cookies', $en);
        $this->assertStringContainsString('not treated as consent', $en['cookies.description']);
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
    }
}
