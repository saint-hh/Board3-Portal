<?php
/**
*
* @package Board3 Portal v3.3
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\portal\modules;

/**
 * Runs the code of modules. Errors of a module must neither affect the portal nor the board.
 */
class guard
{
	/** @var int Time in seconds until the same error is logged again */
	const LOG_TIME = 86400;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var \phpbb\template\twig\environment */
	protected $twig;

	/** @var \phpbb\user */
	protected $user;

	/** @var string phpBB root path */
	protected $phpbb_root_path;

	/** @var string Error of the last call, empty if there was none */
	protected $error = '';

	/**
	* Constructor
	*
	* @param \phpbb\cache\driver\driver_interface	$cache				Cache
	* @param \phpbb\db\driver\driver_interface		$db					Database driver
	* @param \phpbb\log\log_interface				$log				Log
	* @param \phpbb\template\twig\environment		$twig				Twig environment
	* @param \phpbb\user							$user				User object
	* @param string									$phpbb_root_path	phpBB root path
	*/
	public function __construct($cache, $db, $log, $twig, $user, $phpbb_root_path)
	{
		$this->cache = $cache;
		$this->db = $db;
		$this->log = $log;
		$this->twig = $twig;
		$this->user = $user;
		$this->phpbb_root_path = $phpbb_root_path;
	}

	/**
	* Run code of a module. SQL errors do not stop the page, they are handled like all other errors.
	*
	* @param callable	$callback	Code to run
	* @param string		$name		Class name of the module for the log
	*
	* @return mixed Return value of the code, null if there was an error
	*/
	public function run(callable $callback, $name)
	{
		$this->error = '';
		$result = null;

		$this->db->sql_return_on_error(true);
		try
		{
			$result = $callback();
			$this->check_sql_error();
		}
		catch (\Throwable $exception)
		{
			$this->error = $this->db->get_sql_error_triggered() ? $this->get_sql_message() : $this->get_message($exception);
			$result = null;
		}
		$this->db->sql_return_on_error(false);

		if ($this->error !== '')
		{
			$this->report($name, $this->error);
		}

		return $result;
	}

	/**
	* Get the error of the last call
	*
	* @return string Message, empty if there was no error
	*/
	public function get_error()
	{
		return $this->error;
	}

	/**
	* Stop the module if there was an SQL error
	*
	* @throws \RuntimeException If there was an SQL error
	*/
	public function check_sql_error()
	{
		if ($this->db->get_sql_error_triggered())
		{
			throw new \RuntimeException($this->get_sql_message());
		}
	}

	/**
	* Get the message of the last SQL error
	*
	* @return string Message
	*/
	protected function get_sql_message()
	{
		$sql_error = $this->db->get_sql_error_returned();

		return 'SQL ERROR: ' . ($sql_error['message'] ?? '') . ' [' . ($sql_error['code'] ?? '') . ']';
	}

	/**
	* Load a template to make sure that it exists and that there are no syntax errors.
	* The template engine keeps it, so this does not take additional time.
	*
	* @param string $template_file Name of the template
	*
	* @throws \Twig\Error\Error If the template can't be used
	*/
	public function load_template($template_file)
	{
		if (strpos($template_file, '@') !== 0)
		{
			$template_file = '@board3_portal/' . $template_file;
		}

		$this->twig->loadTemplate($template_file);
	}

	/**
	* Get a message for an exception without the path of the board
	*
	* @param \Throwable $exception Exception
	*
	* @return string Message
	*/
	public function get_message(\Throwable $exception)
	{
		$root_path = rtrim((string) realpath($this->phpbb_root_path), '\\/') . DIRECTORY_SEPARATOR;

		return str_replace($root_path, '', $exception->getMessage() . ' (' . $exception->getFile() . ':' . $exception->getLine() . ')');
	}

	/**
	* Add an error to the log, the same one only once a day
	*
	* @param string $name		Class name or service of the module
	* @param string $message	Message
	*/
	public function report($name, $message)
	{
		$key = '_board3_portal_error_' . hash('sha256', $name . $message);

		if ($this->cache->get($key) !== false)
		{
			return;
		}

		$this->cache->put($key, true, self::LOG_TIME);
		$this->log->add('critical', $this->user->data['user_id'] ?? ANONYMOUS, $this->user->ip, 'LOG_PORTAL_MODULE_ERROR', false, [
			utf8_htmlspecialchars($name),
			utf8_htmlspecialchars($message),
		]);
	}
}
