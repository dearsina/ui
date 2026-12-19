<?php

namespace App\UI;

use App\Common\str;
use App\UI\Modal\Modal;
use App\UI\Tab\Tabs;
use InvalidArgumentException;

/** Shared agent presentation, action styles and responsive conversation/review controls. */
final class Agent {

	/** Style the manual-editor action and keep Skip agent icon-only on mobile. */
	public static function manualButton(array $button): array
	{
		if(($button['title'] ?? NULL) === 'Skip agent'){
			$button['desktop_only'] = true;
			$button['aria_label'] ??= $button['alt'] ?? $button['title'];
		}
		return array_replace($button, [
			'colour' => 'black',
			'basic' => true,
		]);
	}

	/** Keep native history actions accessible and centered while their footer height stretches. */
	public static function historyButton(array $button): array
	{
		$label = $button['aria_label'] ?? $button['aria-label'] ?? $button['alt']
			?? (trim(strip_tags((string)($button['title'] ?? ''))) ?: 'Conversation history');
		$button += [
			'title' => '',
			'icon' => 'history',
			'alt' => $label,
		];
		$button['aria_label'] = $label;
		$button['basic'] = true;
		$button['class'] = array_merge((array)($button['class'] ?? []), [
			'd-inline-flex',
			'align-items-center',
			'justify-content-center',
		]);
		return $button;
	}

	/** Style the native preview/review action, retaining its disabled state and optimistic revision. */
	public static function previewButton(array $button): array
	{
		return array_replace($button, [
			'colour' => 'success',
		]);
	}

	/**
	 * Render caller-ordered controls without the numeric-list reversal in Button::generate().
	 *
	 * Each action is a button definition or common button name. A sole-key slot_html
	 * entry preserves a trusted, server-rendered container used by native updates;
	 * callers must never place unescaped provider or request text in that slot.
	 * The optional settings.id retains an existing native footer update target.
	 * Set footer.sm=12 when supplying the result as modal footer HTML.
	 *
	 * @param array<int, array|string> $left
	 * @param array<int, array|string> $right
	 */
	public static function footer(array $left, array $right, array $settings = []): string
	{
		$id = empty($settings['id']) ? '' : ' id="' . self::escape((string)$settings['id']) . '"';
		return '<div' . $id . ' class="ui-agent-footer-actions d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">'
			. '<div class="ui-agent-footer-actions__left d-flex align-items-stretch flex-wrap gap-2">' . self::actions($left) . '</div>'
			. '<div class="ui-agent-footer-actions__right d-flex justify-content-end align-items-center flex-wrap gap-2 ms-auto">' . self::actions($right) . '</div>'
			. '</div>';
	}

	/** Render one button at a time, retaining explicit trusted native slots and accessible icon labels. */
	private static function actions(array $actions): string
	{
		$html = '';
		foreach($actions as $action){
			if(is_array($action) && array_key_exists('slot_html', $action)){
				if(count($action) !== 1 || !is_string($action['slot_html'])){
					throw new InvalidArgumentException('Agent footer slots require one trusted HTML string.');
				}
				$html .= $action['slot_html'];
				continue;
			}
			if((!is_array($action) && !is_string($action)) || (is_array($action) && array_is_list($action)) || (is_string($action) && str_contains($action, '<'))){
				throw new InvalidArgumentException('Agent footer actions require individual button definitions or common names.');
			}
			$button = (string)Button::generate($action);
			if(is_array($action)){
				$label = $action['aria_label'] ?? $action['aria-label'] ?? NULL;
				if(!$label && trim(strip_tags((string)($action['title'] ?? ''))) === ''){
					$label = $action['alt'] ?? NULL;
				}
				if(is_string($label) && $label !== ''){
					$button = preg_replace_callback('/<(a|button)\b(?![^>]*\baria-label\s*=)/i', static fn(array $match): string => $match[0] . ' aria-label="' . self::escape($label) . '"', $button, 1);
				}
			}
			$html .= $button;
		}
		return $html;
	}

	/** Escape caller-supplied identities and accessible labels for native HTML attributes. */
	private static function escape(string $value): string
	{
		return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	/** Render an agent modal; tabs may be supplied directly or inside an asynchronously updated body. */
	public static function modal(array $settings): string
	{
		$settings += [
			'size' => 'xl',
			'dismissible' => true,
			'draggable' => true,
			'resizable' => true,
			'resize' => false,
		];
		$settings['parent_class'] = str::getAttrArray($settings['parent_class'] ?? [], ['ui-agent-modal', 'ui-agent-shell']);
		$body = $settings['body'] ?? [];
		if(!is_array($body))
			$body = [
				'html' => $body,
			];
		$body['class'] = str::getAttrArray($body['class'] ?? [], ['ui-agent-body']);
		if(isset($settings['tabs'])){
			$body['html'] = self::tabs($settings['tabs']);
			unset($settings['tabs']);
		}
		$settings['body'] = $body;
		return (new Modal($settings))->getHTML();
	}

	/** Keep tab navigation outside the independently scrolling pane bodies. */
	public static function tabs(array $settings): string
	{
		if(array_is_list($settings))
			$settings = [
				'tabs' => $settings,
			];
		$settings['class'] = str::getAttrArray($settings['class'] ?? [], ['ui-agent-tabs__nav']);
		$settings['content_class'] = str::getAttrArray($settings['content_class'] ?? [], ['ui-agent-tabs__content']);
		return '<div class="ui-agent-tabs">' . Tabs::generate($settings) . '</div>';
	}
}
