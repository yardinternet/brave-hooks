<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Yard\Hook\Action;

class ExternalScripts
{
	public const COOKIEYES_DATA_ATTRIBUTE = 'data-cookieyes';
	public const COOKIEYES_ANALYTICS_CATEGORY = 'cookieyes-analytics';

	#[Action('wp_footer')]
	public function addSiteImprove(): void
	{
		if (! config('external-scripts.site_improve.enabled', false) || null === config('external-scripts.site_improve.id', null)) {
			return;
		}

		wp_print_script_tag([
			'src' => sprintf('https://siteimproveanalytics.com/js/siteanalyze_%s.js', config('external-scripts.site_improve.id', null)),
			self::COOKIEYES_DATA_ATTRIBUTE => self::COOKIEYES_ANALYTICS_CATEGORY,
		]);
	}

	#[Action('wp_footer')]
	public function addClarity(): void
	{
		if (! config('external-scripts.clarity.enabled', false) || null === config('external-scripts.clarity.id', null)) {
			return;
		}

		$clarityId = wp_json_encode((string) config('external-scripts.clarity.id', null));

		$scriptContent = <<<JS
			(function(c,l,a,r,i,t,y){
				c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
				t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
				y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
			})(window, document, "clarity", "script", {$clarityId});
		JS;

		wp_print_inline_script_tag($scriptContent, [self::COOKIEYES_DATA_ATTRIBUTE => self::COOKIEYES_ANALYTICS_CATEGORY]);
	}

	#[Action('wp_footer')]
	public function addSilktide(): void
	{
		if (! config('external-scripts.silktide.enabled', false) || null === config('external-scripts.silktide.id', null)) {
			return;
		}

		wp_print_script_tag([
			'src' => sprintf('https://analytics.silktide.com/%s.js', config('external-scripts.silktide.id', null)),
			'async' => true,
			self::COOKIEYES_DATA_ATTRIBUTE => self::COOKIEYES_ANALYTICS_CATEGORY,
		]);
		wp_print_inline_script_tag(
			"(function (s,i,l,k,y) {
				s[i] = s[i] || y;
				s[l] = s[l] || [];
				s[k] = function(e, p) { p = p || {}; p.event = e; s[l].push(p); };
				s[k]('page_load');
			})(window, 'stConfig', 'stEvents', 'silktide', {});",
			[
				self::COOKIEYES_DATA_ATTRIBUTE => self::COOKIEYES_ANALYTICS_CATEGORY,
			]
		);
	}

	#[Action('wp_footer')]
	public function addMonsido(): void
	{
		if (! config('external-scripts.monsido.enabled', false) || null === config('external-scripts.monsido.id', null)) {
			return;
		}

		$monsidoConfig = [
			'token' => config('external-scripts.monsido.id', null),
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
		];
		// TODO: config overschrijfbaar maken

		wp_print_inline_script_tag(
			sprintf('window._monsido = window._monsido || %s', wp_json_encode($monsidoConfig, JSON_PRETTY_PRINT)) . ';' . PHP_EOL
		);
		wp_print_script_tag([
			'src' => 'https://app-script.monsido.com/v2/monsido-script.js',
			'async' => true,
		]);
	}

	#[Action('wp_footer')]
	public function addGoogleTagManager(): void
	{
		if (! config('external-scripts.gtm.enabled', false) || null === config('external-scripts.gtm.id', null)) {
			return;
		}

		$gtmId = config('external-scripts.gtm.id', null);

		$gtmIdJson = wp_json_encode((string) $gtmId);
		wp_print_inline_script_tag(
			<<<JS
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', {$gtmIdJson});
			JS,
			[self::COOKIEYES_DATA_ATTRIBUTE => self::COOKIEYES_ANALYTICS_CATEGORY]
		);

		wp_print_script_tag([
			'src' => add_query_arg(['id' => $gtmId], 'https://www.googletagmanager.com/gtag/js'),
			'async' => true,
			self::COOKIEYES_DATA_ATTRIBUTE => self::COOKIEYES_ANALYTICS_CATEGORY,
		]);
	}
}
