<?php

declare(strict_types=1);

namespace Yard\Brave\Hooks;

use GF_Field;
use Transliterator;
use WP_HTML_Tag_Processor;
use Yard\Hook\Action;
use Yard\Hook\Filter;

#[Plugin('gravityforms/gravityforms.php')]
class GravityForms
{
	#[Filter('gform_disable_auto_update')]
	public function disableAutoUpdate(): bool
	{
		return true;
	}

	#[Filter('gform_disable_css')]
	public function disableCSS(): bool
	{
		return false;
	}

	#[Filter('gform_confirmation_anchor')]
	public function confirmationAnchor(): bool
	{
		return true;
	}

	#[Filter('gform_require_login_pre_download')]
	public function requireLoginPreDownload(): bool
	{
		return true;
	}

	/**
	 * @param array<string, mixed> $form
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('gform_form_args')]
	public function showFormsUsingAjax(array $form): array
	{
		$form['ajax'] = true;

		return $form;
	}

	#[Filter('gform_form_theme_slug')]
	public function useDefaultTheme(): string
	{
		if (\is_admin()) {
			return '';
		}

		return 'gravity-theme';
	}

	/**
	 * @param array<string, array<string, mixed>> $phoneFormats
	 *
	 * @return array<string, array<string, mixed>>
	 */
	#[Filter('gform_phone_formats')]
	public function nlPhoneFormat(array $phoneFormats): array
	{
		$phoneFormats['standard'] = [
			'label' => 'NL',
			'mask' => false,
			'regex' => '/^((\+|00(\s|\s?\-\s?)?)31(\s|\s?\-\s?)?(\(0\)[\-\s]?)?|0)[1-9]((\s|\s?\-\s?)?[0-9])((\s|\s?-\s?)?[0-9])((\s|\s?-\s?)?[0-9])\s?[0-9]\s?[0-9]\s?[0-9]\s?[0-9]\s?[0-9]$/',
			'instruction' => '(###) ###-####',
		];

		return $phoneFormats;
	}

	/**
	 * Add necessary disclaimer if reCAPTCHA v3 plugin is activated and is not disabled for the current form
	 *
	 * @param array<string, mixed> $form
	 */
	#[Filter('gform_get_form_filter')]
	public function addRecaptchaDisclaimer(string $formString, array $form): string
	{
		if (! class_exists('Gravity_Forms\Gravity_Forms_RECAPTCHA\GF_RECAPTCHA')) {
			return $formString;
		}

		if (isset($form['gravityformsrecaptcha']['disable-recaptchav3']) && '1' === $form['gravityformsrecaptcha']['disable-recaptchav3']) {
			return $formString;
		}

		$startTag = '</form>';
		$disclaimer = '<p class="gform-recaptcha-disclaimer text-xs !leading-snug text-gray-500">Dit formulier is beveiligd met reCAPTCHA. Het <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer nofollow" class="text-inherit">privacybeleid<span class="sr-only">(opent in nieuw tabblad)</span></a> en de <a href="https://policies.google.com/terms" target="_blank" rel="noopener noreferrer nofollow" class="text-inherit">servicevoorwaarden<span class="sr-only">(opent in nieuw tabblad)</span></a> van Google zijn van toepassing.</p>';

		return str_replace($startTag, $startTag . $disclaimer, $formString);
	}

	/**
	 * A11y: add role="alert" to validation message
	 */
	#[Filter('gform_form_validation_errors_markup')]
	public function addRoleAlertToValidation(string $markup): string
	{
		$startTag = '<div class="gform_validation_errors"';

		return str_replace($startTag, $startTag . ' role="alert"', $markup);
	}

	/**
	 * A11y: remove invalid `autofocus` from the validation summary.
	 * Focus is handled in JS, so this attribute is redundant.
	 */
	#[Filter('gform_form_validation_errors_markup')]
	public function removeAutofocusFromValidation(string $markup): string
	{
		return str_replace(
			'data-js="gform-focus-validation-error" autofocus>',
			'data-js="gform-focus-validation-error">',
			$markup
		);
	}

	/**
	 * A11y: change ordered list to unordered list in validation message
	 */
	#[Filter('gform_form_validation_errors_markup')]
	public function changeOrderedListToUnorderedList(string $markup): string
	{
		return str_replace(
			['<ol', '</ol>'],
			['<ul', '</ul>'],
			$markup
		);
	}

	/**
	 * A11y: add role="alert" to confirmation message
	 *
	 * @param string|array<string, mixed> $confirmation
	 *
	 * @return string|array<string, mixed>
	 */
	#[Filter('gform_confirmation')]
	public function addRoleAlertToConfirmation(string|array $confirmation): string|array
	{
		if (is_string($confirmation) && str_contains($confirmation, "class='gform_confirmation_wrapper")) {
			$class = "class='gform_confirmation_wrapper";
			$confirmation = str_replace($class, "role='alert' " . $class, $confirmation);
		}

		return $confirmation;
	}

	/**
	 * A11y: change default required field message to something more descriptive.
	 *
	 * @param array<string, mixed> $result
	 * @param string|array<mixed> $value
	 * @param array<string, mixed> $form
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('gform_field_validation')]
	public function changeRequiredFieldValidationMessage(array $result, string|array $value, array $form, \GF_Field $field): array
	{
		$label = isset($field['label']) && is_string($field['label']) ? $field['label'] : '';
		$result['message'] = str_replace(
			'Dit veld is vereist',
			sprintf('Het verplichte veld "%s" is niet ingevuld', $label),
			$result['message'] ?? sprintf('Het verplichte veld "%s" is niet ingevuld', $label)
		);

		return $result;
	}

	/**
	 * Fixes the GF merge tags for notifications.
	 */
	#[Action('admin_head')]
	public function fixMergeTags(): void
	{
		if (empty($_GET['subview']) || 'notification' !== $_GET['subview']) {
			return;
		}

		wp_print_inline_script_tag(
			"
			window.addEventListener('DOMContentLoaded', function() {
				const eventSelect = document.querySelectorAll('[name=\"_gform_setting_event\"');

				if (!eventSelect.length) {
					return;
				}

				eventSelect[0].setAttribute('id', 'event');
			});"
		);
	}

	/**
	 * @param array<string, array<string, mixed>> $attributes
	 *
	 * @return array<string, array<string, mixed>>
	 */
	#[Filter('gform_form_block_attributes')]
	public function changeGformBlockAttributes(array $attributes): array
	{
		$attributes['ajax']['default'] = true;

		return $attributes;
	}

	/**
	 * @param array<string, mixed> $form
	 */
	#[Action('gform_after_save_form')]
	public function defaultSettings(array $form): void
	{
		if (! class_exists('GFAPI')) {
			return;
		}

		$form = $this->setActive($form);
		$form = $this->enableHoneypot($form);
		$form = $this->setRetainEntriesDays($form);
		$form = $this->preventIPSaving($form);
		$form = $this->enableValidationSummary($form);
		$form = $this->enableAutocomplete($form);

		\GFAPI::update_form($form);
	}

	#[Filter('gform_export_separator')]
	public function exportSeparator(): string
	{
		return ';';
	}

	/**
	 * @param array<string, mixed> $form
	 *
	 * @return array<string, mixed>
	 */
	protected function setActive(array $form): array
	{
		$formMeta = \GFAPI::get_form($form['id']);
		$isActive = $formMeta['is_active'] ?? '1'; // Defaults to active, you don't want to deactivate activated forms.
		$status = '1' === $isActive ? '1' : '0';
		$form['is_active'] = $status;

		return $form;
	}

	/**
	 * @param array<string, mixed> $form
	 *
	 * @return array<string, mixed>
	 */
	protected function enableHoneypot(array $form): array
	{
		$honeyPotEnabled = $form['enableHoneypot'] ?? false;

		if ($honeyPotEnabled) {
			return $form;
		}

		$form['enableHoneypot'] = true;

		return $form;
	}

	/**
	 * @param array<string, mixed> $form
	 *
	 * @return array<string, mixed>
	 */
	protected function setRetainEntriesDays(array $form): array
	{
		$retainEntriesDays = $form['personalData']['retention']['retain_entries_days'] ?? false;
		$limitEntriesDaysPolicy = $form['personalData']['retention']['policy'] ?? false;

		if (is_numeric($retainEntriesDays) && is_string($limitEntriesDaysPolicy)) {
			return $form;
		}

		$form['personalData']['retention']['retain_entries_days'] = env('GF_RETAIN_ENTRIES_DAYS', 10);
		$form['personalData']['retention']['policy'] = 'delete';

		return $form;
	}

	/**
	 * @param array<string, mixed> $form
	 *
	 * @return array<string, mixed>
	 */
	protected function preventIPSaving(array $form): array
	{
		$isIpAddressPrevented = $form['personalData']['preventIP'] ?? false;

		if ($isIpAddressPrevented) {
			return $form;
		}

		$form['personalData']['preventIP'] = true;

		return $form;
	}

	/**
	 * @param array<string, mixed> $form
	 *
	 * @return array<string, mixed>
	 */
	protected function enableValidationSummary(array $form): array
	{
		$validationSummaryEnabled = $form['validationSummary'] ?? false;

		if (! $validationSummaryEnabled) {
			$form['validationSummary'] = true;
		}

		return $form;
	}

	/**
	 * @param array<string, mixed> $form
	 *
	 * @return array<string, mixed>
	 */
	protected function enableAutocomplete(array $form): array
	{
		$enableForFieldTypes = ['name', 'email', 'phone', 'address'];

		foreach ($form['fields'] as $index => $field) {
			if (in_array($field['type'], $enableForFieldTypes)) {
				$form['fields'][$index]['enableAutocomplete'] = true;
			}
		}

		return $form;
	}

	/**
	 * @param array<string, mixed> $form
	 *
	 * @return array<string, mixed>
	 */
	#[Filter('gform_export_fields')]
	public function mergeMultiInputFieldsForExport(array $form): array
	{
		// only modify the form object when the form is loaded for field selection; not when actually exporting
		if (rgpost('export_lead') || rgpost('action') == 'gf_process_export') {
			return $form;
		}

		$fields = [];

		foreach ($form['fields'] as $field) {
			if ($field instanceof GF_Field && is_array($field->inputs)) {
				$field->inputs = null;
			}

			$fields[] = $field;
		}

		$form['fields'] = $fields;

		return $form;
	}

	/**
	 * Uploads keep their original file name, so a non-ASCII filename (fe Arabic,
	 * Chinese) is changed to ASCII.
	 * ICU also converts non-Latin digits (Arabic-Indic ٢٠٢٤ -> 2024), so this
	 * covers the numeral case as well. Ensures upload url remains readable and attached file is added to the notification email.
	 */
	#[Filter('sanitize_file_name')]
	public function transliterateFileNameToAscii(string $fileName): string
	{
		$baseName = pathinfo($fileName, PATHINFO_FILENAME);
		$extension = pathinfo($fileName, PATHINFO_EXTENSION);

		// First go from any character set to latin, and then from accented to unaccented latin.
		// https://unicode-org.github.io/icu/userguide/transforms/general/#icu-transliterators
		$transliterator = Transliterator::create('Any-Latin; Latin-ASCII');

		// Dots are kept because plugins sanitize dotted slugs (fe FAZ Cookie Manager's '6.2.0' template folder).
		// Only the dots WordPress already saw survive: each segment is cleaned on its own, so a character that
		// transliterates to a dot (fe fullwidth '．') cannot slip past WordPress's intermediate-extension check.
		$segments = array_map(function (string $segment) use ($transliterator): string {
			if ($transliterator instanceof Transliterator) {
				$transliterated = $transliterator->transliterate($segment);

				if (is_string($transliterated)) {
					$segment = $transliterated;
				}
			}

			// fallback regex to change any characters that still do not match a valid filename
			// fe: Arabic letter ayn is changed into ` which is a valid ascii character but not a valid filename character
			return trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $segment), '-');
		}, explode('.', $baseName));

		// Dropping empty segments collapses runs of dots and removes leading/trailing dots.
		$baseName = implode('.', array_filter($segments, fn (string $segment): bool => '' !== $segment));

		// Plugins also sanitize bare template slugs (fe TEC's 'silence'), which must not gain a trailing dot.
		return '' === $extension ? $baseName : $baseName . '.' . $extension;
	}

	/**
	 * GF stores each upload's absolute path, and WP_CONTENT_DIR is a realpath, so that path names the
	 * Deployer release it was uploaded under (releases/31/...). After a deploy GF refuses to delete
	 * outside the current release, so the file stays behind. Uploads are shared, so move the path to
	 * the current upload root. From the path, not the URL: gravityforms-encryption swaps in the
	 * encrypted file's path on this filter, while its URL still names the original file.
	 */
	#[Filter('gform_file_path_pre_delete_file', 20)]
	public function deleteUploadUnderCurrentRelease(string $filePath): string
	{
		$marker = '/uploads/gravity_forms/';
		$position = strrpos($filePath, $marker);

		if (false === $position) {
			return $filePath;
		}

		return \GFFormsModel::get_upload_root() . substr($filePath, $position + strlen($marker));
	}

	/**
	 * Ensures that the Euro symbol is displayed on the left side of the amount.
	 *
	 * @param array<string, array<string, string|int>> $currencies
	 *
	 * @return array<string, array<string, string|int>>
	 *
	 * @since 3.5.6
	 */
	#[Filter('gform_currencies', 10)]
	public function placeEuroSymbolBeforeAmount(array $currencies): array
	{
		if (! isset($currencies['EUR'])) {
			return $currencies;
		}

		$currencies['EUR']['symbol_left'] = '&#8364;';
		$currencies['EUR']['symbol_right'] = '';
		$currencies['EUR']['symbol_padding'] = ' ';

		return $currencies;
	}

	/**
	 * A11y: link the character counter to its field. Gravity Forms' script reuses an existing
	 * counter <div>, so it is rendered here with an id that the field's aria-describedby references.
	 *
	 * @since 3.6.0
	 */
	#[Filter('gform_field_content')]
	public function linkTextCounter(string $content, GF_Field $field): string
	{
		if (\GFCommon::is_form_editor() || \GFCommon::is_entry_detail() || ! is_numeric($field->maxLength) || (int) $field->maxLength <= 0) {
			return $content;
		}

		if ($field instanceof \GF_Field_Textarea && $field->is_rich_edit_enabled()) {
			return $content;
		}

		$inputId = sprintf('input_%d_%s', $field->formId, $field->id);
		$counterId = $inputId . '_counter';

		$html = new WP_HTML_Tag_Processor($content);
		while ($html->next_tag()) {
			if ($html->get_attribute('id') === $inputId && in_array($html->get_tag(), ['TEXTAREA', 'INPUT'], true)) {
				$ids = array_filter(explode(' ', (string) $html->get_attribute('aria-describedby')));
				$html->set_attribute('aria-describedby', implode(' ', [...array_diff($ids, [$counterId]), $counterId]));

				break;
			}
		}

		$counter = sprintf('<div id="%s" class="ginput_counter gfield_description" aria-live="polite"></div>', esc_attr($counterId));
		$pattern = sprintf('~<textarea\b[^>]*\bid=(["\'])%1$s\1[^>]*>.*?</textarea>|<input\b[^>]*\bid=(["\'])%1$s\2[^>]*>~s', preg_quote($inputId, '~'));

		return (string) preg_replace($pattern, '$0' . $counter, $html->get_updated_html(), 1);
	}

	/**
	 * GF lacks a Dutch counter text.
	 */
	#[Filter('gform_text_counter_template')]
	public function textCounterTemplate(): string
	{
		return '{current} van maximaal {max} tekens';
	}
}
