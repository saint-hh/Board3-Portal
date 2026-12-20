<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\acp;

/**
* @package module_install
*/
class portal_info
{
	public function module()
	{
		return [
			'filename'	=> '\board3\portal\acp\portal_module',
			'title'		=> 'ACP_PORTAL',
			'version'	=> '2.1.0',
			'modes'		=> [
				'config'		=> ['title' => 'ACP_PORTAL_GENERAL_INFO',	'auth' => 'ext_board3/portal && acl_a_manage_portal', 'cat' => ['ACP_PORTAL']],
				'modules'		=> ['title' => 'ACP_PORTAL_MODULES',	'auth' => 'ext_board3/portal && acl_a_manage_portal', 'cat' => ['ACP_PORTAL']],
			],
		];
	}
}
