<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\modules;

/**
* @package Search
*/
class search extends module_base
{
	/** @var string Language of Wikipedia if there is none for the language of the user */
	const WIKIPEDIA_LANGUAGE = 'en';

	/**
	* Allowed columns: Just sum up your options (Exp: left + right = 10)
	* top		1
	* left		2
	* center	4
	* right		8
	* bottom	16
	*/
	public $columns = 31;

	/**
	* Default modulename
	*/
	public $name = 'PORTAL_SEARCH';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_search.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-search';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_search_module';

	/**
	* custom acp template
	* file must be in "adm/style/portal/"
	*/
	public $custom_acp_tpl = '';

	/** @inheritdoc */
	protected $multiple_includes = true;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \board3\portal\portal\forum_search */
	protected $forum_search;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	* Construct a search object
	*
	* @param \phpbb\config\config $config phpBB config
	* @param \board3\portal\portal\forum_search $forum_search Search fields
	* @param \phpbb\template\template $template phpBB template
	* @param \phpbb\user $user phpBB user
	*/
	public function __construct($config, $forum_search, $template, $user)
	{
		$this->config = $config;
		$this->forum_search = $forum_search;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_center($module_id)
	{
		return $this->parse_template($module_id, 'center');
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		return $this->parse_template($module_id, 'side');
	}

	/**
	* Assign the search field to the template
	*
	* @param int	$module_id	Module ID
	* @param string	$type		Module type: center or side
	*
	* @return string|null Template file, null if there is nothing the user is allowed to search
	*/
	protected function parse_template($module_id, $type)
	{
		// Boards that have been updated do not have these settings, empty values are the behaviour of previous versions
		$forums = (string) $this->config['board3_search_forums_' . $module_id];
		$forum_ids = ($forums !== '') ? explode(',', $forums) : [];
		$has_engines = !$forum_ids && !$this->config['board3_search_hide_engines_' . $module_id];
		$search = $this->forum_search->get_vars($forum_ids, (bool) $this->config['board3_search_subforums_' . $module_id]);

		if (!$search && !$has_engines)
		{
			return null;
		}

		$this->template->assign_block_vars('portal_search', $search + [
			'MODULE_ID'		=> $module_id,
			'PLACEHOLDER'	=> $this->config['board3_search_placeholder_' . $module_id],
			'TEXT'			=> nl2br($this->config['board3_search_text_' . $module_id], false),
			'ENGINES'		=> $has_engines ? $this->get_engines() : [],
			'S_AUTHOR'		=> $search && !$forum_ids,
			'S_AVAILABLE'	=> (bool) $search,
			'S_FORUMS'		=> (bool) $forum_ids,
		]);

		if ($forum_ids && $this->config['board3_search_link_' . $module_id])
		{
			$this->template->assign_block_vars_array('portal_search.forum', array_values($this->forum_search->get_forums($this->forum_search->get_searchable_forums($forum_ids))));
		}

		return 'search_' . $type . '.html';
	}

	/**
	* Get the external search engines
	*
	* @return array Template variables, the search term is appended to the address
	*/
	protected function get_engines()
	{
		$language = preg_match('#^[a-z]{2,3}(?=_|$)#', (string) $this->user->lang_name, $match) ? $match[0] : self::WIKIPEDIA_LANGUAGE;

		return [
			['NAME' => 'PORTAL_WIKIPEDIA',	'U_ENGINE' => 'https://' . $language . '.wikipedia.org/w/index.php?search='],
			['NAME' => 'PORTAL_GOOGLE',		'U_ENGINE' => 'https://www.google.com/search?q='],
			['NAME' => 'PORTAL_YAHOO',		'U_ENGINE' => 'https://search.yahoo.com/search?p='],
			['NAME' => 'PORTAL_BING',		'U_ENGINE' => 'https://www.bing.com/search?q='],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_SEARCH',
			'vars'	=> [
				'legend1'	=> 'ACP_PORTAL_SEARCH',
				'board3_search_forums_' . $module_id		=> ['lang' => 'PORTAL_SEARCH_FORUMS',		'validate' => 'string',			'type' => 'custom',			'explain' => true, 'method' => ['board3.portal.modules_helper', 'generate_forum_select'], 'submit' => ['board3.portal.modules_helper', 'store_selected_forums']],
				'board3_search_subforums_' . $module_id	=> ['lang' => 'PORTAL_SEARCH_SUBFORUMS',	'validate' => 'bool',			'type' => 'radio:yes_no',	'explain' => true],
				'board3_search_link_' . $module_id			=> ['lang' => 'PORTAL_SEARCH_LINK',			'validate' => 'bool',			'type' => 'radio:yes_no',	'explain' => true],
				'board3_search_placeholder_' . $module_id	=> ['lang' => 'PORTAL_SEARCH_PLACEHOLDER',	'validate' => 'string:0:255',	'type' => 'text:40:100',	'explain' => true],
				'board3_search_text_' . $module_id			=> ['lang' => 'PORTAL_SEARCH_TEXT',			'validate' => 'string:0:255',	'type' => 'textarea:3:40',	'explain' => true],
				'board3_search_hide_engines_' . $module_id	=> ['lang' => 'PORTAL_SEARCH_HIDE_ENGINES',	'validate' => 'bool',			'type' => 'radio:yes_no',	'explain' => true],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_search_forums_' . $module_id, '');
		$this->config->set('board3_search_subforums_' . $module_id, 1);
		$this->config->set('board3_search_link_' . $module_id, 0);
		$this->config->set('board3_search_placeholder_' . $module_id, '');
		$this->config->set('board3_search_text_' . $module_id, '');
		$this->config->set('board3_search_hide_engines_' . $module_id, 0);
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_search_forums_' . $module_id,
			'board3_search_subforums_' . $module_id,
			'board3_search_link_' . $module_id,
			'board3_search_placeholder_' . $module_id,
			'board3_search_text_' . $module_id,
			'board3_search_hide_engines_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}
}
