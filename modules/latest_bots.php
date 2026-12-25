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
* @package Latest Bots
*/
class latest_bots extends module_base
{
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
	public $name = 'LATEST_BOTS';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_bots.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-android';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_latest_bots_module';

	/**
	* hide module name in ACP configuration page
	*/
	public $hide_name = false;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	* Construct a latest bots object
	*
	* @param \phpbb\config\config $config phpBB config
	* @param \phpbb\db\driver\driver_interface $db phpBB db driver
	* @param \phpbb\template\template $template phpBB template
	* @param \phpbb\user $user phpBB user object
	*/
	public function __construct($config, $db, $template, $user)
	{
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
		// Last x visited bots
		$sql = 'SELECT username, user_colour, user_lastvisit, user_avatar, user_avatar_type, user_avatar_width, user_avatar_height
			FROM ' . USERS_TABLE . '
			WHERE user_type = ' . USER_IGNORE . '
			AND user_lastvisit > 0
			ORDER BY user_lastvisit DESC';
		$result = $this->db->sql_query_limit($sql, $this->config['board3_last_visited_bots_number_' . $module_id], 0, 600);

		$show_module = false;

		while ($row = $this->db->sql_fetchrow($result))
		{
			$this->template->assign_block_vars('last_visited_bots', $this->get_avatar_vars($row) + [
				'BOT_ICON'			=> $this->get_bot_icon($row['username']),
				'BOT_NAME'			=> get_username_string('full', '', $row['username'], $row['user_colour']),
				'LAST_VISIT_DATE'	=> $this->user->format_date($row['user_lastvisit']),
			]);
			$show_module = true;
		}
		$this->db->sql_freeresult($result);

		if ($show_module)
		{
			return 'latest_bots_side.html';
		}
	}

	/**
	* Get the Font Awesome icon of the company a bot belongs to
	*
	* @param string $name Name of the bot
	*
	* @return string CSS class of the icon, empty if there is none
	*/
	protected function get_bot_icon($name)
	{
		$icons = [
			'amazon'			=> 'fa-amazon',
			'^apple'			=> 'fa-apple',
			'baidu'				=> 'fa-paw',
			'^bing|^msn'		=> 'fa-windows',
			'facebook|^meta-'	=> 'fa-facebook',
			'google'			=> 'fa-google',
			'linkedin'			=> 'fa-linkedin',
			'pinterest'			=> 'fa-pinterest-p',
			'reddit'			=> 'fa-reddit-alien',
			'telegrambot'		=> 'fa-telegram',
			'twitter'			=> 'fa-twitter',
			'yahoo'				=> 'fa-yahoo',
		];

		foreach ($icons as $pattern => $icon)
		{
			if (preg_match('/' . $pattern . '/i', $name))
			{
				return $icon;
			}
		}

		return '';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_BOTS_SETTINGS',
			'vars'	=> [
				'legend1'							=> 'ACP_PORTAL_BOTS_SETTINGS',
				'board3_last_visited_bots_number_' . $module_id	=> ['lang' => 'PORTAL_LAST_VISITED_BOTS_NUMBER' ,	'validate' => 'int',		'type' => 'number:0:999',		 'explain' => true],
			]
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_last_visited_bots_number_' . $module_id, 1);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_last_visited_bots_number_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}
}
