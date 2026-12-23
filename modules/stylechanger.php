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
* @package Stylechanger
*/
class stylechanger extends module_base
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
	public $name = 'BOARD_STYLE';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_style.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-paint-brush';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_stylechanger_module';

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/**
	* Construct a stylechanger object
	*
	* @param \phpbb\config\config $config phpBB config
	* @param \phpbb\template\template $template phpBB template
	* @param \phpbb\db\driver\driver_interface $db Database driver
	* @param \phpbb\request\request_interface $request phpBB request
	* @param \phpbb\user $user phpBB user object
	*/
	public function __construct(
		$config,
		$template,
		$db,
		$request,
		$user,
	)
	{
		$this->config	= $config;
		$this->template	= $template;
		$this->db		= $db;
		$this->request	= $request;
		$this->user		= $user;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		$style_count = 0;
		$style_select = '';

		// Get the current request URL
		$current_url = $this->request->server('REQUEST_URI', '');

		// Decode HTML entities before parsing the URL
		$current_url = html_entity_decode($current_url, ENT_QUOTES | ENT_HTML5, 'UTF-8');

		$url_parts = parse_url($current_url);
		$current_path = $url_parts['path'] ?? '';
		$query_params = [];

		if (!empty($url_parts['query']))
		{
			parse_str($url_parts['query'], $query_params);
		}

		$sql = 'SELECT style_id, style_name
			FROM ' . STYLES_TABLE . '
			WHERE style_active = 1
			ORDER BY LOWER(style_name) ASC';
		$result = $this->db->sql_query($sql, 3600);

		while ($row = $this->db->sql_fetchrow($result))
		{
			// Keep the current page and replace the style parameter
			$query_params['style'] = (int) $row['style_id'];

			$url = $current_path . '?' . http_build_query($query_params);

			++$style_count;

			$style_select .= '<option value="' . htmlentities($url, ENT_QUOTES) . '"' .
				($row['style_id'] == $this->user->style['style_id'] ? ' selected' : '') .
				'>' . utf8_htmlspecialchars(htmlspecialchars_decode($row['style_name'], ENT_COMPAT)) . '</option>';
		}

		$this->db->sql_freeresult($result);

		if (strlen($style_select))
		{
			$this->template->assign_var('STYLE_SELECT', $style_select);
		}

		// Assign specific vars
		$this->template->assign_vars([
			'S_STYLE_OPTIONS'	=> ($this->config['override_user_style'] || $style_count < 2) ? '' : $style_select,
		]);

		return 'stylechanger_side.html';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'BOARD_STYLE',
			'vars'	=> [],
		];
	}
}
