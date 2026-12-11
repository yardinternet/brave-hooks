<?php

declare(strict_types=1);

use Yard\Brave\Hooks\ExternalScripts;

const CONSENT_ANALYTICS = 'script.setAttribute("data-cookieyes", "cookieyes-analytics")';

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

	ob_start();
	(new ExternalScripts())->printScripts();

	return (string) ob_get_clean();
}
