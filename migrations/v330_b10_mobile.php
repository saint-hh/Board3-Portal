<?php

/**
* @package Board3 Portal v3.3
* @copyright 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*/

namespace board3\portal\migrations;

use phpbb\db\migration\migration;

class v330_b10_mobile extends migration
{
	public static function depends_on(): array
	{
		return ['\board3\portal\migrations\v330_b9_mobile'];
	}

	public function update_schema(): array
	{
		return [
			'add_columns' => [
				$this->table_prefix . 'users' => [
					// IDs of the forums that are not shown on the page with new posts
					'user_b3p_feed_hide'	=> ['TEXT', ''],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_columns' => [
				$this->table_prefix . 'users' => [
					'user_b3p_feed_hide',
				],
			],
		];
	}

	public function update_data(): array
	{
		return [
			['config.add', ['board3_mobile_post', 1]],
			['config.add', ['board3_viewer', 1]],
			['config.update', ['board3_portal_version', '3.3.0-b10']],
		];
	}
}
