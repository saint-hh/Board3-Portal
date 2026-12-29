<?php
/**
*
* @package Board3 Portal v3.3
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
* The board is able to be added to the home screen of phones, it is opened without the bars of the browser then
*/
class app
{
	/** Name of the home screen icon, longer names are cut by phones */
	const SHORT_NAME_LENGTH = 12;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $controller_helper;

	/** @var \phpbb\extension\manager */
	protected $extension_manager;

	/** @var \phpbb\path_helper */
	protected $path_helper;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/** @var string phpBB root path */
	protected $phpbb_root_path;

	/**
	* Constructor
	*
	* @param \phpbb\config\config				$config				phpBB config
	* @param \phpbb\controller\helper			$controller_helper	Controller helper
	* @param \phpbb\extension\manager			$extension_manager	Extension manager
	* @param \phpbb\path_helper					$path_helper		phpBB path helper
	* @param \phpbb\request\request_interface	$request			Request object
	* @param \phpbb\user						$user				User object
	* @param string								$phpbb_root_path	phpBB root path
	*/
	public function __construct($config, $controller_helper, $extension_manager, $path_helper, $request, $user, $phpbb_root_path)
	{
		$this->config = $config;
		$this->controller_helper = $controller_helper;
		$this->extension_manager = $extension_manager;
		$this->path_helper = $path_helper;
		$this->request = $request;
		$this->user = $user;
		$this->phpbb_root_path = $phpbb_root_path;
	}

	/**
	* Check whether the portal should provide the data of the app
	*
	* @return bool False if it is disabled or if the official push extension already does the same
	*/
	public function is_enabled()
	{
		return $this->config['board3_app'] && !$this->extension_manager->is_enabled('phpbb/webpushnotifications');
	}

	/**
	* Get the path of the icon
	*
	* @param int $size Size of the icon, only used for the default icon
	*
	* @return string Path relative to the root of the board
	*/
	protected function get_icon($size)
	{
		$icon = (string) $this->config['board3_app_icon'];

		if (preg_match('#^(?:[\w-][\w.-]*/)*[\w-][\w.-]*\.png$#i', $icon) && file_exists($this->phpbb_root_path . $icon))
		{
			return $icon;
		}

		return 'ext/board3/portal/styles/all/theme/images/portal/app_icon_' . $size . '.png';
	}

	/**
	* Get a name that fits below the icon
	*
	* @param string $name Name of the board
	*
	* @return string As many words of the name as possible
	*/
	protected function get_short_name($name)
	{
		$name = trim($name, " \n\r\t\v\x00");
		if (utf8_strlen($name) <= self::SHORT_NAME_LENGTH)
		{
			return $name;
		}

		$short_name = utf8_substr($name, 0, self::SHORT_NAME_LENGTH + 1);
		$last_space = strrpos($short_name, ' ');

		return $last_space ? substr($short_name, 0, $last_space) : utf8_substr($name, 0, self::SHORT_NAME_LENGTH);
	}

	/**
	* Assign the variables of the page header
	*
	* @param \phpbb\template\template $template Template object
	*/
	public function assign_vars($template)
	{
		if (!$this->is_enabled())
		{
			return;
		}

		$template->assign_vars([
			'S_PORTAL_APP'			=> true,
			'U_PORTAL_MANIFEST'		=> $this->controller_helper->route('board3_portal_manifest_controller', [], true, ''),
			'U_PORTAL_APP_ICON'		=> $this->path_helper->get_web_root_path() . $this->get_icon(192),
		]);
	}

	/**
	* Manifest of the web app
	*
	* @return JsonResponse
	*/
	public function manifest()
	{
		if (!$this->is_enabled())
		{
			throw new \phpbb\exception\http_exception(404, 'PAGE_NOT_FOUND');
		}

		// Browsers request the manifest without cookies, the session created for that would be counted as an additional guest
		if ($this->user->data['user_id'] == ANONYMOUS && !$this->request->is_set($this->config['cookie_name'] . '_sid', \phpbb\request\request_interface::COOKIE))
		{
			$this->user->session_kill(false);
		}

		$board_url = generate_board_url() . '/';
		$name = html_entity_decode($this->config['sitename'], ENT_QUOTES, 'UTF-8');
		$icons = [];

		foreach ([192, 512] as $size)
		{
			$icon = $this->get_icon($size);
			$image = @getimagesize($this->phpbb_root_path . $icon);
			$icons[$icon] = [
				'src'	=> $board_url . $icon,
				'sizes'	=> $image ? $image[0] . 'x' . $image[1] : $size . 'x' . $size,
				'type'	=> 'image/png',
			];
		}

		$response = new JsonResponse([
			'id'				=> $board_url,
			'name'				=> $name,
			'short_name'		=> $this->get_short_name($name),
			'start_url'			=> $this->controller_helper->route('board3_portal_controller', [], false, '', UrlGeneratorInterface::ABSOLUTE_URL),
			'scope'				=> $board_url,
			'display'			=> 'standalone',
			'background_color'	=> '#ffffff',
			'icons'				=> array_values($icons),
		]);
		$response->headers->set('Content-Type', 'application/manifest+json');

		return $response;
	}
}
