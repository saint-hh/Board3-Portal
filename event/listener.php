<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\event;

use board3\portal\includes\modules_helper;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
	/** Values of user_b3p_hide, 0 is the setting of the administrator */
	const USER_DEFAULT = 0;
	const USER_HIDE = 1;
	const USER_LEFT = 2;
	const USER_RIGHT = 3;
	const USER_BOTH = 4;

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

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \board3\portal\controller\app */
	protected $app;

	/** @var string Table with the forums users do not want to see between the new posts */
	protected $feed_hide_table;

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
	* @param \phpbb\user				$user				User object
	* @param \phpbb\db\driver\driver_interface	$db		Database driver
	* @param \board3\portal\controller\app	$app			Data of the web app
	* @param string								$feed_hide_table Table with the forums users do not want to see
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
		\phpbb\user $user,
		\phpbb\db\driver\driver_interface $db,
		\board3\portal\controller\app $app,
		$feed_hide_table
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
		$this->user					= $user;
		$this->db					= $db;
		$this->app					= $app;
		$this->feed_hide_table		= $feed_hide_table;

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
			'core.session_ip_after'					=> 'check_redirect',
			'core.user_setup'						=> 'check_redirect_user',
			'core.user_setup_after'					=> 'change_language',
			'core.viewonline_overwrite_location'	=> 'viewonline_page',
			'core.page_header'						=> 'add_portal_link',
			'core.delete_user_after'				=> 'delete_user_data',
			'core.delete_forum_content_before_query' => 'delete_forum_data',
			'core.acp_manage_forums_move_content'	=> 'delete_moved_forum_data',
			'core.permissions'						=> 'load_permissions',
			'core.login_box_redirect'				=> 'login_redirect',
			'core.functions.redirect'				=> 'logout_redirect',
			'core.ucp_prefs_personal_data'			=> 'ucp_prefs_data',
			'core.ucp_prefs_personal_update_data'	=> 'ucp_prefs_update',
		];
	}

	/**
	 * Save the language that a registered user has selected in the language selection module
	 *
	 * phpBB itself only handles the parameter for guests. The hash makes sure that
	 * links of other users are not able to change the profile.
	 */
	public function change_language()
	{
		$hash = $this->request->variable('portal_language_hash', '');

		if (!$hash || empty($this->user->data['is_registered']))
		{
			return;
		}

		$language = $this->request->variable('language', '');

		if (check_link_hash($hash, 'board3_portal_language') && $language !== $this->user->data['user_lang'])
		{
			$sql = 'SELECT lang_iso
				FROM ' . LANG_TABLE . "
				WHERE lang_iso = '" . $this->db->sql_escape($language) . "'";
			$result = $this->db->sql_query($sql);
			$lang_iso = $this->db->sql_fetchfield('lang_iso');
			$this->db->sql_freeresult($result);

			if ($lang_iso)
			{
				$sql = 'UPDATE ' . USERS_TABLE . '
					SET ' . $this->db->sql_build_array('UPDATE', ['user_lang' => $lang_iso]) . '
					WHERE user_id = ' . (int) $this->user->data['user_id'];
				$this->db->sql_query($sql);
			}
		}

		// Load the page again with the new language and without the parameters
		redirect(build_url(['language', 'portal_language_hash']));
	}

	/**
	 * Delete the hidden forums of users that have been deleted
	 *
	 * @param \phpbb\event\data $event Event data
	 */
	public function delete_user_data($event)
	{
		if (!empty($event['user_ids']))
		{
			$sql = 'DELETE FROM ' . $this->feed_hide_table . '
				WHERE ' . $this->db->sql_in_set('user_id', array_map('intval', (array) $event['user_ids']));
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Do not keep a deleted forum in the list of hidden forums
	 *
	 * @param \phpbb\event\data $event Event data
	 */
	public function delete_forum_data($event)
	{
		$event['table_ary'] = array_merge($event['table_ary'], [$this->feed_hide_table]);
	}

	/**
	 * phpBB only moves the content of a forum if it is going to be deleted
	 *
	 * @param \phpbb\event\data $event Event data
	 */
	public function delete_moved_forum_data($event)
	{
		if (empty($event['errors']))
		{
			$sql = 'DELETE FROM ' . $this->feed_hide_table . '
				WHERE forum_id = ' . (int) $event['from_id'];
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Redirect root to Portal if redirection is enabled
	 *
	 * This runs before the session is started, visitors without cookies do not get
	 * a second session and the page causes as little load as possible.
	 */
	public function check_redirect()
	{
		if (!$this->config['board3_user_hide'])
		{
			$this->redirect_root();
		}
	}

	/**
	 * Redirect root to Portal if users are allowed to hide the portal
	 *
	 * The setting of the user is needed in this case, it is not available earlier.
	 */
	public function check_redirect_user()
	{
		if ($this->config['board3_user_hide'] && !$this->user_hides_portal())
		{
			$this->redirect_root();
		}
	}

	/**
	 * Redirect to the portal if the root directory of the board has been requested
	 */
	protected function redirect_root()
	{
		if ($this->config['board3_root_redirect'] && $this->request->server('REQUEST_URI', '') == (rtrim($this->config['script_path'], '/') . '/'))
		{
			// If there is a session already, its ID prevents a second one for visitors without cookies, e.g. bots
			redirect(append_sid($this->root_path . ($this->config['enable_mod_rewrite'] ? '' : "app.{$this->php_ext}/") . 'portal', false, false));
		}
	}

	/**
	 * Redirect to the portal instead of the index page after logging in
	 *
	 * @param object $event The event object
	 */
	public function login_redirect($event)
	{
		if (!$event['admin'] && $this->use_login_redirect() && !$this->user_hides_portal() && $this->is_index_url($event['redirect']))
		{
			$event['redirect'] = $this->root_path . ($this->config['enable_mod_rewrite'] ? '' : "app.{$this->php_ext}/") . 'portal';
		}
	}

	/**
	 * Redirect to the portal instead of the index page after logging out
	 *
	 * @param object $event The event object
	 */
	public function logout_redirect($event)
	{
		if ($event['return'] || !$this->use_login_redirect() || ($this->user->page['page_name'] ?? '') !== 'ucp.' . $this->php_ext || $this->request->variable('mode', '') !== 'logout' || !$this->is_index_url($event['url']))
		{
			return;
		}

		$event['url'] = append_sid(generate_board_url() . '/' . ($this->config['enable_mod_rewrite'] ? '' : "app.{$this->php_ext}/") . 'portal', false, false);
	}

	/**
	 * Check whether users should get to the portal after logging in or out
	 *
	 * @return bool True if the redirect is enabled, false if not
	 */
	protected function use_login_redirect()
	{
		return $this->config['board3_enable'] && $this->config['board3_login_redirect'];
	}

	/**
	 * Check whether a URL points to the index page.
	 * Users who want to get back to a topic should not end up on the portal.
	 *
	 * @param string $url URL
	 *
	 * @return bool True if URL points to the index page, false if not
	 */
	protected function is_index_url($url)
	{
		$url = preg_replace('/(?:&(?:amp;)?|(?<=\?))sid=[0-9a-f]*/', '', (string) $url);
		$path = (string) parse_url($url, PHP_URL_PATH);

		return !parse_url($url, PHP_URL_QUERY) && preg_match('#(?:^|/)(?:index\.' . preg_quote($this->php_ext, '#') . ')?$#', $path) && strpos($path, '/adm/') === false;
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

		// The other pages of the portal are handled like the pages of the board
		if (!preg_match('#/portal/?(?:\?|$)#', $this->controller_helper->get_current_url()))
		{
			$portal_link = $this->controller_helper->route('board3_portal_controller');
			$this->check_portal_all();
		}
		else
		{
			$portal_link = $this->path_helper->remove_web_root_path($this->controller_helper->route('board3_portal_controller'));
		}

		$this->template->assign_vars([
			'PORTAL_ICON'	=> modules_helper::get_portal_icon($this->config),
			'U_PORTAL'		=> $portal_link,
		]);
		$this->add_mobile_functions();
	}

	/**
	 * Assign the variables of the functions for phones
	 */
	protected function add_mobile_functions()
	{
		if ($this->board_disabled())
		{
			return;
		}

		$is_portal = (bool) preg_match('#/portal(?:/new(?:/\w+)?)?/?(?:\?|$)#', $this->controller_helper->get_current_url());

		$this->template->assign_vars([
			'S_PORTAL_AVATARS'		=> $this->config['allow_avatar'] && $this->user->optionget('viewavatars'),
			'S_PORTAL_BAR'			=> (bool) $this->config['board3_mobile_bar'],
			'S_PORTAL_NAV'			=> $this->config['board3_mobile_bar'] && $this->config['board3_mobile_nav'],
			'S_PORTAL_ROOT'			=> $is_portal || ($this->user->page['page_name'] ?? '') === 'index.' . $this->php_ext,
			'S_PORTAL_PEN'			=> $this->config['board3_mobile_post'] && $this->user->data['is_registered'],
			'S_PORTAL_RESUME'		=> (bool) $this->config['board3_resume'],
			'S_PORTAL_TABLET'		=> (bool) $this->config['board3_mobile_tablet'],
			'S_PORTAL_UNREAD'		=> (bool) $this->config['board3_mobile_unread'],
			'S_PORTAL_VIEWER'		=> (bool) $this->config['board3_viewer'],
			'S_PORTAL_VIEWTOPIC'	=> ($this->user->page['page_name'] ?? '') === 'viewtopic.' . $this->php_ext,
			'PORTAL_USER_ID'		=> (int) $this->user->data['user_id'],
			'U_PORTAL_MCP'			=> ($this->auth->acl_get('m_') || $this->auth->acl_getf_global('m_')) ? append_sid($this->root_path . 'mcp.' . $this->php_ext, 'i=main&amp;mode=front', true, $this->user->session_id) : '',
			'U_PORTAL_FEED'			=> $this->controller_helper->route('board3_portal_feed_controller'),
			'U_PORTAL_FORUMS'		=> ($is_portal && $this->config['board3_mobile_post'] && $this->user->data['is_registered'] && $this->auth->acl_getf_global('f_post')) ? $this->controller_helper->route('board3_portal_forums_controller') : '',
			'U_PORTAL_COUNT'		=> $this->user->data['is_registered'] ? $this->controller_helper->route('board3_portal_count_controller') : '',
		]);
		$this->app->assign_vars($this->template);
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
		if (isset($this->config['board3_show_all_pages']) && $this->config['board3_show_all_pages'] && !$this->board_disabled() && !$this->user_hides_portal())
		{
			$this->display_portal();
		}
	}

	/**
	 * Display portal on all pages
	 */
	protected function display_portal()
	{
		// 0 = left, 1 = right, 2 = both columns
		$side = (int) $this->config['board3_show_all_side'];

		// The user might have chosen other columns
		if ($this->config['board3_user_hide'] && $this->user->data['is_registered'] && $this->user->data['user_b3p_hide'] >= self::USER_LEFT)
		{
			$side = $this->user->data['user_b3p_hide'] - self::USER_LEFT;
		}

		$this->board3_controller->handle([
			'left'	=> $side !== 1,
			'right'	=> $side !== 0,
		]);
	}

	/**
	 * Check whether the user has chosen to see the portal on its own page only
	 *
	 * @return bool True if portal should be hidden on other pages, false if not
	 */
	protected function user_hides_portal()
	{
		return $this->config['board3_user_hide'] && $this->user->data['is_registered'] && $this->user->data['user_b3p_hide'] == self::USER_HIDE;
	}

	/**
	 * Check whether the user is able to choose if the portal is shown on other pages
	 *
	 * @return bool True if there is something to choose from, false if not
	 */
	protected function can_hide_portal()
	{
		return $this->config['board3_user_hide'] && $this->has_portal_access() && ($this->config['board3_show_all_pages'] || $this->config['board3_root_redirect']);
	}

	/**
	 * Add portal setting to the personal settings of the user
	 *
	 * @param object $event The event object
	 */
	public function ucp_prefs_data($event)
	{
		if (!$this->can_hide_portal())
		{
			return;
		}

		$this->language->add_lang('portal', 'board3/portal');
		$event['data'] = array_merge($event['data'], [
			'user_b3p_hide'	=> $this->request->variable('user_b3p_hide', (int) $this->user->data['user_b3p_hide']),
		]);

		$options = [
			self::USER_DEFAULT	=> 'PORTAL_USER_DEFAULT',
			self::USER_HIDE		=> 'PORTAL_USER_NONE',
		];
		if ($this->config['board3_show_all_pages'])
		{
			$options += [
				self::USER_LEFT		=> 'PORTAL_USER_LEFT',
				self::USER_RIGHT	=> 'PORTAL_USER_RIGHT',
				self::USER_BOTH		=> 'PORTAL_USER_BOTH',
			];
		}

		foreach ($options as $value => $lang)
		{
			$this->template->assign_block_vars('b3p_user_hide', [
				'VALUE'			=> $value,
				'TITLE'			=> $this->language->lang($lang),
				'S_SELECTED'	=> $event['data']['user_b3p_hide'] == $value,
			]);
		}
	}

	/**
	 * Save portal setting of the user
	 *
	 * @param object $event The event object
	 */
	public function ucp_prefs_update($event)
	{
		if (isset($event['data']['user_b3p_hide']))
		{
			$event['sql_ary'] = array_merge($event['sql_ary'], [
				'user_b3p_hide'	=> max(self::USER_DEFAULT, min(self::USER_BOTH, (int) $event['data']['user_b3p_hide'])),
			]);
		}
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
