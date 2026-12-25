<?php
/**
 * @package TinyPortal
 * @version 3.1.1
 * @author @rjen - https://www.tinyportal.net
 * @license MPL 2.0
 */

namespace TinyPortal;

class ImageUsage
{
	private const RECORD_TYPE = 'image_usage';

	private const OBJECTS = [
		'article' => ['tp_articles', 'subject, body, intro, illustration, headers'],
		'block' => ['tp_blocks', 'title, body, settings'],
		'comment' => ['tp_comments', 'subject, comment, item_id'],
		'download' => ['tp_dlmanager', 'name, type, description, screenshot, icon, file, link'],
		'variable' => ['tp_variables', 'type, value1, value2, value3, value4, value7, value8, value9'],
		'setting' => ['tp_settings', 'name, value'],
		'shout' => ['tp_shoutbox', 'shoutbox_id, content'],
	];

	public static function key(string $kind, string $filename): string
	{
		return hash('sha256', $kind . ':' . $filename);
	}

	public static function used(array $keys): ?array
	{
		if (!$keys) {
			return [];
		}

		$result = self::query('SELECT DISTINCT value1 AS image_key FROM {db_prefix}tp_variables
			WHERE type = {string:record} AND value1 IN ({array_string:keys})',
			['record' => self::RECORD_TYPE, 'keys' => array_values(array_unique($keys))]);
		return $result ? array_fill_keys(array_column(self::read($result), 'image_key'), true) : null;
	}

	public static function details(string $key): array
	{
		$result = self::query('SELECT value2 AS object_type, value3 AS object_id, value4 AS title, value7 AS parent_id, value8 AS object_kind
			FROM {db_prefix}tp_variables WHERE type = {string:record} AND value1 = {string:key}
			ORDER BY value2, CAST(value3 AS DECIMAL)', ['record' => self::RECORD_TYPE, 'key' => $key]);
		return $result ? self::read($result) : [];
	}

	public static function refresh(): bool
	{
		global $smcFunc;

		if (!$smcFunc['db_transaction']('begin')) {
			return false;
		}
		try {
			// Serialize rebuilds using TinyPortal's existing version row.
			$state = self::query('SELECT id FROM {db_prefix}tp_settings
				WHERE name = {string:name} FOR UPDATE', ['name' => 'version']);
			if (!$state || !self::read($state)) {
				return false;
			}

			if (!self::query('DELETE FROM {db_prefix}tp_variables
				WHERE type = {string:record}', ['record' => self::RECORD_TYPE])) {
				return false;
			}
			foreach (self::OBJECTS as $type => [$table, $columns]) {
				if (!self::indexObjects($type, $table, $columns)) {
					return false;
				}
			}

			$committed = (bool) $smcFunc['db_transaction']('commit');
			return $committed;
		}
		finally {
			if (empty($committed)) {
				$smcFunc['db_transaction']('rollback');
			}
		}
	}

	private static function indexObjects(string $type, string $table, string $columns): bool
	{
		$cursor = 0;
		do {
			$params = ['cursor' => $cursor];
			$filter = '';
			if ($type === 'variable') {
				$filter = ' AND type IN ({array_string:types})';
				$params['types'] = ['category', 'menubox'];
			}
			$result = self::query('SELECT id, ' . $columns . ' FROM {db_prefix}' . $table
				. ' WHERE id > {int:cursor}' . $filter . ' ORDER BY id LIMIT 200', $params);
			if (!$result) {
				return false;
			}

			$objects = self::read($result);
			$indexRows = [];
			foreach ($objects as $object) {
				$cursor = (int) $object['id'];
				[$keys, $title, $parent, $objectType] = self::references($type, $object);
				foreach ($keys as $key) {
					$indexRows[] = [$key, $cursor, $title, $parent, $objectType];
				}
			}
			foreach (array_chunk($indexRows, 100) as $batch) {
				$values = [];
				$params = ['type' => $type, 'record' => self::RECORD_TYPE];
				foreach ($batch as $i => [$key, $id, $title, $parent, $kind]) {
					$values[] = '({string:record}, {string:key' . $i . '}, {string:type}, {string:id' . $i . '}, {string:title' . $i . '}, {string:parent' . $i . '}, {string:kind' . $i . '})';
					$params += ['key' . $i => $key, 'id' . $i => $id, 'title' . $i => $title, 'parent' . $i => $parent, 'kind' . $i => $kind];
				}
				if (!self::query('INSERT INTO {db_prefix}tp_variables
					(type, value1, value2, value3, value4, value7, value8) VALUES ' . implode(', ', $values), $params)) {
					return false;
				}
			}
		} while (count($objects) === 200);

		return true;
	}

	private static function references(string $type, array $row): array
	{
		$keys = [];
		$fields = [];
		$direct = [];
		$title = '';
		$parent = 0;
		$kind = '';
		switch ($type) {
			case 'article':
				$title = $row['subject'];
				$fields = [$row['body'], $row['intro'], $row['headers']];
				$direct = ['article' => $row['illustration']];
				break;
			case 'block':
				$title = $row['title'];
				$fields = [$row['body'], $row['settings']];
				break;
			case 'comment':
				$title = $row['subject'];
				$parent = (int) $row['item_id'];
				$fields = [$row['comment']];
				break;
			case 'download':
				$title = $row['name'];
				$kind = $row['type'];
				$fields = [$row['description'], $row['file'], $row['link']];
				$direct = ['download' => $row['icon'], 'screenshot' => $row['screenshot']];
				break;
			case 'variable':
				$kind = $row['type'];
				if ($kind !== 'category' && $kind !== 'menubox') {
					break;
				}
				$title = $row['value1'];
				$fields = [$row['value2'], $row['value3'], $row['value4'], $row['value7'], $row['value8'], $row['value9']];
				if ($kind === 'menubox') {
					$direct = ['menu' => $row['value8']];
					$parent = (int) $row['value7'];
				}
				break;
			case 'setting':
				$title = $row['name'];
				$fields = [$row['value']];
				break;
			case 'shout':
				$parent = (int) $row['shoutbox_id'];
				$fields = [$row['content']];
				break;
		}
		foreach ($fields as $field) {
			$keys = array_merge($keys, self::contentKeys((string) $field));
		}
		foreach ($direct as $imageKind => $value) {
			$value = trim((string) $value);
			if (preg_match('~^[^/\x5c?&#:]+\.(?:png|jpe?g|gif|webp|svg|ico|avif|bmp)$~iD', $value)) {
				$keys[] = self::fileKey($imageKind, $value);
			}
			else {
				$keys = array_merge($keys, self::contentKeys($value));
			}
		}
		return [array_values(array_unique($keys)), (string) $title, $parent, (string) $kind];
	}

	private static function contentKeys(string $content): array
	{
		$content = str_replace('\/', '/', html_entity_decode($content, ENT_QUOTES, 'UTF-8'));
		// Treat whitespace inside quoted URLs and BBC image tags as part of the filename.
		$content = preg_replace_callback('~(\b(?:src|href)\s*=\s*)(["\x27])([^<>\r\n]{1,2048}?)\2|\[img(?:=[^\]]*)?\]([^\[\r\n]{1,2048})\[/img\]~i', static function ($match) {
			if (isset($match[4])) {
				return '[img]' . str_replace(' ', '%20', trim($match[4])) . '[/img]';
			}
			return $match[1] . $match[2] . str_replace(' ', '%20', trim($match[3])) . $match[2];
		}, $content) ?? $content;
		preg_match_all('~(?:^|[/\s"\x27=\[(,;])((?:tp-articles/illustrations|menuicons|dlmanager(?:/thumb|/listing)?|tp-downloads/icons)/[^/\s"\x27<>?&#\[\]()]++|(?:thumb_)?[1-9][0-9]*uid[^/\s"\x27<>?&#\[\]()]++)(?=$|[\s"\x27<>?&#\[\](),;}])~i', $content, $matches);
		$keys = [];
		foreach ($matches[1] as $path) {
			$name = rawurldecode(basename($path));
			if (!preg_match('~^[^/\x5c]+\.(?:png|jpe?g|gif|webp|svg|ico|avif|bmp)$~iD', $name)) {
				continue;
			}
			$kind = 'quicklist';
			foreach (['tp-articles/illustrations/' => 'article', 'menuicons/' => 'menu',
				'dlmanager/' => 'screenshot', 'tp-downloads/icons/' => 'download'] as $prefix => $category) {
				if (strpos($path, $prefix) === 0) {
					$kind = $category;
					break;
				}
			}
			$keys[] = self::fileKey($kind, $name);
		}
		return $keys;
	}

	private static function fileKey(string $kind, string $name): string
	{
		$prefix = ['article' => 's_', 'quicklist' => 'thumb_'][$kind] ?? '';
		if ($prefix !== '' && strpos($name, $prefix) === 0) {
			$name = substr($name, strlen($prefix));
		}
		return self::key($kind, $name);
	}

	private static function query(string $sql, array $params = [])
	{
		global $smcFunc;

		return $smcFunc['db_query']('', $sql, $params + ['db_error_skip' => true]);
	}

	private static function read($request): array
	{
		global $smcFunc;

		$rows = [];
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$rows[] = $row;
		}
		$smcFunc['db_free_result']($request);
		return $rows;
	}
}
