<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Illuminate\Http\Request;
use SearchWP\Highlighter;
use Yard\Hook\Action;
use Yard\Hook\Filter;

#[Plugin('facetwp/index.php')]
class FacetWP
{
	/** Version of public/markerclusterer.min.js (npm: @googlemaps/markerclusterer, dist/index.min.js). Update both together, browsers cache the file for a year. */
	private const MARKER_CLUSTERER_VERSION = '2.6.2';

	#[Filter('facetwp_is_main_query')]
	public function isMainQuery(): bool
	{
		return false;
	}

	#[Filter('facetwp_load_a11y')]
	public function loadA11y(): bool
	{
		return true;
	}

	/**
	 * @param array<string, mixed> $output
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('facetwp_render_output')]
	public function setHighlightSearchTerm(array $output): array
	{
		if (! class_exists('\SearchWP\Highlighter') || empty($_GET['_zoeken'])) {
			return $output;
		}

		$highlighter = new Highlighter();
		$needle = sanitize_text_field($_GET['_zoeken']);

		if (! empty($needle) && isset($output['template']) && is_string($output['template'])) {
			$output['template'] = $this->highlightTemplateText($output['template'], $highlighter, $needle);
		}

		return $output;
	}

	// Only highlight the text nodes, not the HTML tags or entities
	private function highlightTemplateText(string $template, Highlighter $highlighter, string $needle): string
	{
		// Example: "This is a <strong>test</strong> string." => ["This is a ", "<strong>", "test", "</strong>", " string."]
		$parts = preg_split('/(<[^>]+>|&#?\w+;)/', $template, -1, PREG_SPLIT_DELIM_CAPTURE);

		if (! is_array($parts)) {
			return $template;
		}

		foreach ($parts as $index => $part) {
			// Odd parts are the captured tags and entities
			if ('' === trim($part) || 1 === $index % 2) {
				continue;
			}

			$parts[$index] = $highlighter->apply($part, $needle);
		}

		return implode('', $parts);
	}

	/**
	 * @param array<int, mixed> $facets
	 *
	 * @return array<int, mixed>
	 */
	#[Filter('facetwp_facets')]
	public function addFacets(array $facets): array
	{
		$config = config_array('facetwp.facets');

		return [...$facets, ...$config];
	}

	/**
	 * @param array<int, mixed> $templates
	 *
	 * @return array<int, mixed>
	 */
	#[Filter('facetwp_templates')]
	public function addTemplates(array $templates): array
	{
		$config = config_array('facetwp.templates');

		return [...$templates, ...$config];
	}

	#[Action('template_redirect')]
	public function handleRedirect(): void
	{
		if (! is_search()) {
			return;
		}

		$request = Request::capture();
		if (((null !== $request->get('s'))) && (null === ($request->get($this->searchParameter())))) {
			$url = $request->url() . '/?' . http_build_query(
				array_merge(
					$request->all(),
					[
						$this->searchParameter() => $request->get('s'),
						's' => $request->get('s'),
					]
				)
			);
			wp_redirect($url);
			exit;
		}
	}

	private function searchParameter(): string
	{
		return $this->searchPrefix() . 'zoeken';
	}

	private function searchPrefix(): string
	{
		$settings = json_decode(get_option('facetwp_settings', ''), true);

		return $settings['settings']['prefix'] ?? '';
	}

	#[Filter('facetwp_gmaps_api_key')]
	public function setGoogleMapsApiKey(): string
	{
		return env('GOOGLE_MAPS_API_KEY', '');
	}

	/**
	 * @param array<string, mixed> $options
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('facetwp_proximity_autocomplete_options')]
	public function setProximityAutocompleteOptions(array $options): array
	{
		$options['region'] = 'nl';

		return $options;
	}

	#[Filter('gettext_fwp-front')]
	public function translatePagerLabels(string $translation, string $text): string
	{
		return match ($text) {
			'Go to page' => 'Ga naar pagina',
			'Go to next page' => 'Ga naar de volgende pagina',
			'Go to previous page' => 'Ga naar de vorige pagina',
			default => $translation,
		};
	}

	/**
	 * A11y: Change pager wrapper from <div> to <ul>
	 *
	 * @param array<string, mixed> $params
	 */
	#[Filter('facetwp_facet_html')]
	public function changePagerWrapperTag(string $html, array $params): string
	{
		if (isset($params['facet']['type']) && 'pager' === $params['facet']['type'] && 'numbers' === $params['facet']['pager_type']) {
			$html = str_replace('<div class="facetwp-pager"', '<nav aria-label="Paginering"><ul class="facetwp-pager list-none pl-0 mb-0"', $html);
			$html = str_replace('</div>', '</ul></nav>', $html);
		}

		return $html;
	}

	/**
	 * A11y: Change the pager links
	 *
	 * @param array<string, mixed> $params
	 */
	#[Filter('facetwp_facet_pager_link')]
	public function changePagerLinks(string $html, array $params): string
	{
		// Wrap links with <li>
		$html = str_replace(['<a', '/a>'], ['<li><a', '/a></li>'], $html);

		// Modify dots to be non-interactive <span>
		if ('dots' === $params['extra_class']) {
			$html = str_replace('facetwp-page ', 'facetwp-page-', $html); // Disable facetwp_load_a11y changes
			$html = str_replace(['<a', '/a>'], ['<span aria-hidden="true"', '/span>'], $html);
		}

		return $html;
	}

	#[Action('facetwp_scripts')]
	public function addCollapseButtonHtml(): void
	{
		$plusPath = 'M7.5 16h25M20 3.5v25';
		$minPath = 'M7.5 16h25';
		FWP()->display->json['expand'] = '<button class="facetwp-button-collapse-expand" aria-expanded="false">' . $this->collapseIcon($plusPath) . '<span class="sr-only">Klap uit</span></button>';
		FWP()->display->json['collapse'] = '<button class="facetwp-button-collapse-collapse" aria-expanded="true">' . $this->collapseIcon($minPath) . '<span class="sr-only">Klap in</span></button>';
	}

	private function collapseIcon(string $path): string
	{
		return '<svg viewBox="0 0 40 32" width="1.25em" height="1em" style="display:inline-block;vertical-align:-.125em" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="' . $path . '"/></svg>';
	}

	/**
	 * A11y: name slider handles after the facet, e.g. "Minimum Prijs" instead of "lower".
	 *
	 * @param array<string, mixed> $output
	 *
	 * @return array<string, mixed>
	 *
	 * @since 3.6.0
	 */
	#[Filter('facetwp_render_output')]
	public function nameSliderHandles(array $output): array
	{
		if (! is_array($output['settings'] ?? null)) {
			return $output;
		}

		foreach ($output['settings'] as $name => $settings) {
			if (! is_array($settings) || ! isset($settings['handle_attributes'])) {
				continue;
			}

			$label = $output['settings']['labels'][$name] ?? '';

			$output['settings'][$name]['handle_attributes'] = [
				['aria-label' => trim('Minimum ' . $label)],
				['aria-label' => trim('Maximum ' . $label)],
			];
		}

		return $output;
	}

	/**
	 * FacetWP loads the latest marker clusterer from unpkg.com as a blocking script, without cookie consent.
	 * If unpkg hangs, all facets on the page wait for it, so serve a fixed version from this package.
	 * Check the clusters on a map after a FacetWP update.
	 *
	 * @param array<string, mixed> $assets
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('facetwp_assets')]
	public function selfHostMarkerClusterer(array $assets): array
	{
		$url = ((array) ($assets['markerclusterer'] ?? []))[0] ?? '';

		if (is_string($url) && str_starts_with($url, 'https://unpkg.com/')) {
			$assets['markerclusterer'] = '/yard/brave-hooks/assets/markerclusterer/js?ver=' . self::MARKER_CLUSTERER_VERSION;
		}

		return $assets;
	}

	#[Filter('facetwp_asset_html')]
	public function filterAssetHtml(string $html, string $url): string
	{
		if (! preg_match('#[./]js$#', wp_parse_url($url, PHP_URL_PATH) ?: '')) {
			return $html;
		}

		return wp_get_script_tag(['src' => $url]);
	}

	/** @see https://facetwp.com/how-to-pass-authentication-data-through-rest-api-requests/ */
	#[Action('facetwp_scripts', 100)]
	public function addNonceToRefresh(): void
	{
		$script = <<<JS
		document.addEventListener('facetwp-loaded', function() {
			if (! FWP.loaded) {
			FWP.hooks.addFilter('facetwp/ajax_settings', function(settings) {
				settings.headers = { 'X-WP-Nonce': FWP_JSON.nonce };
				return settings;
			});
			}
		});
		JS;
		wp_print_inline_script_tag($script);
	}

	/**
	 * On page load FacetWP escapes the search label twice ("a &amp; b"), so use the input's value.
	 */
	#[Action('facetwp_scripts')]
	public function decodeSearchSelection(): void
	{
		$script = <<<JS
		FWP.hooks.addFilter('facetwp/selections/search', function(label, params) {
			return params.el.find('.facetwp-search').val();
		});
		JS;
		wp_print_inline_script_tag($script);
	}
}
