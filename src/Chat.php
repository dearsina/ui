<?php

namespace App\UI;

/**
 * Server-rendered conversational transcript with a neutral, OpenAI-style
 * reading layout. Message Markdown is rendered in Parsedown safe mode.
 */
final class Chat {
	public static function generate(array $messages, array $settings = []): string
	{
		$assistant_label = trim((string)($settings['assistant_label'] ?? 'Assistant')) ?: 'Assistant';
		$user_label = trim((string)($settings['user_label'] ?? 'You')) ?: 'You';
		$empty = trim((string)($settings['empty'] ?? 'Start a conversation.')) ?: 'Start a conversation.';
		$items = [];
		foreach($messages as $message){
			$role = ($message['role'] ?? '') === 'user' ? 'user' : 'assistant';
			$content = trim((string)($message['content'] ?? ''));
			$attachments = self::messageAttachments($message);
			if($content === '' && !$attachments)
				continue;
			$label = $role === 'user'
				? (trim((string)($message['speaker'] ?? $user_label)) ?: $user_label)
				: $assistant_label;
			$icon = Icon::generate($role === 'user' ? 'user' : 'sparkles');
			$items[] = '<article class="ui-chat__message ui-chat__message--' . $role . '">'
				. '<div class="ui-chat__avatar" aria-hidden="true">' . $icon . '</div>'
				. '<div class="ui-chat__turn">'
				. '<div class="ui-chat__speaker">' . self::escape($label) . '</div>'
				. ($content !== '' ? '<div class="ui-chat__content">' . self::markdown($content) . '</div>' : '')
				. self::attachmentList($attachments)
				. '</div>'
				. ($role === 'assistant' ? self::copyButton($content) : '')
				. '</article>';
		}

		if(!$items){
			$items[] = '<div class="ui-chat__empty">'
				. Icon::generate('comments')
				. '<span>' . self::escape($empty) . '</span>'
				. '</div>';
		}

		return '<section class="ui-chat" role="log" aria-live="polite" data-scroll-to-end="true">'
			. implode('', $items)
			. '</section>';
	}

	/** Templates let JavaScript render an optimistic turn without owning UI markup. */
	public static function templates(string $assistant_label = 'Assistant', string $user_label = 'You'): string
	{
		$assistant_label = trim($assistant_label) ?: 'Assistant';
		$user_label = trim($user_label) ?: 'You';
		$user = '<article class="ui-chat__message ui-chat__message--user" data-chat-optimistic="true">'
			. '<div class="ui-chat__avatar" aria-hidden="true">' . Icon::generate('user') . '</div>'
			. '<div class="ui-chat__turn">'
			. '<div class="ui-chat__speaker">' . self::escape($user_label) . '</div>'
			. '<div class="ui-chat__content ui-chat__content--plain" data-chat-message-content></div>'
			. '<div class="ui-chat__attachments d-none" data-chat-message-attachments></div>'
			. '</div>'
			. '</article>';
		$assistant = '<article class="ui-chat__message ui-chat__message--assistant ui-chat__message--typing" data-chat-optimistic="true">'
			. '<div class="ui-chat__avatar" aria-hidden="true">' . Icon::generate('sparkles') . '</div>'
			. '<div class="ui-chat__turn">'
			. '<div class="ui-chat__speaker">' . self::escape($assistant_label) . '</div>'
			. '<div class="ui-chat__content">'
			. '<span class="ui-chat__typing" role="status" aria-label="Waiting for response">'
			. '<span></span><span></span><span></span>'
			. '</span>'
			. '</div>'
			. '</div>'
			. '</article>';

		$attachment = '<span class="ui-chat__attachment">'
			. Icon::generate('paperclip')
			. '<span class="ui-chat__attachment-name" data-chat-attachment-name></span>'
			. '<small class="ui-chat__attachment-size" data-chat-attachment-size></small>'
			. '</span>';
		$selected_attachment = '<span class="ui-chat__attachment ui-chat__attachment--selected">'
			. Icon::generate('paperclip')
			. '<span class="ui-chat__attachment-name" data-chat-attachment-name></span>'
			. '<small class="ui-chat__attachment-size" data-chat-attachment-size></small>'
			. Button::generate([
				'type' => 'button',
				'title' => '',
				'alt' => 'Remove attachment',
				'icon' => 'xmark',
				'basic' => true,
				'colour' => 'secondary',
				'size' => 's',
				'ladda' => false,
				'class' => [
					'ui-chat__attachment-remove',
				],
				'data' => [
					'chat-attachment-remove' => true,
				],
			])
			. '</span>';

		return '<template data-chat-template="user">' . $user . '</template>'
			. '<template data-chat-template="assistant">' . $assistant . '</template>'
			. '<template data-chat-template="attachment">' . $attachment . '</template>'
			. '<template data-chat-template="selected-attachment">' . $selected_attachment . '</template>';
	}

	public static function attachmentControls(string $input_id, string $list_id): string
	{
		return '<div id="' . self::escape($list_id) . '" class="ui-chat__attachments ui-chat__attachments--selected d-none" data-chat-attachment-list></div>'
			. '<div class="ui-chat__attachment-error d-none" data-chat-attachment-error role="alert"></div>'
			. '<input id="' . self::escape($input_id) . '" class="visually-hidden" type="file" name="attachment[]" multiple data-chat-attachment-input>';
	}

	private static function messageAttachments(array $message): array
	{
		$metadata = $message['raw_response'] ?? [];
		if(is_string($metadata)){
			try {
				$metadata = json_decode($metadata, true, 32, JSON_THROW_ON_ERROR);
			}
			catch(\Throwable){
				$metadata = [];
			}
		}
		if(!is_array($metadata) || !is_array($metadata['attachments'] ?? NULL)){
			return [];
		}

		return array_values(array_filter(
			$metadata['attachments'],
			static fn($attachment): bool => is_array($attachment) && trim((string)($attachment['name'] ?? '')) !== ''
		));
	}

	private static function attachmentList(array $attachments): string
	{
		if(!$attachments){
			return '';
		}

		$html = [];
		foreach($attachments as $attachment){
			$html[] = '<span class="ui-chat__attachment">'
				. Icon::generate('paperclip')
				. '<span class="ui-chat__attachment-name">' . self::escape($attachment['name'] ?? 'Attachment') . '</span>'
				. (!empty($attachment['bytes'])
					? '<small class="ui-chat__attachment-size">' . self::escape(self::bytes((int)$attachment['bytes'])) . '</small>'
					: '')
				. '</span>';
		}

		return '<div class="ui-chat__attachments">' . implode('', $html) . '</div>';
	}

	private static function bytes(int $bytes): string
	{
		if($bytes >= 1024 * 1024){
			return round($bytes / (1024 * 1024), 1) . ' MB';
		}
		if($bytes >= 1024){
			return round($bytes / 1024) . ' KB';
		}

		return $bytes . ' B';
	}

	private static function copyButton(string $content): string
	{
		if($content === ''){
			return '';
		}

		return Copy::generate([
			'text' => $content,
			'alt' => 'Copy Analyst message',
			'class' => [
				'ui-chat__copy',
			],
		]) ?: '';
	}

	private static function escape(string $value): string
	{
		return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	private static function markdown(string $value): string
	{
		$parsedown = new \Parsedown();
		$parsedown->setSafeMode(true);
		$html = $parsedown->text($value);
		return str_replace('<table>', '<table class="table">', $html);
	}
}
