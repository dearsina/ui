<?php

namespace App\UI;

use App\Common\str;

/** Compact citations with an interactive source preview; content is always escaped. */
final class SourceReference {
	/** Render untrusted Markdown with links represented by compact, consistently numbered citations. */
	public static function markdown(string $text, array &$numbers, bool $inline = false): string
	{
		$parser = new class($numbers) extends \Parsedown {
			private array $numbers;

			public function __construct(array &$numbers) { $this->numbers =& $numbers; }

			protected function inlineLink($Excerpt)
			{
				$link = parent::inlineLink($Excerpt);
				// Models sometimes put whitespace between the link label and its destination.
				if(!$link && preg_match('/^(\[[^\]\r\n]+\])(\s+)(?=\(https?:\/\/)/i', $Excerpt['text'], $match)){
					$Excerpt['text'] = substr_replace($Excerpt['text'], '', strlen($match[1]), strlen($match[2]));
					$link = parent::inlineLink($Excerpt);
					if($link) $link['extent'] += strlen($match[2]);
				}
				return $link;
			}

			protected function element(array $Element)
			{
				$name = $Element['name'] ?? '';
				if($name === 'a' || $name === 'img'){
					$url = (string)($Element['attributes'][$name === 'img' ? 'src' : 'href'] ?? '');
					if(filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)){
						if(!isset($this->numbers[$url])) $this->numbers[$url] = $this->numbers ? max($this->numbers) + 1 : 1;
						$title = $Element['attributes']['title'] ?? $Element['attributes']['alt'] ?? $Element['handler']['argument'] ?? $Element['text'] ?? '';
						return SourceReference::generate($url, $this->numbers[$url], is_string($title) ? $title : '');
					}
					// Unsafe links remain text, and proposed remote images never load automatically.
					$Element['name'] = 'span';
					if($name === 'img') $Element['text'] = $Element['attributes']['alt'] ?? '';
					unset($Element['attributes']);
				}
				return parent::element($Element);
			}
		};
		$parser->setSafeMode(true);
		$parser->setBreaksEnabled(true);
		return $inline ? $parser->line($text) : $parser->text($text);
	}

	public static function generate(string $url, int $number, string $title = ''): string
	{
		if(!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) return '';
		$number = max(1, $number);
		$title = trim($title);
		if($title === '' || $title === $url) $title = 'Source ' . $number;
		$id = str::id('source-reference');
		$url = self::escape($url);
		$title = self::escape($title);
		return '<span class="ui-source-reference" data-ui-source-reference>'
			. '<a class="ui-source-reference__trigger" href="' . $url . '" target="_blank" rel="noopener noreferrer" aria-label="Source ' . $number . ': ' . $title . '">[' . $number . ']</a>'
			. '<template><div id="' . $id . '" class="ui-source-reference__content">'
			. '<strong>' . $title . '</strong><a class="ui-source-reference__url" href="' . $url . '" target="_blank" rel="noopener noreferrer">' . $url . '</a>'
			. '<div class="d-flex justify-content-between align-items-center gap-2 mt-2">'
			. '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">Open source</a>'
			. '<button type="button" class="btn btn-sm btn-basic btn-primary clipboard" data-clipboard-text="' . $url . '">Copy URL</button>'
			. '</div></div></template></span>';
	}

	private static function escape(string $value): string
	{
		return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}
}
