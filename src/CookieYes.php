<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Yard\Hook\Filter;

#[Plugin('cookie-law-info/cookie-law-info.php')]
class CookieYes
{
	/**
	 *  @param array<string, mixed> $attrs
	 *
	 *  @return array<string, mixed>
	 * */
	#[Filter('wp_script_attributes')]
	#[Filter('wp_inline_script_attributes')]
	public function setScriptType(array $attrs): array
	{
		if (isset($attrs['data-cookieyes'])) {
			$attrs['type'] = 'text/plain';
		}

		return $attrs;
	}
}
