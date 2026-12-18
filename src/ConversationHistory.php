<?php

namespace App\UI;

use App\UI\Modal\Modal;

/** Native, domain-independent history selector for reopening retained conversations. */
final class ConversationHistory {

	/** Render caller-scoped summaries and their supplied resume/navigation actions. */
	public static function generate(array $configuration): string
	{
		$items = [];
		foreach($configuration['items'] ?? [] as $item){
			$items[] = [
				'title' => self::escape($item['title']),
				'body' => self::escape($item['preview'] ?? ''),
				'subtitle' => self::escape($item['status'] ?? '') . ' · <span class="local-time" data-datetime-format="j F Y, H:i:s">'
					. self::escape($item['updated'] ?? '') . '</span>',
				'button' => $item['button'],
				'button_position' => 'end',
				'class' => [
					'd-grid',
					'align-items-center',
					'gap-3',
				],
				'style' => [
					'grid-template-columns' => 'minmax(0, 1fr) max-content',
				],
				'content_wrapper' => [
					'style' => [
						'min-width' => '0',
						'overflow-wrap' => 'anywhere',
					],
				],
			];
		}
		$buttons = $configuration['buttons'] ?? [];
		if(isset($configuration['remove_all'])){
			$buttons[] = $configuration['remove_all'];
		}
		$buttons[] = 'close_md';
		return (new Modal([
			'id' => $configuration['id'],
			'size' => 'l',
			'draggable' => true,
			'resizable' => true,
			'header' => [
				'title' => $configuration['title'],
				'icon' => 'history',
			],
			'body' => [
				'html' => (!empty($configuration['description']) ? '<p>' . self::escape($configuration['description']) . '</p>' : '')
					. ($items ? ListGroup::generate([
						'items' => $items,
					]) : '<p>' . self::escape($configuration['empty_message'] ?? 'No previous conversations in this workflow.') . '</p>'),
			],
			'footer' => [
				'button' => $buttons,
			],
		]))->getHTML();
	}

	/** Keep retained messages and names inert in the native modal. */
	private static function escape(mixed $value): string
	{
		return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}
}
