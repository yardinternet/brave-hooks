<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Yard\Hook\Action;

class ExternalScripts
{
	public const COOKIEYES_DATA_ATTRIBUTE = 'data-cookieyes';
	public const COOKIEYES_CATEGORY_PREFIX = 'cookieyes-';
	public const COOKIEYES_ANALYTICS_CATEGORY = 'analytics';
	public const COOKIEYES_ADVERTISEMENT_CATEGORY = 'advertisement';
	public const COOKIEYES_CATEGORIES = [
		self::COOKIEYES_ANALYTICS_CATEGORY,
		self::COOKIEYES_ADVERTISEMENT_CATEGORY,
		'functional',
		'performance',
	];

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
		$id = $this->id('siteimprove');
		if (null === $id) {
			return;
		}

		$this->printConsentScript(
			sprintf('https://siteimproveanalytics.com/js/siteanalyze_%s.js', rawurlencode($id)),
			$this->category('siteimprove')
		);
	}

	private function printClarity(): void
	{
		$id = $this->id('clarity');
		if (null === $id) {
			return;
		}

		wp_print_inline_script_tag('window.clarity=window.clarity||function(){(window.clarity.q=window.clarity.q||[]).push(arguments)};');
		$this->printConsentScript('https://www.clarity.ms/tag/' . rawurlencode($id), $this->category('clarity'));
	}

	private function printSilktide(): void
	{
		$id = $this->id('silktide');
		if (null === $id) {
			return;
		}

		$this->printConsentScript(
			sprintf('https://analytics.silktide.com/%s.js', rawurlencode($id)),
			$this->category('silktide')
		);
		wp_print_inline_script_tag(
			<<<'JS'
			(function (s,i,l,k,y) {
				s[i] = s[i] || y;
				s[l] = s[l] || [];
				s[k] = function(e, p) { p = p || {}; p.event = e; s[l].push(p); };
				s[k]('page_load');
			})(window, 'stConfig', 'stEvents', 'silktide', {});
			JS
		);
	}

	private function printMonsido(): void
	{
		$id = $this->id('monsido');
		if (null === $id) {
			return;
		}

		$monsidoConfig = ['token' => $id, 'statistics' => self::MONSIDO_STATISTICS];

		wp_print_inline_script_tag(sprintf('window._monsido = window._monsido || %s;', wp_json_encode($monsidoConfig)));
		$this->printConsentScript('https://app-script.monsido.com/v2/monsido-script.js', $this->category('monsido'));
	}

	private function printGtag(): void
	{
		$id = $this->id('gtm');
		if (null === $id) {
			return;
		}

		$dataLayer = <<<'JS'
			window.dataLayer = window.dataLayer || [];
			function gtag() { dataLayer.push(arguments); }
			gtag('js', new Date());
			gtag('config', %s);
			JS;

		wp_print_inline_script_tag(sprintf($dataLayer, wp_json_encode($id)));
		$this->printConsentScript(
			add_query_arg(['id' => rawurlencode($id)], 'https://www.googletagmanager.com/gtag/js'),
			$this->category('gtm')
		);
	}

	private function printTagManager(): void
	{
		$id = $this->id('tagmanager');
		if (null === $id) {
			return;
		}

		wp_print_inline_script_tag("window.dataLayer = window.dataLayer || [];\nwindow.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});");
		$this->printConsentScript(
			add_query_arg(['id' => rawurlencode($id)], 'https://www.googletagmanager.com/gtm.js'),
			$this->category('tagmanager')
		);
	}

	private function printMatomo(): void
	{
		$id = $this->id('matomo');
		$url = $this->matomoUrl();
		if (null === $id || null === $url) {
			return;
		}

		$tracker = <<<'JS'
			var _paq = window._paq = window._paq || [];
			_paq.push(['trackPageView']);
			_paq.push(['enableLinkTracking']);
			_paq.push(['setTrackerUrl', %s]);
			_paq.push(['setSiteId', %s]);
			JS;

		wp_print_inline_script_tag(sprintf($tracker, wp_json_encode($url . 'matomo.php'), wp_json_encode($id)));
		$this->printConsentScript($url . 'matomo.js', $this->category('matomo'));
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
		$id = $this->id('hotjar');
		if (null === $id) {
			return;
		}

		$settings = <<<'JS'
			window.hj = window.hj || function () { (hj.q = hj.q || []).push(arguments); };
			window._hjSettings = {hjid: %s, hjsv: 6};
			JS;

		wp_print_inline_script_tag(sprintf($settings, wp_json_encode($id)));
		$this->printConsentScript(
			sprintf('https://static.hotjar.com/c/hotjar-%s.js?sv=6', rawurlencode($id)),
			$this->category('hotjar')
		);
	}

	private function printMetaPixel(): void
	{
		$id = $this->id('meta-pixel');
		if (null === $id) {
			return;
		}

		// The vendor snippet also injects fbevents.js itself; that part is left to the consent loader.
		$queue = <<<'JS'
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
			fbq('init', %s);
			fbq('track', 'PageView');
			JS;

		wp_print_inline_script_tag(sprintf($queue, wp_json_encode($id)));
		$this->printConsentScript(
			'https://connect.facebook.net/en_US/fbevents.js',
			$this->category('meta-pixel', self::COOKIEYES_ADVERTISEMENT_CATEGORY)
		);
	}

	private function printLinkedIn(): void
	{
		$id = $this->id('linkedin');
		if (null === $id) {
			return;
		}

		$partner = <<<'JS'
			window._linkedin_partner_id = %s;
			window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
			window._linkedin_data_partner_ids.push(window._linkedin_partner_id);
			if (! window.lintrk) {
				window.lintrk = function (a, b) { window.lintrk.q.push([a, b]); };
				window.lintrk.q = [];
			}
			JS;

		wp_print_inline_script_tag(sprintf($partner, wp_json_encode($id)));
		$this->printConsentScript(
			'https://snap.licdn.com/li.lms-analytics/insight.min.js',
			$this->category('linkedin', self::COOKIEYES_ADVERTISEMENT_CATEGORY)
		);
	}

	private function id(string $name): ?string
	{
		if (! config("external-scripts.{$name}.enabled", false)) {
			return null;
		}

		$environments = config("external-scripts.{$name}.environments");
		if (null !== $environments && ! in_array(wp_get_environment_type(), (array) $environments, true)) {
			return null;
		}

		$id = config("external-scripts.{$name}.id");
		if (! is_string($id) && ! is_int($id)) {
			return null;
		}

		return '' !== (string) $id ? (string) $id : null;
	}

	private function category(string $name, string $default = self::COOKIEYES_ANALYTICS_CATEGORY): string
	{
		$category = config("external-scripts.{$name}.category");

		return in_array($category, self::COOKIEYES_CATEGORIES, true) ? $category : $default;
	}

	// A loader instead of a src tag: CookieYes enables a text/plain tag only on the page where consent is given, not on later page views.
	private function printConsentScript(string $src, string $category): void
	{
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
