<?php

declare(strict_types=1);

use Yard\Brave\Hooks\ExternalScripts;
use Yard\Hook\Action;

const CONSENT_ANALYTICS = 'data-cookieyes="cookieyes-analytics"';

beforeEach(function () {
	WP_Mock::setUp();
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
		->toContain(' src="https://www.googletagmanager.com/gtag/js?id=G-ABC123"');
});

it('loads monsido behind analytics consent', function () {
	mockExternalScriptsConfig(['monsido.enabled' => true, 'monsido.id' => 'token']);

	expect(externalScriptsOutput())
		->toContain('window._monsido = window._monsido || {"token":"token"')
		->toContain(CONSENT_ANALYTICS)
		->toContain(' src="https://app-script.monsido.com/v2/monsido-script.js"');
});

it('loads a script behind the category it lists', function () {
	mockExternalScriptsConfig(['clarity.enabled' => true, 'clarity.id' => 'abc', 'clarity.category' => 'performance']);

	expect(externalScriptsOutput())->toContain('data-cookieyes="cookieyes-performance"');
});

it('loads tag manager behind analytics consent', function () {
	mockExternalScriptsConfig(['tagmanager.enabled' => true, 'tagmanager.id' => 'GTM-ABC123']);

	expect(externalScriptsOutput())
		->toContain("window.dataLayer.push({'gtm.start'")
		->toContain(CONSENT_ANALYTICS)
		->toContain(' src="https://www.googletagmanager.com/gtm.js?id=GTM-ABC123"');
});

it('loads matomo behind analytics consent', function () {
	mockExternalScriptsConfig(['matomo.enabled' => true, 'matomo.id' => '7', 'matomo.url' => 'https://example.matomo.cloud']);

	expect(externalScriptsOutput())
		->toContain('_paq.push([\'setTrackerUrl\', "https:\/\/example.matomo.cloud\/matomo.php"]);')
		->toContain('_paq.push([\'setSiteId\', "7"]);')
		->toContain(CONSENT_ANALYTICS)
		->toContain(' src="https://example.matomo.cloud/matomo.js"');
});

it('drops query and fragment from the matomo url', function () {
	mockExternalScriptsConfig(['matomo.enabled' => true, 'matomo.id' => '7', 'matomo.url' => 'https://stats.example.nl:8443/matomo/?a=1#dashboard']);

	expect(externalScriptsOutput())
		->toContain('"https:\/\/stats.example.nl:8443\/matomo\/matomo.php"')
		->toContain(' src="https://stats.example.nl:8443/matomo/matomo.js"');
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
		->toContain(' src="https://static.hotjar.com/c/hotjar-123456.js?sv=6"');
});

it('loads meta pixel behind advertisement consent', function () {
	mockExternalScriptsConfig(['meta-pixel.enabled' => true, 'meta-pixel.id' => '1234567890']);

	expect(externalScriptsOutput())
		->toContain('fbq(\'init\', "1234567890");')
		->toContain('data-cookieyes="cookieyes-advertisement"')
		->toContain(' src="https://connect.facebook.net/en_US/fbevents.js"');
});

it('loads linkedin behind advertisement consent', function () {
	mockExternalScriptsConfig(['linkedin.enabled' => true, 'linkedin.id' => '654321']);

	expect(externalScriptsOutput())
		->toContain('window._linkedin_partner_id = "654321";')
		->toContain('window.lintrk.q = [];')
		->toContain('data-cookieyes="cookieyes-advertisement"')
		->toContain(' src="https://snap.licdn.com/li.lms-analytics/insight.min.js"');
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

function externalScriptsOutput(): string
{
	WP_Mock::userFunction('wp_json_encode', ['return' => fn (mixed $data) => json_encode($data)]);
	WP_Mock::userFunction('add_query_arg', ['return' => fn (array $args, string $url) => $url . '?' . http_build_query($args)]);
	WP_Mock::userFunction('wp_print_inline_script_tag', ['return' => function (string $script) {
		echo "<script>{$script}</script>";
	}]);
	WP_Mock::userFunction('wp_print_script_tag', ['return' => function (array $attrs) {
		echo sprintf('<script src="%s" data-cookieyes="%s"></script>', $attrs['src'], $attrs['data-cookieyes']);
	}]);

	ob_start();
	$scripts = new ExternalScripts();
	foreach ((new ReflectionClass($scripts))->getMethods() as $method) {
		if ($method->getAttributes(Action::class)) {
			$method->invoke($scripts);
		}
	}

	return (string) ob_get_clean();
}
