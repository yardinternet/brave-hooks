<?php

declare(strict_types=1);

use Yard\Brave\Hooks\ExternalScripts;

const CONSENT_ANALYTICS = 'script.setAttribute("data-cookieyes", "cookieyes-analytics")';

beforeEach(function () {
	WP_Mock::setUp();
	// WP_Mock keeps the first mock of a function per test, so the environment is read at call time.
	WP_Mock::userFunction('wp_get_environment_type', ['return' => fn () => $GLOBALS['externalScriptsEnvironment']]);
});

afterEach(function () {
	WP_Mock::tearDown();
});

it('prints nothing when disabled or without id', function () {
	mockExternalScriptsConfig([
		'siteimprove.enabled' => false,
		'siteimprove.id' => '123',
		'clarity.enabled' => true,
		'clarity.id' => '',
		'gtm.enabled' => true,
	]);

	expect(externalScriptsOutput())->toBe('');
});

it('accepts a numeric id', function () {
	mockExternalScriptsConfig(['siteimprove.enabled' => true, 'siteimprove.id' => 1234567]);

	expect(externalScriptsOutput())->toContain('siteanalyze_1234567.js');
});

it('loads gtag behind analytics consent', function () {
	mockExternalScriptsConfig(['gtm.enabled' => true, 'gtm.id' => 'G-ABC123']);

	expect(externalScriptsOutput())
		->toContain("gtag('config', \"G-ABC123\")")
		->toContain(CONSENT_ANALYTICS)
		->toContain('script.nonce = document.currentScript.nonce;')
		->toContain('script.src = "https:\/\/www.googletagmanager.com\/gtag\/js?id=G-ABC123"')
		->not->toContain(' src=');
});

it('loads monsido behind analytics consent', function () {
	mockExternalScriptsConfig(['monsido.enabled' => true, 'monsido.id' => 'token']);

	expect(externalScriptsOutput())
		->toContain('<script>window._monsido = window._monsido || {"token":"token"')
		->toContain(CONSENT_ANALYTICS)
		->toContain('script.src = "https:\/\/app-script.monsido.com\/v2\/monsido-script.js"');
});

it('prints on every environment by default', function () {
	mockExternalScriptsConfig(['clarity.enabled' => true, 'clarity.id' => 'abc']);

	expect(externalScriptsOutput('staging'))->toContain('clarity.ms');
	expect(externalScriptsOutput('production'))->toContain('clarity.ms');
});

it('prints only on the environments a script lists', function () {
	mockExternalScriptsConfig(['clarity.enabled' => true, 'clarity.id' => 'abc', 'clarity.environments' => ['production', 'staging']]);

	expect(externalScriptsOutput('staging'))->toContain('clarity.ms');
	expect(externalScriptsOutput('development'))->toBe('');
});

it('accepts a single environment as string', function () {
	mockExternalScriptsConfig(['clarity.enabled' => true, 'clarity.id' => 'abc', 'clarity.environments' => 'production']);

	expect(externalScriptsOutput('production'))->toContain('clarity.ms');
	expect(externalScriptsOutput('staging'))->toBe('');
});

it('loads a script behind the category it lists', function () {
	mockExternalScriptsConfig(['clarity.enabled' => true, 'clarity.id' => 'abc', 'clarity.category' => 'performance']);

	expect(externalScriptsOutput())->toContain('script.setAttribute("data-cookieyes", "cookieyes-performance")');
});

it('warns instead of loading a script whose category is not in cookieyes', function () {
	mockExternalScriptsConfig(['meta-pixel.enabled' => true, 'meta-pixel.id' => '123', 'clarity.enabled' => true, 'clarity.id' => 'abc', 'clarity.category' => 'marketing']);

	expect(externalScriptsOutput(categories: ['analytics']))
		->toContain('console.warn("[brave-hooks] clarity niet geladen: categorie \\"marketing\\" bestaat niet in CookieYes");')
		->toContain('console.warn("[brave-hooks] meta-pixel niet geladen: categorie \\"advertisement\\" bestaat niet in CookieYes");')
		->not->toContain('script.src');
});

it('loads tag manager behind analytics consent', function () {
	mockExternalScriptsConfig(['tagmanager.enabled' => true, 'tagmanager.id' => 'GTM-ABC123']);

	expect(externalScriptsOutput())
		->toContain("window.dataLayer.push({'gtm.start'")
		->toContain(CONSENT_ANALYTICS)
		->toContain('script.src = "https:\/\/www.googletagmanager.com\/gtm.js?id=GTM-ABC123"');
});

it('loads matomo behind analytics consent', function () {
	mockExternalScriptsConfig(['matomo.enabled' => true, 'matomo.id' => '7', 'matomo.url' => 'https://example.matomo.cloud']);

	expect(externalScriptsOutput())
		->toContain('_paq.push([\'setTrackerUrl\', "https:\/\/example.matomo.cloud\/matomo.php"]);')
		->toContain('_paq.push([\'setSiteId\', "7"]);')
		->toContain(CONSENT_ANALYTICS)
		->toContain('script.src = "https:\/\/example.matomo.cloud\/matomo.js"');
});

it('drops query and fragment from the matomo url', function () {
	mockExternalScriptsConfig(['matomo.enabled' => true, 'matomo.id' => '7', 'matomo.url' => 'https://stats.example.nl:8443/matomo/?a=1#dashboard']);

	expect(externalScriptsOutput())
		->toContain('"https:\/\/stats.example.nl:8443\/matomo\/matomo.php"')
		->toContain('script.src = "https:\/\/stats.example.nl:8443\/matomo\/matomo.js"');
});

it('skips matomo without an https url', function () {
	mockExternalScriptsConfig(['matomo.enabled' => true, 'matomo.id' => '7', 'matomo.url' => 'http://example.matomo.cloud/']);

	expect(externalScriptsOutput())->toBe('');
});

it('skips matomo without a url', function () {
	mockExternalScriptsConfig(['matomo.enabled' => true, 'matomo.id' => '7']);

	expect(externalScriptsOutput())->toBe('');
});

it('loads hotjar behind analytics consent', function () {
	mockExternalScriptsConfig(['hotjar.enabled' => true, 'hotjar.id' => '123456']);

	expect(externalScriptsOutput())
		->toContain('window._hjSettings = {hjid: "123456", hjsv: 6};')
		->toContain(CONSENT_ANALYTICS)
		->toContain('script.src = "https:\/\/static.hotjar.com\/c\/hotjar-123456.js?sv=6"');
});

it('loads meta pixel behind advertisement consent', function () {
	mockExternalScriptsConfig(['meta-pixel.enabled' => true, 'meta-pixel.id' => '1234567890']);

	expect(externalScriptsOutput())
		->toContain('fbq(\'init\', "1234567890");')
		->toContain('script.setAttribute("data-cookieyes", "cookieyes-advertisement")')
		->toContain('script.src = "https:\/\/connect.facebook.net\/en_US\/fbevents.js"');
});

it('loads linkedin behind advertisement consent', function () {
	mockExternalScriptsConfig(['linkedin.enabled' => true, 'linkedin.id' => '654321']);

	expect(externalScriptsOutput())
		->toContain('window._linkedin_partner_id = "654321";')
		->toContain('window.lintrk.q = [];')
		->toContain('script.setAttribute("data-cookieyes", "cookieyes-advertisement")')
		->toContain('script.src = "https:\/\/snap.licdn.com\/li.lms-analytics\/insight.min.js"');
});

/**
 * @param array<string, mixed> $items keys without the `external-scripts.` prefix
 */
function mockExternalScriptsConfig(array $items): void
{
	WP_Mock::userFunction('config', [
		'return' => fn (string $key, mixed $default = null) => $items[substr($key, strlen('external-scripts.'))] ?? $default,
	]);
}

/**
 * @param string[] $categories slugs of the CookieYes categories on the site
 */
function externalScriptsOutput(string $environment = 'production', array $categories = ['analytics', 'advertisement', 'functional', 'performance']): string
{
	$GLOBALS['externalScriptsEnvironment'] = $environment;
	WP_Mock::userFunction('wp_json_encode', ['return' => fn (mixed $data) => json_encode($data)]);
	WP_Mock::userFunction('add_query_arg', ['return' => fn (array $args, string $url) => $url . '?' . http_build_query($args)]);
	WP_Mock::userFunction('wp_print_inline_script_tag', ['return' => function (string $script) {
		echo "<script>{$script}</script>";
	}]);

	ob_start();
	(new class($categories) extends ExternalScripts {
		/**
		 * @param string[] $categories
		 */
		public function __construct(private array $categories)
		{
		}

		protected function cookieYesCategories(): array
		{
			return $this->categories;
		}
	})->printScripts();

	return (string) ob_get_clean();
}
