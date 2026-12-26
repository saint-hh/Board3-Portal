<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\acp;

class portal_module
{
	public $u_action;
	public $new_config = [];
	public $tpl_name;
	public $page_title;

	/** @var \board3\portal\modules\module_interface */
	protected $c_class;

	protected $db, $user, $language, $cache, $template, $display_vars, $config, $phpbb_root_path, $phpbb_admin_path, $phpEx, $phpbb_container;
	protected $root_path, $request, $php_ext, $portal_helper, $modules_helper, $log, $portal_columns;

	/** @var \board3\portal\portal\modules\manager */
	protected $modules_manager;

	/** @var \board3\portal\portal\modules\constraints_handler */
	protected $modules_constraints;

	/** @var \board3\portal\controller\helper */
	protected $board3_controller_helper;

	/** @var \board3\portal\portal\modules\arrangement */
	protected $arrangement;

	/** @var string View of the overview for phones and tablets */
	const VIEW_MOBILE = 'mobile';

	/** @var string Name of the hash for links that change the arrangement */
	const HASH_ARRANGE = 'board3_portal_arrange';

	/** @var int Board3 module enabled */
	const B3_MODULE_ENABLED = 1;

	public function __construct()
	{
		global $db, $user, $language, $cache, $request, $template, $table_prefix;
		global $config, $phpbb_root_path, $phpbb_admin_path, $phpbb_container, $phpEx, $phpbb_log;

		$user->add_lang_ext('board3/portal', ['portal', 'portal_acp']);

		$this->root_path = $phpbb_root_path . 'ext/board3/portal/';

		$this->db						= $db;
		$this->user						= $user;
		$this->language					= $language;
		$this->cache					= $cache;
		$this->template					= $template;
		$this->config					= $config;
		$this->request					= $request;
		$this->phpbb_root_path			= $phpbb_root_path;
		$this->phpbb_admin_path			= $phpbb_admin_path;
		$this->php_ext					= $phpEx;
		$this->phpbb_container			= $phpbb_container;
		$this->portal_helper			= $this->phpbb_container->get('board3.portal.helper');
		$this->modules_helper			= $this->phpbb_container->get('board3.portal.modules_helper');
		$this->log						= $phpbb_log;
		$this->portal_columns			= $this->phpbb_container->get('board3.portal.columns');
		$this->modules_manager			= $this->phpbb_container->get('board3.portal.modules.manager');
		$this->arrangement				= $this->phpbb_container->get('board3.portal.modules.arrangement');
		$this->modules_constraints		= $this->phpbb_container->get('board3.portal.modules.constraints_handler');
		$this->board3_controller_helper	= $this->phpbb_container->get('board3.portal.controller_helper');

		if (!defined('PORTAL_MODULES_TABLE'))
		{
			define('PORTAL_MODULES_TABLE', $this->phpbb_container->getParameter('board3.portal.modules.table'));
			define('PORTAL_CONFIG_TABLE', $this->phpbb_container->getParameter('board3.portal.config.table'));
		}

		if (!function_exists('obtain_portal_config'))
		{
			include($this->root_path . 'includes/functions.' . $this->php_ext);
		}
	}

	public function main($id, $mode)
	{
		$submit = ($this->request->is_set_post('submit')) ? true : false;

		$form_key = 'acp_portal';
		add_form_key($form_key);

		// The overview of the modules has one view for desktops and one for phones and tablets
		$is_mobile = $this->request->variable('view', '') === self::VIEW_MOBILE;
		$u_desktop = $this->u_action;
		$this->u_action .= $is_mobile ? '&amp;view=' . self::VIEW_MOBILE : '';

		// Setup modules manager class
		$this->modules_manager->set_u_action($this->u_action)
			->set_acp_class(__CLASS__);

		/**
		*	Validation types are:
		*		string, int, bool,
		*		script_path (absolute path in url - beginning with / and no trailing slash),
		*		rpath (relative), rwpath (realtive, writeable), path (relative path, but able to escape the root), wpath (writeable)
		*/
		switch ($mode)
		{
			case 'config':
				$display_vars = [
					'title'	=> 'ACP_PORTAL_GENERAL_TITLE',
					'vars'	=> [
						'legend1'					=> 'ACP_PORTAL_CONFIG_INFO',
						'board3_enable'				=> ['lang' => 'PORTAL_ENABLE',				'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_left_column'		=> ['lang' => 'PORTAL_LEFT_COLUMN',			'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_right_column'		=> ['lang' => 'PORTAL_RIGHT_COLUMN',		'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_display_jumpbox'	=> ['lang' => 'PORTAL_DISPLAY_JUMPBOX',		'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_root_redirect'		=> ['lang' => 'PORTAL_ROOT_REDIRECT',		'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_login_redirect'		=> ['lang' => 'PORTAL_LOGIN_REDIRECT',		'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],

						'legend2'					=> 'ACP_PORTAL_COLUMN_WIDTH_SETTINGS',
						'board3_left_column_width'	=> ['lang' => 'PORTAL_LEFT_COLUMN_WIDTH',	'validate' => 'int',	'type' => 'number:150:400',	'explain' => true, 'append' => ' ' . $this->language->lang('PIXEL')],
						'board3_right_column_width'	=> ['lang' => 'PORTAL_RIGHT_COLUMN_WIDTH',	'validate' => 'int',	'type' => 'number:150:400',	'explain' => true, 'append' => ' ' . $this->language->lang('PIXEL')],

						'legend3'					=> 'ACP_PORTAL_SHOW_ALL',
						'board3_show_all_pages'		=> ['lang' => 'ACP_PORTAL_SHOW_ALL',		'validate' => 'int',	'type' => 'custom',	'method' => ['board3.portal.modules_helper', 'display_all_pages'],	'submit' => ['board3.portal.modules_helper', 'store_all_pages'],	'explain' => true],
						'board3_show_all_side'		=> ['lang' => 'PORTAL_SHOW_ALL_SIDE',		'validate' => 'int',	'type' => 'custom',	'method' => ['board3.portal.modules_helper', 'display_left_right'],	'submit' => ['board3.portal.modules_helper', 'store_left_right'],	'explain' => true],
						'board3_user_hide'			=> ['lang' => 'PORTAL_USER_HIDE',			'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],

						'legend4'					=> 'ACP_PORTAL_DISPLAY_SETTINGS',
						'board3_collapse_modules'	=> ['lang' => 'PORTAL_COLLAPSE_MODULES',	'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_show_time'			=> ['lang' => 'PORTAL_SHOW_TIME',			'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_portal_icon'		=> ['lang' => 'PORTAL_ICON',				'validate' => 'string',	'type' => 'custom',	'method' => ['board3.portal.modules_helper', 'display_portal_icon'],	'submit' => ['board3.portal.modules_helper', 'store_portal_icon'],	'explain' => true],
						'board3_hide_navbar'		=> ['lang' => 'PORTAL_HIDE_NAVBAR',			'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],

						'legend5'					=> 'ACP_PORTAL_MOBILE',
						'board3_mobile_menu'		=> ['lang' => 'PORTAL_MOBILE_LAYOUT',		'validate' => 'int',	'type' => 'custom',	'method' => ['board3.portal.modules_helper', 'display_mobile_layout'],	'submit' => ['board3.portal.modules_helper', 'store_mobile_layout'],	'explain' => true],
						'board3_mobile_bar'			=> ['lang' => 'PORTAL_MOBILE_BAR',			'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_mobile_nav'			=> ['lang' => 'PORTAL_MOBILE_NAV',			'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_mobile_post'		=> ['lang' => 'PORTAL_MOBILE_POST',			'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_viewer'				=> ['lang' => 'PORTAL_VIEWER',				'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_resume'				=> ['lang' => 'PORTAL_RESUME',				'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_app'				=> ['lang' => 'PORTAL_APP',					'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
						'board3_app_icon'			=> ['lang' => 'PORTAL_APP_ICON',			'validate' => 'string',	'type' => 'text:40:255',	'explain' => true],

						'legend6'					=> 'ACP_FA',
						'board3_fa_styles'			=> ['lang' => 'ACP_FA',						'validate' => 'string',	'type' => 'custom', 'method' => ['board3.portal.modules_helper', 'display_fa_styles'], 'submit' => ['board3.portal.modules_helper', 'store_fa_styles'], 'explain' => true],
					]
				];

				$module_id = $this->request->variable('module_id', 0);
				if ($module_id)
				{
					$sql = 'SELECT *
						FROM ' . PORTAL_MODULES_TABLE . '
						WHERE module_id = ' . (int) $module_id;
					$result = $this->db->sql_query_limit($sql, 1);
					$module_data = $this->db->sql_fetchrow($result);
					$this->db->sql_freeresult($result);

					if ($module_data !== false)
					{

						if (!($this->c_class = $this->portal_helper->get_module($module_data['module_classname'])))
						{
							break;
						}

						// Load module language
						$this->board3_controller_helper->load_module_language($this->c_class);

						$module_name = $this->language->lang($this->c_class->get_name());
						$display_vars = $this->c_class->get_template_acp($module_id);
						$this->template->assign_vars([
							'MODULE_NAME'			=> (isset($this->c_class->hide_name) && $this->c_class->hide_name == true)? '' : $module_data['module_name'],
							'MODULE_IMAGE'			=> $module_data['module_image_src'],
							'MODULE_IMAGE_WIDTH'	=> $module_data['module_image_width'],
							'MODULE_IMAGE_HEIGHT'	=> $module_data['module_image_height'],
							'MODULE_IMAGE_SRC'		=> ($module_data['module_image_src']) ? $this->root_path . 'styles/all/theme/images/portal/' . $module_data['module_image_src'] : '',
							'MODULE_FA'				=> $module_data['module_fa_icon'],
							'MODULE_FA_SIZE'		=> $module_data['module_fa_size'],
							'MODULE_ENABLED'		=> ($module_data['module_status']) ? true : false,
							'MODULE_HIDE_TITLE'		=> !empty($module_data['module_hide_title']),
							'MODULE_GROUP_MODE'		=> (int) $module_data['module_group_mode'],
							'MODULE_SHOW_IMAGE'		=> (in_array($this->portal_columns->number_to_string($module_data['module_column']), [''])) ? false : true,
						]);

						if ($module_data['module_classname'] != '\board3\portal\modules\custom')
						{
							$groups_ary = explode(',', $module_data['module_group_ids']);

							// get group info from database and assign the block vars
							$sql = 'SELECT group_id, group_name
									FROM ' . GROUPS_TABLE . '
									ORDER BY group_id ASC';
							$result = $this->db->sql_query($sql);
							while ($row = $this->db->sql_fetchrow($result))
							{
								$group = $row['group_name'];
								$this->template->assign_block_vars('permission_setting', [
									'SELECTED'		=> (in_array($row['group_id'], $groups_ary)) ? true : false,
									'GROUP_NAME'	=> $this->language->is_set('G_' . ($group)) ? $this->language->lang('G_' . ($group)) : $group,
									'GROUP_ID'		=> $row['group_id'],
								]);
							}
							$this->db->sql_freeresult($result);
						}

						$this->template->assign_var('SHOW_MODULE_OPTIONS', true);
					}
				}

				$this->new_config = $this->config;
				$cfg_array = ($this->request->is_set('config')) ? $this->request->variable('config', ['' => ''], true) : $this->new_config;
				$error = [];

				// We validate the complete config if wished
				validate_config_vars($display_vars['vars'], $cfg_array, $error);
				if ($submit && !check_form_key($form_key))
				{
					$error[] = $this->language->lang('FORM_INVALID');
				}

				// Do not write values if there is an error
				if (sizeof($error))
				{
					$submit = false;
				}

				// Reset module
				$reset_module = $this->request->variable('module_reset', 0);

				if ($reset_module && !empty($module_data))
				{
					$this->modules_manager->reset_module($id, $mode, $module_id, $module_data);
				}

				// We go through the display_vars to make sure no one is trying to set variables he/she is not allowed to...
				foreach ($display_vars['vars'] as $config_name => $null)
				{
					if ($submit && ((isset($null['type']) && $null['type'] == 'custom') || (isset($null['submit_type']) && $null['submit_type'] == 'custom')))
					{
						if (!is_array($null['submit']))
						{
							if (method_exists($this->c_class, $null['submit']))
							{
								$func = [$this->c_class, $null['submit']];
								$args = ($module_id != 0) ? [$config_name, $module_id] : $config_name;
							}
							else if (function_exists($null['submit']))
							{
								$func = $null['submit'];
								$args = ($module_id != 0) ? [$cfg_array[$config_name], $config_name, $module_id] : $config_name;
							}
							else
							{
								throw new \RuntimeException($this->language->lang('UNKNOWN_MODULE_METHOD', $module_data['module_classname']));
							}
						}
						else
						{
							if ($null['submit'][0] == 'board3.portal.modules_helper')
							{
								$func = [$this->modules_helper, $null['submit'][1]];
								$args = ($module_id != 0) ? [$config_name, $module_id] : [$config_name];
							}
							else
							{
								$args = ($module_id != 0) ? [$cfg_array[$config_name], $config_name, $module_id] : [$config_name];
								$func = $null['submit'];
							}
						}

						call_user_func_array($func, $args);
					}

					if (!isset($cfg_array[$config_name]) || strpos($config_name, 'legend') !== false)
					{
						continue;
					}

					if (isset($null['type']) && $null['type'] == 'custom')
					{
						continue;
					}

					$config_value = $cfg_array[$config_name];

					// This has to be done first. The new config is the same object, entries that do not exist yet would not be added to the database.
					if ($submit)
					{
						$this->config->set($config_name, $config_value);
					}
					$this->new_config[$config_name] = $config_value;
				}

				if ($submit)
				{
					$module_permission = $this->request->variable('permission-setting', [0 => '']);
					$groups_ary = [];

					// get groups and check if the selected groups actually exist
					$sql = 'SELECT group_id
							FROM ' . GROUPS_TABLE . '
							ORDER BY group_id ASC';
					$result = $this->db->sql_query($sql);
					while ($row = $this->db->sql_fetchrow($result))
					{
						$groups_ary[] = $row['group_id'];
					}
					$this->db->sql_freeresult($result);

					$module_permission = array_intersect($module_permission, $groups_ary);
					$module_permission = implode(',', $module_permission);

					$sql_ary = [
						'module_image_src'		=> $this->request->variable('module_image', ''),
						'module_image_width'	=> $this->request->variable('module_img_width', 16),
						'module_image_height'	=> $this->request->variable('module_img_height', 16),
						'module_fa_icon'		=> $this->request->variable('module_fa', ''),
						'module_fa_size'		=> $this->request->variable('module_fa_size', 16),
						'module_group_ids'		=> $module_permission,
						'module_status'			=> $this->request->variable('module_status', self::B3_MODULE_ENABLED),
						'module_hide_title'		=> (int) $this->request->variable('module_hide_title', false),
						'module_group_mode'		=> max(\board3\portal\controller\helper::GROUP_MODE_DEFAULT, min(\board3\portal\controller\helper::GROUP_MODE_EXCLUDE, $this->request->variable('module_group_mode', 0))),
					];

					if (!(isset($this->c_class->hide_name) && $this->c_class->hide_name == true))
					{
						$sql_ary['module_name'] = $this->request->variable('module_name', '', true);
					}

					// check if module image file actually exists
					$img_error = check_file_src($sql_ary['module_image_src'], '', $module_id, false);

					$sql = 'UPDATE ' . PORTAL_MODULES_TABLE . '
						SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . '
						WHERE module_id = ' . (int) $module_id;
					$this->db->sql_query($sql);

					$this->cache->destroy('sql', PORTAL_MODULES_TABLE);
					$this->cache->destroy('sql', CONFIG_TABLE);

					if (isset($module_name))
					{
						if (isset($module_data) && $module_data['module_classname'] !== '\board3\portal\modules\custom')
						{
							$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_PORTAL_MODUL_CONFIG', false, [$module_name]);
						}
					}
					else
					{
						$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_PORTAL_GENERAL_SETTINGS', false, [$this->language->lang('ACP_PORTAL_' . strtoupper($mode) . '_INFO')]);
					}
					trigger_error($this->language->lang('CONFIG_UPDATED') . ((!empty($img_error) ? '<br><br>' . $this->language->lang('MODULE_IMAGE_ERROR') . '<br>' . $img_error : '')) . adm_back_link(($module_id) ? append_sid("{$this->phpbb_admin_path}index.{$this->php_ext}", 'i=\board3\portal\acp\portal_module&amp;mode=modules' . ($is_mobile ? '&amp;view=' . self::VIEW_MOBILE : '')) : $this->u_action));
				}

				// show custom HTML files on the settings page of the modules instead of the standard board3 portal one, if chosen by module
				if (!isset($this->c_class->custom_acp_tpl) || empty($this->c_class->custom_acp_tpl))
				{
					$this->tpl_name = 'portal/acp_portal_config';
				}
				else
				{
					$this->tpl_name = 'portal/' . $this->c_class->custom_acp_tpl;
				}
				$this->page_title = $display_vars['title'];

				$this->template->assign_vars([
					'L_TITLE'			=> $this->language->lang($display_vars['title']),
					'L_TITLE_EXPLAIN'	=> $this->language->is_set($display_vars['title'] . '_EXP') ? $this->language->lang($display_vars['title'] . '_EXP') : '',

					'S_ERROR'			=> (sizeof($error)) ? true : false,
					'ERROR_MSG'			=> implode('<br>', $error),

					'B3P_U_ACTION'		=> $this->modules_manager->get_module_link('config', $module_id),
					'B3P_ACP_ROOT'		=> $this->root_path,
				]);

				// Output relevant page
				foreach ($display_vars['vars'] as $config_key => $vars)
				{
					if (!is_array($vars) && strpos($config_key, 'legend') === false)
					{
						continue;
					}

					if (strpos($config_key, 'legend') !== false)
					{
						$this->template->assign_block_vars('options', [
							'S_LEGEND'		=> true,
							'LEGEND'		=> $this->language->is_set($vars) ? $this->language->lang($vars) : $vars]
						);

						continue;
					}
					$this->new_config[$config_key] = $this->config[$config_key];
					$type = explode(':', $vars['type']);

					$l_explain = '';
					if ($vars['explain'])
					{
						$lang_key = $vars['lang'] . '_EXP';
						$l_explain = $this->language->is_set($lang_key) ? $this->language->lang($lang_key) : '';
					}

					if ($vars['type'] != 'custom')
					{
						$content = build_cfg_template($type, $config_key, $this->new_config, $config_key, $vars);
					}
					else
					{
						$args = [$this->new_config[$config_key], $config_key, $module_id];
						if (!is_array($vars['method']))
						{
							$func = [$this->c_class, $vars['method']];
						}
						else
						{
							if ($vars['method'][0] == 'board3.portal.modules_helper')
							{
								$func = [$this->modules_helper, $vars['method'][1]];
							}
							else
							{
								$func = $vars['method'];
							}
						}
						$content = call_user_func_array($func, $args);
					}

					if (empty($content))
					{
						continue;
					}

					$this->template->assign_block_vars('options', [
						'KEY'			=> $config_key,
						'TITLE'			=> $this->language->lang($vars['lang']) ? $this->language->lang($vars['lang']) : $vars['lang'],
						'S_EXPLAIN'		=> $vars['explain'],
						'S_YES_NO'		=> $vars['type'] === 'radio:yes_no',
						'TITLE_EXPLAIN'	=> $l_explain,
						'CONTENT'		=> $content,
					]);

					unset($display_vars['vars'][$config_key]);
				}
			break;
			case 'modules':
				$action = $this->request->variable('action', '');
				$module_id = $this->request->variable('module_id', 0);

				// Create an array of already installed modules
				$portal_modules = obtain_portal_modules();
				$installed_modules = $module_column = [];

				foreach ($portal_modules as $cur_module)
				{
					$installed_modules[] = $cur_module['module_classname'];
					// Create an array with the columns the module is in
					$module_column[$cur_module['module_classname']][] = $this->portal_columns->number_to_string($cur_module['module_column']);
				}
				$this->modules_constraints->set_module_column($module_column);
				unset($module_column);

				if ($action == 'move_up')
				{
					$this->modules_manager->move_module_vertical($module_id, \board3\portal\portal\modules\database_handler::MOVE_DIRECTION_UP);
				}
				else if ($action == 'move_down')
				{
					$this->modules_manager->move_module_vertical($module_id, \board3\portal\portal\modules\database_handler::MOVE_DIRECTION_DOWN);
				}
				else if ($action == 'move_right')
				{
					$this->modules_manager->move_module_horizontal($module_id, \board3\portal\portal\modules\database_handler::MOVE_DIRECTION_RIGHT);
				}
				else if ($action == 'move_left')
				{
					$this->modules_manager->move_module_horizontal($module_id, \board3\portal\portal\modules\database_handler::MOVE_DIRECTION_LEFT);
				}
				else if ($action == 'delete')
				{
					$this->modules_manager->module_delete($id, $mode, $action, $module_id);
				}
				else if (strpos($action, 'arrange_') === 0)
				{
					$this->arrange_module(substr($action, strlen('arrange_')), $portal_modules, $module_id, $is_mobile);
				}
				else if ($action == 'reset_mobile')
				{
					$this->reset_mobile($id, $mode);
				}

				$add_list = $this->request->variable('add', ['' => '']);
				$add_module = key($add_list);
				$add_column = $this->request->variable('add_column', $this->portal_columns->string_to_number($add_module));
				if ($add_column)
				{
					$submit = ($this->request->is_set_post('submit')) ? true : false;
					if ($submit)
					{
						$module_classname = $this->request->variable('module_classname', '');

						if (!($this->c_class = $this->portal_helper->get_module($module_classname)))
						{
							break;
						}

						// Do not add modules that shouldn't be added
						if (!$this->modules_constraints->can_add_module($this->c_class, $add_column))
						{
							trigger_error($this->language->lang('UNABLE_TO_ADD_MODULE') . adm_back_link($this->u_action), E_USER_WARNING);
						}

						// Do not install if module already exists in the
						// column and it can't be added more than once
						if (!$this->c_class->can_multi_include() && !$this->modules_constraints->can_move_module($this->portal_columns->number_to_string($add_column), $module_classname))
						{
							trigger_error($this->language->lang('MODULE_ADD_ONCE') . adm_back_link($this->u_action), E_USER_WARNING);
						}

						$sql = 'SELECT module_order
							FROM ' . PORTAL_MODULES_TABLE . '
							WHERE module_column = ' . (int) $add_column . '
							ORDER BY module_order DESC';
						$result = $this->db->sql_query_limit($sql, 1);
						$module_order = 1 + (int) $this->db->sql_fetchfield('module_order');
						$this->db->sql_freeresult($result);

						$sql_ary = [
							'module_classname'		=> $module_classname,
							'module_column'			=> $add_column,
							'module_order'			=> $module_order,
							'module_name'			=> $this->c_class->get_name(),
							'module_image_src'		=> $this->c_class->get_image(),
							'module_group_ids'		=> '',
							'module_image_height'	=> 16,
							'module_image_width'	=> 16,
							'module_status'			=> self::B3_MODULE_ENABLED,
							'module_fa_icon'		=> $this->c_class->fa_icon ?? '',
							'module_group_mode'		=> \board3\portal\controller\helper::GROUP_MODE_ANY,
							// Modules that are added to phones do not change the view of desktops
							'module_mobile'			=> $is_mobile ? \board3\portal\controller\helper::MOBILE_ONLY : \board3\portal\controller\helper::MOBILE_AUTO,
						];
						$sql = 'INSERT INTO ' . PORTAL_MODULES_TABLE . ' ' . $this->db->sql_build_array('INSERT', $sql_ary);
						$this->db->sql_query($sql);

						$module_id = $this->db->sql_nextid();

						$error = $this->c_class->install($module_id);

						$this->cache->purge(); // make sure we don't get errors after re-adding a module

						// if something went wrong, handle the errors accordingly and undo the above query
						if (!empty($error) && $error != true)
						{
							if (is_array($error))
							{
								$error_output = '';
								foreach ($error as $cur_error)
								{
									$error_output .= $cur_error . '<br>';
								}
							}
							else
							{
								$error_output = $error;
							}

							$sql = 'DELETE FROM ' . PORTAL_MODULES_TABLE . ' WHERE module_id = ' . (int) $module_id;
							$this->db->sql_query($sql);

							trigger_error($error_output . adm_back_link($this->u_action));
						}

						meta_refresh(3, $this->modules_manager->get_module_link('config', $module_id));

						trigger_error($this->language->lang('SUCCESS_ADD') . adm_back_link($this->u_action));
					}

					$this->template->assign_var('S_EDIT', true);
					$fileinfo = $name_ary = [];
					$modules_list = $this->portal_helper->get_all_modules();

					// Find new modules
					foreach ($modules_list as $module_class => $module)
					{
						// Module can't be added to this column
						if (!$this->modules_constraints->can_add_module($module, $add_column))
						{
							continue;
						}

						// Do not install if module already exists in the
						// column and it can't be added more than once
						if (!$module->can_multi_include() && !$this->modules_constraints->can_move_module($this->portal_columns->number_to_string($add_column), $module_class))
						{
							continue;
						}

						if ($module->get_allowed_columns() & $this->portal_columns->string_to_constant($add_module))
						{
							// Load module language
							$this->board3_controller_helper->load_module_language($module);

							$fileinfo[] = [
								'module'	=> $module_class,
								'name'		=> $this->language->lang($module->get_name()),
							];
						}
					}

					// we sort the $fileinfo array by the name of the modules
					foreach ($fileinfo as $key => $cur_file)
					{
						$name_ary[$key] = $cur_file['name'];
					}
					array_multisort($name_ary, SORT_REGULAR, $fileinfo);
					$options = '';

					foreach ($fileinfo as $module)
					{
						$options .= '<option value="' . $module['module'] . '">' . $module['name'] . '</option>';
					}

					$s_hidden_fields = build_hidden_fields([
						'add_column'	=> $this->portal_columns->string_to_number($add_module),
					]);
					$this->template->assign_vars([
						'S_MODULE_NAMES'	=> $options,
						'S_HIDDEN_FIELDS'	=> $s_hidden_fields,
					]);

					if ($this->request->is_ajax())
					{
						$this->template->assign_vars([
							'S_AJAX_REQUEST'	=> true,
							'U_ACTION'			=> str_replace('&amp;', '&', $this->modules_manager->get_module_link('modules', $module_id)),
						]);
						$this->template->set_filenames([
							'body'	=> 'portal/acp_portal_modules.html']
						);
						$this->modules_manager->handle_ajax_request([
							'MESSAGE_BODY'		=> $this->template->assign_display('body'),
							'MESSAGE_TITLE'		=> $this->language->lang('ADD_MODULE'),
							'MESSAGE_TEXT'		=> $this->language->lang('ADD_MODULE'),

							'YES_VALUE'			=> $this->language->lang('SUBMIT'),
							'S_CONFIRM_ACTION'	=> str_replace('&amp;', '&', $this->modules_manager->get_module_link('modules', $module_id)), //inefficient, rewrite whole function
							'S_HIDDEN_FIELDS'	=> $s_hidden_fields
						]);
					}
				}
				else
				{
					foreach ($is_mobile ? $this->arrangement->get_mobile_modules($portal_modules) : ['desktop' => $portal_modules] as $mobile_column => $column_modules)
					{
						foreach ($column_modules as $row)
						{
							if (!($this->c_class = $this->portal_helper->get_module($row['module_classname'])))
							{
								continue;
							}

							// Load module language
							$this->board3_controller_helper->load_module_language($this->c_class);

							$column = $is_mobile ? $mobile_column : $this->portal_columns->number_to_string($row['module_column']);

							$this->template->assign_block_vars('modules_' . $column, [
								'MODULE_ID'			=> (int) $row['module_id'],
								'MODULE_NAME'		=> $this->language->lang($row['module_name']) ? $this->language->lang($row['module_name']) : $row['module_name'],
								'MODULE_IMAGE'		=> ($row['module_image_src']) ? '<img class="portal-acp-modul-img" src="' . $this->root_path . 'styles/all/theme/images/portal/' . $row['module_image_src'] . '" alt="' . $this->language->lang('MODULE_IMAGE') . '">' : '',
								'MODULE_ENABLED'	=> (bool) $row['module_status'],
								'S_HIDDEN'			=> $this->arrangement->is_hidden($row, $is_mobile),

								'U_EDIT'			=> $this->modules_manager->get_module_link('config', $row['module_id']),
								'U_TOGGLE'			=> $this->get_arrange_link($this->arrangement->is_hidden($row, $is_mobile) ? 'show' : 'hide', $row['module_id']),
							] + ($is_mobile ? $this->get_mobile_actions($row['module_id'], $mobile_column) : $this->get_desktop_actions($row)));
						}
					}

					$this->template->assign_vars([
						'ICON_MOVE_LEFT'			=> '<i class="icon portal-acp-icon acp-icon portal-acp-icon-move-left fa-arrow-circle-left fa-fw" title="' . $this->language->lang('MOVE_LEFT') . '"></i>',
						'ICON_MOVE_LEFT_DISABLED'	=> '<i class="icon portal-acp-icon acp-icon portal-acp-icon-disabled fa-arrow-circle-left fa-fw" title="' . $this->language->lang('MOVE_LEFT') . '"></i>',
						'ICON_MOVE_RIGHT'			=> '<i class="icon portal-acp-icon acp-icon portal-acp-icon-move-right fa-arrow-circle-right fa-fw" title="' . $this->language->lang('MOVE_RIGHT') . '"></i>',
						'ICON_MOVE_RIGHT_DISABLED'	=> '<i class="icon portal-acp-icon acp-icon portal-acp-icon-disabled fa-arrow-circle-right fa-fw" title="' . $this->language->lang('MOVE_RIGHT') . '"></i>',
						'B3P_U_ACTION'				=> $this->modules_manager->get_module_link('modules', $module_id),
						'S_MOBILE_VIEW'				=> $is_mobile,
						'S_MOBILE_CHANGED'			=> $is_mobile && $this->arrangement->is_mobile_changed($portal_modules),
						'S_MOBILE_ORDER'			=> $is_mobile && $this->arrangement->has_mobile_order(),
						'S_MOBILE_CLASSIC'			=> $is_mobile && !$this->config['board3_mobile_menu'],
						'U_VIEW_DESKTOP'			=> $u_desktop,
						'U_VIEW_MOBILE'				=> $u_desktop . '&amp;view=' . self::VIEW_MOBILE,
						'U_PLACE'					=> $this->get_arrange_link('place', 0),
						'U_RESET_MOBILE'			=> $this->u_action . '&amp;action=reset_mobile',
					]);
				}

				$this->tpl_name = 'portal/acp_portal_modules';
				$this->page_title = 'ACP_PORTAL_MODULES';
			break;

			default:
				trigger_error($this->language->lang('NO_MODE') . adm_back_link($this->u_action), E_USER_WARNING);
			break;
		}
	}

	/**
	* Get the link of an action that changes the arrangement in the current view
	*
	* @param string	$action		Name of the action
	* @param int	$module_id	Module ID
	*
	* @return string Link
	*/
	protected function get_arrange_link($action, $module_id)
	{
		return $this->u_action . '&amp;action=arrange_' . $action . ($module_id ? '&amp;module_id=' . (int) $module_id : '') . '&amp;hash=' . generate_link_hash(self::HASH_ARRANGE);
	}

	/**
	* Run an action that changes the arrangement
	*
	* @param string	$action			Name of the action
	* @param array	$portal_modules	Database rows of all modules
	* @param int	$module_id		Module ID
	* @param bool	$is_mobile		True for phones and tablets, false for desktops
	*/
	protected function arrange_module($action, $portal_modules, $module_id, $is_mobile)
	{
		$success = false;

		if (!check_link_hash($this->request->variable('hash', ''), self::HASH_ARRANGE))
		{
			trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if ($action === 'show' || $action === 'hide')
		{
			$success = $this->arrangement->set_hidden($portal_modules, $module_id, $is_mobile, $action === 'hide');
		}
		else if ($action === 'place')
		{
			$column = $this->request->variable('column', '');
			$position = $this->request->variable('position', 0);

			if ($is_mobile)
			{
				$success = $this->arrangement->place_mobile($portal_modules, $module_id, $column, $position);
			}
			else
			{
				$rows = array_column($portal_modules, null, 'module_id');
				$success = isset($rows[$module_id]) && in_array($column, $this->get_possible_columns($rows[$module_id]))
					&& $this->arrangement->place_desktop($portal_modules, $module_id, $column, $position);
			}
		}
		else if ($is_mobile && in_array($action, ['up', 'down', 'left', 'right']))
		{
			$success = $this->arrangement->move_mobile($portal_modules, $module_id, $action);
		}

		$this->modules_manager->handle_after_move($success);
	}

	/**
	* Use the arrangement of desktops on phones and tablets again
	*
	* @param int|string	$id		ID of the ACP module
	* @param string		$mode	Mode of the ACP module
	*/
	protected function reset_mobile($id, $mode)
	{
		if (confirm_box(true))
		{
			$this->arrangement->reset_mobile();
			$this->modules_manager->handle_after_move();
		}

		confirm_box(false, $this->language->lang('PORTAL_MOBILE_RESET_CONFIRM'), build_hidden_fields([
			'i'			=> $id,
			'mode'		=> $mode,
			'view'		=> self::VIEW_MOBILE,
			'action'	=> 'reset_mobile',
		]));
	}

	/**
	* Get the columns a module can be moved to on desktops
	*
	* @param array $row Database row of the module
	*
	* @return array Names of the columns
	*/
	protected function get_possible_columns($row)
	{
		$current = $this->portal_columns->number_to_string($row['module_column']);

		if (!($module = $this->portal_helper->get_module($row['module_classname'])))
		{
			return [$current];
		}

		return array_values(array_filter(['top', 'left', 'center', 'right', 'bottom'], function ($column) use ($current, $module, $row) {
			if (!($module->get_allowed_columns() & $this->portal_columns->string_to_constant($column)))
			{
				return $column === $current;
			}

			// The side columns and the other ones can both contain a module, but only once
			$is_same_type = in_array($column, ['left', 'right']) === in_array($current, ['left', 'right']);

			return $is_same_type || $module->can_multi_include() || $this->modules_constraints->can_move_module($column, $row['module_classname']);
		}));
	}

	/**
	* Get the template variables with the actions of a module on phones and tablets
	*
	* @param int	$module_id	Module ID
	* @param string	$column		Name of the column
	*
	* @return array Template variables
	*/
	protected function get_mobile_actions($module_id, $column)
	{
		$columns = \board3\portal\portal\modules\arrangement::MOBILE_COLUMNS;

		return [
			'COLUMNS'		=> implode(',', $columns),
			'U_MOVE_UP'		=> $this->get_arrange_link('up', $module_id),
			'U_MOVE_DOWN'	=> $this->get_arrange_link('down', $module_id),
			'U_MOVE_LEFT'	=> ($column !== reset($columns)) ? $this->get_arrange_link('left', $module_id) : '',
			'U_MOVE_RIGHT'	=> ($column !== end($columns)) ? $this->get_arrange_link('right', $module_id) : '',
		];
	}

	/**
	* Get the template variables with the actions of a module on desktops
	*
	* @param array $row Database row of the module
	*
	* @return array Template variables
	*/
	protected function get_desktop_actions($row)
	{
		$module = $this->c_class;

		// find out of we can move modules to the left or right
		if (($module->get_allowed_columns() & $this->portal_columns->string_to_constant($this->portal_columns->number_to_string($row['module_column'] + 1))) || ($module->get_allowed_columns() & $this->portal_columns->string_to_constant($this->portal_columns->number_to_string($row['module_column'] + 2)) && $row['module_column'] != 2))
		{
			/**
			* check if we can actually move
			* this only applies to modules in the center column as the side modules
			* will automatically skip the center column when moving if they need to
			*/
			if ($row['module_classname'] != '\board3\portal\modules\custom')
			{
				$column_string = $this->portal_columns->number_to_string($row['module_column'] + 1); // move 1 right

				if ($column_string == 'right' && !$this->modules_constraints->can_move_module(['left', 'right'], $row['module_classname']))
				{
					$move_right = false;
				}
				else
				{
					$move_right = true;
				}
			}
			else
			{
				$move_right = true;
			}
		}
		else
		{
			$move_right = false;
		}

		if (($module->get_allowed_columns() & $this->portal_columns->string_to_constant($this->portal_columns->number_to_string($row['module_column'] - 1))) || ($module->get_allowed_columns() & $this->portal_columns->string_to_constant($this->portal_columns->number_to_string($row['module_column'] - 2)) && $row['module_column'] != 2))
		{
			/**
			* check if we can actually move
			* this only applies to modules in the center column as the side modules
			* will automatically skip the center column when moving if they need to
			*/
			if ($row['module_classname'] != '\board3\portal\modules\custom')
			{
				$column_string = $this->portal_columns->number_to_string($row['module_column'] - 1); // move 1 left

				if ($column_string == 'left' && !$this->modules_constraints->can_move_module(['left', 'right'], $row['module_classname']))
				{
					$move_left = false;
				}
				else
				{
					$move_left = true;
				}
			}
			else
			{
				$move_left = true;
			}
		}
		else
		{
			$move_left = false;
		}

		return [
			'COLUMNS'		=> implode(',', $this->get_possible_columns($row)),
			'U_DELETE'		=> $this->modules_manager->get_module_link('modules', $row['module_id']) . '&amp;action=delete&amp;module_classname=' . $row['module_classname'],
			'U_MOVE_UP'		=> $this->u_action . '&amp;module_id=' . $row['module_id'] . '&amp;action=move_up',
			'U_MOVE_DOWN'	=> $this->u_action . '&amp;module_id=' . $row['module_id'] . '&amp;action=move_down',
			'U_MOVE_RIGHT'	=> ($move_right) ? $this->u_action . '&amp;module_id=' . $row['module_id'] . '&amp;action=move_right' : '',
			'U_MOVE_LEFT'	=> ($move_left) ? $this->u_action . '&amp;module_id=' . $row['module_id'] . '&amp;action=move_left' : '',
		];
	}
}
