<?php

namespace App\UI;

/** @deprecated Use Agent::footer(); retained for existing UI-library consumers. */
final class AgentFooter {

	/** Delegate to the single shared agent presentation implementation. */
	public static function generate(array $left, array $right, array $settings = []): string
	{
		return Agent::footer($left, $right, $settings);
	}
}
