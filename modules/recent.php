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
* @package Recent
*/
class recent extends module_base
{
	/** @var int Lists of topics with icon, author and date. Boards without the setting use it as well. */
	const STYLE_MODERN = 0;

	/** @var int Simple lists of links on desktops */
	const STYLE_CLASSIC = 1;

	/**
	* Allowed columns: Just sum up your options (Exp: left + right = 10)
	* top		1
	* left		2
	* center	4
	* right		8
	* bottom	16
	*/
	public $columns = 21;

	/** @inheritdoc */
	protected $multiple_includes = true;

	/**
	* Default modulename
	*/
	public $name = 'PORTAL_RECENT';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_recent.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-comments-o';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_recent_module';

	/**
	* custom acp template
	* file must be in "adm/style/portal/"
	*/
	public $custom_acp_tpl = '';

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver */
	protected $db;

	/** @var \phpbb\request\request */
	protected $request;

	/** @var \phpbb\template */
	protected $template;

	/** @var string PHP file extension */
	protected $php_ext;

	/** @var string phpBB root path */
	protected $phpbb_root_path;

	/** @var \board3\portal\includes\modules_helper */
	protected $modules_helper;

	/**
	* Construct a recent object
	*
	* @param \phpbb\auth\auth $auth phpBB auth
	* @param \phpbb\config\config $config phpBB config
	* @param \phpbb\db\driver $db phpBB db driver
	* @param \phpbb\request\request $request phpBB request
	* @param \phpbb\template $template phpBB template
	* @param string $phpbb_root_path phpBB root path
	* @param string $phpEx php file extension
	* @param \board3\portal\includes\modules_helper $modules_helper Portal modules helper
	*/
	public function __construct($auth, $config, $db, $request, $template, $phpbb_root_path, $phpEx, $modules_helper)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->request = $request;
		$this->template = $template;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->php_ext = $phpEx;
		$this->modules_helper = $modules_helper;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_center($module_id)
	{
		$topics = [];

		//
		// Exclude forums
		//
		$sql_where = '';
		if ($this->config['board3_recent_forum_' . $module_id] > 0)
		{
			$exclude_forums = explode(',', $this->config['board3_recent_forum_' . $module_id]);

			$sql_where = ' AND ' . $this->db->sql_in_set('t.forum_id', array_map('intval', $exclude_forums), ($this->config['board3_recent_exclude_forums_' . $module_id]) ? true : false);
		}

		// Only show topics with certain icons
		$icon_sql = '';
		if (!empty($this->config['board3_recent_icons_' . $module_id]))
		{
			$icon_sql = ' AND ' . $this->db->sql_in_set('t.icon_id', array_map('intval', explode(',', $this->config['board3_recent_icons_' . $module_id])));
		}

		// Get a list of forums the user cannot read
		$forum_ary = $this->modules_helper->get_disallowed_forums(true);

		$forum_sql = sizeof($forum_ary) ? ' AND ' . $this->db->sql_in_set('t.forum_id', $forum_ary, true) : '';

		//
		// Recent announcements
		//
		$sql = 'SELECT ' . $this->modules_helper->get_topic_columns() . '
			FROM ' . TOPICS_TABLE . ' t, ' . FORUMS_TABLE . ' f
			WHERE f.forum_id = t.forum_id
				AND topic_status <> ' . FORUM_LINK . '
				AND topic_visibility = ' . ITEM_APPROVED . '
				AND (topic_type = ' . POST_ANNOUNCE . ' OR topic_type = ' . POST_GLOBAL . ')
				AND topic_moved_id = 0
				' . $this->db->sql_escape($sql_where) .  $this->db->sql_escape($forum_sql) . $icon_sql . '
			ORDER BY topic_time DESC';
		$result = $this->db->sql_query_limit($sql, $this->config['board3_max_topics_' . $module_id], 0 , 30);

		$topics['latest_announcements'] = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		//
		// Recent hot topics
		//
		$sql = 'SELECT ' . $this->modules_helper->get_topic_columns() . '
			FROM ' . TOPICS_TABLE . ' t, ' . FORUMS_TABLE . ' f
			WHERE f.forum_id = t.forum_id
				AND topic_visibility = ' . ITEM_APPROVED . '
				AND topic_posts_approved >' . (int) $this->config['hot_threshold'] . '
				AND topic_moved_id = 0
				' . $this->db->sql_escape($sql_where) . $this->db->sql_escape($forum_sql) . $icon_sql . '
			ORDER BY topic_time DESC';
		$result = $this->db->sql_query_limit($sql, $this->config['board3_max_topics_' . $module_id], 0, 30);

		$topics['latest_hot_topics'] = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		//
		// Recent topic (only show normal topic)
		//
		$sql = 'SELECT ' . $this->modules_helper->get_topic_columns() . '
			FROM ' . TOPICS_TABLE . ' t, ' . FORUMS_TABLE . ' f
			WHERE f.forum_id = t.forum_id
				AND topic_status <> ' . ITEM_MOVED . '
				AND topic_visibility = ' . ITEM_APPROVED . '
				AND topic_type = ' . POST_NORMAL . '
				AND topic_moved_id = 0
				' . $this->db->sql_escape($sql_where) . $this->db->sql_escape($forum_sql) . $icon_sql . '
			ORDER BY topic_time DESC';
		$result = $this->db->sql_query_limit($sql, $this->config['board3_max_topics_' . $module_id], 0, 30);

		$topics['latest_topics'] = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		if (!function_exists('topic_status'))
		{
			include($this->phpbb_root_path . 'includes/functions_display.' . $this->php_ext);
		}

		// Get the details of all topics at once
		$rows = [];
		foreach ($topics as $block => $block_rows)
		{
			foreach ($block_rows as $row)
			{
				if ($this->auth->acl_get('f_read', $row['forum_id']))
				{
					$rows[] = $row + ['block' => $block];
				}
			}
		}

		$topic_vars = $this->modules_helper->get_topic_vars($rows, $this->config['board3_recent_title_limit_' . $module_id]);

		foreach ($rows as $key => $row)
		{
			$u_topic = append_sid("{$this->phpbb_root_path}viewtopic.{$this->php_ext}", 'f=' . (int) $row['forum_id'] . '&amp;t=' . (int) $row['topic_id']);

			$this->template->assign_block_vars($row['block'], $topic_vars[$key] + [
				'MODULE_ID'		=> $module_id,
				'U_TOPIC'		=> $u_topic,
				'U_VIEW_TOPIC'	=> $u_topic,
			]);
		}

		$blocks = array_column($rows, 'block');
		$this->template->assign_block_vars('portal_recent', [
			'MODULE_ID'			=> $module_id,
			'S_CLASSIC'			=> (int) $this->config['board3_recent_style_' . $module_id] === self::STYLE_CLASSIC,
			'S_ANNOUNCEMENTS'	=> in_array('latest_announcements', $blocks),
			'S_HOT_TOPICS'		=> in_array('latest_hot_topics', $blocks),
			'S_TOPICS'			=> in_array('latest_topics', $blocks),
		]);

		return 'recent_center.html';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_RECENT_SETTINGS',
			'vars'	=> [
				'legend1'							=> 'ACP_PORTAL_RECENT_SETTINGS',
				'board3_recent_style_' . $module_id				=> ['lang' => 'PORTAL_RECENT_STYLE',		'validate' => 'int:0:1',	'type' => 'select',			'explain' => true, 'function' => 'build_select', 'params' => [[
					self::STYLE_MODERN	=> 'PORTAL_RECENT_MODERN',
					self::STYLE_CLASSIC	=> 'PORTAL_RECENT_CLASSIC',
				], '{CONFIG_VALUE}']],
				'board3_max_topics_' . $module_id				=> ['lang' => 'PORTAL_MAX_TOPIC',			'validate' => 'int',		'type' => 'number:0:999',		'explain' => true],
				'board3_recent_title_limit_' . $module_id		=> ['lang' => 'PORTAL_RECENT_TITLE_LIMIT',	'validate' => 'int',		'type' => 'number:0:999',		'explain' => true],
				'board3_recent_forum_' . $module_id				=> ['lang' => 'PORTAL_RECENT_FORUM',		'validate' => 'string',		'type' => 'custom',			'explain' => true, 'method' => ['board3.portal.modules_helper', 'generate_forum_select'], 'submit' => ['board3.portal.modules_helper', 'store_selected_forums']],
				'board3_recent_exclude_forums_' . $module_id	=> ['lang' => 'PORTAL_EXCLUDE_FORUM',		'validate' => 'bool',		'type' => 'radio:yes_no',	'explain' => true],
				'board3_recent_icons_' . $module_id				=> ['lang' => 'PORTAL_RECENT_ICONS',		'validate' => 'string',		'type' => 'custom',			'explain' => true, 'method' => ['board3.portal.modules_helper', 'generate_icon_select'], 'submit' => ['board3.portal.modules_helper', 'store_selected_ids']],
			]
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_max_topics_' . $module_id, 10);
		$this->config->set('board3_recent_title_limit_' . $module_id, 100);
		$this->config->set('board3_recent_forum_' . $module_id, '');
		$this->config->set('board3_recent_exclude_forums_' . $module_id, 1);
		$this->config->set('board3_recent_icons_' . $module_id, '');
		$this->config->set('board3_recent_style_' . $module_id, self::STYLE_MODERN);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_max_topics_' . $module_id,
			'board3_recent_title_limit_' . $module_id,
			'board3_recent_forum_' . $module_id,
			'board3_recent_exclude_forums_' . $module_id,
			'board3_recent_icons_' . $module_id,
			'board3_recent_style_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}
}
