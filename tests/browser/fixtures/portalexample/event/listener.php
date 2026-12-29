<?php
/**
*
* @package Board3 Portal Example
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portalexample\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
* Replaces the templates of existing modules.
* The files of the portal are not changed, so your templates survive all updates.
*/
class listener implements EventSubscriberInterface
{
	/** @var array Template files of the portal and the ones that are used instead */
	const TEMPLATES = [
		'portal/modules/welcome_center.html'	=> '@board3_portalexample/welcome_center.html',
	];

	/** @var array IDs of the modules this is limited to, empty for all modules. The ID is part of the address in the ACP */
	const MODULE_IDS = [];

	/** @var \phpbb\language\language */
	protected $language;

	/**
	* Constructor
	*
	* @param \phpbb\language\language $language Language
	*/
	public function __construct($language)
	{
		$this->language = $language;
	}

	/**
	* {@inheritdoc}
	*/
	public static function getSubscribedEvents()
	{
		return [
			'board3.portal.assign_module_vars'	=> 'replace_template',
		];
	}

	/**
	* Use another template file
	*
	* @param \phpbb\event\data $event The event object
	*/
	public function replace_template($event)
	{
		$module_vars = $event['module_vars'];

		if (!isset(self::TEMPLATES[$module_vars['TEMPLATE_FILE']]) || (self::MODULE_IDS && !in_array($event['row']['module_id'], self::MODULE_IDS)))
		{
			return;
		}

		// Only necessary if your template uses its own language keys
		$this->language->add_lang('example', 'board3/portalexample');

		$module_vars['TEMPLATE_FILE'] = self::TEMPLATES[$module_vars['TEMPLATE_FILE']];
		$event['module_vars'] = $module_vars;
	}
}
