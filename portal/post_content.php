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
* Extracts images and excerpts from posts
*/
class post_content
{
	/** @var int Larger images are not used instead of their thumbnail to save data */
	const MAX_FILESIZE = 2097152;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\textformatter\utils_interface */
	protected $text_formatter_utils;

	/** @var \phpbb\user */
	protected $user;

	/** @var string phpBB root path */
	protected $phpbb_root_path;

	/** @var string PHP file extension */
	protected $php_ext;

	/**
	* Constructor
	*
	* @param \phpbb\auth\auth						$auth					phpBB auth object
	* @param \phpbb\config\config					$config					phpBB config
	* @param \phpbb\db\driver\driver_interface		$db						Database driver
	* @param \phpbb\textformatter\utils_interface	$text_formatter_utils	Text formatter utilities
	* @param \phpbb\user							$user					phpBB user object
	* @param string									$phpbb_root_path		phpBB root path
	* @param string									$php_ext				PHP file extension
	*/
	public function __construct($auth, $config, $db, $text_formatter_utils, $user, $phpbb_root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->text_formatter_utils = $text_formatter_utils;
		$this->user = $user;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->php_ext = $php_ext;
	}

	/**
	* Check whether the user may see attachments of a forum
	*
	* @param int $forum_id Forum ID
	*
	* @return bool True if the user may see attachments, false if not
	*/
	public function can_view_attachments($forum_id)
	{
		return $this->config['allow_attachments'] && $this->auth->acl_get('u_download') && $this->auth->acl_get('f_download', $forum_id);
	}

	/**
	* Get the URL of the first image of a post. Attached images are preferred.
	*
	* @param array	$row		Database row of the post
	* @param array	$attachments	Attachments of the post
	* @param bool	$thumbnail	Whether the thumbnail of an attachment is sufficient
	*
	* @return string URL of the image (HTML escaped) or an empty string
	*/
	public function get_first_image($row, $attachments, $thumbnail = true)
	{
		if (!$this->user->optionget('viewimg'))
		{
			return '';
		}

		if ($row['post_attachment'] && $this->can_view_attachments($row['forum_id']))
		{
			$image = $this->get_first_attachment($attachments);

			if ($image)
			{
				return $this->get_attachment_url($image, $thumbnail);
			}
		}

		return $this->get_first_bbcode_image($row);
	}

	/**
	* Check whether an attachment is an image that browsers are able to display
	*
	* @param array $attachment Attachment data
	*
	* @return bool True if attachment is an image, false if not
	*/
	public function is_image($attachment)
	{
		return strpos($attachment['mimetype'], 'image/') === 0 && in_array(strtolower($attachment['extension']), ['gif', 'jpg', 'jpeg', 'png', 'webp']);
	}

	/**
	* Get URL of an attached image
	*
	* @param array	$attachment	Attachment data
	* @param bool	$thumbnail	Whether the thumbnail should be used if there is one
	*
	* @return string URL of the image
	*/
	public function get_attachment_url($attachment, $thumbnail = true)
	{
		$params = 'id=' . (int) $attachment['attach_id'] . (($thumbnail && $attachment['thumbnail']) ? '&amp;t=1' : '&amp;mode=view');

		return append_sid("{$this->phpbb_root_path}download/file.{$this->php_ext}", $params);
	}

	/**
	* Check whether the original of an attached image should be used where the thumbnail would be blurred
	*
	* @param array $attachment Attachment data
	*
	* @return bool True if the original should be used, false if the thumbnail is the better choice
	*/
	public function use_original($attachment)
	{
		return !$attachment['thumbnail'] || $attachment['filesize'] <= self::MAX_FILESIZE;
	}

	/**
	* Get the URL of the original if get_first_image() returns a thumbnail
	*
	* @param array	$row		Database row of the post
	* @param array	$attachments	Attachments of the post
	*
	* @return string URL of the image (HTML escaped) or an empty string if there is no better image
	*/
	public function get_large_image($row, $attachments)
	{
		if (!$this->user->optionget('viewimg') || !$row['post_attachment'] || !$this->can_view_attachments($row['forum_id']))
		{
			return '';
		}

		$image = $this->get_first_attachment($attachments);

		return ($image && $image['thumbnail'] && $this->use_original($image)) ? $this->get_attachment_url($image, false) : '';
	}

	/**
	* Get the size of the original that get_first_image() returns, the browser can reserve the space for it
	*
	* @param array	$row		Database row of the post
	* @param array	$attachments	Attachments of the post
	*
	* @return array Width and height, both are 0 if the size is unknown, e.g. for images of other websites
	*/
	public function get_first_image_size($row, $attachments)
	{
		$image = ($row['post_attachment'] && $this->can_view_attachments($row['forum_id'])) ? $this->get_first_attachment($attachments) : [];
		$file = $image ? $this->phpbb_root_path . $this->config['upload_path'] . '/' . utf8_basename($image['physical_filename']) : '';
		$size = ($file && is_readable($file)) ? @getimagesize($file) : false;

		if (!$size)
		{
			return [0, 0];
		}

		// Browsers rotate photos of phones
		if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data'))
		{
			$exif = @exif_read_data($file);

			if (!empty($exif['Orientation']) && $exif['Orientation'] >= 5)
			{
				return [$size[1], $size[0]];
			}
		}

		return [$size[0], $size[1]];
	}

	/**
	* Get the image that has been attached first
	*
	* @param array $attachments Attachments of a post
	*
	* @return array Attachment data, empty if there is no image
	*/
	protected function get_first_attachment($attachments)
	{
		$images = array_filter($attachments, [$this, 'is_image']);

		if (empty($images))
		{
			return [];
		}

		// The first uploaded image has got the lowest ID
		$image_ids = array_map('intval', array_column($images, 'attach_id'));
		array_multisort($image_ids, SORT_NUMERIC, $images);

		return $images[0];
	}

	/**
	* Get a plain text excerpt of a post
	*
	* @param array	$row	Database row of the post
	* @param int	$length	Maximum length of the text
	*
	* @return string HTML escaped text
	*/
	public function get_excerpt($row, $length)
	{
		if ($length < 1)
		{
			return '';
		}

		// Quotes, code and attachments are of no use without their context, but they are better than nothing
		foreach ([['attachment', 'quote', 'code'], ['attachment', 'quote'], ['attachment']] as $bbcodes)
		{
			$text = $this->get_plain_text($row, $bbcodes);

			if ($text !== '')
			{
				break;
			}
		}

		if (utf8_strlen($text) > $length)
		{
			$text = rtrim(utf8_substr($text, 0, $length), " \n\r\t\v\x00") . '…';
		}

		return utf8_htmlspecialchars($text);
	}

	/**
	* Get the text of a post without HTML
	*
	* @param array $row		Database row of the post
	* @param array $bbcodes	BBCodes that are removed including their content
	*
	* @return string Text, not HTML escaped
	*/
	protected function get_plain_text($row, $bbcodes)
	{
		if (preg_match('#^<[rt][ >]#', $row['post_text']))
		{
			foreach ($bbcodes as $bbcode)
			{
				$row['post_text'] = $this->text_formatter_utils->remove_bbcode($row['post_text'], $bbcode);
			}
		}

		// Use the rendered text, extensions might hide parts of it from the user
		$text = preg_replace('#<(script|style)\b.*?</\1>#is', '', $this->render($row));
		// Title of code boxes including the link to select the code
		$text = preg_replace('#(<div class="codebox">)\s*<p>.*?</p>#is', '$1', $text);
		$text = strip_tags(preg_replace('#<(?:br|/p|/div|/li|/dd|/dt|/h\d)\b[^>]*>#i', ' ', $text));

		return trim(preg_replace('#\s+#u', ' ', html_entity_decode($text, ENT_QUOTES, 'UTF-8')), " \n\r\t\v\x00");
	}

	/**
	* Get attachments of posts
	*
	* @param array $rows Database rows of the posts
	*
	* @return array Attachments grouped by post ID
	*/
	public function get_attachments($rows)
	{
		$post_ids = $attachments = [];
		foreach ($rows as $row)
		{
			if ($row['post_attachment'] && $this->can_view_attachments($row['forum_id']))
			{
				$post_ids[] = (int) $row['post_id'];
			}
		}

		if (empty($post_ids))
		{
			return [];
		}

		$sql = 'SELECT attach_id, post_msg_id, physical_filename, mimetype, extension, thumbnail
			FROM ' . ATTACHMENTS_TABLE . '
			WHERE ' . $this->db->sql_in_set('post_msg_id', $post_ids) . '
				AND in_message = 0
				AND is_orphan = 0';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$attachments[$row['post_msg_id']][] = $row;
		}
		$this->db->sql_freeresult($result);

		return $attachments;
	}

	/**
	* Get the URL of the first image that was added by BBCode
	*
	* @param array $row Database row of the post
	*
	* @return string URL of the image (HTML escaped) or an empty string
	*/
	protected function get_first_bbcode_image($row)
	{
		// Do not render posts without images
		if (stripos($row['post_text'], '[img') === false)
		{
			return '';
		}

		// Use the rendered text, extensions might hide parts of it from the user
		preg_match_all('#<img\b[^>]*>#i', $this->render($row), $images);
		foreach ($images[0] as $image)
		{
			if (strpos($image, 'postimage') !== false && preg_match('#\bsrc="(https?://[^"]+)"#i', $image, $match))
			{
				return utf8_htmlspecialchars(html_entity_decode($match[1], ENT_QUOTES, 'UTF-8'));
			}
		}

		return '';
	}

	/**
	* Render text of a post
	*
	* @param array $row Database row of the post
	*
	* @return string HTML code
	*/
	protected function render($row)
	{
		$flags = ($row['enable_bbcode'] ? OPTION_FLAG_BBCODE : 0) + ($row['enable_smilies'] ? OPTION_FLAG_SMILIES : 0) + ($row['enable_magic_url'] ? OPTION_FLAG_LINKS : 0);

		return generate_text_for_display($row['post_text'], $row['bbcode_uid'], $row['bbcode_bitfield'], $flags);
	}
}
