<?php
/**
*
* @package Board3 Portal Example
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portalexample\modules;

use board3\portal\modules\module_base;

/**
* A small module with two settings
*/
class example extends module_base
{
	/**
	* Allowed columns, the sum of: top 1, left 2, center 4, right 8, bottom 16
	*/
	public $columns = 31;

	/** @var string Language key of the name */
	public $name = 'PORTAL_EXAMPLE';

	/** @var string Image for styles without Font Awesome, from styles/all/theme/images/portal/ of the portal */
	public $image_src = 'portal_custom.png';

	/** @var string Font Awesome icon */
	public $fa_icon = 'fa-flask';

	/** @var array Language file of this extension */
	public $language = [
		'vendor'	=> 'board3/portalexample',
		'file'		=> 'example',
	];

	/** @inheritdoc */
	protected $multiple_includes = true;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\template\template */
	protected $template;

	/**
	* Constructor
	*
	* @param \phpbb\config\config		$config		phpBB config
	* @param \phpbb\template\template	$template	phpBB template
	*/
	public function __construct($config, $template)
	{
		$this->config = $config;
		$this->template = $template;
	}

	/**
	* Top, center and bottom
	*
	* {@inheritdoc}
	*/
	public function get_template_center($module_id)
	{
		$this->assign($module_id);

		return '@board3_portalexample/example_center.html';
	}

	/**
	* Left and right
	*
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		$this->assign($module_id);

		return '@board3_portalexample/example_side.html';
	}

	/**
	* Assign the values. The module ID is needed because the module can be added several times.
	*
	* @param int $module_id Module ID
	*/
	protected function assign($module_id)
	{
		$this->template->assign_block_vars('portal_example', [
			'MODULE_ID'	=> $module_id,
			'TEXT'		=> $this->config['board3_example_text_' . $module_id],
			'POSTS'		=> $this->config['board3_example_posts_' . $module_id] ? (int) $this->config['num_posts'] : false,
		]);
	}

	/**
	* Settings in the ACP
	*
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'PORTAL_EXAMPLE',
			'vars'	=> [
				'legend1'	=> 'PORTAL_EXAMPLE',
				'board3_example_text_' . $module_id	=> ['lang' => 'PORTAL_EXAMPLE_TEXT',	'validate' => 'string:0:255',	'type' => 'text:40:255',	'explain' => true],
				'board3_example_posts_' . $module_id	=> ['lang' => 'PORTAL_EXAMPLE_POSTS',	'validate' => 'bool',			'type' => 'radio:yes_no',	'explain' => false],
			],
		];
	}

	/**
	* Default settings. Names of settings have to start with board3_ and end with the module ID for the export of the portal.
	*
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_example_text_' . $module_id, 'Hello world!');
		$this->config->set('board3_example_posts_' . $module_id, 1);

		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$this->config->delete('board3_example_text_' . $module_id);
		$this->config->delete('board3_example_posts_' . $module_id);

		return true;
	}
}
