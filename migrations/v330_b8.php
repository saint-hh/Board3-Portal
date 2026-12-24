<?php

/**
* @package Board3 Portal v3.3
* @copyright 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*/

namespace board3\portal\migrations;

use phpbb\db\migration\migration;

class v330_b8 extends migration
{
	public static function depends_on(): array
	{
		return ['\board3\portal\migrations\v330_b7'];
	}

	public function update_schema(): array
	{
		return [
			'add_columns' => [
				$this->table_prefix . 'portal_modules' => [
					// 0 = side columns are moved to the menu, all other modules stay on the page
					'module_mobile'	=> ['TINT:1', 0],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_columns' => [
				$this->table_prefix . 'portal_modules' => [
					'module_mobile',
				],
			],
		];
	}

	public function update_data(): array
	{
		return [
			['config.add', ['board3_mobile_menu', 1]],
			['config.update', ['board3_portal_version', '3.3.0-b8']],
		];
	}
}
