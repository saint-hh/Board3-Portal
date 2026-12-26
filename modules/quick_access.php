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
* @package Quick access
*/
class quick_access extends module_base
{
	/** @var array Font Awesome icons of the tiles in the order they are shown */
	const TILES = [
		'unread'		=> 'fa-newspaper-o',
		'own'			=> 'fa-comments',
		'watched'		=> 'fa-eye',
		'bookmarks'		=> 'fa-bookmark',
		'messages'		=> 'fa-envelope',
		'notifications'	=> 'fa-bell',
		'drafts'		=> 'fa-file-text-o',
		'search'		=> 'fa-search',
		'forums'		=> 'fa-list',
		'post'			=> 'fa-pencil',
	];

	/** @var string Tiles of a new module */
	const DEFAULT_TILES = 'unread,own,watched,bookmarks,messages,notifications,drafts,search,post';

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
	public $name = 'PORTAL_QUICK_ACCESS';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_menu.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-bolt';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_quick_access_module';

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $controller_helper;

	/** @var \phpbb\language\language */
	protected $lang;

	/** @var \phpbb\request\request_interface */
	protected $request;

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
	* @param \phpbb\auth\auth $auth phpBB auth
	* @param \phpbb\config\config $config phpBB config
	* @param \phpbb\controller\helper $controller_helper Controller helper
	* @param \phpbb\language\language $lang phpBB language
	* @param \phpbb\request\request_interface $request phpBB request
	* @param \phpbb\template\template $template phpBB template
	* @param \phpbb\user $user phpBB user
	* @param string $phpbb_root_path phpBB root path
	* @param string $php_ext PHP file extension
	*/
	public function __construct($auth, $config, $controller_helper, $lang, $request, $template, $user, $phpbb_root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->controller_helper = $controller_helper;
		$this->lang = $lang;
		$this->request = $request;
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
		$this->assign_tiles($module_id);

		return 'quick_access_center.html';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		$this->assign_tiles($module_id);

		return 'quick_access_side.html';
	}

	/**
	* Assign the tiles to the template
	*
	* @param int $module_id Module ID
	*/
	protected function assign_tiles($module_id)
	{
		$this->template->assign_block_vars('portal_quick_access', [
			'MODULE_ID'	=> $module_id,
		]);

		$urls = $this->get_urls();

		foreach ($this->get_selected($module_id) as $tile)
		{
			if (isset($urls[$tile]))
			{
				$this->template->assign_block_vars('portal_quick_access.tile', [
					'ICON'	=> self::TILES[$tile],
					'NAME'	=> $tile,
					'TITLE'	=> $this->lang->lang($this->get_language_key($tile)),
					'U_TILE'	=> $urls[$tile],
				]);
			}
		}
	}

	/**
	* Get the links of all tiles the user is able to use. The template adds the ones of the messages, notifications and
	* the new topic as phpBB and the portal do not know them before the header of the page.
	*
	* @return array Links with the names of the tiles as key
	*/
	protected function get_urls()
	{
		$urls = [
			'forums'	=> append_sid("{$this->phpbb_root_path}index.{$this->php_ext}"),
			'unread'	=> $this->controller_helper->route('board3_portal_feed_controller'),
		];

		if ($this->config['load_search'] && $this->auth->acl_get('u_search') && $this->auth->acl_getf_global('f_search'))
		{
			$urls['search'] = append_sid("{$this->phpbb_root_path}search.{$this->php_ext}");
		}

		if (!$this->user->data['is_registered'])
		{
			return $urls;
		}

		$ucp = "{$this->phpbb_root_path}ucp.{$this->php_ext}";

		$urls += [
			'messages'		=> '',
			'notifications'	=> '',
			'own'			=> $this->controller_helper->route('board3_portal_feed_controller', ['tab' => 'own']),
			'post'			=> '',
		];

		if ($this->config['allow_topic_notify'] || $this->config['allow_forum_notify'])
		{
			$urls['watched'] = $this->controller_helper->route('board3_portal_feed_controller', ['tab' => 'watched']);
		}

		if ($this->config['allow_bookmarks'])
		{
			$urls['bookmarks'] = append_sid($ucp, 'i=ucp_main&amp;mode=bookmarks');
		}

		if ($this->auth->acl_get('u_savedrafts'))
		{
			$urls['drafts'] = append_sid($ucp, 'i=ucp_main&amp;mode=drafts');
		}

		return $urls;
	}

	/**
	* Get the tiles that have been selected in the ACP
	*
	* @param int $module_id Module ID
	*
	* @return array Names of the tiles
	*/
	protected function get_selected($module_id)
	{
		return array_values(array_intersect(array_keys(self::TILES), explode(',', $this->config['board3_quick_access_tiles_' . $module_id])));
	}

	/**
	* Get the language key of a tile
	*
	* @param string $tile Name of the tile
	*
	* @return string Language key
	*/
	protected function get_language_key($tile)
	{
		return 'PORTAL_QUICK_' . strtoupper($tile);
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_QUICK_ACCESS',
			'vars'	=> [
				'legend1'	=> 'ACP_PORTAL_QUICK_ACCESS',
				'board3_quick_access_tiles_' . $module_id	=> ['lang' => 'PORTAL_QUICK_TILES',	'validate' => 'string',	'type' => 'custom',	'explain' => true, 'method' => 'select_tiles', 'submit' => 'store_tiles'],
			],
		];
	}

	/**
	* Create the checkboxes of the tiles
	*
	* @param mixed	$value		Value of the setting
	* @param string	$key		Key of the setting
	* @param int	$module_id	Module ID
	*
	* @return string HTML code of the checkboxes
	*/
	public function select_tiles($value, $key, $module_id)
	{
		$selected = $this->get_selected($module_id);
		$html = '';

		foreach (self::TILES as $tile => $icon)
		{
			$html .= '<label class="portal-check"><input type="checkbox" class="radio" name="' . $key . '[]" value="' . $tile . '"' . (in_array($tile, $selected) ? ' checked="checked"' : '') . '> ' . $this->lang->lang($this->get_language_key($tile)) . '</label>';
		}

		return $html;
	}

	/**
	* Store the selected tiles
	*
	* @param string	$key		Key of the setting
	* @param int	$module_id	Module ID
	*/
	public function store_tiles($key, $module_id)
	{
		$tiles = array_intersect(array_keys(self::TILES), $this->request->variable($key, [0 => '']));
		$this->config->set('board3_quick_access_tiles_' . $module_id, implode(',', $tiles));
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_quick_access_tiles_' . $module_id, self::DEFAULT_TILES);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$sql = 'DELETE FROM ' . CONFIG_TABLE . "
			WHERE config_name = '" . $db->sql_escape('board3_quick_access_tiles_' . $module_id) . "'";
		return $db->sql_query($sql);
	}
}
