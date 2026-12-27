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
	public const RECORD_TYPE = 'image_usage';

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
				$fields = [$row['value2'], $row['value3'], $row['value4'], $row['value7'], $row['value9']];
				if ($kind === 'category') {
					$fields[] = $row['value8'];
				}
				else {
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
			$keys = array_merge($keys, self::contentKeys((string) $value, $imageKind));
		}
		return [array_values(array_unique($keys)), (string) $title, $parent, (string) $kind];
	}

	// Keep the manager's filesystem locations and the URL matcher in sync.
	public static function locations(): array
	{
		global $boarddir;

		$uploads = Util::imageDirectory();
		$illustrations = $boarddir . '/tp-files/tp-articles/illustrations';
		$screenshots = $uploads . '/dlmanager';
		return [
			'quicklist' => [[$uploads, ''], [$uploads . '/thumbs', 'thumb_']],
			'article' => [[$illustrations, ''], [$illustrations, 's_']],
			'menu' => [[$uploads . '/menuicons', '']],
			'screenshot' => [[$screenshots, ''], [$screenshots . '/thumb', ''], [$screenshots . '/listing', '']],
			'download' => [[$boarddir . '/tp-downloads/icons', '']],
		];
	}

	private static function urlMap(): array
	{
		global $boarddir, $boardurl, $context;

		static $config, $map;
		$current = [$boarddir, $boardurl, $context['TPortal']['image_upload_path'] ?? ''];
		if ($current === $config) {
			return $map;
		}

		$config = $current;
		$forum = parse_url($boardurl);
		$base = rtrim(rawurldecode($forum['path'] ?? ''), '/') . '/';
		$root = rtrim(str_replace('\\', '/', $boarddir), '/') . '/';
		$paths = [];
		foreach (self::locations() as $kind => $locations) {
			foreach ($locations as [$directory, $prefix]) {
				$directory = str_replace('\\', '/', $directory);
				if (strpos($directory, $root) === 0) {
					$paths[$base . substr($directory, strlen($root))][] = [$kind, $prefix];
				}
			}
		}

		return $map = [$forum, $base, $paths];
	}

	private static function localPath(string $url, array $forum, string $base): ?string
	{
		$parts = parse_url($url);
		if (empty($parts['path']) || isset($parts['user']) || (isset($parts['scheme']) && !isset($parts['host']))) {
			return null;
		}
		if (isset($parts['host'])) {
			$scheme = strtolower($parts['scheme'] ?? $forum['scheme'] ?? 'https');
			$defaultPort = $scheme === 'https' ? 443 : 80;
			if (!in_array($scheme, ['http', 'https'], true) || strcasecmp($parts['host'], $forum['host'] ?? '') !== 0
				|| ($parts['port'] ?? $defaultPort) !== ($forum['port'] ?? $defaultPort)) {
				return null;
			}
		}

		$path = rawurldecode($parts['path']);
		if ($path[0] !== '/') {
			$path = $base . $path;
		}
		$segments = [];
		foreach (explode('/', $path) as $segment) {
			if ($segment === '..') {
				array_pop($segments);
			}
			elseif ($segment !== '' && $segment !== '.') {
				$segments[] = $segment;
			}
		}
		return '/' . implode('/', $segments);
	}

	public static function contentKeys(string $content, ?string $directKind = null): array
	{
		if ($content === '' || strpos($content, '.') === false) {
			return [];
		}
		$content = str_replace('\/', '/', html_entity_decode($content, ENT_QUOTES, 'UTF-8'));
		if ($directKind !== null && preg_match('~^[^/\x5c?&#:]+\.(?:png|jpe?g|gif|webp|svg|ico|avif|bmp)$~iD', trim($content))) {
			return [self::fileKey($directKind, trim($content))];
		}
		// Keep complete references separate from plain text. Quick List also puts the
		// filename in alt and title, which describe the image but never locate it.
		$references = [];
		$pattern = '~(?<!\S)(src|href|alt|title)\s*=\s*("[^"]*"|\x27[^\x27]*\x27|[^\s<>]+)'
			. '|\[img(?:[\s=][^\]]*)?\]([^\[\r\n]+)\[/img\]'
			. '|\burl\(\s*("[^"]*"|\x27[^\x27]*\x27|[^)]*)\s*\)~i';
		$content = preg_replace_callback($pattern, static function ($match) use (&$references) {
			$attribute = strtolower($match[1]);
			if ($attribute !== 'alt' && $attribute !== 'title') {
				$references[] = trim($match[4] ?? $match[3] ?? $match[2], " \t\r\n\"'");
			}
			return ' ';
		}, $content) ?? $content;
		// Match the complete URL. A suffix such as /3uidphoto.jpg cannot identify its host or folder.
		preg_match_all('~[?#][^\s"\x27<>\[\]]*+(*SKIP)(*F)|(?:\burl\(|^|[\s"\x27=\[(,;>\]])([^\s"\x27<>\[\]?=#]+?\.(?:png|jpe?g|gif|webp|svg|ico|avif|bmp))(?=$|[\s"\x27<>?&#\[\](),;}])~i', $content, $matches);
		$keys = [];
		if (!$references && !$matches[1]) {
			return [];
		}
		[$forum, $base, $paths] = self::urlMap();
		foreach (array_merge($references, $matches[1]) as $index => $url) {
			// Legacy bare names count only in explicit references, never in prose.
			if ($index < count($references) && preg_match('~^(?:thumb_)?[1-9][0-9]*uid[^/?#]*\.(?:png|jpe?g|gif|webp|svg|ico|avif|bmp)$~iD', $url)) {
				$keys[] = self::fileKey('quicklist', rawurldecode($url));
				continue;
			}
			$path = self::localPath($url, $forum, $base);
			if ($path === null) {
				continue;
			}
			$slash = strrpos($path, '/');
			$name = substr($path, $slash + 1);
			if (!preg_match('~\.(?:png|jpe?g|gif|webp|svg|ico|avif|bmp)$~iD', $name)) {
				continue;
			}
			foreach ($paths[substr($path, 0, $slash)] ?? [] as [$kind, $prefix]) {
				if (strpos($name, $prefix) !== 0 || ($kind === 'quicklist'
					&& !preg_match('/^[1-9][0-9]*uid/', substr($name, strlen($prefix))))) {
					continue;
				}
				$keys[] = self::fileKey($kind, $name);
			}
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
