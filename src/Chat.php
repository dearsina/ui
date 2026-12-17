<?php

namespace App\UI;

/**
 * Server-rendered conversational transcript with a neutral, OpenAI-style
 * reading layout. Message Markdown is rendered in Parsedown safe mode.
 */
final class Chat {
	/** Standard one-line, auto-growing agent composer, with optional file attachments. */
	public static function composer(string $id, array $settings = []): array
	{
		$attachments = (bool)($settings['attachments'] ?? false);
		$input_id = $settings['attachment_input_id'] ?? $id . '-attachments';
		$list_id = $settings['attachment_list_id'] ?? $id . '-attachment-list';
		$disabled = (bool)($settings['disabled'] ?? false);
		unset($settings['attachments'], $settings['attachment_input_id'], $settings['attachment_list_id']);
		$field = [
			'id' => $id, 'name' => 'message', 'type' => 'textarea', 'rows' => 1,
			'label' => ['title' => 'Message', 'class' => ['visually-hidden']],
			'placeholder' => 'Message the agent...',
			'parent_class' => ['ui-chat-composer'],
			'grand_parent_class' => ['ui-chat-composer__field'], 'only_grand_parent_class' => true,
			'row_class' => ['ui-chat-composer-row'],
			'post_button' => self::sendButton($disabled),
			'data' => ['auto-grow' => true, 'chat-message' => true, 'submit-on-enter' => true],
			'validation' => false, 'autocomplete' => 'off', 'disabled' => $disabled,
		];
		if($attachments){
			$field['html_before'] = self::attachmentControls($input_id, $list_id);
			$field['pre_button'] = self::attachButton($disabled);
		}
		return array_replace_recursive($field, $settings);
	}

	public static function sendButton(bool $disabled = false): array
	{
		return ['type' => 'submit', 'title' => '', 'alt' => 'Send message', 'icon' => 'paper-plane',
			'colour' => 'primary', 'size' => 's', 'ladda' => false, 'disabled' => $disabled,
			'class' => ['ui-chat-composer__send']];
	}

	public static function attachButton(bool $disabled = false): array
	{
		return ['type' => 'button', 'title' => '', 'alt' => 'Attach files', 'icon' => 'paperclip',
			'basic' => true, 'size' => 's', 'ladda' => false, 'disabled' => $disabled,
			'class' => ['ui-chat-composer__attach'], 'data' => ['chat-attachment-trigger' => true]];
	}

	public static function generate(array $messages, array $settings = []): string
	{
		$assistant_label = trim((string)($settings['assistant_label'] ?? 'Assistant')) ?: 'Assistant';
		$user_label = trim((string)($settings['user_label'] ?? 'You')) ?: 'You';
		$empty = trim((string)($settings['empty'] ?? 'Start a conversation.')) ?: 'Start a conversation.';
		$items = [];
		foreach($messages as $index => $message){
            if(($message['role'] ?? '') === 'context_change'){
                $items[] = '<div class="ui-chat__context-change alert alert-warning small rounded-0 border-start-0 border-end-0 mb-0 px-3 py-2" role="note">'
                    . self::escape((string)($message['content'] ?? '')) . '</div>';
                continue;
            }
			$role = ($message['role'] ?? '') === 'user' ? 'user' : 'assistant';
			$content = trim((string)($message['content'] ?? ''));
			$attachments = self::messageAttachments($message);
			if($content === '' && !$attachments)
				continue;
			$label = $role === 'user'
				? (trim((string)($message['speaker'] ?? $user_label)) ?: $user_label)
				: $assistant_label;
			$icon = $role === 'user' ? Icon::generate('user') : self::assistantAvatar($settings);
			$items[] = '<article class="ui-chat__message ui-chat__message--' . $role . '">'
				. '<div class="ui-chat__avatar" aria-hidden="true">' . $icon . '</div>'
				. '<div class="ui-chat__turn">'
				. '<div class="ui-chat__speaker">' . self::escape($label) . '</div>'
				. ($content !== '' ? '<div class="ui-chat__content">' . self::markdown($content) . '</div>' : '')
				. (!empty($message['context']) && is_array($message['context']) ? self::context($message['context'], $message['context_title'] ?? 'Information shared with the agent', $message['context_note'] ?? '', ($settings['id'] ?? 'ui-chat') . '-context-' . $index) : '')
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

	/** Collapsed evidence attached to a particular message, outside the model's Markdown. */
	public static function context(array $context, string $title = 'Information shared with the agent', string $note = '', ?string $id = NULL): string
	{
		$values = self::contextValues($context);
		if($values === '' && $note === '') return '';
		return '<div class="ui-chat__context">' . Accordion::generate([
			'id' => $id, 'header' => self::escape($title), 'show' => false,
			'body' => ['html' => ($note !== '' ? '<p class="small text-muted">' . self::escape($note) . '</p>' : '') . $values],
		]) . '</div>';
	}

	private static function contextValues(array $values): string
	{
		$html = '';
		foreach($values as $key => $value){
			$label = is_int($key) ? (string)($key + 1) : ucfirst(str_replace('_', ' ', $key));
			if(is_array($value)){
				$display = self::contextValues($value);
				if($display === '') continue;
			}
			else {
				if($value === NULL || (is_string($value) && trim($value) === '')) continue;
				$text = is_bool($value) ? ($value ? 'true' : 'false') : (string)$value;
				$display = self::escape($text);
				if(filter_var($text, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($text, PHP_URL_SCHEME)), ['https', 'http'], true)){
					$display = '<a href="' . self::escape($text) . '" target="_blank" rel="noopener noreferrer">' . $display . '</a>';
				}
			}
			$html .= '<div><dt>' . self::escape($label) . '</dt><dd>' . $display . '</dd></div>';
		}
		return $html === '' ? '' : '<dl class="ui-chat__context-data">' . $html . '</dl>';
	}

	/** Templates let JavaScript render an optimistic turn without owning UI markup. */
	public static function templates(string $assistant_label = 'Assistant', string $user_label = 'You', array $settings = []): string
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
			. '<div class="ui-chat__avatar" aria-hidden="true">' . self::assistantAvatar($settings) . '</div>'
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

	/** Render the same bounded raster avatar in retained turns and the typing template. */
	private static function assistantAvatar(array $settings): string
	{
		$photo = $settings['assistant_photo'] ?? '';
		if(is_string($photo) && strlen($photo) <= 350000
			&& preg_match('/^data:image\/(?:png|jpeg|webp);base64,[A-Za-z0-9+\/]+=*$/D', $photo)){
			return '<img src="' . self::escape($photo) . '" alt="" class="ui-chat__avatar-image rounded-circle"'
				. ' style="width:100%;height:100%;object-fit:cover;display:block">';
		}
		if(array_key_exists('assistant_photo', $settings)){
			$name = trim((string)($settings['assistant_label'] ?? 'Assistant')) ?: 'Assistant';
			preg_match('/^\X/u', $name, $initial);
			return '<span class="ui-chat__avatar-initial">' . self::escape($initial[0] ?? 'A') . '</span>';
		}
		return Icon::generate('sparkles');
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

		return Button::generate([
            'tag_type' => 'button',
			'type' => 'button',
			'title' => '',
			'icon' => 'copy',
			'copy' => $content,
			'alt' => 'Copy response',
			'basic' => true,
			'size' => 's',
			'ladda' => false,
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
		$parsedown = new class extends \Parsedown {
			protected function element(array $Element)
			{
				if(($Element['name'] ?? '') === 'a'){
					$Element['attributes']['target'] = '_blank';
					$Element['attributes']['rel'] = 'noopener noreferrer';
				}
				return parent::element($Element);
			}
		};
		$parsedown->setSafeMode(true);
		$html = $parsedown->text($value);
		return str_replace('<table>', '<table class="table">', $html);
	}
}
