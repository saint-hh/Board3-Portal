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
* @package Clock
*/
class clock extends module_base
{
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
	public $name = 'CLOCK';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_clock.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-clock-o';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_clock_module';

	/** @var bool Can include this module multiple times */
	protected $multiple_includes = true;

	/** @var array Available clocks, the first one is the default */
	protected $clocks = ['rings', 'digital', 'analog', 'numerals', 'station', 'night', 'flip', 'segment', 'binary'];

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor for clock module
	 *
	 * @param \phpbb\config\config $config phpBB config
	 * @param \phpbb\template\template $template phpBB template
	 * @param \phpbb\user $user phpBB user object
	 */
	public function __construct($config, $template, $user)
	{
		$this->config = $config;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		$this->template->assign_block_vars('portal_clock', [
			'MODULE_ID'	=> $module_id,
			'STYLE'		=> $this->get_clock($this->config['board3_clock_style_' . $module_id]),
		]);

		return 'clock_side.html';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_CLOCK_SETTINGS',
			'vars'	=> [
				'legend1'	=> 'ACP_PORTAL_CLOCK_SETTINGS',
'board3_clock_style_' . $module_id	=> ['lang' => 'ACP_PORTAL_CLOCK_STYLE', 'validate' => 'string', 'type' => 'select', 'explain' => true, 'function' => [$this, 'get_clock_options']],
			],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function install($module_id)
	{
		$this->config->set('board3_clock_style_' . $module_id, $this->clocks[0]);
		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function uninstall($module_id, $db)
	{
		$this->config->delete('board3_clock_src_' . $module_id);
		$this->config->delete('board3_clock_style_' . $module_id);
		return true;
	}

	/**
	* Get a valid clock
	*
	* @param string $clock Name of the clock
	*
	* @return string Name of the clock, the first one is used if it does not exist
	*/
	protected function get_clock($clock)
	{
		return in_array($clock, $this->clocks, true) ? $clock : $this->clocks[0];
	}

	/**
	* Get the options of the select box
	*
	* @param string $value Selected clock
	*
	* @return string HTML code
	*/
	public function get_clock_options($value)
	{
		$options = '';
		$value = $this->get_clock($value);
		$this->template->assign_var('S_PORTAL_CLOCKS', true);

		foreach ($this->clocks as $clock)
		{
			$options .= '<option value="' . $clock . '"' . ($clock === $value ? ' selected' : '') . '>' . $this->user->lang('PORTAL_CLOCK_' . strtoupper($clock)) . '</option>';
		}

		return $options;
	}
}
