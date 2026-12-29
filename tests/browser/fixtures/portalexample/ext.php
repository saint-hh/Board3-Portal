<?php
/**
*
* @package Board3 Portal Example
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portalexample;

class ext extends \phpbb\extension\base
{
	/** @var string First version of the portal with the event that is used by this extension */
	const PORTAL_VERSION = '3.3.0-b1';

	/**
	* Check whether the portal is installed and enabled
	*
	* @return bool|array True or the error message
	*/
	public function is_enableable()
	{
		$manager = $this->container->get('ext.manager');

		if ($manager->is_enabled('board3/portal'))
		{
			$version = $manager->create_extension_metadata_manager('board3/portal')->get_metadata('version');

			if (phpbb_version_compare($version, self::PORTAL_VERSION, '>='))
			{
				return true;
			}
		}

		$language = $this->container->get('language');
		$language->add_lang('example', 'board3/portalexample');

		return [$language->lang('PORTAL_EXAMPLE_REQUIRES')];
	}
}
