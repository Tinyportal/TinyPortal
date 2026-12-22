<?php
/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 * @license MPL 2.0
 */

namespace TinyPortal;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

class Recurrence
{
	public const FREQUENCIES = ['daily', 'weekly', 'monthly', 'yearly'];
	public const END_TYPES = ['never', 'until', 'count'];

	public static function parse(array $input, \DateTimeZone $zone): array
	{
		$start = self::date($input['start'] ?? null, 'Y-m-d\TH:i');
		$end = self::date($input['end'] ?? null, 'Y-m-d\TH:i');
		$frequency = $input['frequency'] ?? '';
		$dailyMode = $input['daily_mode'] ?? (!empty($input['workdays']) ? 'workdays' : 'interval');
		$pattern = is_string($frequency) ? ($input[$frequency . '_pattern'] ?? $input['pattern'] ?? '') : '';
		$intervalField = is_string($frequency) ? $frequency . '_interval' : '';
		if ($frequency === 'monthly' && in_array($pattern, ['date', 'weekday'], true)) {
			$intervalField = 'monthly_' . $pattern . '_interval';
		}
		$interval = $frequency === 'daily' && $dailyMode === 'workdays'
			? 1 : self::number($input[$intervalField] ?? $input['interval'] ?? null, 1, 999);
		$endType = $input['end_type'] ?? '';
		if (!$start || !$end || !$interval || !in_array($frequency, self::FREQUENCIES, true)
			|| !in_array($endType, self::END_TYPES, true)) {
			throw new \InvalidArgumentException('tp-publication-repeat-invalid');
		}
		if ($end <= $start) {
			throw new \InvalidArgumentException('tp-publication-order');
		}
		$rule = [
			'start' => $input['start'], 'end' => $input['end'], 'timezone' => $zone->getName(),
			'frequency' => $frequency, 'interval' => $interval, 'end_type' => $endType,
		];
		if ($frequency === 'daily') {
			if (!in_array($dailyMode, ['interval', 'workdays'], true)) {
				throw new \InvalidArgumentException('tp-publication-repeat-invalid');
			}
			$rule['workdays'] = $dailyMode === 'workdays';
		}
		if ($frequency === 'weekly') {
			$days = $input['weekdays'] ?? [];
			if (!is_array($days) || !$days || count($days) > 7) {
				throw new \InvalidArgumentException('tp-publication-repeat-weekdays-required');
			}
			$days = array_map(static function ($day) { return self::number($day, 1, 7); }, $days);
			if (in_array(null, $days, true)) {
				throw new \InvalidArgumentException('tp-publication-repeat-invalid');
			}
			sort($days, SORT_NUMERIC);
			$rule['weekdays'] = array_values(array_unique($days));
		}
		if (in_array($frequency, ['monthly', 'yearly'], true)) {
			$rule['pattern'] = $pattern;
			if (!in_array($rule['pattern'], ['date', 'weekday'], true)) {
				throw new \InvalidArgumentException('tp-publication-repeat-invalid');
			}
			if ($pattern === 'weekday') {
				$rule['ordinal'] = self::number($input[$frequency . '_ordinal'] ?? $input['ordinal'] ?? null, 1, 5);
				$rule['weekday'] = self::number($input[$frequency . '_weekday'] ?? $input['weekday'] ?? null, 1, 7);
				if (!$rule['ordinal'] || !$rule['weekday']) {
					throw new \InvalidArgumentException('tp-publication-repeat-invalid');
				}
			}
		}
		if ($endType === 'until') {
			$until = self::date($input['until'] ?? null, 'Y-m-d');
			if (!$until || $until < $start->setTime(0, 0)) {
				throw new \InvalidArgumentException('tp-publication-repeat-invalid');
			}
			$rule['until'] = $input['until'];
		}
		elseif ($endType === 'count') {
			$rule['count'] = self::number($input['count'] ?? null, 1, 10000);
			if (!$rule['count']) {
				throw new \InvalidArgumentException('tp-publication-repeat-invalid');
			}
		}

		return $rule;
	}

	public static function isPublished(array $stored, int $now): bool
	{
		$zone = isset($stored['timezone']) && is_string($stored['timezone']) ? @timezone_open($stored['timezone']) : false;
		if (!$zone) {
			return false;
		}
		try {
			$rule = self::parse($stored, $zone);
		}
		catch (\InvalidArgumentException $e) {
			return false;
		}

		$start = self::date($rule['start'], 'Y-m-d\TH:i');
		$end = self::date($rule['end'], 'Y-m-d\TH:i');
		$duration = $end->getTimestamp() - $start->getTimestamp();
		$anchor = $start->setTime(0, 0);
		$today = (new \DateTimeImmutable('@' . $now))->setTimezone($zone)->format('Y-m-d');
		$limit = self::date(min($today, $rule['until'] ?? $today), 'Y-m-d');
		if (!$limit || $limit < $anchor) {
			return false;
		}

		$step = $rule['interval'];
		$bucket = self::bucket($rule, $anchor, $limit);
		if ($rule['end_type'] === 'count') {
			$last = self::countLimit($rule, $anchor, $limit, $bucket);
			if ($last && $last < $limit) {
				$limit = $last;
				$bucket = self::bucket($rule, $anchor, $limit);
			}
		}

		for ($index = $bucket; $index >= 0; $index -= $step) {
			foreach (array_reverse(self::dates($rule, $anchor, $index)) as $day) {
				if ($day < $anchor || $day > $limit) {
					continue;
				}
				$wallStart = $day->setTime((int) $start->format('H'), (int) $start->format('i'));
				$wallEnd = $wallStart->modify('+' . $duration . ' seconds');
				try {
					$window = Util::parsePublicationPeriod([
						'start' => $wallStart->format('Y-m-d\TH:i'), 'start_occurrence' => 'first',
						'end' => $wallEnd->format('Y-m-d\TH:i'), 'end_occurrence' => 'last',
					], ['pub_start' => 'start', 'pub_end' => 'end'], [], null, $zone);
				}
				catch (\InvalidArgumentException $e) {
					// Skip a scheduled occurrence with a nonexistent local start or end.
					continue;
				}
				if ($window['pub_start'] <= $now) {
					return $now < $window['pub_end'];
				}
			}
		}
		return false;
	}

	private static function date($value, string $format): ?\DateTimeImmutable
	{
		if (!is_string($value) || strpos($value, "\0") !== false || substr($value, 0, 4) === '0000') {
			return null;
		}
		$date = \DateTimeImmutable::createFromFormat('!' . $format, $value, new \DateTimeZone('UTC'));
		return $date !== false && $date->format($format) === $value ? $date : null;
	}

	private static function number($value, int $min, int $max): ?int
	{
		if ((!is_string($value) && !is_int($value)) || !ctype_digit((string) $value)) {
			return null;
		}
		$value = (int) $value;
		return $value >= $min && $value <= $max ? $value : null;
	}

	private static function bucket(array $rule, \DateTimeImmutable $anchor, \DateTimeImmutable $limit): int
	{
		switch ($rule['frequency']) {
			case 'daily':
				$days = (int) $anchor->diff($limit)->days;
				$distance = $days;
				if (!empty($rule['workdays'])) {
					$days++;
					$distance = intdiv($days, 7) * 5 - 1;
					$weekday = (int) $anchor->format('N') - 1;
					for ($i = 0; $i < $days % 7; $i++) {
						$distance += ($weekday + $i) % 7 < 5 ? 1 : 0;
					}
				}
				break;
			case 'weekly':
				$distance = intdiv((int) $anchor->modify('monday this week')->diff($limit)->days, 7);
				break;
			case 'monthly':
				$distance = ((int) $limit->format('Y') - (int) $anchor->format('Y')) * 12
					+ (int) $limit->format('n') - (int) $anchor->format('n');
				break;
			default:
				$distance = (int) $limit->format('Y') - (int) $anchor->format('Y');
				break;
		}
		return $distance < 0 ? -1 : intdiv($distance, $rule['interval']) * $rule['interval'];
	}

	private static function countLimit(array $rule, \DateTimeImmutable $anchor, \DateTimeImmutable $limit, int $bucket): ?\DateTimeImmutable
	{
		$step = $rule['interval'];
		if ($rule['frequency'] === 'daily') {
			$last = ($rule['count'] - 1) * $step;
			return $last > $bucket ? null : self::dates($rule, $anchor, $last)[0];
		}
		if ($rule['frequency'] === 'weekly') {
			$first = array_values(array_filter(self::dates($rule, $anchor, 0), static function ($day) use ($anchor) {
				return $day >= $anchor;
			}));
			if ($rule['count'] <= count($first)) {
				return $first[$rule['count'] - 1];
			}
			$offset = $rule['count'] - count($first) - 1;
			$size = count($rule['weekdays']);
			$index = (intdiv($offset, $size) + 1) * $step;
			return $index > $bucket ? null : self::dates($rule, $anchor, $index)[$offset % $size];
		}
		$remaining = $rule['count'];
		for ($index = 0; $index <= $bucket; $index += $step) {
			foreach (self::dates($rule, $anchor, $index) as $day) {
				if ($day > $limit) {
					return null;
				}
				if ($day >= $anchor && --$remaining === 0) {
					return $day;
				}
			}
		}
		return null;
	}

	private static function dates(array $rule, \DateTimeImmutable $anchor, int $index): array
	{
		switch ($rule['frequency']) {
			case 'daily':
				if (!empty($rule['workdays'])) {
					if ((int) $anchor->format('N') > 5) {
						$anchor = $anchor->modify('next monday');
					}
					$days = $index % 5;
					$index = intdiv($index, 5) * 7 + $days + ((int) $anchor->format('N') + $days > 5 ? 2 : 0);
				}
				return [$anchor->modify('+' . $index . ' days')];
			case 'weekly':
				$monday = $anchor->modify('monday this week')->modify('+' . $index . ' weeks');
				return array_map(static function (int $day) use ($monday) {
					return $monday->modify('+' . ($day - 1) . ' days');
				}, $rule['weekdays']);
			case 'monthly':
				$month = $anchor->modify('first day of this month')->modify('+' . $index . ' months');
				break;
			default:
				$month = $anchor->setDate((int) $anchor->format('Y') + $index, (int) $anchor->format('n'), 1);
				break;
		}
		$last = (int) $month->format('t');
		$day = (int) $anchor->format('j');
		if ($rule['pattern'] === 'weekday') {
			$day = 1 + ($rule['weekday'] - (int) $month->format('N') + 7) % 7 + 7 * ($rule['ordinal'] - 1);
			if ($rule['ordinal'] === 5 && $day > $last) {
				$day -= 7;
			}
		}
		return $day > $last ? [] : [$month->modify('+' . ($day - 1) . ' days')];
	}
}
