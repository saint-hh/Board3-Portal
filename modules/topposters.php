<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\modules;

/**
* @package Topposters
*/
class topposters extends module_base
{
	/** @var int Time in seconds for which the results of queries are cached */
	const CACHE_TIME = 600;

	/** @var int Seconds of a day */
	const SECONDS_PER_DAY = 86400;

	/**
	* Allowed columns: Just sum up your options (Exp: left + right = 10)
	* top		1
	* left		2
	* center	4
	* right		8
	* bottom	16
	*/
	public $columns = 10;

	/** @inheritdoc */
	protected $multiple_includes = true;

	/**
	* Default modulename
	*/
	public $name = 'TOPPOSTERS';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_top_poster.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-trophy';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_topposters_module';

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var string PHP file extension */
	protected $php_ext;

	/** @var string phpBB root path */
	protected $phpbb_root_path;

	/**
	* Construct a topposers object
	*
	* @param \phpbb\config\config $config phpBB config
	* @param \phpbb\db\driver\driver_interface $db phpBB db driver
	* @param \phpbb\template\template $template phpBB template
	* @param string $phpbb_root_path phpBB root path
	* @param string $phpEx php file extension
	*/
	public function __construct($config, $db, $template, $phpbb_root_path, $phpEx)
	{
		$this->config = $config;
		$this->db = $db;
		$this->template = $template;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->php_ext = $phpEx;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		$days = (int) $this->config['board3_topposters_days_' . $module_id];

		if ($days > 0)
		{
			// Start at midnight, otherwise the query would never be cached
			$start_time = (int) (floor(time() / self::SECONDS_PER_DAY) - $days) * self::SECONDS_PER_DAY;

			$sql = 'SELECT u.user_id, u.username, u.user_colour, u.user_avatar, u.user_avatar_type, u.user_avatar_width, u.user_avatar_height, COUNT(p.post_id) AS user_posts
				FROM ' . POSTS_TABLE . ' p, ' . USERS_TABLE . ' u
				WHERE p.post_time >= ' . (int) $start_time . '
					AND p.post_visibility = ' . ITEM_APPROVED . '
					AND p.post_postcount = 1
					AND u.user_id = p.poster_id
					AND u.user_type <> ' . USER_IGNORE . '
				GROUP BY u.user_id, u.username, u.user_colour, u.user_avatar, u.user_avatar_type, u.user_avatar_width, u.user_avatar_height
				ORDER BY user_posts DESC, u.user_id ASC';
		}
		else
		{
			$sql = 'SELECT user_id, username, user_posts, user_colour, user_avatar, user_avatar_type, user_avatar_width, user_avatar_height
				FROM ' . USERS_TABLE . '
				WHERE user_type <> ' . USER_IGNORE . "
					AND user_posts <> 0
					AND username <> ''
				ORDER BY user_posts DESC";
		}
		$result = $this->db->sql_query_limit($sql, $this->config['board3_topposters_' . $module_id], 0, self::CACHE_TIME);

		while (($row = $this->db->sql_fetchrow($result)))
		{
			$this->template->assign_block_vars('topposters', $this->get_avatar_vars($row) + [
				'S_SEARCH_ACTION'	=> append_sid("{$this->phpbb_root_path}search.{$this->php_ext}", 'author_id=' . $row['user_id'] . '&amp;sr=posts'),
				'USERNAME_FULL'		=> get_username_string('full', $row['user_id'], $row['username'], $row['user_colour']),
				'POSTER_POSTS'		=> $row['user_posts'],
				'MODULE_ID'			=> $module_id,
			]);
		}
		$this->db->sql_freeresult($result);

		return 'topposters_side.html';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'TOPPOSTERS_CONFIG',
			'vars'	=> [
				'legend1'							=> 'TOPPOSTERS',
				'board3_topposters_' . $module_id	=> ['lang' => 'NUM_TOPPOSTERS',		'validate' => 'int',	'type' => 'number:1:999',		'explain' => true],
				'board3_topposters_days_' . $module_id	=> ['lang' => 'TOPPOSTERS_DAYS',	'validate' => 'int:0:365',	'type' => 'number:0:365',	'explain' => true],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_topposters_' . $module_id, 5);
		$this->config->set('board3_topposters_days_' . $module_id, 0);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_topposters_' . $module_id,
			'board3_topposters_days_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}
}
