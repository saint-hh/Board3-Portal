<?php
/**
*
* @package Board3 Portal v3.3
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

namespace board3\portal\modules;

/**
* @package Topics of the user
*/
class my_topics extends module_base
{
	/** @var int Topics the user has posted in and the ones he is watching */
	const SHOW_ALL = 0;

	/** @var int Topics the user has posted in */
	const SHOW_OWN = 1;

	/** @var int Topics the user is watching */
	const SHOW_WATCHED = 2;

	/**
	* Allowed columns: Just sum up your options (Exp: left + right = 10)
	* top		1
	* left		2
	* center	4
	* right		8
	* bottom	16
	*/
	public $columns = 31;

	/**
	* Default modulename
	*/
	public $name = 'PORTAL_MY_TOPICS';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_recent.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-comments';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_my_topics_module';

	/** @inheritdoc */
	protected $multiple_includes = true;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \board3\portal\includes\modules_helper */
	protected $modules_helper;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $phpbb_root_path;

	/** @var string */
	protected $php_ext;

	/**
	* Constructor
	*
	* @param \phpbb\config\config $config phpBB config
	* @param \phpbb\db\driver\driver_interface $db Database driver
	* @param \board3\portal\includes\modules_helper $modules_helper Portal modules helper
	* @param \phpbb\template\template $template phpBB template
	* @param \phpbb\user $user phpBB user
	* @param string $phpbb_root_path phpBB root path
	* @param string $php_ext PHP file extension
	*/
	public function __construct($config, $db, $modules_helper, $template, $user, $phpbb_root_path, $php_ext)
	{
		$this->config = $config;
		$this->db = $db;
		$this->modules_helper = $modules_helper;
		$this->template = $template;
		$this->user = $user;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->php_ext = $php_ext;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_center($module_id)
	{
		return $this->parse_template($module_id, 'center');
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		return $this->parse_template($module_id, 'side');
	}

	/**
	* Assign the topics of the user to the template
	*
	* @param int	$module_id	Module ID
	* @param string	$type		Module type: center or side
	*
	* @return mixed Template file, false for guests
	*/
	protected function parse_template($module_id, $type)
	{
		if (!$this->user->data['is_registered'])
		{
			return false;
		}

		$this->template->assign_block_vars('portal_my_topics', [
			'MODULE_ID'	=> $module_id,
		]);

		$template_file = 'my_topics_' . $type . '.html';
		$rows = $this->get_topics((int) $this->config['board3_my_topics_type_' . $module_id], (int) $this->config['board3_my_topics_number_' . $module_id]);

		if (!function_exists('topic_status'))
		{
			include($this->phpbb_root_path . 'includes/functions_display.' . $this->php_ext);
		}

		$topic_vars = $this->modules_helper->get_topic_vars($rows, $this->config['board3_my_topics_length_' . $module_id]);

		foreach ($rows as $key => $row)
		{
			$url = append_sid("{$this->phpbb_root_path}viewtopic.{$this->php_ext}", 't=' . (int) $row['topic_id']);

			// The latest post is what matters here
			$this->template->assign_block_vars('portal_my_topics.topic', array_merge($topic_vars[$key], [
				'AUTHOR'		=> get_username_string('full', $row['topic_last_poster_id'], $row['topic_last_poster_name'], $row['topic_last_poster_colour']),
				'TIME'			=> $this->user->format_date($row['topic_last_post_time']),
				'TIME_RFC3339'	=> gmdate(DATE_RFC3339, $row['topic_last_post_time']),
				'U_TOPIC'		=> $url,
				'U_TOPIC_NEW'	=> $topic_vars[$key]['S_UNREAD'] ? $url . '&amp;view=unread#unread' : $url . '&amp;p=' . (int) $row['topic_last_post_id'] . '#p' . (int) $row['topic_last_post_id'],
			]));
		}

		return $template_file;
	}

	/**
	* Get the topics of the user, the one with the latest post is the first one
	*
	* @param int $type		Which topics should be shown
	* @param int $number	Number of topics
	*
	* @return array Database rows of the topics
	*/
	protected function get_topics($type, $number)
	{
		$forum_sql = $this->modules_helper->get_forum_sql('', false, 't.forum_id');

		if ($forum_sql === false)
		{
			return [];
		}

		$user_id = (int) $this->user->data['user_id'];
		$joins = $conditions = [];

		if ($type !== self::SHOW_WATCHED)
		{
			$conditions[] = 't.topic_poster = ' . $user_id;

			if ($this->config['load_db_track'])
			{
				$joins[] = [
					'FROM'	=> [TOPICS_POSTED_TABLE => 'tp'],
					'ON'	=> 'tp.topic_id = t.topic_id AND tp.topic_posted = 1 AND tp.user_id = ' . $user_id,
				];
				$conditions[] = 'tp.topic_id IS NOT NULL';
			}
		}

		if ($type !== self::SHOW_OWN)
		{
			$joins[] = [
				'FROM'	=> [TOPICS_WATCH_TABLE => 'tw'],
				'ON'	=> 'tw.topic_id = t.topic_id AND tw.user_id = ' . $user_id,
			];
			$conditions[] = 'tw.topic_id IS NOT NULL';
		}

		// Each of the tables only has one row per topic and user
		$sql = $this->db->sql_build_query('SELECT', [
			'SELECT'	=> $this->modules_helper->get_topic_columns() . ', t.topic_last_post_id, t.topic_last_poster_id, t.topic_last_poster_name, t.topic_last_poster_colour',
			'FROM'		=> [
				FORUMS_TABLE	=> 'f',
				TOPICS_TABLE	=> 't',
			],
			'LEFT_JOIN'	=> $joins,
			'WHERE'		=> $forum_sql . '
				AND f.forum_id = t.forum_id
				AND t.topic_visibility = ' . ITEM_APPROVED . '
				AND t.topic_moved_id = 0
				AND (' . implode(' OR ', $conditions) . ')',
			'ORDER_BY'	=> 't.topic_last_post_time DESC, t.topic_id DESC',
		]);
		$result = $this->db->sql_query_limit($sql, max(1, $number));
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_MY_TOPICS',
			'vars'	=> [
				'legend1'	=> 'ACP_PORTAL_MY_TOPICS',
				'board3_my_topics_type_' . $module_id	=> ['lang' => 'PORTAL_MY_TOPICS_TYPE',	'validate' => 'int:0:2',	'type' => 'select',	'explain' => true, 'function' => 'build_select', 'params' => [[
					self::SHOW_ALL		=> 'PORTAL_MY_TOPICS_ALL',
					self::SHOW_OWN		=> 'PORTAL_MY_TOPICS_OWN',
					self::SHOW_WATCHED	=> 'PORTAL_MY_TOPICS_WATCHED',
				], '{CONFIG_VALUE}']],
				'board3_my_topics_number_' . $module_id	=> ['lang' => 'PORTAL_MY_TOPICS_NUMBER',	'validate' => 'int:1:50',	'type' => 'number:1:50',	'explain' => true],
				'board3_my_topics_length_' . $module_id	=> ['lang' => 'PORTAL_MY_TOPICS_LENGTH',	'validate' => 'int:0:255',	'type' => 'number:0:255',	'explain' => true],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_my_topics_type_' . $module_id, self::SHOW_ALL);
		$this->config->set('board3_my_topics_number_' . $module_id, 5);
		$this->config->set('board3_my_topics_length_' . $module_id, 0);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_my_topics_type_' . $module_id,
			'board3_my_topics_number_' . $module_id,
			'board3_my_topics_length_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}
}
