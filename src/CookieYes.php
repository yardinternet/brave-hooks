<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Yard\Hook\Action;
use Yard\Hook\Filter;

#[Plugin('cookie-law-info/cookie-law-info.php')]
class CookieYes
{
	public const DATA_ATTRIBUTE = 'data-cookieyes';
	public const CATEGORY_PREFIX = 'cookieyes-';
	public const NECESSARY_CATEGORY = 'necessary';
	public const FUNCTIONAL_CATEGORY = 'functional';
	public const ANALYTICS_CATEGORY = 'analytics';
	public const PERFORMANCE_CATEGORY = 'performance';
	public const ADVERTISEMENT_CATEGORY = 'advertisement';

	/**
	 *  @param array<string, mixed> $attrs
	 *
	 *  @return array<string, mixed>
	 * */
	#[Filter('wp_script_attributes')]
	#[Filter('wp_inline_script_attributes')]
	public function blockScript(array $attrs): array
	{
		if (! isset($attrs[self::DATA_ATTRIBUTE])) {
			return $attrs;
		}

		$attrs['type'] = 'text/plain';

		// CookieYes also enables blocked scripts with a src itself, so with src they would load twice.
		if (isset($attrs['src'])) {
			$attrs['data-src'] = $attrs['src'];
			unset($attrs['src']);
		}

		return $attrs;
	}

	/**
	 * CookieYes enables a text/plain script only on the page where consent is given, not on later pages.
	 */
	#[Action('wp_footer', PHP_INT_MAX)]
	public function enableScriptsAfterConsent(): void
	{
		$script = <<<'JS'
			(() => {
				const { nonce } = document.currentScript;

				const readConsent = () => {
					const cookie = document.cookie.match(/(?:^|; )cookieyes-consent=([^;]*)/)?.[1] ?? '';
					return Object.fromEntries(decodeURIComponent(cookie).split(',').map((part) => part.split(':')));
				};

				const enableScripts = () => {
					const consent = readConsent();

					document.querySelectorAll('script[type="text/plain"][data-cookieyes]').forEach((blocked) => {
						const category = blocked.dataset.cookieyes.replace('cookieyes-', '');

						if (consent.consentid && ! (category in consent)) {
							console.warn(`[brave-hooks] script niet geladen: categorie "${category}" bestaat niet in CookieYes`, blocked);
						}
						if (consent[category] !== 'yes') return;

						const script = document.createElement('script');
						for (const { name, value } of blocked.attributes) {
							if (! ['type', 'nonce', 'data-src'].includes(name)) script.setAttribute(name, value);
						}
						script.nonce = nonce;
						script.async = blocked.hasAttribute('async');
						script.text = blocked.text;
						if (blocked.dataset.src) script.src = blocked.dataset.src;
						blocked.replaceWith(script);
					});
				};

				enableScripts();
				document.addEventListener('cookieyes_consent_update', enableScripts);
			})();
		JS;

		wp_print_inline_script_tag($script);
	}
}
