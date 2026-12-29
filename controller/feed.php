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

	/** Tabs without the forums that are not interesting for the user */
	const FILTERED_TABS = ['unread', 'recent'];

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

	/** @var string Table with the forums users do not want to see */
	protected $feed_hide_table;

	/** @var array|null Forums the user does not want to see, null if they have not been loaded yet */
	protected $hidden_forums;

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
	* @param string									$feed_hide_table	Table with the forums users do not want to see
	* @param string									$phpbb_root_path	phpBB root path
	* @param string									$php_ext			PHP file extension
	*/
	public function __construct($auth, $config, $controller_helper, $db, $language, $portal_helper, $modules_helper, $post_content, $request, $template, $user, $feed_hide_table, $phpbb_root_path, $php_ext)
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
		$this->feed_hide_table = $feed_hide_table;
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
		$hidden_forums = in_array($tab, self::FILTERED_TABS) ? $this->get_hidden_forums() : [];

		// One more topic is needed to know whether there is another page
		$topic_ids = $this->get_topic_ids($tab, self::TOPICS_PER_PAGE + 1, $start);
		$has_more = count($topic_ids) > self::TOPICS_PER_PAGE;
		$this->assign_topics(array_slice($topic_ids, 0, self::TOPICS_PER_PAGE));

		foreach ($tabs as $name => $title)
		{
			$this->template->assign_block_vars('portal_feed_tabs', [
				'NAME'			=> $name,
				'TITLE'			=> $this->language->lang($title),
				'U_TAB'			=> $this->controller_helper->route('board3_portal_feed_controller', ['tab' => $name]),
				'S_SELECTED'	=> $name === $tab,
				'S_UNREAD'		=> $name === 'unread',
			]);
		}

		if (in_array($tab, self::FILTERED_TABS))
		{
			$this->assign_filter($hidden_forums);
		}
		$this->template->assign_vars([
			'S_PORTAL_FEED'			=> true,
			'S_PORTAL_FEED_UNREAD'	=> $tab === 'unread',
			'S_PORTAL_FEED_FILTER'	=> $this->user->data['is_registered'] && in_array($tab, self::FILTERED_TABS),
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
	* Watch a topic or stop watching it
	*
	* @param int $topic_id Topic ID
	*
	* @return JsonResponse
	*/
	public function watch($topic_id)
	{
		$forum_ids = array_map('intval', $this->modules_helper->get_readable_forums());

		if (!$this->can_watch() || empty($forum_ids) || !$this->is_valid_request('board3_portal_watch'))
		{
			return new JsonResponse(['success' => false], 403);
		}

		$sql = 'SELECT topic_id
			FROM ' . TOPICS_TABLE . '
			WHERE topic_id = ' . (int) $topic_id . '
				AND topic_visibility = ' . ITEM_APPROVED . '
				AND ' . $this->db->sql_in_set('forum_id', $forum_ids);
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$row)
		{
			return new JsonResponse(['success' => false], 404);
		}

		$watch = $this->request->variable('watch', false);

		$this->db->sql_transaction('begin');
		$sql = 'DELETE FROM ' . TOPICS_WATCH_TABLE . '
			WHERE topic_id = ' . (int) $topic_id . '
				AND user_id = ' . (int) $this->user->data['user_id'];
		$this->db->sql_query($sql);

		if ($watch)
		{
			$sql = 'INSERT INTO ' . TOPICS_WATCH_TABLE . ' ' . $this->db->sql_build_array('INSERT', [
				'topic_id'		=> (int) $topic_id,
				'user_id'		=> (int) $this->user->data['user_id'],
				'notify_status'	=> NOTIFY_YES,
			]);
			$this->db->sql_query($sql);
		}
		$this->db->sql_transaction('commit');

		return new JsonResponse(['success' => true, 'watched' => $watch]);
	}

	/**
	* Save the forums that are not shown between the new posts
	*
	* @return JsonResponse
	*/
	public function save_filter()
	{
		if (!$this->user->data['is_registered'] || !$this->is_valid_request('board3_portal_filter'))
		{
			return new JsonResponse(['success' => false], 403);
		}

		$readable = array_map('intval', $this->modules_helper->get_readable_forums());
		$shown = $this->request->variable('show', [0]);

		// Forums without access at the moment keep their setting
		$hidden = array_merge(array_diff($this->get_hidden_forums(), $readable), array_diff($readable, $shown));
		$hidden = $this->remove_other_forums($hidden);
		$user_id = (int) $this->user->data['user_id'];

		$this->db->sql_transaction('begin');
		$sql = 'DELETE FROM ' . $this->feed_hide_table . '
			WHERE user_id = ' . $user_id;
		$this->db->sql_query($sql);

		$this->db->sql_multi_insert($this->feed_hide_table, array_map(function ($forum_id) use ($user_id) {
			return ['user_id' => $user_id, 'forum_id' => $forum_id];
		}, array_values(array_unique($hidden))));
		$this->db->sql_transaction('commit');

		return new JsonResponse(['success' => true]);
	}

	/**
	* Get the forums in which the user is able to start a topic
	*
	* @return JsonResponse
	*/
	public function forums()
	{
		if (!$this->user->data['is_registered'] || !$this->auth->acl_get('u_view_portal') || !$this->config['board3_enable'])
		{
			return new JsonResponse(['forums' => []], 403);
		}

		$forum_ids = array_intersect($this->modules_helper->get_readable_forums(), array_keys($this->auth->acl_getf('f_post', true)));
		$forums = [];

		foreach ($this->get_forums($forum_ids, true) as $forum)
		{
			$forums[] = [
				'id'		=> $forum['selectable'] ? (int) $forum['forum_id'] : 0,
				'name'		=> html_entity_decode($forum['forum_name'], ENT_QUOTES, 'UTF-8'),
				'level'		=> $forum['level'],
				'url'		=> $forum['selectable'] ? append_sid(generate_board_url() . "/posting.{$this->php_ext}", 'mode=post&f=' . (int) $forum['forum_id'], false) : '',
			];
		}

		return new JsonResponse(['forums' => $forums]);
	}

	/**
	* Check the hash of a request that changes data
	*
	* @param string $name Name of the hash
	*
	* @return bool True if the request has been sent by a page of the portal, false if not
	*/
	protected function is_valid_request($name)
	{
		return $this->request->server('REQUEST_METHOD') === 'POST' && check_link_hash($this->request->variable('hash', ''), $name);
	}

	/**
	* Check whether the user is able to watch topics
	*
	* @return bool True if the user is able to watch topics, false if not
	*/
	protected function can_watch()
	{
		return $this->user->data['is_registered'] && $this->config['allow_topic_notify'];
	}

	/**
	* Get the forums the user does not want to see between the new posts
	*
	* @return array Forum IDs
	*/
	protected function get_hidden_forums()
	{
		if (!$this->user->data['is_registered'])
		{
			return [];
		}

		if ($this->hidden_forums === null)
		{
			$sql = 'SELECT forum_id
				FROM ' . $this->feed_hide_table . '
				WHERE user_id = ' . (int) $this->user->data['user_id'];
			$result = $this->db->sql_query($sql);
			$this->hidden_forums = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'forum_id'));
			$this->db->sql_freeresult($result);
		}

		return $this->hidden_forums;
	}

	/**
	* Remove categories, links and forums that do not exist anymore
	*
	* @param array $forum_ids Forum IDs
	*
	* @return array Forum IDs
	*/
	protected function remove_other_forums($forum_ids)
	{
		if (empty($forum_ids))
		{
			return [];
		}

		$sql = 'SELECT forum_id
			FROM ' . FORUMS_TABLE . '
			WHERE forum_type = ' . FORUM_POST . '
				AND ' . $this->db->sql_in_set('forum_id', $forum_ids);
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return array_map('intval', array_column($rows, 'forum_id'));
	}

	/**
	* Get forums and the categories they belong to in the order of the index page
	*
	* @param array	$forum_ids	IDs of the forums that are needed
	* @param bool	$post		Whether locked forums should be removed
	*
	* @return array Database rows, selectable is false for categories and other parents, level is the depth
	*/
	protected function get_forums($forum_ids, $post = false)
	{
		$forum_ids = array_flip($forum_ids);
		$forums = $parents = [];

		$sql = 'SELECT forum_id, forum_name, forum_type, forum_status, left_id, right_id
			FROM ' . FORUMS_TABLE . '
			ORDER BY left_id';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			while ($parents && end($parents)['right_id'] < $row['left_id'])
			{
				array_pop($parents);
			}

			if ($row['forum_type'] == FORUM_POST && isset($forum_ids[$row['forum_id']]) && (!$post || $row['forum_status'] != ITEM_LOCKED || $this->auth->acl_get('m_edit', $row['forum_id'])))
			{
				// Parents are only shown if one of their forums is available
				$level = 0;
				foreach ($parents as $parent)
				{
					if ($this->auth->acl_get('f_list', $parent['forum_id']))
					{
						$forums += [$parent['forum_id'] => $parent + ['selectable' => false, 'level' => $level]];
						$level++;
					}
				}
				$forums[$row['forum_id']] = $row + ['selectable' => true, 'level' => $level];
			}
			$parents[] = $row;
		}
		$this->db->sql_freeresult($result);

		return $forums;
	}

	/**
	* Assign the forums that can be hidden
	*
	* @param array $hidden_forums Forum IDs that are hidden at the moment
	*/
	protected function assign_filter($hidden_forums)
	{
		if (!$this->user->data['is_registered'] || $this->request->is_ajax())
		{
			return;
		}

		$count = 0;
		foreach ($this->get_forums($this->modules_helper->get_readable_forums()) as $forum)
		{
			$is_hidden = $forum['selectable'] && in_array((int) $forum['forum_id'], $hidden_forums);
			$count += (int) $is_hidden;
			$this->template->assign_block_vars('portal_feed_forums', [
				'FORUM_ID'		=> (int) $forum['forum_id'],
				'FORUM_NAME'	=> $forum['forum_name'],
				'LEVEL'			=> $forum['level'],
				'S_SELECTABLE'	=> $forum['selectable'],
				'S_HIDDEN'		=> $is_hidden,
			]);
		}

		$this->template->assign_vars([
			'PORTAL_FEED_HIDDEN'	=> $count,
			'U_PORTAL_FILTER'		=> $this->controller_helper->route('board3_portal_filter_controller', ['hash' => generate_link_hash('board3_portal_filter')]),
		]);
	}

	/**
	* Get the topics that are watched by the user
	*
	* @param array $topic_ids Topic IDs
	*
	* @return array Topic IDs as keys
	*/
	protected function get_watched_topics($topic_ids)
	{
		if (!$this->can_watch())
		{
			return [];
		}

		$sql = 'SELECT topic_id
			FROM ' . TOPICS_WATCH_TABLE . '
			WHERE user_id = ' . (int) $this->user->data['user_id'] . '
				AND ' . $this->db->sql_in_set('topic_id', $topic_ids);
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return array_flip(array_column($rows, 'topic_id'));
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
		$hidden_forums = in_array($tab, self::FILTERED_TABS) ? $this->get_hidden_forums() : [];
		$forum_sql = $this->modules_helper->get_forum_sql(implode(',', $hidden_forums), true, 't.forum_id');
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
		$watched = $this->get_watched_topics($topic_ids);
		$can_watch = $this->can_watch();
		$read_hash = generate_link_hash('board3_portal_read');
		$watch_hash = $can_watch ? generate_link_hash('board3_portal_watch') : '';
		$board_url = generate_board_url();
		$viewtopic = "{$this->phpbb_root_path}viewtopic.{$this->php_ext}";

		// Keep the order of the topics
		foreach (array_intersect($topic_ids, array_keys($rows)) as $topic_id)
		{
			$row = $rows[$topic_id];
			$is_unread = $this->user->data['is_registered'] && isset($unread[$topic_id]);
			$is_locked = $row['topic_status'] == ITEM_LOCKED || $row['forum_status'] == ITEM_LOCKED;
			$can_reply = $this->auth->acl_get('f_reply', $row['forum_id']) && (!$is_locked || $this->auth->acl_get('m_edit', $row['forum_id']));

			$image = $this->post_content->get_first_image($row, $attachments[$row['post_id']] ?? [], false);
			$image_size = $image ? $this->post_content->get_first_image_size($row, $attachments[$row['post_id']] ?? []) : [0, 0];

			$this->template->assign_block_vars('portal_feed', [
				'TOPIC_ID'		=> $topic_id,
				'TITLE'			=> censor_text($row['topic_title']),
				'AUTHOR'		=> get_username_string('no_profile', $row['topic_last_poster_id'], $row['topic_last_poster_name'], $row['topic_last_poster_colour']),
				'INITIAL'		=> utf8_htmlspecialchars(utf8_strtoupper(utf8_substr(html_entity_decode($row['topic_last_poster_name'], ENT_QUOTES, 'UTF-8'), 0, 1))),
				'AVATAR'		=> $this->user->optionget('viewavatars') ? phpbb_get_user_avatar($row) : '',
				'TIME'			=> $this->user->format_date($row['topic_last_post_time']),
				'FORUM_NAME'	=> $row['forum_name'],
				'EXCERPT'		=> $this->post_content->get_excerpt($row, self::EXCERPT_LENGTH),
				'IMAGE_WIDTH'	=> $image_size[0],
				'IMAGE_HEIGHT'	=> $image_size[1],
				'U_IMAGE'		=> $image,
				'REPLIES'		=> max(0, $row['topic_posts_approved'] - 1),
				'S_UNREAD'		=> $is_unread,
				'S_WATCHED'		=> isset($watched[$topic_id]),
				'S_REPLY'		=> $row['topic_last_post_id'] != $row['topic_first_post_id'],
				'S_LOCKED'		=> $is_locked,
				'U_TOPIC'		=> $is_unread ? append_sid($viewtopic, 't=' . $topic_id . '&amp;view=unread') . '#unread' : append_sid($viewtopic, 'p=' . $row['topic_last_post_id']) . '#p' . $row['topic_last_post_id'],
				'U_FORUM'		=> append_sid("{$this->phpbb_root_path}viewforum.{$this->php_ext}", 'f=' . $row['forum_id']),
				'U_REPLY'		=> $can_reply ? append_sid("{$this->phpbb_root_path}posting.{$this->php_ext}", 'mode=reply&amp;f=' . $row['forum_id'] . '&amp;t=' . $topic_id) : '',
				// The session ID must not be shared
				'U_SHARE'		=> $board_url . "/viewtopic.{$this->php_ext}?t=" . $topic_id,
				'U_WATCH'		=> $can_watch ? $this->controller_helper->route('board3_portal_watch_controller', ['topic_id' => $topic_id, 'hash' => $watch_hash]) : '',
				'U_MARK_READ'	=> $is_unread ? $this->controller_helper->route('board3_portal_read_controller', ['topic_id' => $topic_id, 'hash' => $read_hash]) : '',
			]);
		}
	}
}
