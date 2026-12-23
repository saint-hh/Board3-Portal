<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
	/** @var \board3\portal\controller\main */
	protected $board3_controller;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $controller_helper;

	/** @var \phpbb\path_helper */
	protected $path_helper;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var string phpEx */
	protected $php_ext;

	/** @var \phpbb\request\request */
	protected $request;

	/** @var string phpBB web root path */
	protected $root_path;

	/**
	* Constructor of Board3 Portal event listener
	*
	* @param \board3\portal\controller\main $board3_controller Board3 Portal controller
	* @param \phpbb\auth\auth			$auth				phpBB auth object
	* @param \phpbb\config\config		$config				phpBB config
	* @param \phpbb\controller\helper	$controller_helper	Controller helper object
	* @param \phpbb\path_helper			$path_helper		phpBB path helper
	* @param \phpbb\template\template	$template			Template object
	* @param \phpbb\language\language	$language			Language
	* @param \phpbb\request\request		$request			Request object
	* @param string						$php_ext			phpEx
	*/
	public function __construct(
		\board3\portal\controller\main $board3_controller,
		\phpbb\auth\auth $auth,
		\phpbb\config\config $config,
		\phpbb\controller\helper $controller_helper,
		\phpbb\path_helper $path_helper,
		\phpbb\template\template $template,
		\phpbb\language\language $language,
		\phpbb\request\request $request,
		$php_ext,
	)
	{
		$this->board3_controller	= $board3_controller;
		$this->auth					= $auth;
		$this->config				= $config;
		$this->controller_helper	= $controller_helper;
		$this->path_helper			= $path_helper;
		$this->template				= $template;
		$this->language				= $language;
		$this->php_ext				= $php_ext;
		$this->request				= $request;

		$this->root_path			= $this->path_helper->get_web_root_path();
	}

	/**
	* Assign functions defined in this class to event listeners in the core
	*
	* @return array
	*/
	public static function getSubscribedEvents()
	{
		return [
			'core.user_setup_after'					=> 'check_redirect',
			'core.viewonline_overwrite_location'	=> 'viewonline_page',
			'core.page_header'						=> 'add_portal_link',
			'core.permissions'						=> 'load_permissions',
		];
	}

	/**
	 * Redirect root to Portal if redirection is enabled
	 *
	 * Must not run before the user setup has finished: redirect() needs the
	 * language files and other extensions may need the user data.
	 */
	public function check_redirect()
	{
		if ($this->config['board3_root_redirect'] && $this->request->server('REQUEST_URI', '') == (rtrim($this->config['script_path'], '/') . '/'))
		{
			redirect($this->root_path . ($this->config['enable_mod_rewrite'] ? '' : "app.{$this->php_ext}/") . 'portal');
		}
	}

	/**
	* Show users as viewing the portals on Who Is Online page
	*
	* @param object $event The event object
	* @return null
	*/
	public function viewonline_page($event)
	{
		$this->language->add_lang('portal', 'board3/portal');
		if ($event['on_page'][1] == 'app' && strrpos($event['row']['session_page'], 'app.' . $this->php_ext . '/portal') === 0)
		{
			$event['location'] = $this->language->lang('VIEWING_PORTAL');
			$event['location_url'] = $this->controller_helper->route('board3_portal_controller');
		}
	}

	/**
	* Add portal link if user is authed to see it
	*
	* @return null
	*/
	public function add_portal_link($event)
	{
		$this->language->add_lang('portal', 'board3/portal');
		if (!$this->has_portal_access())
		{
			return;
		}

		if ($this->config['board3_show_all_pages'])
		{
			$event['display_online_list'] = true;
		}

		if (strpos($this->controller_helper->get_current_url(), '/portal') === false)
		{
			$portal_link = $this->controller_helper->route('board3_portal_controller');
			$this->check_portal_all();
		}
		else
		{
			$portal_link = $this->path_helper->remove_web_root_path($this->controller_helper->route('board3_portal_controller'));
		}

		$this->template->assign_vars([
			'U_PORTAL'	=> $portal_link,
		]);
	}

	/**
	 * Check if user should be able to access portal
	 *
	 * @return bool True of user should be able to access it, false if not
	 */
	protected function has_portal_access()
	{
		return $this->auth->acl_get('u_view_portal') && $this->config['board3_enable'];
	}

	/**
	 * Check if portal on all pages should be shown and display it accordignly
	 */
	protected function check_portal_all()
	{
		// Check if we should show the portal
		if (isset($this->config['board3_show_all_pages']) && $this->config['board3_show_all_pages'] && !$this->board_disabled())
		{
			$this->display_portal();
		}
	}

	/**
	 * Display portal on all pages
	 */
	protected function display_portal()
	{
		$this->board3_controller->handle([
			'left'	=> $this->config['board3_show_all_side'] == false,
			'right'	=> $this->config['board3_show_all_side'] == true,
		]);
	}

	/**
	 * Check whether the board has been disabled and should not be shown
	 *
	 * @return bool True if board has been disabled, false if not
	 */
	protected function board_disabled()
	{
		return $this->config['board_disable'] && !defined('SKIP_CHECK_DISABLED') && !$this->auth->acl_gets('a_', 'm_') && !$this->auth->acl_getf_global('m_');
	}

	/**
	 * Load permissions into permissions array
	 *
	 * @param array $event Event data
	 */
	public function load_permissions($event)
	{
		$event->update_subarray('permissions', 'a_manage_portal', ['lang' => 'ACL_A_MANAGE_PORTAL', 'cat' => 'misc']);
		$event->update_subarray('permissions', 'u_view_portal', ['lang' => 'ACL_U_VIEW_PORTAL', 'cat' => 'misc']);
	}
}
