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

namespace TinyPortal;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

class Publication
{
	public static function isPublished(array $settings, int $now): bool
	{
		$recurrence = $settings['pub_recurrence'] ?? null;
		if ($recurrence !== null && $recurrence !== '') {
			$rule = self::recurrence($recurrence);
			return $rule !== [] && Recurrence::isPublished($rule, $now);
		}
		if (!empty($settings['pub_yearly_start']) || !empty($settings['pub_yearly_end'])) {
			$start = self::annualPublicationDate($settings['pub_yearly_start'] ?? null);
			$end = self::annualPublicationDate($settings['pub_yearly_end'] ?? null);
			if ($start === null || $end === null || $start === $end) {
				return false;
			}

			$current = self::annualClock($now);
			return $start < $end
				? $current >= $start && $current < $end
				: $current >= $start || $current < $end;
		}

		return (empty($settings['pub_start']) || $settings['pub_start'] < $now)
			&& (empty($settings['pub_end']) || $now < $settings['pub_end']);
	}

	public static function parsePublicationSchedule(array $input, array $stored, string $prefix): array
	{
		$annual = [
			'pub_yearly_start' => ($stored['pub_yearly_start'] ?? '') ?: null,
			'pub_yearly_end' => ($stored['pub_yearly_end'] ?? '') ?: null,
		];
		$mode = $input[$prefix . 'pub_mode'] ?? null;
		$clear = array_fill_keys(['pub_yearly_start', 'pub_yearly_end', 'pub_start', 'pub_end', 'pub_recurrence'], null);
		if ($mode === 'recurring') {
			$pattern = $input[$prefix . 'pub_repeat'] ?? null;
			if (!is_array($pattern)) {
				throw new \InvalidArgumentException('tp-publication-repeat-invalid');
			}
			$saved = self::recurrence($stored['pub_recurrence'] ?? null);
			$zone = $saved && is_string($saved['timezone'] ?? null) ? @timezone_open($saved['timezone']) : self::userTimezone();
			if (!$zone || ($pattern['timezone'] ?? '') !== $zone->getName()) {
				throw new \InvalidArgumentException('tp-publication-timezone-changed');
			}
			return ['pub_recurrence' => Recurrence::parse($pattern, $zone)] + $clear;
		}
		if ($mode === null && !empty($stored['pub_recurrence'])) {
			return ['pub_recurrence' => $stored['pub_recurrence']] + $clear;
		}
		if ($mode === 'always') {
			return $clear;
		}

		if ($mode === 'once') {
			$annual = array_fill_keys(array_keys($annual), null);
		}
		elseif ($mode !== null) {
			throw new \InvalidArgumentException('tp-publication-invalid');
		}

		$timezone = null;
		if (array_key_exists($prefix . 'pub_timezone', $input)) {
			$timezone = self::userTimezone();
			if ($input[$prefix . 'pub_timezone'] !== $timezone->getName()) {
				throw new \InvalidArgumentException('tp-publication-timezone-changed');
			}
		}

		return $annual + ['pub_recurrence' => null] + Util::parsePublicationPeriod($input, [
			'pub_start' => $prefix . 'pub_start',
			'pub_end' => $prefix . 'pub_end',
		], $stored, 0, $timezone);
	}

	public static function recurrence($value): array
	{
		$rule = is_string($value) ? json_decode($value, true) : $value;
		return is_array($rule) ? $rule : [];
	}

	private static function annualPublicationDate($value): ?string
	{
		if (is_string($value)
			&& preg_match('/\A([0-9]{2})-([0-9]{2}) ([01][0-9]|2[0-3]):[0-5][0-9]\z/', $value, $date)
			&& checkdate((int) $date[1], (int) $date[2], 2000)) {
			return $value;
		}

		return null;
	}

	public static function userTimezone(): \DateTimeZone
	{
		$identifier = function_exists('getUserTimezone') ? getUserTimezone() : null;
		$timezone = is_string($identifier) && $identifier !== '' ? @timezone_open($identifier) : false;

		return $timezone ?: self::forumTimezone();
	}

	public static function forumTimezone(): \DateTimeZone
	{
		global $modSettings;

		$identifier = $modSettings['default_timezone'] ?? '';
		$timezone = is_string($identifier) && $identifier !== '' ? @timezone_open($identifier) : false;

		return $timezone ?: new \DateTimeZone(date_default_timezone_get());
	}

	public static function annualClock(int $now): string
	{
		return (new \DateTimeImmutable('@' . $now))->setTimezone(self::forumTimezone())->format('m-d H:i');
	}

	public static function annualDateKey(?string $date): int
	{
		return (int) str_replace(['-', ' ', ':'], '', $date ?? '');
	}
}
