<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\modules;

use board3\portal\includes\modules_helper;

/**
* @package module_base
*/
class module_base implements module_interface
{
	/** @var int Module's allowed columns */
	protected $columns;

	/** @var string Module name */
	protected $name;

	/** @var string Module image source */
	protected $image_src;

	/** @var string Default Font Awesome icon */
	public $fa_icon = '';

	/** @var string Module language file */
	protected $language;

	/** @var bool Can include this module multiple times */
	protected $multiple_includes = false;

	/**
	* {@inheritdoc}
	*/
	public function get_allowed_columns()
	{
		return $this->columns;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_name()
	{
		return $this->name;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_image()
	{
		return $this->image_src;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_language()
	{
		return $this->language;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		return;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_center($module_id)
	{
		return;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		return true;
	}

	/**
	* Get the template variables for the avatar in lists of users.
	* The initial is shown for users without an avatar.
	*
	* @param array $row Database row including username and the avatar of the user
	*
	* @return array Template variables
	*/
	protected function get_avatar_vars($row)
	{
		$username = html_entity_decode($row['username'], ENT_QUOTES, 'UTF-8');

		return [
			// Columns on phones are not visible at first, do not load these images until they are needed
			'AVATAR'	=> str_replace('<img ', '<img loading="lazy" ', phpbb_get_user_avatar($row)),
			'INITIAL'	=> utf8_htmlspecialchars(utf8_strtoupper(utf8_substr($username, 0, 1))),
		];
	}

	/**
	* Get the Font Awesome icon of a link.
	* Links without an own icon get one that suits their target.
	*
	* @param array $link Link including url and icon
	*
	* @return string CSS class of the icon
	*/
	protected function get_link_icon($link)
	{
		if (!empty($link['icon']) && modules_helper::validate_icon($link['icon']) !== '')
		{
			return $link['icon'];
		}

		$url = html_entity_decode($link['url'], ENT_QUOTES, 'UTF-8');
		$board_url = generate_board_url() . '/';
		foreach ([$board_url, (string) parse_url($board_url, PHP_URL_PATH)] as $prefix)
		{
			if (strlen($prefix) > 1 && stripos($url, $prefix) === 0)
			{
				$url = substr($url, strlen($prefix));
			}
		}

		if (preg_match('#^mailto:#i', $url))
		{
			return 'fa-envelope';
		}

		if (preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//(?:[^/]+\.)?(facebook|github|instagram|paypal|reddit|twitch|youtube)\.(?:com|tv)(?:[/:?\#]|$)#i', $url, $match))
		{
			return 'fa-' . strtolower($match[1]);
		}

		if (preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//#i', $url))
		{
			return 'fa-external-link';
		}

		$icons = [
			// Pages of phpBB, special pages have to be in front of the general ones
			'#^search\..*search_id=newposts#'				=> 'fa-bolt',
			'#^search\..*search_id=unreadposts#'			=> 'fa-commenting-o',
			'#^search\..*search_id=(?:egosearch|self)#'	=> 'fa-file-text-o',
			'#^search\..*search_id=active_topics#'		=> 'fa-fire',
			'#^search\..*search_id=unanswered#'			=> 'fa-comment-o',
			'#^search\.#'								=> 'fa-search',
			'#^ucp\..*mode=register#'					=> 'fa-user-plus',
			'#^ucp\..*mode=login#'						=> 'fa-sign-in',
			'#^ucp\..*mode=logout#'						=> 'fa-power-off',
			'#^ucp\..*mode=terms#'						=> 'fa-file-text-o',
			'#^ucp\..*mode=privacy#'						=> 'fa-lock',
			'#^ucp\..*i=(?:ucp_)?pm#'					=> 'fa-envelope',
			'#^ucp\.#'									=> 'fa-sliders',
			'#^memberlist\..*mode=(?:leaders|team)#'	=> 'fa-shield',
			'#^memberlist\..*mode=contactadmin#'		=> 'fa-envelope',
			'#^memberlist\.#'							=> 'fa-users',
			'#^viewonline\.#'							=> 'fa-eye',
			'#^(?:faq\..*mode=|.*help/)bbcode#'			=> 'fa-code',
			'#^(?:faq\.|.*help/faq)#'					=> 'fa-question-circle',
			'#^posting\.#'								=> 'fa-pencil',
			'#^viewforum\.#'							=> 'fa-folder-open-o',
			'#^viewtopic\.#'							=> 'fa-comment-o',
			'#^mcp\.#'									=> 'fa-gavel',
			'#^adm/#'									=> 'fa-cogs',
			'#^(?:app\.\w+/)?portal/new#'				=> 'fa-bolt',
			'#^(?:app\.\w+/)?portal#'					=> isset($this->config) ? modules_helper::get_portal_icon($this->config) : modules_helper::PORTAL_ICON,
			'#^(?:app\.\w+/)?feed#'						=> 'fa-rss',
			'#gallery#'									=> 'fa-picture-o',
			'#calendar#'								=> 'fa-calendar',
			'#(?:download|dlext)#'						=> 'fa-download',
			'#^(?:\./)?(?:index\..*)?$#'				=> 'fa-comments',
		];

		$url = preg_replace('#^(?:\./|/)+#', '', $url, 1);
		foreach ($icons as $pattern => $icon)
		{
			if (preg_match($pattern, $url))
			{
				return $icon;
			}
		}

		return 'fa-arrow-circle-o-right';
	}

	/**
	* Check whether a link opens a page and does not run a script
	*
	* @param string $url URL of the link
	*
	* @return bool True if the link can be used, false if not
	*/
	protected function is_valid_link($url)
	{
		// Browsers ignore spaces and control characters in front of and inside of the scheme
		$url = preg_replace('#[\x00-\x20]+#', '', html_entity_decode($url, ENT_QUOTES, 'UTF-8'));

		return $url !== '' && !preg_match('#^(?:javascript|vbscript|data):#i', $url);
	}


	/**
	 * {@inheritdoc}
	 */
	public function can_multi_include()
	{
		return $this->multiple_includes;
	}
}
