<?php


namespace App\UI;


use App\Common\href;
use App\Common\Img;
use App\Common\str;

/**
 * Builds Bootstrap list groups without requiring callers to recreate the
 * list-group wrapper or list-group-item markup.
 *
 * Group options:
 * - `items`: strings or item arrays (required).
 * - `header`: an optional structured heading with `title`, `subtitle`, and
 *   `button` definitions.
 * - `id`, `class`, `only_class`, `style`: wrapper attributes.
 * - `flush`, `horizontal`: Bootstrap list-group variants.
 * - `pre`, `post`: content rendered outside the `<ul>` through Grid.
 * - `orderable`: data attributes used by the shared sortable behaviour.
 *
 * Item options:
 * - `title`, `subtitle`, `body`, `html`: item content. `html` is trusted and
 *   must be escaped by the caller when it contains user-provided values.
 *   `post_html` is trusted content placed after the action link when a linked
 *   item also has buttons (useful for an inline editor that must not be inside
 *   the anchor).
 * - `button`: one button definition or a numeric array of definitions;
 *   ListGroup places these in its standard right-aligned button container.
 * - `active`, `disabled`, `colour`, `icon`, `image`, `badge`.
 * - `checkbox`: a structured checkbox rendered before the item content.
 * - `icon_wrapper`, `content_wrapper`, `button_wrapper`: optional attribute arrays used to wrap
 *   those regions without requiring hand-built item HTML.
 * - `button_position`: `start` (the historical default) or `end`.
 * - `data`, `class`, `style`, `id`: attributes on the item itself.
 *   Leave `only_class` unset to retain ListGroup's required classes; set it
 *   to an explicit class list to replace them. The shared attribute helper
 *   also treats `only_class => false` as “render no classes”.
 * - `hash`, `url`, `onClick`: when supplied, the item becomes an actionable
 *   `<a class="list-group-item-action">` rather than a plain `<li>`.
 *   If the same item also has `button` definitions, ListGroup keeps a `<li>`
 *   wrapper and renders the action link and buttons as siblings. This avoids
 *   invalid interactive buttons nested inside an anchor.
 *
 * Prefer the structured `title`, `body`, `button`, and `data` options over
 * placing an entire hand-built list item in `html`.
 */
class ListGroup {
	/**
	 * Given an array of items,
	 * and metadata, produce a list-group.
	 * <code>
	 * $items = [[
	 *    "html" => "Complex",
	 *    "colour" => "info",
	 *    "badge" => "999",
	 *    "hash" => "rel_table",
	 *    "active" => true,
	 *    "disabled" => true,
	 * ],
	 *    "Simple"
	 * ];
	 *
	 * # Simple
	 * ListGroup::generate($items);
	 *
	 * # Complex
	 * ListGroup::generate([
	 *    "items" => $items,
	 *      "pre" => "Text",
	 *      "post" => "Text",
	 *    "flush" => true,
	 *    "horizontal" => true,
	 *    "orderable" => [
	 *        "rel_table" => "doc_type_col_string",
	 *        "limiting_key" => "doc_type_col_id",
	 *        "limiting_val" => $doc_type_col_id,
	 *    ]
	 * ]);
	 * </code>
	 *
	 * @param array $a
	 *
	 * @return string
	 * @throws \Exception
	 */
	public static function generate(?array $a): ?string
	{
		if(!$a){
			return NULL;
		}

		$default_class = [];
		$pre = $post = $data = NULL;
		$cols = [];
		$default_class[] = "list-group";

		if(str::isNumericArray($a)){
			$a = ["items" => $a];
		}
		$a += [
			"items" => [], "pre" => NULL, "html" => NULL, "post" => NULL,
			"header" => NULL,
			"flush" => false, "horizontal" => false, "cap" => NULL,
			"formatter" => NULL, "orderable" => NULL, "id" => NULL,
			"class" => NULL, "only_class" => NULL, "style" => NULL, "script" => NULL,
		];

		if($a['pre']){
			$pre = Grid::generate(is_string($a['pre']) ? [$a['pre']] : $a['pre']);
		}
		else if($a['html']){
			$pre = Grid::generate(is_string($a['html']) ? [$a['html']] : $a['html']);
		}

		if($a['post']){
			$post = Grid::generate(is_string($a['post']) ? [$a['post']] : $a['post']);
		}

		if($a['flush']){
			$default_class[] = "list-group-flush";
		}

		if($a['horizontal']){
			if(is_string($a['horizontal'])){
				$default_class[] = "list-group-horizontal-{$a['horizontal']}";
			}
			else {
				$default_class[] = "list-group-horizontal";
			}
		}

        $html = "";

		# If there is a cap on the number of items that can be display per line
		if($a['cap'] && count($a['items']) > $a['cap']){
			while(!empty($a['items'])) {
				$col = "";
				for($i = 0; $i < $a['cap']; $i++){
					if(empty($a['items'])){
						break;
					}
					$item = array_shift($a['items']);
					if(str::isNumericArray($item)){
						$item = Grid::generate($item);
					}
					$col .= self::generateListGroupItem($item);
				}
				$cols[] = $col;
			}
			$html .= Grid::generate([$cols], $a['formatter']);
		}

		# If there is no cap (most common)
		else if(is_array($a['items'])){
			# For each item
			foreach($a['items'] as $item){

				# Generate the item if it's not in the simple items format
				if(str::isNumericArray($item)){
					// If the item itself is a numeric array (wrapped with [[ instead of [)

					# Assume it's not HTML and needs to be generated
					$item = Grid::generate($item, $a['formatter']);
				}

				# Then feed it to the list group item.
				$html .= self::generateListGroupItem($item, $a['orderable']);
			}
		}

		if($a['orderable']){
			$default_class[] = "list-group-orderable";
			$data = str::getDataAttr($a['orderable']);
		}

		# ID
		$id = str::getAttrTag("id", $a['id'] ?: str::id("list-group"));

		# Class
		$class_array = str::getAttrArray($a['class'], $default_class, $a['only_class']);
		$class = str::getAttrTag("class", $class_array);

		# Style
		$style = str::getAttrTag("style", $a['style']);

		# Script
		$script = str::getScriptTag($a['script']);

		$header = self::generateHeader($a['header']);

		return "{$pre}{$header}<ul{$id}{$class}{$style}{$data}>{$html}</ul>{$post}{$script}";
	}

	/**
	 * Generates a single list-group item.
	 *
	 * @param $item
	 *
	 * @return string
	 * @throws \Exception
	 */
	public static function generateListGroupItem($item, ?array $orderable = []): string
	{
		$default_class = [];
		$handlebars = $left_badge = $linked_with_buttons = NULL;
		if(!is_array($item)){
			$item = ["html" => $item];
		}
		$item += [
			"html" => NULL, "post_html" => NULL, "disabled" => false, "active" => false, "id" => NULL,
			"colour" => NULL, "title" => NULL, "subtitle" => NULL, "body" => NULL,
			"img" => NULL, "image" => NULL, "icon" => NULL, "badge" => NULL,
			"left_badge" => NULL, "button" => NULL, "buttons" => NULL,
			"checkbox" => NULL, "icon_wrapper" => NULL, "content_wrapper" => NULL,
			"button_wrapper" => NULL,
			"button_position" => "start",
			"class" => NULL, "only_class" => NULL, "style" => NULL, "alt" => "",
			"draggable" => false, "data" => NULL, "ondragstart" => NULL, "orderable" => NULL,
			"link_class" => NULL,
		];

		if(is_array($item['html'])){
			$item['html'] = Grid::generate($item['html']);
		}

		$default_class[] = "list-group-item";

		if($href = href::generate($item)){
			$linked_with_buttons = !empty($item['button']) || !empty($item['buttons']);
			$tag = $linked_with_buttons ? "li" : "a";
			if(!$linked_with_buttons) $default_class[] = "list-group-item-action";
		}
		else if($orderable){
			$tag = "span style=\"padding: 0.5rem 1rem;display: block;\"";
			//little bit of a fudge in the cases where the item is NOT a link, but needs to be orderable
		}
		else {
			$tag = "li";
		}

		if($item['disabled']){
			$default_class[] = "disabled";
		}

		if($item['active']){
			$default_class[] = "active";
		}

		# ID
		$id = str::getAttrTag("id", $item['id'] ?: str::id("list-group-item"));

		# Colour
		$default_class[] = $item['colour'] ? "list-group-item-{$item['colour']}" : NULL;

		# Accordion

		# Title + Subtitle + Body
		$html = $item['title'] ? self::generateTitle($item['title']) : NULL;
		$html .= $item['subtitle'] ? self::generateSubtitle($item['subtitle']) : NULL;
		$html .= $item['body'] ? self::generateBody($item['body']) : NULL;

		# HTML (After/instead of title/subtitle/body)
		$html .= $item['html'];

		# Image
		$image = Img::generate($item['img'] ?: $item['image']);

		# Icon
		$icon = Icon::generate($item['icon']);
		$icon = self::wrap($icon, $item['icon_wrapper'], 'span');

		# Badge
		if($badge = Badge::generate($item['badge'], [
			"style" => [
				"margin-left" => ".5rem",
			],
		])){
			if(is_array($item['style'])){
				if($item['style']['display'] == "flex"){
					$badge = "<div>{$badge}</div>";
					// A bit of a hack for counter display-flex
				}
			}
		}

		# Left badge (badge on the LEFT side of the item)
		if(is_array($item['left_badge'])){
			$left_badge = Badge::generate($item['left_badge'], [
				"style" => [
					"float" => "left",
				],
			]);
		}
		else if($item['left_badge']){
			$left_badge = Grid::generate([[
				"html" => $item['left_badge'],
				"row_style" => [
					"float" => "left",
				],
			]]);
		}

		# Button(s)
		$button = self::wrap(Button::get($item), $item['button_wrapper']);
		$leading_button = $item['button_position'] === 'end' ? NULL : $button;
		$trailing_button = $item['button_position'] === 'end' ? $button : NULL;

		# Optional leading selection control and a wrapper for the visual content.
		$checkbox = self::generateCheckbox($item['checkbox']);
		$content = self::wrap("{$image}{$icon}{$left_badge}{$html}{$badge}", $item['content_wrapper']);

		# Tooltips
		Tooltip::generate($item);

		# Class
		$class_array = str::getAttrArray($item['class'], $default_class, $item['only_class']);
		$class = str::getAttrTag("class", $class_array);

		# Style
		$style = str::getAttrTag("style", $item['style']);

		# Alt
		$title = str::getAttrTag("title", str_replace('"', "''", $item['alt']));
		// We have to convert the " to '' because otherwise it breaks the HTML when wrapped in JSON

		# Draggable
		$draggable = str::getAttrTag("draggable", $item['draggable'] ? "true" : NULL);

		# Data
		$data = str::getDataAttr($item['data']);

		# OnDragStart
		$ondragstart = str::getAttrTag("ondragstart", $item['ondragstart']);

		if(!empty($linked_with_buttons)){
			$link_class = str::getAttrTag("class", str::getAttrArray($item['link_class'], "list-group-item-action"));
			return <<<EOF
<li{$id}{$class}{$style}{$draggable}{$ondragstart}{$data}{$title}>{$handlebars}{$leading_button}{$checkbox}<a{$link_class}{$href}>{$content}</a>{$trailing_button}{$item['post_html']}</li>
EOF;
		}

		if($orderable){
			if($item['orderable'] !== false){
				if($item['id']){
					$class_array[] = "draggable";
					$class = str::getAttrTag("class", $class_array);
					$id = str::getAttrTag("id", $item["id"]);
					$handlebars = "<span class=\"list-group-handlebars\"></span>";
				}
			}

			return <<<EOF
<li{$id}{$class}{$style}{$draggable}{$ondragstart}{$data}{$title}>{$handlebars}{$leading_button}{$checkbox}<{$tag}{$href}>{$content}</{$tag}>{$trailing_button}{$item['post_html']}</li>
EOF;
		}

		return <<<EOF
<{$tag}{$id}{$class}{$style}{$href}{$draggable}{$ondragstart}{$data}{$title}>{$leading_button}{$checkbox}{$content}{$trailing_button}{$item['post_html']}</{$tag}>
EOF;

	}

	/** Render the optional heading which belongs to a list group. */
	private static function generateHeader($header): ?string
	{
		if(!$header){
			return NULL;
		}
		$header = is_array($header) ? $header : ['title' => $header];
		$header += [
			'title' => NULL, 'subtitle' => NULL, 'button' => NULL,
			'class' => NULL, 'only_class' => NULL, 'style' => NULL, 'data' => NULL,
			'controls_class' => NULL, 'controls_only_class' => NULL,
			'controls_alt' => NULL,
		];

		$class = str::getAttrTag('class', str::getAttrArray(
			$header['class'], ['list-group-header', 'd-flex', 'justify-content-between', 'align-items-center', 'gap-2'],
			$header['only_class']
		));
		$style = str::getAttrTag('style', $header['style']);
		$data = str::getDataAttr($header['data']);
		$title = $header['title'] !== NULL ? '<h3 class="h5 mb-1">' . $header['title'] . '</h3>' : NULL;
		$subtitle = $header['subtitle'] !== NULL ? '<p class="text-muted mb-0">' . $header['subtitle'] . '</p>' : NULL;
		$buttons = Button::multi($header['button']);
		$controls = NULL;
		if($buttons){
			$controls_class = str::getAttrTag('class', str::getAttrArray(
				$header['controls_class'], ['btn-group'], $header['controls_only_class']
			));
			$controls_alt = str::getAttrTag('aria-label', $header['controls_alt']);
			$controls = "<div{$controls_class} role=\"group\"{$controls_alt}>{$buttons}</div>";
		}

		return "<div{$class}{$style}{$data}><div>{$title}{$subtitle}</div>{$controls}</div>";
	}

	/** Render a compact checkbox intended to lead a list item. */
	private static function generateCheckbox($checkbox): ?string
	{
		if(!$checkbox){
			return NULL;
		}
		$checkbox = $checkbox === true ? [] : $checkbox;
		if(!is_array($checkbox)){
			return NULL;
		}
		$checkbox += [
			'id' => NULL, 'name' => NULL, 'value' => NULL, 'checked' => false, 'disabled' => false,
			'class' => NULL, 'only_class' => NULL, 'style' => NULL, 'data' => NULL, 'alt' => NULL,
		];
		$id = str::getAttrTag('id', $checkbox['id']);
		$name = str::getAttrTag('name', $checkbox['name']);
		$value = str::getAttrTag('value', htmlspecialchars((string)$checkbox['value'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
		$class = str::getAttrTag('class', str::getAttrArray(
			$checkbox['class'], ['form-check-input'], $checkbox['only_class']
		));
		$style = str::getAttrTag('style', $checkbox['style']);
		$data = str::getDataAttr($checkbox['data']);
		$alt = str::getAttrTag('title', $checkbox['alt']);
		$checked = $checkbox['checked'] ? ' checked' : NULL;
		$disabled = $checkbox['disabled'] ? ' disabled' : NULL;

		return "<input type=\"checkbox\"{$id}{$name}{$value}{$class}{$style}{$data}{$alt}{$checked}{$disabled}>";
	}

	/** Wrap trusted generated content in a structured element definition. */
	private static function wrap(?string $html, $wrapper, string $default_tag = 'div'): ?string
	{
		if(!$html || $wrapper === NULL || $wrapper === false){
			return $html;
		}
		$wrapper = $wrapper === true ? [] : $wrapper;
		if(!is_array($wrapper)){
			return $html;
		}
		$wrapper += [
			'tag' => $default_tag, 'id' => NULL, 'class' => NULL, 'only_class' => NULL,
			'style' => NULL, 'data' => NULL, 'attributes' => NULL,
		];
		$tag = strtolower((string)$wrapper['tag']);
		if(!in_array($tag, ['div', 'span', 'label'], true)){
			$tag = $default_tag;
		}
		$id = str::getAttrTag('id', $wrapper['id']);
		$class = str::getAttrTag('class', str::getAttrArray($wrapper['class'], NULL, $wrapper['only_class']));
		$style = str::getAttrTag('style', $wrapper['style']);
		$data = str::getDataAttr($wrapper['data']);
		$attributes = '';
		foreach((array)$wrapper['attributes'] as $name => $value){
			if(!preg_match('/^[a-z][a-z0-9_-]*$/Di', (string)$name)){
				continue;
			}
			$attributes .= str::getAttrTag((string)$name, htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
		}

		return "<{$tag}{$id}{$class}{$style}{$data}{$attributes}>{$html}</{$tag}>";
	}

	/**
	 * @param string|array|null $a
	 *
	 * @return string|null
	 * @throws \Exception
	 */
	private static function generateTitle($a): ?string
	{
		if(!$a){
			return NULL;
		}

		$a = is_array($a) ? $a : ["title" => $a];
		$a += [
			"title" => NULL, "id" => NULL, "icon" => NULL, "badge" => NULL, "button" => NULL,
			"parent_class" => NULL, "only_parent_class" => NULL, "parent_style" => NULL,
			"class" => NULL, "only_class" => NULL, "style" => NULL,
			"parent_alt" => NULL, "alt" => NULL, "data" => NULL,
		];
		$href_start = $href_end = NULL;
		Tooltip::generate($a);
		extract($a);

		$id = str::getAttrTag("id", $id);
		$icon = Icon::generate($icon);
		$badge = Badge::generate($badge);
		$button = Button::generate($button);
		$parent_class_array = str::getAttrArray($parent_class, "d-flex justify-content-between", $only_parent_class);
		$parent_class = str::getAttrTag("class", $parent_class_array);
		$parent_style = str::getAttrTag("style", $parent_style);
		$class_array = str::getAttrArray($class, "list-group-item-title", $only_class);
		$class = str::getAttrTag("class", $class_array);
		$style = str::getAttrTag("style", $style);
		$parent_alt = str::getAttrTag("title", $parent_alt);
		$alt = str::getAttrTag("title", $alt);
		$data = str::getDataAttr($data);

		if($href = href::generate($a)){
			$href_start = "<a{$href}>";
			$href_end = "</a>";
		}

		return <<<EOF
<div{$parent_class}{$parent_style}{$parent_alt}>
	<div{$id}{$class}{$style}{$alt}{$data}>
		{$href_start}{$icon}{$title}{$href_end}{$badge}{$button}
	</div>
</div>
EOF;

	}

	/**
	 * @param string|array|null $a
	 *
	 * @return string|null
	 * @throws \Exception
	 */
	private static function generateSubtitle($a): ?string
	{
		if(!$a){
			return NULL;
		}

		$a = is_array($a) ? $a : ["title" => $a];
		$a += [
			"title" => NULL, "id" => NULL, "icon" => NULL, "badge" => NULL, "button" => NULL,
			"parent_class" => NULL, "only_parent_class" => NULL, "parent_style" => NULL,
			"class" => NULL, "only_class" => NULL, "style" => NULL,
			"parent_alt" => NULL, "alt" => NULL, "data" => NULL,
		];
		$href_start = $href_end = NULL;
		Tooltip::generate($a);
		extract($a);

		$id = str::getAttrTag("id", $id);
		$icon = Icon::generate($icon);
		$badge = Badge::generate($badge);
		$button = Button::generate($button);
		$parent_class_array = str::getAttrArray($parent_class, "d-flex justify-content-between", $only_parent_class);
		$parent_class = str::getAttrTag("class", $parent_class_array);
		$parent_style = str::getAttrTag("style", $parent_style);
		$class_array = str::getAttrArray($class, "list-group-item-subtitle", $only_class);
		$class = str::getAttrTag("class", $class_array);
		$style = str::getAttrTag("style", $style);
		$parent_alt = str::getAttrTag("title", $parent_alt);
		$alt = str::getAttrTag("title", $alt);
		$data = str::getDataAttr($data);

		if($href = href::generate($a)){
			$href_start = "<a{$href}>";
			$href_end = "</a>";
		}

		return <<<EOF
<div{$parent_class}{$parent_style}{$parent_alt}>
	<h5{$id}{$class}{$style}{$alt}{$data}>
		{$href_start}{$icon}{$title}{$href_end}{$badge}{$button}
	</h5>
</div>
EOF;
	}

	private static function generateBody($a): ?string
	{
		if(!$a){
			return NULL;
		}

		$a = is_array($a) ? $a : ["body" => $a];
		$a += [
			"body" => NULL, "tag" => NULL, "id" => NULL, "button" => NULL,
			"class" => NULL, "only_class" => NULL, "style" => NULL, "only_style" => NULL,
		];
		extract($a);

		$tag = $tag ?: "p";
		$id = str::getAttrTag("id", $id);
		$button = Button::generate($button);

		# Class
		$class_array = str::getAttrArray($class, "mb-1", $only_class);
		$class = str::getAttrTag("class", $class_array);

		# Style
		$style_array = str::getAttrArray($style, [
			"letter-spacing" => "-.5px",
			"line-height" => "16pt",
		], $only_style);
		$style = str::getAttrTag("style", $style_array);

		return "<{$tag}{$id}{$class}{$style}>{$body}{$button}</{$tag}>";
	}
}
