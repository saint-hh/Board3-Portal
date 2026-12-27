<?php
/**
*
* @package Board3 Portal v3.3
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

namespace board3\portal\portal;

/**
* Search fields for the whole board or for single forums
*/
class forum_search
{
	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \board3\portal\includes\modules_helper */
	protected $modules_helper;

	/** @var string */
	protected $phpbb_root_path;

	/** @var string */
	protected $php_ext;

	/**
	* Constructor
	*
	* @param \phpbb\auth\auth						$auth				Auth object
	* @param \phpbb\config\config					$config				phpBB config
	* @param \phpbb\db\driver\driver_interface		$db					Database driver
	* @param \board3\portal\includes\modules_helper	$modules_helper		Portal modules helper
	* @param string									$phpbb_root_path	phpBB root path
	* @param string									$php_ext			PHP file extension
	*/
	public function __construct($auth, $config, $db, $modules_helper, $phpbb_root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->modules_helper = $modules_helper;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->php_ext = $php_ext;
	}

	/**
	* Check whether the user is allowed to use the search, same conditions as in the header of phpBB
	*
	* @return bool True if the user is allowed to search
	*/
	public function is_available()
	{
		return $this->config['load_search'] && $this->auth->acl_get('u_search') && $this->auth->acl_getf_global('f_search');
	}

	/**
	* Get the forums of a list that the user is allowed to search
	*
	* @param array $forum_ids Forum IDs
	*
	* @return array Forum IDs
	*/
	public function get_searchable_forums($forum_ids)
	{
		return array_values(array_filter(
			array_intersect(array_map('intval', $forum_ids), $this->modules_helper->get_readable_forums()),
			function ($forum_id) {
				return $this->auth->acl_get('f_search', $forum_id);
			}
		));
	}

	/**
	* Get the template variables of a search field
	*
	* @param array	$forum_ids			Only search in these forums, empty for the whole board
	* @param bool	$search_subforums	Whether subforums are searched as well
	*
	* @return array Template variables, empty if the user is not allowed to search
	*/
	public function get_vars($forum_ids = [], $search_subforums = true)
	{
		if (!$this->is_available())
		{
			return [];
		}

		$fields = [];
		if (!empty($forum_ids))
		{
			$forum_ids = $this->get_searchable_forums($forum_ids);

			// The search of phpBB would use all forums if there is no forum left
			if (empty($forum_ids))
			{
				return [];
			}

			$fields = ['fid' => $forum_ids, 'sc' => (int) $search_subforums];
		}

		// Forms that use GET drop the parameters of the address, visitors without cookies would lose their session
		$url = append_sid("{$this->phpbb_root_path}search.{$this->php_ext}", false, false);
		$query = (string) parse_url($url, PHP_URL_QUERY);
		if ($query !== '')
		{
			parse_str($query, $parameters);
			$fields += $parameters;
		}

		return [
			'S_HIDDEN_FIELDS'	=> build_hidden_fields($fields),
			'U_SEARCH'			=> explode('?', $url, 2)[0],
		];
	}

	/**
	* Get the names of forums and the links to them, forums the user is not allowed to see are left out
	*
	* @param array $forum_ids Forum IDs
	*
	* @return array Template variables with the forum IDs as keys, in the order of the board
	*/
	public function get_forums($forum_ids)
	{
		$forum_ids = array_filter(array_unique(array_map('intval', $forum_ids)), function ($forum_id) {
			return $this->auth->acl_get('f_list', $forum_id);
		});

		if (empty($forum_ids))
		{
			return [];
		}

		$forums = [];
		$sql = 'SELECT forum_id, forum_name
			FROM ' . FORUMS_TABLE . '
			WHERE ' . $this->db->sql_in_set('forum_id', $forum_ids) . '
			ORDER BY left_id ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$forums[(int) $row['forum_id']] = [
				'NAME'		=> $row['forum_name'],
				'U_FORUM'	=> append_sid("{$this->phpbb_root_path}viewforum.{$this->php_ext}", 'f=' . (int) $row['forum_id']),
			];
		}
		$this->db->sql_freeresult($result);

		return $forums;
	}
}
