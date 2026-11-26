<?php

namespace App\UI;

use App\Common\str;
use App\UI\AgGrid\AgGrid;
use App\UI\Modal\Modal;

/** Reusable lazy-loaded viewer for tabular values extracted from documents. */
final class ExtractedTable
{
	public static function button(string $rel_table, ?string $rel_id, string $action, array $vars = [], int $row_count = 0): string
	{
		$button = Button::generate([
			'title' => 'View table',
			'icon' => 'table',
			'type' => 'button',
			'tag_type' => 'button',
			'size' => 's',
			'basic' => true,
			'colour' => 'primary',
			'ladda' => false,
			'data' => [
				'extracted-table' => true,
				'extracted-table-rel-table' => $rel_table,
				'extracted-table-rel-id' => $rel_id,
				'extracted-table-action' => $action,
				'extracted-table-vars' => $vars,
			],
		]);

		return '<div class="d-flex align-items-center flex-wrap gap-2">' . $button
			. '<span class="small text-muted">' . $row_count . ' ' . ($row_count === 1 ? 'row' : 'rows') . '</span></div>';
	}

	public static function modal(array $field, array $spec): string
	{
		$columns = [];
		$rows = [];
		foreach($spec['columns'] ?? [] as $column){
			$id = (string)($column['id'] ?? '');
			if($id === '') continue;
			$data_type = (string)($column['data_type'] ?? 'string');
			$grid_column = [
				'field' => $id,
				'header' => (string)($column['title'] ?? $id),
				'type' => in_array($data_type, ['decimal', 'integer'], true) ? 'number' : $data_type,
				'min_width' => 140,
				'flex' => 1,
			];
			if($data_type === 'decimal') $grid_column['settings'] = [];
			$columns[] = $grid_column;
		}
		foreach(is_array($field['value'] ?? NULL) ? $field['value'] : [] as $source_row){
			if(!is_array($source_row)) continue;
			$row = [];
			foreach($spec['columns'] ?? [] as $column){
				$id = (string)($column['id'] ?? '');
				if($id === '') continue;
				$value = $source_row[$id] ?? NULL;
				if(($column['data_type'] ?? '') === 'decimal' && is_numeric($value)) $value = (float)$value;
				if(($column['data_type'] ?? '') === 'integer' && is_numeric($value)) $value = (int)$value;
				$row[$id] = $value;
			}
			$rows[] = $row;
		}

		$id = 'extracted-table-' . str::uuid();
		$grid = new AgGrid($id . '-grid');
		$grid->setColumns($columns);
		$grid->setRows($rows);
		$grid->setHeight('100%');
		$modal = new Modal([
			'id' => $id . '-modal',
			'size' => 'xl',
			'parent_class' => ['extracted-table-modal'],
			'resize' => false,
			'dismissible' => true,
			'draggable' => true,
			'resizable' => true,
			'header' => [
				'title' => htmlspecialchars((string)($field['title'] ?? $spec['title'] ?? 'Extracted table'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
			],
			'body' => [
				'html' => $grid->getHtml(),
				'class' => ['extracted-table-modal__body', 'p-0'],
			],
		]);

		return $modal->getHTML();
	}
}
