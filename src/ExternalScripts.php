<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use CookieYes\Lite\Admin\Modules\Cookies\Includes\Category_Controller;
use Yard\Hook\Action;

class ExternalScripts
{
	public const COOKIEYES_DATA_ATTRIBUTE = 'data-cookieyes';
	public const COOKIEYES_CATEGORY_PREFIX = 'cookieyes-';
	public const COOKIEYES_NECESSARY_CATEGORY = 'necessary';
	public const COOKIEYES_FUNCTIONAL_CATEGORY = 'functional';
	public const COOKIEYES_ANALYTICS_CATEGORY = 'analytics';
	public const COOKIEYES_PERFORMANCE_CATEGORY = 'performance';
	public const COOKIEYES_ADVERTISEMENT_CATEGORY = 'advertisement';

	private const MONSIDO_STATISTICS = [
		'enabled' => true,
		'cookieLessTracking' => true,
		'documentTracking' => [
			'enabled' => true,
			'documentCls' => 'monsido_download',
			'documentIgnoreCls' => 'monsido_ignore_download',
			'documentExt' => ['.docx', '.pdf'],
		],
	];

	/** @var string[]|null */
	private ?array $cookieYesCategories = null;

	#[Action('wp_footer')]
	public function printScripts(): void
	{
		$this->printSiteimprove();
		$this->printClarity();
		$this->printSilktide();
		$this->printMonsido();
		$this->printGtag();
		$this->printTagManager();
		$this->printMatomo();
		$this->printHotjar();
		$this->printMetaPixel();
		$this->printLinkedIn();
	}

	private function printSiteimprove(): void
	{
		if (! $this->shouldLoad('siteimprove')) {
			return;
		}

		$id = $this->id('siteimprove');

		$src = sprintf('https://siteimproveanalytics.com/js/siteanalyze_%s.js', rawurlencode($id));

		$this->printConsentScript('siteimprove', $src);
	}

	private function printClarity(): void
	{
		if (! $this->shouldLoad('clarity')) {
			return;
		}

		$id = $this->id('clarity');

		$src = 'https://www.clarity.ms/tag/' . rawurlencode($id);
		$snippet = <<<'JS'
			window.clarity=window.clarity||function(){(window.clarity.q=window.clarity.q||[]).push(arguments)};
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printConsentScript('clarity', $src);
	}

	private function printSilktide(): void
	{
		if (! $this->shouldLoad('silktide')) {
			return;
		}

		$id = $this->id('silktide');

		$src = sprintf('https://analytics.silktide.com/%s.js', rawurlencode($id));
		$snippet = <<<'JS'
			(function (s,i,l,k,y) {
				s[i] = s[i] || y;
				s[l] = s[l] || [];
				s[k] = function(e, p) { p = p || {}; p.event = e; s[l].push(p); };
				s[k]('page_load');
			})(window, 'stConfig', 'stEvents', 'silktide', {});
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printConsentScript('silktide', $src);
	}

	private function printMonsido(): void
	{
		if (! $this->shouldLoad('monsido')) {
			return;
		}

		$id = $this->id('monsido');

		$src = 'https://app-script.monsido.com/v2/monsido-script.js';
		$config = wp_json_encode(['token' => $id, 'statistics' => self::MONSIDO_STATISTICS]);
		$snippet = <<<JS
			window._monsido = window._monsido || {$config};
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printConsentScript('monsido', $src);
	}

	private function printGtag(): void
	{
		if (! $this->shouldLoad('gtm')) {
			return;
		}

		$id = $this->id('gtm');

		$src = add_query_arg(['id' => rawurlencode($id)], 'https://www.googletagmanager.com/gtag/js');
		$id = wp_json_encode($id);
		$snippet = <<<JS
			window.dataLayer = window.dataLayer || [];
			function gtag() { dataLayer.push(arguments); }
			gtag('js', new Date());
			gtag('config', {$id});
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printConsentScript('gtm', $src);
	}

	private function printTagManager(): void
	{
		if (! $this->shouldLoad('tagmanager')) {
			return;
		}

		$id = $this->id('tagmanager');

		$src = add_query_arg(['id' => rawurlencode($id)], 'https://www.googletagmanager.com/gtm.js');
		$snippet = <<<'JS'
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printConsentScript('tagmanager', $src);
	}

	private function printMatomo(): void
	{
		if (! $this->shouldLoad('matomo')) {
			return;
		}

		$url = $this->matomoUrl();
		if (null === $url) {
			return;
		}

		$id = $this->id('matomo');

		$src = $url . 'matomo.js';
		$trackerUrl = wp_json_encode($url . 'matomo.php');
		$id = wp_json_encode($id);
		$snippet = <<<JS
			var _paq = window._paq = window._paq || [];
			_paq.push(['trackPageView']);
			_paq.push(['enableLinkTracking']);
			_paq.push(['setTrackerUrl', {$trackerUrl}]);
			_paq.push(['setSiteId', {$id}]);
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printConsentScript('matomo', $src);
	}

	private function matomoUrl(): ?string
	{
		$url = config('external-scripts.matomo.url');
		$parts = is_string($url) && filter_var($url, FILTER_VALIDATE_URL) ? parse_url($url) : false;
		if (! is_array($parts) || 'https' !== ($parts['scheme'] ?? null) || ! isset($parts['host'])) {
			return null;
		}

		$port = isset($parts['port']) ? ':' . $parts['port'] : '';

		return 'https://' . $parts['host'] . $port . rtrim($parts['path'] ?? '', '/') . '/';
	}

	private function printHotjar(): void
	{
		if (! $this->shouldLoad('hotjar')) {
			return;
		}

		$id = $this->id('hotjar');

		$src = sprintf('https://static.hotjar.com/c/hotjar-%s.js?sv=6', rawurlencode($id));
		$id = wp_json_encode($id);
		$snippet = <<<JS
			window.hj = window.hj || function () { (hj.q = hj.q || []).push(arguments); };
			window._hjSettings = {hjid: {$id}, hjsv: 6};
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printConsentScript('hotjar', $src);
	}

	private function printMetaPixel(): void
	{
		if (! $this->shouldLoad('meta-pixel')) {
			return;
		}

		$id = $this->id('meta-pixel');

		$src = 'https://connect.facebook.net/en_US/fbevents.js';
		$id = wp_json_encode($id);
		// The vendor snippet also injects fbevents.js itself; that part is left to the consent loader.
		$snippet = <<<JS
			if (! window.fbq) {
				const fbq = window.fbq = function () {
					fbq.callMethod ? fbq.callMethod.apply(fbq, arguments) : fbq.queue.push(arguments);
				};
				window._fbq = window._fbq || fbq;
				fbq.push = fbq;
				fbq.loaded = true;
				fbq.version = '2.0';
				fbq.queue = [];
			}
			fbq('init', {$id});
			fbq('track', 'PageView');
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printConsentScript('meta-pixel', $src, self::COOKIEYES_ADVERTISEMENT_CATEGORY);
	}

	private function printLinkedIn(): void
	{
		if (! $this->shouldLoad('linkedin')) {
			return;
		}

		$id = $this->id('linkedin');

		$src = 'https://snap.licdn.com/li.lms-analytics/insight.min.js';
		$id = wp_json_encode($id);
		$snippet = <<<JS
			window._linkedin_partner_id = {$id};
			window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
			window._linkedin_data_partner_ids.push(window._linkedin_partner_id);
			if (! window.lintrk) {
				window.lintrk = function (a, b) { window.lintrk.q.push([a, b]); };
				window.lintrk.q = [];
			}
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printConsentScript('linkedin', $src, self::COOKIEYES_ADVERTISEMENT_CATEGORY);
	}

	private function shouldLoad(string $name): bool
	{
		return $this->isEnabled($name) && $this->isOnAllowedEnvironment($name) && '' !== $this->id($name);
	}

	private function isEnabled(string $name): bool
	{
		return (bool) config("external-scripts.{$name}.enabled", false);
	}

	private function isOnAllowedEnvironment(string $name): bool
	{
		$environments = config("external-scripts.{$name}.environments");

		return null === $environments || in_array(wp_get_environment_type(), (array) $environments, true);
	}

	private function id(string $name): string
	{
		$id = config("external-scripts.{$name}.id");

		return is_string($id) || is_int($id) ? (string) $id : '';
	}

	/**
	 * @return string[]
	 */
	protected function cookieYesCategories(): array
	{
		if (! class_exists(Category_Controller::class)) {
			return [];
		}

		return $this->cookieYesCategories ??= array_column(Category_Controller::get_instance()->get_items(), 'slug');
	}

	// A loader instead of a src tag: CookieYes enables a text/plain tag only on the page where consent is given, not on later page views.
	private function printConsentScript(string $name, string $src, string $default = self::COOKIEYES_ANALYTICS_CATEGORY): void
	{
		$category = config("external-scripts.{$name}.category", $default);
		$category = is_string($category) ? $category : '';
		if (! in_array($category, $this->cookieYesCategories(), true)) {
			wp_print_inline_script_tag(sprintf(
				'console.warn(%s);',
				wp_json_encode(sprintf('[brave-hooks] %s niet geladen: categorie "%s" bestaat niet in CookieYes', $name, $category))
			));

			return;
		}

		$loader = <<<'JS'
			{
				const script = document.createElement('script');
				script.setAttribute(%s, %s);
				script.async = true;
				script.nonce = document.currentScript.nonce;
				script.src = %s;
				document.head.appendChild(script);
			}
		JS;

		wp_print_inline_script_tag(sprintf(
			$loader,
			wp_json_encode(self::COOKIEYES_DATA_ATTRIBUTE),
			wp_json_encode(self::COOKIEYES_CATEGORY_PREFIX . $category),
			wp_json_encode($src)
		));
	}
}
