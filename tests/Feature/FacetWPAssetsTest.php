<?php

declare(strict_types=1);

use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelPackageTools\Package;
use Yard\Brave\Hooks\FacetWP;
use Yard\Brave\Hooks\HookServiceProvider;

beforeEach(function () {
	WP_Mock::setUp();
});

afterEach(function () {
	WP_Mock::tearDown();
	Route::clearResolvedInstances();
});

it('replaces the unpkg marker clusterer and keeps the script order', function () {
	$assets = (new FacetWP())->selfHostMarkerClusterer([
		'oms' => ['https://example.com/oms.min.js', '2.0'],
		'markerclusterer' => ['https://unpkg.com/@googlemaps/markerclusterer/dist/index.min.js', '2.0'],
		'facetwp-map' => ['https://example.com/map.js', '2.0'],
	]);

	expect($assets['markerclusterer'])->toBe('/yard/brave-hooks/assets/markerclusterer/js?ver=2.6.2')
		->and(array_keys($assets))->toBe(['oms', 'markerclusterer', 'facetwp-map']);
});

it('serves the marker clusterer on the replaced url', function () {
	$router = new Router(new Dispatcher());
	Route::swap($router);
	require dirname(__DIR__, 2) . '/routes/web.php';

	$url = (new FacetWP())->selfHostMarkerClusterer(['markerclusterer' => 'https://unpkg.com/'])['markerclusterer'];
	$response = $router->getRoutes()->match(Request::create($url))->getAction('uses')();

	expect($response->headers->get('Content-Type'))->toBe('application/javascript')
		->and(hash_file('sha256', $response->getFile()->getPathname()))->toBe('e4261b900608bf4918c6f613041d40150cf86a302a96667f81421716d69682ff');
});

it('registers the package routes', function () {
	$package = new Package();
	(new HookServiceProvider(null))->configurePackage($package);

	expect($package->routeFileNames)->toBe(['web']);
});

it('leaves other assets alone', function (array $assets) {
	expect((new FacetWP())->selfHostMarkerClusterer($assets))->toBe($assets);
})->with([
	'no map' => [['front.js' => ['https://example.com/front.min.js', '4.5']]],
	'bundled clusterer' => [['markerclusterer' => ['https://example.com/facetwp-map-facet/markerclusterer.js', '1.2']]],
	'string asset' => [['markerclusterer' => 'https://example.com/markerclusterer.js']],
]);

it('prints scripts with WordPress, so they get a nonce', function (string $url, bool $isScript) {
	WP_Mock::userFunction('wp_parse_url')->andReturnUsing('parse_url');
	WP_Mock::userFunction('wp_get_script_tag')->andReturnUsing(fn (array $attributes) => '<script nonce src="' . $attributes['src'] . '"></script>');

	expect((new FacetWP())->filterAssetHtml('original', $url))->toBe($isScript ? '<script nonce src="' . $url . '"></script>' : 'original');
})->with([
	['https://example.com/front.min.js?ver=4.5', true],
	['/yard/brave-hooks/assets/markerclusterer/js?ver=2.6.2', true],
	['//maps.googleapis.com/maps/api/js?libraries=places', true],
	['https://example.com/front.css?ver=4.5', false],
]);
