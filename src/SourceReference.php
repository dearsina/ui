<?php

namespace App\UI;

use App\Common\str;

/** Compact citations with an interactive source preview; content is always escaped. */
final class SourceReference {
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
