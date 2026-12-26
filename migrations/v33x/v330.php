<?php

/**
* @package Board3 Portal v3.3
* @copyright 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*/

namespace board3\portal\migrations\v33x;

use phpbb\db\migration\migration;

class v330 extends migration
{
	public static function depends_on(): array
	{
		return ['\board3\portal\migrations\v241'];
	}

	public function update_schema(): array
	{
		return [
			'add_columns' => [
				$this->table_prefix . 'portal_modules' => [
					// 0 = default group of the user, this has been the behaviour of all previous versions
					'module_group_mode'		=> ['TINT:1', 0],
					'module_hide_title'		=> ['BOOL', 0],
					// 0 = side columns are moved to the menu, all other modules stay on the page
					'module_mobile'			=> ['TINT:1', 0],
				],
				$this->table_prefix . 'users' => [
					'user_b3p_hide'			=> ['BOOL', 0],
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
				$this->table_prefix . 'portal_modules' => [
					'module_group_mode',
					'module_hide_title',
					'module_mobile',
				],
				$this->table_prefix . 'users' => [
					'user_b3p_hide',
					'user_b3p_feed_hide',
				],
			],
		];
	}

	public function update_data(): array
	{
		return [
			['config.add', ['board3_collapse_modules', 0]],
			['config.add', ['board3_hide_navbar', 0]],
			['config.add', ['board3_login_redirect', 0]],
			['config.add', ['board3_show_time', 0]],
			['config.add', ['board3_user_hide', 0]],
			['config.add', ['board3_portal_icon', 'fa-th-large']],

			// Phones and tablets
			['config.add', ['board3_app', 1]],
			['config.add', ['board3_app_icon', '']],
			['config.add', ['board3_mobile_bar', 1]],
			['config.add', ['board3_mobile_menu', 1]],
			['config.add', ['board3_mobile_nav', 0]],
			['config.add', ['board3_mobile_post', 1]],
			['config.add', ['board3_resume', 1]],
			['config.add', ['board3_viewer', 1]],

			['custom', [[$this, 'add_module_settings']]],
			['custom', [[$this, 'update_icons']]],
			['custom', [[$this, 'remove_beta_migrations']]],
			['config.update', ['board3_portal_version', '3.3.0-b14']],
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
	 * The betas had a migration for every version. Their files do not exist anymore, so phpBB is not able to remove them from
	 * the database when the data of the extension is deleted. All of their changes are part of this migration.
	 */
	public function remove_beta_migrations(): void
	{
		$names = array_map(function ($name) {
			return '\\board3\\portal\\migrations\\v330' . $name;
		}, ['', '_b1', '_b2', '_b3', '_b4', '_b5', '_b6', '_b7', '_b8', '_b8_mobile', '_b9', '_b9_mobile', '_b10', '_b10_mobile']);

		$sql = 'DELETE FROM ' . $this->table_prefix . 'migrations
			WHERE ' . $this->db->sql_in_set('migration_name', $names);
		$this->db->sql_query($sql);
	}

	/**
	 * Use the new default icons, icons that have been changed in the ACP are kept.
	 * The Font Awesome icons are enabled if this setting has never been saved.
	 * Modules without an icon get the default one if the icons have not been in use yet.
	 */
	public function update_icons(): void
	{
		$fa_styles = $this->config['board3_portal_fa_styles'];
		$fa_unused = !array_filter((array) json_decode($fa_styles, true));
		$icons = [
			'carousel'				=> ['fa-picture-o', 'fa-picture-o'],
			'custom'				=> ['fa-wrench', 'fa-puzzle-piece'],
			'donation'				=> ['fa-paypal', 'fa-paypal'],
			'forumlist'				=> ['fa-list', 'fa-comments'],
			'friends'				=> ['fa-users', 'fa-address-book-o'],
			'language_select'		=> ['fa-language', 'fa-language'],
			'leaders'				=> ['fa-user-secret', 'fa-shield'],
			'link_us'				=> ['fa-external-link', 'fa-share-alt'],
			'links'					=> ['fa-link', 'fa-link'],
			'most_viewed'			=> ['fa-eye', 'fa-eye'],
			'news'					=> ['fa-file-text', 'fa-newspaper-o'],
			'poll'					=> ['fa-area-chart', 'fa-check-square-o'],
			'random_images'			=> ['fa-camera', 'fa-camera'],
			'random_member'			=> ['fa-user-circle-o', 'fa-id-card-o'],
			'random_topic'			=> ['fa-random', 'fa-random'],
			'recent'				=> ['fa-newspaper-o', 'fa-comments-o'],
			'topposters'			=> ['fa-pencil-square-o', 'fa-trophy'],
			'welcome'				=> ['fa-hand-spock-o', 'fa-hand-paper-o'],
			'whois_online'			=> ['fa-user-o', 'fa-users'],
		];

		foreach ($icons as $module => $icon)
		{
			$sql = 'UPDATE ' . $this->table_prefix . "portal_modules
				SET module_fa_icon = '" . $this->db->sql_escape($icon[1]) . "'
				WHERE module_classname = '" . $this->db->sql_escape('\\board3\\portal\\modules\\' . $module) . "'
					AND " . $this->db->sql_in_set('module_fa_icon', $fa_unused ? [$icon[0], ''] : [$icon[0]]);
			$this->db->sql_query($sql);
		}

		if ($fa_styles !== '')
		{
			return;
		}

		$styles = [];
		$sql = 'SELECT style_name
			FROM ' . $this->table_prefix . 'styles
			WHERE style_active = 1';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$styles[] = htmlspecialchars_decode($row['style_name'], ENT_COMPAT);
		}
		$this->db->sql_freeresult($result);

		// Config values are limited to 255 characters
		$styles = json_encode($styles, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		if (utf8_strlen($styles) <= 255)
		{
			$this->config->set('board3_portal_fa_styles', $styles);
		}
	}

	/**
	 * Add the new settings to modules that have already been added to the portal.
	 * All defaults keep the behaviour of version 2.4.
	 */
	public function add_module_settings(): void
	{
		$settings = [
			'\board3\portal\modules\clock'			=> [
				'board3_clock_style_'				=> 'rings',
			],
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
			'\board3\portal\modules\topposters'		=> [
				'board3_topposters_days_'			=> 0,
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
