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
* @package Carousel
*/
class carousel extends module_base
{
	/** @var int Time in seconds for which the results of queries are cached */
	const CACHE_TIME = 60;

	/** @var int Minimum height in pixels */
	const MIN_HEIGHT = 100;

	/** @var int Number of topics to look at for each image, not every topic has got one */
	const SEARCH_FACTOR = 5;

	/**
	* Allowed columns: Just sum up your options (Exp: left + right = 10)
	* top		1
	* left		2
	* center	4
	* right		8
	* bottom	16
	*/
	public $columns = 21;

	/**
	* Default modulename
	*/
	public $name = 'PORTAL_CAROUSEL';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_latest_news.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-picture-o';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_carousel_module';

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
		$this->template->assign_block_vars('portal_carousel', [
			'MODULE_ID'		=> $module_id,
			'INTERVAL'		=> (int) $this->config['board3_carousel_interval_' . $module_id],
			'HEIGHT'		=> max(self::MIN_HEIGHT, (int) $this->config['board3_carousel_height_' . $module_id]),
		]);

		$forum_sql = $this->modules_helper->get_forum_sql(
			$this->config['board3_carousel_forum_' . $module_id],
			(bool) $this->config['board3_carousel_exclude_' . $module_id],
			't.forum_id'
		);

		if ($forum_sql === false)
		{
			return 'carousel_center.html';
		}

		$number = max(1, (int) $this->config['board3_carousel_number_' . $module_id]);
		$images_only = (bool) $this->config['board3_carousel_images_only_' . $module_id];

		// Only posts with attachments or [img] are able to provide an image
		$image_sql = ($images_only) ? ' AND (p.post_attachment = 1 OR p.post_text ' . $this->db->sql_like_expression($this->db->get_any_char() . '[img' . $this->db->get_any_char()) . ')' : '';

		$sql_array = [
			'SELECT'	=> 't.topic_id, t.forum_id, t.topic_title, t.topic_time, f.forum_name, u.user_id, u.username, u.user_colour,
				p.post_id, p.post_username, p.post_text, p.post_attachment, p.bbcode_uid, p.bbcode_bitfield, p.enable_bbcode, p.enable_smilies, p.enable_magic_url',
			'FROM'		=> [
				TOPICS_TABLE	=> 't',
			],
			'LEFT_JOIN'	=> [
				[
					'FROM'	=> [POSTS_TABLE => 'p'],
					'ON'	=> 'p.post_id = t.topic_first_post_id',
				],
				[
					'FROM'	=> [FORUMS_TABLE => 'f'],
					'ON'	=> 'f.forum_id = t.forum_id',
				],
				[
					'FROM'	=> [USERS_TABLE => 'u'],
					'ON'	=> 'u.user_id = t.topic_poster',
				],
			],
			'WHERE'		=> $forum_sql . '
				AND t.topic_visibility = ' . ITEM_APPROVED . '
				AND t.topic_moved_id = 0
				AND p.post_visibility = ' . ITEM_APPROVED . $image_sql,
			'ORDER_BY'	=> 't.topic_time DESC, t.topic_id DESC',
		];

		// Some posts might not have any usable image, therefore look at a few more topics
		$result = $this->db->sql_query_limit($this->db->sql_build_query('SELECT', $sql_array), ($images_only) ? $number * self::SEARCH_FACTOR : $number, 0, self::CACHE_TIME);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		$attachments = $this->post_content->get_attachments($rows);
		$count = 0;

		foreach ($rows as $row)
		{
			if ($count >= $number)
			{
				break;
			}

			$image = $this->post_content->get_first_image($row, $attachments[$row['post_id']] ?? [], false);
			if ($image === '' && $images_only)
			{
				continue;
			}

			$this->template->assign_block_vars('portal_carousel.slide', [
				'U_TOPIC'		=> append_sid("{$this->phpbb_root_path}viewtopic.{$this->php_ext}", 'f=' . (int) $row['forum_id'] . '&amp;t=' . (int) $row['topic_id']),
				'U_IMAGE'		=> $image,
				'TITLE'			=> censor_text($row['topic_title']),
				'FORUM_NAME'	=> $row['forum_name'],
				'AUTHOR'		=> get_username_string('username', $row['user_id'], $row['username'], $row['user_colour'], $row['post_username']),
				'TIME'			=> $this->user->format_date($row['topic_time']),
				'EXCERPT'		=> $this->post_content->get_excerpt($row, (int) $this->config['board3_carousel_length_' . $module_id]),
			]);
			++$count;
		}

		return 'carousel_center.html';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_CAROUSEL',
			'vars'	=> [
				'legend1'	=> 'ACP_PORTAL_CAROUSEL',
				'board3_carousel_number_' . $module_id	=> ['lang' => 'PORTAL_CAROUSEL_NUMBER',	'validate' => 'int:1:20',	'type' => 'number:1:20',	'explain' => true],
				'board3_carousel_forum_' . $module_id	=> ['lang' => 'PORTAL_CAROUSEL_FORUM',	'validate' => 'string',	'type' => 'custom',	'explain' => true, 'method' => ['board3.portal.modules_helper', 'generate_forum_select'], 'submit' => ['board3.portal.modules_helper', 'store_selected_forums']],
				'board3_carousel_exclude_' . $module_id	=> ['lang' => 'PORTAL_CAROUSEL_EXCLUDE',	'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
				'board3_carousel_images_only_' . $module_id	=> ['lang' => 'PORTAL_CAROUSEL_IMAGES_ONLY',	'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
				'board3_carousel_length_' . $module_id	=> ['lang' => 'PORTAL_CAROUSEL_LENGTH',	'validate' => 'int:0:500',	'type' => 'number:0:500',	'explain' => true],
				'board3_carousel_height_' . $module_id	=> ['lang' => 'PORTAL_CAROUSEL_HEIGHT',	'validate' => 'int:100:800',	'type' => 'number:100:800',	'explain' => true, 'append' => ' ' . $this->user->lang('PIXEL')],
				'board3_carousel_interval_' . $module_id	=> ['lang' => 'PORTAL_CAROUSEL_INTERVAL',	'validate' => 'int:0:60',	'type' => 'number:0:60',	'explain' => true],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_carousel_number_' . $module_id, 5);
		$this->config->set('board3_carousel_forum_' . $module_id, '');
		$this->config->set('board3_carousel_exclude_' . $module_id, 0);
		$this->config->set('board3_carousel_images_only_' . $module_id, 1);
		$this->config->set('board3_carousel_length_' . $module_id, 120);
		$this->config->set('board3_carousel_height_' . $module_id, 300);
		$this->config->set('board3_carousel_interval_' . $module_id, 6);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_carousel_number_' . $module_id,
			'board3_carousel_forum_' . $module_id,
			'board3_carousel_exclude_' . $module_id,
			'board3_carousel_images_only_' . $module_id,
			'board3_carousel_length_' . $module_id,
			'board3_carousel_height_' . $module_id,
			'board3_carousel_interval_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}
}
