<?php
/**
 * @package TinyPortal
 * @version 3.1.1
 * @author tinoest - https://www.tinyportal.net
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

use TinyPortal\Article as TPArticle;
use TinyPortal\ImageUsage;
use TinyPortal\Upload as TPUpload;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

function TPMembers(array $memberIds)
{
	global $smcFunc, $txt;

	$users = $memberIds ? array_combine($memberIds, $memberIds) : [];
	foreach ($users as $user_id) {
		$data = $smcFunc['db_query'](
			'',
			'
			SELECT member_name FROM {db_prefix}members
			WHERE id_member = {int:member_id}',
			[
				'member_id' => $user_id
			]
		);
		if ($member = $smcFunc['db_fetch_assoc']($data)) {
			$users[$user_id] = $member['member_name'];
		}
		else {
			$users[$user_id] = $txt['tp-member'] . ' ' . $user_id;
		}
		$smcFunc['db_free_result']($data);
	}

	return $users;
}

function TPListImageAdminAreas()
{
	global $context, $scripturl, $txt;

	if (allowedTo('tp_can_list_images')) {
		if (loadLanguage('TPListImages') == false) {
			loadLanguage('TPListImages', 'english');
		}
		$context['admin_tabs']['custom_modules']['tplistimage'] = [
			'title' => $txt['tp-image-manager'],
			'description' => '',
			'overview_icon' => 'TPov_tplistimage.png',
			'href' => $scripturl . '?action=tpadmin;sa=listimage',
			'is_selected' => in_array($context['TPortal']['subaction'] ?? '', ['listimage', 'imagemanager'], true),
		];
	}
}

function TPListImageAdminActions(&$subActions)
{
	$subActions = array_merge(
		[
			'listimage' => ['TPListImages.php', 'TPImageManager', []],
			'imagemanager' => ['TPListImages.php', 'TPImageManager', []],
		],
		$subActions
	);
}

function TPImageManager()
{
	global $context, $scripturl, $settings, $txt;

	isAllowedTo('tp_can_list_images');
	if (loadLanguage('TPListImages') == false) {
		loadLanguage('TPListImages', 'english');
	}
	$paths = ImageUsage::locations();
	$types = [
		'quicklist' => ['tp-image-manager-quicklist', (int) $context['TPortal']['image_max_size'], $paths['quicklist']],
		'article' => ['tp-image-manager-article', (int) $context['TPortal']['icon_max_size'], $paths['article']],
		'menu' => ['tp-image-manager-menu', 1024, $paths['menu']],
		'screenshot' => ['tp-image-manager-screenshot', 1800, $paths['screenshot']],
		'download' => ['tp-image-manager-download', 1800, $paths['download']],
	];
	$type = $_GET['kind'] ?? 'quicklist';
	if (!is_string($type) || !isset($types[$type])) {
		$type = 'quicklist';
	}
	[, $maxKb, $locations] = $types[$type];
	$route = 'action=tpadmin;sa=listimage;kind=' . $type;

	if (isset($_GET['preview'])) {
		if ($type === 'quicklist' && (!is_string($_GET['preview']) || !preg_match('/^[1-9][0-9]*uid/', $_GET['preview']))) {
			http_response_code(404);
			exit;
		}
		tp_image_manager_preview($locations, $_GET['preview'], ($_GET['full'] ?? '') === '1');
	}

	$filter = $_GET['image_filter'] ?? 'filename';
	if (!in_array($filter, ['filename', 'size', 'date'], true)) {
		$filter = 'filename';
	}
	$query = is_string($_GET['image_query'] ?? null) ? trim($_GET['image_query']) : '';
	$member = $type === 'quicklist' ? (int) filter_var($_GET['image_member'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : 0;
	if ($query !== '') {
		$route .= ';image_filter=' . $filter . ';image_query=' . rawurlencode($query);
	}
	if ($member > 0) {
		$route .= ';image_member=' . $member;
	}

	$sort = $_GET['image_sort'] ?? 'filename';
	$sortFields = ['filename' => 'display_name', 'size' => 'size', 'date' => 'date'];
	if (!is_string($sort) || !isset($sortFields[$sort])) {
		$sort = 'filename';
	}
	$direction = ($_GET['image_dir'] ?? '') === 'desc' ? 'desc' : 'asc';
	$sortUrls = [];
	foreach ($sortFields as $key => $field) {
		$nextDirection = $key === $sort && $direction === 'asc' ? 'desc' : 'asc';
		$sortUrls[$key] = $scripturl . '?' . $route . ';image_sort=' . $key . ';image_dir=' . $nextDirection;
	}
	$route .= ';image_sort=' . $sort . ';image_dir=' . $direction;

	$manager = [
		'types' => $types, 'kind' => $type, 'url' => $scripturl . '?' . $route, 'max_kb' => $maxKb,
		'directory' => $locations[0][0], 'filter' => $filter, 'query' => $query, 'member' => $member,
		'rename' => is_string($_GET['rename'] ?? null) ? $_GET['rename'] : '',
		'sort' => $sort, 'direction' => $direction, 'sort_urls' => $sortUrls,
	];
	if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['image_action'])) {
		checkSession('post');
		if ($_POST['image_action'] === 'upload') {
			$manager['error'] = tp_image_manager_upload($type, $maxKb, $locations);
			if ($manager['error'] === '') {
				redirectexit($route);
			}
		}
		else {
			$manager += tp_image_manager_change($type, $locations);
			if (empty($manager['error']) && empty($manager['confirmation'])) {
				redirectexit($route);
			}
			if ($_POST['image_action'] === 'rename' && empty($manager['confirmation']) && is_string($_POST['image_name'] ?? null)) {
				$manager['rename'] = $_POST['image_name'];
			}
		}
	}

	$names = [];
	foreach ($locations as [$directory, $prefix]) {
		foreach (is_dir($directory) && !is_link($directory) ? (@scandir($directory, SCANDIR_SORT_NONE) ?: []) : [] as $filename) {
			if (!tp_image_manager_filename($filename) || strpos($filename, $prefix) !== 0) {
				continue;
			}
			$name = substr($filename, strlen($prefix));
			if ($type === 'article' && $prefix === '' && strpos($name, 's_') === 0) {
				continue;
			}
			if ($type === 'quicklist' && !preg_match('/^[1-9][0-9]*uid/', $name)) {
				continue;
			}
			if (is_file($directory . '/' . $filename) && !is_link($directory . '/' . $filename)) {
				$names[$name] = $name;
			}
		}
	}
	$manager['creation_date'] = DIRECTORY_SEPARATOR === '\\';
	$timezone = $query !== '' && $filter === 'date' ? \TinyPortal\Publication::userTimezone() : null;
	$rows = [];
	$owners = [];
	foreach ($names as $name) {
		if ($type === 'quicklist') {
			preg_match('/^([1-9][0-9]*)uid/', $name, $owner);
			$owners[(int) $owner[1]] = true;
			if ($member > 0 && $member !== (int) $owner[1]) {
				continue;
			}
		}
		$files = tp_image_manager_family($locations, $name);
		if (!$files) {
			continue;
		}
		$file = reset($files);
		$stem = pathinfo($name, PATHINFO_FILENAME);
		if ($type === 'quicklist') {
			$stem = preg_replace('/^\d+uid/', '', $stem);
		}
		$row = [
			'name' => $name, 'display_name' => basename($file), 'stem' => $stem,
			'protected' => tp_image_manager_is_protected($type, $name),
			'size' => (int) @filesize($file),
			'date' => $manager['creation_date'] ? @filectime($file) : @filemtime($file),
			'preview' => $scripturl . '?action=tpadmin;sa=listimage;kind=' . $type . ';preview=' . rawurlencode($name),
		];
		if ($query === '' || tp_image_manager_matches_filter($row, $filter, $query, $timezone)) {
			$rows[] = $row;
		}
	}

	$sortField = $sortFields[$sort];
	usort($rows, static function ($a, $b) use ($sortField, $direction) {
		$comparison = is_string($a[$sortField]) ? strnatcasecmp($a[$sortField], $b[$sortField])
			: $a[$sortField] <=> $b[$sortField];
		return ($direction === 'desc' ? -$comparison : $comparison)
			?: strnatcasecmp($a['display_name'], $b['display_name'])
			?: strcmp($a['display_name'], $b['display_name']);
	});

	$manager['members'] = $type === 'quicklist' ? TPMembers(array_keys($owners)) : [];
	natcasesort($manager['members']);
	$start = 0;
	$manager['pagination'] = '';
	if (count($rows) > 25) {
		$start = max(0, (int) ($_GET['p'] ?? 0));
		$manager['pagination'] = TPageIndex($manager['url'], $start, count($rows), 25);
	}
	$manager['page_url'] = $manager['url'] . ($start > 0 ? ';p=' . $start : '');
	$manager['files'] = array_slice($rows, $start, 25);
	$keys = [];
	foreach ($manager['files'] as $file) {
		$keys[$file['name']] = ImageUsage::key($type, $file['name']);
	}
	$usageName = $_GET['image_usage'] ?? '';
	// Rebuild on the overview. Detail links reuse that snapshot.
	$showUsage = is_string($usageName) && isset($keys[$usageName]);
	$used = ($showUsage || ImageUsage::refresh()) ? ImageUsage::used(array_values($keys)) : null;
	$manager['usage_available'] = $used !== null;
	$manager['usage'] = [];
	foreach ($manager['files'] as &$file) {
		$key = $keys[$file['name']];
		$file['usage_url'] = isset($used[$key]) ? $manager['page_url'] . ';image_usage=' . rawurlencode($file['name']) . '#tp-image-usage' : '';
		if ($file['usage_url'] !== '' && $file['name'] === $usageName) {
			$manager['usage'] = [
				'file' => $file['display_name'],
				'objects' => tp_image_manager_usage_objects(ImageUsage::details($key)),
			];
		}
	}
	unset($file);

	$context['TPortal']['image_manager'] = $manager;
	$context['page_title'] = $txt['tp-image-manager'];
	$context['sub_template'] = 'tp_image_manager';
	TPadd_linktree($manager['url'], $txt['tp-image-manager']);
	loadTemplate('TPListImages');
	if ($manager['files']) {
		loadJavaScriptFile($settings['default_theme_url'] . '/scripts/tinyportal/TPImageManager.js', ['external' => true, 'defer' => true], 'tp_image_manager');
	}
}

function tp_image_manager_usage_objects(array $rows): array
{
	global $scripturl, $context;

	$objects = [];
	$articleIds = [];
	if (allowedTo('tp_articles')) {
		foreach ($rows as $object) {
			if ($object['object_type'] === 'comment' && (int) $object['parent_id'] > 0) {
				$articleIds[] = (int) $object['parent_id'];
			}
		}
	}
	$names = $articleIds ? TPArticle::menuShortNames(['arti' => $articleIds]) : [];
	$session = ';' . $context['session_var'] . '=' . $context['session_id'];
	foreach ($rows as $object) {
		$id = (int) $object['object_id'];
		$type = $object['object_type'];
		$link = '';
		switch ($type) {
			case 'article':
			case 'comment':
				if (allowedTo('tp_articles')) {
					$article = $type === 'comment' ? (int) $object['parent_id'] : $id;
					$link = $type === 'comment' ? '?page=' . TPArticle::urlParameter($article, $names['arti'][$article] ?? null) . '#tp-comment' : '?action=tpadmin;sa=editarticle;article=' . $article;
				}
				break;
			case 'block':
				if (allowedTo('tp_blocks')) {
					$link = '?action=tpadmin;sa=editblock;id=' . $id . $session;
				}
				break;
			case 'download':
				if (allowedTo('tp_dlmanager')) {
					$link = '?action=tportal;sa=download;dl='
						. ($object['object_kind'] === 'dlcat' ? 'admineditcat' : 'adminitem') . $id;
				}
				break;
			case 'variable':
				$type = $object['object_kind'] === 'category' ? 'category' : 'menu';
				if ($type === 'category' && allowedTo('tp_articles')) {
					$link = '?action=tpadmin;sa=categories;cu=' . $id;
				}
				elseif ($type === 'menu' && allowedTo('tp_blocks')) {
					$link = '?action=tpadmin;linkedit=' . $id . $session;
				}
				break;
			case 'setting':
				if (allowedTo('tp_settings')) {
					$link = '?action=tpadmin;sa=settings';
				}
				break;
			case 'shout':
				if (allowedTo('tp_can_admin_shout')) {
					$link = '?action=tpshout;shout=admin;s=' . $id . $session;
				}
				break;
		}
		if ($link !== '') {
			$objects[] = ['type' => $type, 'id' => $id, 'title' => $object['title'], 'url' => $scripturl . $link];
		}
	}
	return $objects;
}

function tp_image_manager_matches_filter(array $row, $filter, $query, ?DateTimeZone $timezone)
{
	switch ($filter) {
		case 'size':
			return ctype_digit($query) && $row['size'] === (int) $query;
		case 'date':
			return $row['date'] !== false && (new DateTimeImmutable('@' . $row['date']))->setTimezone($timezone)->format('Y-m-d') === $query;
		default:
			return function_exists('mb_stripos') ? mb_stripos($row['display_name'], $query, 0, 'UTF-8') !== false
				: stripos($row['display_name'], $query) !== false;
	}
}

function tp_image_manager_filename($name)
{
	return is_string($name) && strlen($name) <= 255 && !preg_match('~[/\\\\:\x00-\x1f]~', $name)
		&& preg_match('/\.(?:png|jpe?g|gif|webp|svg|ico|avif|bmp)$/iD', $name);
}

function tp_image_manager_family(array $locations, $name)
{
	$files = [];
	if (!tp_image_manager_filename($name)) {
		return $files;
	}
	foreach ($locations as $index => [$directory, $prefix]) {
		$path = $directory . '/' . $prefix . $name;
		if (!is_link($directory) && !is_link($path) && is_file($path)) {
			$files[$index] = $path;
		}
	}
	return $files;
}

function tp_image_manager_preview(array $locations, $name, bool $fullSize = false)
{
	$files = tp_image_manager_family($locations, $name);
	$file = $fullSize ? reset($files) : end($files);
	if ($file === false || !is_readable($file)) {
		http_response_code(404);
		exit;
	}
	$extensions = ['jpg' => 'jpeg', 'jpeg' => 'jpeg', 'svg' => 'svg+xml', 'ico' => 'x-icon'];
	$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
	header('Content-Type: image/' . ($extensions[$extension] ?? $extension));
	header('X-Content-Type-Options: nosniff');
	header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'");
	header('Cache-Control: private, no-store');
	readfile($file);
	exit;
}

function tp_image_manager_upload($type, $maxKb, array $locations)
{
	global $context, $txt;

	$file = $_FILES['image'] ?? [];
	if (in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
		|| (int) ($file['size'] ?? 0) > $maxKb * 1024) {
		return sprintf($txt['tp-image-too-large'], $maxKb);
	}
	if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_string($file['name'] ?? null)) {
		return $txt['tp-image-manager-upload-failed'];
	}
	foreach ($locations as [$directory]) {
		if (is_link($directory) || !is_dir($directory) || !is_writable($directory)) {
			return $txt['tp-image-manager-upload-failed'];
		}
	}

	if ($type === 'menu') {
		$upload = TPUpload::getInstance();
		$upload->clear_error();
		$upload->set_max_file_size($maxKb);
		$filename = $upload->upload_image_file($file['tmp_name'], $locations[0][0], 'menu', $file['name'], 16);
		return $filename === false ? $txt['tp-image-manager-upload-failed'] : '';
	}

	$error = '';
	$directory = $locations[0][0];
	$name = TPuploadpicture('image', $maxKb, $directory, $type !== 'download', $type === 'quicklist', static function ($message) use (&$error) {
		$error = $message;
	}, $type === 'download' ? 100 : 0);
	if ($name === false) {
		return $error !== '' ? $error : $txt['tp-image-manager-upload-failed'];
	}

	$dimensions = [
		'article' => [[$context['TPortal']['icon_width'], $context['TPortal']['icon_height']]],
		'quicklist' => [[50, 50]],
		'screenshot' => [array_slice($context['TPortal']['dl_screenshotsize'], 0, 2), array_slice($context['TPortal']['dl_screenshotsize'], 2, 2)],
	];
	$created = [$directory . '/' . $name];
	foreach ($dimensions[$type] ?? [] as $index => [$width, $height]) {
		[$folder, $prefix] = $locations[$index + 1];
		$thumbnail = $folder . '/' . $prefix . $name;
		$handle = @fopen($thumbnail, 'xb');
		if ($handle === false) {
			break;
		}
		fclose($handle);
		$created[] = $thumbnail;
		try {
			tp_createthumb($created[0], $width, $height, $thumbnail);
		}
		catch (\Throwable $error) {
			break;
		}
		if (@getimagesize($thumbnail) === false) {
			break;
		}
		if ($index + 1 === count($dimensions[$type])) {
			return '';
		}
	}
	if (!isset($dimensions[$type])) {
		return '';
	}
	foreach ($created as $path) {
		@unlink($path);
	}
	return $txt['tp-image-manager-upload-failed'];
}

function tp_image_manager_change($type, array $locations)
{
	global $txt;

	$action = $_POST['image_action'];
	$name = $_POST['image_name'] ?? '';
	if (is_string($name) && tp_image_manager_is_protected($type, $name)) {
		return ['error' => $txt['tp-image-manager-protected-error']];
	}
	$files = tp_image_manager_family($locations, $name);
	if (!in_array($action, ['rename', 'delete'], true) || !$files
		|| ($type === 'quicklist' && !preg_match('/^[1-9][0-9]*uid/', $name))) {
		return ['error' => $txt['tp-image-manager-change-failed']];
	}

	$newName = '';
	if ($action === 'rename') {
		$stem = is_string($_POST['image_stem'] ?? null) ? trim($_POST['image_stem']) : '';
		if (!preg_match('/^[\p{L}\p{N}_ -]{1,120}$/uD', $stem)) {
			return ['error' => $txt['tp-image-manager-name-invalid']];
		}
		if ($type === 'article' && strpos($stem, 's_') === 0) {
			return ['error' => $txt['tp-image-manager-thumbnail-prefix']];
		}
		if ($type === 'quicklist') {
			preg_match('/^[0-9]+uid/', $name, $owner);
			$stem = $owner[0] . $stem;
		}
		$newName = $stem . '.' . pathinfo($name, PATHINFO_EXTENSION);
		if ($newName === $name) {
			return [];
		}
		if (!tp_image_manager_filename($newName)) {
			return ['error' => $txt['tp-image-manager-name-invalid']];
		}
	}

	$change = [$type, $action, $name, $newName, array_map(static function ($file) {
		return [@filesize($file), @filemtime($file), @fileinode($file)];
	}, $files)];
	$pending = $_SESSION['tp_image_manager_confirmation'] ?? [];
	$token = $_POST['image_confirm'] ?? '';
	$confirmed = is_string($token) && $token !== '' && !empty($pending)
		&& $pending['until'] >= time() && $pending['change'] === $change && hash_equals($pending['token'], $token);
	if ($token !== '' && !$confirmed) {
		return ['error' => $txt['tp-image-manager-confirmation-expired']];
	}
	$referenced = tp_image_manager_in_use($type, $name, array_map('basename', $files));
	if ($referenced === null) {
		return ['error' => $txt['tp-image-manager-reference-failed']];
	}
	if ($referenced && !$confirmed) {
		$token = bin2hex(random_bytes(24));
		$_SESSION['tp_image_manager_confirmation'] = ['until' => time() + 300, 'token' => $token, 'change' => $change];
		return ['confirmation' => ['action' => $action, 'name' => $name, 'stem' => $_POST['image_stem'] ?? '', 'token' => $token]];
	}
	unset($_SESSION['tp_image_manager_confirmation']);

	$destinations = [];
	foreach ($locations as $index => [$directory, $prefix]) {
		if ($action === 'rename' && (file_exists($directory . '/' . $prefix . $newName) || is_link($directory . '/' . $prefix . $newName))) {
			return ['error' => $txt['tp-image-manager-name-exists']];
		}
		if (!isset($files[$index])) {
			continue;
		}
		if (!is_writable($directory)) {
			return ['error' => $txt['tp-image-manager-change-failed']];
		}
		$destinations[$index] = $directory . '/' . ($action === 'rename' ? $prefix . $newName : '.tp-image-' . bin2hex(random_bytes(16)) . '.tmp');
	}

	$moved = [];
	foreach ($files as $index => $file) {
		$destination = $destinations[$index];
		$reservation = @fopen($destination, 'xb');
		if ($reservation !== false) {
			fclose($reservation);
			if (@rename($file, $destination)) {
				$moved[$file] = $destination;
				continue;
			}
			@unlink($destination);
		}
		foreach (array_reverse($moved, true) as $original => $renamed) {
			@rename($renamed, $original);
		}
		return ['error' => $txt['tp-image-manager-change-failed']];
	}

	if ($action === 'delete') {
		foreach ($moved as $path) {
			if (!@unlink($path)) {
				$cleanupFailed = true;
			}
		}
		if (!empty($cleanupFailed)) {
			return ['error' => $txt['tp-image-manager-cleanup-failed']];
		}
	}

	return [];
}

function tp_image_manager_is_protected($type, $name)
{
	$defaults = [
		'article' => ['tpno_illustration.png', 's_tpno_illustration.png'],
		'download' => ['blank.gif', 'folder.png', 'ftp.png'],
		'menu' => ['menu_tp.png', 'menu_tpmenu.png'],
	];
	return in_array(strtolower($name), $defaults[$type] ?? [], true);
}

function tp_image_manager_in_use($type, $name, array $filenames)
{
	global $smcFunc;

	$filenames[] = $name;
	$variants = array_values(array_unique(array_merge($filenames, array_map('rawurlencode', $filenames),
		array_map('urlencode', $filenames), array_map(static function ($filename) {
			return htmlspecialchars($filename, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		}, $filenames))));
	$key = ImageUsage::key($type, $name);
	$direct = ['tp_articles.illustration' => 'article', 'tp_dlmanager.icon' => 'download',
		'tp_dlmanager.screenshot' => 'screenshot'];
	$tables = [
		'tp_articles' => ['body', 'intro', 'illustration', 'headers'],
		'tp_comments' => ['comment'],
		'tp_dlmanager' => ['description', 'screenshot', 'icon', 'file', 'link'],
		'tp_blocks' => ['body', 'settings'],
		'tp_settings' => ['value'],
		'tp_variables' => ['value1', 'value2', 'value3', 'value4', 'value7', 'value8', 'value9'],
		'tp_shoutbox' => ['content'],
		'boards' => ['description'],
		'messages' => ['body'],
		'members' => ['avatar', 'signature'],
		'settings' => ['value'],
		'themes' => ['value'],
	];
	$params = ['escape' => '!'];
	foreach ($variants as $index => $variant) {
		$params['image' . $index] = '%' . strtr($variant, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
	}

	foreach ($tables as $table => $columns) {
		$conditions = [];
		foreach ($columns as $column) {
			foreach ($variants as $index => $variant) {
				$conditions[] = 'LOWER(' . $column . ') LIKE LOWER({string:image' . $index . '}) ESCAPE {string:escape}';
			}
		}
		// Indexed titles are metadata, not additional references.
		$variables = $table === 'tp_variables';
		$filter = $variables ? 'type <> {string:record} AND ' : '';
		$request = $smcFunc['db_query']('', '
			SELECT ' . ($variables ? 'type, ' : '') . implode(', ', $columns) . '
			FROM {db_prefix}' . $table . '
			WHERE ' . $filter . '(' . implode(' OR ', $conditions) . ')',
			$variables ? $params + ['record' => ImageUsage::RECORD_TYPE] : $params);
		if ($request === false) {
			return null;
		}
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			foreach ($columns as $column) {
				$value = $row[$column];
				$kind = $direct[$table . '.' . $column] ?? null;
				if ($variables && $column === 'value8' && $row['type'] === 'menubox') {
					$kind = 'menu';
				}
				if (in_array($key, ImageUsage::contentKeys((string) $value, $kind), true)) {
					$smcFunc['db_free_result']($request);
					return true;
				}
			}
		}
		$smcFunc['db_free_result']($request);
	}

	return false;
}
