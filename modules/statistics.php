<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\modules;

use board3\portal\includes\modules_helper;

/**
* @package Statistics
*/
class statistics extends module_base
{
	/** @var int Cache time of the newest user in seconds */
	const CACHE_TIME = 600;

	/** @var int There is not enough space for larger numbers next to each other */
	const MAX_TILE_NUMBER = 999999;

	/** @var int Tiles, small table and avatar. Boards without the setting use it as well. */
	const STYLE_MODERN = 0;

	/** @var int Simple list with all values */
	const STYLE_CLASSIC = 1;

	/**
	* Allowed columns: Just sum up your options (Exp: left + right = 10)
	* top		1
	* left		2
	* center	4
	* right		8
	* bottom	16
	*/
	public $columns = 10;

	/**
	* Default modulename
	*/
	public $name = 'STATISTICS';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_statistics.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-bar-chart';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_statistics_module';

	/**
	* custom acp template
	* file must be in "adm/style/portal/"
	*/
	public $custom_acp_tpl = '';

	/** @var \phpbb\cache\service */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var double Board days */
	protected $board_days;

	/**
	* Construct a search object
	*
	* @param \phpbb\cache\service $cache phpBB cache system
	* @param \phpbb\config\config $config phpBB config
	* @param \phpbb\db\driver\driver_interface $db phpBB database system
	* @param \phpbb\template\template $template phpBB template
	* @param \phpbb\user $user phpBB user object
	*/
	public function __construct($cache, $config, $db, $template, $user)
	{
		$this->cache = $cache;
		$this->config = $config;
		$this->db = $db;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		// Get totals language strings
		$l_total_user_s = $this->get_totals_language($this->config['num_users'], 'TOTAL_USERS');
		$l_total_post_s = $this->get_totals_language($this->config['num_posts'], 'TOTAL_POSTS', 'TOTAL_POSTS_COUNT');
		$l_total_topic_s = $this->get_totals_language($this->config['num_topics'], 'TOTAL_TOPICS');

		// Average statistics
		$this->board_days = (float) ((time() - $this->config['board_startdate']) / 86400);

		$topics_per_day		= round($this->config['num_topics'] / $this->board_days, 0);
		$posts_per_day		= round($this->config['num_posts'] / $this->board_days, 0);
		$users_per_day		= round($this->config['num_users'] / $this->board_days, 0);
		$topics_per_user	= round($this->config['num_topics'] / max(1, $this->config['num_users']), 0);
		$posts_per_user		= round($this->config['num_posts'] / max(1, $this->config['num_users']), 0);
		$posts_per_topic	= ($this->config['num_topics']) ? round($this->config['num_posts'] / $this->config['num_topics'], 0) : 0;

		// Mitigate incorrect averages on first day
		$topics_per_day = $this->get_first_day_average($topics_per_day, $this->config['num_topics']);
		$posts_per_day = $this->get_first_day_average($posts_per_day, $this->config['num_posts']);
		$users_per_day = $this->get_first_day_average($users_per_day, $this->config['num_users']);
		$topics_per_user = $this->get_first_day_average($topics_per_user, $this->config['num_topics']);
		$posts_per_user = $this->get_first_day_average($posts_per_user, $this->config['num_topics']);
		$posts_per_topic = $this->get_first_day_average($posts_per_topic, $this->config['num_posts']);

		// Get language variables for averages
		$l_topics_per_day_s = $this->get_average_language($this->config['num_topics'], 'TOPICS_PER_DAY');
		$l_posts_per_day_s = $this->get_average_language($this->config['num_posts'], 'POSTS_PER_DAY');
		$l_users_per_day_s = $this->get_average_language($this->config['num_users'], 'USERS_PER_DAY');
		$l_topics_per_user_s = $this->get_average_language($this->config['num_topics'], 'TOPICS_PER_USER');
		$l_posts_per_user_s = $this->get_average_language($this->config['num_posts'], 'POSTS_PER_USER');
		$l_posts_per_topic_s = $this->get_average_language($this->config['num_posts'], 'POSTS_PER_TOPIC');

		$topics_count = $this->get_topics_count();
		$days = max(1, $this->board_days);
		$num_posts = (int) $this->config['num_posts'];
		$num_topics = (int) $this->config['num_topics'];
		$num_users = (int) $this->config['num_users'];

		// Assign specific vars
		$this->template->assign_vars([
			'B3_TOTAL_POSTS'				=> $l_total_post_s,
			'B3_TOTAL_TOPICS'				=> $l_total_topic_s,
			'B3_TOTAL_USERS'				=> $l_total_user_s,
			'B3_NEWEST_USER'				=> sprintf($this->user->lang['NEWEST_USER'], get_username_string('full', $this->config['newest_user_id'], $this->config['newest_username'], $this->config['newest_user_colour'])),
			'B3_ANNOUNCE_COUNT'				=> $topics_count[POST_ANNOUNCE],
			'B3_STICKY_COUNT'				=> $topics_count[POST_STICKY],
			'B3_TOTAL_ATTACH'				=> ($this->config['allow_attachments']) ? $this->config['num_files'] : 0,

			// average stat
			'B3_TOPICS_PER_DAY'		=> sprintf($this->user->lang[$l_topics_per_day_s], $topics_per_day),
			'B3_POSTS_PER_DAY'		=> sprintf($this->user->lang[$l_posts_per_day_s], $posts_per_day),
			'B3_USERS_PER_DAY'		=> sprintf($this->user->lang[$l_users_per_day_s], $users_per_day),
			'B3_TOPICS_PER_USER'	=> sprintf($this->user->lang[$l_topics_per_user_s], $topics_per_user),
			'B3_POSTS_PER_USER'		=> sprintf($this->user->lang[$l_posts_per_user_s], $posts_per_user),
			'B3_POSTS_PER_TOPIC'	=> sprintf($this->user->lang[$l_posts_per_topic_s], $posts_per_topic),
		]);

		$this->template->assign_block_vars('portal_statistics', $this->get_newest_user() + [
			'MODULE_ID'			=> $module_id,
			'POSTS'				=> modules_helper::get_number($this->user, $num_posts),
			'TOPICS'			=> modules_helper::get_number($this->user, $num_topics),
			'USERS'				=> modules_helper::get_number($this->user, $num_users),
			'ANNOUNCEMENTS'		=> modules_helper::get_number($this->user, $topics_count[POST_ANNOUNCE]),
			'STICKIES'			=> modules_helper::get_number($this->user, $topics_count[POST_STICKY]),
			'ATTACHMENTS'		=> ($this->config['allow_attachments']) ? modules_helper::get_number($this->user, $this->config['num_files']) : '',
			'POSTS_PER_DAY'		=> $this->get_average($num_posts, $days),
			'TOPICS_PER_DAY'	=> $this->get_average($num_topics, $days),
			'POSTS_PER_USER'	=> $this->get_average($num_posts, $num_users),
			'TOPICS_PER_USER'	=> $this->get_average($num_topics, $num_users),
			'POSTS_PER_TOPIC'	=> $this->get_average($num_posts, $num_topics),
			'S_CLASSIC'			=> (int) $this->config['board3_statistics_style_' . $module_id] === self::STYLE_CLASSIC,
			'S_LONG_NUMBERS'	=> max($num_posts, $num_topics, $num_users) > self::MAX_TILE_NUMBER,
		]);

		return 'statistics_side.html';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'STATISTICS',
			'vars'	=> [
				'legend1'	=> 'STATISTICS',
				'board3_statistics_style_' . $module_id	=> ['lang' => 'PORTAL_STATS_STYLE',	'validate' => 'int:0:1',	'type' => 'select',	'explain' => true, 'function' => 'build_select', 'params' => [[
					self::STYLE_MODERN	=> 'PORTAL_STATS_MODERN',
					self::STYLE_CLASSIC	=> 'PORTAL_STATS_CLASSIC',
				], '{CONFIG_VALUE}']],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_statistics_style_' . $module_id, self::STYLE_MODERN);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$sql = 'DELETE FROM ' . CONFIG_TABLE . "
			WHERE config_name = '" . $db->sql_escape('board3_statistics_style_' . $module_id) . "'";
		return $db->sql_query($sql);
	}

	/**
	* Get an average with one decimal place
	*
	* @param int	$total	Total value
	* @param float	$count	Number of days, users or topics
	*
	* @return string Formatted number, large ones do not have a decimal place
	*/
	protected function get_average($total, $count)
	{
		$average = ($count > 0) ? $total / $count : 0;

		return modules_helper::get_number($this->user, $average, ($average < 100) ? 1 : 0);
	}

	/**
	* Get the newest user including the avatar
	*
	* @return array Template variables, empty if there is no user
	*/
	protected function get_newest_user()
	{
		$sql = 'SELECT user_id, username, user_colour, user_avatar, user_avatar_type, user_avatar_width, user_avatar_height
			FROM ' . USERS_TABLE . '
			WHERE user_id = ' . (int) $this->config['newest_user_id'];
		$result = $this->db->sql_query($sql, self::CACHE_TIME);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$row)
		{
			return [];
		}

		return $this->get_avatar_vars($row) + [
			'NEWEST_USER'	=> get_username_string('full', $row['user_id'], $row['username'], $row['user_colour']),
		];
	}

	/**
	* Get topics count by type
	*
	* @return array	Topics count array with type in array keys and count
	*		in array values
	*/
	public function get_topics_count()
	{
		if (($return_ary = $this->cache->get('_b3p_topics_type_count')) === false)
		{
			$return_ary = [
				POST_ANNOUNCE => 0,
				POST_STICKY => 0,
			];

			$sql_in = [
				POST_ANNOUNCE,
				POST_STICKY,
			];

			$sql = 'SELECT DISTINCT(topic_id) AS topic_id, topic_type AS type
						FROM ' . TOPICS_TABLE . '
						WHERE ' . $this->db->sql_in_set('topic_type', $sql_in, false);
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				switch ($row['type'])
				{
					case POST_ANNOUNCE:
						++$return_ary[POST_ANNOUNCE];
					break;

					case POST_STICKY:
						++$return_ary[POST_STICKY];
					break;
				}
			}
			$this->db->sql_freeresult($result);

			// cache topics type count for 1 hour
			$this->cache->put('_b3p_topics_type_count', $return_ary, 3600);
		}

		return $return_ary;
	}

	/**
	 * Get correct average per day on first day.
	 * The per day average will be higher than the total amount. This will
	 * result in incorrect statistics.
	 *
	 * @param int $average Average per day
	 * @param int $total Total value
	 *
	 * @return int Corrected average per day, if correction was necessary
	 */
	protected function get_first_day_average($average, $total)
	{
		return ($average > $total) ? $total : $average;
	}

	/**
	 * Get language string for totals
	 *
	 * @param int $total The total value
	 * @param string $language_variable Language variable of the total
	 * @param string $count_language_variable Optional language variable for count
	 *
	 * @return string Language string for total
	 */
	protected function get_totals_language($total, $language_variable, $count_language_variable = '')
	{
		if ($count_language_variable === '')
		{
			$count_language_variable = $language_variable;
		}

		return ($total == 0) ? sprintf($this->user->lang[$language_variable . '_ZERO'], $total) : sprintf($this->user->lang[$count_language_variable][2], $total);
	}

	/**
	 * Get language variable for averages
	 *
	 * @param int $total The total value
	 * @param string $language_variable Language variable of the total
	 *
	 * @return string Language string for total
	 */
	protected function get_average_language($total, $language_variable)
	{
		return ($total == 0) ? $language_variable . '_ZERO' : $language_variable . '_OTHER';
	}
}
