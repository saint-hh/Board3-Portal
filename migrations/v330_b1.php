<?php

/**
* @package Board3 Portal v3.3
* @copyright 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*/

namespace board3\portal\migrations;

use phpbb\db\migration\migration;

class v330_b1 extends migration
{
	public static function depends_on(): array
	{
		return ['\board3\portal\migrations\v241'];
	}

	public function effectively_installed(): bool
	{
		return $this->db_tools->sql_column_exists($this->table_prefix . 'portal_modules', 'module_hide_title')
			&& $this->config->offsetExists('board3_collapse_modules');
	}

	public function update_schema(): array
	{
		return [
			'add_columns' => [
				$this->table_prefix . 'portal_modules' => [
					'module_hide_title'	=> ['BOOL', 0],
				],
				$this->table_prefix . 'users' => [
					'user_b3p_hide'		=> ['BOOL', 0],
				],
			],
		];
	}

	public function revert_schema(): array
	{
		return [
			'drop_columns' => [
				$this->table_prefix . 'portal_modules' => [
					'module_hide_title',
				],
				$this->table_prefix . 'users' => [
					'user_b3p_hide',
				],
			],
		];
	}

	public function update_data(): array
	{
		return [
			['config.add', ['board3_collapse_modules', 0]],
			['config.add', ['board3_hide_navbar', 0]],
			['config.add', ['board3_show_time', 0]],
			['config.add', ['board3_user_hide', 0]],
			['custom', [[$this, 'add_module_settings']]],
			['config.update', ['board3_portal_version', '3.3.0-b1']],
		];
	}

	public function revert_data(): array
	{
		return [
			['custom', [[$this, 'remove_module_settings']]],
		];
	}

	/**
	 * Remove the settings of all modules if the data of the extension is deleted.
	 * They end with the module ID, e.g. board3_news_length_13
	 */
	public function remove_module_settings(): void
	{
		foreach ($this->config as $name => $value)
		{
			if (preg_match('/^board3_[a-z0-9_]+_\d+(?:_[a-z_]+)?$/', $name))
			{
				$this->config->delete($name);
			}
		}
	}

	/**
	 * Add the new settings to modules that have already been added to the portal.
	 * All defaults keep the behaviour of version 2.4.
	 */
	public function add_module_settings(): void
	{
		$settings = [
			'\board3\portal\modules\news'			=> [
				'board3_news_attachments_'			=> -1,
				'board3_news_authors_'				=> '',
				'board3_news_icons_'				=> '',
				'board3_news_thumbs_'				=> 0,
			],
			'\board3\portal\modules\announcements'	=> [
				'board3_announcements_attachments_'	=> -1,
				'board3_announcements_global_'		=> 0,
				'board3_announcements_thumbs_'		=> 0,
			],
			'\board3\portal\modules\recent'			=> [
				'board3_recent_icons_'				=> '',
			],
			'\board3\portal\modules\leaders'		=> [
				'board3_leaders_groups_'			=> '',
			],
		];

		$sql = 'SELECT module_id, module_classname
			FROM ' . $this->table_prefix . 'portal_modules
			WHERE ' . $this->db->sql_in_set('module_classname', array_keys($settings));
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			foreach ($settings[$row['module_classname']] as $key => $value)
			{
				if (!$this->config->offsetExists($key . $row['module_id']))
				{
					$this->config->set($key . $row['module_id'], $value);
				}
			}
		}
		$this->db->sql_freeresult($result);
	}
}
