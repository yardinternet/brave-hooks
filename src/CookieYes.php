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
	public const NECESSARY_CATEGORY = self::CATEGORY_PREFIX . 'necessary';
	public const FUNCTIONAL_CATEGORY = self::CATEGORY_PREFIX . 'functional';
	public const ANALYTICS_CATEGORY = self::CATEGORY_PREFIX . 'analytics';
	public const PERFORMANCE_CATEGORY = self::CATEGORY_PREFIX . 'performance';
	public const ADVERTISEMENT_CATEGORY = self::CATEGORY_PREFIX . 'advertisement';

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
			( () => {
				const CONSENT_CHANGED_EVENT = 'cookieyes_consent_update';
				const { nonce } = document.currentScript;

				init();

				function init() {
					loadAllowedScripts();
					document.addEventListener( CONSENT_CHANGED_EVENT, loadAllowedScripts );
				}

				function loadAllowedScripts() {
					const BLOCKED_SCRIPT_CSS = 'script[type="text/plain"][data-cookieyes]';
					const YES = 'yes';

					const consent = getConsentFromCookie();
					if ( ! consent ) return;

					const blockedScripts = document.querySelectorAll( BLOCKED_SCRIPT_CSS );
					blockedScripts.forEach( ( blockedScript ) => {
						const category = getCategory( blockedScript );
						if ( ! ( category in consent ) ) warnUnknownCategory( category, blockedScript );
						if ( consent[ category ] !== YES ) return;

						const runnableScript = createRunnableScript( blockedScript );
						blockedScript.replaceWith( runnableScript );
					} );
				}

				function getConsentFromCookie() {
					// Written by CookieYes: `cookieyes-consent=consentid:abc,consent:yes,action:yes,necessary:yes,analytics:no`.
					const CONSENT_COOKIE = 'cookieyes-consent';

					const cookies = document.cookie.split( '; ' );
					const consentCookie = cookies.find( ( cookie ) => cookie.startsWith( `${ CONSENT_COOKIE }=` ) );
					if ( ! consentCookie ) return undefined;

					const pairs = consentCookie.replace( `${ CONSENT_COOKIE }=`, '' ).split( ',' );
					return Object.fromEntries( pairs.map( ( pair ) => pair.split( ':' ) ) );
				}

				function getCategory( blockedScript ) {
					const CATEGORY_ATTR = 'data-cookieyes';
					const CATEGORY_PREFIX = 'cookieyes-';

					return blockedScript.getAttribute( CATEGORY_ATTR ).replace( CATEGORY_PREFIX, '' );
				}

				function warnUnknownCategory( category, blockedScript ) {
					console.warn( `[brave-hooks] script niet geladen: categorie "${ category }" bestaat niet in CookieYes`, blockedScript );
				}

				// Changing the type of the existing element does not run it, so a new one takes its place.
				function createRunnableScript( blockedScript ) {
					const SRC_ATTR = 'data-src';
					const REPLACED_ATTRS = [ 'type', 'nonce', SRC_ATTR ];

					const script = document.createElement( 'script' );
					const attributes = [ ...blockedScript.attributes ];
					const attributesToCopy = attributes.filter( ( { name } ) => ! REPLACED_ATTRS.includes( name ) );
					attributesToCopy.forEach( ( { name, value } ) => script.setAttribute( name, value ) );

					script.nonce = nonce;
					script.async = blockedScript.async;
					script.text = blockedScript.text;

					const src = blockedScript.getAttribute( SRC_ATTR );
					if ( src ) script.src = src;

					return script;
				}
			} )();
		JS;

		wp_print_inline_script_tag($script);
	}
}
