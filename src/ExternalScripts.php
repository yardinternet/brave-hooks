<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Yard\Hook\Action;

class ExternalScripts
{
	#[Action('wp_footer')]
	public function addSiteimprove(): void
	{
		if (! $this->enabled('siteimprove') || null === $id = $this->id('siteimprove')) {
			return;
		}

		wp_print_script_tag([
			'src' => sprintf('https://siteimproveanalytics.com/js/siteanalyze_%s.js', rawurlencode($id)),
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ANALYTICS_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addClarity(): void
	{
		if (! $this->enabled('clarity') || null === $id = $this->id('clarity')) {
			return;
		}

		$snippet = <<<'JS'
			window.clarity=window.clarity||function(){(window.clarity.q=window.clarity.q||[]).push(arguments)};
		JS;

		wp_print_inline_script_tag($snippet);
		wp_print_script_tag([
			'src' => 'https://www.clarity.ms/tag/' . rawurlencode($id),
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ANALYTICS_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addSilktide(): void
	{
		if (! $this->enabled('silktide') || null === $id = $this->id('silktide')) {
			return;
		}

		$snippet = <<<'JS'
			(function (s,i,l,k,y) {
				s[i] = s[i] || y;
				s[l] = s[l] || [];
				s[k] = function(e, p) { p = p || {}; p.event = e; s[l].push(p); };
				s[k]('page_load');
			})(window, 'stConfig', 'stEvents', 'silktide', {});
		JS;

		wp_print_inline_script_tag($snippet);
		wp_print_script_tag([
			'src' => sprintf('https://analytics.silktide.com/%s.js', rawurlencode($id)),
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ANALYTICS_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addMonsido(): void
	{
		if (! $this->enabled('monsido') || null === $id = $this->id('monsido')) {
			return;
		}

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
		wp_print_script_tag([
			'src' => $src,
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ANALYTICS_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addGtag(): void
	{
		if (! $this->enabled('gtm') || null === $id = $this->id('gtm')) {
			return;
		}

		$jsonId = wp_json_encode($id);
		$snippet = <<<JS
			window.dataLayer = window.dataLayer || [];
			function gtag() { dataLayer.push(arguments); }
			gtag('js', new Date());
			gtag('config', {$jsonId});
		JS;

		wp_print_inline_script_tag($snippet);
		wp_print_script_tag([
			'src' => add_query_arg(['id' => rawurlencode($id)], 'https://www.googletagmanager.com/gtag/js'),
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ANALYTICS_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addTagManager(): void
	{
		if (! $this->enabled('tagmanager') || null === $id = $this->id('tagmanager')) {
			return;
		}

		$snippet = <<<'JS'
			window.dataLayer = window.dataLayer || [];
			window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
		JS;

		wp_print_inline_script_tag($snippet);
		wp_print_script_tag([
			'src' => add_query_arg(['id' => rawurlencode($id)], 'https://www.googletagmanager.com/gtm.js'),
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ANALYTICS_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addMatomo(): void
	{
		if (! $this->enabled('matomo') || null === $id = $this->id('matomo')) {
			return;
		}

		if ('' === $url = sanitize_url(config('external-scripts.matomo.url'), ['https'])) {
			return;
		}

		$trackerUrl = wp_json_encode(trailingslashit($url) . 'matomo.php');
		$jsonId = wp_json_encode($id);
		$snippet = <<<JS
			var _paq = window._paq = window._paq || [];
			_paq.push(['trackPageView']);
			_paq.push(['enableLinkTracking']);
			_paq.push(['setTrackerUrl', {$trackerUrl}]);
			_paq.push(['setSiteId', {$jsonId}]);
		JS;

		wp_print_inline_script_tag($snippet);
		wp_print_script_tag([
			'src' => sprintf('https://cdn.matomo.cloud/%s/matomo.js', wp_parse_url($url, PHP_URL_HOST)),
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ANALYTICS_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addHotjar(): void
	{
		if (! $this->enabled('hotjar') || null === $id = $this->id('hotjar')) {
			return;
		}

		$jsonId = wp_json_encode($id);
		$snippet = <<<JS
			window.hj = window.hj || function () { (hj.q = hj.q || []).push(arguments); };
			window._hjSettings = {hjid: {$jsonId}, hjsv: 6};
		JS;

		wp_print_inline_script_tag($snippet);
		wp_print_script_tag([
			'src' => sprintf('https://static.hotjar.com/c/hotjar-%s.js?sv=6', rawurlencode($id)),
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ANALYTICS_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addMetaPixel(): void
	{
		if (! $this->enabled('meta-pixel') || null === $id = $this->id('meta-pixel')) {
			return;
		}

		$jsonId = wp_json_encode($id);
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
			fbq('init', {$jsonId});
			fbq('track', 'PageView');
		JS;

		wp_print_inline_script_tag($snippet);
		wp_print_script_tag([
			'src' => 'https://connect.facebook.net/en_US/fbevents.js',
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ADVERTISEMENT_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addLinkedIn(): void
	{
		if (! $this->enabled('linkedin') || null === $id = $this->id('linkedin')) {
			return;
		}

		$jsonId = wp_json_encode($id);
		$snippet = <<<JS
			window._linkedin_partner_id = {$jsonId};
			window._linkedin_data_partner_ids = window._linkedin_data_partner_ids || [];
			window._linkedin_data_partner_ids.push(window._linkedin_partner_id);
			if (! window.lintrk) {
				window.lintrk = function (a, b) { window.lintrk.q.push([a, b]); };
				window.lintrk.q = [];
			}
		JS;

		wp_print_inline_script_tag($snippet);
		wp_print_script_tag([
			'src' => 'https://snap.licdn.com/li.lms-analytics/insight.min.js',
			'async' => true,
			CookieYes::DATA_ATTRIBUTE => CookieYes::ADVERTISEMENT_CATEGORY,
		]);
	}

	#[Action('wp_enqueue_scripts')]
	public function addBrabantAlert(): void
	{
		if (! $this->enabled('brabant-alert') || null === $id = $this->id('brabant-alert')) {
			return;
		}
		if ( wp_get_environment_type() !== 'production') {
			$id = 'test';
		}

		wp_enqueue_style('brabant-alert', sprintf('https://meldingen.brabantalert.nl/theme/widget.css'));
		wp_enqueue_script('brabant-alert', sprintf('https://meldingen.brabantalert.nl/public/widget/%s.js', $id));
	}

	public function addZeelandVeilig(): void
	{
		if (! $this->enabled('zeeland-veilig') || null === $id = $this->id('zeeland-veilig')) {
			return;
		}
		if ( wp_get_environment_type() !== 'production') {
			$id = 'test';
		}

		wp_enqueue_style('zeeland-veilig', sprintf('https://meldingen.zeelandveilig.nl/theme/widget.css'));
		wp_enqueue_script('zeeland-veilig', sprintf('https://meldingen.zeelandveilig.nl/public/widget/%s.js', $id));
	}


	#[Action('wp_enqueue_scripts')]
	public function addFryslanVeilig(): void
	{
		if (! $this->enabled('fryslan-veilig') || null === $id = $this->id('fryslan-veilig')) {
			return;
		}
		if ( wp_get_environment_type() !== 'production') {
			$id = 'test';
		}
		wp_enqueue_script('fryslan-veilig', sprintf('https://meldingen.fryslanveilig.nl/public/widget/%s.js', $id));
	}

	#[Action('wp_enqueue_scripts')]
	public function addHollandsMiddenVeilig(): void
	{
		if (! $this->enabled('hollands-midden-veilig') || null === $id = $this->id('hollands-midden-veilig')) {
			return;
		}
		if ( wp_get_environment_type() !== 'production') {
			$id = 'test';
		}

		wp_enqueue_style('hollands-midden-veilig', sprintf('https://meldingen.hollandsmiddenveilig.nl/theme/widget.css'));
		wp_enqueue_script('hollands-midden-veilig', sprintf('https://meldingen.hollandsmiddenveilig.nl/public/widget/%s.js', $id));
	}


	protected function enabled(string $name): bool
	{
		return config("external-scripts.{$name}.enabled", false);
	}

	protected function id(string $name): ?string
	{
		return config("external-scripts.{$name}.id", null);
	}

	protected function url(string $name): ?string {
		return sanitize_url(config("external-scripts.{$name}.url", ''), ['https']) ?: null;
	}

}
