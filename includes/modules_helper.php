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
	/** @var int Topics with more pages do not show all of them */
	const MAX_TOPIC_PAGES = 5;

	/** @var string Icon of the portal if there is no other one in the settings */
	const PORTAL_ICON = 'fa-th-large';

	/** @var string Icon of the portal before version 3.3 */
	const PORTAL_ICON_CLASSIC = 'fa-university';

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
		foreach ($select_ary as $option)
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
	 * Get URL of the portal page with additional parameters
	 *
	 * @param string $params Parameters including anchor, HTML escaped
	 *
	 * @return string URL
	 */
	public function portal_url($params)
	{
		// The URL already contains the session ID if the browser has not sent any cookies yet
		$url = $this->route('board3_portal_controller');

		return $url . ((strpos($url, '?') === false) ? '?' : '&amp;') . $params;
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
		$radio_ary = [0 => 'PORTAL_SHOW_ALL_LEFT', 1 => 'PORTAL_SHOW_ALL_RIGHT', 2 => 'PORTAL_SHOW_ALL_BOTH'];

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

		$this->config->set($key, in_array($value, [0, 1, 2]) ? $value : 0);
	}

	/**
	* Display whether attachments are shown and how many of them
	*
	* @param int	$value	Maximum number of attachments, -1 for all of them and 0 to hide them
	* @param string	$key	Key of the setting
	*
	* @return string HTML code
	*/
	public function display_attachments($value, $key)
	{
		return h_radio($key, [1 => 'YES', 0 => 'NO'], $value ? 1 : 0, $key) .
			' <label class="portal-attachments-limit">' . $this->user->lang('PORTAL_ATTACHMENTS_LIMIT') .
			' <input type="number" name="' . $key . '_limit" value="' . max(0, (int) $value) . '" min="0" max="99"></label>';
	}

	/**
	* Store whether attachments are shown and how many of them
	*
	* @param string $key Key of the setting
	*/
	public function store_attachments($key)
	{
		$limit = max(0, min(99, $this->request->variable($key . '_limit', 0)));

		$this->config->set($key, $this->request->variable($key, 0) ? ($limit ?: -1) : 0);
	}

	/**
	 * Display radio buttons for the layout on small screens
	 *
	 * @param int $value Selected value
	 * @param string $key Key of config variable
	 *
	 * @return string
	 */
	public function display_mobile_layout($value, $key)
	{
		return h_radio($key, [1 => 'PORTAL_MOBILE_COMPACT', 0 => 'PORTAL_MOBILE_CLASSIC'], $value, $key);
	}

	/**
	 * Store the layout on small screens
	 *
	 * @param string $key Config key
	 */
	public function store_mobile_layout($key)
	{
		$this->config->set($key, $this->request->variable($key, 0) ? 1 : 0);
	}

	/**
	* Get SQL condition for the forums that were selected for a module.
	* Forums the user is not allowed to read are always left out.
	*
	* @param string	$forums		Comma separated list of selected forums, empty for all forums
	* @param bool	$exclude	Whether the selected forums should be excluded
	* @param string	$column		Name of the SQL column
	* @param array	$allowed	Only use these forums, all readable forums by default
	*
	* @return string|bool SQL condition or false if there is no forum left
	*/
	public function get_forum_sql($forums, $exclude, $column, $allowed = null)
	{
		$forum_ids = ($allowed === null) ? $this->get_readable_forums() : array_intersect($this->get_readable_forums(), $allowed);

		if ($forums !== '')
		{
			$selected = array_map('intval', explode(',', $forums));
			$forum_ids = ($exclude) ? array_diff($forum_ids, $selected) : array_intersect($forum_ids, $selected);
		}

		return empty($forum_ids) ? false : $this->db->sql_in_set($column, array_map('intval', $forum_ids));
	}

	/**
	* Check the name of a Font Awesome icon
	*
	* @param string $icon Name of the icon, e.g. fa-search
	*
	* @return string Name of the icon, empty if it is not valid
	*/
	public static function validate_icon($icon)
	{
		$icon = strtolower(trim($icon, " \n\r\t\v\x00"));
		$icon = preg_replace('#^(?:fa )?(?:fa-)?(?=[a-z0-9])#', 'fa-', $icon);

		return preg_match('#^fa-[a-z0-9]+(?:-[a-z0-9]+)*$#', $icon) ? $icon : '';
	}

	/**
	* Get the icon of the portal in the navigation, the menu and the bar for phones
	*
	* @param \phpbb\config\config $config phpBB config
	*
	* @return string CSS class of the icon
	*/
	public static function get_portal_icon($config)
	{
		return self::validate_icon((string) $config['board3_portal_icon']) ?: self::PORTAL_ICON;
	}

	/**
	* Display on which devices the columns are shown on all pages
	*
	* @param int	$value	Current value
	* @param string	$key	Key of the setting
	*
	* @return string HTML code of the radio buttons
	*/
	public function display_all_pages($value, $key)
	{
		return h_radio($key, [1 => 'YES', 2 => 'PORTAL_SHOW_ALL_MOBILE', 0 => 'NO'], $value, $key);
	}

	/**
	* Store on which devices the columns are shown on all pages
	*
	* @param string $key Key of the setting
	*/
	public function store_all_pages($key)
	{
		$this->config->set($key, max(0, min(2, $this->request->variable($key, 0))));
	}

	/**
	* Display the selection of the icon of the portal
	*
	* @param string $value	Current value
	* @param string $key	Key of the setting
	*
	* @return string HTML code
	*/
	public function display_portal_icon($value, $key)
	{
		$selected = self::get_portal_icon($this->config);
		$presets = [
			self::PORTAL_ICON			=> 'PORTAL_ICON_MODERN',
			self::PORTAL_ICON_CLASSIC	=> 'PORTAL_ICON_CLASSIC',
		];
		$is_custom = !isset($presets[$selected]);
		$html = '';

		foreach ($presets as $icon => $lang_key)
		{
			$html .= '<label><input type="radio" class="radio" name="' . $key . '" value="' . $icon . '"' . (($icon === $selected) ? ' id="' . $key . '" checked' : '') . '> <i class="icon ' . $icon . ' fa-fw" aria-hidden="true"></i> ' . $this->user->lang($lang_key) . '</label> ';
		}

		return $html . '<label><input type="radio" class="radio" name="' . $key . '" value="custom"' . ($is_custom ? ' id="' . $key . '" checked' : '') . '> <i class="icon ' . ($is_custom ? $selected : 'fa-pencil') . ' fa-fw" aria-hidden="true"></i> ' . $this->user->lang('PORTAL_ICON_CUSTOM') . '</label>' .
			'<br><input type="text" name="' . $key . '_custom" value="' . ($is_custom ? $selected : '') . '" maxlength="60" size="30" placeholder="fa-home" aria-label="' . $this->user->lang('PORTAL_ICON_CUSTOM') . '" data-portal-icon="' . $key . '">';
	}

	/**
	* Store the icon of the portal
	*
	* @param string $key Key of the setting
	*/
	public function store_portal_icon($key)
	{
		$icon = $this->request->variable($key, self::PORTAL_ICON);
		$icon = self::validate_icon(($icon === 'custom') ? $this->request->variable($key . '_custom', '') : $icon);

		if ($icon === '')
		{
			trigger_error($this->user->lang('PORTAL_ICON_INVALID') . adm_back_link($this->user->page['page']), E_USER_WARNING);
		}

		$this->config->set($key, $icon);
	}

	/**
	* Get the columns that are needed by get_topic_vars()
	*
	* @return string SQL columns, the topics table is t and the forums table is f
	*/
	public function get_topic_columns()
	{
		return 't.topic_id, t.forum_id, t.topic_title, t.topic_type, t.topic_status, t.topic_views, t.topic_posts_approved, t.topic_time, t.topic_last_post_time, t.poll_start,
			t.topic_poster, t.topic_first_poster_name, t.topic_first_poster_colour, f.forum_name';
	}

	/**
	* Get the template variables of topics, all lists of topics have the same look
	*
	* @param array $rows	Database rows of the topics
	* @param int	$length	Maximum length of the titles, 0 for unlimited
	*
	* @return array Template variables with the same keys as the rows
	*/
	public function get_topic_vars($rows, $length)
	{
		if (empty($rows))
		{
			return [];
		}

		$topic_ids = array_unique(array_map('intval', array_column($rows, 'topic_id')));
		$unread = ($this->user->data['is_bot']) ? [] : get_unread_topics(false, 'AND ' . $this->db->sql_in_set('t.topic_id', $topic_ids), '', count($topic_ids));

		return array_map(function ($row) use ($length, $unread) {
			$replies = max(0, $row['topic_posts_approved'] - 1);
			$is_unread = isset($unread[$row['topic_id']]);
			$folder = $folder_alt = $topic_type = '';
			topic_status($row, $replies, $is_unread, $folder, $folder_alt, $topic_type);

			return [
				'AUTHOR'		=> get_username_string('full', $row['topic_poster'], $row['topic_first_poster_name'], $row['topic_first_poster_colour']),
				'FORUM_NAME'	=> $row['forum_name'],
				'FULL_TITLE'	=> censor_text($row['topic_title']),
				'PAGES'			=> $this->get_topic_pages((int) $row['topic_posts_approved']),
				'REPLIES'		=> $this->format_number($replies),
				'REPLIES_LABEL'	=> $this->user->lang('PORTAL_REPLIES_LABEL', $replies),
				'TIME'			=> $this->user->format_date($row['topic_time']),
				'TIME_RFC3339'	=> gmdate(DATE_RFC3339, $row['topic_time']),
				'TITLE'			=> character_limit($row['topic_title'], (int) $length),
				'TOPIC_FOLDER'	=> $folder,
				'FOLDER_ALT'	=> $this->user->lang($folder_alt),
				'VIEWS'			=> $this->format_number($row['topic_views']),
				'VIEWS_LABEL'	=> $this->user->lang('PORTAL_VIEWS_LABEL', (int) $row['topic_views']),
				'S_UNREAD'		=> $is_unread,
			];
		}, $rows);
	}

	/**
	* Get the pages of a topic, e.g. 1 2 3 ... 12
	*
	* @param int $posts Number of posts
	*
	* @return array Number and first post of each page, the number 0 stands for pages that are left out.
	*			Empty if there is only one page
	*/
	protected function get_topic_pages($posts)
	{
		$per_page = max(1, (int) $this->config['posts_per_page']);
		$last_page = (int) ceil($posts / $per_page);

		if ($last_page < 2)
		{
			return [];
		}

		$pages = ($last_page <= self::MAX_TOPIC_PAGES) ? range(1, $last_page) : [1, 2, 3, 0, $last_page];

		return array_map(function ($page) use ($per_page) {
			return [
				'NUMBER'	=> $page,
				'START'		=> max(0, $page - 1) * $per_page,
			];
		}, $pages);
	}

	/**
	* Format a number, e.g. 12.345 in German
	*
	* @param int $number Number
	*
	* @return string Number with separators
	*/
	protected function format_number($number)
	{
		return self::get_number($this->user, $number);
	}

	/**
	* Format a number in the language of the user
	*
	* @param \phpbb\user	$user		phpBB user
	* @param float			$number		Number
	* @param int			$decimals	Number of decimals
	*
	* @return string Number with separators
	*/
	public static function get_number($user, $number, $decimals = 0)
	{
		return number_format((float) $number, $decimals, $user->lang('PORTAL_DECIMAL_SEPARATOR'), $user->lang('PORTAL_THOUSANDS_SEPARATOR'));
	}

	/**
	* Replace the placeholder {USERNAME} in texts of the administrator
	*
	* @param string $text HTML code
	*
	* @return string HTML code with the name of the current user
	*/
	public function replace_username($text)
	{
		$username = ($this->user->data['is_registered']) ? $this->user->data['username'] : $this->user->lang('GUEST');

		// The name is already escaped except for single quotes, it might be used inside of an attribute
		return str_replace('{USERNAME}', str_replace("'", '&#039;', $username), $text);
	}

	/**
	* Generate group select box
	*
	* @param string $value	Comma separated list of selected groups
	* @param string $key	Key of select box
	*
	* @return string HTML code of select box
	*/
	public function generate_group_select($value, $key)
	{
		$select_ary = [];
		$sql = 'SELECT group_id, group_name, group_type
			FROM ' . GROUPS_TABLE . '
			ORDER BY group_type DESC, group_name ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$select_ary[] = [
				'value'	=> $row['group_id'],
				'title'	=> ($row['group_type'] == GROUP_SPECIAL) ? $this->user->lang('G_' . $row['group_name']) : $row['group_name'],
			];
		}
		$this->db->sql_freeresult($result);

		return $this->generate_select_box($key, $select_ary, explode(',', (string) $value), true);
	}

	/**
	* Generate topic icon select box
	*
	* @param string $value	Comma separated list of selected icons
	* @param string $key	Key of select box
	*
	* @return string HTML code of select box
	*/
	public function generate_icon_select($value, $key)
	{
		$select_ary = [];
		$sql = 'SELECT icons_id, icons_url, icons_alt
			FROM ' . ICONS_TABLE . '
			ORDER BY icons_order ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$select_ary[] = [
				'value'	=> $row['icons_id'],
				'title'	=> $row['icons_url'] . ((!empty($row['icons_alt'])) ? ' (' . $row['icons_alt'] . ')' : ''),
			];
		}
		$this->db->sql_freeresult($result);

		return $this->generate_select_box($key, $select_ary, explode(',', (string) $value), true);
	}

	/**
	* Store selected IDs
	*
	* @param string $key Key name
	*
	* @return null
	*/
	public function store_selected_ids($key)
	{
		$ids = array_filter(array_unique($this->request->variable($key, [0 => 0])));

		$this->store_config_list($key, implode(',', $ids));
	}

	/**
	* Generate text box for user names
	*
	* @param string $value	Comma separated list of user IDs
	* @param string $key	Key of the text box
	*
	* @return string HTML code of text box
	*/
	public function generate_user_input($value, $key)
	{
		$usernames = [];
		if (!empty($value))
		{
			$sql = 'SELECT username
				FROM ' . USERS_TABLE . '
				WHERE ' . $this->db->sql_in_set('user_id', array_map('intval', explode(',', $value))) . '
				ORDER BY username_clean ASC';
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$usernames[] = $row['username'];
			}
			$this->db->sql_freeresult($result);
		}

		return '<textarea id="' . $key . '" name="' . $key . '" rows="4" cols="40">' . implode("\n", $usernames) . '</textarea>';
	}

	/**
	* Store IDs of the users that were entered in a text box
	*
	* @param string $key Key name
	*
	* @return null
	*/
	public function store_users($key)
	{
		$usernames = $user_ids = [];
		foreach (explode("\n", $this->request->variable($key, '', true)) as $username)
		{
			$username = trim($username, " \n\r\t\v\x00");
			if ($username !== '')
			{
				$usernames[utf8_clean_string($username)] = $username;
			}
		}

		if (!empty($usernames))
		{
			$sql = 'SELECT user_id, username_clean
				FROM ' . USERS_TABLE . '
				WHERE ' . $this->db->sql_in_set('username_clean', array_map('strval', array_keys($usernames)));
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$user_ids[] = (int) $row['user_id'];
				unset($usernames[$row['username_clean']]);
			}
			$this->db->sql_freeresult($result);
		}

		// Do not silently ignore typing errors
		if (!empty($usernames))
		{
			trigger_error($this->user->lang('B3P_USERS_NOT_FOUND', implode(', ', $usernames)) . '<br><br><a href="javascript:history.back();">&laquo; ' . $this->user->lang('BACK_TO_PREV') . '</a>', E_USER_WARNING);
		}

		$this->store_config_list($key, implode(',', $user_ids));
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
