<?php


namespace App\UI\Form;


use App\Common\Hash;
use App\Common\Log;
use App\Common\str;
use App\Language\Language;
use App\Translation\Translator;
use App\UI\Button;
use App\UI\Grid;

/**
 * Class Form
 *
 * Generates form HTML.
 *
 * @package App\UI\Form
 */
class Form {
	/**
	 * The ID of the form
	 * @var string
	 */
	private $id;

	/**
	 * @var Hash
	 */
	private $hash;

	/**
	 * @var array
	 */
	private $fields;

	/**
	 * @var array
	 */
	private $buttons;

	/**
	 * @var string
	 */
	private $script;

	/**
	 * @var array
	 */
	private $class;

	/**
	 * @var array
	 */
	private $style;

	/**
	 * The row style is applied to the root row wrapper div,
	 * that is wrapping the form fields. It's completely optional.
	 *
	 * @var mixed
	 */
	private mixed $row_style = [];

	/**
	 * Meta properties.
	 * @var string
	 */
	private $action;
	private $rel_table;
	private $rel_id;
	private $callback;
	private $modal;
	private $data;

	/**
	 * If set, will translate every form and button to that language.
	 *
	 * @var mixed
	 */
	private ?string $language_id = NULL;


	/**
	 * Form constructor.
	 * ```
	 * $form = new Form([
	 *    "action" => "insert",
	 *    "rel_table" => NULL,
	 *    "rel_id" => NULL,
	 *    "fields" => $fields,
	 *    "buttons" => $buttons
	 * ]);
	 * ```
	 *
	 * @param null $a
	 */
	public function __construct($a = NULL)
	{
		$this->hash = Hash::getInstance();

		# Empty form
		if(!is_array($a)){
			return true;
		}

		extract($a);

		# Form ID
		$this->setId($id);
		// Every form must have an ID

		# Meta fields
		$this->language_id = $language_id;
		$this->action = $action;
		$this->rel_table = $rel_table;
		$this->rel_id = $rel_id;
		$this->callback = $callback;

		# Data field
		$this->data = $data;

		# Is it in a modal?
		$this->modal = $modal;

		# Is it in a card?
		$this->card = $card;

		# Fields
		$this->setFields($fields);

		# Buttons
		$this->setButtons($buttons);

		# Script
		$this->setScript($script);

		# Encryption required?
		$this->setEncrypt($encrypt);

		# Class
		$this->class = str::getAttrArray($class, [], $only_class);

		# Style
		$this->style = str::getAttrArray($style, []);

		# The row style is for the row wrapper for the fields
		$this->row_style = $row_style;

		return true;
	}

	/**
	 * Sets scripts
	 *
	 * @param string $script
	 *
	 * @return bool
	 */
	function setScript($script)
	{
		//		$this->script = /** @lang ECMAScript 6 */<<<EOF
		//
		//var {$this->getId()}_form_is_valid = $("#{$this->getId()}").validate(validationSettings);
		//$('#{$this->getId()}').submit(function(event){
		//    event.preventDefault();
		//    if({$this->getId()}_form_is_valid.form()){
		//		submitForm(event, "{$this->getId()}");
		//    } else {
		//        Ladda.stopAll();
		//    }
		//});
		//
		//EOF;
		if($script){
			$this->script = $script;
		}

		//		if($only_script){
		//			$this->script = $only_script;
		//		}

		return true;
	}

	/**
	 * Add buttons to the form.
	 * Can be a single button.
	 *
	 * @param $buttons
	 *
	 * @return bool
	 */
	public function setButtons($buttons)
	{
		if(!$buttons){
			return true;
		}
		if(str::isNumericArray($buttons)){
			foreach($buttons as $button){
				$this->buttons[] = $button;
			}
		}
		else {
			$this->buttons[] = $buttons;
		}
		return true;
	}

	/**
	 * Add fields to the form.
	 * Can be a single field,
	 * or a numeric array of many fields
	 *
	 * @param array|bool|NULL $fields
	 *
	 * @return void
	 */
	public function setFields($fields): void
	{
		# If fields is set to false, remove all previous fields
		if($fields === false){
			$this->fields = [];
			return;
		}

		# If fields is NULL or empty, do nothing
		if(!$fields){
			return;
		}

		# If many fields are passed, add them all
		if(str::isNumericArray($fields)){
			foreach($fields as $field){
				$this->fields[] = $field;
			}
			return;
		}

		# If one field is passed, add that one field
		$this->fields[] = $fields;
	}

	/**
	 * If form fields are to be encrypted before being sent,
	 * include a "encrypt" => [] with names of all the fields.
	 *
	 * This is to prevent the unencrypted field value from being stored in
	 * access logs, error logs and audit trails.
	 *
	 * @param null $encrypt
	 *
	 * @return bool
	 */
	public function setEncrypt($encrypt = NULL): bool
	{
		if(!$encrypt){
			return false;
		}
		$encrypt = is_array($encrypt) ? $encrypt : [$encrypt];

		# Create a key pair (public and private keys)
		$keypair = sodium_crypto_box_keypair();

		# Grab a hex of the public key
		$public_key = sodium_bin2hex(sodium_crypto_box_publickey($keypair));

		# Store the key pair in a session variable
		$_SESSION['pgp'][$public_key] = $keypair;

		# Store the public key as a form field
		$this->setFields([
			"type" => "hidden",
			"name" => "meta_public_key",
			"value" => $public_key,
		]);

		# Store the names of the fields to encrypt, as its own form field
		$this->setFields([
			"type" => "hidden",
			"name" => "meta_encrypt",
			"value" => json_encode($encrypt),
		]);

		return true;
	}

	/**
	 * Given an array of vars (returned from a form),
	 * will decrypt those fields that require it.
	 *
	 * Assumes the user who instigated the form is the same
	 * that is asking for decryption, as the keys are stored
	 * in the $_SESSION.
	 *
	 * @param $vars
	 *
	 * @return bool Will return false if there is an issue.
	 * @throws \Exception
	 */
	public static function decryptVars(&$vars): bool
	{
		# Plain forms have no encryption metadata.
		if(!isset($vars['meta_public_key']) && !isset($vars['meta_encrypt'])){
			return true;
		}

		$public_key = $vars['meta_public_key'] ?? NULL;
		$encrypted_fields = $vars['meta_encrypt'] ?? NULL;
		if(!is_string($public_key) || !is_string($encrypted_fields)){
			return self::requestFormRefresh();
		}

		$keypair = $_SESSION['pgp'][$public_key] ?? NULL;
		$encrypted_fields = json_decode($encrypted_fields, true);
		if(!is_string($keypair) || !is_array($encrypted_fields)
			|| !$encrypted_fields || !array_is_list($encrypted_fields)){
			return self::requestFormRefresh();
		}

		# Only replace submitted values after every encrypted field has been verified.
		$decrypted = [];
		foreach($encrypted_fields as $key){
			if(!is_string($key) || !isset($vars[$key]) || !is_string($vars[$key])){
				return self::requestFormRefresh();
			}

			try {
				$value = sodium_crypto_box_seal_open(sodium_hex2bin($vars[$key]), $keypair);
			}
			catch(\SodiumException $e) {
				return self::requestFormRefresh();
			}

			# Authentication failures return false rather than throwing an exception.
			if($value === false){
				return self::requestFormRefresh();
			}
			$decrypted[$key] = $value;
		}

		foreach($decrypted as $key => $value){
			$vars[$key] = $value;
		}
		return true;
	}

	/**
	 * Stop an unusable encrypted submission and request a fresh form and session key.
	 *
	 * @return bool Always false so callers stop processing the submitted values.
	 */
	private static function requestFormRefresh(): bool
	{
		$hash = Hash::getInstance();
		$hash->set("reload");
		$hash->silent(false);

		Log::getInstance()->warning([
			"title" => "Form needs refreshing",
			"message" => "This form could not be decrypted. Its session or encryption data may have changed.
			The page will now refresh. Please try again.",
		]);

		return false;
	}

	/**
	 * @param $id
	 *
	 * @return string
	 */
	private function setId($id = NULL)
	{
		$this->id = $id ?: str::id("form");
		return $this->id;
	}

	/**
	 * Returns the ID either as only the ID,
	 * or as a tag.
	 *
	 * @param bool $tag If set to TRUE will return the id as a tag.
	 *
	 * @return string
	 */
	function getId($tag = NULL)
	{
		if($tag){
			return str::getAttrTag("id", $this->getId());
		}
		return $this->id ?: $this->setId();
	}

	private function tabsAreInUse(): bool
	{
		if(!$this->fields){
			return false;
		}

		foreach($this->fields as $field){
			if(!is_array($field)){
				continue;
			}

			if($field['tabs']){
				return true;
			}
		}
		return false;
	}

	/**
	 * Returns an array of form fields as HTML.
	 * Will not return any form wrapping.
	 *
	 * @param array|null $fields
	 *
	 * @return string|null
	 */
	public static function getFieldsAsHtml(?array $fields): ?string
	{
		if(!$fields){
			return NULL;
		}

		$form = new Form([
			"fields" => $fields,
		]);

		return $form->getFieldsHTML();
	}

	/**
	 * Recursive function that breaks away hidden fields to
	 * the $this->hidden_fields array and removes them
	 * from the $this->fields array.
	 *
	 * @return void
	 */
	private function breakAwayHiddenFields(?array &$fields): void
	{
		if(!$fields){
			return;
		}

		foreach($fields as $i => &$field){
			if(str::isNumericArray($field)){
				$this->breakAwayHiddenFields($field);
				continue;
			}

			# We only care about array fields, not HTML fields
			if(!is_array($field)){
				continue;
			}

			# Separate out hidden fields
			if($field['type'] == "hidden"){
				$this->hidden_fields[] = $field;
				unset($fields[$i]);
			}
		}

		# Reset the keys that may have been removed
		$fields = array_values($fields);
	}


	/**
	 * Fields are generated using the Field() class,
	 * and placed in a grid using the Grid() class.
	 *
	 * This method is merely a junction method.
	 *
	 * @param null $fields
	 *
	 * @return bool|string
	 */
	function getFieldsHTML($fields = NULL)
	{
		# Set fields ad hoc if required
		$this->setFields($fields);

		# Break away hidden fields
		$this->breakAwayHiddenFields($this->fields);

		$grid = new Grid([
			"formatter" => function(&$field){
				return Field::getHTML($field);
			},
		]);

		# Slightly hacky way to add a class to the modal tab header to allow for draggable (if enabled)
		if($this->tabsAreInUse() && $this->modal){
			$first_field = reset($this->fields);
			$this->fields = [[
				"id" => $first_field['id'],
				"class" => $first_field['class'],
				"style" => $first_field['style'],
				// If id, class and style are passed _with_ the tabs
				"tabs" => [
					"tabs" => $first_field['tabs'],
					"class" => "modal-header-draggable",
				],
			]];
		}

		# Remove blanks
		if(!$this->fields = array_filter($this->fields ?: [])){
			if(!$this->hidden_fields){
				return NULL;
			}
		}

		# Translate each field (if a language ID is provided)
		foreach($this->fields as &$field){
			if(!is_array($field)){
				continue;
			}
			if(class_exists("App\\Translation\\Translator")){
				Translator::set($field, [
					"rel_table" => "form_field",
					"to_language_id" => $this->language_id,
				]);
			}
		}

		$html = [];

		if($this->hidden_fields){
			foreach($this->hidden_fields as $hidden_field){
				$html[] = Field::getHTML($hidden_field);
			}
		}

		if($this->row_style){
			$html[] = $grid->getHTML([[
				"row_style" => $this->row_style,
				"html" => $this->fields
			]]);
		}
		else {
			$html[] = $grid->getHTML($this->fields);
		}



		return implode("", $html);
	}

	/**
	 * Prepares form buttons for being used in modals.
	 * If the modal flag is set to true, will move the buttons
	 * to the footer to make the modal more aesthetically pleasing.
	 *
	 * Needs to be here instead in the Button() class, because it uses
	 * many form attributes.
	 *
	 * @param array|string|null $a
	 */
	private function prepareButtonsForModals(&$a): void
	{
		if(str::isNumericArray($a)){
			foreach($a as $id => $button){
				$this->prepareButtonsForModals($a[$id]);
			}
		}

		if(str::isAssociativeArray($a)){
			if($a['type'] == "submit"){
				$a['form'] = $this->getId();
			}
			if(str::isNumericArray($a['split'])){
				$this->prepareButtonsForModals($a['split']);
			}
		}

		if(is_string($a)){
			if($a = Button::COMMON[$a]){
				$this->prepareButtonsForModals($a);
			}
		}
	}

	public function getModalButtonsHTML(): string
	{
		$buttons_html = Button::generate($this->buttons);

		return <<<EOF
		<div class="container">
			<div class="footer-content"></div>
			<div class="btn-float-right">
				{$buttons_html}
			</div>
		</div>
EOF;
	}

	/**
	 * Given buttons and a language ID, will set the language
	 * ID for each button.
	 *
	 * @param array|null  $buttons
	 * @param string|null $language_id
	 *
	 * @return void
	 */
	public static function setButtonLanguageId(?array &$buttons, ?string $language_id): void
	{
		if(!$language_id){
			return;
		}

		if(!$buttons){
			return;
		}

		foreach($buttons as &$button){
			if(!$button){
				continue;
			}

			if(is_string($button)){
				$button = [
					"common" => $button,
				];
			}

			$button['language_id'] = $language_id;
		}
	}

	/**
	 * A bit hacky, but works for now.
	 *
	 * @return bool|string
	 * @throws \Exception
	 * @throws \Exception
	 */
	public function getButtonsHTML()
	{
		if(!$this->buttons){
			return false;
		}

		# Add the language ID to each button
		self::setButtonLanguageId($this->buttons, $this->language_id);

		if($this->modal || $this->card){
			$this->prepareButtonsForModals($this->buttons);
		}

		$buttons_html = Button::generate($this->buttons);

		if($this->modal){
			if(is_string($this->modal)){
				$id = str::getAttrTag("id", $this->modal);
			}
			$class = $this->tabsAreInUse() ? "modal-footer-tabs" : "modal-footer";
			$buttons_html = <<<EOF
	</div>
</div>
<div class="{$class}"{$id}>
	{$this->getModalButtonsHTML()}	
	<div style="display: none;">
EOF;
		}

		if($this->card){
			$buttons_html = <<<EOF
	</div>
</div>
<div class="card-footer">
	<div class="container">
		<div class="footer-content"></div>
		<div class="btn-float-right">
			{$buttons_html}
		</div>
	</div>
	<div style="display: none;">
EOF;
		}

		return <<<EOF
<div class="btn-float-right">
	{$buttons_html}
</div>
EOF;
	}

	/**
	 * @return bool|string
	 */
	public function getScriptHTML()
	{
		return str::getScriptTag($this->script);
	}

	public function getModalBodyHTML(): string
	{
		$id = str::getAttrTag("id", $this->id);
		$class_array = str::getAttrArray($this->class, ["modal-body"]);
		$class_array[] = Language::getDirectionClass($this->language_id);
		$class = str::getAttrTag("class", $class_array);
		$style = str::getAttrTag("style", $this->style);
		$data = str::getDataAttr($this->data);

		return /** @lang HTML */ <<<EOF
<form method="POST"{$id}{$data}{$class}{$style}>
	<input type="hidden" name="meta_action" value="{$this->action}"/>
	<input type="hidden" name="meta_rel_table" value="{$this->rel_table}"/>
	<input type="hidden" name="meta_rel_id" value="{$this->rel_id}"/>
	<input type="hidden" name="callback" value="{$this->callback}"/>
	{$this->getFieldsHTML()}
</form>
{$this->getScriptHTML()}
EOF;
	}

	/**
	 * Returns the form as HTML.
	 *
	 * @return string
	 */
	public function getHTML()
	{
		$id = str::getAttrTag("id", $this->id);
		$class_array = str::getAttrArray($this->class);
		$class_array[] = Language::getDirectionClass($this->language_id);
		$class = str::getAttrTag("class", $class_array);
		$style = str::getAttrTag("style", $this->style);
		$data = str::getDataAttr($this->data);

		return /** @lang HTML */ <<<EOF
<form method="POST"{$id}{$data}{$class}{$style}>
	<input type="hidden" name="meta_action" value="{$this->action}"/>
	<input type="hidden" name="meta_rel_table" value="{$this->rel_table}"/>
	<input type="hidden" name="meta_rel_id" value="{$this->rel_id}"/>
	<input type="hidden" name="callback" value="{$this->callback}"/>
	{$this->getFieldsHTML()}
	{$this->getButtonsHTML()}
</form>
{$this->getScriptHTML()}
EOF;
	}
}