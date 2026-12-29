<?php
/**
*
* @package Board3 Portal v2.4
* @copyright (c) 2026 Board3 Group ( www.board3.de )
* @license GNU General Public License, version 2 (GPL-2.0-only)
*
*/

namespace board3\portal\modules;

/**
* @package Calendar
*/
class calendar extends module_base
{
	/**
	* Allowed columns: Just sum up your options (Exp: left + right = 10)
	* top		1
	* left		2
	* center	4
	* right		8
	* bottom	16
	*/
	public $columns = 10;

	/**
	* Default modulename
	*/
	public $name = 'PORTAL_CALENDAR';

	/**
	* Default module-image:
	* file must be in "{T_THEME_PATH}/images/portal/"
	*/
	public $image_src = 'portal_calendar.png';

	/**
	* Default Font Awesome icon
	*/
	public $fa_icon = 'fa-calendar';

	/**
	* module-language file
	* file must be in "language/{$user->lang}/mods/portal/"
	*/
	public $language = 'portal_calendar_module';

	/**
	* custom acp template
	* file must be in "adm/style/portal/"
	*/
	public $custom_acp_tpl = 'acp_portal_calendar';

	/**
	* additional variables
	*/
	protected $mini_cal_fdow;
	protected $mini_cal_month;

	/**
	* User datetime object
	*/
	protected $time;

	/**
	* constants
	*/
	const TIME_DAY = 86400;
	const DAYS_PER_WEEK = 6; // indexes start at 0
	const MONTHS_PER_YEAR = 12;
	const MAX_MONTH_OFFSET = 1200; // 100 years in either direction

	/** @var int year in numeric format (YYYY) */
	protected $dateYYYY;

	/** @var int month in numeric format (MM) */
	protected $dateMM;

	/** @var int day in numeric format (DD) */
	protected $dateDD;

	/** @var string extended month (e.g. February) */
	protected $ext_dateMM;

	/** @var int count of days in month */
	protected $daysMonth;

	/** @var int timestamp */
	protected $stamp;

	/** @var array return array s.a. */
	protected $day;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var string PHP file extension */
	protected $php_ext;

	/** @var string phpBB root path */
	protected $phpbb_root_path;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\path_helper */
	protected $path_helper;

	/** @var string Portal root path */
	protected $portal_root_path;

	/** @var \phpbb\log\log phpBB log */
	protected $log;

	/** @var \board3\portal\includes\modules_helper */
	protected $modules_helper;

	/**
	* Construct a calendar object
	*
	* @param \phpbb\config\config $config phpBB config
	* @param \board3\portal\includes\modules_helper $modules_helper Modules helper
	* @param \phpbb\template\template $template phpBB template
	* @param \phpbb\db\driver\driver_interface $db Database driver
	* @param \phpbb\request\request_interface $request phpBB request
	* @param string $phpEx php file extension
	* @param string $phpbb_root_path phpBB root path
	* @param \phpbb\user $user phpBB user object
	* @param \phpbb\path_helper $path_helper phpBB path helper
	* @param \phpbb\log\log $log phpBB log object
	*/
	public function __construct($config, $modules_helper, $template, $db, $request, $phpbb_root_path, $phpEx, $user, $path_helper, $log)
	{
		$this->config = $config;
		$this->modules_helper = $modules_helper;
		$this->template = $template;
		$this->db = $db;
		$this->request = $request;
		$this->php_ext = $phpEx;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->user = $user;
		$this->path_helper = $path_helper;
		$this->log = $log;
		$this->portal_root_path = $this->path_helper->get_web_root_path() . $this->phpbb_root_path . 'ext/board3/portal/';
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_side($module_id)
	{
		$portal_config = obtain_portal_config();

		// 0 = Sunday first - 1 = Monday first. ;-)
		if ($this->config['board3_sunday_first_' . $module_id])
		{
			$this->mini_cal_fdow = 0;
		}
		else
		{
			$this->mini_cal_fdow = 1;
		}

		// get the calendar month
		$this->mini_cal_month = 0;
		if ($this->request->is_set('m' . $module_id))
		{
			// Limit the offset, get_month() iterates over it and extreme values would never terminate
			$this->mini_cal_month = max(-self::MAX_MONTH_OFFSET, min(self::MAX_MONTH_OFFSET, $this->request->variable('m' . $module_id, 0)));
		}

		// initialise some variables
		$this->time = $this->user->create_datetime();
		$now = phpbb_gmgetdate($this->time->getTimestamp() + $this->time->getOffset());
		$today_timestamp = $now[0];
		$mini_cal_today = date('Ymd', $today_timestamp);
		$this->stamp = (int) $today_timestamp;
		$s_cal_month = ($this->mini_cal_month != 0) ? $this->mini_cal_month . ' month' : $mini_cal_today;
		$this->get_month($s_cal_month);
		$mini_cal_count = $this->mini_cal_fdow;
		$mini_cal_this_year = $this->dateYYYY;
		$mini_cal_this_month = $this->dateMM;
		$mini_cal_month_days = $this->daysMonth;

		// output our general calendar bits
		$down = $this->mini_cal_month - 1;
		$up = $this->mini_cal_month + 1;
		$today_month = ($this->mini_cal_month != 0) ? $this->modules_helper->portal_url('#minical' . $module_id) : '';
		$prev_month = '<a href="' . $this->modules_helper->portal_url("m$module_id=$down#minical$module_id") . '" rel="nofollow"><i class="fa fa-chevron-left" aria-hidden="true" title="' . $this->user->lang['VIEW_PREVIOUS_MONTH'] . '"></i></a>';
		$next_month = '<a href="' . $this->modules_helper->portal_url("m$module_id=$up#minical$module_id") . '" rel="nofollow"><i class="fa fa-chevron-right" aria-hidden="true" title="' . $this->user->lang['VIEW_NEXT_MONTH'] . '"></i></a>';

		$this->template->assign_block_vars('minical', [
			'S_SUNDAY_FIRST'	=> ($this->config['board3_sunday_first_' . $module_id]) ? true : false,
			'L_MINI_CAL_MONTH'	=> (($this->config['board3_long_month_' . $module_id]) ? $this->user->lang['mini_cal']['long_month'][$this->day[0][1]] : $this->user->lang['mini_cal']['month'][$this->day[0][1]]) . " " . $this->day[0][2],
			'L_MINI_CAL_SUN'	=> '<span style="color: ' . $this->config['board3_calendar_sunday_color_' . $module_id] . ';">' . $this->user->lang['mini_cal']['day'][1] . '</span>',
			'L_MINI_CAL_MON'	=> $this->user->lang['mini_cal']['day'][2],
			'L_MINI_CAL_TUE'	=> $this->user->lang['mini_cal']['day'][3],
			'L_MINI_CAL_WED'	=> $this->user->lang['mini_cal']['day'][4],
			'L_MINI_CAL_THU'	=> $this->user->lang['mini_cal']['day'][5],
			'L_MINI_CAL_FRI'	=> $this->user->lang['mini_cal']['day'][6],
			'L_MINI_CAL_SAT'	=> $this->user->lang['mini_cal']['day'][7],
			'U_PREV_MONTH'		=> $prev_month,
			'U_NEXT_MONTH'		=> $next_month,
			'S_DISPLAY_EVENTS'	=> ($this->config['board3_display_events_' . $module_id]) ? true : false,
			'MONTH'				=> $this->user->lang['mini_cal'][$this->config['board3_long_month_' . $module_id] ? 'long_month' : 'month'][$this->day[0][1]] . ' ' . $this->day[0][2],
			'SUNDAY_COLOR'		=> $this->get_color('board3_calendar_sunday_color_' . $module_id),
			'TODAY_COLOR'		=> $this->get_color('board3_calendar_today_color_' . $module_id, '#000000'),
			'U_TODAY'			=> $today_month,
			'S_MONTH_EVENTS'	=> $this->mini_cal_month != 0,
			'MODULE_ID'			=> $module_id,
		]);

		$events = $this->get_events($module_id, $portal_config);
		$event_days = $this->get_event_days($events, (int) $mini_cal_this_year, (int) $mini_cal_this_month);

		// output the days for the current month
		for ($i = 0; $i < $mini_cal_month_days;)
		{
			// is this the first day of the week?
			if ($mini_cal_count == $this->mini_cal_fdow)
			{
				$this->template->assign_block_vars('minical.mini_cal_row', [
					'MODULE_ID'		=> $module_id,
				]);
			}

			// is this a valid weekday?
			if ($mini_cal_count == ($this->day[$i][3]))
			{
				$mini_cal_this_day = $this->day[$i][0];

				$d_mini_cal_today = $mini_cal_this_year . (($mini_cal_this_month <= 9) ? '0' . $mini_cal_this_month : $mini_cal_this_month) . (($mini_cal_this_day <= 9) ? '0' . $mini_cal_this_day : $mini_cal_this_day);
				$mini_cal_day = ($mini_cal_today == $d_mini_cal_today) ? '<span style="font-weight: bold; color: ' . $this->config['board3_calendar_today_color_' . $module_id] . ';">' . $mini_cal_this_day . '</span>' : $mini_cal_this_day;

				$this->template->assign_block_vars('minical.mini_cal_row.mini_cal_days', [
					'DAY'				=> (int) $mini_cal_this_day,
					'EVENTS'			=> isset($event_days[(int) $mini_cal_this_day]) ? implode(', ', $event_days[(int) $mini_cal_this_day]) : '',
					'S_SUNDAY'			=> $mini_cal_count == 0,
					'S_TODAY'			=> $mini_cal_today == $d_mini_cal_today,
					'MINI_CAL_DAY'		=> ($mini_cal_count == 0) ? '<span style="color: ' . $this->config['board3_calendar_sunday_color_' . $module_id] . ';">' . $mini_cal_day . '</span>' : $mini_cal_day
				]);
				$i++;
			}
			// no day
			else
			{
				$this->template->assign_block_vars('minical.mini_cal_row.mini_cal_days', [
					'MINI_CAL_DAY'		=> ' ']
				);
			}

			// is this the last day of the week?
			if ($mini_cal_count == self::DAYS_PER_WEEK)
			{
				// if so then reset the count
				$mini_cal_count = 0;
			}
			else
			{
				// otherwise increment the count
				$mini_cal_count++;
			}
		}

		// Fill the last week with empty strings, it is already complete if the next day is the first one of a week
		while ($mini_cal_count != $this->mini_cal_fdow)
		{
			$this->template->assign_block_vars('minical.mini_cal_row.mini_cal_days', [
				'MINI_CAL_DAY'		=> ' ']
			);
			$mini_cal_count = ($mini_cal_count == self::DAYS_PER_WEEK) ? 0 : $mini_cal_count + 1;
		}

		/*
		* Let's start displaying the events
		* make sure we only display events in the future
		*/
		if (!empty($events))
		{
			$show_month = $this->mini_cal_month != 0;

			foreach ($events as $cur_event)
			{
				if ($show_month)
				{
					// Show all events of the selected month
					if (!$this->is_event_in_month($cur_event, (int) $mini_cal_this_year, (int) $mini_cal_this_month))
					{
						continue;
					}
					$block = 'month_events';
				}
				else if (($cur_event['start_time'] + $this->time->getOffset()) >= $today_timestamp ||
					($cur_event['end_time'] + $this->time->getOffset()) >= $today_timestamp ||
					(($cur_event['start_time'] + $this->time->getOffset() + self::TIME_DAY) >= $today_timestamp && $cur_event['all_day']))
				{
					/**
					* Current events
					*
					* Events are treated as current if the following is met:
					* - We have an all day event and the start of that event is less than 1 day (86400 seconds) away
					* - We have a normal event with a start that is less then 1 day away and that hasn't ended yet
					*/
					$starts_soon = ($cur_event['start_time'] + $this->time->getOffset() - $today_timestamp) <= self::TIME_DAY;
					$has_not_ended = ($cur_event['end_time'] + $this->time->getOffset()) >= $today_timestamp;
					$block = ($starts_soon && ($cur_event['all_day'] || $has_not_ended)) ? 'cur_events' : 'upcoming_events';
				}
				else
				{
					continue;
				}

				$event_url = !empty($cur_event['url']) ? $this->validate_url($cur_event['url']) : '';

				// check if this is an external link
				$is_external = $event_url && $event_url[0] !== '/' && strpos($event_url, generate_board_url()) !== 0;

				$date_format = $cur_event['whole_days'] ? $this->get_day_format() : false;

				$this->template->assign_block_vars('minical.' . $block, $this->get_event_date($cur_event) + [
					'EVENT_URL'				=> $event_url,
					'EVENT_TITLE'			=> $cur_event['title'],
					'START_TIME'			=> $this->user->format_date($cur_event['start_time'], $date_format, $cur_event['whole_days']),
					'END_TIME'				=> (!$cur_event['all_day'] && $cur_event['end_time']) ? $this->user->format_date($cur_event['end_time'], $date_format, $cur_event['whole_days']) : '',
					'EVENT_DESC'			=> (isset($cur_event['desc']) && $cur_event['desc'] != '') ? $cur_event['desc'] : '',
					'ALL_DAY'				=> ($cur_event['all_day']) ? true : false,
					'MODULE_ID'				=> $module_id,
					'EVENT_URL_NEW_WINDOW'	=> ($is_external && $this->config['board3_events_url_new_window_' . $module_id]) ? true : false,
				]);
			}
		}

		return 'calendar_side.html';
	}

	/**
	* Get a color of the settings
	*
	* @param string $config_name	Name of the setting
	* @param string $default		Default value, the color of the style is used in this case
	*
	* @return string Color, empty if the color of the style should be used
	*/
	protected function get_color($config_name, $default = '')
	{
		$color = trim($this->config[$config_name], " \n\r\t\v\x00");

		return ($color !== $default && preg_match('/^(?:#[0-9a-f]{3,8}|[a-z]+)$/i', $color)) ? $color : '';
	}

	/**
	* Get all events the user is allowed to see, sorted by their start
	*
	* @param int	$module_id		Module ID
	* @param array	$portal_config	Portal config
	*
	* @return array Events
	*/
	protected function get_events($module_id, $portal_config)
	{
		$events = $this->config['board3_display_events_' . $module_id] ? json_decode($portal_config['board3_calendar_events_' . $module_id], true) : [];

		if (empty($events))
		{
			return [];
		}

		$groups_ary = get_user_groups();
		$events = array_filter($events, function ($event) use ($groups_ary) {
			return $event['permission'] == '' || array_intersect($groups_ary, explode(',', $event['permission']));
		});

		foreach ($events as &$event)
		{
			$event['start_time'] = (int) $event['start_time'];
			$event['end_time'] = (int) $event['end_time'];
			$event = $this->set_whole_days($event);
		}
		unset($event);

		usort($events, function ($first, $second) {
			return $first['start_time'] <=> $second['start_time'];
		});

		return $events;
	}

	/**
	* Check whether a time is midnight in the time zone of the user or of the board
	*
	* @param int $time Timestamp
	*
	* @return bool True if it is midnight
	*/
	protected function is_midnight($time)
	{
		if ($this->user->format_date($time, 'H:i', true) === '00:00')
		{
			return true;
		}

		$datetime = new \DateTime('@' . (int) $time);
		$datetime->setTimezone(new \DateTimeZone($this->config['board_timezone']));

		return $datetime->format('H:i') === '00:00';
	}

	/**
	* The last day belongs to an event if it has been entered without the time
	*
	* @param array $event Event data
	*
	* @return array Event data, the end is the last second of the last day in this case
	*/
	protected function set_whole_days($event)
	{
		$event['whole_days'] = !$event['all_day'] && $event['end_time'] && $this->is_midnight((int) $event['start_time']) && $this->is_midnight((int) $event['end_time']);

		if ($event['whole_days'])
		{
			$event['end_time'] = $this->user->create_datetime('@' . (int) $event['end_time'])->setTimezone($this->user->timezone)->modify('+1 day')->getTimestamp() - 1;
		}

		return $event;
	}

	/**
	* Get the date format for events that have been entered without the time
	*
	* @return string Date format of the user without the time
	*/
	protected function get_day_format()
	{
		$format = preg_replace('/[\s,]*[gGhH]\W?i(?:\W?s)?(?:\s?[aA])?/', '', str_replace('|', '', $this->user->date_format));

		return $format !== '' ? $format : 'd.m.Y';
	}

	/**
	* Get the last second of an event. An event that ends at midnight does not take place on the next day.
	*
	* @param array $event Event data
	*
	* @return int Timestamp, 0 if the event does not have an end
	*/
	protected function get_last_second($event)
	{
		if ($event['all_day'] || !$event['end_time'])
		{
			return 0;
		}

		return max((int) $event['start_time'], (int) $event['end_time'] - 1);
	}

	/**
	* Get the days of a month that have events
	*
	* @param array	$events	Events
	* @param int	$year	Year
	* @param int	$month	Month
	*
	* @return array Titles of the events, the day is the key
	*/
	protected function get_event_days($events, $year, $month)
	{
		$days = [];

		foreach ($events as $event)
		{
			if (!$this->is_event_in_month($event, $year, $month))
			{
				continue;
			}

			$first = $year * 10000 + $month * 100;
			$start = (int) $this->user->format_date($event['start_time'], 'Ymd', true);
			$end = $this->get_last_second($event) ? (int) $this->user->format_date($this->get_last_second($event), 'Ymd', true) : $start;

			for ($day = max(1, $start - $first); $day <= min($this->daysMonth, $end - $first); $day++)
			{
				$days[$day][] = $event['title'];
			}
		}

		return $days;
	}

	/**
	* Get the template variables for the date of an event
	*
	* @param array $event Event data
	*
	* @return array Template variables
	*/
	protected function get_event_date($event)
	{
		$start = $event['start_time'];
		$end = (!$event['all_day'] && $event['end_time']) ? $event['end_time'] : 0;
		$same_day = $end && $this->user->format_date($start, 'Ymd', true) === $this->user->format_date($this->get_last_second($event), 'Ymd', true);

		// Use the time of the date format of the user
		$time_format = preg_match('/[gGhH]\W?i(?:\W?s)?(?:\s?[aA])?/', $this->user->date_format, $match) ? $match[0] : 'H:i';
		$time = $this->user->format_date($start, $time_format, true);

		if (!empty($event['whole_days']))
		{
			$time = $this->user->lang('EVENT_ALL_DAY');
		}
		else if ($same_day && $end > $start)
		{
			$time .= ' &ndash; ' . $this->user->format_date($end, $time_format, true);
		}

		return [
			'DAY'		=> $this->user->format_date($start, 'j', true),
			'MONTH'		=> $this->user->lang['mini_cal']['month'][$this->user->format_date($start, 'n', true)],
			'TIME'		=> $time,
			'S_SAME_DAY'	=> !$end || $same_day,
		];
	}

	/**
	* Check whether an event takes place in the specified month
	*
	* @param array	$event	Event data
	* @param int	$year	Year
	* @param int	$month	Month
	*
	* @return bool True if event takes place in this month, false if not
	*/
	protected function is_event_in_month($event, $year, $month)
	{
		$event['end_time'] = $this->get_last_second($event);
		$selected = $year * 100 + $month;
		$start = (int) $this->user->format_date($event['start_time'], 'Ym', true);
		$end = (!$event['all_day'] && $event['end_time']) ? (int) $this->user->format_date($event['end_time'], 'Ym', true) : $start;

		return $start <= $selected && $end >= $selected;
	}

	/**
	* {@inheritdoc}
	*/
	public function get_template_acp($module_id)
	{
		return [
			'title'	=> 'ACP_PORTAL_CALENDAR',
			'vars'	=> [
				'legend1'								=> 'ACP_PORTAL_CALENDAR',
				'board3_calendar_today_color_' . $module_id		=> ['lang' => 'PORTAL_CALENDAR_TODAY_COLOR',	'validate' => 'string',	'type' => 'text:10:10',		'explain' => true],
				'board3_calendar_sunday_color_' . $module_id	=> ['lang' => 'PORTAL_CALENDAR_SUNDAY_COLOR',	'validate' => 'string',	'type' => 'text:10:10',		'explain' => true],
				'board3_long_month_' . $module_id				=> ['lang' => 'PORTAL_LONG_MONTH',				'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
				'board3_sunday_first_' . $module_id				=> ['lang' => 'PORTAL_SUNDAY_FIRST',			'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
				'board3_display_events_' . $module_id			=> ['lang' => 'PORTAL_DISPLAY_EVENTS',			'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
				'board3_events_url_new_window_' . $module_id	=> ['lang' => 'PORTAL_EVENTS_URL_NEW_WINDOW',	'validate' => 'bool',	'type' => 'radio:yes_no',	'explain' => true],
				'board3_events_' . $module_id					=> ['lang' => 'PORTAL_EVENTS_MANAGE',			'validate' => 'string',	'type' => 'custom',			'explain' => false, 'method' => 'manage_events', 'submit' => 'update_events'],
			],
		];
	}

	/**
	* {@inheritdoc}
	*/
	public function install($module_id)
	{
		$this->config->set('board3_sunday_first_' . $module_id, 1);
		$this->config->set('board3_calendar_today_color_' . $module_id, '#000000');
		$this->config->set('board3_calendar_sunday_color_' . $module_id, '#FF0000');
		$this->config->set('board3_long_month_' . $module_id, 0);
		$this->config->set('board3_display_events_' . $module_id, 0);
		$this->config->set('board3_events_' . $module_id, '');
		$this->config->set('board3_events_url_new_window_' . $module_id, 0);

		set_portal_config('board3_calendar_events_' . $module_id, '');
		return true;
	}

	/**
	* {@inheritdoc}
	*/
	public function uninstall($module_id, $db)
	{
		$del_config = [
			'board3_calendar_events_' . $module_id,
		];
		$sql = 'DELETE FROM ' . PORTAL_CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);

		$db->sql_query($sql);

		$del_config = [
			'board3_sunday_first_' . $module_id,
			'board3_calendar_today_color_' . $module_id,
			'board3_calendar_sunday_color_' . $module_id,
			'board3_long_month_' . $module_id,
			'board3_display_events_' . $module_id,
			'board3_events_' . $module_id,
			'board3_events_url_new_window_' . $module_id,
		];
		$sql = 'DELETE FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $del_config);
		return $db->sql_query($sql);
	}

	/**
	* Manage events
	*
	* @param mixed $value Value of input
	* @param string $key Key name
	* @param int $module_id Module ID
	*
	* @return null
	*/
	public function manage_events($value, $key, $module_id)
	{
		$action = $this->request->variable('action', '');
		$action = ($this->request->is_set_post('add')) ? 'add' : $action;
		$action = ($this->request->is_set_post('save')) ? 'save' : $action;
		$link_id = $this->request->variable('id', 99999999); // 0 will trigger unwanted behavior, therefore we set a number we should never reach
		$portal_config = obtain_portal_config();

		$events = (strlen($portal_config['board3_calendar_events_' . $module_id]) >= 1) ? json_decode($portal_config['board3_calendar_events_' . $module_id], true) : [];

		// append_sid() adds adm/ already, no need to add it here
		$u_action = append_sid('index.' . $this->php_ext, 'i=-board3-portal-acp-portal_module&amp;mode=config&amp;module_id=' . $module_id);

		switch ($action)
		{
			// Save changes
			case 'save':
				if (!check_form_key('acp_portal'))
				{
					trigger_error($this->user->lang['FORM_INVALID']. adm_back_link($u_action), E_USER_WARNING);
				}

				$event_title = $this->request->variable('event_title', '', true);
				$event_desc = $this->request->variable('event_desc', '', true);
				$event_start_date = trim($this->request->variable('event_start_date', ''), " \n\r\t\v\x00");
				$event_end_date = trim($this->request->variable('event_end_date', ''), " \n\r\t\v\x00");
				$event_all_day = $this->request->variable('event_all_day', false); // default to false
				$event_url = $this->request->variable('event_url', '', true);
				$event_permission = $this->request->variable('permission-setting-calendar', [0 => '']);
				$groups_ary = [];

				// Now get the unix timestamps out of the entered information
				$start_time = $this->date_to_time($event_start_date);
				$end_time = (!$event_all_day) ? $this->date_to_time($event_end_date) : '';

				if (!$start_time)
				{
					trigger_error($this->user->lang['ACP_PORTAL_CALENDAR_START_INCORRECT']. adm_back_link($u_action), E_USER_WARNING);
				}
				else if (!$event_all_day && !$end_time)
				{
					trigger_error($this->user->lang['ACP_PORTAL_CALENDAR_END_INCORRECT']. adm_back_link($u_action), E_USER_WARNING);
				}

				// The last day belongs to the event if there is no time
				if ($end_time && !$this->has_time($event_end_date) && !$this->is_midnight((int) $start_time))
				{
					$end_time = $this->date_to_time($event_end_date . ' 23:59');
				}
				$last_second = $end_time ? $this->set_whole_days(['start_time' => $start_time, 'end_time' => $end_time, 'all_day' => false])['end_time'] : 0;

				if ($last_second <= time() && !(($start_time + self::TIME_DAY) >= time() && $event_all_day))
				{
					trigger_error($this->user->lang['ACP_PORTAL_CALENDAR_EVENT_PAST']. adm_back_link($u_action), E_USER_WARNING);
				}
				else if ($end_time < $start_time && !$event_all_day)
				{
					trigger_error($this->user->lang['ACP_PORTAL_CALENDAR_EVENT_START_FIRST']. adm_back_link($u_action), E_USER_WARNING);
				}

				// get groups and check if the selected groups actually exist
				$sql = 'SELECT group_id
						FROM ' . GROUPS_TABLE . '
						ORDER BY group_id ASC';
				$result = $this->db->sql_query($sql);
				while ($row = $this->db->sql_fetchrow($result))
				{
					$groups_ary[] = $row['group_id'];
				}
				$this->db->sql_freeresult($result);

				$event_permission = array_intersect($event_permission, $groups_ary);
				$event_permission = implode(',', $event_permission);

				// Check for errors
				if (!$event_title)
				{
					trigger_error($this->user->lang('NO_EVENT_TITLE') . adm_back_link($u_action), E_USER_WARNING);
				}

				// overwrite already existing events and make sure we don't try to save an event outside of the normal array size of $events
				if (isset($link_id) && $link_id < sizeof($events))
				{
					$message = $this->user->lang('EVENT_UPDATED');

					$events[$link_id] = [
						'title' 		=> $event_title,
						'desc'			=> $event_desc,
						'start_time'	=> $start_time,
						'end_time'		=> $end_time,
						'all_day'		=> $event_all_day,
						'permission'	=> $event_permission,
						'url'			=> htmlentities($event_url, ENT_QUOTES | ENT_SUBSTITUTE),
					];

					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_PORTAL_EVENT_UPDATED', false, [$event_title]);
				}
				else
				{
					$message = $this->user->lang('EVENT_ADDED');

					$events[] = [
						'title'			=> $event_title,
						'desc'			=> $event_desc,
						'start_time'	=> $start_time,
						'end_time'		=> $end_time,
						'all_day'		=> $event_all_day,
						'permission'	=> $event_permission,
						'url'			=> $event_url, // optional
					];
					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_PORTAL_EVENT_ADDED', false, [$event_title]);
				}

				$time_ary = [];
				// we sort the $events array by the start time
				foreach ($events as $key => $cur_event)
				{
					$time_ary[$key] = $cur_event['start_time'];
				}
				array_multisort($time_ary, SORT_NUMERIC, $events);
				$board3_events_array = json_encode($events);
				set_portal_config('board3_calendar_events_' . $module_id, $board3_events_array);

				trigger_error($message . adm_back_link($u_action));

			break;

			// Delete link
			case 'delete':

				if (!isset($events[$link_id]))
				{
					trigger_error($this->user->lang['NO_EVENT'] . adm_back_link($u_action), E_USER_WARNING);
				}

				if (confirm_box(true))
				{
					$cur_event_title = $events[$link_id]['title'];
					// delete the selected link and reset the array numbering afterwards
					array_splice($events, $link_id, 1);
					$events = array_merge($events);

					$board3_events_array = json_encode($events);
					set_portal_config('board3_calendar_events_' . $module_id, $board3_events_array);

					$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_PORTAL_EVENT_REMOVED', false, [$cur_event_title]);
				}
				else
				{
					confirm_box(false, $this->user->lang['CONFIRM_OPERATION'], build_hidden_fields([
						'link_id'	=> $link_id,
						'action'	=> 'delete',
					]));
				}

			break;

			// Edit or add menu item
			case 'edit':
			case 'add':
				if ($action == 'edit' && !isset($events[$link_id]))
				{
					trigger_error($this->user->lang['NO_EVENT'] . adm_back_link($u_action), E_USER_WARNING);
				}

				$event_all_day = (isset($events[$link_id]['all_day']) && $events[$link_id]['all_day'] == true) ? true : false;
				$whole_days = $action != 'add' && $this->set_whole_days($events[$link_id])['whole_days'];
				$date_format = $whole_days ? 'Y-m-d' : 'Y-m-d h:i a';

				$this->template->assign_vars([
					'EVENT_TITLE'		=> (isset($events[$link_id]['title']) && $action != 'add') ? $events[$link_id]['title'] : '',
					'EVENT_DESC'		=> (isset($events[$link_id]['desc']) && $action != 'add') ? $events[$link_id]['desc'] : '',
					'EVENT_START_DATE'	=> ($action != 'add') ? $this->user->format_date($events[$link_id]['start_time'], $date_format, true) : '',
					'EVENT_END_DATE'	=> ($action != 'add' && !$event_all_day) ? $this->user->format_date($events[$link_id]['end_time'], $date_format, true) : '',
					'EVENT_ALL_DAY'		=> (isset($events[$link_id]['all_day']) && $events[$link_id]['all_day'] == true) ? true : false,
					'EVENT_URL'			=> (isset($events[$link_id]['url']) && $action != 'add') ? $this->validate_url($events[$link_id]['url']) : '',

					//'U_BACK'	=> $u_action,
					'B3P_U_ACTION'	=> $u_action . '&amp;id=' . $link_id,

					'S_EDIT'				=> true,
				]);

				$groups_ary = (isset($events[$link_id]['permission'])) ? explode(',', $events[$link_id]['permission']) : [];

				// get group info from database and assign the block vars
				$sql = 'SELECT group_id, group_name
						FROM ' . GROUPS_TABLE . '
						ORDER BY group_id ASC';
				$result = $this->db->sql_query($sql);
				while ($row = $this->db->sql_fetchrow($result))
				{
					$this->template->assign_block_vars('permission_setting_calendar', [
						'SELECTED'		=> (in_array($row['group_id'], $groups_ary)) ? true : false,
						'GROUP_NAME'	=> (isset($this->user->lang['G_' . $row['group_name']])) ? $this->user->lang['G_' . $row['group_name']] : $row['group_name'],
						'GROUP_ID'		=> $row['group_id'],
					]);
				}
				$this->db->sql_freeresult($result);

				return;
		}

		for ($i = 0; $i < sizeof($events); $i++)
		{
			$event_all_day = ($events[$i]['all_day'] == true) ? true : false;
			$whole_days = $this->set_whole_days($events[$i])['whole_days'];
			$date_format = $whole_days ? $this->get_day_format() : false;

			$this->template->assign_block_vars('events', [
				'EVENT_TITLE'	=> ($action != 'add') ? ((isset($this->user->lang[$events[$i]['title']])) ? $this->user->lang[$events[$i]['title']] : $events[$i]['title']) : '',
				'EVENT_DESC'	=> ($action != 'add') ? $events[$i]['desc'] : '',
				'EVENT_START'	=> ($action != 'add') ? $this->user->format_date($events[$i]['start_time'], $date_format, $whole_days) : '',
				'EVENT_END'		=> ($action != 'add' && !$event_all_day) ? $this->user->format_date($events[$i]['end_time'], $date_format, $whole_days) : '',
				'EVENT_URL'		=> ($action != 'add' && isset($events[$i]['url']) && !empty($events[$i]['url'])) ? $this->validate_url($events[$i]['url']) : '',
				'EVENT_URL_RAW'	=> ($action != 'add' && isset($events[$i]['url']) && !empty($events[$i]['url'])) ? $events[$i]['url'] : '',
				'U_EDIT'		=> $u_action . '&amp;action=edit&amp;id=' . $i,
				'U_DELETE'		=> $u_action . '&amp;action=delete&amp;id=' . $i,
				'EVENT_ALL_DAY'	=> $event_all_day,
			]);
		}

	}

	/**
	* Update events
	*
	* @param string $key Key name
	* @param int $module_id Module ID
	*
	* @return null
	*/
	public function update_events($key, $module_id)
	{
		$this->manage_events('', $key, $module_id);
	}

	/**
	* Convert date->timestamp to time
	*
	* @param string $date Date to convert
	*
	* @return int Converted time
	*/
	protected function make_timestamp($date)
	{
		$this->stamp = strtotime($date);
		return $this->stamp;
	}

	/**
	* Get date listed in array
	*
	* @param string $call_date Date
	*
	* @return null
	*/
	protected function get_month($call_date)
	{
		$this->make_timestamp($call_date);
		// last or first day of some months need to be treated in a special way
		if (!empty($this->mini_cal_month))
		{
			$time = $this->user->create_datetime();
			$now = phpbb_gmgetdate($time->getTimestamp() + $time->getOffset());
			$today_timestamp = $now[0];
			$cur_month = date("n", $today_timestamp);
			$correct_month = $cur_month + $this->mini_cal_month;

			// move back or forth the correct number of years
			while ($correct_month < 1 || $correct_month > self::MONTHS_PER_YEAR)
			{
				$correct_month = ($correct_month < 1) ? $correct_month + self::MONTHS_PER_YEAR : $correct_month - self::MONTHS_PER_YEAR;
			}

			// fix incorrect months
			while (date("n", $this->stamp) != $correct_month)
			{
				// Go back one day or move forward in order to
				// get to the correct month
				$this->stamp = (date("n", $this->stamp) > $correct_month) ? $this->stamp - self::TIME_DAY : $this->stamp + self::TIME_DAY;
			}
		}
		$this->dateYYYY = (int) date("Y", $this->stamp);
		$this->dateMM = (int) date("n", $this->stamp);
		$this->ext_dateMM = date("F", $this->stamp);
		$this->dateDD = (int) date("d", $this->stamp);
		$this->daysMonth = (int) date("t", $this->stamp);

		for ($i = 1; $i < $this->daysMonth + 1; $i++)
		{
			$this->make_timestamp("$i {$this->ext_dateMM} {$this->dateYYYY}");
			$this->day[] = [
				'0' => "$i",
				'1' => $this->dateMM,
				'2' => $this->dateYYYY,
				'3' => date('w', $this->stamp)
			];
		}
	}

	/**
	* Validate URLs and execute apppend_sid if necessary
	*
	* @param string $url URL to process
	*
	* @return string Processed URL
	*/
	protected function validate_url($url)
	{
		$url = str_replace("\r\n", "\n", str_replace('\"', '"', trim($url, " \n\r\t\v\x00")));
		$url = str_replace(' ', '%20', $url);
		$url = str_replace('&amp;', '&', $url);

		// Links without a scheme are either external domains or files of this board
		if (preg_match('#^(?:www\.|[^\s/?\#:]+\.(?!(?:php|html?)(?:[:/?\#]|$))[a-z]{2,}(?:[:/?\#]|$))#i', $url))
		{
			$url = 'http://' . $url;
		}
		else if ($url !== '' && !preg_match('#^(?:[a-z][a-z\d+\-.]*:|[/?\#])#i', $url))
		{
			$url = generate_board_url() . '/' . preg_replace('#^(?:\.{1,2}/)+#', '', $url);
		}

		// Is this a link to somewhere inside this board? If so then run reapply_sid()
		if (strpos($url, generate_board_url()) !== false)
		{
			$url = reapply_sid($url);
		}

		return $url;
	}

	/**
	* Check whether a date contains the time
	*
	* @param string $date Date that has been entered
	*
	* @return bool True if there is a time, false if not
	*/
	protected function has_time($date)
	{
		return (bool) preg_match('/\d:\d|\d\s*[ap]\.?m\b/i', $date);
	}

	/**
	* Returns timestamp from given date string
	*
	* @param string $date	Date and time string. It can contain just the
	*			date or date and time info. The string should
	*			be in a similar format: 17.06.1990 18:06
	* @return int|bool	The timestamp of the given date or false if
	*			given date does not match any known formats.
	*/
	public function date_to_time($date)
	{
		if ($date === '')
		{
			return false;
		}

		// The date is entered in the time zone of the user, not in the one of the server
		try
		{
			return $this->user->create_datetime($date)->getTimestamp();
		}
		catch (\Exception $e)
		{
			return false;
		}
	}
}
