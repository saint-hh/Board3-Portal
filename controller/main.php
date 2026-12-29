<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\controller;

class main
{
	/** @var int Value of the setting to show the portal on all pages on phones and tablets only */
	const SHOW_ALL_MOBILE = 2;

	/** @var \board3\portal\portal\columns */
	protected $portal_columns;

	/**
	* phpBB Config object
	* @var \phpbb\config\config
	*/
	protected $config;

	/**
	* Board3 Portal controller helper
	* @var \board3\portal\controller\helper
	*/
	protected $controller_helper;

	/**
	* Template object
	* @var \phpbb\template\template
	*/
	protected $template;

	/**
	* User object
	* @var \phpbb\user
	*/
	protected $user;

	/** @var \phpbb\language\language */
	protected $language;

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
	* Portal includes path
	* @var string
	*/
	protected $includes_path;

	/**
	* phpBB path helper
	* @var \phpbb\path_helper
	*/
	protected $path_helper;

	/**
	* Portal modules count
	* @var array
	*/
	protected $module_count;

	/**
	* Portal modules array
	* @var array
	*/
	protected $portal_modules;

	/** @var int Allowed columns */
	protected $allowed_columns;

	/** @var bool Portal active flag */
	protected $portal_active = false;

	/** @var \phpbb\event\dispatcher_interface */
	protected $dispatcher;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \board3\portal\portal\modules\guard */
	protected $guard;

	/**
	* Constructor
	* NOTE: The parameters of this method must match in order and type with
	* the dependencies defined in the services.yml file for this service.
	* @param \board3\portal\portal\columns $portal_columns Board3 Portal columns object
	* @param \phpbb\config\config $config phpBB Config object
	* @param \board3\portal\controller\helper $controller_helper Controller helper
	* @param \phpbb\template\template $template Template object
	* @param \phpbb\user $user User object
	* @param \phpbb\language\language	$language			Language
	* @param \phpbb\path_helper $path_helper phpBB path helper
	* @param string $phpbb_root_path phpBB root path
	* @param string $php_ext PHP file extension
	* @param string $config_table Board3 config table
	* @param string $modules_table Board3 modules table
	* @param \phpbb\event\dispatcher_interface $dispatcher phpBB event dispatcher
	* @param \phpbb\request\request_interface $request phpBB request
	* @param \board3\portal\portal\modules\guard $guard Handles errors of modules
	*/
	public function __construct(
		$portal_columns,
		$config,
		$controller_helper,
		$template,
		$user,
		$language,
		$path_helper,
		$phpbb_root_path,
		$php_ext,
		$config_table,
		$modules_table,
		$dispatcher,
		$request,
		$guard
	)
	{
		global $portal_root_path;

		$this->portal_columns		= $portal_columns;
		$this->config				= $config;
		$this->controller_helper	= $controller_helper;
		$this->template				= $template;
		$this->user					= $user;
		$this->language				= $language;
		$this->path_helper			= $path_helper;
		$this->phpbb_root_path		= $phpbb_root_path;
		$this->php_ext				= $php_ext;
		$this->dispatcher			= $dispatcher;
		$this->request				= $request;
		$this->guard				= $guard;

		$this->includes_path		= $phpbb_root_path . 'ext/board3/portal/includes/';
		$this->root_path			= $phpbb_root_path . 'ext/board3/portal/';
		$portal_root_path			= $this->root_path;

		if (!defined('PORTAL_MODULES_TABLE'))
		{
			define('PORTAL_MODULES_TABLE', $modules_table);
			define('PORTAL_CONFIG_TABLE', $config_table);
		}

		if (!function_exists('obtain_portal_config'))
		{
			include($this->includes_path . 'functions' . $this->php_ext);
		}
	}

	/**
	* Extension front handler method. This is called automatically when your extension is accessed
	* through index.php?ext=example/foobar
	*
	* @param array $columns Columns to display
	*
	* @return null
	*/
	public function handle($columns = [])
	{
		// Do not run portal if it's already active
		if ($this->portal_active)
		{
			return;
		}

		// Nobody would see the columns
		if (!empty($columns) && $this->config['board3_show_all_pages'] == self::SHOW_ALL_MOBILE && $this->controller_helper->is_desktop())
		{
			return;
		}

		$this->controller_helper->run_initial_tasks();
		$this->controller_helper->report_broken_modules($this->guard);

		// Set portal active
		$this->portal_active = true;

		// Check if we should limit the columns to display
		$this->set_allowed_columns($columns);

		// Set default data
		$this->portal_modules = obtain_portal_modules();
		$display_online = false;

		$portal_modules = $this->portal_modules;
		$portal_all = $this->allowed_columns !== 0;

		/**
		* Modify the list of portal modules before they are loaded
		*
		* @event board3.portal.modules_load
		* @var	array	portal_modules	Database rows of all modules, sorted by their order
		* @var	bool	portal_all		True if the columns are shown on another page than the portal
		* @since 3.3.0-b1
		*/
		$vars = ['portal_modules', 'portal_all'];
		extract($this->dispatcher->trigger_event('board3.portal.modules_load', compact($vars)));

		$this->portal_modules = $portal_modules;

		// Only run the requested module if its content is loaded by JavaScript
		$requested_module = (!$portal_all && $this->request->is_ajax()) ? $this->request->variable('b3p_module', 0) : 0;
		if ($requested_module)
		{
			$this->portal_modules = array_filter($this->portal_modules, function ($row) use ($requested_module) {
				return $row['module_id'] == $requested_module;
			});
		}

		/**
		* set up column_count array
		* with this we can hide unneeded parts of the portal
		*/
		$this->module_count = [
			'total' 	=> 0,
			'top'		=> 0,
			'left'		=> 0,
			'center'	=> 0,
			'right'		=> 0,
			'bottom'	=> 0,
		];

		$desktop_columns = [];

		/**
		* start assigning block vars
		*/
		foreach ($this->portal_modules as $row)
		{
			if ($this->controller_helper->is_hidden($row) || !($module = $this->controller_helper->get_portal_module($row)))
			{
				continue;
			}

			$row = ($portal_all && $this->config['board3_mobile_menu']) ? $this->move_to_mobile_side($row) : $row;

			// The portal is shown without a module if there is an error in its code or template
			$is_shown = $this->guard->run(function () use ($row, $module) {
				$this->controller_helper->load_module_language($module);

				$template_module = $this->get_module_template($row, $module);
				if (empty($template_module))
				{
					return false;
				}

				// Custom Blocks that have been defined in the ACP will return an array instead of just the name of the template file
				$this->controller_helper->assign_module_vars($row, $template_module, $this->guard);

				return true;
			}, $row['module_classname']);

			if (!$is_shown)
			{
				continue;
			}

			// Modules without any output must not leave an empty column
			$column = $this->portal_columns->number_to_string($row['module_column']);
			++$this->module_count[$column];
			$desktop_columns[$column] = !empty($desktop_columns[$column]) || !$this->controller_helper->is_mobile_only($row);

			// Check if we need to show the online list
			$display_online = $this->controller_helper->check_online_list($row['module_classname'], $display_online);
		}

		// Redirect to index if there are currently no active modules
		$this->check_redirect();

		// Assign specific vars
		$this->assign_template_vars();

		// There must not be an empty column on desktops if all of its modules are only shown on phones
		$is_mobile_only = $portal_all && $this->config['board3_show_all_pages'] == self::SHOW_ALL_MOBILE;
		$this->template->assign_vars([
			'S_LEFT_COLUMN_MOBILE'	=> $is_mobile_only || empty($desktop_columns['left']),
			'S_PORTAL_MOBILE_ONLY'	=> $is_mobile_only,
			'S_PORTAL_MOBILE_ORDER'	=> $this->controller_helper->has_mobile_order(),
			'S_RIGHT_COLUMN_MOBILE'	=> $is_mobile_only || empty($desktop_columns['right']),
		]);

		// Return if columns were specified. Columns are only specified if
		// portal columns are displayed on pages other than the portal itself.
		if ($this->allowed_columns !== 0)
		{
			$this->template->assign_var('S_PORTAL_ALL', true);
			return;
		}

		// And now to output the page.
		page_header($this->language->lang('PORTAL'), $display_online);

		// foobar_body.html is in ./ext/foobar/example/styles/prosilver/template/foobar_body.html
		$this->template->set_filenames([
			'body' => 'portal/portal_body.html'
		]);

		$this->make_jumpbox($this->config['board3_display_jumpbox']);

		page_footer();
	}

	/**
	* Get module's template
	*
	* @param array $row Database row of module
	* @param object $module Module object
	*
	* @return mixed False if module is not inside possible columns or if
	*		module shouldn't be shown, otherwise module's template
	*/
	public function get_module_template($row, $module)
	{
		$template_module = false;

		$column = $this->portal_columns->number_to_string($row['module_column']);

		// Make sure we should actually load this module
		if (!$this->display_module_allowed($this->portal_columns->string_to_constant($column)))
		{
			return false;
		}

		if ($this->is_enabled_side_column($column))
		{
			// Modules of the center that are swiped in on small screens might not have a version for the side columns
			$has_side = $module->get_allowed_columns() & $this->portal_columns->string_to_constant($column);
			$template_module = $has_side ? $module->get_template_side($row['module_id']) : $module->get_template_center($row['module_id']);
		}
		else if (in_array($column, ['top', 'center', 'bottom']))
		{
			$template_module = $module->get_template_center($row['module_id']);
		}

		return $template_module;
	}

	/**
	 * Move modules of the center to the side they are swiped in from on phones and tablets, there is no other place for them
	 * on the pages of the board
	 *
	 * @param array $row Database row of the module
	 *
	 * @return array Database row, changed if the module has to be moved
	 */
	protected function move_to_mobile_side($row)
	{
		$side = $this->controller_helper->get_mobile_side($row);

		if ($side === '' || $this->display_module_allowed($this->portal_columns->string_to_constant($this->portal_columns->number_to_string($row['module_column'])))
			|| !$this->display_module_allowed($this->portal_columns->string_to_constant($side)) || $this->controller_helper->is_desktop())
		{
			return $row;
		}

		$row['module_column'] = $this->portal_columns->string_to_number($side);

		// Desktops do not have it on these pages
		if (!$this->controller_helper->is_mobile_only($row))
		{
			$row['module_mobile'] += \board3\portal\controller\helper::MOBILE_ONLY;
		}

		return $row;
	}

	/**
	 * Check if column is enabled side column
	 *
	 * @param string $column Column string
	 *
	 * @return bool True if column is side column and enabled, false if not
	 */
	protected function is_enabled_side_column($column)
	{
		return in_array($column, ['left', 'right']) && ($this->config['board3_' . $column . '_column'] || $this->allowed_columns);
	}

	/**
	* Check if portal needs to redirect to index page
	*/
	protected function check_redirect()
	{
		$this->module_count['total'] = sizeof($this->portal_modules);

		// Columns are only specified on pages other than the portal itself, never redirect from there
		if ($this->module_count['total'] < 1 && $this->allowed_columns === 0)
		{
			redirect(append_sid($this->phpbb_root_path . 'index' . $this->php_ext));
		}
	}

	/**
	* Assign template vars for portal
	*
	* @return null
	*/
	protected function assign_template_vars()
	{
		$portal_all = $this->allowed_columns !== 0;
		$template_vars = [
			'S_PORTAL_LEFT_COLUMN'		=> $this->config['board3_left_column_width'],
			'S_PORTAL_RIGHT_COLUMN'		=> $this->config['board3_right_column_width'],
			'S_LEFT_COLUMN'				=> $this->check_module_count('left', $this->config['board3_left_column']),
			'S_CENTER_COLUMN'			=> $this->check_module_count('center'),
			'S_RIGHT_COLUMN'			=> $this->check_module_count('right', $this->config['board3_right_column']),
			'S_TOP_COLUMN'				=> $this->check_module_count('top'),
			'S_BOTTOM_COLUMN'			=> $this->check_module_count('bottom'),
			'S_DISPLAY_PHPBB_MENU'		=> $this->config['board3_phpbb_menu'],
			'B3P_DISPLAY_JUMPBOX'		=> $this->config['board3_display_jumpbox'],
			'T_EXT_THEME_PATH'			=> $this->path_helper->get_web_root_path() . ltrim($this->root_path . 'styles/' . $this->user->style['style_path'] . '/theme/', './'),
			'S_PORTAL_COLLAPSE'			=> (bool) $this->config['board3_collapse_modules'],
			'S_PORTAL_COMPACT'			=> (bool) $this->config['board3_mobile_menu'],
			'S_PORTAL_HIDE_NAVBAR'		=> !$portal_all && $this->config['board3_hide_navbar'],
			'S_PORTAL_SHOW_TIME'		=> (bool) $this->config['board3_show_time'],
		];

		/**
		* Modify the general template variables of the portal
		*
		* @event board3.portal.assign_template_vars
		* @var	array	template_vars	Template variables
		* @var	bool	portal_all		True if the columns are shown on another page than the portal
		* @since 3.3.0-b1
		*/
		$vars = ['template_vars', 'portal_all'];
		extract($this->dispatcher->trigger_event('board3.portal.assign_template_vars', compact($vars)));

		$this->template->assign_vars($template_vars);
	}

	/**
	* Check module count and related config setting
	*
	* @param string $column Column to check
	* @param bool $config Config value to check
	*
	* @return bool True if module count is bigger than 0 and $config is true
	*/
	protected function check_module_count($column, $config = true)
	{
		return $this->module_count[$column] > 0 && ($config || $this->allowed_columns);
	}

	/**
	* Wrapper method for running make_jumpbox
	*
	* @param bool $display Whether jumpbox should be displayed
	* @return null
	*/
	protected function make_jumpbox($display = false)
	{
		if ($display)
		{
			make_jumpbox(append_sid("{$this->phpbb_root_path}viewforum{$this->php_ext}"));
		}
	}

	/**
	 * Check whether displaying the module is allowed
	 *
	 * @param int $module_column The column of the module
	 *
	 * @return bool True if module can be displayed, false if not
	 */
	protected function display_module_allowed($module_column)
	{
		return ($this->allowed_columns > 0) ? (bool) ($this->allowed_columns & $module_column) : true;
	}

	/**
	 * Set allowed columns based on supplied columns array
	 *
	 * @param array $columns Allowed columns
	 */
	protected function set_allowed_columns($columns)
	{
		if (!empty($columns))
		{
			foreach ($columns as $column => $show)
			{
				$this->allowed_columns |= ($show) ? $this->portal_columns->string_to_constant($column) : 0;
			}
		}
		else
		{
			$this->allowed_columns = 0;
		}
	}
}
