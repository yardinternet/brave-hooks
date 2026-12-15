<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Yard\Hook\Action;

class ExternalScripts
{
	#[Action('wp_footer')]
	public function addSiteimprove(): void
	{
		if (! $this->shouldLoad('siteimprove')) {
			return;
		}

		$id = $this->id('siteimprove');

		$src = sprintf('https://siteimproveanalytics.com/js/siteanalyze_%s.js', rawurlencode($id));

		$this->printScript('siteimprove', $src);
	}

	#[Action('wp_footer')]
	public function addClarity(): void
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
		$this->printScript('clarity', $src);
	}

	#[Action('wp_footer')]
	public function addSilktide(): void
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
		$this->printScript('silktide', $src);
	}

	#[Action('wp_footer')]
	public function addMonsido(): void
	{
		if (! $this->shouldLoad('monsido')) {
			return;
		}

		$id = $this->id('monsido');

		$src = 'https://app-script.monsido.com/v2/monsido-script.js';
		$config = wp_json_encode([
			'token' => $id,
			'statistics' => [
				'enabled' => true,
				'cookieLessTracking' => true,
				'documentTracking' => [
					'enabled' => true,
					'documentCls' => 'monsido_download',
					'documentIgnoreCls' => 'monsido_ignore_download',
					'documentExt' => ['.docx', '.pdf'],
				],
			],
		]);
		$snippet = <<<JS
			window._monsido = window._monsido || {$config};
		JS;

		wp_print_inline_script_tag($snippet);
		$this->printScript('monsido', $src);
	}

	#[Action('wp_footer')]
	public function addGtag(): void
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
		$this->printScript('gtm', $src);
	}

	#[Action('wp_footer')]
	public function addTagManager(): void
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
		$this->printScript('tagmanager', $src);
	}

	#[Action('wp_footer')]
	public function addMatomo(): void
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
		$this->printScript('matomo', $src);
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

	#[Action('wp_footer')]
	public function addHotjar(): void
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
		$this->printScript('hotjar', $src);
	}

	#[Action('wp_footer')]
	public function addMetaPixel(): void
	{
		if (! $this->shouldLoad('meta-pixel')) {
			return;
		}

		$id = $this->id('meta-pixel');

		$src = 'https://connect.facebook.net/en_US/fbevents.js';
		$id = wp_json_encode($id);
		// The vendor snippet also injects fbevents.js itself; that part is left to printScript().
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
		$this->printScript('meta-pixel', $src, CookieYes::ADVERTISEMENT_CATEGORY);
	}

	#[Action('wp_footer')]
	public function addLinkedIn(): void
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
		$this->printScript('linkedin', $src, CookieYes::ADVERTISEMENT_CATEGORY);
	}

	private function shouldLoad(string $name): bool
	{
		return config("external-scripts.{$name}.enabled", false) && '' !== $this->id($name);
	}

	private function id(string $name): string
	{
		$id = config("external-scripts.{$name}.id");

		return is_string($id) || is_int($id) ? (string) $id : '';
	}

	private function printScript(string $name, string $src, string $defaultCategory = CookieYes::ANALYTICS_CATEGORY): void
	{
		$category = config("external-scripts.{$name}.category", $defaultCategory);

		wp_print_script_tag([
			'src' => $src,
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::CATEGORY_PREFIX . (is_string($category) ? $category : ''),
		]);
	}
}
