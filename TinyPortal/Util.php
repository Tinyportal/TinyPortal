<?php
/**
 * @package TinyPortal
 * @version 3.2.0
 * @author tinoest - https://www.tinyportal.net
 * @founder Bloc
 * @license MPL 2.0
 *
 * Handles all TinyPortal Util operations
 *
 * The contents of this file are subject to the Mozilla Public License Version 2.0
 * (the "License"); you may not use this package except in compliance with
 * the License. You may obtain a copy of the License at
 * http://www.mozilla.org/MPL/
 *
 * Copyright (C) - The TinyPortal Team
 *
 * This file contains code covered by:
 * author: tinoest - https://tinoest.co.uk
 * license: BSD-3-Clause
 *
 */

namespace TinyPortal;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

// Static method to call smcFunc calls which are not database related.
class Util
{
	public const PUBLICATION_DATE_FORMAT = 'Y-m-d\TH:i';

	public static function parsePublicationDate($value, ?int $storedTimestamp, bool $optional = true): ?int
	{
		if ($optional && $value === '') {
			return null;
		}

		$format = self::PUBLICATION_DATE_FORMAT;
		if (is_string($value) && preg_match('/\A(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/', $value)) {
			// Preserve the original instant, including seconds, when the displayed minute is unchanged.
			if ($storedTimestamp !== null && date($format, $storedTimestamp) === $value) {
				return $storedTimestamp;
			}

			$date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
			if ($date !== false && $date->format($format) === $value) {
				return $date->getTimestamp();
			}
		}

		throw new \InvalidArgumentException('tp-publication-invalid');
	}

	private static function parseLocalPublicationDate($value, ?int $stored, \DateTimeZone $timezone, $occurrence): ?int
	{
		if ($value === '') {
			return null;
		}

		$format = self::PUBLICATION_DATE_FORMAT;
		$local = is_string($value) && preg_match('/\A(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/', $value)
			? \DateTimeImmutable::createFromFormat('!' . $format, $value, new \DateTimeZone('UTC'))
			: false;
		if ($local === false || $local->format($format) !== $value) {
			throw new \InvalidArgumentException('tp-publication-invalid');
		}

		// Treat the local fields as UTC temporarily to find all matching offsets.
		$wallTime = $local->getTimestamp();
		$transitions = $timezone->getTransitions($wallTime - 172800, $wallTime + 172800);
		$offsets = $transitions === false ? [$timezone->getOffset($local)] : array_unique(array_column($transitions, 'offset'));
		$matches = [];
		foreach ($offsets as $offset) {
			$candidate = $wallTime - $offset;
			if ((new \DateTimeImmutable('@' . $candidate))->setTimezone($timezone)->format($format) === $value) {
				$matches[] = $candidate;
			}
		}
		if ($matches === []) {
			throw new \InvalidArgumentException('tp-publication-time-gap');
		}

		sort($matches, SORT_NUMERIC);
		$storedOffset = null;
		if ($stored !== null) {
			$storedDate = (new \DateTimeImmutable('@' . $stored))->setTimezone($timezone);
			if ($storedDate->format($format) === $value) {
				$storedOffset = $storedDate->getOffset();
			}
		}
		if (count($matches) === 1 || $occurrence === 'first') {
			$timestamp = $matches[0];
		}
		elseif ($occurrence === 'last') {
			$timestamp = end($matches);
		}
		elseif ($storedOffset !== null) {
			return $stored;
		}
		else {
			throw new \InvalidArgumentException('tp-publication-time-overlap');
		}

		return $storedOffset === $wallTime - $timestamp ? $stored : $timestamp;
	}

	public static function parsePublicationPeriod(array $input, array $fields, array $stored, ?int $unsetValue = null, ?\DateTimeZone $timezone = null): array
	{
		$period = [];
		foreach ($fields as $setting => $field) {
			$timestamp = isset($stored[$setting]) ? (int) $stored[$setting] : null;
			if ($timestamp === $unsetValue) {
				$timestamp = null;
			}

			$period[$setting] = $timestamp;
			if (array_key_exists($field, $input)) {
				$period[$setting] = $timezone === null
					? self::parsePublicationDate($input[$field], $timestamp)
					: self::parseLocalPublicationDate($input[$field], $timestamp, $timezone, $input[$field . '_occurrence'] ?? '');
			}
		}

		if (isset($period['pub_start'], $period['pub_end']) && $period['pub_start'] >= $period['pub_end']) {
			throw new \InvalidArgumentException('tp-publication-order');
		}

		return $period;
	}

	public static function orderMenuChildren(array $items)
	{
		ksort($items, SORT_NUMERIC);
		$last = 0;
		foreach ($items as $item) {
			$last = max($last, min(2147483647, (int) $item['subtype']));
		}

		foreach ($items as &$item) {
			$position = min(2147483647, (int) $item['subtype']);
			if ($position <= 0) {
				$position = $last = $last < 2147483647 ? $last + 1 : $last;
			}
			$item['submenu_pos'] = $position;
		}
		unset($item);

		uasort($items, static function ($a, $b) {
			return ($a['submenu_pos'] <=> $b['submenu_pos']) ?: ((int) $a['id'] <=> (int) $b['id']);
		});
		return $items;
	}

	public static function menuActions(): array
	{
		return [
			'searcharticle' => ['?action=tportal;sa=searcharticle', 'tp-menu-article-search', ['tp_can_search']],
			'searchdownload' => ['?action=tportal;sa=download;dl=search', 'tp-menu-download-search', ['tp_can_search'], 'downloads'],
			'downloads' => ['?action=tportal;sa=download;dl=0', 'tp-downloads', [], 'downloads'],
			'downloadstats' => ['?action=tportal;sa=download;dl=stats', 'tp-dl-section-stats', [], 'downloads'],
			'uploadfile' => ['?action=tportal;sa=download;dl=upload', 'tp-menu-upload-file', ['tp_dlmanager', 'tp_dlupload'], 'downloads'],
			'myarticles' => ['?action=tportal;sa=myarticles', 'tp-myarticles', [], 'member'],
			'writehtml' => ['?action=tportal;sa=addarticle_html', 'tp-submitarticle', ['tp_submithtml']],
			'writebbc' => ['?action=tportal;sa=addarticle_bbc', 'tp-submitarticlebbc', ['tp_submitbbc']],
			'tpadmin' => ['?action=tpadmin', 'tp-adminmenu', ['tp_settings', 'tp_articles', 'tp_blocks', 'tp_dlmanager', 'tp_can_admin_shout', 'tp_can_list_images']],
			'adminarticles' => ['?action=tpadmin;sa=articles', 'tp-articles', ['tp_articles']],
			'adminblocks' => ['?action=tpadmin;sa=blocks', 'tp-blocks', ['tp_blocks']],
			'adminmenu' => ['?action=tpadmin;sa=menubox', 'tp-menumanager', ['tp_blocks']],
		];
	}

	public static function menuActionType($url): ?string
	{
		global $scripturl;

		$route = strpos($url, $scripturl . '?') === 0 ? substr($url, strlen($scripturl)) : $url;
		foreach (self::menuActions() as $type => [$destination]) {
			if ($route === $destination) {
				return $type;
			}
		}

		return null;
	}

	public static function menuItemSettings(?string $value): array
	{
		// Existing menu items store only a comma-separated membergroup list.
		$settings = json_decode((string) $value, true);
		if (is_array($settings) && isset($settings['groups']) && is_string($settings['groups'])) {
			return [
				'groups' => $settings['groups'],
				'auto_title' => ($settings['auto_title'] ?? false) === true,
				'titles' => isset($settings['titles']) && is_array($settings['titles']) ? array_filter($settings['titles'], 'is_string') : [],
			];
		}
		return ['groups' => (string) $value, 'titles' => [], 'auto_title' => false];
	}

	public static function menuItemTitle(string $default, ?string $value, string $url = ''): string
	{
		global $user_info, $context, $txt;

		$language = $user_info['language'] ?? $context['user']['language'] ?? '';
		$settings = self::menuItemSettings($value);
		$title = $settings['auto_title'] ? '' : ($settings['titles'][$language] ?? '');
		if ($settings['auto_title']) {
			// Only resolve known actions and the TinyPortal root, never arbitrary language keys.
			$type = self::menuActionType($url);
			$key = $url === '#' ? 'tp-tphelp' : (self::menuActions()[$type][1] ?? null);
			if ($key !== null && isset($txt[$key]) && is_string($txt[$key])) {
				$title = $txt[$key];
			}
		}

		return $title !== '' ? htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) : $default;
	}

	public static function canSeeMenuItem(?string $value): bool
	{
		global $user_info;

		$groups = self::menuItemSettings($value)['groups'];
		return $groups === '' || array_intersect(explode(',', $groups), $user_info['groups'] ?? []) !== [];
	}

	public static function menuIconFilename($icon)
	{
		$path = is_string($icon) ? str_replace('\\', '/', trim($icon)) : '';
		if (preg_match('~^(?:https?:)?//~i', $path)) {
			$path = rawurldecode(parse_url($path, PHP_URL_PATH) ?? '');
		}

		$filename = basename($path);
		return preg_match('~^[^"<>?#%\x00-\x1f]+\.(?:png|gif|jpe?g|webp|svg|ico|avif|bmp)$~iD', $filename) ? $filename : '';
	}

	public static function imageDirectory(): string
	{
		global $boarddir, $context;

		$directory = ($context['TPortal']['image_upload_path'] ?? '') ?: $boarddir . '/tp-images';
		return rtrim(str_replace('\\', '/', $directory), '/');
	}

	public static function imageUrl(string $filename, string $folder = ''): string
	{
		global $boarddir, $boardurl;

		$root = rtrim(str_replace('\\', '/', $boarddir), '/') . '/';
		$directory = self::imageDirectory();
		$inside = DIRECTORY_SEPARATOR === '\\' ? strncasecmp($directory, $root, strlen($root)) === 0 : strpos($directory, $root) === 0;
		if (!$inside || $filename === '' || preg_match('~[/\x5c\x00-\x1f]~', $filename)) {
			return '';
		}

		$parts = explode('/', substr($directory, strlen($root)));
		if ($folder !== '') {
			$parts[] = $folder;
		}
		$parts[] = $filename;
		return rtrim($boardurl, '/') . '/' . implode('/', array_map('rawurlencode', $parts));
	}

	public static function menuIconUrl($icon)
	{
		return self::imageUrl(self::menuIconFilename($icon), 'menuicons');
	}


	// Share the file list between the icon pickers, form validation and rendering.
	public static function downloadIcons(): array
	{
		global $boarddir;
		static $icons = [];

		$directory = $boarddir . '/tp-downloads/icons';
		if (!isset($icons[$directory])) {
			$icons[$directory] = [];
			if (is_dir($directory)) {
				foreach (@scandir($directory, SCANDIR_SORT_NONE) ?: [] as $file) {
					if (preg_match('~^[^/\x5c\x00-\x1f"<>]+\.(?:gif|png|jpe?g)$~iD', $file)
						&& !is_link($directory . '/' . $file) && is_file($directory . '/' . $file)) {
						$icons[$directory][] = $file;
					}
				}
				sort($icons[$directory], SORT_STRING);
			}
		}

		return $icons[$directory];
	}

	public static function downloadIconFilename($value): ?string
	{
		return is_string($value) && in_array($value, self::downloadIcons(), true) ? $value : null;
	}

	public static function downloadIconUrl($path): string
	{
		global $boardurl;

		if (!is_string($path) || $path === '') {
			return '';
		}

		$directory = rtrim($boardurl, '/') . '/tp-downloads/icons/';
		if (strpos($path, $directory) === 0) {
			$path = substr($path, strlen($directory));
		}
		elseif (preg_match('~^(?:https?:)?//~i', $path)) {
			// Older installations also stored full URLs. Never accept these as form choices.
			$url = strpos($path, '//') === 0 ? 'https:' . $path : $path;
			return !preg_match('~[\x00-\x20\x5c"<>]~', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false
				? $path : '';
		}

		// Prefer a literal filename, including a literal percent sign, before decoding old URLs.
		$file = self::downloadIconFilename($path) ?? self::downloadIconFilename(rawurldecode($path));
		return $file === null ? '' : $directory . rawurlencode($file);
	}

	// Return the address of a download screenshot, or an empty string if there is nothing to show.
	public static function downloadThumbUrl($screenshot, string $folder = 'thumb'): string
	{
		global $boarddir, $boardurl, $context;

		if (!is_string($screenshot) || $screenshot === '') {
			return '';
		}
		// A screenshot linked from another site has no local thumbnail.
		if (preg_match('~^https?://~i', $screenshot)) {
			return filter_var($screenshot, FILTER_VALIDATE_URL) !== false ? $screenshot : '';
		}

		$path = $context['TPortal']['image_upload_path'];
		$file = 'dlmanager/' . $folder . '/' . $screenshot;
		return is_file($path . $file) ? str_replace($boarddir, $boardurl, $path) . $file : '';
	}

	public static function __callStatic($call, $vars)
	{
		global $smcFunc;
		if (array_key_exists($call, $smcFunc)) {
			// It's faster to call directly, failover to call_user_func_array
			switch (count($vars)) {
				case 1:
					return $smcFunc[$call]($vars[0]);
					break;
				case 2:
					return $smcFunc[$call]($vars[0], $vars[1]);
					break;
				case 3:
					return $smcFunc[$call]($vars[0], $vars[1], $vars[2]);
					break;
				case 4:
					return $smcFunc[$call]($vars[0], $vars[1], $vars[2], $vars[3]);
					break;
				case 5:
					return $smcFunc[$call]($vars[0], $vars[1], $vars[2], $vars[3], $vars[4]);
					break;
				default:
					return call_user_func_array($smcFunc[$call], $vars);
					break;
			}
		}
		return false;
	}

	public static function positiveIds($values): array
	{
		if (is_string($values)) {
			$values = explode(',', $values);
		}
		if (!is_array($values)) {
			return [];
		}

		$ids = [];
		foreach ($values as $value) {
			if (!is_int($value) && !is_string($value)) {
				continue;
			}
			$id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			if ($id !== false) {
				$ids[$id] = $id;
			}
		}

		return array_values($ids);
	}

	public static function find_in_set($data, $field, $arg = 'OR')
	{
		$dB = Database::getInstance();

		if (($arg != 'OR') && ($arg != 'AND')) {
			return;
		}

		if (is_null($data)) {
			return;
		}

		array_walk(
			$data,
			function (&$value, $key) use ($dB) {
				$value = $dB->db_quote('{string:value}', ['value' => $value]);
			}
		);

		$str = '';
		if (TP_PGSQL == false) {
			if ($arg == 'OR') {
				$str = '(FIND_IN_SET(' . implode(', ' . $field . ') ' . $arg . ' FIND_IN_SET(', $data) . ', ' . $field . '))';
			}
			else {
				$str = 'AND (FIND_IN_SET(' . implode(', ' . $field . ') OR FIND_IN_SET(', $data) . ', ' . $field . '))';
			}
		}
		else {
			$comparisons = [];
			foreach ($data as $value) {
				$comparisons[] = $value . " = ANY (string_to_array(" . $field . ", ','))";
			}

			$condition = empty($comparisons) ? 'FALSE' : implode(' OR ', $comparisons);
			$str = ($arg === 'AND' ? 'AND ' : '') . '(' . $condition . ')';
		}

		return $str;
	}

	public static function http_parse_query($queryString, $argSeparator = '&', $decType = PHP_QUERY_RFC1738)
	{
		$result = [];
		$parts = explode($argSeparator, $queryString);

		foreach ($parts as $part) {
			list($paramName, $paramValue) = explode('=', $part, 2);

			switch ($decType) {
				case PHP_QUERY_RFC3986:
					$paramName = rawurldecode($paramName);
					$paramValue = rawurldecode($paramValue);
					break;

				case PHP_QUERY_RFC1738:
				default:
					$paramName = urldecode($paramName);
					$paramValue = urldecode($paramValue);
					break;
			}

			if (preg_match_all('/\[([^\]]*)\]/m', $paramName, $matches)) {
				$paramName = self::substr($paramName, 0, strpos($paramName, '['));
				$keys = array_merge([$paramName], $matches[1]);
			}
			else {
				$keys = [$paramName];
			}

			$target = &$result;

			foreach ($keys as $index) {
				if ($index === '') {
					if (isset($target)) {
						if (is_array($target)) {
							$intKeys = array_filter(array_keys($target), 'is_int');
							$index = count($intKeys) ? max($intKeys) + 1 : 0;
						}
						else {
							$target = [$target];
							$index = 1;
						}
					}
					else {
						$target = [];
						$index = 0;
					}
				}
				elseif (isset($target[$index]) && !is_array($target[$index])) {
					$target[$index] = [$target[$index]];
				}

				$target = &$target[$index];
			}

			if (is_array($target)) {
				$target[] = $paramValue;
			}
			else {
				$target = $paramValue;
			}
		}

		return $result;
	}

	// These settings can be changed without full admin rights and are printed in the page or used in a template.
	public static function cleanPrintedSettings(array $settings): array
	{
		$rules = [
			'class' => '(?:articles|boardnews)_(?:divheader|headerstyle|divbody)|block_layout_[a-z]+|blockgrid_[a-z]+',
			'number' => 'padding|(?:left|right)bar_width|panelstyle_[a-z]+|frontpage_(?:layout|limit|limit_len)|maxstars|editorheight'
				. '|icon_(?:width|height|max_size)|image_max_size|shoutbox_(?:limit|refresh|maxlength|scrollduration)',
			'color' => 'shoutbox_(?:textcolor|timecolor|linecolor[12])',
			'height' => 'blockheight_[a-z]+',
			'url' => 'front_placement_url',
			'text' => 'frontpage_title|hidebars_custom|shoutbox_timeformat2',
		];

		foreach ($settings as $name => $value) {
			if (!is_string($value) || $value === '') {
				continue;
			}
			foreach ($rules as $rule => $names) {
				if (!preg_match('~^(?:' . $names . ')$~D', (string) $name)) {
					continue;
				}
				if ($rule === 'class') {
					$value = preg_replace('~[^A-Za-z0-9_ -]~', '', $value);
				}
				elseif ($rule === 'number') {
					$value = (string) (int) $value;
				}
				elseif ($rule === 'color') {
					$value = preg_match('~^[A-Za-z0-9#(),.% -]+$~D', $value) ? $value : '';
				}
				elseif ($rule === 'height') {
					$value = preg_match('~^(?:auto|[0-9]+(?:\.[0-9]+)?(?:px|%|em|rem|vh|vw)?)$~D', trim($value)) ? trim($value) : '';
				}
				else {
					// Only web addresses and relative addresses are allowed here.
					if ($rule === 'url' && preg_match('~^(?!https?://)[^/?#]*:~i', trim(html_entity_decode($value, ENT_QUOTES, 'UTF-8')))) {
						$value = '';
					}
					$value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
				}
				$settings[$name] = $value;
				break;
			}
		}

		return $settings;
	}

	public static function checkboxChecked($checkbox)
	{
		return self::filter($checkbox, 'post', 'string');
	}

	public static function shortenString(&$string, $length, $renderedHtml = false)
	{
		if ((int) $length <= 0) {
			return false;
		}

		if ($renderedHtml || self::isHTML($string)) {
			if (class_exists('\DOMDocument')) {
				$dom = new \DOMDocument('1.0', 'UTF-8');
				$loaded = $dom->loadHTML(
					'<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8"></head><body>'
					. $string . '</body></html>',
					LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
				);
				$body = $loaded ? $dom->getElementsByTagName('body')->item(0) : null;

				if ($body !== null) {
					$cutOffPos = self::wordCutoff($body->textContent, $length);
					if ($cutOffPos === false) {
						return false;
					}

					$reachedLimit = false;
					$totalLen = 0;
					$toRemove = [];
					self::walkHTML($body, $cutOffPos, $reachedLimit, $totalLen, $toRemove);
					foreach ($toRemove as $child) {
						$child->parentNode->removeChild($child);
					}

					$string = '';
					foreach ($body->childNodes as $child) {
						$string .= $dom->saveHTML($child);
					}
					return true;
				}
			}

			// Preserve line breaks in a plain-text excerpt if DOM is unavailable.
			$text = html_entity_decode(
				strip_tags(preg_replace('~<br\s*/?>~i', "\n", $string)),
				ENT_QUOTES | ENT_HTML5,
				'UTF-8'
			);
			$cutOffPos = self::wordCutoff($text, $length);
			if ($cutOffPos === false) {
				return false;
			}

			$string = nl2br(htmlspecialchars(
				mb_substr($text, 0, $cutOffPos, 'UTF-8'),
				ENT_QUOTES | ENT_SUBSTITUTE,
				'UTF-8'
			));
			return true;
		}

		// Normalize the same entities as before looking for a space.
		$string = preg_replace('/&nbsp;|&zwnj;|&raquo;|&laquo;|&gt;/', ' ', $string);

		// Spaces inside BBCode tag attributes are part of the markup.
		$boundaryText = preg_replace_callback(
			'~\[/?[a-zA-Z0-9_-]+(?:[= ][^\]]*)?\]~',
			static function ($match) {
				return str_replace(' ', '_', $match[0]);
			},
			$string
		);
		$cutOffPos = self::wordCutoff($boundaryText, $length);
		if ($cutOffPos === false) {
			return false;
		}

		// Keep complete BBCode spans that cross the cutoff.
		$prefix = mb_substr($string, 0, $cutOffPos, 'UTF-8');
		if (preg_match_all('~\[(/?)([a-zA-Z0-9_-]+)(?:[= ][^\]]*)?\]~', $prefix, $tags, PREG_SET_ORDER)) {
			$openTags = [];
			foreach ($tags as $tag) {
				$name = strtolower($tag[2]);
				$openTags[$name] = ($openTags[$name] ?? 0) + ($tag[1] === '/' ? -1 : 1);
			}
			foreach ($openTags as $name => $count) {
				$tagEnd = $cutOffPos;
				while ($count-- > 0) {
					$closingTag = '[/' . $name . ']';
					$closingPos = mb_stripos($string, $closingTag, $tagEnd, 'UTF-8');
					if ($closingPos === false) {
						break;
					}
					$tagEnd = $closingPos + strlen($closingTag);
				}
				$cutOffPos = max($cutOffPos, $tagEnd);
			}

			$cutOffPos = mb_strpos($boundaryText, ' ', $cutOffPos, 'UTF-8');
			if ($cutOffPos === false) {
				return false;
			}
		}

		$string = mb_substr($string, 0, $cutOffPos, 'UTF-8');
		return true;
	}

	private static function wordCutoff($text, $length)
	{
		if (mb_strlen($text, 'UTF-8') <= $length) {
			return false;
		}

		$prefix = mb_substr($text, 0, (int) $length + 1, 'UTF-8');
		$space = mb_strrpos($prefix, ' ', 0, 'UTF-8');
		if ($space !== false && trim(mb_substr($prefix, 0, $space, 'UTF-8')) !== '') {
			return $space;
		}

		// Let a first word longer than the limit run to its next space.
		$firstWordEnd = mb_strpos(ltrim($text, ' '), ' ', 0, 'UTF-8');
		return $firstWordEnd === false ? false : strlen($text) - strlen(ltrim($text, ' ')) + $firstWordEnd;
	}

	public static function walkHTML(\DomNode $node, $length, &$reachedLimit, &$totalLen, &$toRemove)
	{
		if ($reachedLimit == true) {
			$toRemove[] = $node;
		}
		else {
			if ($node instanceof \DomText) {
				$text = $node->nodeValue;
				$remaining = $length - $totalLen;
				$nodeLen = mb_strlen($text, 'UTF-8');

				if ($nodeLen > $remaining) {
					$node->nodeValue = mb_substr($text, 0, $remaining, 'UTF-8');
				}

				$totalLen += $nodeLen;
				$reachedLimit = $totalLen >= $length;
			}

			if (isset($node->childNodes)) {
				foreach ($node->childNodes as $child) {
					self::walkHTML($child, $length, $reachedLimit, $totalLen, $toRemove);
				}
			}
		}

		return;
	}

	public static function prepareBBCForStorage(string $body): string
	{
		global $smcFunc, $modSettings;

		$body = $smcFunc['htmlspecialchars']($body, ENT_QUOTES);
		if (stripos($body, '[html]') === false || !allowedTo('bbc_html')
			|| empty($modSettings['enableBBC'])
			|| in_array('html', array_map('trim', explode(',', strtolower($modSettings['disabledBBC'] ?? ''))), true)) {
			return $body;
		}

		// Follow SMF's HTML storage convention without modifying other BBC or normal line breaks.
		return preg_replace_callback(
			'~\[(code|nobbc|php)(?:=[^\]]*)?\].*?\[/\1\](*SKIP)(*F)|\[html\](.*?)\[/html\]~is',
			static function ($match) {
				return '[html]' . strtr(un_htmlspecialchars($match[2]), [
					"\n" => '&#13;',
					'  ' => ' &#32;',
					'[' => '&#91;',
					']' => '&#93;',
				]) . '[/html]';
			},
			$body
		);
	}

	public static function prepareBBCForEditor(string $body): string
	{
		// Older SMF-preparsed content can contain HTML breaks outside actual HTML blocks.
		$body = preg_replace('~\[html\].*?\[/html\](*SKIP)(*F)|<br\s*/?>~is', "\n", $body);

		return htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	}

	public static function parseBBC($string)
	{
		if (preg_match_all('/\[([a-zA-Z=0-9_\-]+?)\](.+?)\[\/\1\]/', $string, $matches) > 0) {
			return $matches;
		}

		return false;
	}

	public static function isHTML($string)
	{
		// Remove any HTML which might be in bbc html tags for this check, this means bbc with html will break the shortenString function
		$string = preg_replace('~\[html\].*?\[/html\]~is', '', $string);

		return preg_match("~\/[a-z]*>~i", $string) != 0;
	}

	public static function hasLinks($string)
	{
		if (!is_string($string) || $string === '') {
			return false;
		}

		// An image is not a link, so leave image addresses out of the check.
		$string = preg_replace('~\[img\b[^\]]*\].*?\[/img\]~is', '', $string) ?? $string;
		if (preg_match('~(?:https?|ftps?)://|\bwww\.\S|\[(?:i?url|ftp)\b~i', $string)) {
			return true;
		}

		// SMF also turns bare domains, such as example.com, into links.
		return preg_match('~<a\b[^>]*\bhref="(?:https?:)?//~i', parse_bbc($string)) === 1;
	}

	public static function xssClean($string)
	{
		// URL decode
		$string = urldecode($string);
		// Convert Hexadecimals
		$string = preg_replace_callback('!(&#|\\\)[xX]([0-9a-fA-F]+);?!', function ($m) {
			return chr(hexdec($m[2]));
		}, $string);
		// Clean up entities
		$string = preg_replace('!(&#0+[0-9]+)!', '$1;', $string);
		// Decode entities
		$string = html_entity_decode($string, ENT_NOQUOTES, 'UTF-8');
		// Strip whitespace characters
		$string = preg_replace('!\s!', '', $string);
		// Set the patterns we'll test against
		$patterns = [
			// Match any attribute starting with "on" or xmlns
			'#(<[^>]+[\x00-\x20\"\'\/])(on|xmlns)[^>]*>?#iUu',
			// Match javascript:, livescript:, vbscript: and mocha: protocols
			'!((java|live|vb)script|mocha|feed|data):(\w)*!iUu',
			'#-moz-binding[\x00-\x20]*:#u',
			// Match style attributes
			'#(<[^>]+[\x00-\x20\"\'\/])style=[^>]*>?#iUu',
			// Match unneeded tags
			'#</*(applet|meta|xml|blink|link|style|script|embed|object|iframe|frame|frameset|ilayer|layer|bgsound|title|base)[^>]*>?#i'
		];

		foreach ($patterns as $pattern) {
			$string = preg_replace($pattern, '', $string);
		}

		if (!empty($string)) {
			return $string;
		}
		else {
			return false;
		}
	}

	public static function filter($key, $type, $filterType = 'string', $options = [])
	{
		switch ($type) {
			case 'get':
				$data = $_GET;
				break;
			case 'post':
				$data = $_POST;
				break;
			case 'request':
				$data = $_REQUEST;
				break;
			default:
				return false;
				break;
		}

		if (!array_key_exists($key, $data)) {
			return false;
		}

		return filter_var($data[$key], self::filterType($filterType), $options);
	}

	public static function listSortAscending(bool $default, $requested): bool
	{
		if ($requested === 'asc' || $requested === 'desc') {
			return $requested === 'asc';
		}

		return $default;
	}

	private static function filterType($type)
	{
		switch (strtolower($type)) {
			case 'string':
				$filter = FILTER_UNSAFE_RAW;
				break;
			case 'int':
				$filter = FILTER_SANITIZE_NUMBER_INT;
				break;
			case 'float':
			case 'decimal':
				$filter = FILTER_SANITIZE_NUMBER_FLOAT;
				break;
			case 'encoded':
				$filter = FILTER_SANITIZE_ENCODED;
				break;
			case 'url':
				$filter = FILTER_SANITIZE_URL;
				break;
			case 'email':
				$filter = FILTER_SANITIZE_EMAIL;
				break;
			default:
				$filter = FILTER_UNSAFE_RAW;
		}
		return $filter;
	}

	public static function substr($string, $offset, $length = null)
	{
		if (function_exists('mb_substr')) {
			return mb_substr($string, $offset, $length);
		}

		return substr($string, $offset, $length);
	}
}
