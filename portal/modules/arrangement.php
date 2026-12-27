<?php
/**
*
* @package Board3 Portal v3.3
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

namespace board3\portal\portal\modules;

use board3\portal\controller\helper;

/**
 * Arrangement of the modules on desktops and on phones and tablets.
 *
 * Desktops use the column and the order of the database rows. Phones and tablets use them as well until something is
 * changed there, the lists of the three mobile columns are stored in the configuration of the portal from then on.
 * module_mobile contains whether a module is hidden on one of the devices.
 */
class arrangement
{
	/** @var string Name of the setting with the lists of the mobile columns */
	const CONFIG_NAME = 'board3_mobile_order';

	/** @var array Columns on phones and tablets, the order is the one of the buttons to the left and right */
	const MOBILE_COLUMNS = ['left', 'page', 'right'];

	/** @var \phpbb\cache\service */
	protected $cache;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \board3\portal\portal\columns */
	protected $portal_columns;

	/** @var array|null Module IDs of the mobile columns, empty if they have not been changed */
	protected $lists;

	/** @var array|null Mobile columns of the modules that are part of the lists */
	protected $columns_by_id;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\service				$cache			phpBB cache
	 * @param \phpbb\db\driver\driver_interface	$db				Database driver
	 * @param \board3\portal\portal\columns		$portal_columns	Portal columns helper
	 */
	public function __construct($cache, $db, $portal_columns)
	{
		$this->cache = $cache;
		$this->db = $db;
		$this->portal_columns = $portal_columns;
	}

	/**
	 * Check whether phones and tablets have their own order of the modules
	 *
	 * @return bool True if they have, false if the one of desktops is used
	 */
	public function has_mobile_order()
	{
		return !empty($this->get_lists());
	}

	/**
	 * Check whether anything is different on phones and tablets
	 *
	 * @param array $rows Database rows of all modules
	 *
	 * @return bool True if there are differences to reset
	 */
	public function is_mobile_changed($rows)
	{
		foreach ($rows as $row)
		{
			if ($this->get_mobile_value($row) !== helper::MOBILE_AUTO)
			{
				return true;
			}
		}

		return $this->has_mobile_order();
	}

	/**
	 * Check whether a module is hidden
	 *
	 * @param array	$row		Database row of the module
	 * @param bool	$is_mobile	True for phones and tablets, false for desktops
	 *
	 * @return bool True if it is hidden
	 */
	public function is_hidden($row, $is_mobile)
	{
		return $is_mobile ? $this->get_mobile_value($row) === helper::MOBILE_HIDDEN : ($row['module_mobile'] ?? helper::MOBILE_AUTO) >= helper::MOBILE_ONLY;
	}

	/**
	 * Get the column of a module on phones and tablets
	 *
	 * @param array $row Database row of the module
	 *
	 * @return string Name of the column, see MOBILE_COLUMNS
	 */
	public function get_mobile_column($row)
	{
		$this->get_lists();

		if (isset($this->columns_by_id[$row['module_id']]))
		{
			return $this->columns_by_id[$row['module_id']];
		}

		// These values are from versions without a separate arrangement
		$columns = [
			helper::MOBILE_PAGE		=> 'page',
			helper::MOBILE_LEFT		=> 'left',
			helper::MOBILE_RIGHT	=> 'right',
		];

		if (isset($columns[$this->get_mobile_value($row)]))
		{
			return $columns[$this->get_mobile_value($row)];
		}

		// There is not enough space for the side columns, the content of the portal stays on the page
		$column = $this->portal_columns->number_to_string($row['module_column']);

		return in_array($column, ['left', 'right']) ? $column : 'page';
	}

	/**
	 * Get the modules in the order of phones and tablets
	 *
	 * @param array $rows Database rows of all modules
	 *
	 * @return array Database rows by the names of the mobile columns
	 */
	public function get_mobile_modules($rows)
	{
		$modules = array_fill_keys(self::MOBILE_COLUMNS, []);
		$positions = array_flip(array_merge([], ...array_values($this->get_lists())));

		// This is the order of the columns on small screens. New modules are not part of the lists yet, they are the last ones
		$desktop_columns = ['top', 'center', 'left', 'right', 'bottom'];
		$sort = [];
		foreach ($rows as $key => $row)
		{
			$sort[$key] = [
				$positions[$row['module_id']] ?? count($positions),
				array_search($this->portal_columns->number_to_string($row['module_column']), $desktop_columns),
				(int) $row['module_order'],
			];
		}
		asort($sort);

		foreach (array_keys($sort) as $key)
		{
			$modules[$this->get_mobile_column($rows[$key])][] = $rows[$key];
		}

		return $modules;
	}

	/**
	 * Get the positions of the modules on phones and tablets
	 *
	 * @param array $rows Database rows of all modules
	 *
	 * @return array Positions by module ID, empty if there is no separate order
	 */
	public function get_mobile_positions($rows)
	{
		if (!$this->has_mobile_order())
		{
			return [];
		}

		$modules = $this->get_mobile_modules($rows);

		return array_flip(array_column(array_merge($modules['page'], $modules['left'], $modules['right']), 'module_id'));
	}

	/**
	 * Move a module on phones and tablets
	 *
	 * @param array		$rows		Database rows of all modules
	 * @param int		$module_id	Module ID
	 * @param string	$column		Name of the new column
	 * @param int		$position	New position in this column, starting with 0
	 *
	 * @return bool True if the module has been moved
	 */
	public function place_mobile($rows, $module_id, $column, $position)
	{
		$lists = $this->get_mobile_ids($rows);

		if (!isset($lists[$column]) || !in_array($module_id, array_merge(...array_values($lists))))
		{
			return false;
		}

		$this->store_lists($this->insert($lists, $module_id, $column, $position));

		return true;
	}

	/**
	 * Move a module on phones and tablets by one step
	 *
	 * @param array		$rows		Database rows of all modules
	 * @param int		$module_id	Module ID
	 * @param string	$direction	up, down, left or right
	 *
	 * @return bool True if the module has been moved
	 */
	public function move_mobile($rows, $module_id, $direction)
	{
		foreach ($this->get_mobile_ids($rows) as $column => $ids)
		{
			$position = array_search($module_id, $ids);

			if ($position === false)
			{
				continue;
			}

			if ($direction === 'up' || $direction === 'down')
			{
				$new_position = $position + (($direction === 'up') ? -1 : 1);

				return isset($ids[$new_position]) && $this->place_mobile($rows, $module_id, $column, $new_position);
			}

			$new_column = self::MOBILE_COLUMNS[array_search($column, self::MOBILE_COLUMNS) + (($direction === 'left') ? -1 : 1)] ?? '';

			return $this->place_mobile($rows, $module_id, $new_column, $position);
		}

		return false;
	}

	/**
	 * Move a module on desktops
	 *
	 * @param array		$rows		Database rows of all modules
	 * @param int		$module_id	Module ID
	 * @param string	$column		Name of the new column, it has to be allowed for this module
	 * @param int		$position	New position in this column, starting with 0
	 *
	 * @return bool True if the module has been moved
	 */
	public function place_desktop($rows, $module_id, $column, $position)
	{
		$lists = [];
		foreach ($rows as $row)
		{
			$lists[$this->portal_columns->number_to_string($row['module_column'])][] = (int) $row['module_id'];
		}

		if (!$this->portal_columns->string_to_number($column) || !in_array($module_id, array_merge([], ...array_values($lists))))
		{
			return false;
		}

		$lists = $this->insert($lists + [$column => []], $module_id, $column, $position);
		$order_sql = '';
		foreach ($lists as $ids)
		{
			foreach ($ids as $key => $id)
			{
				$order_sql .= ' WHEN ' . (int) $id . ' THEN ' . ($key + 1);
			}
		}

		$this->db->sql_transaction('begin');

		$sql = 'UPDATE ' . PORTAL_MODULES_TABLE . '
			SET module_column = ' . (int) $this->portal_columns->string_to_number($column) . '
			WHERE module_id = ' . (int) $module_id;
		$this->db->sql_query($sql);

		$sql = 'UPDATE ' . PORTAL_MODULES_TABLE . '
			SET module_order = CASE module_id' . $order_sql . ' ELSE module_order END';
		$this->db->sql_query($sql);

		$this->db->sql_transaction('commit');
		$this->cache->destroy('sql', PORTAL_MODULES_TABLE);

		return true;
	}

	/**
	 * Show or hide a module
	 *
	 * @param array	$rows		Database rows of all modules
	 * @param int	$module_id	Module ID
	 * @param bool	$is_mobile	True for phones and tablets, false for desktops
	 * @param bool	$is_hidden	True to hide the module
	 *
	 * @return bool True if there is such a module
	 */
	public function set_hidden($rows, $module_id, $is_mobile, $is_hidden)
	{
		foreach ($rows as $row)
		{
			if ($row['module_id'] != $module_id)
			{
				continue;
			}

			$mobile = $this->get_mobile_value($row);
			$desktop_hidden = $is_mobile ? $this->is_hidden($row, false) : $is_hidden;

			if ($is_mobile && $is_hidden !== ($mobile === helper::MOBILE_HIDDEN))
			{
				$mobile = $is_hidden ? helper::MOBILE_HIDDEN : helper::MOBILE_AUTO;
			}

			$sql = 'UPDATE ' . PORTAL_MODULES_TABLE . '
				SET module_mobile = ' . ($mobile + ($desktop_hidden ? helper::MOBILE_ONLY : 0)) . '
				WHERE module_id = ' . (int) $module_id;
			$this->db->sql_query($sql);
			$this->cache->destroy('sql', PORTAL_MODULES_TABLE);

			return true;
		}

		return false;
	}

	/**
	 * Use the arrangement of desktops on phones and tablets again. Modules that are hidden on desktops stay visible there.
	 */
	public function reset_mobile()
	{
		$this->store_lists([]);

		$sql = 'UPDATE ' . PORTAL_MODULES_TABLE . '
			SET module_mobile = CASE WHEN module_mobile >= ' . helper::MOBILE_ONLY . ' THEN ' . helper::MOBILE_ONLY . ' ELSE ' . helper::MOBILE_AUTO . ' END';
		$this->db->sql_query($sql);
		$this->cache->destroy('sql', PORTAL_MODULES_TABLE);
	}

	/**
	 * Get the part of module_mobile that is about phones and tablets
	 *
	 * @param array $row Database row of the module
	 *
	 * @return int One of the MOBILE constants
	 */
	protected function get_mobile_value($row)
	{
		return (int) ($row['module_mobile'] ?? helper::MOBILE_AUTO) % helper::MOBILE_ONLY;
	}

	/**
	 * Get the module IDs of the mobile columns
	 *
	 * @param array $rows Database rows of all modules
	 *
	 * @return array Module IDs by the names of the columns
	 */
	protected function get_mobile_ids($rows)
	{
		return array_map(function ($modules) {
			return array_map('intval', array_column($modules, 'module_id'));
		}, $this->get_mobile_modules($rows));
	}

	/**
	 * Put a module at another position
	 *
	 * @param array		$lists		Module IDs by the names of the columns
	 * @param int		$module_id	Module ID
	 * @param string	$column		Name of the new column
	 * @param int		$position	New position in this column
	 *
	 * @return array Changed lists
	 */
	protected function insert($lists, $module_id, $column, $position)
	{
		foreach ($lists as $name => $ids)
		{
			$lists[$name] = array_values(array_diff($ids, [(int) $module_id]));
		}

		array_splice($lists[$column], max(0, (int) $position), 0, [(int) $module_id]);

		return $lists;
	}

	/**
	 * Get the order on phones and tablets for a backup
	 *
	 * @return array Module IDs by the names of the columns, empty if they do not have their own order
	 */
	public function get_order()
	{
		return $this->get_lists();
	}

	/**
	 * Restore the order on phones and tablets
	 *
	 * @param mixed $lists Module IDs of the backup by the names of the columns
	 * @param array $ids   Current module IDs with the ones of the backup as keys
	 */
	public function set_order($lists, $ids)
	{
		$order = [];

		foreach (is_array($lists) && $lists ? self::MOBILE_COLUMNS : [] as $column)
		{
			$order[$column] = [];

			foreach ((array) ($lists[$column] ?? []) as $module_id)
			{
				if (is_int($module_id) && isset($ids[$module_id]))
				{
					$order[$column][] = $ids[$module_id];
				}
			}
		}

		$this->store_lists($order);
	}

	/**
	 * Load the lists of the mobile columns
	 *
	 * @return array Module IDs by the names of the columns, empty if phones and tablets do not have their own order
	 */
	protected function get_lists()
	{
		if ($this->lists === null)
		{
			$portal_config = obtain_portal_config();
			$stored = json_decode($portal_config[self::CONFIG_NAME] ?? '', true);
			$this->lists = $this->columns_by_id = [];

			foreach (is_array($stored) ? self::MOBILE_COLUMNS : [] as $column)
			{
				$this->lists[$column] = array_map('intval', (array) ($stored[$column] ?? []));
				$this->columns_by_id += array_fill_keys($this->lists[$column], $column);
			}
		}

		return $this->lists;
	}

	/**
	 * Store the lists of the mobile columns
	 *
	 * @param array $lists Module IDs by the names of the columns
	 */
	protected function store_lists($lists)
	{
		obtain_portal_config();
		set_portal_config(self::CONFIG_NAME, $lists ? json_encode($lists) : '');
		$this->lists = $this->columns_by_id = null;
	}
}
