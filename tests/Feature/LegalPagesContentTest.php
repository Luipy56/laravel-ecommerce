<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ShopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_terms_of_sale_seed_has_correct_identity_and_filled_answers_per_locale(): void
    {
        $this->seed(\Database\Seeders\ShopSettingSeeder::class);

        $locales = [
            ShopSetting::KEY_TERMS_EN => [
                'shipping' => 'Barcelona area',
                'heading' => 'GENERAL TERMS',
                'warrantyYears' => '2 years',
                'sellerPaysShipping' => 'SERRALLERIA SOLIDARIA S.L. pays return shipping',
                'customerPaysShipping' => 'the Customer pays return shipping',
                'withdrawal' => '14 calendar days',
            ],
            ShopSetting::KEY_TERMS_CA => [
                'shipping' => 'àrea de Barcelona',
                'heading' => 'CONDICIONS GENERALS',
                'warrantyYears' => '2 anys',
                'sellerPaysShipping' => 'SERRALLERIA SOLIDARIA S.L. assumeix les despeses d\'enviament de la devolució',
                'customerPaysShipping' => 'el Client assumeix les despeses d\'enviament de la devolució',
                'withdrawal' => '14 dies naturals',
            ],
            ShopSetting::KEY_TERMS_ES => [
                'shipping' => 'área de Barcelona',
                'heading' => 'CONDICIONES GENERALES',
                'warrantyYears' => '2 años',
                'sellerPaysShipping' => 'SERRALLERIA SOLIDARIA S.L. asume los gastos de envío de la devolución',
                'customerPaysShipping' => 'el Cliente asume los gastos de envío de la devolución',
                'withdrawal' => '14 días naturales',
            ],
        ];

        foreach ($locales as $key => $expect) {
            $text = (string) ShopSetting::get($key, '');
            $this->assertNotSame('', $text, $key.' should not be empty');
            $this->assertStringContainsString('SERRALLERIA SOLIDARIA S.L.', $text);
            $this->assertStringContainsString('B67344291', $text);
            $this->assertStringNotContainsString('B-67344291302', $text);
            $this->assertStringContainsString($expect['shipping'], $text);
            $this->assertStringContainsString($expect['heading'], $text);
            $this->assertStringContainsString('Stripe', $text);
            $this->assertStringContainsString('Revolut', $text);
            $this->assertStringContainsString($expect['warrantyYears'], $text);
            $this->assertStringContainsString($expect['sellerPaysShipping'], $text);
            $this->assertStringContainsString($expect['customerPaysShipping'], $text);
            $this->assertStringContainsString($expect['withdrawal'], $text);
            // Extended seal programme still pending client decision.
            $this->assertStringContainsString('[POR ESPECIFICAR]', $text);
            $this->assertStringContainsString('https://ec.europa.eu/consumers/odr/', $text);
            $this->assertStringNotContainsString('generally 3 years', $text);
            $this->assertStringNotContainsString('generalment 3 anys', $text);
            $this->assertStringNotContainsString('generalmente 3 años', $text);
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
            $this->assertNotSame('[POR ESPECIFICAR]', $data['privacy.s1_dpo_value'], $locale);
            $this->assertStringContainsString('Sandra Gobeaux', $data['privacy.s1_dpo_value'], $locale);
            $this->assertStringContainsString('Grupo Data', $data['privacy.s1_dpo_value'], $locale);
            $this->assertStringContainsString('Directora Territorial Catalunya i Balears', $data['privacy.s1_dpo_value'], $locale);
            $this->assertStringContainsString('sandra.gobeaux@grupodata.es', $data['privacy.s1_dpo_value'], $locale);
            $this->assertStringNotContainsString('[POR ESPECIFICAR]', $data['privacy.s1_dpo_value'], $locale);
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
