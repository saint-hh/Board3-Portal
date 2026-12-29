<?php
/**
*
* @package Board3 Portal v3.3
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

namespace board3\portal\portal\modules;

/**
* Backup of the general settings and of all modules, including their arrangement
*/
class backup
{
	/** @var string Type of the file */
	const TYPE = 'board3-portal-backup';

	/** @var int Version of the file format */
	const FORMAT = 1;

	/** @var int Maximum size of a file in bytes */
	const MAX_FILESIZE = 4194304;

	/** @var string Name of the entry with the state before the portal has been restored, it is deleted in ext.php */
	const CONFIG_NAME = 'board3_portal_backup';

	/** @var array General settings with numbers, their minimum and their maximum */
	const NUMBERS = [
		'board3_app'				=> [0, 1],
		'board3_collapse_modules'	=> [0, 1],
		'board3_display_jumpbox'	=> [0, 1],
		'board3_enable'				=> [0, 1],
		'board3_hide_navbar'		=> [0, 1],
		'board3_left_column'		=> [0, 1],
		'board3_left_column_width'	=> [150, 400],
		'board3_login_redirect'		=> [0, 1],
		'board3_mobile_bar'			=> [0, 1],
		'board3_mobile_menu'		=> [0, 1],
		'board3_mobile_nav'			=> [0, 1],
		'board3_mobile_post'		=> [0, 1],
		'board3_mobile_tablet'		=> [0, 1],
		'board3_mobile_unread'		=> [0, 1],
		'board3_resume'				=> [0, 1],
		'board3_right_column'		=> [0, 1],
		'board3_right_column_width'	=> [150, 400],
		'board3_root_redirect'		=> [0, 1],
		'board3_show_all_pages'		=> [0, 2],
		'board3_show_all_side'		=> [0, 2],
		'board3_show_time'			=> [0, 1],
		'board3_user_hide'			=> [0, 1],
		'board3_viewer'				=> [0, 1],
	];

	/** @var array General settings with text */
	const TEXTS = ['board3_app_icon', 'board3_portal_fa_styles', 'board3_portal_icon'];

	/** @var arrangement */
	protected $arrangement;

	/** @var \phpbb\cache\service */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\extension\manager */
	protected $extension_manager;

	/** @var \board3\portal\portal\columns */
	protected $portal_columns;

	/** @var \board3\portal\includes\helper */
	protected $portal_helper;

	/** @var transfer */
	protected $transfer;

	/**
	* Constructor
	*
	* @param arrangement						$arrangement		Arrangement of the modules
	* @param \phpbb\cache\service				$cache				phpBB cache
	* @param \phpbb\config\config				$config				phpBB config
	* @param \phpbb\config\db_text				$config_text		phpBB config for long texts
	* @param \phpbb\db\driver\driver_interface	$db					Database driver
	* @param \phpbb\extension\manager			$extension_manager	Extension manager
	* @param \board3\portal\portal\columns		$portal_columns		Portal columns
	* @param \board3\portal\includes\helper		$portal_helper		Portal helper
	* @param transfer							$transfer			Export and import of single modules
	*/
	public function __construct($arrangement, $cache, $config, $config_text, $db, $extension_manager, $portal_columns, $portal_helper, $transfer)
	{
		$this->arrangement = $arrangement;
		$this->cache = $cache;
		$this->config = $config;
		$this->config_text = $config_text;
		$this->db = $db;
		$this->extension_manager = $extension_manager;
		$this->portal_columns = $portal_columns;
		$this->portal_helper = $portal_helper;
		$this->transfer = $transfer;
	}

	/**
	* Get the content of the file
	*
	* @return array Backup
	*/
	public function create()
	{
		$modules = $forum_ids = $settings = [];

		foreach ($this->get_rows() as $row)
		{
			$modules[] = [
				'id'		=> (int) $row['module_id'],
				'column'	=> $this->portal_columns->number_to_string($row['module_column']),
				'status'	=> (int) $row['module_status'],
				'mobile'	=> (int) $row['module_mobile'],
			] + $this->transfer->get_module_data($row, $forum_ids);
		}

		foreach (array_merge(array_keys(self::NUMBERS), self::TEXTS) as $name)
		{
			if (isset($this->config[$name]))
			{
				$settings[$name] = (string) $this->config[$name];
			}
		}

		return $this->transfer->get_header(self::TYPE, self::FORMAT) + [
			'version'		=> $this->get_version(),
			'created'		=> time(),
			'settings'		=> $settings,
			'modules'		=> $modules,
			'mobile_order'	=> $this->arrangement->get_order(),
			'forums'		=> $this->transfer->get_forum_names($forum_ids),
		];
	}

	/**
	* Get the state before the portal has been restored the last time
	*
	* @return string Content of the file, empty if there is none
	*/
	public function get_previous()
	{
		return (string) $this->config_text->get(self::CONFIG_NAME);
	}

	/**
	* Read the content of a file
	*
	* @param string $content Content of the file
	*
	* @return array|null Backup, null if the file is not valid
	*/
	public function parse($content)
	{
		$data = $this->transfer->decode($content, self::TYPE, self::FORMAT);

		if (!$data || !is_array($data['modules'] ?? null))
		{
			return null;
		}

		$modules = [];
		foreach ($data['modules'] as $module)
		{
			if (($module = $this->transfer->clean_module($module)) !== null)
			{
				$modules[] = [
					'id'		=> (int) ($module['id'] ?? 0),
					'column'	=> is_string($module['column'] ?? null) ? $module['column'] : '',
					'status'	=> empty($module['status']) ? 0 : 1,
					'mobile'	=> max(0, min(9, (int) ($module['mobile'] ?? 0))),
				] + $module;
			}
		}

		// A portal without any modules is most likely a damaged file
		if (!$modules)
		{
			return null;
		}

		return [
			'board'			=> is_string($data['board'] ?? null) ? $data['board'] : '',
			'version'		=> is_string($data['version'] ?? null) ? $data['version'] : '',
			'created'		=> (int) ($data['created'] ?? 0),
			'settings'		=> array_filter((array) ($data['settings'] ?? []), 'is_scalar'),
			'modules'		=> $modules,
			'mobile_order'	=> $data['mobile_order'] ?? [],
			'forums'		=> array_filter((array) ($data['forums'] ?? []), 'is_scalar'),
		];
	}

	/**
	* Check whether a backup has been created with a newer version of the portal
	*
	* @param array $data Backup
	*
	* @return bool True if this version might not know all of the settings
	*/
	public function is_newer($data)
	{
		return phpbb_version_compare($data['version'], $this->get_version(), '>');
	}

	/**
	* Get the modules of a backup that can not be restored, e.g. because their extension is not installed
	*
	* @param array $data Backup
	*
	* @return array Names of the modules
	*/
	public function get_unavailable($data)
	{
		return $this->get_names(array_diff_key($data['modules'], $this->get_available($data['modules'])));
	}

	/**
	* Replace the general settings and all modules by the ones of a backup.
	* Modules of extensions that are disabled at the moment can not be removed properly, they stay as they are.
	*
	* @param array $data Backup
	*
	* @return array Names of the modules that have to be checked, 'disabled' and 'forums' are the reasons
	* @throws \RuntimeException If a module can not be installed, nothing has been changed then
	*/
	public function restore($data)
	{
		$this->config_text->set(self::CONFIG_NAME, json_encode($this->create(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
		$this->db->sql_transaction('begin');

		try
		{
			$result = $this->replace($data);
		}
		catch (\Throwable $exception)
		{
			$this->db->sql_transaction('rollback');
			$this->cache->purge();

			throw $exception;
		}

		$this->db->sql_transaction('commit');
		$this->cache->purge();

		return $result;
	}

	/**
	* Replace the general settings and all modules
	*
	* @param array $data Backup
	*
	* @return array Names of the modules that have to be checked
	*/
	protected function replace($data)
	{
		$old_rows = $this->get_rows();
		$ids = $positions = [];
		$check = ['disabled' => [], 'forums' => []];

		foreach ($old_rows as $key => $row)
		{
			if (!$this->portal_helper->get_module($row['module_classname']))
			{
				$ids[(int) $row['module_id']] = (int) $row['module_id'];
				$positions[$row['module_column']] = max($positions[$row['module_column']] ?? 0, (int) $row['module_order']);
				unset($old_rows[$key]);
			}
		}

		// The new modules are added first. Some databases use the IDs of deleted rows again, their settings would get mixed up.
		foreach ($this->get_available($data['modules']) as $module)
		{
			$column = $this->portal_columns->string_to_number($module['column']);
			$positions[$column] = ($positions[$column] ?? 0) + 1;
			$module = ['board' => $data['board'], 'forums' => $data['forums']] + $module;

			$module_id = $this->add_module($module, $column, $positions[$column]);
			$notices = $this->transfer->import($module, $module_id);
			$ids[$module['id']] = $module_id;

			// Without the permissions of the other board everybody would be able to see the module
			if (array_intersect(['PORTAL_IMPORT_GROUPS', 'PORTAL_IMPORT_SELECTIONS'], $notices))
			{
				$check['disabled'][$module_id] = $module;
			}
			if (in_array('PORTAL_IMPORT_FORUMS', $notices))
			{
				$check['forums'][] = $module;
			}
		}

		if ($check['disabled'])
		{
			$sql = 'UPDATE ' . PORTAL_MODULES_TABLE . '
				SET module_status = 0
				WHERE ' . $this->db->sql_in_set('module_id', array_keys($check['disabled']));
			$this->db->sql_query($sql);
		}

		foreach ($old_rows as $row)
		{
			$this->portal_helper->get_module($row['module_classname'])->uninstall((int) $row['module_id'], $this->db);
		}
		if ($old_rows)
		{
			$sql = 'DELETE FROM ' . PORTAL_MODULES_TABLE . '
				WHERE ' . $this->db->sql_in_set('module_id', array_map('intval', array_column($old_rows, 'module_id')));
			$this->db->sql_query($sql);
		}

		$this->restore_settings($data['settings']);
		$this->arrangement->set_order($data['mobile_order'], $ids);

		return array_map([$this, 'get_names'], $check);
	}

	/**
	* Add a module of the backup
	*
	* @param array	$data		Data of the module
	* @param int	$column		Number of the column
	* @param int	$position	Position in the column
	*
	* @return int Module ID
	* @throws \RuntimeException If the module can not be installed
	*/
	protected function add_module($data, $column, $position)
	{
		$classname = $data['module']['module_classname'];
		$module = $this->portal_helper->get_module($classname);

		$sql_ary = array_merge([
			'module_name'			=> $module->get_name(),
			'module_image_width'	=> 16,
			'module_image_height'	=> 16,
		], $this->transfer->get_columns($data), [
			'module_classname'		=> $classname,
			'module_column'			=> $column,
			'module_order'			=> $position,
			'module_status'			=> $data['status'],
			'module_mobile'			=> $data['mobile'],
		]);
		$this->db->sql_query('INSERT INTO ' . PORTAL_MODULES_TABLE . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		$module_id = (int) $this->db->sql_nextid();

		$error = $module->install($module_id);
		if (!empty($error) && $error !== true)
		{
			throw new \RuntimeException(implode('<br>', (array) $error));
		}

		return $module_id;
	}

	/**
	* Restore the general settings, settings that are missing in the backup are not changed
	*
	* @param array $settings Values with the names as keys
	*/
	protected function restore_settings($settings)
	{
		foreach (array_intersect_key(self::NUMBERS, $settings) as $name => $limits)
		{
			$this->config->set($name, max($limits[0], min($limits[1], (int) $settings[$name])));
		}

		$icon = \board3\portal\includes\modules_helper::validate_icon((string) ($settings['board3_portal_icon'] ?? ''));
		if ($icon !== '')
		{
			$this->config->set('board3_portal_icon', $icon);
		}

		if (isset($settings['board3_app_icon']) && utf8_strlen($settings['board3_app_icon']) <= transfer::MAX_LENGTH)
		{
			$this->config->set('board3_app_icon', utf8_htmlspecialchars(htmlspecialchars_decode((string) $settings['board3_app_icon'], ENT_COMPAT)));
		}

		$styles = json_decode((string) ($settings['board3_portal_fa_styles'] ?? ''), true);
		if (is_array($styles))
		{
			$known_styles = array_values(array_intersect($this->get_styles(), array_filter($styles, 'is_string')));

			// Another board can have completely different styles
			if ($known_styles || !$styles)
			{
				$this->config->set('board3_portal_fa_styles', json_encode($known_styles, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
			}
		}
	}

	/**
	* Get the names of all installed styles
	*
	* @return array Names
	*/
	protected function get_styles()
	{
		$sql = 'SELECT style_name
			FROM ' . STYLES_TABLE;
		$result = $this->db->sql_query($sql);
		$styles = array_column($this->db->sql_fetchrowset($result), 'style_name');
		$this->db->sql_freeresult($result);

		return array_map([\board3\portal\includes\modules_helper::class, 'normalize_style_name'], $styles);
	}

	/**
	* Get the modules that exist on this board and that are allowed in their column
	*
	* @param array $modules Modules of a backup
	*
	* @return array Modules with the same keys
	*/
	protected function get_available($modules)
	{
		$once = [];

		return array_filter($modules, function ($data) use (&$once) {
			$module = $this->portal_helper->get_module($data['module']['module_classname']);

			if (!$module || !($module->get_allowed_columns() & $this->portal_columns->string_to_constant($data['column'])))
			{
				return false;
			}

			// The side columns and the other ones can both contain a module that can only be added once
			$key = $data['module']['module_classname'] . (in_array($data['column'], ['left', 'right']) ? '|side' : '');
			$is_duplicate = isset($once[$key]) && !$module->can_multi_include();
			$once[$key] = true;

			return !$is_duplicate;
		});
	}

	/**
	* Get the names of modules
	*
	* @param array $modules Modules of a backup
	*
	* @return array Names, they are not escaped and might be language keys
	*/
	protected function get_names($modules)
	{
		return array_values(array_map(function ($data) {
			return (string) ($data['module']['module_name'] ?? $data['module']['module_classname']);
		}, $modules));
	}

	/**
	* Get all modules directly from the database
	*
	* @return array Database rows
	*/
	protected function get_rows()
	{
		$sql = 'SELECT *
			FROM ' . PORTAL_MODULES_TABLE . '
			ORDER BY module_column ASC, module_order ASC, module_id ASC';
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	* Get the version of the portal
	*
	* @return string Version
	*/
	protected function get_version()
	{
		return (string) $this->extension_manager->create_extension_metadata_manager('board3/portal')->get_metadata('version');
	}
}
