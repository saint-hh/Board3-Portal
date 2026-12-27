<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal;

class ext extends \phpbb\extension\base
{
	/**
	* Check whether the extension can be enabled.
	* Provides meaningful(s) error message(s) and the back-link on failure.
	* CLI and 3.2/3.3 compatible.
	*
	* @return bool|array
	*/
	public function is_enableable()
	{
		$phpbb_min_ver		= '3.3.8';
		$phpbb_below_ver	= '3.4.0-dev';
		$php_min_ver		= '8.0.0';
		$php_below_ver		= '8.7.0-dev';

		if (phpbb_version_compare(PHPBB_VERSION, '3.2.0-dev', '<'))
		{
			$lang = $this->container->get('user');
			$lang->add_lang_ext('board3/portal', 'b3p_enable_error');
		}
		else
		{
			$lang = $this->container->get('language');
			$lang->add_lang('b3p_enable_error', 'board3/portal');
		}
		$error_message	= array($lang->lang('B3P_EXTENSION_NOT_ENABLEABLE', $lang->lang('BOARD3_PORTAL')));

		if ((phpbb_version_compare(PHPBB_VERSION, $phpbb_min_ver, '<') || phpbb_version_compare(PHPBB_VERSION, $phpbb_below_ver, '>=')))
		{
			$error_message[] = $lang->lang('B3P_MSG_PHPBB_WRONG_VERSION', $phpbb_min_ver, $phpbb_below_ver);
		}

		if ((phpbb_version_compare(PHP_VERSION, $php_min_ver, '<') || phpbb_version_compare(PHP_VERSION, $php_below_ver, '>=')))
		{
			$error_message[] = $lang->lang('B3P_MSG_PHP_WRONG_VERSION', $php_min_ver, $php_below_ver);
		}

		if (phpbb_version_compare(PHPBB_VERSION, '3.3.0-dev', '<') && count($error_message) > 1)
		{
			$error_message = implode('<br>', $error_message);
			trigger_error($error_message . $this->get_adm_back_link(), E_USER_WARNING);
		}

		return (count($error_message) > 1) ? $error_message : true;
	}

	/**
	* Enable the extension, this repairs the database of boards with a previous beta
	*
	* @param mixed $old_state State of the previous step
	*
	* @return mixed State of this step
	*/
	public function enable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->repair_users_table();
		}

		return parent::enable_step($old_state);
	}

	/**
	* The betas 3.3.0-b10 to 3.3.0-b16 have added a column without a default value to the users table.
	* MySQL and MariaDB refuse to add new users because of this, so nobody was able to register.
	*/
	private function repair_users_table()
	{
		$db = $this->container->get('dbal.conn');

		if (!in_array($db->get_sql_layer(), ['mysqli', 'mysql_41', 'mysql4'], true))
		{
			return;
		}

		$users_table = $this->container->getParameter('tables.users');

		$sql = 'SHOW COLUMNS FROM ' . $users_table . "
			LIKE 'user_b3p_feed_hide'";
		$result = $db->sql_query($sql);
		$column = $db->sql_fetchrow($result);
		$db->sql_freeresult($result);

		if ($column && $column['Null'] === 'NO')
		{
			$this->container->get('dbal.tools')->sql_column_change($users_table, 'user_b3p_feed_hide', ['TEXT', null]);
		}
	}

	/**
	* Delete the data of the extension, this includes the backup that is kept after restoring the portal
	*
	* @param mixed $old_state State of the previous step
	*
	* @return mixed State of this step
	*/
	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			$this->container->get('config_text')->delete('board3_portal_backup');
		}

		return parent::purge_step($old_state);
	}

	private function get_adm_back_link()
	{
		return adm_back_link(append_sid('index.' . $this->container->getParameter('core.php_ext'), 'i=acp_extensions&amp;mode=main'));
	}
}
