<?php
/**
*
* @package Board3 Portal v3.3
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

namespace board3\portal\portal\modules;

use board3\portal\portal\placeholders;

/**
* Export and import of single modules
*/
class transfer
{
	/** @var string Type of the file */
	const TYPE = 'board3-portal-module';

	/** @var int Version of the file format */
	const FORMAT = 1;

	/** @var int Maximum size of a file in bytes */
	const MAX_FILESIZE = 1048576;

	/** @var int Maximum length of config values and names */
	const MAX_LENGTH = 255;

	/** @var string Stands for the ID of the module in the names of the settings */
	const ID = '{id}';

	/** @var array Columns of the modules table that are transferred with the maximum value of numbers */
	const COLUMNS = [
		'module_image_width'	=> 999,
		'module_image_height'	=> 999,
		'module_fa_size'		=> 999,
		'module_hide_title'		=> 1,
	];

	/** @var array Settings with IDs that are only valid on the same board */
	const LOCAL_SELECTIONS = ['generate_group_select', 'generate_icon_select', 'generate_user_input'];

	/** @var string Settings with a selection of forums */
	const FORUM_SELECTION = 'generate_forum_select';

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \board3\portal\includes\helper */
	protected $portal_helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var array|null Names of all forums, only loaded for files of other boards */
	protected $forum_names;

	/**
	* Constructor
	*
	* @param \phpbb\config\config				$config			phpBB config
	* @param \phpbb\db\driver\driver_interface	$db				Database driver
	* @param \board3\portal\includes\helper		$portal_helper	Portal helper
	* @param \phpbb\language\language			$language		Language
	*/
	public function __construct($config, $db, $portal_helper, $language)
	{
		$this->config = $config;
		$this->db = $db;
		$this->portal_helper = $portal_helper;
		$this->language = $language;
	}

	/**
	* Get the content of the file for a module
	*
	* @param array $row Database row of the module
	*
	* @return array Data of the module
	*/
	public function export($row)
	{
		$forum_ids = [];
		$module = $this->get_module_data($row, $forum_ids);

		return $this->get_header(self::TYPE, self::FORMAT) + $module + ['forums' => $this->get_forum_names($forum_ids)];
	}

	/**
	* Get the entries that all files start with
	*
	* @param string	$type	Type of the file
	* @param int	$format	Version of the file format
	*
	* @return array First entries of the file
	*/
	public function get_header($type, $format)
	{
		return [
			'type'		=> $type,
			'format'	=> $format,
			'board'		=> $this->get_board_id(),
		];
	}

	/**
	* Get the columns and the settings of a module
	*
	* @param array	$row		Database row of the module
	* @param array	$forum_ids	Is extended by the IDs of the forums the settings contain
	*
	* @return array Data of the module
	*/
	public function get_module_data($row, &$forum_ids)
	{
		$module_id = (int) $row['module_id'];
		$settings = $this->get_settings($module_id);

		foreach ($this->get_setting_types($row['module_classname'], $module_id) as $name => $type)
		{
			if ($type === self::FORUM_SELECTION && !empty($settings['config'][$name]))
			{
				$forum_ids = array_merge($forum_ids, explode(',', $settings['config'][$name]));
			}
		}

		$callback = function ($forum_id) use (&$forum_ids) {
			$forum_ids[] = $forum_id;
			return $forum_id;
		};
		foreach ($settings['texts'] as $text)
		{
			placeholders::replace_forum_ids($text, $callback);
		}

		return [
			'module'	=> [
				'module_classname'	=> $row['module_classname'],
				'module_name'		=> htmlspecialchars_decode($row['module_name'], ENT_COMPAT),
				'module_image_src'	=> $row['module_image_src'],
				'module_fa_icon'	=> $row['module_fa_icon'],
				'module_group_ids'	=> $row['module_group_ids'],
				'module_group_mode'	=> (int) $row['module_group_mode'],
			] + array_map('intval', array_intersect_key($row, self::COLUMNS)),
			'config'	=> $settings['config'],
			'texts'		=> $settings['texts'],
		];
	}

	/**
	* Read the content of a file
	*
	* @param string $content Content of the file
	*
	* @return array|null Data of the module, null if the file is not valid
	*/
	public function parse($content)
	{
		$data = $this->decode($content, self::TYPE, self::FORMAT);

		return $data ? $this->clean_module($data) : null;
	}

	/**
	* Decode the content of a file
	*
	* @param string	$content	Content of the file
	* @param string	$type		Expected type of the file
	* @param int	$format		Supported version of the file format
	*
	* @return array|null Content, null if the file has another type
	*/
	public function decode($content, $type, $format)
	{
		$data = json_decode($content, true, 8);

		return (is_array($data) && ($data['type'] ?? '') === $type && ($data['format'] ?? 0) === $format) ? $data : null;
	}

	/**
	* Remove everything from the data of a module that can not be used
	*
	* @param mixed $data Data of the module
	*
	* @return array|null Data of the module, null if it is not valid
	*/
	public function clean_module($data)
	{
		if (!is_array($data) || !is_array($data['module'] ?? null) || !is_string($data['module']['module_classname'] ?? null))
		{
			return null;
		}

		foreach (['module', 'config', 'texts', 'forums'] as $key)
		{
			$data[$key] = array_filter((array) ($data[$key] ?? []), 'is_scalar');
		}

		return $data;
	}

	/**
	* Get the columns of the modules table for a new module
	*
	* @param array $data Data of the module
	*
	* @return array Values for the database. The module is disabled, the administrator should check it first
	*/
	public function get_columns($data)
	{
		$module = $data['module'];
		$is_same_board = $this->is_same_board($data);
		$columns = [
			'module_status'		=> 0,
			'module_name'		=> $this->limit(utf8_htmlspecialchars((string) ($module['module_name'] ?? ''))),
			'module_image_src'	=> $this->limit(utf8_htmlspecialchars(utf8_basename((string) ($module['module_image_src'] ?? '')))),
			'module_fa_icon'	=> \board3\portal\includes\modules_helper::validate_icon((string) ($module['module_fa_icon'] ?? '')),
			'module_group_mode'	=> \board3\portal\controller\helper::GROUP_MODE_ANY,
			'module_group_ids'	=> '',
		];

		foreach (self::COLUMNS as $column => $maximum)
		{
			if (isset($module[$column]))
			{
				$columns[$column] = max(0, min($maximum, (int) $module[$column]));
			}
		}

		if ($is_same_board)
		{
			$columns['module_group_ids'] = implode(',', array_filter(array_map('intval', explode(',', (string) ($module['module_group_ids'] ?? '')))));
			$columns['module_group_mode'] = max(\board3\portal\controller\helper::GROUP_MODE_DEFAULT, min(\board3\portal\controller\helper::GROUP_MODE_EXCLUDE, (int) ($module['module_group_mode'] ?? 0)));
		}

		return array_filter($columns, function ($value, $column) {
			// Keep the default of the module
			return $column !== 'module_name' || $value !== '';
		}, ARRAY_FILTER_USE_BOTH);
	}

	/**
	* Store the settings of a module that has just been installed.
	* Only settings that the module has created are changed.
	*
	* @param array	$data		Data of the module
	* @param int	$module_id	Module ID
	*
	* @return array Language keys of what the administrator has to check
	*/
	public function import($data, $module_id)
	{
		$is_same_board = $this->is_same_board($data);
		$existing = $this->get_settings($module_id);
		$types = $this->get_setting_types($data['module']['module_classname'], $module_id);
		$forums = $is_same_board ? null : $this->map_forums($data['forums']);
		$notices = [];

		if (!$is_same_board && !empty($data['module']['module_group_ids']))
		{
			$notices['PORTAL_IMPORT_GROUPS'] = true;
		}

		foreach (array_intersect_key($data['config'], $existing['config'] + $types) as $name => $value)
		{
			$type = $types[$name] ?? '';
			// Values of the settings are always stored with escaped special characters
			$value = utf8_htmlspecialchars(htmlspecialchars_decode((string) $value, ENT_COMPAT));

			// The custom block has its own setting for the permissions
			if (!$is_same_board && $value !== '' && (in_array($type, self::LOCAL_SELECTIONS) || substr($name, -strlen('_permission')) === '_permission'))
			{
				$notices['PORTAL_IMPORT_SELECTIONS'] = true;
				continue;
			}

			if ($type === self::FORUM_SELECTION)
			{
				$selected = array_filter(array_map('intval', explode(',', $value)));
				$mapped = ($forums === null) ? $selected : array_values(array_intersect_key($forums, array_flip($selected)));
				$notices += (count($mapped) < count($selected)) ? ['PORTAL_IMPORT_FORUMS' => true] : [];
				$value = implode(',', $mapped);
			}

			if (utf8_strlen($value) <= self::MAX_LENGTH)
			{
				$this->config->set(str_replace(self::ID, (string) $module_id, $name), $value);
			}
		}

		foreach (array_intersect_key($data['texts'], $existing['texts']) as $name => $text)
		{
			// Links have their own permissions, the default groups have the same IDs on all boards
			$notices += (!$is_same_board && preg_match('#"permission":"[^"]#', (string) $text)) ? ['PORTAL_IMPORT_GROUPS' => true] : [];

			$text = placeholders::replace_forum_ids((string) $text, function ($forum_id) use ($forums, &$notices) {
				if ($forums !== null && !isset($forums[$forum_id]))
				{
					$notices['PORTAL_IMPORT_FORUMS'] = true;
				}
				return $forums[$forum_id] ?? $forum_id;
			});
			set_portal_config(str_replace(self::ID, (string) $module_id, $name), $text);
		}

		return array_keys($notices);
	}

	/**
	* Get all settings of a module
	*
	* @param int $module_id Module ID
	*
	* @return array Values of the config and the longer texts, their names contain ID instead of the module ID
	*/
	protected function get_settings($module_id)
	{
		$settings = ['config' => [], 'texts' => []];

		foreach (['config' => $this->config, 'texts' => obtain_portal_config()] as $key => $entries)
		{
			foreach ($entries as $name => $value)
			{
				// e.g. board3_news_length_13 or board3_custom_13_code
				if (preg_match('#^(board3_[a-z0-9_]+_)' . (int) $module_id . '((?:_[a-z_]+)?)$#', $name, $match))
				{
					$settings[$key][$match[1] . self::ID . $match[2]] = (string) $value;
				}
			}
		}

		return $settings;
	}

	/**
	* Get the kind of selection of all settings of a module
	*
	* @param string	$classname	Class of the module
	* @param int	$module_id	Module ID
	*
	* @return array Names of the settings and the functions that create the selection
	*/
	protected function get_setting_types($classname, $module_id)
	{
		$types = [];
		$module = $this->portal_helper->get_module($classname);
		$settings = $module ? $module->get_template_acp($module_id) : [];

		foreach ($settings['vars'] ?? [] as $name => $options)
		{
			if (is_array($options))
			{
				$method = $options['method'] ?? '';
				$types[preg_replace('#_' . (int) $module_id . '(?=_|$)#', '_' . self::ID, $name)] = is_array($method) ? end($method) : $method;
			}
		}

		return $types;
	}

	/**
	* Get the names of forums
	*
	* @param array $forum_ids Forum IDs
	*
	* @return array Names with the forum IDs as keys
	*/
	public function get_forum_names($forum_ids)
	{
		$forum_ids = array_filter(array_unique(array_map('intval', $forum_ids)));

		return $forum_ids ? $this->fetch_forums('WHERE ' . $this->db->sql_in_set('forum_id', $forum_ids)) : [];
	}

	/**
	* Find the forums of another board by their names
	*
	* @param array $names Names with the IDs of the other board as keys
	*
	* @return array IDs of this board with the IDs of the other board as keys
	*/
	protected function map_forums($names)
	{
		$forums = [];

		if ($names && $this->forum_names === null)
		{
			$this->forum_names = $this->fetch_forums();
		}

		foreach ($names as $forum_id => $name)
		{
			$matches = array_keys($this->forum_names, (string) $name, true);

			// Several forums can have the same name, only the ID is able to tell which one is right then
			if (count($matches) === 1 || in_array($forum_id, $matches))
			{
				$forums[$forum_id] = (count($matches) === 1) ? $matches[0] : $forum_id;
			}
		}

		return $forums;
	}

	/**
	* Fetch the names of forums from the database
	*
	* @param string $sql_where Condition
	*
	* @return array Names with the forum IDs as keys
	*/
	protected function fetch_forums($sql_where = '')
	{
		$forums = [];
		$sql = 'SELECT forum_id, forum_name
			FROM ' . FORUMS_TABLE . "
			$sql_where";
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$forums[(int) $row['forum_id']] = $row['forum_name'];
		}
		$this->db->sql_freeresult($result);

		return $forums;
	}

	/**
	* Check whether a file has been created on this board
	*
	* @param array $data Data of the module
	*
	* @return bool True if the IDs of the file are valid here
	*/
	public function is_same_board($data)
	{
		return hash_equals($this->get_board_id(), (string) ($data['board'] ?? ''));
	}

	/**
	* Get a value that is different on each board
	*
	* @return string Hash
	*/
	protected function get_board_id()
	{
		return hash('sha256', implode('|', [$this->config['server_name'], $this->config['script_path'], $this->config['board_startdate'], $this->config['cookie_name']]));
	}

	/**
	* Limit a value to the size of the database column
	*
	* @param string $value Value
	*
	* @return string Value, empty if it is too long
	*/
	protected function limit($value)
	{
		return (utf8_strlen($value) <= self::MAX_LENGTH) ? $value : '';
	}
}
