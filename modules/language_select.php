<?php
/**
*
* @package Board3 Portal v3.3
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

namespace board3\portal\modules;

/**
* @package Language selection
*/
class language_select extends module_base
{
	/** @var int Time in seconds for which the results of queries are cached */
	const CACHE_TIME = 600;

	/**
	* Allowed columns: Just sum up your options (Exp: left + right = 10)
	* top		1
	* left		2
	* center	4
	* right		8
	* bottom	16
	*/
	public $columns = 10;

	/**
	* Default modulename
	*/
	public $name = 'PORTAL_LANGUAGE_SELECT';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_style.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-language';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_language_select_module';

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \board3\portal\includes\modules_helper */
	protected $modules_helper;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	* Constructor
	*
	* @param \phpbb\db\driver\driver_interface $db Database driver
	* @param \board3\portal\includes\modules_helper $modules_helper Portal modules helper
	* @param \phpbb\template\template $template phpBB template
	* @param \phpbb\user $user phpBB user object
	*/
	public function __construct($db, $modules_helper, $template, $user)
	{
		$this->db = $db;
		$this->modules_helper = $modules_helper;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		if ($this->user->data['is_bot'])
		{
			return '';
		}

		$sql = 'SELECT lang_iso, lang_local_name
			FROM ' . LANG_TABLE . '
			ORDER BY lang_local_name ASC';
		$result = $this->db->sql_query($sql, self::CACHE_TIME);
		$languages = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		if (sizeof($languages) < 2)
		{
			return '';
		}

		foreach ($languages as $language)
		{
			$this->template->assign_block_vars('portal_language_select', [
				'ISO'			=> $language['lang_iso'],
				'NAME'			=> $language['lang_local_name'],
				'S_SELECTED'	=> $language['lang_iso'] === $this->user->lang_name,
			]);
		}

		$this->template->assign_vars([
			'U_PORTAL_LANGUAGE_SELECT'		=> $this->modules_helper->route('board3_portal_controller'),
			// Registered users save the language in their profile
			'PORTAL_LANGUAGE_SELECT_HASH'	=> ($this->user->data['is_registered']) ? generate_link_hash('board3_portal_language') : '',
		]);

		return 'language_select_side.html';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'PORTAL_LANGUAGE_SELECT',
			'vars'	=> [
			],
		];
	}
}
