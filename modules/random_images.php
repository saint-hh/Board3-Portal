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
* @package Random images
*/
class random_images extends module_base
{
	/** @var int Only the latest images are used */
	const MAX_IMAGES = 1000;

	/** @var int Time in seconds for which the results of queries are cached */
	const CACHE_TIME = 600;

	/** @var int Number of images to look at for each image, some of them might be too small */
	const SEARCH_FACTOR = 10;

	/** @var int Icons and other small images are only used if there are no other images */
	const MIN_WIDTH = 240;

	/** @var int */
	const MIN_HEIGHT = 120;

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
	public $name = 'PORTAL_RANDOM_IMAGES';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_attach.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-camera';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_random_images_module';

	/** @inheritdoc */
	protected $multiple_includes = true;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \FastImageSize\FastImageSize */
	protected $imagesize;

	/** @var \board3\portal\includes\modules_helper */
	protected $modules_helper;

	/** @var \board3\portal\portal\post_content */
	protected $post_content;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var string */
	protected $phpbb_root_path;

	/** @var string */
	protected $php_ext;

	/**
	* Constructor
	*
	* @param \phpbb\auth\auth $auth phpBB auth object
	* @param \phpbb\config\config $config phpBB config
	* @param \phpbb\db\driver\driver_interface $db Database driver
	* @param \FastImageSize\FastImageSize $imagesize Image size reader
	* @param \board3\portal\includes\modules_helper $modules_helper Portal modules helper
	* @param \board3\portal\portal\post_content $post_content Portal post content helper
	* @param \phpbb\template\template $template phpBB template
	* @param string $phpbb_root_path phpBB root path
	* @param string $php_ext PHP file extension
	*/
	public function __construct($auth, $config, $db, $imagesize, $modules_helper, $post_content, $template, $phpbb_root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->imagesize = $imagesize;
		$this->modules_helper = $modules_helper;
		$this->post_content = $post_content;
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
	* Assign random images to the template
	*
	* @param int	$module_id	Module ID
	* @param string	$type		Module type: center or side
	*
	* @return string Template file
	*/
	protected function parse_template($module_id, $type)
	{
		$this->template->assign_block_vars('portal_random_images', [
			'MODULE_ID'	=> $module_id,
			'U_RELOAD'	=> $this->modules_helper->route('board3_portal_controller'),
			'INTERVAL'	=> (int) $this->config['board3_random_images_interval_' . $module_id],
		]);

		$template_file = 'random_images_' . $type . '.html';

		if (!$this->config['allow_attachments'] || !$this->auth->acl_get('u_download'))
		{
			return $template_file;
		}

		$forum_sql = $this->modules_helper->get_forum_sql(
			$this->config['board3_random_images_forum_' . $module_id],
			(bool) $this->config['board3_random_images_exclude_' . $module_id],
			't.forum_id',
			array_keys($this->auth->acl_getf('f_download', true))
		);

		if ($forum_sql === false)
		{
			return $template_file;
		}

		// Selecting random rows by the database would be too slow for large boards
		$sql_array = [
			'SELECT'	=> 'a.attach_id',
			'FROM'		=> [
				ATTACHMENTS_TABLE	=> 'a',
				POSTS_TABLE			=> 'p',
				TOPICS_TABLE		=> 't',
			],
			'WHERE'		=> $forum_sql . '
				AND a.in_message = 0
				AND a.is_orphan = 0
				AND ' . $this->db->sql_in_set('a.extension', ['gif', 'jpg', 'jpeg', 'png', 'webp']) . '
				AND a.mimetype ' . $this->db->sql_like_expression('image/' . $this->db->get_any_char()) . '
				AND p.post_id = a.post_msg_id
				AND p.post_visibility = ' . ITEM_APPROVED . '
				AND t.topic_id = p.topic_id
				AND t.topic_visibility = ' . ITEM_APPROVED,
			'ORDER_BY'	=> 'a.attach_id DESC',
		];
		$result = $this->db->sql_query_limit($this->db->sql_build_query('SELECT', $sql_array), self::MAX_IMAGES, 0, self::CACHE_TIME);
		$attach_ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'attach_id'));
		$this->db->sql_freeresult($result);

		if (empty($attach_ids))
		{
			return $template_file;
		}

		shuffle($attach_ids);
		$number = max(1, (int) $this->config['board3_random_images_number_' . $module_id]);
		$attach_ids = array_slice($attach_ids, 0, $number * self::SEARCH_FACTOR);

		$sql_array = [
			'SELECT'	=> 'a.attach_id, a.physical_filename, a.mimetype, a.filesize, a.thumbnail, p.post_id, t.topic_title',
			'FROM'		=> [
				ATTACHMENTS_TABLE	=> 'a',
				POSTS_TABLE			=> 'p',
				TOPICS_TABLE		=> 't',
			],
			'WHERE'		=> $this->db->sql_in_set('a.attach_id', $attach_ids) . '
				AND p.post_id = a.post_msg_id
				AND t.topic_id = p.topic_id',
		];
		$result = $this->db->sql_query($this->db->sql_build_query('SELECT', $sql_array));
		$rows = array_column($this->db->sql_fetchrowset($result), null, 'attach_id');
		$this->db->sql_freeresult($result);

		foreach ($this->select_images($attach_ids, $rows, $number) as $row)
		{
			$this->template->assign_block_vars('portal_random_images.image', [
				'U_IMAGE'	=> $this->post_content->get_attachment_url($row, $row['use_thumbnail']),
				'U_FULL_IMAGE'	=> $this->post_content->get_attachment_url($row, false),
				'U_POST'	=> append_sid("{$this->phpbb_root_path}viewtopic.{$this->php_ext}", 'p=' . (int) $row['post_id']) . '#p' . (int) $row['post_id'],
				'TITLE'		=> censor_text($row['topic_title']),
				'WIDTH'		=> $row['width'],
				'HEIGHT'	=> $row['height'],
			]);
		}

		return $template_file;
	}

	/**
	* Select images that are large enough. The remaining places are filled with smaller ones.
	*
	* @param array	$attach_ids	Attachment IDs in random order
	* @param array	$rows		Database rows of the attachments, indexed by the attachment ID
	* @param int	$number		Number of images
	*
	* @return array Database rows of the images including the size
	*/
	protected function select_images($attach_ids, $rows, $number)
	{
		$images = $small_images = [];

		foreach ($attach_ids as $attach_id)
		{
			if (count($images) >= $number)
			{
				break;
			}

			if (!isset($rows[$attach_id]))
			{
				continue;
			}

			$row = $rows[$attach_id];
			$row['use_thumbnail'] = !$this->post_content->use_original($row);
			$size = $this->get_image_size($row);

			if (!$size)
			{
				continue;
			}

			$row['width'] = (int) $size['width'];
			$row['height'] = (int) $size['height'];

			if ($row['width'] >= self::MIN_WIDTH && $row['height'] >= self::MIN_HEIGHT)
			{
				$images[] = $row;
			}
			else
			{
				$small_images[] = $row;
			}
		}

		return array_slice(array_merge($images, $small_images), 0, $number);
	}

	/**
	* Get the size of the file that will be displayed
	*
	* @param array $row Database row of the attachment
	*
	* @return array|bool Array with width and height or false if the file is missing or not an image
	*/
	protected function get_image_size($row)
	{
		$file = $this->phpbb_root_path . $this->config['upload_path'] . '/' . (($row['use_thumbnail'] && $row['thumbnail']) ? 'thumb_' : '') . utf8_basename($row['physical_filename']);

		if (!is_readable($file))
		{
			return false;
		}

		$size = $this->imagesize->getImageSize($file, $row['mimetype']);

		return (!empty($size['width']) && !empty($size['height'])) ? $size : false;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_RANDOM_IMAGES',
			'vars'	=> [
				'legend1'	=> 'ACP_PORTAL_RANDOM_IMAGES',
				'board3_random_images_number_' . $module_id	=> ['lang' => 'PORTAL_RANDOM_IMAGES_NUMBER',	'validate' => 'int:1:20',	'type' => 'number:1:20',	'explain' => true],
				'board3_random_images_interval_' . $module_id	=> ['lang' => 'PORTAL_RANDOM_IMAGES_INTERVAL',	'validate' => 'int:0:600',	'type' => 'number:0:600',	'explain' => true],
				'board3_random_images_forum_' . $module_id	=> ['lang' => 'PORTAL_RANDOM_IMAGES_FORUM',	'validate' => 'string',	'type' => 'custom',	'explain' => true, 'method' => ['board3.portal.modules_helper', 'generate_forum_select'], 'submit' => ['board3.portal.modules_helper', 'store_selected_forums']],
				'board3_random_images_exclude_' . $module_id	=> ['lang' => 'PORTAL_RANDOM_IMAGES_EXCLUDE',	'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_random_images_number_' . $module_id, 1);
		$this->config->set('board3_random_images_interval_' . $module_id, 0);
		$this->config->set('board3_random_images_forum_' . $module_id, '');
		$this->config->set('board3_random_images_exclude_' . $module_id, 0);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_random_images_number_' . $module_id,
			'board3_random_images_interval_' . $module_id,
			'board3_random_images_forum_' . $module_id,
			'board3_random_images_exclude_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}
}
