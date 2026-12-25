<?php

/**
* @package Board3 Portal v3.3
* @copyright 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*/

namespace board3\portal\migrations;

use phpbb\db\migration\migration;

class v330_b9_mobile extends migration
{
	public static function depends_on(): array
	{
		return ['\board3\portal\migrations\v330_b8_mobile'];
	}

	public function update_data(): array
	{
		return [
			// The bar has not been shown with the classic layout before
			['if', [
				!$this->config['board3_mobile_menu'],
				['config.update', ['board3_mobile_bar', 0]],
			]],
			['config.update', ['board3_portal_version', '3.3.0-b9']],
		];
	}
}
