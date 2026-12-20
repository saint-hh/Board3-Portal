<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\migrations;

class v210_beta1 extends \phpbb\db\migration\migration
{
	/**
	* Portal config table
	* @var $portal_config
	*/
	private $portal_config = [];

	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'portal_modules');
	}

	public static function depends_on()
	{
		return ['\phpbb\db\migration\data\v310\extensions'];
	}

	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'portal_modules' => [
					'COLUMNS' => [
						'module_id' => ['UINT:3', null, 'auto_increment'],
						'module_classname' => ['VCHAR:64', ''],
						'module_column' => ['TINT:3', 0],
						'module_order' => ['TINT:3', 0],
						'module_name' => ['VCHAR', ''],
						'module_image_src' => ['VCHAR', ''],
						'module_image_width' => ['INT:3', 0],
						'module_image_height' => ['INT:3', 0],
						'module_group_ids' => ['VCHAR', ''],
						'module_status' => ['TINT:1', 1],
					],

					'PRIMARY_KEY'	=> 'module_id',
				],
				$this->table_prefix . 'portal_config' => [
					'COLUMNS' => [
						'config_name' => ['VCHAR:255', ''],
						'config_value'=> ['MTEXT', ''],
					],

					'PRIMARY_KEY'	=> 'config_name',
				],
			],
		];
	}

	public function revert_schema()
	{
		return [
			'drop_tables'	=> [
				$this->table_prefix . 'portal_modules',
				$this->table_prefix . 'portal_config',
			],
		];
	}

	public function update_data()
	{
		return [
			['custom', [[$this, 'clean_portal_data']]],
			['config.add', ['board3_portal_version', '2.1.0b1']],
			['config.add', ['board3_enable', 1]],
			['config.add', ['board3_left_column', 1]],
			['config.add', ['board3_right_column', 1]],
			['config.add', ['board3_version_check', 1]],
			['config.add', ['board3_forum_index', 1]],
			['config.add', ['board3_left_column_width', 180]],
			['config.add', ['board3_right_column_width', 180]],
			['config.add', ['board3_phpbb_menu', 0]],
			['config.add', ['board3_display_jumpbox', 1]],
			['config.add', ['board3_menu_1', '']],
			['config.add', ['board3_menu_url_new_window_1', '']],
			['config.add', ['board3_birthdays_ahead_3', 30]],
			['config.add', ['board3_attachments_number_6', 8]],
			['config.add', ['board3_attach_max_length_6', 15]],
			['config.add', ['board3_attachments_forum_ids_6', '']],
			['config.add', ['board3_attachments_forum_exclude_6', '']],
			['config.add', ['board3_attachments_filetype_6', '']],
			['config.add', ['board3_attachments_exclude_6', '']],
			['config.add', ['board3_topposters_7', 5]],
			['config.add', ['board3_max_last_member_8', 8]],
			['config.add', ['board3_welcome_message_10', '']],
			['config.add', ['board3_welcome_message_uid_10', '']],
			['config.add', ['board3_welcome_message_bitfield_10', '']],
			['config.add', ['board3_max_topics_11', 10]],
			['config.add', ['board3_recent_title_limit_11', 100]],
			['config.add', ['board3_recent_forum_11', '']],
			['config.add', ['board3_recent_exclude_forums_11', 1]],
			['config.add', ['board3_announcements_style_12', '']],
			['config.add', ['board3_number_of_announcements_12', 1]],
			['config.add', ['board3_announcements_day_12', '']],
			['config.add', ['board3_announcements_length_12', 200]],
			['config.add', ['board3_global_announcements_forum_12', '']],
			['config.add', ['board3_announcements_forum_exclude_12', '']],
			['config.add', ['board3_announcements_archive_12', 1]],
			['config.add', ['board3_announcements_permissions_12', 1]],
			['config.add', ['board3_show_announcements_replies_views_12', 1]],
			['config.add', ['board3_news_length_13', 250]],
			['config.add', ['board3_news_forum_13', '']],
			['config.add', ['board3_news_permissions_13', 1]],
			['config.add', ['board3_number_of_news_13', 5]],
			['config.add', ['board3_show_all_news_13', 1]],
			['config.add', ['board3_news_exclude_13', '']],
			['config.add', ['board3_news_archive_13', 1]],
			['config.add', ['board3_news_show_last_13', '']],
			['config.add', ['board3_show_news_replies_views_13', 1]],
			['config.add', ['board3_news_style_13', 1]],
			['config.add', ['board3_poll_allow_vote_14', 1]],
			['config.add', ['board3_poll_topic_id_14', '']],
			['config.add', ['board3_poll_exclude_id_14', '']],
			['config.add', ['board3_poll_hide_14', '']],
			['config.add', ['board3_poll_limit_14', 3]],
			['config.add', ['board3_user_menu_register_16', 1]],
			['config.add', ['board3_sunday_first_18', 1]],
			['config.add', ['board3_calendar_today_color_18', '#000000']],
			['config.add', ['board3_calendar_sunday_color_18', '#FF0000']],
			['config.add', ['board3_long_month_18', '']],
			['config.add', ['board3_display_events_18', '']],
			['config.add', ['board3_events_18', '']],
			['config.add', ['board3_events_url_new_window_18', '']],
			['config.add', ['board3_leaders_ext_19', '']],
			['config.add', ['board3_last_visited_bots_number_20', 1]],
			['config.add', ['board3_links_21', '']],
			['config.add', ['board3_links_url_new_window_21', '']],
			['permission.add', ['u_view_portal', true]],
			['permission.add', ['a_manage_portal', true]],
			['permission.permission_set', ['GUESTS', 'u_view_portal', 'group']],
			['permission.permission_set', ['REGISTERED_COPPA', 'u_view_portal', 'group']],
			['permission.permission_set', ['GLOBAL_MODERATORS', 'u_view_portal', 'group']],
			['permission.permission_set', ['ADMINISTRATORS', 'u_view_portal', 'group']],
			['permission.permission_set', ['BOTS', 'u_view_portal', 'group']],
			['permission.permission_set', ['NEWLY_REGISTERED', 'u_view_portal', 'group']],
			['permission.permission_set', ['ADMINISTRATORS', 'a_manage_portal', 'group']],
			['module.add', [
				'acp',
				'ACP_CAT_DOT_MODS',
				'ACP_PORTAL',
			]],
			['module.add', [
				'acp',
				'ACP_PORTAL',
				[
					'module_basename'	=> '\board3\portal\acp\portal_module',
					'module_mode'		=> 'config',
					'module_auth'		=> 'acl_a_manage_portal',
					'module_langname'	=> 'ACP_PORTAL_GENERAL_INFO',
				],
			]],
			['module.add', [
				'acp',
				'ACP_PORTAL',
				[
					'module_basename'	=> '\board3\portal\acp\portal_module',
					'module_mode'		=> 'modules',
					'module_auth'		=> 'acl_a_manage_portal',
					'module_langname'	=> 'ACP_PORTAL_MODULES',
				],
			]],

			['custom', [[$this, 'add_portal_data']]],
		];
	}

	public function add_portal_data()
	{
		if ($this->db_tools->sql_table_exists($this->table_prefix . 'portal_config'))
		{
			$sql = 'SELECT *
				FROM ' . $this->table_prefix . 'portal_config';
			$result = $this->db->sql_query_limit($sql, 1);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			if (!empty($row))
			{
				return;
			}
		}
		else
		{
			return;
		}

		// get the correct group IDs from the database
		$in_ary = ['GUESTS', 'REGISTERED', 'REGISTERED_COPPA'];
		$groups_ary = [];

		$sql = 'SELECT group_id, group_name
			FROM ' . $this->table_prefix . 'groups
			WHERE ' . $this->db->sql_in_set('group_name', $in_ary);
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$groups_ary[$row['group_name']] = $row['group_id'];
		}
		$this->db->sql_freeresult($result);

		// set portal config
		$this->set_portal_config('board3_menu_array_1', serialize([
			[
				'title'		=> 'M_CONTENT',
				'url'		=> '',
				'type'		=> 0,
				'permission'		=> '',
			],
			[
				'title'		=> 'INDEX',
				'url'		=> 'index.php',
				'type'		=> 1,
				'permission'		=> '',
			],
			[
				'title'		=> 'SEARCH',
				'url'		=> 'search.php',
				'type'		=> 1,
				'permission'		=> '',
			],
			[
				'title'		=> 'REGISTER',
				'url'		=> 'ucp.php?mode=register',
				'type'		=> 1,
				'permission'		=> $groups_ary['GUESTS'],
			],
			[
				'title'		=> 'MEMBERLIST',
				'url'		=> 'memberlist.php',
				'type'		=> 1,
				'permission'		=> $groups_ary['REGISTERED'] . ',' . $groups_ary['REGISTERED_COPPA'],
			],
			[
				'title'		=> 'THE_TEAM',
				'url'		=> 'memberlist.php?mode=leaders',
				'type'		=> 1,
				'permission'		=> $groups_ary['REGISTERED'] . ',' . $groups_ary['REGISTERED_COPPA'],
			],
			[
				'title'		=> 'M_HELP',
				'url'		=> '',
				'type'		=> 0,
				'permission'		=> '',
			],
			[
				'title'		=> 'FAQ',
				'url'		=> 'faq.php',
				'type'		=> 1,
				'permission'		=> '',
			],
			[
				'title'		=> 'M_BBCODE',
				'url'		=> 'faq.php?mode=bbcode',
				'type'		=> 1,
				'permission'		=> '',
			],
			[
				'title'		=> 'M_TERMS',
				'url'		=> 'ucp.php?mode=terms',
				'type'		=> 1,
				'permission'		=> '',
			],
			[
				'title'		=> 'M_PRV',
				'url'		=> 'ucp.php?mode=privacy',
				'type'		=> 1,
				'permission'		=> '',
			],
		]));
		$this->set_portal_config('board3_welcome_message_10', 'Welcome to my Community!');
		$this->set_portal_config('board3_calendar_events_18', '');
		$this->set_portal_config('board3_links_array_21', serialize([
			[
				'title'		=> 'Board3.de',
				'url'		=> 'http://www.board3.de/',
				'type'		=> 2,
				'permission'		=> '',
			],
			[
				'title'		=> 'phpBB.com',
				'url'		=> 'http://www.phpbb.com/',
				'type'		=> 2,
				'permission'		=> '',
			],
		]));

		// Populate module table
		$board3_sql_query = [
			[
				'module_classname'		=> '\board3\portal\modules\main_menu',
				'module_column'		=> 1,
				'module_order'		=> 1,
				'module_name'		=> 'M_MENU',
				'module_image_src'		=> 'portal_menu.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\stylechanger',
				'module_column'		=> 1,
				'module_order'		=> 2,
				'module_name'		=> 'BOARD_STYLE',
				'module_image_src'		=> 'portal_style.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\birthday_list',
				'module_column'		=> 1,
				'module_order'		=> 3,
				'module_name'		=> 'BIRTHDAYS',
				'module_image_src'		=> 'portal_birthday.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\clock',
				'module_column'		=> 1,
				'module_order'		=> 4,
				'module_name'		=> 'CLOCK',
				'module_image_src'		=> 'portal_clock.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\search',
				'module_column'		=> 1,
				'module_order'		=> 5,
				'module_name'		=> 'PORTAL_SEARCH',
				'module_image_src'		=> 'portal_search.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\attachments',
				'module_column'		=> 1,
				'module_order'		=> 6,
				'module_name'		=> 'PORTAL_ATTACHMENTS',
				'module_image_src'		=> 'portal_attach.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\topposters',
				'module_column'		=> 1,
				'module_order'		=> 7,
				'module_name'		=> 'TOPPOSTERS',
				'module_image_src'		=> 'portal_top_poster.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\latest_members',
				'module_column'		=> 1,
				'module_order'		=> 8,
				'module_name'		=> 'LATEST_MEMBERS',
				'module_image_src'		=> 'portal_members.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\link_us',
				'module_column'		=> 1,
				'module_order'		=> 9,
				'module_name'		=> 'LINK_US',
				'module_image_src'		=> 'portal_link_us.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\welcome',
				'module_column'		=> 2,
				'module_order'		=> 1,
				'module_name'		=> 'PORTAL_WELCOME',
				'module_image_src'		=> '',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\recent',
				'module_column'		=> 2,
				'module_order'		=> 2,
				'module_name'		=> 'PORTAL_RECENT',
				'module_image_src'		=> '',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\announcements',
				'module_column'		=> 2,
				'module_order'		=> 3,
				'module_name'		=> 'GLOBAL_ANNOUNCEMENTS',
				'module_image_src'		=> '',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\news',
				'module_column'		=> 2,
				'module_order'		=> 4,
				'module_name'		=> 'LATEST_NEWS',
				'module_image_src'		=> '',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\poll',
				'module_column'		=> 2,
				'module_order'		=> 5,
				'module_name'		=> 'PORTAL_POLL',
				'module_image_src'		=> 'portal_poll.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\whois_online',
				'module_column'		=> 2,
				'module_order'		=> 6,
				'module_name'		=> 'PORTAL_WHOIS_ONLINE',
				'module_image_src'		=> 'portal_friends.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\user_menu',
				'module_column'		=> 3,
				'module_order'		=> 1,
				'module_name'		=> 'USER_MENU',
				'module_image_src'		=> 'portal_user.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\statistics',
				'module_column'		=> 3,
				'module_order'		=> 2,
				'module_name'		=> 'STATISTICS',
				'module_image_src'		=> 'portal_statistics.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\calendar',
				'module_column'		=> 3,
				'module_order'		=> 3,
				'module_name'		=> 'PORTAL_CALENDAR',
				'module_image_src'		=> 'portal_calendar.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\leaders',
				'module_column'		=> 3,
				'module_order'		=> 4,
				'module_name'		=> 'THE_TEAM',
				'module_image_src'		=> 'portal_team.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\latest_bots',
				'module_column'		=> 3,
				'module_order'		=> 5,
				'module_name'		=> 'LATEST_BOTS',
				'module_image_src'		=> 'portal_bots.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
			[
				'module_classname'		=> '\board3\portal\modules\links',
				'module_column'		=> 3,
				'module_order'		=> 6,
				'module_name'		=> 'PORTAL_LINKS',
				'module_image_src'		=> 'portal_links.png',
				'module_group_ids'		=> '',
				'module_image_width'		=> 16,
				'module_image_height'		=> 16,
				'module_status'		=> 1,
			],
		];
		$this->db->sql_multi_insert($this->table_prefix . 'portal_modules', $board3_sql_query);
	}

	/**
	* Set config value. Creates missing config entry.
	* Only use this if your config value might exceed 255 characters, otherwise please use set_config
	*
	* @param string $config_name Name of config entry to add or update
	* @param mixed $config_value Value of config entry to add or update
	*/
	private function set_portal_config($config_name, $config_value)
	{
		$portal_config = $this->portal_config;

		$sql = 'UPDATE ' . $this->table_prefix . "portal_config
			SET config_value = '" . $this->db->sql_escape($config_value) . "'
			WHERE config_name = '" . $this->db->sql_escape($config_name) . "'";
		$this->db->sql_query($sql);

		if (!$this->db->sql_affectedrows() && !isset($portal_config[$config_name]))
		{
			$sql = 'INSERT INTO ' . $this->table_prefix . 'portal_config ' . $this->db->sql_build_array('INSERT', [
				'config_name'	=> $config_name,
				'config_value'	=> $config_value]);
			$this->db->sql_query($sql);
		}

		$this->portal_config[$config_name] = $config_value;
	}

	/**
	 * Clean portal data upon fresh install from config table
	 */
	public function clean_portal_data()
	{
		// Only run if portal version is not beta 1 or doesn't exist
		if (!isset($this->config['board3_portal_version']) || $this->config['board3_portal_version'] !== '2.1.0-b1')
		{
			foreach ($this->config as $key => $entry)
			{
				if (strpos($key, 'board3_porrtal_') === 0)
				{
					$this->config->delete($key);
				}
			}

			// Make sure entries are removed from database
			$sql = 'DELETE FROM ' . CONFIG_TABLE . '
					WHERE config_name ' . $this->db->sql_like_expression('board3_portal_' . $this->db->get_any_char());
			$this->db->sql_query($sql);
		}
	}
}
