<?php


namespace App\UI\Form;


use App\Common\str;
use App\UI\Button;

/**
 * Class Textarea
 * @package App\UI\Form
 */
class Textarea extends Field implements FieldInterface {

	/**
	 * Returns a textarea HTML.
	 *
	 * @param array $a
	 *
	 * @return string
	 */
	public static function generateHTML (array $a) {
		extract($a);
		$html_before = $a['html_before'] ?? NULL;

		# Label
		$label = self::getLabel($label, $title, $name, $id, $for);

		$rows = $rows ?: 2;

		# Disabled
		if($disabled){
			$disabled = str::getAttrTag("disabled", "disabled");
			$disabled_class = "disabled";
		}

		# Class
		$class_array = str::getAttrArray($class, ["form-control", $disabled_class], $only_class);

		# Validation
		self::setValidationData($a, $class_array);

		# Set dependency data
		self::setDependencyData($a);

		# Class string
		$class = str::getAttrTag("class", $class_array);

		# Input group
		$parent_id = str::getAttrTag("id", $parent_id);
		$parent_class = str::getAttrTag(
			"class",
			str::getAttrArray($parent_class, "input-group", $only_parent_class)
		);
		$parent_style = str::getAttrTag("style", $parent_style);

		# Field wrapper
		$grand_parent_id = str::getAttrTag("id", $grand_parent_id);
		$grand_parent_class = str::getAttrTag(
			"class",
			str::getAttrArray($grand_parent_class, "mb-3", $only_grand_parent_class)
		);
		$grand_parent_style = str::getAttrTag("style", $grand_parent_style);

		# Style
		$style = str::getAttrTag("style", $style);

		# Placeholder
		$placeholder = str::getAttrTag("placeholder", self::getPlaceholder($placeholder));

		# Description
		$desc = self::getDesc($desc);

		# Data
		$data = self::getData($a);

		# Buttons
		$pre_button = Button::generate($pre_button);
		$post_button = Button::generate($post_button);

		# Script
		$script = str::getScriptTag($a['script']);
		//$a['script'] may be updated by getData

		# Misc
		$title = str::getAttrTag("title", $alt);
		$autocomplete = str::getAttrTag("autocomplete", $autocomplete);

		return /** @lang HTML */ <<<EOF
<div{$grand_parent_id}{$grand_parent_class}{$grand_parent_style}>
	{$label}
	{$html_before}
	<div{$parent_id}{$parent_class}{$parent_style}>
		{$pre_button}
		<textarea
			id="{$id}"
			name="{$name}"
			rows="{$rows}"
			{$class}
			{$style}
			{$placeholder}
			{$title}
			{$disabled}
			{$autocomplete}
			{$data}
		>{$value}</textarea>
		{$post_button}
	</div>
	{$desc}
	{$script}
</div>
EOF;
	}
}
