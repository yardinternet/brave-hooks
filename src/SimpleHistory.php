<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use Yard\Hook\Filter;

#[Plugin('simple-history/index.php')]
#[Plugin('wordpress-simple-history/index.php')]
class SimpleHistory
{
	private const YARD_EMAIL_DOMAIN = '@yard.nl';
	private const VIEW_HISTORY_CAPABILITY = 'yard_view_history';

	#[Filter('simple_history/show_promo_boxes')]
	public function hidePromoBoxes(): bool
	{
		return false;
	}

	#[Filter('simple_history/db_purge_days_interval')]
	public function setPurgeInterval(): int
	{
		$daysBeforePurge = 60;

		return $daysBeforePurge;
	}

	#[Filter('simple_history/view_history_capability')]
	public function setViewHistoryCapability(): string
	{
		return self::VIEW_HISTORY_CAPABILITY;
	}

	#[Filter('simple_history/view_settings_capability')]
	public function setViewSettingsCapability(): string
	{
		return 'manage_options';
	}

	/**
	 * Matches on the email stored with each event instead of the user's current role,
	 * so events stay hidden after a Yard account is demoted or deleted.
	 *
	 * @param array<int, string> $innerWhere
	 *
	 * @return array<int, string>
	 */
	#[Filter('simple_history/log_query_inner_where_array')]
	public function hideYardEvents(array $innerWhere): array
	{
		if ($this->isYardUser() || (defined('WP_CLI') && WP_CLI)) {
			return $innerWhere;
		}

		global $wpdb;

		$contextsTable = $wpdb->prefix . 'simple_history_contexts';

		$innerWhere[] = (string) $wpdb->prepare(
			"id NOT IN ( SELECT history_id FROM {$contextsTable} AS c WHERE c.key = %s AND c.value LIKE %s )",
			'_user_email',
			'%' . $wpdb->esc_like(self::YARD_EMAIL_DOMAIN)
		);

		return $innerWhere;
	}

	private function isYardUser(): bool
	{
		return str_ends_with(strtolower(wp_get_current_user()->user_email), self::YARD_EMAIL_DOMAIN);
	}

	#[Filter('simple_history/privacy/anonymize_ip_address')]
	public function dontAnonymizeIp(): bool
	{
		return false;
	}
}
