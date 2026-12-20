<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\migrations;

class v210_rc1 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\board3\portal\migrations\v210_beta1'];
	}

	public function update_data()
	{
		return [
			['config.remove', ['board3_phpbb_menu']],
			['config.update', ['board3_portal_version', '2.1.0-rc1']],
			['custom', [[$this, 'add_clock_setting']]],
		];
	}

	/**
	 * Adds clock settings to already installed clock modules
	 */
	public function add_clock_setting()
	{
		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "portal_modules
			WHERE module_classname = '\\\board3\\\portal\\\modules\\\clock'";
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$this->config->set('board3_clock_src_' . $row['module_id'], '');
		}
		$this->db->sql_freeresult($result);
	}
}
