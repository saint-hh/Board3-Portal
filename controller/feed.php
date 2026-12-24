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
use Symfony\Component\HttpFoundation\Response;

/**
* New posts of the board as a list of cards
*/
class feed
{
	/** Topics that are loaded at once */
	const TOPICS_PER_PAGE = 10;

	/** Length of the text of a card */
	const EXCERPT_LENGTH = 220;

	/** The exact number of unread topics is not interesting above this number */
	const MAX_COUNT = 99;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $controller_helper;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \board3\portal\controller\helper */
	protected $portal_helper;

	/** @var \board3\portal\includes\modules_helper */
	protected $modules_helper;

	/** @var \board3\portal\portal\post_content */
	protected $post_content;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string phpBB root path */
	protected $phpbb_root_path;

	/** @var string PHP file extension */
	protected $php_ext;

	/**
	* Constructor
	*
	* @param \phpbb\auth\auth						$auth				phpBB auth object
	* @param \phpbb\config\config					$config				phpBB config
	* @param \phpbb\controller\helper				$controller_helper	phpBB controller helper
	* @param \phpbb\db\driver\driver_interface		$db					Database driver
	* @param \phpbb\language\language				$language			Language
	* @param \board3\portal\controller\helper		$portal_helper		Controller helper of the portal
	* @param \board3\portal\includes\modules_helper	$modules_helper		Modules helper
	* @param \board3\portal\portal\post_content		$post_content		Content of posts
	* @param \phpbb\request\request_interface		$request			Request object
	* @param \phpbb\template\template				$template			Template object
	* @param \phpbb\user							$user				User object
	* @param string									$phpbb_root_path	phpBB root path
	* @param string									$php_ext			PHP file extension
	*/
	public function __construct($auth, $config, $controller_helper, $db, $language, $portal_helper, $modules_helper, $post_content, $request, $template, $user, $phpbb_root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->controller_helper = $controller_helper;
		$this->db = $db;
		$this->language = $language;
		$this->portal_helper = $portal_helper;
		$this->modules_helper = $modules_helper;
		$this->post_content = $post_content;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->php_ext = $php_ext;
	}

	/**
	* Show the cards
	*
	* @param string $tab Topics that should be shown, empty for the default ones
	*
	* @return Response
	*/
	public function handle($tab)
	{
		$this->portal_helper->run_initial_tasks();

		$tabs = $this->get_tabs();
		if (!isset($tabs[$tab]))
		{
			$tab = key($tabs);
		}

		$start = max(0, $this->request->variable('start', 0));

		// One more topic is needed to know whether there is another page
		$topic_ids = $this->get_topic_ids($tab, self::TOPICS_PER_PAGE + 1, $start);
		$has_more = count($topic_ids) > self::TOPICS_PER_PAGE;
		$this->assign_topics(array_slice($topic_ids, 0, self::TOPICS_PER_PAGE));

		foreach ($tabs as $name => $title)
		{
			$this->template->assign_block_vars('portal_feed_tabs', [
				'TITLE'			=> $this->language->lang($title),
				'U_TAB'			=> $this->controller_helper->route('board3_portal_feed_controller', ['tab' => $name]),
				'S_SELECTED'	=> $name === $tab,
			]);
		}

		$this->template->assign_vars([
			'S_PORTAL_FEED'			=> true,
			'S_PORTAL_FEED_UNREAD'	=> $tab === 'unread',
			'U_PORTAL_FEED_MORE'	=> $has_more ? $this->controller_helper->route('board3_portal_feed_controller', ['tab' => $tab, 'start' => $start + self::TOPICS_PER_PAGE]) : '',
			'U_PORTAL_FEED_ALL'		=> $this->controller_helper->route('board3_portal_feed_controller', ['tab' => 'recent']),
			'U_PORTAL_MARK_ALL'		=> ($tab === 'unread' && count($topic_ids)) ? append_sid("{$this->phpbb_root_path}index.{$this->php_ext}", 'hash=' . generate_link_hash('global') . '&amp;mark=forums&amp;mark_time=' . time()) : '',
		]);

		// The next cards are added to the page by JavaScript
		if ($start && $this->request->is_ajax())
		{
			$this->template->set_filenames(['body' => 'portal/feed_topics.html']);

			return new Response($this->template->assign_display('body'));
		}

		return $this->controller_helper->render('portal/feed_body.html', $this->language->lang('PORTAL_FEED'));
	}

	/**
	* Get the number of unread topics
	*
	* @return JsonResponse
	*/
	public function count()
	{
		$count = 0;

		if ($this->user->data['is_registered'] && $this->auth->acl_get('u_view_portal') && $this->config['board3_enable'])
		{
			$count = count($this->get_topic_ids('unread', self::MAX_COUNT + 1));
		}

		return new JsonResponse(['count' => $count]);
	}

	/**
	* Mark a topic as read
	*
	* @param int $topic_id Topic ID
	*
	* @return JsonResponse
	*/
	public function mark_read($topic_id)
	{
		$forum_ids = array_map('intval', $this->modules_helper->get_readable_forums());

		if (!$this->user->data['is_registered'] || empty($forum_ids) || !check_link_hash($this->request->variable('hash', ''), 'board3_portal_read'))
		{
			return new JsonResponse(['success' => false], 403);
		}

		$sql = 'SELECT forum_id, topic_last_post_time
			FROM ' . TOPICS_TABLE . '
			WHERE topic_id = ' . (int) $topic_id . '
				AND ' . $this->db->sql_in_set('forum_id', $forum_ids);
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if ($row)
		{
			markread('topic', $row['forum_id'], $topic_id, $row['topic_last_post_time']);
		}

		return new JsonResponse(['success' => (bool) $row]);
	}

	/**
	* Get the tabs that are available for the user
	*
	* @return array Names of the tabs and their language keys, the first one is the default tab
	*/
	protected function get_tabs()
	{
		$tabs = [];

		if ($this->user->data['is_registered'])
		{
			$tabs = [
				'unread'	=> 'PORTAL_FEED_UNREAD',
				'own'		=> 'PORTAL_FEED_OWN',
				'watched'	=> 'PORTAL_FEED_WATCHED',
			];
		}

		return $tabs + ['recent' => 'PORTAL_FEED_RECENT'];
	}

	/**
	* Get the topics of a tab
	*
	* @param string	$tab	Name of the tab
	* @param int	$limit	Maximum number of topics
	* @param int	$start	Number of topics to skip
	*
	* @return array Topic IDs, the topic with the newest post is the first one
	*/
	protected function get_topic_ids($tab, $limit, $start = 0)
	{
		$forum_sql = $this->modules_helper->get_forum_sql('', false, 't.forum_id');
		if (!$forum_sql)
		{
			return [];
		}

		$user_id = (int) $this->user->data['user_id'];
		$where = $forum_sql . '
			AND t.topic_visibility = ' . ITEM_APPROVED . '
			AND t.topic_status <> ' . ITEM_MOVED;

		if ($tab === 'unread')
		{
			return array_keys(get_unread_topics($user_id, 'AND ' . $where, '', $limit, $start));
		}

		$sql_ary = [
			'SELECT'	=> 't.topic_id, t.topic_last_post_time',
			'FROM'		=> [TOPICS_TABLE => 't'],
			'WHERE'		=> $where,
			'ORDER_BY'	=> 't.topic_last_post_time DESC, t.topic_id DESC',
		];

		if ($tab === 'own' && $this->config['load_db_track'])
		{
			$sql_ary['FROM'][TOPICS_POSTED_TABLE] = 'tp';
			$sql_ary['WHERE'] .= ' AND tp.topic_id = t.topic_id
				AND tp.topic_posted = 1
				AND tp.user_id = ' . (int) $user_id;
		}
		else if ($tab === 'own')
		{
			$sql_ary['WHERE'] .= ' AND t.topic_poster = ' . (int) $user_id;
		}
		else if ($tab === 'watched')
		{
			$sql_ary['LEFT_JOIN'] = [
				[
					'FROM'	=> [TOPICS_WATCH_TABLE => 'tw'],
					'ON'	=> 'tw.topic_id = t.topic_id AND tw.user_id = ' . $user_id,
				],
				[
					'FROM'	=> [FORUMS_WATCH_TABLE => 'fw'],
					'ON'	=> 'fw.forum_id = t.forum_id AND fw.user_id = ' . $user_id,
				],
				[
					'FROM'	=> [BOOKMARKS_TABLE => 'b'],
					'ON'	=> 'b.topic_id = t.topic_id AND b.user_id = ' . $user_id,
				],
			];
			$sql_ary['WHERE'] .= ' AND (tw.topic_id IS NOT NULL OR fw.forum_id IS NOT NULL OR b.topic_id IS NOT NULL)';
		}

		$topic_ids = [];
		$result = $this->db->sql_query_limit($this->db->sql_build_query('SELECT_DISTINCT', $sql_ary), $limit, $start);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$topic_ids[] = (int) $row['topic_id'];
		}
		$this->db->sql_freeresult($result);

		return $topic_ids;
	}

	/**
	* Assign the cards of topics
	*
	* @param array $topic_ids Topic IDs
	*/
	protected function assign_topics($topic_ids)
	{
		if (empty($topic_ids))
		{
			return;
		}

		$sql_ary = [
			'SELECT'	=> 't.topic_id, t.topic_title, t.topic_status, t.topic_posts_approved, t.topic_last_poster_id, t.topic_last_poster_name, t.topic_last_poster_colour, t.topic_last_post_id, t.topic_first_post_id, t.topic_last_post_time,
							f.forum_id, f.forum_name, f.forum_status,
							p.post_id, p.post_text, p.post_attachment, p.bbcode_uid, p.bbcode_bitfield, p.enable_bbcode, p.enable_smilies, p.enable_magic_url,
							u.user_avatar, u.user_avatar_type, u.user_avatar_width, u.user_avatar_height',
			'FROM'		=> [
				TOPICS_TABLE	=> 't',
				FORUMS_TABLE	=> 'f',
				POSTS_TABLE		=> 'p',
				USERS_TABLE		=> 'u',
			],
			'WHERE'		=> $this->db->sql_in_set('t.topic_id', $topic_ids) . '
				AND f.forum_id = t.forum_id
				AND p.post_id = t.topic_last_post_id
				AND u.user_id = p.poster_id',
		];
		$rows = [];
		$result = $this->db->sql_query($this->db->sql_build_query('SELECT', $sql_ary));
		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[$row['topic_id']] = $row;
		}
		$this->db->sql_freeresult($result);

		$unread = get_unread_topics(false, 'AND ' . $this->db->sql_in_set('t.topic_id', $topic_ids), '', count($topic_ids));
		$attachments = $this->post_content->get_attachments($rows);
		$read_hash = generate_link_hash('board3_portal_read');
		$viewtopic = "{$this->phpbb_root_path}viewtopic.{$this->php_ext}";

		// Keep the order of the topics
		foreach (array_intersect($topic_ids, array_keys($rows)) as $topic_id)
		{
			$row = $rows[$topic_id];
			$is_unread = $this->user->data['is_registered'] && isset($unread[$topic_id]);
			$is_locked = $row['topic_status'] == ITEM_LOCKED || $row['forum_status'] == ITEM_LOCKED;
			$can_reply = $this->auth->acl_get('f_reply', $row['forum_id']) && (!$is_locked || $this->auth->acl_get('m_edit', $row['forum_id']));

			$this->template->assign_block_vars('portal_feed', [
				'TOPIC_ID'		=> $topic_id,
				'TITLE'			=> censor_text($row['topic_title']),
				'AUTHOR'		=> get_username_string('no_profile', $row['topic_last_poster_id'], $row['topic_last_poster_name'], $row['topic_last_poster_colour']),
				'INITIAL'		=> utf8_htmlspecialchars(utf8_strtoupper(utf8_substr(html_entity_decode($row['topic_last_poster_name'], ENT_QUOTES, 'UTF-8'), 0, 1))),
				'AVATAR'		=> $this->user->optionget('viewavatars') ? phpbb_get_user_avatar($row) : '',
				'TIME'			=> $this->user->format_date($row['topic_last_post_time']),
				'FORUM_NAME'	=> $row['forum_name'],
				'EXCERPT'		=> $this->post_content->get_excerpt($row, self::EXCERPT_LENGTH),
				'U_IMAGE'		=> $this->post_content->get_first_image($row, $attachments[$row['post_id']] ?? [], false),
				'REPLIES'		=> max(0, $row['topic_posts_approved'] - 1),
				'S_UNREAD'		=> $is_unread,
				'S_REPLY'		=> $row['topic_last_post_id'] != $row['topic_first_post_id'],
				'S_LOCKED'		=> $is_locked,
				'U_TOPIC'		=> $is_unread ? append_sid($viewtopic, 't=' . $topic_id . '&amp;view=unread') . '#unread' : append_sid($viewtopic, 'p=' . $row['topic_last_post_id']) . '#p' . $row['topic_last_post_id'],
				'U_FORUM'		=> append_sid("{$this->phpbb_root_path}viewforum.{$this->php_ext}", 'f=' . $row['forum_id']),
				'U_REPLY'		=> $can_reply ? append_sid("{$this->phpbb_root_path}posting.{$this->php_ext}", 'mode=reply&amp;f=' . $row['forum_id'] . '&amp;t=' . $topic_id) : '',
				'U_MARK_READ'	=> $is_unread ? $this->controller_helper->route('board3_portal_read_controller', ['topic_id' => $topic_id, 'hash' => $read_hash]) : '',
			]);
		}
	}
}
