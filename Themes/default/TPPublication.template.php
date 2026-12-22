<?php
/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 * @founder Bloc
 * @license MPL 2.0
 *
 * The contents of this file are subject to the Mozilla Public License Version 2.0
 * (the "License"); you may not use this package except in compliance with
 * the License. You may obtain a copy of the License at
 * http://www.mozilla.org/MPL/
 *
 * Copyright (C) - The TinyPortal Team
 *
 */

function template_tp_publication_schedule(array $stored, string $prefix, bool $allowRecurring = true)
{
	global $txt, $modSettings, $user_info;

	$publicationFormat = \TinyPortal\Util::PUBLICATION_DATE_FORMAT;
	$userTimezone = \TinyPortal\Publication::userTimezone();
	$userTimezoneName = htmlspecialchars($userTimezone->getName(), ENT_QUOTES, 'UTF-8');
	$publicationMode = (!empty($stored['pub_yearly_start']) || !empty($stored['pub_yearly_end']))
		? 'yearly'
		: (!empty($stored['pub_start']) || !empty($stored['pub_end']) ? 'once' : 'always');
	$recurrence = \TinyPortal\Publication::recurrence($stored['pub_recurrence'] ?? null);
	if ($allowRecurring && $recurrence) {
		$publicationMode = 'recurring';
	}
	$dateParts = ['month' => 12, 'day' => 31];
	foreach ([$user_info['time_format'] ?? '', $modSettings['time_format'] ?? ''] as $dateFormat) {
		// Expand date shortcuts and ignore literal percent signs.
		$dateFormat = strtr($dateFormat, ['%%' => '', '%F' => '%Y-%m-%d', '%D' => '%m/%d/%y']);
		$monthPosition = preg_match('/%[-_0]?[bBhm]/', $dateFormat, $month, PREG_OFFSET_CAPTURE);
		$dayPosition = preg_match('/%[-_0]?[de]/', $dateFormat, $day, PREG_OFFSET_CAPTURE);
		if ($monthPosition && $dayPosition) {
			if ($day[0][1] < $month[0][1]) {
				$dateParts = array_reverse($dateParts, true);
			}
			break;
		}
	}

	$onceBounds = [];
	$yearlyBounds = [];
	$savedBounds = [];
	foreach (['start', 'end'] as $bound) {
		$onceDate = empty($stored['pub_' . $bound])
			? null
			: (new \DateTimeImmutable('@' . $stored['pub_' . $bound]))->setTimezone($userTimezone);
		$onceBounds[$bound] = $onceDate === null ? '' : $onceDate->format($publicationFormat);
		$yearlyBounds[$bound] = [];
		$value = $stored['pub_yearly_' . $bound] ?? '';
		if (is_string($value)) {
			preg_match('/\A([0-9]{2})-([0-9]{2}) ((?:[01][0-9]|2[0-3]):[0-5][0-9])\z/', $value, $yearlyBounds[$bound]);
		}

		if ($publicationMode === 'once') {
			$savedBounds[$bound] = $onceBounds[$bound] === ''
				? $txt['tp-publication-no-limit']
				: $onceDate->format('Y-m-d H:i T (P)');
		}
		elseif ($publicationMode === 'yearly') {
			$savedBounds[$bound] = $txt['tp-publication-invalid-value'];
			if ($yearlyBounds[$bound]) {
				[, $month, $day, $time] = $yearlyBounds[$bound];
				if (checkdate((int) $month, (int) $day, 2000)) {
					$month = $txt['months'][(int) $month] ?? $month;
					$savedBounds[$bound] = (array_key_first($dateParts) === 'day' ? $day . ' ' . $month : $month . ' ' . $day) . ' ' . $time;
				}
			}
		}
	}

	echo '
				<div data-tp-publication-form>
					<div class="infobox">
						<span class="tp-strong">', $txt['tp-publication-saved'], '</span> ', $txt['tp-publication-' . $publicationMode];
	foreach ($savedBounds as $bound => $value) {
		echo '<br>', $txt['tp-publication-' . $bound], ' ', htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	}
	echo '
					</div>
					<dl class="tp_title settings">
					<dt id="', $prefix, 'pub_mode_label">', $txt['tp-publication-mode'], '</dt>
					<dd role="radiogroup" aria-labelledby="', $prefix, 'pub_mode_label">';
	$modes = ['always', 'once'];
	if ($allowRecurring) {
		$modes[] = 'recurring';
	}
	foreach ($modes as $mode) {
		echo '
						<label><input type="radio" name="', $prefix, 'pub_mode" data-tp-publication-mode value="', $mode, '"', $publicationMode === $mode ? ' checked' : '', '> ', $txt['tp-publication-' . $mode], '</label><br>';
	}
	echo '
					</dd>
					</dl>
					<div data-tp-publication="once">
						<input type="hidden" name="', $prefix, 'pub_timezone" data-tp-once-timezone value="', $userTimezoneName, '">
						<p class="smalltext">', sprintf($txt['tp-publication-timezone'], $userTimezoneName), '</p>
						<dl class="tp_title settings">';
	foreach ($onceBounds as $bound => $value) {
		$field = $prefix . 'pub_' . $bound;
		echo '
							<dt><label for="', $field, '">', $txt['tp-publication-' . $bound], '</label></dt>
							<dd>
								<input type="datetime-local" id="', $field, '" name="', $field, '" data-tp-once-time value="', $value, '">
								<select name="', $field, '_occurrence" data-tp-once-occurrence aria-label="', htmlspecialchars(sprintf($txt['tp-publication-occurrence-label'], $txt['tp-publication-' . $bound]), ENT_QUOTES, 'UTF-8'), '">
									<option value="">', $txt['tp-publication-occurrence-default'], '</option>
									<option value="first">', $txt['tp-publication-occurrence-first'], '</option>
									<option value="last">', $txt['tp-publication-occurrence-last'], '</option>
								</select>
							</dd>';
	}
	echo '
						</dl>
						<p class="smalltext">', $txt['tp-publication-help'], '</p>
					</div>';
	if ($allowRecurring) {
		template_tp_publication_recurrence($recurrence, $prefix, $userTimezone);
	}
	else {
		echo '<p class="smalltext">', $txt['tp-publication-repeat-upgrade'], '</p>';
	}
	echo '</div>';
}

function template_tp_publication_recurrence(array $rule, string $prefix, \DateTimeZone $userTimezone)
{
	global $txt;

	$timezone = $rule['timezone'] ?? $userTimezone->getName();
	$prefix .= 'pub_repeat';
	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	};
	$timezone = $escape($timezone);
	$choices = static function (array $options, $current) use ($escape) {
		foreach ($options as $value => $label) {
			echo '<option value="', $escape($value), '"', (string) $value === (string) $current ? ' selected' : '', '>', $label, '</option>';
		}
	};
	$dayNames = [];
	for ($day = 1; $day <= 7; $day++) {
		$dayNames[$day] = $txt['days'][$day % 7];
	}

	echo '
		<div data-tp-publication="recurring">
			<input type="hidden" name="', $prefix, '[timezone]" value="', $timezone, '">
			<p class="smalltext">', sprintf($txt['tp-publication-timezone'], $timezone), '</p>
			<dl class="tp_title settings">';
	foreach (['start', 'end'] as $bound) {
		echo '
				<dt><label for="', $prefix, '_', $bound, '">', $txt['tp-publication-repeat-' . $bound], '</label></dt>
				<dd><input type="datetime-local" id="', $prefix, '_', $bound, '" name="', $prefix, '[', $bound, ']" value="', $escape($rule[$bound] ?? ''), '" data-tp-repeat-required></dd>';
	}

	$number = static function (string $field, $value, int $max, string $label) use ($prefix, $escape) {
		echo '<input type="number" class="tp_compact_input" name="', $prefix, '[', $field, ']" min="1" max="', $max,
			'" value="', $escape($value), '" aria-label="', $escape($label), '" data-tp-repeat-required>';
	};
	$select = static function (string $field, array $options, $current, string $label) use ($prefix, $escape, $choices) {
		echo '<select name="', $prefix, '[', $field, ']" aria-label="', $escape($label), '">';
		$choices($options, $current);
		echo '</select>';
	};
	$radio = static function (string $field, string $value, string $current, string $label, string $attribute) use ($prefix) {
		echo '<label><input type="radio" name="', $prefix, '[', $field, ']" value="', $value, '" ', $attribute,
			$value === $current ? ' checked' : '', '> ', $label, '</label> ';
	};

	$frequency = $rule['frequency'] ?? 'weekly';
	$interval = $rule['interval'] ?? 1;
	$ordinals = [];
	for ($order = 1; $order <= 5; $order++) {
		$ordinals[$order] = $txt['tp-publication-repeat-ordinal-' . $order];
	}

	echo '
				<dt id="', $prefix, '_frequency_label">', $txt['tp-publication-repeat-frequency'], '</dt>
				<dd>
					<div class="tp-publication-pattern-options" role="radiogroup" aria-labelledby="', $prefix, '_frequency_label">';
	foreach (\TinyPortal\Recurrence::FREQUENCIES as $option) {
		$radio('frequency', $option, $frequency, $txt['tp-publication-repeat-' . $option], 'data-tp-repeat-frequency');
	}
	echo '</div></dd>
				<dt id="', $prefix, '_details_label">', $txt['tp-publication-repeat-details'], '</dt>
				<dd class="tp-publication-pattern-details" role="group" aria-labelledby="', $prefix, '_details_label">
					<div data-tp-repeat-for="daily">
						<div class="tp-publication-pattern-line">';
	$dailyMode = !empty($rule['workdays']) ? 'workdays' : 'interval';
	$radio('daily_mode', 'interval', $dailyMode, $txt['tp-publication-repeat-every'], 'data-tp-repeat-pattern="daily"');
	echo '<span data-tp-repeat-when-pattern="interval">';
	$number('daily_interval', $frequency === 'daily' ? $interval : 1, 999, $txt['tp-publication-repeat-days-unit']);
	echo ' ', $txt['tp-publication-repeat-days-unit'], '</span></div>';
	$radio('daily_mode', 'workdays', $dailyMode, $txt['tp-publication-repeat-workdays'], 'data-tp-repeat-pattern="daily"');
	echo '</div>
					<div data-tp-repeat-for="weekly">
						<div class="tp-publication-pattern-line">', $txt['tp-publication-repeat-every'], ' ';
	$number('weekly_interval', $frequency === 'weekly' ? $interval : 1, 999, $txt['tp-publication-repeat-weeks-unit']);
	echo ' ', $txt['tp-publication-repeat-weeks-unit'], '</div>
						<div class="tp-publication-pattern-options" role="group" aria-label="', $txt['tp-publication-repeat-days'], '">';
	foreach ($dayNames as $day => $label) {
		echo '<label><input type="checkbox" name="', $prefix, '[weekdays][]" value="', $day, '"', in_array($day, $rule['weekdays'] ?? [], true) ? ' checked' : '', '> ', $label, '</label> ';
	}
	echo '</div></div>';

	foreach (['monthly', 'yearly'] as $period) {
		$yearly = $period === 'yearly';
		$pattern = $frequency === $period ? ($rule['pattern'] ?? 'date') : 'date';
		$periodInterval = $frequency === $period ? $interval : 1;
		echo '<div data-tp-repeat-for="', $period, '">';
		if ($yearly) {
			echo '<div class="tp-publication-pattern-line">', $txt['tp-publication-repeat-every'], ' ';
			$number('yearly_interval', $periodInterval, 999, $txt['tp-publication-repeat-years-unit']);
			echo ' ', $txt['tp-publication-repeat-years-unit'], '</div>';
		}
		$attribute = 'data-tp-repeat-pattern="' . $period . '"';
		echo '<div class="tp-publication-pattern-line">';
		$radio($period . '_pattern', 'date', $pattern, $txt['tp-publication-repeat-date'], $attribute);
		echo '<span data-tp-repeat-when-pattern="date">';
		if (!$yearly) {
			echo ' ', $txt['tp-publication-repeat-every'], ' ';
			$number('monthly_date_interval', $periodInterval, 999, $txt['tp-publication-repeat-months-unit']);
			echo ' ', $txt['tp-publication-repeat-months-unit'];
		}
		echo '</span></div><div class="tp-publication-pattern-line">';
		$radio($period . '_pattern', 'weekday', $pattern, $txt['tp-publication-repeat-weekday'], $attribute);
		echo '<span data-tp-repeat-when-pattern="weekday">';
		$select($period . '_ordinal', $ordinals, $rule['ordinal'] ?? 1, $txt['tp-publication-repeat-ordinal']);
		echo ' ';
		$select($period . '_weekday', $dayNames, $rule['weekday'] ?? 1, $txt['tp-publication-repeat-weekday']);
		if (!$yearly) {
			echo ' ', $txt['tp-publication-repeat-in'], ' ', $txt['tp-publication-repeat-every'], ' ';
			$number('monthly_weekday_interval', $periodInterval, 999, $txt['tp-publication-repeat-months-unit']);
			echo ' ', $txt['tp-publication-repeat-months-unit'];
		}
		echo '</span></div></div>';
	}
	echo '</dd>
				<dt><label for="', $prefix, '_end_type">', $txt['tp-publication-repeat-range'], '</label></dt>
				<dd><select id="', $prefix, '_end_type" name="', $prefix, '[end_type]" data-tp-repeat-range>';
	$options = [];
	foreach (\TinyPortal\Recurrence::END_TYPES as $option) {
		$options[$option] = $txt['tp-publication-repeat-' . $option];
	}
	$choices($options, $rule['end_type'] ?? 'never');
	echo '</select></dd>
				<dt data-tp-repeat-when-range="until"><label for="', $prefix, '_until">', $txt['tp-publication-repeat-until'], '</label></dt>
				<dd data-tp-repeat-when-range="until"><input type="date" id="', $prefix, '_until" name="', $prefix, '[until]" value="', $escape($rule['until'] ?? ''), '" data-tp-repeat-required></dd>
				<dt data-tp-repeat-when-range="count"><label for="', $prefix, '_count">', $txt['tp-publication-repeat-count'], '</label></dt>
				<dd data-tp-repeat-when-range="count"><input type="number" id="', $prefix, '_count" name="', $prefix, '[count]" min="1" max="10000" value="', $escape($rule['count'] ?? 10), '" data-tp-repeat-required></dd>
			</dl>
			<p class="smalltext">', $txt['tp-publication-repeat-help'], '</p>
		</div>';
}


function template_tp_publication_summary(array $schedule, string $mode)
{
	global $txt;

	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	};
	echo '<strong>', $txt['tp-publication-' . $mode], '</strong>';
	if ($mode === 'always') {
		return;
	}

	if ($mode === 'once' || $mode === 'yearly') {
		foreach (['start', 'end'] as $bound) {
			$value = $schedule[($mode === 'yearly' ? 'pub_yearly_' : 'pub_') . $bound] ?? null;
			if ($mode === 'yearly') {
				$display = !empty($value) && is_string($value) ? $escape($value) : $txt['tp-publication-invalid-value'];
			}
			else {
				$display = !empty($value) ? timeformat((int) $value) : $txt['tp-publication-no-limit'];
			}
			echo '<br>', $txt['tp-publication-' . $bound], ' ', $display;
		}
		if ($mode === 'yearly') {
			echo '<br>', sprintf($txt['tp-publication-timezone'], $escape(\TinyPortal\Publication::forumTimezone()->getName()));
		}
		return;
	}

	$stored = \TinyPortal\Publication::recurrence($schedule['pub_recurrence']);
	$zone = is_string($stored['timezone'] ?? null) ? @timezone_open($stored['timezone']) : false;
	try {
		$rule = $zone ? \TinyPortal\Recurrence::parse($stored, $zone) : [];
	}
	catch (\InvalidArgumentException $e) {
		$rule = [];
	}
	if (!$rule) {
		echo '<br>', $txt['tp-publication-repeat-invalid'];
		return;
	}

	$frequency = $rule['frequency'];
	$units = ['daily' => 'days', 'weekly' => 'weeks', 'monthly' => 'months', 'yearly' => 'years'];
	echo '<br>', $txt['tp-publication-repeat-' . $frequency], ' · ';
	if (!empty($rule['workdays'])) {
		echo $txt['tp-publication-repeat-workdays'];
	}
	else {
		echo $txt['tp-publication-repeat-every'], ' ', $rule['interval'], ' ', $txt['tp-publication-repeat-' . $units[$frequency] . '-unit'];
	}
	if (isset($rule['weekdays'])) {
		$days = [];
		foreach ($rule['weekdays'] as $day) {
			$days[] = $txt['days'][$day % 7];
		}
		echo '<br>', implode(', ', $days);
	}
	elseif (($rule['pattern'] ?? '') === 'weekday') {
		echo '<br>', $txt['tp-publication-repeat-ordinal-' . $rule['ordinal']], ' ', $txt['days'][$rule['weekday'] % 7];
	}

	foreach (['start', 'end'] as $bound) {
		echo '<br>', $txt['tp-publication-repeat-' . $bound], ' ', $escape(str_replace('T', ' ', $rule[$bound]));
	}
	echo '<br>', sprintf($txt['tp-publication-timezone'], $escape($rule['timezone']));
	if ($rule['end_type'] === 'until') {
		echo '<br>', $txt['tp-publication-repeat-range'], ' ', $escape($rule['until']);
	}
	elseif ($rule['end_type'] === 'count') {
		echo '<br>', sprintf($txt['tp-block-publications-count'], $rule['count']);
	}
	else {
		echo '<br>', $txt['tp-publication-repeat-never'];
	}
}

function template_tp_publication_overview_table(array $items, string $heading, string $empty, string $untitled, callable $editUrl)
{
	global $txt;

	if (!$items) {
		echo '<div class="noticebox">', $empty, '</div>';
		return;
	}

	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	};
	echo '<table class="table_grid tp_admin tp-publication-overview-list">
			<colgroup><col class="tp-publication-overview-name"><col><col class="tp-publication-overview-status"></colgroup>
			<thead><tr class="title_bar">
				<th scope="col" class="tpleft">', $heading, '</th>
				<th scope="col" class="tpleft">', $txt['tp-publication-mode'], '</th>
				<th scope="col" class="tpleft">', $txt['tp-status'], '</th>
			</tr></thead>
			<tbody>';
	foreach ($items as $item) {
		$title = trim((string) $item['title']) !== '' ? $escape($item['title']) : $untitled;
		$url = $editUrl($item);
		echo '<tr class="windowbg"><td class="tp_wrapanywhere">';
		echo $url === '' ? $title : '<a href="' . $escape($url) . '">' . $title . '</a>';
		echo '</td><td class="tp_wrapanywhere">';
		template_tp_publication_summary($item['schedule'], $item['mode']);
		echo '</td><td>', $txt[$item['status']], '</td></tr>';
	}
	echo '</tbody></table>';
}
