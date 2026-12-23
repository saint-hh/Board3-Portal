<?php

/**
* @package Board3 Portal v3.3
* @copyright 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*/

namespace board3\portal\migrations;

use phpbb\db\migration\migration;

class v330_b3 extends migration
{
	public static function depends_on(): array
	{
		return ['\board3\portal\migrations\v330_b2'];
	}

	public function update_schema(): array
	{
		return [
			'add_columns' => [
				$this->table_prefix . 'portal_modules' => [
					// 0 = default group of the user, this has been the behaviour of all previous versions
					'module_group_mode'	=> ['TINT:1', 0],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_columns' => [
				$this->table_prefix . 'portal_modules' => [
					'module_group_mode',
				],
			],
		];
	}

	public function update_data(): array
	{
		return [
			['config.add', ['board3_login_redirect', 0]],
			['custom', [[$this, 'add_module_settings']]],
			['config.update', ['board3_portal_version', '3.3.0-b3']],
		];
	}

	/**
	 * Add the new setting to modules that have already been added to the portal
	 */
	public function add_module_settings(): void
	{
		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "portal_modules
			WHERE module_classname = '" . $this->db->sql_escape('\board3\portal\modules\topposters') . "'";
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			if (!$this->config->offsetExists('board3_topposters_days_' . $row['module_id']))
			{
				$this->config->set('board3_topposters_days_' . $row['module_id'], 0);
			}
		}
		$this->db->sql_freeresult($result);
	}
}
