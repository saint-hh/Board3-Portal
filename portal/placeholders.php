<?php
/**
*
* @package Board3 Portal v3.3
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
*
*/

namespace board3\portal\portal;

/**
* Placeholders in texts of the administrator
*
* {USERNAME}		Name of the user
* {FORUM:2}			Link to a forum
* {SEARCH:2}		Search field for a forum, several forums are separated by commas. {SEARCH} is for the whole board
* {TOPICS:2:5}		List of the latest topics of a forum, several forums are separated by commas
*/
class placeholders
{
	/** @var int Number of topics if there is none in the placeholder */
	const DEFAULT_TOPICS = 5;

	/** @var int Maximum number of topics */
	const MAX_TOPICS = 25;

	/** @var string Comma separated list of forum IDs */
	const PATTERN_FORUMS = '[0-9]{1,8}(?:,[0-9]{1,8})*';

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var forum_search */
	protected $forum_search;

	/** @var \board3\portal\includes\modules_helper */
	protected $modules_helper;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $phpbb_root_path;

	/** @var string */
	protected $php_ext;

	/**
	* Constructor
	*
	* @param \phpbb\db\driver\driver_interface		$db					Database driver
	* @param forum_search							$forum_search		Search fields
	* @param \board3\portal\includes\modules_helper	$modules_helper		Portal modules helper
	* @param \phpbb\template\template				$template			phpBB template
	* @param \phpbb\user							$user				phpBB user
	* @param string									$phpbb_root_path	phpBB root path
	* @param string									$php_ext			PHP file extension
	*/
	public function __construct($db, forum_search $forum_search, $modules_helper, $template, $user, $phpbb_root_path, $php_ext)
	{
		$this->db = $db;
		$this->forum_search = $forum_search;
		$this->modules_helper = $modules_helper;
		$this->template = $template;
		$this->user = $user;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->php_ext = $php_ext;
	}

	/**
	* Replace all placeholders of a text
	*
	* The text is only searched once. Placeholders in titles of topics or names of forums are not replaced.
	*
	* @param string	$text		HTML code
	* @param bool	$is_side	Whether the text is shown in a side column
	*
	* @return string HTML code
	*/
	public function replace($text, $is_side = false)
	{
		if (strpos($text, '{') === false)
		{
			return $text;
		}

		$forums = $this->get_linked_forums($text);

		// Search fields and lists already start a new line, a line break behind them would be an empty line
		return preg_replace_callback('#\{(?:(USERNAME)\}|(FORUM):([0-9]{1,8})\}|(?:(SEARCH)(?::(' . self::PATTERN_FORUMS . '))?|(TOPICS):(' . self::PATTERN_FORUMS . ')(?::([0-9]{1,3}))?)\}(?:\s*<br\s*/?>)?)#', function ($match) use ($forums, $is_side) {
			if (!empty($match[1]))
			{
				return $this->modules_helper->replace_username($match[0]);
			}

			if (!empty($match[2]))
			{
				$forum = $forums[(int) $match[3]] ?? null;

				return $forum ? '<a href="' . $forum['U_FORUM'] . '" class="postlink">' . $forum['NAME'] . '</a>' : '';
			}

			if (!empty($match[4]))
			{
				return $this->get_search(empty($match[5]) ? [] : explode(',', $match[5]));
			}

			return $this->get_topics($match[7], (int) ($match[8] ?? self::DEFAULT_TOPICS), $is_side);
		}, $text);
	}

	/**
	* Replace all placeholders of a text for the preview in the ACP
	*
	* The templates of the board and forms inside of the settings cannot be used there, search fields and lists are simplified.
	*
	* @param string $text HTML code
	*
	* @return string HTML code
	*/
	public function preview($text)
	{
		preg_match_all('#\{(?:FORUM|SEARCH|TOPICS):(' . self::PATTERN_FORUMS . ')(?=[:}])#', $text, $matches);
		$forums = $this->forum_search->get_forums(explode(',', implode(',', $matches[1])));

		return preg_replace_callback('#\{(?:(USERNAME)|(FORUM):([0-9]{1,8})|(SEARCH)(?::' . self::PATTERN_FORUMS . ')?|TOPICS:(' . self::PATTERN_FORUMS . ')(?::([0-9]{1,3}))?)\}#', function ($match) use ($forums) {
			if (!empty($match[1]))
			{
				return $this->modules_helper->replace_username($match[0]);
			}

			if (!empty($match[2]))
			{
				$forum = $forums[(int) $match[3]] ?? null;

				return $forum ? '<a href="' . $forum['U_FORUM'] . '">' . $forum['NAME'] . '</a>' : '';
			}

			if (!empty($match[4]))
			{
				return '<input type="search" class="portal-preview-search" placeholder="' . $this->user->lang('SEARCH_MINI') . '" disabled>';
			}

			$names = array_column(array_intersect_key($forums, array_flip(explode(',', $match[5]))), 'NAME');

			return '<em>' . $this->user->lang('PORTAL_PLACEHOLDER_TOPICS') . ' (' . max(1, min(self::MAX_TOPICS, (int) ($match[6] ?? self::DEFAULT_TOPICS))) . '): ' . implode(', ', $names) . '</em>';
		}, $text);
	}

	/**
	* Replace the IDs of forums in all placeholders of a text, e.g. after moving a module to another board
	*
	* @param string		$text		Text
	* @param callable	$callback	Gets a forum ID and returns the new one
	*
	* @return string Text
	*/
	public static function replace_forum_ids($text, $callback)
	{
		return preg_replace_callback('#(\{(?:FORUM|SEARCH|TOPICS):)(' . self::PATTERN_FORUMS . ')(?=[:}])#', function ($match) use ($callback) {
			return $match[1] . implode(',', array_map($callback, array_map('intval', explode(',', $match[2]))));
		}, $text);
	}

	/**
	* Get all forums the text has links to with a single query
	*
	* @param string $text HTML code
	*
	* @return array Template variables of the forums
	*/
	protected function get_linked_forums($text)
	{
		return preg_match_all('#\{FORUM:([0-9]{1,8})\}#', $text, $matches) ? $this->forum_search->get_forums($matches[1]) : [];
	}

	/**
	* Get a search field
	*
	* @param array $forum_ids Forum IDs, empty for the whole board
	*
	* @return string HTML code, empty if the user is not allowed to search
	*/
	protected function get_search($forum_ids)
	{
		$vars = $this->forum_search->get_vars($forum_ids);

		return $vars ? $this->render('_search_form.html', 'portal_search_form', [$vars]) : '';
	}

	/**
	* Get a list of the latest topics
	*
	* @param string	$forums		Comma separated list of forum IDs
	* @param int	$number		Number of topics
	* @param bool	$is_side	Whether the list is shown in a side column
	*
	* @return string HTML code, empty if there are no topics the user is allowed to read
	*/
	protected function get_topics($forums, $number, $is_side)
	{
		$forum_sql = $this->modules_helper->get_forum_sql($forums, false, 't.forum_id');

		if ($forum_sql === false)
		{
			return '';
		}

		$sql = 'SELECT ' . $this->modules_helper->get_topic_columns() . '
			FROM ' . TOPICS_TABLE . ' t, ' . FORUMS_TABLE . ' f
			WHERE ' . $forum_sql . '
				AND f.forum_id = t.forum_id
				AND t.topic_visibility = ' . ITEM_APPROVED . '
				AND t.topic_moved_id = 0
			ORDER BY t.topic_time DESC, t.topic_id DESC';
		$result = $this->db->sql_query_limit($sql, max(1, min(self::MAX_TOPICS, $number)));
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		if (empty($rows))
		{
			return '';
		}

		if (!function_exists('topic_status'))
		{
			include($this->phpbb_root_path . 'includes/functions_display.' . $this->php_ext);
		}

		$topics = $this->modules_helper->get_topic_vars($rows, 0);
		foreach ($rows as $key => $row)
		{
			$topics[$key] += [
				'S_SMALL'	=> $is_side,
				'U_TOPIC'	=> append_sid("{$this->phpbb_root_path}viewtopic.{$this->php_ext}", 'f=' . (int) $row['forum_id'] . '&amp;t=' . (int) $row['topic_id']),
			];
		}

		return $this->render('_placeholder_topics.html', 'portal_placeholder_topics', $topics);
	}

	/**
	* Render a template file
	*
	* @param string	$file	Name of the file
	* @param string	$block	Name of the block
	* @param array	$rows	Template variables of the rows
	*
	* @return string HTML code
	*/
	protected function render($file, $block, $rows)
	{
		$this->template->assign_block_vars_array($block, $rows);
		$this->template->set_filenames([$block => '@board3_portal/portal/modules/' . $file]);
		$html = $this->template->assign_display($block);
		$this->template->destroy_block_vars($block);

		return trim($html, " \n\r\t\v\x00");
	}
}
