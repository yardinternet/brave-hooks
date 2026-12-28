<?php

declare(strict_types=1);

use Yard\Brave\Hooks\SEOPress;

beforeEach(function () {
	WP_Mock::setUp();

	if (! defined('MINUTE_IN_SECONDS')) {
		define('MINUTE_IN_SECONDS', 60);
	}
});

afterEach(function () {
	WP_Mock::tearDown();
});

function batchEvent(string $hook = 'seopress_broken_links_run_task_cron', int $offset = 5): object
{
	return (object) ['hook' => $hook, 'timestamp' => time() + 5, 'schedule' => false, 'args' => [$offset]];
}

function brokenLinksState(string $running, string $offset): void
{
	WP_Mock::userFunction('wp_cache_delete');
	WP_Mock::userFunction('get_option', [
		'return' => fn (string $option) => match ($option) {
			'seopress_pro_broken_links_running' => $running,
			'seopress_pro_broken_links_offset' => $offset,
		},
	]);
}

it('leaves other cron events to WP-Cron', function () {
	WP_Mock::userFunction('as_enqueue_async_action', ['times' => 0]);

	expect((new SEOPress())->queueBrokenLinksBatch(null, batchEvent('some_other_hook')))->toBeNull();
});

it('respects a filter that already short-circuited scheduling', function () {
	WP_Mock::userFunction('as_enqueue_async_action', ['times' => 0]);

	expect((new SEOPress())->queueBrokenLinksBatch(false, batchEvent()))->toBeFalse();
});

it('queues the next broken-links batch with its offset in Action Scheduler', function () {
	WP_Mock::userFunction('as_has_scheduled_action', ['return' => false]);
	WP_Mock::userFunction('as_enqueue_async_action', [
		'times' => 1,
		'args' => [SEOPress::BROKEN_LINKS_HOOK, [10], SEOPress::BROKEN_LINKS_GROUP],
		'return' => 42,
	]);

	expect((new SEOPress())->queueBrokenLinksBatch(null, batchEvent(offset: 10)))->toBeTrue();
});

it('falls back to WP-Cron when Action Scheduler fails to enqueue', function () {
	WP_Mock::userFunction('as_has_scheduled_action', ['return' => false]);
	WP_Mock::userFunction('as_enqueue_async_action', ['return' => 0]);

	expect((new SEOPress())->queueBrokenLinksBatch(null, batchEvent()))->toBeNull();
});

it('does not queue a second batch for an offset already queued or running', function () {
	WP_Mock::userFunction('as_has_scheduled_action', [
		'args' => [SEOPress::BROKEN_LINKS_HOOK, [5], SEOPress::BROKEN_LINKS_GROUP],
		'return' => true,
	]);
	WP_Mock::userFunction('as_enqueue_async_action', ['times' => 0]);

	expect((new SEOPress())->queueBrokenLinksBatch(null, batchEvent()))->toBeTrue();
});

it('runs the batch for the current offset while the scan runs', function () {
	brokenLinksState('1', '25');
	WP_Mock::userFunction('seopress_broken_links_run_task_fn', ['times' => 1, 'args' => [25]]);

	(new SEOPress())->runBrokenLinksBatch(25);
});

it('does not run a batch for an offset the scan has moved past', function () {
	brokenLinksState('1', '30');
	WP_Mock::userFunction('seopress_broken_links_run_task_fn', ['times' => 0]);

	(new SEOPress())->runBrokenLinksBatch(25);
});

it('does not run a batch after the scan was cancelled', function () {
	brokenLinksState('0', '25');
	WP_Mock::userFunction('seopress_broken_links_run_task_fn', ['times' => 0]);

	(new SEOPress())->runBrokenLinksBatch(25);
});

it('keeps the watchdog away while Action Scheduler has a batch', function () {
	WP_Mock::userFunction('as_has_scheduled_action', ['return' => true]);

	expect((new SEOPress())->brokenLinksWatchdogStaleSeconds(180))->toBe(900)
		->and((new SEOPress())->brokenLinksWatchdogStaleSeconds(1800))->toBe(1800);
});

it('keeps the original watchdog timeout when Action Scheduler has no batch', function () {
	WP_Mock::userFunction('as_has_scheduled_action', ['return' => false]);

	expect((new SEOPress())->brokenLinksWatchdogStaleSeconds(180))->toBe(180);
});

it('raises the time limit for cron runners while a scan runs', function () {
	WP_Mock::userFunction('wp_doing_ajax', ['return' => false]);
	WP_Mock::userFunction('get_option', ['return' => '1']);

	expect((new SEOPress())->actionSchedulerTimeLimit(30))->toBe(120)
		->and((new SEOPress())->actionSchedulerTimeLimit(300))->toBe(300);
});

it('keeps the time limit for async runners and idle scans', function (string $running, bool $ajax) {
	WP_Mock::userFunction('wp_doing_ajax', ['return' => $ajax]);
	WP_Mock::userFunction('get_option', ['return' => $running]);

	expect((new SEOPress())->actionSchedulerTimeLimit(30))->toBe(30);
})->with([
	'no scan' => ['0', false],
	'async runner' => ['1', true],
]);
