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
* @package Random topic
*/
class random_topic extends module_base
{
	/** @var int Time in seconds for which the results of queries are cached */
	const CACHE_TIME = 600;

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
	public $name = 'PORTAL_RANDOM_TOPIC';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_recent.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-random';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_random_topic_module';

	/** @inheritdoc */
	protected $multiple_includes = true;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \board3\portal\includes\modules_helper */
	protected $modules_helper;

	/** @var \board3\portal\portal\post_content */
	protected $post_content;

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
	* @param \board3\portal\portal\post_content $post_content Portal post content helper
	* @param \phpbb\template\template $template phpBB template
	* @param \phpbb\user $user phpBB user object
	* @param string $phpbb_root_path phpBB root path
	* @param string $php_ext PHP file extension
	*/
	public function __construct($config, $db, $modules_helper, $post_content, $template, $user, $phpbb_root_path, $php_ext)
	{
		$this->config = $config;
		$this->db = $db;
		$this->modules_helper = $modules_helper;
		$this->post_content = $post_content;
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
	* Assign a random topic or post to the template
	*
	* @param int	$module_id	Module ID
	* @param string	$type		Module type: center or side
	*
	* @return string Template file
	*/
	protected function parse_template($module_id, $type)
	{
		$this->template->assign_block_vars('portal_random_topic', [
			'MODULE_ID'	=> $module_id,
			'U_RELOAD'	=> $this->modules_helper->route('board3_portal_controller'),
		]);

		$template_file = 'random_topic_' . $type . '.html';

		$forum_sql = $this->modules_helper->get_forum_sql(
			$this->config['board3_random_topic_forum_' . $module_id],
			(bool) $this->config['board3_random_topic_exclude_' . $module_id],
			't.forum_id'
		);

		if ($forum_sql === false)
		{
			return $template_file;
		}

		$show_posts = (bool) $this->config['board3_random_topic_posts_' . $module_id];
		$sql_from = TOPICS_TABLE . ' t, ' . POSTS_TABLE . ' p
			WHERE ' . $forum_sql . '
				AND t.topic_visibility = ' . ITEM_APPROVED . '
				AND t.topic_moved_id = 0
				AND p.post_visibility = ' . ITEM_APPROVED . '
				AND ' . (($show_posts) ? 'p.topic_id = t.topic_id' : 'p.post_id = t.topic_first_post_id');

		$sql = 'SELECT COUNT(p.post_id) AS num_posts
			FROM ' . $sql_from;
		$result = $this->db->sql_query($sql, self::CACHE_TIME);
		$total = (int) $this->db->sql_fetchfield('num_posts');
		$this->db->sql_freeresult($result);

		if ($total < 1)
		{
			return $template_file;
		}

		// Do not sort all posts randomly, this is too slow for large boards
		$sql = 'SELECT p.post_id
			FROM ' . $sql_from . '
			ORDER BY p.post_id ASC';
		$result = $this->db->sql_query_limit($sql, 1, random_int(0, $total - 1));
		$post_id = (int) $this->db->sql_fetchfield('post_id');
		$this->db->sql_freeresult($result);

		$sql_array = [
			'SELECT'	=> 'p.*, t.topic_title, f.forum_name, u.username, u.user_colour',
			'FROM'		=> [
				POSTS_TABLE		=> 'p',
				TOPICS_TABLE	=> 't',
			],
			'LEFT_JOIN'	=> [
				[
					'FROM'	=> [FORUMS_TABLE => 'f'],
					'ON'	=> 'f.forum_id = p.forum_id',
				],
				[
					'FROM'	=> [USERS_TABLE => 'u'],
					'ON'	=> 'u.user_id = p.poster_id',
				],
			],
			'WHERE'		=> $this->db->sql_in_set('p.post_id', [$post_id]) . ' AND t.topic_id = p.topic_id',
		];
		$result = $this->db->sql_query($this->db->sql_build_query('SELECT', $sql_array));
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if ($row)
		{
			$this->template->assign_block_vars('portal_random_topic.topic', [
				'U_TOPIC'		=> ($show_posts) ? append_sid("{$this->phpbb_root_path}viewtopic.{$this->php_ext}", 'p=' . $post_id) . '#p' . $post_id : append_sid("{$this->phpbb_root_path}viewtopic.{$this->php_ext}", 'f=' . (int) $row['forum_id'] . '&amp;t=' . (int) $row['topic_id']),
				'U_FORUM'		=> append_sid("{$this->phpbb_root_path}viewforum.{$this->php_ext}", 'f=' . (int) $row['forum_id']),
				'TITLE'			=> censor_text($row['topic_title']),
				'FORUM_NAME'	=> $row['forum_name'],
				'AUTHOR'		=> get_username_string('full', $row['poster_id'], $row['username'], $row['user_colour'], $row['post_username']),
				'TIME'			=> $this->user->format_date($row['post_time']),
				'EXCERPT'		=> $this->post_content->get_excerpt($row, (int) $this->config['board3_random_topic_length_' . $module_id]),
			]);
		}

		return $template_file;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_RANDOM_TOPIC',
			'vars'	=> [
				'legend1'	=> 'ACP_PORTAL_RANDOM_TOPIC',
				'board3_random_topic_posts_' . $module_id	=> ['lang' => 'PORTAL_RANDOM_TOPIC_POSTS',	'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
				'board3_random_topic_length_' . $module_id	=> ['lang' => 'PORTAL_RANDOM_TOPIC_LENGTH',	'validate' => 'int:0:999',	'type' => 'number:0:999',	'explain' => true],
				'board3_random_topic_forum_' . $module_id	=> ['lang' => 'PORTAL_RANDOM_TOPIC_FORUM',	'validate' => 'string',	'type' => 'custom',	'explain' => true, 'method' => ['board3.portal.modules_helper', 'generate_forum_select'], 'submit' => ['board3.portal.modules_helper', 'store_selected_forums']],
				'board3_random_topic_exclude_' . $module_id	=> ['lang' => 'PORTAL_RANDOM_TOPIC_EXCLUDE',	'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_random_topic_posts_' . $module_id, 0);
		$this->config->set('board3_random_topic_length_' . $module_id, 150);
		$this->config->set('board3_random_topic_forum_' . $module_id, '');
		$this->config->set('board3_random_topic_exclude_' . $module_id, 0);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_random_topic_posts_' . $module_id,
			'board3_random_topic_length_' . $module_id,
			'board3_random_topic_forum_' . $module_id,
			'board3_random_topic_exclude_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}
}
