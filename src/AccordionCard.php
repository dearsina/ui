<?php

declare(strict_types=1);

namespace App\UI;

use App\Common\str;

/** Shared card accordion for people, companies, addresses and document groups. */
final class AccordionCard {
	/**
	 * Return an Accordion item, preserving IDs, lazy bodies, actions and print settings.
	 * Supply content/footer for automatic body composition, or an existing body definition.
	 */
	public static function item(array $settings): array
	{
		$item = is_array($settings['item'] ?? NULL) ? $settings['item'] : [];
		$item['tag'] ??= 'article';
		$item['class'] = array_values(array_unique(array_merge(
			str::getAttrArray($item['class'] ?? ['card', 'card-variant-soft', 'accordion-card'], []), ['card', 'accordion-card']
		)));
		$settings['item'] = $item;
		$header = $settings['header'] ?? [];
		if(is_string($header)){
			$header = [
				'html' => $header,
			];
		}
		$header['class'] = array_values(array_unique(str::getAttrArray($header['class'] ?? [], ['card-header'])));
		if(!array_key_exists('html', $header)){
			$header['html'] = self::title((string)($settings['name'] ?? ''), $settings);
		}
		$settings['header'] = $header;
		if(!array_key_exists('body', $settings)){
			$body = '<div class="card-body">' . ($settings['content'] ?? '') . '</div>';
			if(isset($settings['footer'])){
				$body .= '<div class="card-footer">' . $settings['footer'] . '</div>';
			}
			$settings['body'] = [
				'html' => $body,
			];
		}
		return $settings;
	}

	/** Plain names are escaped. *_html settings accept caller-generated trusted markup. */
	public static function title(string $name, array $settings = []): string
	{
		$icon = $settings['icon_html'] ?? (isset($settings['icon']) ? Icon::generate($settings['icon']) : '');
		$name = $settings['name_html'] ?? htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		$before = $settings['before_html'] ?? '';
		$status = $settings['status_html'] ?? '';
		return '<span class="accordion-card__title">' . $icon . $before
			. '<strong class="accordion-card__name">' . $name . '</strong>'
			. ($status !== '' ? '<span class="accordion-card__status">' . $status . '</span>' : '') . '</span>';
	}

	/** Render one card, or a list of cards with Accordion's normal collapse behavior. */
	public static function generate(array $settings): string
	{
		$items = array_is_list($settings) ? array_map(self::item(...), $settings) : self::item($settings);
		return Accordion::generate($items) ?? '';
	}
}
