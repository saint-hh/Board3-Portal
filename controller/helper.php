<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\controller;

use board3\portal\includes\modules_helper;

class helper
{
	/** @var \board3\portal\portal\columns */
	protected $portal_columns;

	/**
	* Auth object
	* @var \phpbb\auth\auth
	*/
	protected $auth;

	/**
	* phpBB Config object
	* @var \phpbb\config\config
	*/
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/**
	* Template object
	* @var \phpbb\template
	*/
	protected $template;

	/**
	* User object
	* @var \phpbb\user
	*/
	protected $user;

	/**
	* phpBB root path
	* @var string
	*/
	protected $phpbb_root_path;

	/**
	* PHP file extension
	* @var string
	*/
	protected $php_ext;

	/**
	* Portal root path
	* @var string
	*/
	protected $root_path;

	/**
	* phpBB path helper
	* @var \phpbb\path_helper
	*/
	protected $path_helper;

	/**
	* Portal Helper object
	* @var \board3\portal\includes\helper
	*/
	protected $portal_helper;

	/**
	* Portal modules array
	* @var array
	*/
	protected $portal_modules;

	/** @var \phpbb\event\dispatcher_interface */
	protected $dispatcher;

	/** @var \board3\portal\portal\modules\arrangement */
	protected $arrangement;

	/** @var array|null Positions of the modules on small screens */
	protected $mobile_positions;

	/** Ways of checking the groups of a module */
	const GROUP_MODE_DEFAULT = 0;
	const GROUP_MODE_ANY = 1;
	const GROUP_MODE_EXCLUDE = 2;

	/** Display of a module on small screens, page, left and right are only used by older versions */
	const MOBILE_AUTO = 0;
	const MOBILE_PAGE = 1;
	const MOBILE_LEFT = 2;
	const MOBILE_HIDDEN = 3;
	const MOBILE_RIGHT = 4;

	/** @var int Added to the values above if the module is not shown on desktops */
	const MOBILE_ONLY = 5;

	/** @var int Board3 module disabled */
	const B3_MODULE_DISABLED = 0;

	/**
	* Constructor
	* NOTE: The parameters of this method must match in order and type with
	* the dependencies defined in the services.yml file for this service.
	* @param \phpbb\auth\auth $auth Auth object
	* @param \board3\portal\portal\columns $portal_columns Board3 Portal columns object
	* @param \phpbb\config\config $config phpBB Config object
	* @param \phpbb\language\language $language phpBB language
	* @param \phpbb\template $template Template object
	* @param \phpbb\user $user User object
	* @param \phpbb\path_helper $path_helper phpBB path helper
	* @param \board3\portal\includes\helper $portal_helper Portal helper class
	* @param string $phpbb_root_path phpBB root path
	* @param string $php_ext PHP file extension
	* @param \phpbb\event\dispatcher_interface $dispatcher phpBB event dispatcher
	* @param \board3\portal\portal\modules\arrangement $arrangement Arrangement of the modules
	*/
	public function __construct($auth, $portal_columns, $config, $language, $template, $user, $path_helper, $portal_helper, $phpbb_root_path, $php_ext, $dispatcher, $arrangement)
	{
		$this->auth = $auth;
		$this->portal_columns = $portal_columns;
		$this->config = $config;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
		$this->path_helper = $path_helper;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->php_ext = $php_ext;
		$this->portal_helper = $portal_helper;
		$this->dispatcher = $dispatcher;
		$this->arrangement = $arrangement;

		$this->root_path = str_replace($this->path_helper->get_web_root_path(), '', $phpbb_root_path . 'ext/board3/portal/');
	}

	/**
	* Check if user should be able to access this page. Redirect to index
	* if this does not apply.
	*
	* @return null
	*/
	protected function check_permission()
	{
		if (empty($this->config['board3_enable']) || !$this->auth->acl_get('u_view_portal'))
		{
			redirect(append_sid($this->phpbb_root_path . 'index' . $this->php_ext));
		}
	}

	/**
	* Return true if online list should be displayed
	*
	* @return mixed True if online list should be display, current value
	*		if unsure
	*/
	public function check_online_list($module_classname, $display_online)
	{
		return ($module_classname === '\board3\portal\modules\whois_online') ? true : $display_online;
	}

	/**
	* Get portal module and run module start checks
	*
	* @param array $row Module row
	*
	* @return mixed False if one of the module checks failed, the module
	*		object if checks were successful
	*/
	public function get_portal_module($row)
	{
		// Do not try to load non-existent or disabled modules
		if ($row['module_status'] == self::B3_MODULE_DISABLED || !is_object($module = $this->portal_helper->get_module($row['module_classname'])))
		{
			return false;
		}

		// Check if module shouldn't be loaded
		if ($this->check_column_disabled($row))
		{
			return false;
		}

		// Check for permissions before loading anything
		return ($this->check_group_access($row)) ? $module : false;
	}

	/**
	* Check if column is disabled
	*
	* @param array $row Module database row
	*
	* @return bool False if column is not disabled, true if it is
	*/
	protected function check_column_disabled($row)
	{
		return ($this->config['board3_left_column'] === false && $this->portal_columns->number_to_string($row['module_column']) === 'left') || ($this->config['board3_right_column'] === false && $this->portal_columns->number_to_string($row['module_column']) === 'right');
	}

	/**
	* Check if user is in required groups.
	* If the group_ary is empty, this means that there are no limitation on
	* which groups can see this module.
	*
	* @param array $row Module row
	*
	* @return bool True if group has access, false if not
	*/
	protected function check_group_access($row)
	{
		if (empty($row['module_group_ids']))
		{
			return true;
		}

		$group_ary = explode(',', $row['module_group_ids']);

		switch ($row['module_group_mode'] ?? self::GROUP_MODE_DEFAULT)
		{
			// Members of any of the groups are able to see the module
			case self::GROUP_MODE_ANY:
				return (bool) array_intersect($group_ary, get_user_groups());

			// Members of the groups are not able to see the module
			case self::GROUP_MODE_EXCLUDE:
				return !array_intersect($group_ary, get_user_groups());

			// Only the default group of the user counts
			default:
				return in_array($this->user->data['group_id'], $group_ary);
		}
	}

	/**
	* Load language file of module
	*
	* @param object $module Module of which language file should be loaded
	*/
	public function load_module_language($module)
	{
		if ($language_file = $module->get_language())
		{
			// Load language file from vendor if specified
			if (is_array($language_file))
			{
				$this->language->add_lang($language_file['file'], $language_file['vendor']);
			}
			else
			{
				$this->language->add_lang('modules/' . $language_file, 'board3/portal');
			}
		}
	}

	/**
	* Add modules that could not be loaded to the log
	*
	* @param \board3\portal\portal\modules\guard $guard Handles errors of modules
	*/
	public function report_broken_modules($guard)
	{
		foreach ($this->portal_helper->get_broken_modules() as $service => $exception)
		{
			$guard->report($service, $guard->get_message($exception));
		}
	}

	/**
	* Assign module's template vars
	*
	* @param array $row Database row of module
	* @param mixed $template_module Template data as returned by module
	* @param \board3\portal\portal\modules\guard $guard Handles errors of modules
	*
	* @return null
	*/
	public function assign_module_vars($row, $template_module, $guard)
	{
		$fa_styles = json_decode($this->config['board3_portal_fa_styles']);
		$use_fa = !empty($fa_styles) && in_array(
			modules_helper::normalize_style_name((string) $this->user->style['style_name']),
			array_map([modules_helper::class, 'normalize_style_name'], $fa_styles)
		);

		$custom = is_array($template_module);
		$image_src = $custom ? $template_module['image_src'] : $row['module_image_src'];
		$module_vars = [
			'TEMPLATE_FILE'		=> $this->parse_template_file($custom ? $template_module['template'] : $template_module),
			'IMAGE_SRC'			=> $this->path_helper->get_web_root_path() . ltrim($this->root_path . 'styles/all/theme/images/portal/' . $image_src, './'),
			'TITLE'				=> $custom ? $template_module['title'] : ($this->language->lang($row['module_name']) ? $this->language->lang($row['module_name']) : utf8_normalize_nfc($row['module_name'])),
			'CODE'				=> $custom ? $template_module['code'] : '',
			'MODULE_ID'			=> $row['module_id'],
			'IMAGE_WIDTH'		=> $row['module_image_width'],
			'IMAGE_HEIGHT'		=> $row['module_image_height'],
			'FA_ICON'			=> isset($row['module_fa_icon']) ? utf8_htmlspecialchars($row['module_fa_icon']) : '',
			'FA_SIZE'			=> $row['module_fa_size'] ?? '',
			'FA_ENABLED'		=> $use_fa,
			'S_HIDE_TITLE'		=> !empty($row['module_hide_title']),
			'MOBILE_CLASS'		=> $this->get_mobile_class($row),
			'MOBILE_POSITION'	=> $this->get_mobile_position($row),
		];

		/**
		* Modify the template variables of a portal module
		*
		* @event board3.portal.assign_module_vars
		* @var	array	row			Database row of the module
		* @var	array	module_vars	Template variables of the module
		* @since 3.3.0-b1
		*/
		$vars = ['row', 'module_vars'];
		extract($this->dispatcher->trigger_event('board3.portal.assign_module_vars', compact($vars)));

		// Nothing may be shown if there was an error so far
		$guard->check_sql_error();
		$guard->load_template($module_vars['TEMPLATE_FILE']);

		$this->template->assign_block_vars('modules_' . $this->portal_columns->number_to_string($row['module_column']), $module_vars);
	}

	/**
	* Get the CSS classes that define where a module is shown on small screens
	*
	* @param array $row Database row of the module
	*
	* @return string CSS classes
	*/
	protected function get_mobile_class($row)
	{
		$class = $this->arrangement->is_hidden($row, true) ? 'hidden' : $this->arrangement->get_mobile_column($row);

		return ' portal-mobile-' . $class . ($this->is_mobile_only($row) ? ' portal-desktop-hidden' : '');
	}

	/**
	* Get the position of a module on small screens
	*
	* @param array $row Database row of the module
	*
	* @return int|string Position, empty if there is no separate order for small screens
	*/
	protected function get_mobile_position($row)
	{
		if ($this->mobile_positions === null)
		{
			$this->mobile_positions = $this->arrangement->get_mobile_positions(obtain_portal_modules());
		}

		return $this->mobile_positions ? ($this->mobile_positions[$row['module_id']] ?? count($this->mobile_positions)) : '';
	}

	/**
	* Check whether phones and tablets have their own order of the modules
	*
	* @return bool True if they have
	*/
	public function has_mobile_order()
	{
		return $this->arrangement->has_mobile_order();
	}

	/**
	* Get the side a module of another column is swiped in from. The pages of the board do not have the other columns.
	*
	* @param array $row Database row of the module
	*
	* @return string left or right, empty if the module is not swiped in
	*/
	public function get_mobile_side($row)
	{
		$column = $this->arrangement->get_mobile_column($row);

		return ($column !== 'page' && !$this->arrangement->is_hidden($row, true)) ? $column : '';
	}

	/**
	* Check whether a module is hidden on all devices
	*
	* @param array $row Database row of the module
	*
	* @return bool True if nobody is able to see the module
	*/
	public function is_hidden($row)
	{
		return $this->arrangement->is_hidden($row, true) && $this->arrangement->is_hidden($row, false);
	}

	/**
	* Check whether the page is requested by the browser of a desktop. The width of the window is not known yet,
	* so this is only used to skip columns nobody would see. Macs and Linux are left out, iPads and Android tablets look like them.
	*
	* @return bool True if it is a desktop for sure
	*/
	public function is_desktop()
	{
		$browser = (string) $this->user->browser;

		return (bool) preg_match('#Windows NT|CrOS#', $browser) && !preg_match('#Mobi|Android|Touch|Tablet#i', $browser);
	}

	/**
	* Check whether a module is only shown on phones and tablets
	*
	* @param array $row Database row of the module
	*
	* @return bool True if the module is not shown on desktops
	*/
	public function is_mobile_only($row)
	{
		return $this->arrangement->is_hidden($row, false);
	}

	/**
	* Run initial tasks that are required for a properly setup extension
	*
	* @return null
	*/
	public function run_initial_tasks()
	{
		// Check for permissions first
		$this->check_permission();

		// Load language file
		$this->language->add_lang('portal', 'board3/portal');

		// Obtain portal config
		obtain_portal_config();
	}

	/**
	 * Parse template file by prefixing default modules with the portal path
	 *
	 * @param string $template_file HTML template
	 *
	 * @return string Parsed template file
	 */
	protected function parse_template_file($template_file)
	{
		if (strpos($template_file, '@') === false)
		{
			$template_file = 'portal/modules/' . $template_file;
		}

		return $template_file;
	}
}
