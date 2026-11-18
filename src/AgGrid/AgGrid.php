<?php

namespace App\UI\AgGrid;

use App\Common\str;

/**
 * Class AgGrid
 *
 * Generates an Ag-Grid HTML container with specified columns, data, and height.
 */
class AgGrid {
	public const DEFAULT_THEME = "ag-theme-quartz";
	public const TYPE_BUTTONS = 'buttons';
	public const TYPE_HTML = 'html';

	private array $columns = [];

	private array $data = [];
	private ?array $rows = NULL;
	private ?array $cell_update_request = NULL;
	private string $id;

	/**
	 * The height of the grid.
	 * Defaults to 400px.
	 *
	 * @var string
	 */
	private string $height = "400px";
	public function __construct(?string $id = NULL)
	{
		$this->setId($id);
	}

	/**
	 * Sets the ID of the grid. If no ID is provided, a unique one is generated.
	 *
	 * @param string|null $id
	 *
	 * @return void
	 */
	private function setId(?string $id)
	{
		if($id){
			$this->id = $id;
		} else {
			$this->id = "ag-grid-".str::uuid();
		}
	}

	/**
	 * Gets the ID of the grid.
	 *
	 * @return string
	 */
	public function getId(): string
	{
		return $this->id;
	}

	/**
	 * Sets the columns of the grid.
	 *
	 * @param array $columns
	 *
	 * @return void
	 */
	public function setColumns(array $columns): void
	{
		$this->columns = $columns;
	}

	public function addColumn(array $column): void
	{
		$this->columns[] = $column;
	}

	/**
	 * Sets the height of the grid.
	 *
	 * @param int|string $height
	 *
	 * @return void
	 */
	public function setHeight($height): void
	{
		if(is_numeric($height)){
			$height .= "px";
		}

		$this->height = (string)$height;
	}

	/**
	 * Must include hash keys so that data can be requested.
	 *
	 * @param array $data
	 *
	 * @return void
	 */
	public function setDataArray(array $data): void
	{
		$this->data = $data;
		$this->rows = NULL;
	}

	/** Configure the established AJAX-backed AG Grid request contract. */
	public function setRequest(string $rel_table, string $rel_id, string $action, array $vars = []): void
	{
		$vars['id'] = $vars['id'] ?? $this->getId();
		$this->setDataArray([
			'rel_table' => $rel_table,
			'rel_id' => $rel_id,
			'action' => $action,
			'vars' => $vars,
		]);
	}

	/** Use rows already available to PHP instead of making a second AJAX request. */
	public function setRows(?array $rows): void
	{
		$this->rows = $rows;
		$this->data = [];
	}

	/**
	 * Save editable cells through the established AJAX request contract.
	 * Row and column identifiers plus the old/new values are appended in JS.
	 */
	public function setCellUpdateRequest(string $rel_table, string $rel_id, string $action, array $vars = []): void
	{
		$this->cell_update_request = [
			'rel_table' => $rel_table,
			'rel_id' => $rel_id,
			'action' => $action,
			'vars' => $vars,
		];
	}

	/**
	 * Generates the HTML for the Ag-Grid container.
	 *
	 * @return string
	 */
	public function getHtml(): string
	{
		$data = $this->data;
		# Convert columns and optional inline rows to base64 JSON so values cannot
		# interfere with HTML attributes. Request-backed grids keep their existing
		# rel_table/rel_id/action/vars data contract unchanged.
		$data['grid-columns'] = self::encodeData(array_values($this->columns));
		if($this->rows !== NULL){
			$data['grid-rows'] = self::encodeData(array_values($this->rows));
		}
		if($this->cell_update_request !== NULL){
			$data['grid-cell-update'] = self::encodeData($this->cell_update_request);
		}
		// We're doing this to avoid any issues with special characters in the JSON breaking the HTML

		$id = str::getAttrTag("id", $this->getId());
		$class = str::getAttrTag("class", [self::DEFAULT_THEME]);
		$style = str::getAttrTag("style", ["height: {$this->height};"]);
		$data = str::getDataAttr($data);

		return "<div{$id}{$class}{$style}{$data}></div>";
	}

	/** Render a grid that fills a flex-based card or modal body. */
	public function getFlexHtml(): string
	{
		return '<div style="display:flex;flex:1 1 auto;flex-direction:column;min-height:0;">'
			. '<div style="flex:1 1 auto;min-height:0;">' . $this->getHtml() . '</div>'
			. '</div>';
	}

	/** Shared row-count footer used by request-backed grids. */
	public static function getFooterHtml(string $grid_id, ?string $description = NULL): string
	{
		$count_html = '<div id="' . htmlspecialchars("{$grid_id}-footer", ENT_QUOTES, 'UTF-8')
			. '" class="text-muted" style="font-size:0.85rem;line-height:1.4;">&nbsp;</div>';
		if(!$description){
			return $count_html;
		}

		return '<div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;font-size:0.85rem;line-height:1.4;">'
			. $count_html
			. '<div style="color:#64748b;">' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '</div>'
			. '</div>';
	}

	private static function encodeData(array $data): string
	{
		return base64_encode(json_encode(
			$data,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
		));
	}
}
