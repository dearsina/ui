<?php

namespace App\UI;

use App\Common\str;
use App\UI\Modal\Modal;
use App\UI\Tab\Tabs;

/** Shared agent window with a fixed composer and optional tabs whose bodies scroll independently. */
final class Agent {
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
