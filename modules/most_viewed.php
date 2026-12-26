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
* @package Most viewed topics
*/
class most_viewed extends module_base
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
	public $columns = 31;

	/**
	* Default modulename
	*/
	public $name = 'PORTAL_MOST_VIEWED';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_top_poster.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-eye';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_most_viewed_module';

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
	* @param string $phpbb_root_path phpBB root path
	* @param string $php_ext PHP file extension
	*/
	public function __construct($config, $db, $modules_helper, $template, $phpbb_root_path, $php_ext)
	{
		$this->config = $config;
		$this->db = $db;
		$this->modules_helper = $modules_helper;
		$this->template = $template;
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
	* Assign the most viewed topics to the template
	*
	* @param int	$module_id	Module ID
	* @param string	$type		Module type: center or side
	*
	* @return string Template file
	*/
	protected function parse_template($module_id, $type)
	{
		$this->template->assign_block_vars('portal_most_viewed', [
			'MODULE_ID'	=> $module_id,
		]);

		$template_file = 'most_viewed_' . $type . '.html';

		$forum_sql = $this->modules_helper->get_forum_sql(
			$this->config['board3_most_viewed_forum_' . $module_id],
			(bool) $this->config['board3_most_viewed_exclude_' . $module_id],
			't.forum_id'
		);

		if ($forum_sql === false)
		{
			return $template_file;
		}

		$days = (int) $this->config['board3_most_viewed_days_' . $module_id];

		// Start at midnight, otherwise the query would never be cached
		$start_time = ($days > 0) ? (int) (floor(time() / self::SECONDS_PER_DAY) - $days) * self::SECONDS_PER_DAY : 0;

		$sql = 'SELECT ' . $this->modules_helper->get_topic_columns() . '
			FROM ' . TOPICS_TABLE . ' t, ' . FORUMS_TABLE . ' f
			WHERE ' . $forum_sql . '
				AND f.forum_id = t.forum_id
				AND t.topic_visibility = ' . ITEM_APPROVED . '
				AND t.topic_moved_id = 0
				AND t.topic_views > 0
				AND t.topic_time >= ' . (int) $start_time . '
			ORDER BY t.topic_views DESC, t.topic_id DESC';
		$result = $this->db->sql_query_limit($sql, max(1, (int) $this->config['board3_most_viewed_number_' . $module_id]), 0, self::CACHE_TIME);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		if (!function_exists('topic_status'))
		{
			include($this->phpbb_root_path . 'includes/functions_display.' . $this->php_ext);
		}

		$topic_vars = $this->modules_helper->get_topic_vars($rows, $this->config['board3_most_viewed_length_' . $module_id]);

		foreach ($rows as $key => $row)
		{
			$this->template->assign_block_vars('portal_most_viewed.topic', $topic_vars[$key] + [
				'U_TOPIC'	=> append_sid("{$this->phpbb_root_path}viewtopic.{$this->php_ext}", 'f=' . (int) $row['forum_id'] . '&amp;t=' . (int) $row['topic_id']),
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
			'title'	=> 'ACP_PORTAL_MOST_VIEWED',
			'vars'	=> [
				'legend1'	=> 'ACP_PORTAL_MOST_VIEWED',
				'board3_most_viewed_number_' . $module_id	=> ['lang' => 'PORTAL_MOST_VIEWED_NUMBER',	'validate' => 'int:1:50',	'type' => 'number:1:50',	'explain' => true],
				'board3_most_viewed_days_' . $module_id	=> ['lang' => 'PORTAL_MOST_VIEWED_DAYS',	'validate' => 'int:0:3650',	'type' => 'number:0:3650',	'explain' => true],
				'board3_most_viewed_length_' . $module_id	=> ['lang' => 'PORTAL_MOST_VIEWED_LENGTH',	'validate' => 'int:0:255',	'type' => 'number:0:255',	'explain' => true],
				'board3_most_viewed_forum_' . $module_id	=> ['lang' => 'PORTAL_MOST_VIEWED_FORUM',	'validate' => 'string',	'type' => 'custom',	'explain' => true, 'method' => ['board3.portal.modules_helper', 'generate_forum_select'], 'submit' => ['board3.portal.modules_helper', 'store_selected_forums']],
				'board3_most_viewed_exclude_' . $module_id	=> ['lang' => 'PORTAL_MOST_VIEWED_EXCLUDE',	'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_most_viewed_number_' . $module_id, 5);
		$this->config->set('board3_most_viewed_days_' . $module_id, 0);
		$this->config->set('board3_most_viewed_length_' . $module_id, 0);
		$this->config->set('board3_most_viewed_forum_' . $module_id, '');
		$this->config->set('board3_most_viewed_exclude_' . $module_id, 0);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_most_viewed_number_' . $module_id,
			'board3_most_viewed_days_' . $module_id,
			'board3_most_viewed_length_' . $module_id,
			'board3_most_viewed_forum_' . $module_id,
			'board3_most_viewed_exclude_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}
}
