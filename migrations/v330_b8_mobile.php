<?php

/**
* @package Board3 Portal v3.3
* @copyright 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*/

namespace board3\portal\migrations;

use phpbb\db\migration\migration;

class v330_b8_mobile extends migration
{
	public static function depends_on(): array
	{
		return ['\board3\portal\migrations\v330_b8'];
	}

	public function update_data(): array
	{
		return [
			['config.add', ['board3_mobile_bar', 1]],
			['config.add', ['board3_resume', 1]],
			['config.add', ['board3_app', 1]],
			['config.add', ['board3_app_icon', '']],
			['config.update', ['board3_portal_version', '3.3.0-b8']],
		];
	}
}
