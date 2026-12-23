<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\includes;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class modules_helper
{
	/**
	* Auth object
	* @var \phpbb\auth\auth
	*/
	protected $auth;

	/**
	* phpBB config
	* @var \phpbb\config\config
	*/
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\controller\helper Controller helper */
	protected $controller_helper;

	/**
	* phpBB request
	* @var \phpbb\request\request
	*/
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/** @var string Styles table */
	protected $styles_table;

	/**
	* Constructor
	* NOTE: The parameters of this method must match in order and type with
	* the dependencies defined in the services.yml file for this service.
	* @param \phpbb\auth\auth $auth Auth object
	* @param \phpbb\config\config $config phpBB config
	* @param \phpbb\controller\helper $controller_helper Controller helper
	* @param \phpbb\db\driver\driver_interface $db Dbal connection
	* @param \phpbb\request\request $request phpBB request
	* @param string $styles_table Styles table
	* @param \phpbb\user $user phpBB user
	*/
	public function __construct($auth, $config, $controller_helper, $db, $request, string $styles_table, $user)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->controller_helper = $controller_helper;
		$this->db = $db;
		$this->request = $request;
		$this->styles_table = $styles_table;
		$this->user = $user;
	}

	/**
	* Get an array of forums the user is allowed to read
	* Password protected forums are left out until the user has entered the password
	*
	* @return array Array of forum IDs
	*/
	public function get_readable_forums()
	{
		$readable_forums = array_unique(array_keys($this->auth->acl_getf('f_read', true)));

		return array_diff($readable_forums, $this->user->get_passworded_forums());
	}

	/**
	* Get an array of disallowed forums
	*
	* @param bool $disallow_access Whether the array for disallowing access
	*			should be filled
	* @return array Array of forums the user is not allowed to access
	*/
	public function get_disallowed_forums($disallow_access)
	{
		if ($disallow_access == true)
		{
			$disallow_access = array_unique(array_merge(
				array_keys($this->auth->acl_getf('!f_read', true)),
				$this->user->get_passworded_forums()
			));
		}
		else
		{
			$disallow_access = [];
		}

		return $disallow_access;
	}

	/**
	* Generate select box
	*
	* @param string	$key			Key of select box
	* @param array	$select_ary		Array of select box options
	* @param array	$selected_options	Array of selected options
	* @param bool $multiple Whether multiple options should be selectable
	*
	* @return string HTML code of select box
	* @access public
	*/
	public function generate_select_box($key, $select_ary, $selected_options, $multiple = false)
	{
		// Build options
		$options = '<select id="' . $key . '" name="' . $key;
		$options .= ($multiple) ? '[]" multiple="multiple">' : '">';
		foreach ($select_ary as $id => $option)
		{
			$options .= '<option value="' . $option['value'] . '"' . ((in_array($option['value'], $selected_options)) ? ' selected' : '') . (!empty($option['disabled']) ? ' disabled="disabled" class="disabled-option"' : '') . '>' . $option['title'] . '</option>';
		}
		$options .= '</select>';

		return $options;
	}

	/**
	* Generate forum select box
	*
	* @param string $value	Value of select box
	* @param string $key	Key of select box
	*
	* @return string HTML code of select box
	* @access public
	*/
	public function generate_forum_select($value, $key)
	{
		$forum_list = make_forum_select(false, false, true, true, true, false, true);

		$selected_options = $select_ary = [];
		if (isset($this->config[$key]) && strlen($this->config[$key]) > 0)
		{
			$selected_options = explode(',', $this->config[$key]);
		}

		// Build forum options
		foreach ($forum_list as $f_id => $f_row)
		{
			$select_ary[] = [
				'value'		=> $f_id,
				'title'		=> $f_row['padding'] . $f_row['forum_name'],
				'disabled'	=> $f_row['disabled'],
			];
		}

		return $this->generate_select_box($key, $select_ary, $selected_options, true);
	}

	/**
	* Store selected forums
	*
	* @param string $key Key name
	*
	* @return null
	* @access public
	*/
	public function store_selected_forums($key)
	{
		// Get selected extensions
		$values = $this->request->variable($key, [0 => '']);
		$news = implode(',', array_map('intval', $values));

		$this->store_config_list($key, $news, 'B3P_TOO_MANY_FORUMS');
	}

	/**
	 * Wrapper method for controller_helper::route()
	 *
	 * @param string $route Route name
	 * @param array $params Route parameters
	 * @param bool $is_amp
	 * @param bool $session_id
	 * @param bool $reference_type
	 *
	 * @return string URL for route
	 */
	public function route($route, $params = [], $is_amp = true, $session_id = false, $reference_type = UrlGeneratorInterface::ABSOLUTE_PATH)
	{
		return $this->controller_helper->route($route, $params, $is_amp, $session_id, $reference_type);
	}

	/**
	 * Display radio buttons for left/right choice
	 *
	 * @param int $value Selected value
	 * @param string $key Key of config variable
	 *
	 * @return string
	 */
	public function display_left_right($value, $key)
	{
		$radio_ary = [0 => 'PORTAL_SHOW_ALL_LEFT', 1 => 'PORTAL_SHOW_ALL_RIGHT'];

		return h_radio($key, $radio_ary, $value, $key);
	}

	/**
	 * Store left right choice
	 *
	 * @param string $key Config key
	 */
	public function store_left_right($key)
	{
		// Get selected side
		$value = $this->request->variable($key, 0);

		$this->config->set($key, $value);
	}

	/**
	* Show available styles
	*
	* @return string Select with available styles
	*/
	public function display_fa_styles(): string
	{
		$portal_fa_styles = array_map([self::class, 'normalize_style_name'], (array) json_decode($this->config->offsetGet('board3_portal_fa_styles')));
		$options = '';
		$query = 'SELECT style_name
			FROM ' . $this->styles_table;
		$result = $this->db->sql_query($query);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$style_name = self::normalize_style_name($row['style_name']);
			$options .= '<option value="' . utf8_htmlspecialchars($style_name) . '"';
			if (in_array($style_name, $portal_fa_styles))
			{
				$options .= ' selected';
			}
			$options .= '>' . utf8_htmlspecialchars($style_name) . '</option>';
		}
		$this->db->sql_freeresult($result);
		return '<select id="board3_fa_styles" name="board3_fa_styles[]" multiple>' . $options . '</select>';
	}

	/**
	* Save styles that have been set as Font Awesome styles
	*
	* @param string $key Key of the parameter
	*/
	public function store_fa_styles(string $key): void
	{
		$style_array = array_map([self::class, 'normalize_style_name'], $this->request->variable($key, [''], true));
		$this->store_config_list('board3_portal_fa_styles', json_encode($style_array, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
	}

	/**
	* Normalize a style name for comparisons
	* phpBB stores the name unescaped when installing a style, but escaped
	* after it has been edited in the ACP.
	*
	* @param string $style_name Style name
	*
	* @return string Style name without HTML entities
	*/
	public static function normalize_style_name(string $style_name): string
	{
		return htmlspecialchars_decode($style_name, ENT_COMPAT);
	}

	/**
	* Store a list of selected entries in the config
	*
	* @param string $key Config key
	* @param string $list Selected entries as string
	* @param string $error Language key of the error message
	*/
	public function store_config_list(string $key, string $list, string $error = 'B3P_TOO_MANY_SELECTED'): void
	{
		// Config values are limited to 255 characters
		if (utf8_strlen($list) > 255)
		{
			trigger_error($this->user->lang($error) . '<br><br><a href="javascript:history.back();">&laquo; ' . $this->user->lang('BACK_TO_PREV') . '</a>', E_USER_WARNING);
		}

		$this->config->set($key, $list);
	}
}
