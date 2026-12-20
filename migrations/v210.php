<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\migrations;

class v210 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\board3\portal\migrations\v210_rc3'];
	}

	public function update_data()
	{
		return [
			['config.update', ['board3_portal_version', '2.1.0']],
			['config.remove', ['board3_version_check']],
			['custom', [[$this, 'add_donation_setting']]],
			['custom', [[$this, 'convert_serialize_to_json']]],
			['custom', [[$this, 'add_module_permissions']]],
		];
	}

	/**
	 * Adds default currency setting to already installed donation modules
	 */
	public function add_donation_setting()
	{
		$sql = 'SELECT module_id
			FROM ' . $this->table_prefix . "portal_modules
			WHERE module_classname = '\\\board3\\\portal\\\modules\\\donation'";
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$this->config->set('board3_pay_default_' . $row['module_id'], 'EUR');
		}
		$this->db->sql_freeresult($result);
	}

	public function convert_serialize_to_json()
	{
		if (!function_exists('obtain_portal_config'))
		{
			include ($this->phpbb_root_path . 'ext/board3/portal/includes/functions.' . $this->php_ext);
			define('PORTAL_CONFIG_TABLE', $this->table_prefix . 'portal_config');
		}

		// Make sure not to use outdated data, e.g. from a previous installation
		global $cache;
		$cache->destroy('portal_config');
		$portal_config = obtain_portal_config();

		$sql = 'SELECT module_id, module_classname
			FROM ' . $this->table_prefix . 'portal_modules
			WHERE ' . $this->db->sql_in_set('module_classname', [
				'\board3\portal\modules\calendar',
				'\board3\portal\modules\links',
				'\board3\portal\modules\main_menu',
			]);
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			switch ($row['module_classname'])
			{
				case '\board3\portal\modules\calendar':
					$setting = 'board3_calendar_events_' . $row['module_id'];
				break;
				case '\board3\portal\modules\links':
					$setting = 'board3_links_array_' . $row['module_id'];
				break;
				case '\board3\portal\modules\main_menu':
					$setting = 'board3_menu_array_' . $row['module_id'];
				break;
				default:
					// nothing
			}

			// Do not try to unserialize empty data
			if (empty($setting) || empty($portal_config[$setting]))
			{
				continue;
			}

			// Save json encoded setting
			set_portal_config($setting, json_encode($this->parse_serialized_settings($portal_config[$setting])));
		}
		$this->db->sql_freeresult($result);
	}

	/**
	 * Add correct module permissions to ACP modules
	 */
	public function add_module_permissions()
	{
		$sql = 'UPDATE ' . $this->table_prefix . "modules
			SET module_auth = 'ext_board3/portal && acl_a_manage_portal'
			WHERE module_basename = '\\\\board3\\\\portal\\\\acp\\\\portal_module'
				AND module_auth = 'acl_a_manage_portal'";
		$this->db->sql_query($sql);
	}

	/**
	 * Convert a serialized settings array to a PHP array
	 *
	 * Only arrays and scalar values are supported. Objects are rejected, i.e.
	 * the stored data is never able to instantiate any class.
	 *
	 * @param string $serial_str Serialized string
	 *
	 * @return array Settings array, empty array if data is invalid
	 */
	private function parse_serialized_settings($serial_str)
	{
		$serial_str = trim($serial_str, " \f\n\r\t\v\x00");
		$offset = 0;

		try
		{
			$result = $this->parse_serialized_value($serial_str, $offset);
		}
		catch (\UnexpectedValueException $e)
		{
			return [];
		}

		return (is_array($result) && $offset === strlen($serial_str)) ? $result : [];
	}

	/**
	 * Parse the serialized value at the specified offset
	 *
	 * @param string $data Serialized string
	 * @param int $offset Current offset, will be moved behind the parsed value
	 *
	 * @return array|bool|float|int|string|null Parsed value
	 * @throws \UnexpectedValueException If data is invalid or contains unsupported types
	 */
	private function parse_serialized_value($data, &$offset)
	{
		if (!preg_match('/\G(?:N;|b:([01]);|i:([+-]?\d+);|d:([^;]+);|s:(\d+):"|a:(\d+):\{)/', $data, $match, PREG_UNMATCHED_AS_NULL, $offset))
		{
			throw new \UnexpectedValueException('Unsupported serialized data');
		}
		$offset += strlen($match[0]);

		if (isset($match[1]))
		{
			return $match[1] === '1';
		}
		else if (isset($match[2]))
		{
			return (int) $match[2];
		}
		else if (isset($match[3]))
		{
			return (float) $match[3];
		}
		else if (isset($match[4]))
		{
			// The stored length might be incorrect for multibyte strings, look for the end of the string then
			$end = $offset + (int) $match[4];
			if (substr($data, $end, 2) !== '";')
			{
				$end = strpos($data, '";', $offset);
				if ($end === false)
				{
					throw new \UnexpectedValueException('Unterminated string');
				}
			}
			$string = substr($data, $offset, $end - $offset);
			$offset = $end + 2;

			return $string;
		}
		else if (isset($match[5]))
		{
			$array = [];
			for ($i = 0; $i < (int) $match[5]; $i++)
			{
				$key = $this->parse_serialized_value($data, $offset);
				if (!is_int($key) && !is_string($key))
				{
					throw new \UnexpectedValueException('Invalid array key');
				}
				$array[$key] = $this->parse_serialized_value($data, $offset);
			}

			if (substr($data, $offset, 1) !== '}')
			{
				throw new \UnexpectedValueException('Unterminated array');
			}
			$offset++;

			return $array;
		}

		return null;
	}
}
