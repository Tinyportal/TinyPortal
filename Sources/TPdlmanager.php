<?php
/**
 * @package TinyPortal
 * @version 3.2.0
 * @author IchBin - https://www.tinyportal.net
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
use TinyPortal\Util as TPUtil;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

function TPDownloadActions(&$subActions)
{
	$subActions = array_merge(
		[
			'download' => ['TPdlmanager.php', 'TPdlmanager',   []],
			'rate_dlitem' => ['TPdlmanager.php', 'TPdlmanager',   []],
		],
		$subActions
	);
}

// TinyPortal downloads entrance
function TPdlmanager()
{
	global $settings, $context, $scripturl, $txt, $user_info, $sourcedir, $boarddir, $smcFunc;

	// get subaction
	$tpsub = '';
	if (isset($_GET['sub'])) {
		$context['TPortal']['subaction'] = $_GET['sub'];
		$tpsub = $_GET['sub'];
	}
	elseif (isset($_GET['sa'])) {
		$context['TPortal']['subaction'] = $_GET['sa'];
		$tpsub = $_GET['sa'];
	}

	// a switch to make it clear what is "forum" and not
	$context['TPortal']['not_forum'] = true;
	// call the editor setup
	require_once $sourcedir . '/TPcommon.php';
	// download manager?
	if (isset($_GET['dl'])) {
		$context['TPortal']['dlsub'] = $_GET['dl'] == '' ? '0' : $_GET['dl'];
	}

	// clear the linktree first
	TPstrip_linktree();

	// include source files in case of modules
	if (isset($context['TPortal']['dlsub'])) {
		TPdlmanager_init();
	}
	elseif ($tpsub == 'rate_dlitem' && isset($_POST['tp_dlitem_rating_submit']) && ($_POST['tp_dlitem_type'] ?? '') === 'dlitem_rating') {
		checkSession('post');
		require_once SOURCEDIR . '/TPSubs.php';
		if (loadLanguage('TPdlmanager') == false) {
			loadLanguage('TPdlmanager', 'english');
		}

		$dl = (int) TPUtil::filter('tp_dlitem_id', 'post', 'int');
		$rating = tp_submitted_rating($_POST['tp_dlitem_rating'] ?? null);

		// Only members can rate, and only downloads that they can open.
		if ($context['user']['is_guest'] || $rating === null || empty($context['TPortal']['show_download'])
			|| $dl < 1 || TPdlAccessibleItem($dl) === null) {
			fatal_error($txt['tp-dl-rating-not-allowed'], false);
		}

		tp_add_rating('tp_dlmanager', $dl, (int) $context['user']['id'], $rating);
		redirectexit('action=tportal;sa=download;dl=item' . $dl);
	}
	elseif ($tpsub == 'dlsubmitsuccess') {
		if (loadLanguage('TPdlmanager') == false) {
			loadLanguage('TPdlmanager', 'english');
		}
		$context['TPortal']['subaction'] = 'dlsubmitsuccess';
		loadtemplate('TPdlmanager');
		$context['sub_template'] = 'dlsubmitsuccess';
	}
	else {
		redirectexit('action=tportal;sa=download;dl');
	}
}

/**
 * Find an approved main download the current member can access.
 * Attached files redirect to their main download and cannot be rated separately.
 */
function TPdlAccessibleItem(int $id): ?array
{
	global $smcFunc;

	if ($id < 1) {
		return null;
	}

	$request = $smcFunc['db_query']('', '
		SELECT dl.id, dl.category, cat.access
		FROM {db_prefix}tp_dlmanager AS dl
		INNER JOIN {db_prefix}tp_dlmanager AS cat ON (cat.id = dl.category AND cat.type = {string:category_type})
		WHERE dl.id = {int:id}
			AND dl.type = {string:item_type}
			AND dl.category > 0
			AND dl.subitem = 0
		LIMIT 1',
		['id' => $id, 'item_type' => 'dlitem', 'category_type' => 'dlcat']
	);
	if ($request === false) {
		return null;
	}

	$item = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	return $item && get_perm((string) $item['access'], 'tp_dlmanager') ? $item : null;
}

function TPdlmanager_init()
{
	global $context, $settings, $sourcedir;

	// load the needed strings
	if (loadLanguage('TPdlmanager') == false) {
		loadLanguage('TPdlmanager', 'english');
	}

	$context['can_tp_dlmanager'] = allowedTo('tp_dlmanager');
	$context['can_tp_dlupload'] = allowedTo('tp_dlupload');
	$context['can_tp_search'] = allowedTo('tp_can_search');

	require_once $sourcedir . '/TPcommon.php';
	$context['TPortal']['download_upload_accept'] = implode(',', array_map(
		static function ($extension) { return '.' . $extension; },
		TPdownloadUploadExtensions($context['TPortal']['dl_allowed_types'] ?? '')
	));
	$maxBytes = max(1, (int) ($context['TPortal']['dl_max_upload_size'] ?? 0)) * 1024;
	$phpFileLimit = memoryReturnBytes(ini_get('upload_max_filesize'));
	$context['TPortal']['dl_upload_max_bytes'] = $phpFileLimit > 0 ? min($maxBytes, $phpFileLimit) : $maxBytes;
	// get subaction
	if (isset($context['TPortal']['dlsub'])) {
		// a switch to make it clear what is "forum" and not
		$context['TPortal']['not_forum'] = true;

		$context['html_headers'] .= '
			<script type="text/javascript" src="' . $settings['default_theme_url'] . '/scripts/editor.js?rc1"></script>';

		// see if admin section
		if (substr($context['TPortal']['dlsub'], 0, 5) == 'admin' || $context['TPortal']['dlsub'] == 'submission') {
			TPortalDLAdmin();
		}
		elseif (substr($context['TPortal']['dlsub'], 0, 8) == 'useredit') {
			TPortalDLUser(substr($context['TPortal']['dlsub'], 8));
		}
		else {
			TPortalDLManager();
		}
	}
}

// Download visibility also covers additional files, which inherit their main item's category.
function TPdlViewableItem(int $id): ?array
{
	global $smcFunc;

	if ($id < 1) {
		return null;
	}

	$request = $smcFunc['db_query']('', '
		SELECT dl.*, cat.access AS category_access
		FROM {db_prefix}tp_dlmanager AS dl
		LEFT JOIN {db_prefix}tp_dlmanager AS main ON (main.id = dl.subitem AND main.type = {string:item} AND main.subitem = 0)
		LEFT JOIN {db_prefix}tp_dlmanager AS cat ON (cat.type = {string:category}
			AND cat.id = CASE WHEN dl.subitem > 0 THEN main.category ELSE dl.category END)
		WHERE dl.id = {int:id} AND dl.type = {string:item}
		LIMIT 1',
		['id' => $id, 'item' => 'dlitem', 'category' => 'dlcat']
	);
	if ($request === false) {
		return null;
	}
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if (!$row || allowedTo('tp_dlmanager')) {
		return $row ?: null;
	}

	return $row['category'] >= 0 && $row['category_access'] !== null && get_perm((string) $row['category_access'], 'tp_dlmanager') ? $row : null;
}

// Walk each ancestor only once, even when old data contains a cycle or missing parent.
function TPdlCategoryParents($category, array $categories, int $exclude = 0): array
{
	$parents = [];
	$category = (int) $category;
	while ($category > 0 && $category !== $exclude && isset($categories[$category]) && !isset($parents[$category])) {
		$parents[$category] = [
			'id' => $category,
			'name' => $categories[$category]['name'],
			'parent' => (int) $categories[$category]['parent'],
		];
		$category = (int) $categories[$category]['parent'];
	}

	return array_reverse($parents);
}

function TPdlCategoryTree(): array
{
	global $smcFunc;

	$request = $smcFunc['db_query']('', '
		SELECT id, name, parent FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type}',
		['type' => 'dlcat']
	);
	$categories = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$categories[$row['id']] = $row;
	}
	$smcFunc['db_free_result']($request);

	return $categories;
}

/**
 * Increment a download item's weekly view or download count.
 */
function TPdlCountWeekly(int $item, string $column): void
{
	global $smcFunc;

	if ($item < 1 || !in_array($column, ['views', 'downloads'], true)) {
		return;
	}

	// ISO weeks belong to the ISO year, which differs from the calendar year around New Year.
	$now = time();
	$params = ['year' => (int) date('o', $now), 'week' => (int) date('W', $now), 'item' => $item];
	$request = $smcFunc['db_query']('', '
		SELECT id FROM {db_prefix}tp_dldata
		WHERE year = {int:year} AND week = {int:week} AND item = {int:item}
		LIMIT 1',
		$params
	);
	if ($request === false) {
		return;
	}
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	if ($row) {
		$smcFunc['db_query']('', '
			UPDATE {db_prefix}tp_dldata
			SET ' . $column . ' = ' . $column . ' + 1
			WHERE id = {int:id}',
			['id' => $row['id']]
		);
		return;
	}

	$smcFunc['db_insert'](
		'INSERT',
		'{db_prefix}tp_dldata',
		['week' => 'int', 'year' => 'int', 'item' => 'int', 'views' => 'int', 'downloads' => 'int'],
		[$params['week'], $params['year'], $item, $column === 'views' ? 1 : 0, $column === 'downloads' ? 1 : 0],
		['id']
	);
}

/**
 * Count a validated local download response or an external download redirect.
 */
function TPdlCountDownload(int $item): void
{
	global $smcFunc;

	// HEAD requests return headers only and must not count as downloads.
	if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD') {
		return;
	}

	TPdlCountWeekly($item, 'downloads');
	$smcFunc['db_query'](
		'',
		'
		UPDATE {db_prefix}tp_dlmanager
		SET downloads = downloads + 1
		WHERE id = {int:item}',
		['item' => $item]
	);
}

/**
 * Resolve an existing regular file within a configured storage directory.
 */
function TPdlLocalFile($directory, $name)
{
	if (!is_string($name) || $name === '' || strpos($name, "\0") !== false
		|| in_array('..', explode('/', str_replace('\\', '/', $name)), true)) {
		return null;
	}

	$root = realpath($directory);
	if ($root === false || !is_dir($root)) {
		return null;
	}

	$prefix = rtrim($root, '/\\') . DIRECTORY_SEPARATOR;
	$candidate = $prefix . $name;
	if (is_link($candidate)) {
		return null;
	}

	$path = realpath($candidate);
	return $path !== false && strpos($path, $prefix) === 0 && is_file($path)
		? $candidate
		: null;
}

/**
 * Return the size of an eligible server import file, or false when excluded.
 * A zero-byte file is valid.
 */
function TPdlServerFileSize($directory, $name)
{
	if (!is_string($name) || strpbrk($name, '/\\') !== false
		|| in_array(strtolower($name), ['.', '..', '.htaccess', 'icons'], true)) {
		return false;
	}

	$path = TPdlLocalFile($directory, $name);
	return $path === null ? false : @filesize($path);
}

/**
 * Accept only absolute HTTP(S) URLs for external downloads and screenshots.
 */
function TPdlHttpUrl($value)
{
	if (!is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
		return null;
	}

	$scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
	return in_array($scheme, ['http', 'https'], true) ? $value : null;
}

function TPdlScreenshotUrl($screenshot)
{
	global $boarddir, $boardurl, $context;

	$url = TPdlHttpUrl($screenshot);
	if ($url !== null || empty($screenshot)) {
		return $url ?? '';
	}

	$path = $context['TPortal']['image_upload_path'];
	$file = strpos($screenshot, 'tp-images/') === 0 ? $screenshot : 'dlmanager/' . $screenshot;
	return TPdlLocalFile($path, $file) !== null ? str_replace($boarddir, $boardurl, $path) . $file : '';
}

// TinyPortal DLmanager
/**
 * Store a download under an unpredictable server-generated name.
 * Downloads must also be served as attachments, with execution disabled at the web server.
 */
function TPdownloadUploadExtensions($configuredTypes)
{
    // Only inert file types; never accept script, HTML, SVG, or server configuration formats.
    $safe = ['pdf', 'txt', 'csv', 'zip', 'jpg', 'jpeg', 'png', 'gif',
        'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'rtf', 'mp3', 'mp4'];
    $configured = array_map('trim', explode(',', strtolower((string) $configuredTypes)));
    return array_values(array_intersect($safe, $configured));
}

function TPsecureDownloadUpload($field, $directory, $maxKb, $configuredTypes, bool $useHashedFilename = false, ?callable $onError = null)
{
    global $txt, $context;
    $fail = static function ($message) use ($onError) {
        if ($onError !== null) {
            $onError($message);
        }
        else {
            fatal_error($message, false);
        }
        return false;
    };
    if (!allowedTo('tp_dlupload') && !allowedTo('tp_dlmanager')) {
        return $fail($txt['tp-secuploadnotallowed']);
    }
    if (in_array($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return $fail($txt['tp-secuploadtoolarge']);
    }
    if (empty($context['user']['id']) || !isset($_FILES[$field]) ||
        !is_array($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        return $fail($txt['tp-secuploadinvalid']);
    }
    $tmp = $_FILES[$field]['tmp_name'];
    $size = filesize($tmp);
    if ($size === false || $size < 1 || $size > max(1, (int) $maxKb) * 1024) {
        return $fail($txt['tp-secuploadtoolarge']);
    }
    $original = basename(str_replace('\\', '/', (string) ($_FILES[$field]['name'] ?? '')));
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, TPdownloadUploadExtensions($configuredTypes), true)) {
        return $fail($txt['tp-secuploadtypenotallowed']);
    }
    if (!is_dir($directory) || !is_writable($directory)) {
        return $fail($txt['tp-secuploadnodir']);
    }
    // Verify images really are images, and reject embedded PHP markers in any file.
    $head = file_get_contents($tmp, false, null, 0, 4096);
    if ($head === false || preg_match('/<\?(?:php|=)|<script\b/i', $head)) {
        return $fail($txt['tp-secuploadnotsafe']);
    }
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'], true)) {
        $info = @getimagesize($tmp);
        $types = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG,
            'png' => IMAGETYPE_PNG, 'gif' => IMAGETYPE_GIF];
        if (!$info || $info[2] !== $types[$ext]) {
            return $fail($txt['tp-secuploadinvalidimage']);
        }
    }
    if (!$useHashedFilename) {
        $stem = preg_replace('/[^a-z0-9_-]+/i', '_', pathinfo($original, PATHINFO_FILENAME));
        $stem = trim(substr($stem, 0, 160), '_-');
        if ($stem === '' || preg_match('/^(?:con|prn|aux|nul|com[0-9]|lpt[0-9])$/i', $stem)) {
            $stem = 'download' . ($stem === '' ? '' : '_' . $stem);
        }
    }

    $directory = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR;
    for ($attempt = 0; $attempt < 99; $attempt++) {
        $filenameStem = $useHashedFilename ? bin2hex(random_bytes(16)) : $stem . ($attempt === 0 ? '' : '_' . ($attempt + 1));
        $name = $filenameStem . '.' . $ext;
        $destination = $directory . $name;

        // Reserve the destination so concurrent uploads cannot overwrite it.
        $reservation = @fopen($destination, 'xb');
        if ($reservation === false) {
            continue;
        }
        fclose($reservation);

        if (!move_uploaded_file($tmp, $destination)) {
            @unlink($destination);
            break;
        }

        @chmod($destination, 0644);
        return $name;
    }
    return $fail($txt['tp-secuploadnotstored']);
}

function TP_createtopic($title, $text, $icon, $board, $sticky = 0, $submitter = false)
{
	global $user_info, $board_info, $sourcedir;

	if (TP_SMF21) {
		require_once $sourcedir . '/Subs-Post.php';
	}

	// Pass normalized line endings to SMF so each one becomes a single line break.
	$body = strtr($text, ["\r\n" => "\n", "\r" => "\n", '<' => '&lt;', '>' => '&gt;', "\t" => '&nbsp;']);
	preparsecode($body);

	// Collect all parameters for the creation or modification of a post.
	$msgOptions = [
		'id' => empty($_REQUEST['msg']) ? 0 : (int) $_REQUEST['msg'],
		// SMF expects the subject to be escaped already, as it is for a normal post.
		'subject' => strtr(TPUtil::htmlspecialchars($title, ENT_QUOTES), ["\r" => '', "\n" => '', "\t" => '']),
		'body' => $body,
		'icon' => $icon,
		'smileys_enabled' => '1',
		'attachments' => [],
	];
	$topicOptions = [
		'id' => empty($topic) ? 0 : $topic,
		'board' => $board,
		'poll' => null,
		'lock_mode' => null,
		'sticky_mode' => $sticky,
		'mark_as_read' => true,
	];
	$posterOptions = [
		'id' => $submitter,
		'name' => '',
		'email' => '',
		'update_post_count' => !$user_info['is_guest'] && !isset($_REQUEST['msg']) && isset($board_info['posts_count']),
	];

	if (createPost($msgOptions, $topicOptions, $posterOptions)) {
		$topi = $topicOptions['id'];
	}
	else {
		$topi = 0;
	}

	return $topi;
}

function tp_fetchboards()
{
	global $smcFunc;

	// get all boards for board-spesific news
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id_board, name, board_order
		FROM {db_prefix}boards
		WHERE  1=1
		ORDER BY board_order ASC',
		[]
	);
	$boards = [];
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$boards[] = ['id' => $row['id_board'], 'name' => $row['name']];
		}

		$smcFunc['db_free_result']($request);
	}
	return $boards;
}

function TPdlUploadAttachments(array $categories)
{
	global $context, $smcFunc;

	$manager = allowedTo('tp_dlmanager');
	if (!$categories || (!$manager && $context['TPortal']['dl_approve'] == '1')) {
		return [];
	}

	$request = $smcFunc['db_query']('', '
		SELECT id, name, category
		FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type} AND subitem = 0 AND category IN ({array_int:categories})'
		. ($manager ? '' : ' AND author_id = {int:author}') . '
		ORDER BY name ASC',
		['type' => 'dlitem', 'categories' => $categories, 'author' => $context['user']['id']]
	);
	$items = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$items[(int) $row['id']] = $row;
	}
	$smcFunc['db_free_result']($request);
	return $items;
}

function TPdlUploadTopicBoards()
{
	global $context, $smcFunc;

	$allowed = array_filter(array_map('intval', explode(',', $context['TPortal']['dl_createtopic_boards'] ?? '')));
	if (!$allowed || empty($context['TPortal']['dl_createtopic']) || !allowedTo('tp_dlcreatetopic')
		|| ($context['TPortal']['dl_approve'] == '1' && !allowedTo('tp_dlmanager'))) {
		return [];
	}

	$request = $smcFunc['db_query']('', '
		SELECT b.id_board, b.name
		FROM {db_prefix}boards AS b
		WHERE {query_see_board} AND b.id_board IN ({array_int:boards})
		ORDER BY b.board_order',
		['boards' => $allowed]
	);
	$boards = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$id = (int) $row['id_board'];
		if (allowedTo('post_new', $id)) {
			$boards[$id] = ['id' => $id, 'name' => $row['name']];
		}
	}
	$smcFunc['db_free_result']($request);
	return $boards;
}

function TPdlPrepareUpload(array $categories)
{
	global $context, $txt;

	$draft = array_filter($_POST, 'is_string');
	$errors = [];
	$source = $draft['tp_dl_source'] ?? 'file';
	if (!isset($draft['tp_dl_source'])) {
		if (isset($draft['tp-dlupload_ftpstray'])) {
			$source = 'ftp';
		}
		elseif (!empty($draft['tp-dlexternalfile'])) {
			$source = 'url';
		}
		elseif (isset($draft['tp-dluploadnot'])) {
			$source = 'empty';
		}
	}

	if (trim(strip_tags($draft['tp-dluploadtitle'] ?? '')) === '') {
		$errors['title'] = $txt['tp-dl-upload-title-required'];
	}
	$category = (int) ($draft['tp-dluploadcat'] ?? 0);
	if (!$category || !in_array($category, $categories, true)) {
		$errors['category'] = $txt['tp-dl-upload-category-required'];
	}
	$attachedTo = (int) ($draft['tp_dluploadattach'] ?? 0);
	if ($attachedTo && ((int) ($context['TPortal']['attachitems'][$attachedTo]['category'] ?? 0) !== $category || $source === 'ftp' || !$category)) {
		$errors['attachment'] = $txt['tp-dl-upload-invalid-attachment'];
	}
	$topicBoard = (int) ($draft['create_topic_board'] ?? 0);
	if (isset($draft['create_topic']) && !isset($context['TPortal']['boards'][$topicBoard])) {
		$errors['topic'] = $txt['tp-dl-upload-invalid-board'];
	}

	$name = '- empty item -';
	$size = 0;
	$screenshot = '';
	switch ($source) {
		case 'file':
			if (!$context['TPortal']['can_upload']) {
				$errors['file'] = $txt['tp-dluploadnotallowed'];
			}
			break;
		case 'url':
			$name = TPdlHttpUrl(trim($draft['tp-dlexternalfile'] ?? ''));
			if ($name === null) {
				$errors['url'] = $txt['tp-dl-upload-invalid-url'];
			}
			break;
		case 'ftp':
			isAllowedTo('tp_dlmanager');
			$name = $draft['tp-dlupload_ftpstray'] ?? '';
			$size = TPdlServerFileSize($context['TPortal']['download_upload_path'], $name);
			if ($size === false) {
				$errors['source'] = $txt['tp-dlfileerror'];
				$size = 0;
			}
			break;
		case 'empty':
			break;
		default:
			$errors['source'] = $txt['tp-dl-upload-source-required'];
			$source = 'file';
	}

	if (!$errors && $source === 'file') {
		$size = (int) ($_FILES['tp-dluploadfile']['size'] ?? 0);
		$name = TPsecureDownloadUpload('tp-dluploadfile', $context['TPortal']['download_upload_path'],
			$context['TPortal']['dl_max_upload_size'], $context['TPortal']['dl_allowed_types'], false,
			static function ($message) use (&$errors) {
				$errors['file'] = $message;
			});
	}

	if (!$errors && ($_FILES['tp_dluploadpic']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
		$dest = $context['TPortal']['image_upload_path'] . 'dlmanager';
		$screenshot = TPuploadpicture('tp_dluploadpic', '1800', $dest, true, false, static function ($message) use (&$errors) {
			$errors['screenshot'] = $message;
		});
		if ($screenshot !== false) {
			tp_createthumb($dest . '/' . $screenshot, $context['TPortal']['dl_screenshotsize'][0], $context['TPortal']['dl_screenshotsize'][1], $dest . '/thumb/' . $screenshot);
			tp_createthumb($dest . '/' . $screenshot, $context['TPortal']['dl_screenshotsize'][2], $context['TPortal']['dl_screenshotsize'][3], $dest . '/listing/' . $screenshot);
		}
		elseif ($source === 'file') {
			@unlink(rtrim($context['TPortal']['download_upload_path'], '/\\') . DIRECTORY_SEPARATOR . $name);
		}
	}
	elseif (!$errors && isset($draft['tp_dluploadpic_link'])) {
		$screenshot = TPdlHttpUrl($draft['tp_dluploadpic_link']) ?? '';
	}

	$draft['tp_dl_source'] = $source;
	return compact('draft', 'errors', 'name', 'size', 'screenshot');
}

function TPortalDLManager()
{
	global $txt, $scripturl, $boarddir, $boardurl, $context, $settings, $smcFunc, $sourcedir;

	// assume its the frontpage initially
	$context['TPortal']['dlaction'] = 'main';
	;

	// is the DLmanager even active?
	if (!$context['TPortal']['show_download']) {
		fatal_error($txt['tp-dlmanageroff'], false);
	}

	// add visual options to this section
	$context['TPortal']['dl_visual'] = [];
	$dl_visual = explode(',', $context['TPortal']['dl_visual_options']);
	$dv = ['left', 'right', 'center', 'lower', 'top', 'bottom'];
	foreach ($dv as $v => $val) {
		if ($context['TPortal'][$val . 'panel'] == 1) {
			if (in_array($val, $dl_visual)) {
				$context['TPortal'][$val . 'panel'] = '1';
			}
			else {
				$context['TPortal'][$val . 'panel'] = '0';
			}
		}
		$context['TPortal']['dl_visual'][$val] = true;
	}

	if (in_array('top', $dl_visual)) {
		$context['TPortal']['showtop'] = '1';
	}
	else {
		$context['TPortal']['showtop'] = '0';
	}

	// check that you can upload at all
	if (allowedTo('tp_dlupload')) {
		$context['TPortal']['can_upload'] = true;
	}
	else {
		$context['TPortal']['can_upload'] = false;
	}

	// fetch all files from tp-downloads
	if (isset($_GET['ftp']) && allowedTo('tp_dlmanager')) {
		TP_dlftpfiles();
	}

	TP_dluploadcats();
	$context['TPortal']['uploads'] = [];
	$isUploadPage = strpos($context['TPortal']['dlsub'] ?? '', 'upload') === 0;
	if ($isUploadPage) {
		isAllowedTo(['tp_dlmanager', 'tp_dlupload']);
		$uploadCategories = array_map('intval', array_column($context['TPortal']['uploadcats'], 'id'));
		$context['TPortal']['attachitems'] = TPdlUploadAttachments($uploadCategories);
		$context['TPortal']['boards'] = TPdlUploadTopicBoards();
	}

	if ($isUploadPage && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
		checkSession('post');
		$upload = TPdlPrepareUpload($uploadCategories);
		if ($upload['errors']) {
			$context['TPortal']['dl_upload_draft'] = $upload['draft'];
			$context['TPortal']['dl_upload_errors'] = $upload['errors'];
		}
		else {
			$draft = $upload['draft'];
			$title = trim(strip_tags($draft['tp-dluploadtitle']));
			$text = $draft['tp_dluploadtext'] ?? '';
			// Match the member self-edit handling of download descriptions.
			$mode = $context['TPortal']['dl_wysiwyg'];
			if (!empty($draft['tp_dluploadtext_mode']) || ($mode === 'html' && !allowedTo('tp_dlmanager'))) {
				require_once $sourcedir . '/Subs-Editor.php';
				$text = un_htmlspecialchars(html_to_bbc($text));
			}
			// Raw HTML descriptions are rendered directly; only managers may supply raw markup.
			if (!allowedTo('tp_dlmanager')) {
				$text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
				$text = preg_replace('~\[(\/?html)(?=[\s=\]])~i', '&#91;$1', $text);
				if ($mode === 'html') {
					$text = parse_bbc($text);
				}
			}
			$category = (int) $draft['tp-dluploadcat'];
			$icon = TPUtil::downloadIconFilename($draft['tp_dluploadicon'] ?? null) ?? 'blank.gif';
			$name = $upload['name'];
			$dlfilesize = $upload['size'];
			$screenshot = $upload['screenshot'];
			$source = $draft['tp_dl_source'];
			// insert it into the database
			$now = time();

			// if all uploads needs to be approved: set category to -category , but not for dl admins
			if ($context['TPortal']['dl_approve'] == '1' && !allowedTo('tp_dlmanager')) {
				$category = -$category;
			}

			// get the category access
			$request = $smcFunc['db_query'](
				'',
				'
				SELECT access FROM {db_prefix}tp_dlmanager WHERE id = {int:cat} AND type = {string:type}',
				['cat' => abs($category), 'type' => 'dlcat']
			);
			if ($smcFunc['db_num_rows']($request) > 0) {
				$row = $smcFunc['db_fetch_assoc']($request);
				$acc = $row['access'];
			}
			else {
				$acc = '';
			}
			$smcFunc['db_free_result']($request);

			$request = $smcFunc['db_insert'](
				'INSERT',
				'{db_prefix}tp_dlmanager',
				['name' => 'string', 'description' => 'string', 'icon' => 'string', 'category' => 'int', 'type' => 'string', 'downloads' => 'int', 'views' => 'int',
					'file' => 'string', 'created' => 'int', 'last_access' => 'int', 'filesize' => 'int', 'parent' => 'int', 'access' => 'string', 'link' => 'string',
					'author_id' => 'int', 'screenshot' => 'string', 'rating' => 'string', 'voters' => 'string', 'subitem' => 'int'],
				[$title, $text, $icon, $category, 'dlitem', 0, 1, $name, $now, $now, $dlfilesize, 0, '', '', $context['user']['id'], $screenshot, '', '', (int) ($draft['tp_dluploadattach'] ?? 0)],
				['id']
			);

			$newitem = $smcFunc['db_insert_id']('{db_prefix}tp_dlmanager', 'id');

			// record the event
			if (($context['TPortal']['dl_approve'] == '1' && allowedTo('tp_dlmanager')) || $context['TPortal']['dl_approve'] == '0') {
				tp_recordevent($now, $context['user']['id'], 'tp-createdupload', 'action=tportal;sa=download;dl=item' . $newitem, 'Uploaded new file.', $acc, $newitem);
			}

			// should we create a topic?
			if ($category > 0 && !empty($context['TPortal']['boards']) && isset($draft['create_topic'])) {
				$sticky = false;
				$announce = false;
				$icon = 'xx';
				// sticky and announce?
				if (isset($draft['create_topic_sticky']) && allowedTo('make_sticky', (int) $draft['create_topic_board'])) {
					$sticky = true;
				}
				if (isset($draft['create_topic_announce']) && allowedTo('admin_forum')) {
					$announce = true;
				}
				$brd = (int) $draft['create_topic_board'];
				$body = is_string($_POST['create_topic_body'] ?? null) ? $_POST['create_topic_body'] : '';
				// The editor can submit HTML while its legacy mode field still says BBCode.
				$markup = preg_replace('~\[(code|nobbc|html)(?:=[^\]]*)?\].*?\[/\1\]~is', '', $body);
				if ($body !== '' && (!empty($_POST['create_topic_body_mode'])
					|| TPUtil::isHTML($markup) || preg_match('~<(?:br|hr|img)\b[^>]*>~i', $markup))) {
					require_once $sourcedir . '/Subs-Editor.php';
					// SMF only preserves div-based line breaks for certain browsers. Paragraphs work in all of them.
					$body = preg_replace(['~<div(?=[\s>])~i', '~</div\s*>~i'], ['<p', '</p>'], $body);
					$body = un_htmlspecialchars(html_to_bbc($body));
				}

				$body .= '[hr][b]' . $txt['tp-download'] . ':[/b][br]' . $scripturl . '?action=tportal;sa=download;dl=item' . $newitem;
				// ok, create the topic then
				$top = TP_createtopic($title, $body, $icon, $brd, $sticky ? 1 : 0, $context['user']['id']);
				// go to announce screen?
				if ($top > 0) {
					if ($announce) {
						redirectexit('action=announce;sa=selectgroup;topic=' . $top);
					}
					else {
						redirectexit('topic=' . $top);
					}
				}
			}
			// put this into submissions - id and type
			if ($category < 0) {
				$smcFunc['db_insert'](
					'INSERT',
					'{db_prefix}tp_variables',
					['value1' => 'string', 'value2' => 'string', 'value3' => 'string', 'type' => 'string', 'value4' => 'string', 'value5' => 'int'],
					[$title, $now, '', 'dl_not_approved', '', $newitem],
					['id']
				);
				redirectexit('action=tportal;sa=download;sub=dlsubmitsuccess');
			}
			else {
				if ($source === 'file' || $source === 'url') {
					redirectexit('action=tportal;sa=download;dl=item' . $newitem);
				}
				elseif ($source === 'ftp') {
					redirectexit('action=tportal;sa=download;dl=adminftp;ftpitem=' . $newitem);
				}
				else {
					redirectexit('action=tportal;sa=download;dl=adminitem' . $newitem);
				}
			}
		}
	}

	// ok, on with the show :)
	TP_dlgeticons();
	// showing a category, or even a single item?
	$context['TPortal']['dlaction'] = '';
	if (isset($context['TPortal']['dlsub'])) {
		// a category?
		if (substr($context['TPortal']['dlsub'], 0, 3) == 'cat') {
			$context['TPortal']['dlcat'] = substr($context['TPortal']['dlsub'], 3);
			// check if its a number
			if (is_numeric($context['TPortal']['dlcat'])) {
				$context['TPortal']['dlaction'] = 'cat';
			}
			else {
				redirectexit('action=tportal;sa=download;dl');
			}
		}
		elseif (substr($context['TPortal']['dlsub'], 0, 4) == 'item') {
			$context['TPortal']['dlitem'] = substr($context['TPortal']['dlsub'], 4);
			if (is_numeric($context['TPortal']['dlitem'])) {
				$item = $context['TPortal']['dlitem'];
				$context['TPortal']['item'] = $item;
				$context['TPortal']['dlaction'] = 'item';
				$request = $smcFunc['db_query'](
					'',
					'
						SELECT category, subitem, author_id
						FROM {db_prefix}tp_dlmanager
						WHERE id = {int:dl} AND type = {string:type} LIMIT 1',
					['dl' => $item, 'type' => 'dlitem']
				);
				if ($smcFunc['db_num_rows']($request) > 0) {
					$row = $smcFunc['db_fetch_assoc']($request);
					$context['TPortal']['dlcat'] = abs((int) $row['category']);
					$smcFunc['db_free_result']($request);
					// Members can preview their own pending upload; everyone else needs ordinary access.
					$ownPending = $row['category'] < 0 && $context['user']['is_logged'] && $row['author_id'] == $context['user']['id'];
					if (!$ownPending && TPdlViewableItem((int) $item) === null) {
						redirectexit($context['user']['is_guest'] ? 'action=login' : 'action=tportal;sa=download;dl');
					}
					// check that it is indeed a main item, if not: redirect to the main one.
					if ($row['subitem'] > 0) {
						redirectexit('action=tportal;sa=download;dl=item' . $row['subitem']);
					}
				}
				else {
					redirectexit('action=tportal;sa=download;dl');
				}
			}
			else {
				redirectexit('action=tportal;sa=download;dl');
			}
		}
		elseif ($context['TPortal']['dlsub'] == 'stats') {
			$context['TPortal']['dlaction'] = 'stats';
			$context['TPortal']['dlitem'] = '';
		}
		elseif ($context['TPortal']['dlsub'] == 'search') {
			$context['TPortal']['dlaction'] = 'search';
			$context['TPortal']['dlitem'] = '';
		}
		elseif ($context['TPortal']['dlsub'] == 'results') {
			$context['TPortal']['dlaction'] = 'results';
			$context['TPortal']['dlitem'] = '';
		}
		elseif ($context['TPortal']['dlsub'] == 'submission') {
			$context['TPortal']['dlaction'] = 'submission';
			$context['TPortal']['dlitem'] = '';
		}
		elseif (substr($context['TPortal']['dlsub'], 0, 3) == 'get') {
			$context['TPortal']['dlitem'] = substr($context['TPortal']['dlsub'], 3);
			if (is_numeric($context['TPortal']['dlitem'])) {
				$context['TPortal']['dlaction'] = 'get';
			}
			else {
				redirectexit('action=tportal;sa=download;dl');
			}
		}
		elseif ($isUploadPage) {
			$requestedCategory = filter_var(substr($context['TPortal']['dlsub'], 6), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$context['TPortal']['dlitem'] = in_array($requestedCategory, $uploadCategories, true) ? $requestedCategory : 0;
			$context['TPortal']['dlaction'] = 'upload';
			$draft = $context['TPortal']['dl_upload_draft'] ?? [];
			$ftp = $draft['tp-dlupload_ftpstray'] ?? $_GET['ftp'] ?? '';
			$context['TPortal']['dl_upload_ftp'] = allowedTo('tp_dlmanager') && is_string($ftp) ? $ftp : '';

			if ($context['TPortal']['dl_wysiwyg'] === 'bbc') {
				$context['TPortal']['editor_id'] = 'tp_dluploadtext';
				TP_prebbcbox('tp_dluploadtext', htmlspecialchars($draft['tp_dluploadtext'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
				$context['controls']['richedit']['tp_dluploadtext']['sce_options']['autofocus'] = false;
				if ($context['TPortal']['boards']) {
					TP_prebbcbox('create_topic_body', htmlspecialchars($draft['create_topic_body'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
					$context['controls']['richedit']['create_topic_body']['sce_options']['autofocus'] = false;
				}
			}
			elseif ($context['TPortal']['dl_wysiwyg'] === 'html') {
				TPwysiwyg_setup();
			}
		}

		// a category?
		else {
			// check its really exists
			$what = $context['TPortal']['dlsub'];
			$request = $smcFunc['db_query'](
				'',
				'
				SELECT id FROM {db_prefix}tp_dlmanager
				WHERE link = {string:link} AND type = {string:type} LIMIT 1',
				['link' => $what, 'type' => 'dlcat']
			);
			if (isset($request) && $smcFunc['db_num_rows']($request) > 0) {
				$row = $smcFunc['db_fetch_assoc']($request);
				$context['TPortal']['dlcat'] = $row['id'];
				$context['TPortal']['dlsub'] = 'cat' . $row['id'];
				$context['TPortal']['dlaction'] = 'cat';
				$smcFunc['db_free_result']($request);
			}
		}
	}
	// add to the linktree
	TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=0', $txt['tp-downloads']);

	// set the title
	$context['page_title'] = $txt['tp-downloads'];
	$context['TPortal']['dl_title'] = $txt['tp-mainpage'];

	// DLmanager frontpage
	if ($context['TPortal']['dlaction'] == '') {
		$context['TPortal']['dlcats'] = [];
		$context['TPortal']['dlcatchilds'] = [];

		// add x most recent and feature the last one
		$context['TPortal']['dl_last_added'] = [];
		$context['TPortal']['dl_most_downloaded'] = [];
		$context['TPortal']['dl_week_downloaded'] = [];

		$mycats = [];
		dl_getcats();
		foreach ($context['TPortal']['dl_allowed_cats'] as $ca) {
			$mycats[] = (int) $ca['id'];
		}

		// empty?
		if (sizeof($mycats) > 0) {
			$request = $smcFunc['db_query'](
				'',
				'
				SELECT dlm.id, dlm.name, dlm.icon, dlm.category, dlm.file, dlm.downloads, dlm.views,
					dlm.author_id AS author_id, dlm.created, dlm.screenshot, dlm.filesize,
					dlcat.name AS catname, mem.real_name AS real_name, LEFT(dlm.description,100) AS description
				FROM {db_prefix}tp_dlmanager AS dlm
				LEFT JOIN  {db_prefix}members AS mem
					ON dlm.author_id = mem.id_member
				LEFT JOIN {db_prefix}tp_dlmanager AS dlcat
					ON dlcat.id = dlm.category
				WHERE dlm.type = {string:type}
				AND dlm.category IN ({array_int:cat})
				AND (dlm.subitem = 0 OR EXISTS (
					SELECT main.id FROM {db_prefix}tp_dlmanager AS main
					WHERE main.id = dlm.subitem AND main.type = {string:type} AND main.category IN ({array_int:cat})
				))
				ORDER BY dlm.created DESC LIMIT 6',
				['type' => 'dlitem', 'cat' => $mycats]
			);

			if ($smcFunc['db_num_rows']($request) > 0) {
				while ($row = $smcFunc['db_fetch_assoc']($request)) {
					$fs = tp_format_filesize($row['filesize']);

					$ico = '';
					$thumb = '';
					if ($context['TPortal']['dl_usescreenshot'] == 1) {
						if (!empty($row['screenshot'])) {
							if (file_exists($context['TPortal']['image_upload_path'] . 'dlmanager/thumb/' . $row['screenshot'])) {
								$ico = str_replace($boarddir, $boardurl, $context['TPortal']['image_upload_path']) . 'dlmanager/thumb/' . $row['screenshot'];
								$thumb = TPUtil::downloadIconUrl($row['icon']);
							}
						}
					}

					$context['TPortal']['dl_last_added'][] = [
						'id' => $row['id'],
						'name' => $row['name'],
						'icon' => TPUtil::downloadIconUrl($row['icon']),
						'category' => $row['category'],
						'description' => $context['TPortal']['dl_wysiwyg'] == 'bbc' ? parse_bbc($row['description']) : $row['description'],
						'file' => $row['file'],
						'href' => $scripturl . '?action=tportal;sa=download;dl=item' . $row['id'],
						'downloads' => $row['downloads'],
						'views' => $row['views'],
						'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
						'author_id' => $row['author_id'],
						'date' => timeformat($row['created']),
						'screenshot' => $ico,
						'catname' => $row['catname'],
						'cathref' => $scripturl . '?action=tportal;sa=download;dl=cat' . $row['category'],
						'filesize' => $fs,
					];
				}
				$smcFunc['db_free_result']($request);
			}
			$request = $smcFunc['db_query'](
				'',
				'
				SELECT dlm.id, dlm.name, dlm.icon, dlm.category, dlm.file, dlm.downloads, dlm.views,
					dlm.author_id as author_id, dlm.created, dlm.screenshot, dlm.filesize, dlcat.name AS catname,
					mem.real_name as real_name
				FROM {db_prefix}tp_dlmanager AS dlm
				LEFT JOIN {db_prefix}members AS mem
					ON dlm.author_id = mem.id_member
				LEFT JOIN {db_prefix}tp_dlmanager AS dlcat
					ON dlcat.id = dlm.category
				WHERE dlm.type = {string:type}
				AND dlm.category IN ({array_int:cat})
				AND (dlm.subitem = 0 OR EXISTS (
					SELECT main.id FROM {db_prefix}tp_dlmanager AS main
					WHERE main.id = dlm.subitem AND main.type = {string:type} AND main.category IN ({array_int:cat})
				))
				AND dlm.downloads > 0
				ORDER BY dlm.downloads DESC, dlm.id DESC LIMIT 6',
				['type' => 'dlitem', 'cat' => $mycats]
			);

			if ($smcFunc['db_num_rows']($request) > 0) {
				while ($row = $smcFunc['db_fetch_assoc']($request)) {
					$fs = tp_format_filesize($row['filesize']);

					if ($context['TPortal']['dl_usescreenshot'] == 1) {
						if (!empty($row['screenshot'])) {
							$ico = str_replace($boarddir, $boardurl, $context['TPortal']['image_upload_path']) . 'dlmanager/thumb/' . $row['screenshot'];
						}
						else {
							$ico = '';
						}
					}
					else {
						$ico = '';
					}

					$context['TPortal']['dl_most_downloaded'][] = [
						'id' => $row['id'],
						'name' => $row['name'],
						'icon' => TPUtil::downloadIconUrl($row['icon']),
						'category' => $row['category'],
						'file' => $row['file'],
						'href' => $scripturl . '?action=tportal;sa=download;dl=item' . $row['id'],
						'downloads' => $row['downloads'],
						'views' => $row['views'],
						'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
						'author_id' => $row['author_id'],
						'date' => timeformat($row['created']),
						'screenshot' => $ico,
						'catname' => $row['catname'],
						'cathref' => $scripturl . '?action=tportal;sa=download;dl=cat' . $row['category'],
						'filesize' => $fs,
					];
				}
				$smcFunc['db_free_result']($request);
			}
			// fetch most downloaded this week
			$now = time();
			$week = (int) date('W', $now);
			$year = (int) date('o', $now);
			$request = $smcFunc['db_query'](
				'',
				'
				SELECT dlm.id, dlm.name, dlm.icon, dlm.category, dlm.file, data.downloads, dlm.views,
					dlm.author_id as author_id, dlm.created, dlm.screenshot, dlm.filesize,
					dlcat.name AS catname, mem.real_name as real_name
				FROM {db_prefix}tp_dlmanager AS dlm
				INNER JOIN (
					SELECT item, SUM(downloads) AS downloads
					FROM {db_prefix}tp_dldata
					WHERE year = {int:yr} AND week = {int:week} AND downloads > 0
					GROUP BY item
				) AS data ON data.item = dlm.id
				LEFT JOIN {db_prefix}members AS mem
					ON dlm.author_id = mem.id_member
				LEFT JOIN {db_prefix}tp_dlmanager AS dlcat
					ON dlcat.id = dlm.category
				WHERE dlm.type = {string:type}
				AND dlm.category IN ({array_int:cat})
				AND (dlm.subitem = 0 OR EXISTS (
					SELECT main.id FROM {db_prefix}tp_dlmanager AS main
					WHERE main.id = dlm.subitem AND main.type = {string:type} AND main.category IN ({array_int:cat})
				))
				ORDER BY data.downloads DESC, dlm.id DESC LIMIT 6',
				['type' => 'dlitem', 'cat' => $mycats, 'yr' => $year, 'week' => $week]
			);

			if ($smcFunc['db_num_rows']($request) > 0) {
				while ($row = $smcFunc['db_fetch_assoc']($request)) {
					if ($context['TPortal']['dl_usescreenshot'] == 1) {
						if (!empty($row['screenshot'])) {
							$ico = str_replace($boarddir, $boardurl, $context['TPortal']['image_upload_path']) . 'dlmanager/thumb/' . $row['screenshot'];
						}
						else {
							$ico = '';
						}
					}
					else {
						$ico = '';
					}

					$fs = tp_format_filesize($row['filesize']);

					$context['TPortal']['dl_week_downloaded'][] = [
						'id' => $row['id'],
						'name' => $row['name'],
						'icon' => TPUtil::downloadIconUrl($row['icon']),
						'category' => $row['category'],
						'file' => $row['file'],
						'href' => $scripturl . '?action=tportal;sa=download;dl=item' . $row['id'],
						'downloads' => $row['downloads'],
						'views' => $row['views'],
						'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
						'author_id' => $row['author_id'],
						'date' => timeformat($row['created']),
						'screenshot' => $ico,
						'catname' => $row['catname'],
						'cathref' => $scripturl . '?action=tportal;sa=download;dl=cat' . $row['category'],
						'filesize' => $fs,
					];
				}
				$smcFunc['db_free_result']($request);
			}
		}
		// fetch the categories, the number of files
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT a.access AS access, a.icon AS icon, a.link AS shortname, a.description AS description,
				a.name AS name, a.id AS id, a.parent AS parent, a.downloads AS downloads,
	  			( CASE WHEN a.id = b.category THEN COUNT(a.id) ELSE 0 END ) AS files, b.category AS subchild
			FROM {db_prefix}tp_dlmanager AS a
			LEFT JOIN {db_prefix}tp_dlmanager AS b
				ON a.id = b.category
			WHERE a.type = {string:type}
		  	GROUP BY a.id, a.access, a.icon, a.link, a.description, a.name, a.parent, a.downloads, b.category
			ORDER BY a.downloads ASC',
			['type' => 'dlcat']
		);

		$fetched_cats = [];
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$show = get_perm($row['access'], 'tp_dlmanager');
				if ($show && $row['parent'] == 0) {
					$context['TPortal']['dlcats'][$row['id']] = [
						'id' => $row['id'],
						'name' => $row['name'],
						'parent' => $row['parent'],
						'description' => $context['TPortal']['dl_wysiwyg'] == 'bbc' ? parse_bbc($row['description']) : $row['description'],
						'access' => $row['access'],
						'icon' => TPUtil::downloadIconUrl($row['icon']),
						'href' => !empty($row['shortname']) ? $scripturl . '?action=tportal;sa=download;dl=' . $row['shortname'] : $scripturl . '?action=tportal;sa=download;dl=cat' . $row['id'],
						'shortname' => !empty($row['shortname']) ? $row['shortname'] : $row['id'],
						'files' => $row['files'],
					];
					$fetched_cats[] = $row['id'];
				}
				elseif ($show && $row['parent'] > 0) {
					$context['TPortal']['dlcatchilds'][] = [
						'id' => $row['id'],
						'name' => $row['name'],
						'parent' => $row['parent'],
						'icon' => TPUtil::downloadIconUrl($row['icon']),
						'href' => $scripturl . '?action=tportal;sa=download;dl=cat' . $row['id'],
						'files' => $row['files'],
					];
				}
			}
			$smcFunc['db_free_result']($request);
		}
		// add filecount to parent
		foreach ($context['TPortal']['dlcatchilds'] as $child) {
			if (isset($context['TPortal']['dlcats'][$child['parent']]) && $context['TPortal']['dlcats'][$child['parent']]['parent'] == 0) {
				$context['TPortal']['dlcats'][$child['parent']]['files'] = $context['TPortal']['dlcats'][$child['parent']]['files'] + $child['files'];
			}
		}
		// Featured downloads use the same accessible categories as the other frontpage lists.
		$context['TPortal']['featured'] = [];
		if ($mycats && !empty($context['TPortal']['dl_featured'])) {
			// fetch the item data
			$item = $context['TPortal']['dl_featured'];
			$request = $smcFunc['db_query'](
				'',
				'
					SELECT dl.* , dl.author_id as author_id, m.real_name as real_name
					FROM {db_prefix}tp_dlmanager AS dl
					LEFT JOIN {db_prefix}members AS m
						ON dl.author_id = m.id_member
					WHERE dl.type = {string:type}
					AND dl.id = {int:item}
					AND dl.category IN ({array_int:cat})
					LIMIT 1',
				['type' => 'dlitem', 'item' => $item, 'cat' => $mycats]
			);
			if ($smcFunc['db_num_rows']($request) > 0) {
				$row = $smcFunc['db_fetch_assoc']($request);
				$fs = tp_format_filesize($row['filesize']);

				$rating = tp_rating_summary($row['rating'] ?? null);

				// does it exist?
				if (file_exists($context['TPortal']['image_upload_path'] . 'dlmanager/listing/' . $row['screenshot']) && !empty($row['screenshot'])) {
					$decideshot = str_replace($boarddir, $boardurl, $context['TPortal']['image_upload_path']) . 'dlmanager/listing/' . $row['screenshot'];
				}
				else {
					$decideshot = '';
				}

				if ($context['user']['is_logged']) {
					$can_rate = $row['category'] > 0 && !in_array($context['user']['id'], explode(',', (string) $row['voters']));
				}
				else {
					$can_rate = false;
				}

				$context['TPortal']['featured'] = [
					'id' => $row['id'],
					'name' => $row['name'],
					'description' => $context['TPortal']['dl_wysiwyg'] == 'bbc' ? parse_bbc($row['description']) : $row['description'],
					'category' => $row['category'],
					'file' => $row['file'],
					'href' => $scripturl . '?action=tportal;sa=download;dl=item' . $row['id'],
					'downloads' => $row['downloads'],
					'views' => $row['views'],
					'link' => $row['link'],
					'date_last' => $row['last_access'],
					'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
					'author_id' => $row['author_id'],
					'screenshot' => $row['screenshot'],
					'sshot' => $decideshot,
					'icon' => TPUtil::downloadIconUrl($row['icon']),
					'created' => $row['created'],
					'filesize' => $fs,
					'subitem' => isset($fdata) ? $fdata : '',
					'rating_votes' => $rating['votes'],
					'rating_average' => $rating['average'],
					'can_rate' => $can_rate,
				];
			}
			$smcFunc['db_free_result']($request);
		}
		$context['TPortal']['dlheader'] = $txt['tp-downloads'];
	}
	// DLmanager category page
	elseif ($context['TPortal']['dlaction'] == 'cat') {
		// check if sorting is specified
		if (isset($_GET['dlsort']) && in_array($_GET['dlsort'], ['id', 'name', 'last_access', 'created', 'downloads', 'author_id'])) {
			$context['TPortal']['dlsort'] = $dlsort = $_GET['dlsort'];
		}
		else {
			$context['TPortal']['dlsort'] = $dlsort = 'id';
		}

		if (isset($_GET['asc'])) {
			$context['TPortal']['dlsort_way'] = $dlsort_way = 'asc';
		}
		else {
			$context['TPortal']['dlsort_way'] = $dlsort_way = 'desc';
		}

		$currentcat = (int) $context['TPortal']['dlcat'];
		if ($currentcat > 0 && isset($context['TPortal']['cats'][$currentcat])) {
			$context['TPortal']['dl_upload_category'] = $currentcat;
		}
		$catparent = 0;
		$currentname = '';
		//fetch all  categories and its childs
		$context['TPortal']['dlcats'] = [];
		$context['TPortal']['dlcatchilds'] = [];
		$context['TPortal']['dl_week_downloaded'] = [];

		// fetch most downloaded this week
		$now = time();
		$week = (int) date('W', $now);
		$year = (int) date('o', $now);
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT dlm.id, dlm.name, dlm.icon, dlm.category, dlm.file, data.downloads, dlm.views, dlm.author_id AS author_id, dlm.created, dlm.screenshot, dlm.filesize,
			dlcat.name AS catname, mem.real_name as real_name
			FROM {db_prefix}tp_dlmanager AS dlm
			INNER JOIN (
				SELECT item, SUM(downloads) AS downloads
				FROM {db_prefix}tp_dldata
				WHERE year = {int:year} AND week = {int:week} AND downloads > 0
				GROUP BY item
			) AS data ON data.item = dlm.id
			LEFT JOIN {db_prefix}members AS mem
				ON dlm.author_id = mem.id_member
			LEFT JOIN {db_prefix}tp_dlmanager AS dlcat
				ON dlcat.id = dlm.category
			WHERE dlm.type = {string:type}
			AND (dlm.category = {int:cat} OR dlm.parent = {int:cat})
			AND (dlm.subitem = 0 OR EXISTS (
				SELECT main.id FROM {db_prefix}tp_dlmanager AS main
				WHERE main.id = dlm.subitem AND main.type = {string:type} AND main.category = {int:cat}
			))
			ORDER BY data.downloads DESC, dlm.id DESC LIMIT 6',
			['type' => 'dlitem', 'cat' => $currentcat, 'year' => $year, 'week' => $week]
		);

		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				if ($context['TPortal']['dl_usescreenshot'] == 1) {
					if (!empty($row['screenshot'])) {
						$ico = str_replace($boarddir, $boardurl, $context['TPortal']['image_upload_path']) . 'dlmanager/thumb/' . $row['screenshot'];
					}
					else {
						$ico = '';
					}
				}
				else {
					$ico = '';
				}

				$fs = tp_format_filesize($row['filesize']);

				$context['TPortal']['dl_week_downloaded'][] = [
					'id' => $row['id'],
					'name' => $row['name'],
					'icon' => TPUtil::downloadIconUrl($row['icon']),
					'category' => $row['category'],
					'file' => $row['file'],
					'href' => $scripturl . '?action=tportal;sa=download;dl=item' . $row['id'],
					'downloads' => $row['downloads'],
					'views' => $row['views'],
					'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
					'author_id' => $row['author_id'],
					'date' => timeformat($row['created']),
					'screenshot' => $ico,
					'catname' => $row['catname'],
					'cathref' => $scripturl . '?action=tportal;sa=download;dl=cat' . $row['category'],
					'filesize' => $fs,
				];
			}
			$smcFunc['db_free_result']($request);
		}

		// add x most recent and feature the last one
		$context['TPortal']['dl_last_added'] = dl_recentitems(5, 'date', 'array', $context['TPortal']['dlcat']);
		$context['TPortal']['dl_most_downloaded'] = array_values(array_filter(dl_recentitems(5, 'downloads', 'array', $context['TPortal']['dlcat']) ?? [], static function ($row) {
			return (int) $row['downloads'] > 0;
		}));

		// do we have access then?
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT parent, access, name
			FROM {db_prefix}tp_dlmanager
			WHERE id = {int:cat} AND type = {string:type}',
			['cat' => $currentcat, 'type' => 'dlcat']
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$currentname = $row['name'];
				$context['page_title'] = $row['name'];
				$catparent = $row['parent'];
				if (!get_perm($row['access'], 'tp_dlmanager')) {
					// if a guest, make them login/register
					if ($context['user']['is_guest']) {
						redirectexit('action=login');
						;
					}
					else {
						redirectexit('action=tportal;sa=download;dl');
					}
				}
			}
			$smcFunc['db_free_result']($request);
		}
		// nothing there, let them know
		else {
			redirectexit('action=tportal;sa=download;dl');
		}

		$request = $smcFunc['db_query'](
			'',
			'
			SELECT a.access AS access, a.icon AS icon,	a.link AS shortname, a.description AS description,
				a.name AS name,	a.id AS id, a.parent AS parent, a.downloads AS downloads, ( CASE WHEN a.id = b.category THEN COUNT(a.id) ELSE 0 END ) AS files,
		  		b.category AS subchild
			FROM {db_prefix}tp_dlmanager AS a
			LEFT JOIN {db_prefix}tp_dlmanager AS b
		  		ON a.id = b.category
			WHERE a.type = {string:type}
			AND a.parent = {int:cat}
		  	GROUP BY a.id, a.access, a.icon, a.link, a.description,	a.name, a.parent, a.downloads, b.category
		  	ORDER BY a.downloads ASC',
			['type' => 'dlcat', 'cat' => $currentcat]
		);
		$context['TPortal']['dlchildren'] = [];
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$show = get_perm($row['access'], 'tp_dlmanager');
				if ($show && $row['parent'] == $currentcat) {
					$context['TPortal']['dlcats'][] = [
						'id' => $row['id'],
						'name' => $row['name'],
						'parent' => $row['parent'],
						'description' => $context['TPortal']['dl_wysiwyg'] == 'bbc' ? parse_bbc($row['description']) : $row['description'],
						'access' => $row['access'],
						'icon' => TPUtil::downloadIconUrl($row['icon']),
						'href' => !empty($row['shortname']) ? $scripturl . '?action=tportal;sa=download;dl=' . $row['shortname'] : $scripturl . '?action=tportal;sa=download;dl=cat' . $row['id'],
						'shortname' => !empty($row['shortname']) ? $row['shortname'] : $row['id'],
						'files' => $row['files'],
					];
				}
				elseif ($show && $row['parent'] != $currentcat) {
					$context['TPortal']['dlchildren'][] = $row['id'];
					$context['TPortal']['dlcatchilds'][] = [
						'id' => $row['id'],
						'name' => $row['name'],
						'parent' => $row['parent'],
						'href' => !empty($row['shortname']) ? $scripturl . '?action=tportal;sa=download;dl=' . $row['shortname'] : $scripturl . '?action=tportal;sa=download;dl=cat' . $row['id'],
						'shortname' => !empty($row['shortname']) ? $row['shortname'] : $row['id'],
						'files' => $row['files'],
					];
				}
			}
			$smcFunc['db_free_result']($request);
		}

		// get any items in the category
		$context['TPortal']['dlitem'] = [];
		$downloads_per_page = 10;

		// get total count
		$request = $smcFunc['db_query'](
			'',
			'
				SELECT COUNT(*) FROM {db_prefix}tp_dlmanager
				WHERE type = {string:type}
				AND category = {int:cat}
				AND subitem = {int:sub}',
			['type' => 'dlitem', 'cat' => $currentcat, 'sub' => 0]
		);
		$row = $smcFunc['db_fetch_row']($request);
		$rows2 = (int) $row[0];
		$smcFunc['db_free_result']($request);

		// Correct the offset before it is passed to the database.
		$start = max(0, (int) ($context['TPortal']['mystart'] ?? 0));
		$currsorting = ';dlsort=' . $dlsort . ';' . $dlsort_way;
		$context['TPortal']['pageindex'] = TPageIndex($scripturl . '?action=tportal;sa=download;dl=cat' . $currentcat . $currsorting, $start, $rows2, $downloads_per_page);
		$context['TPortal']['mystart'] = $start;

		$request = $smcFunc['db_query'](
			'',
			'
				SELECT dl.id, dl.description, dl.name, dl.category, dl.file,
					dl.downloads, dl.views, dl.link, dl.created, dl.last_access,
					dl.author_id as author_id, dl.icon, dl.screenshot, dl.filesize, mem.real_name as real_name
				FROM {db_prefix}tp_dlmanager as dl
				LEFT JOIN {db_prefix}members as mem ON (dl.author_id=mem.id_member)
				WHERE dl.type = {string:type}
				AND dl.category = {int:cat}
				AND dl.subitem = {int:sub}
				ORDER BY dl.' . $dlsort . ' ' . $dlsort_way . ' LIMIT {int:limit} OFFSET {int:start}',
			['type' => 'dlitem', 'cat' => $currentcat, 'sub' => 0, 'start' => $start, 'limit' => $downloads_per_page]
		);

		if ($smcFunc['db_num_rows']($request) > 0) {
			$context['TPortal']['sortlinks'] = [
				'label' => $txt['tp-sortby'],
				'ascending' => $dlsort_way === 'asc',
				'links' => [],
			];
			foreach (['id', 'name', 'downloads', 'last_access', 'created', 'author_id'] as $column) {
				$active = $dlsort === $column;
				$nextDirection = $active && $dlsort_way === 'desc' ? 'asc' : 'desc';
				$context['TPortal']['sortlinks']['links'][] = [
					'url' => $scripturl . '?action=tportal;sa=download;dl=' . 'cat' . $currentcat
						. ';dlsort=' . $column . ';' . $nextDirection . ';p=' . $start,
					'label' => $txt['tp-' . ($column === 'author_id' ? 'author' : $column)],
					'active' => $active,
				];
			}

			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				if (TPUtil::shortenString($row['description'], $context['TPortal']['dl_limit_length'])) {
					$row['readmore'] = '...';
				}
				if (substr($row['screenshot'], 0, 16) == 'tp-images/Image/') {
					$decideshot = str_replace($boarddir, $boardurl, $context['TPortal']['image_upload_path']) . $row['screenshot'];
				}
				else {
					$decideshot = str_replace($boarddir, $boardurl, $context['TPortal']['image_upload_path']) . 'dlmanager/thumb/' . $row['screenshot'];
				}

				$fs = tp_format_filesize($row['filesize']);

				if ($context['TPortal']['dl_usescreenshot'] == 1) {
					if (!empty($row['screenshot'])) {
						$ico = str_replace($boarddir, $boardurl, $context['TPortal']['image_upload_path']) . 'dlmanager/thumb/' . $row['screenshot'];
					}
					else {
						$ico = TPUtil::downloadIconUrl($row['icon']);
					}
				}
				else {
					$ico = TPUtil::downloadIconUrl($row['icon']);
				}

				$context['TPortal']['dlitem'][] = [
					'id' => $row['id'],
					'name' => $row['name'],
					'category' => $row['category'],
					'file' => $row['file'],
					'description' => $context['TPortal']['dl_wysiwyg'] == 'bbc' ? parse_bbc($row['description']) : $row['description'],
					'readmore' => isset($row['readmore']) ? $row['readmore'] : '',
					'href' => $scripturl . '?action=tportal;sa=download;dl=item' . $row['id'],
					'dlhref' => $scripturl . '?action=tportal;sa=download;dl=get' . $row['id'],
					'downloads' => $row['downloads'],
					'views' => $row['views'],
					'link' => $row['link'],
					'created' => $row['created'],
					'date_last' => $row['last_access'],
					'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
					'author_id' => $row['author_id'],
					'screenshot' => $row['screenshot'],
					'sshot' => $decideshot,
					'icon' => $ico,
					'date' => $row['created'],
					'filesize' => $fs,
				];
			}
			$smcFunc['db_free_result']($request);
		}
		// Add any parents to the linktree, excluding the current category if it is in a cycle.
		$context['TPortal']['parents'] = TPdlCategoryParents($catparent, $context['TPortal']['cats'], (int) $currentcat);
		foreach ($context['TPortal']['parents'] as $par) {
			TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=cat' . $par['id'], $par['name']);
		}
		// add to the linktree
		TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=cat' . $currentcat, $currentname);
		$context['TPortal']['dlheader'] = $currentname;
	}
	// DLmanager item page
	elseif ($context['TPortal']['dlaction'] == 'item') {
		//fetch the category
		$cat = abs((int) $context['TPortal']['dlcat']);
		$context['TPortal']['dlcats'] = [];
		$catname = '';
		$catdesc = '';
		$catparent = 0;

		$request = $smcFunc['db_query'](
			'',
			'
			SELECT id, name, parent, icon, access, link
			FROM {db_prefix}tp_dlmanager
			WHERE id = {int:cat}
			AND type = {string:type} LIMIT 1',
			['cat' => $cat, 'type' => 'dlcat']
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$catname = $row['name'];
				$catparent = $row['parent'];

				// check if you are allowed in here
				$show = get_perm($row['access'], 'tp_dlmanager');
				if (!$show) {
					redirectexit('action=tportal;sa=download;dl');
				}
			}
			$smcFunc['db_free_result']($request);
		}

		// set the title
		$context['TPortal']['dl_title'] = $catname;

		// Add each parent once, using its own category ID.
		$context['TPortal']['parents'] = TPdlCategoryParents($catparent, $context['TPortal']['cats'], $cat);
		foreach ($context['TPortal']['parents'] as $parent) {
			TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=cat' . $parent['id'], $parent['name']);
		}

		// fetch the item data
		$item = (int) $context['TPortal']['item'];
		$context['TPortal']['dlitem'] = [];
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT dl.*, dl.author_id as author_id, m.real_name as real_name
			FROM {db_prefix}tp_dlmanager AS dl
			LEFT JOIN {db_prefix}members AS m
			ON m.id_member = dl.author_id
			WHERE dl.type = {string:type}
			AND dl.id = {int:item}
			LIMIT 1',
			['type' => 'dlitem', 'item' => $item]
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			$rows = $smcFunc['db_num_rows']($request);
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$subitem = $row['id'];
				$fetch = $smcFunc['db_query'](
					'',
					'
					SELECT id, name, file, downloads, filesize, created, views
					FROM {db_prefix}tp_dlmanager
					WHERE type = {string:type}
					AND subitem = {int:sub}' . (allowedTo('tp_dlmanager') ? '' : ' AND category >= 0') . '
					ORDER BY id DESC',
					['type' => 'dlitem', 'sub' => $subitem]
				);

				if ($smcFunc['db_num_rows']($fetch) > 0) {
					$fdata = [];
					while ($frow = $smcFunc['db_fetch_assoc']($fetch)) {
						$ffs = tp_format_filesize($frow['filesize']);

						$fdata[] = [
							'id' => $frow['id'],
							'name' => $frow['name'],
							'file' => $frow['file'],
							'href' => $scripturl . '?action=tportal;sa=download;dl=get' . $frow['id'],
							'href2' => $scripturl . '?action=tportal;sa=download;dl=item' . $frow['id'],
							'downloads' => $frow['downloads'],
							'views' => $frow['views'],
							'created' => $frow['created'],
							'filesize' => $ffs,
						];
					}
					$smcFunc['db_free_result']($fetch);
				}

				$fs = tp_format_filesize($row['filesize']);

				$rating = tp_rating_summary($row['rating'] ?? null);

				$bigshot = $decideshot = TPdlScreenshotUrl($row['screenshot']);
				// does it exist?
				if (file_exists($context['TPortal']['image_upload_path'] . 'dlmanager/listing/' . $row['screenshot']) && !empty($row['screenshot'])) {
					$decideshot = str_replace($boarddir, $boardurl, $context['TPortal']['image_upload_path']) . 'dlmanager/listing/' . $row['screenshot'];
				}

				if ($context['user']['is_logged']) {
					$can_rate = $row['category'] > 0 && !in_array($context['user']['id'], explode(',', (string) $row['voters']));
				}
				else {
					$can_rate = false;
				}

				$context['TPortal']['dlitem'][] = [
					'id' => $row['id'],
					'name' => $row['name'],
					'description' => $context['TPortal']['dl_wysiwyg'] == 'bbc' ? parse_bbc($row['description']) : $row['description'],
					'category' => $row['category'],
					'file' => $row['file'],
					'href' => $scripturl . '?action=tportal;sa=download;dl=get' . $row['id'],
					'downloads' => $row['downloads'],
					'views' => $row['views'],
					'link' => $row['link'],
					'date_last' => $row['last_access'],
					'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
					'author_id' => $row['author_id'],
					'screenshot' => $row['screenshot'],
					'sshot' => $decideshot,
					'bigshot' => $bigshot,
					'icon' => TPUtil::downloadIconUrl($row['icon']),
					'created' => $row['created'],
					'filesize' => $fs,
					'subitem' => isset($fdata) ? $fdata : '',
					'rating_votes' => $rating['votes'],
					'rating_average' => $rating['average'],
					'can_rate' => $can_rate,
				];
				$author = $row['author_id'];
				$parent_cat = abs((int) $row['category']);
				$itemname = htmlspecialchars((string) $row['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
				$itemid = $row['id'];
				$context['page_title'] = $itemname;
			}
			$smcFunc['db_free_result']($request);
			TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=cat' . $parent_cat, $catname);
			TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=item' . $itemid, $itemname);
			// Update weekly views and the item's total.
			TPdlCountWeekly((int) $itemid, 'views');

			$smcFunc['db_query'](
				'',
				'
				UPDATE {db_prefix}tp_dlmanager
				SET views = views + 1, last_access = {int:last}
				WHERE id = {int:item}',
				['last' => time(), 'item' => $itemid]
			);
			$context['TPortal']['dlheader'] = $itemname;
		}
	}
	elseif ($context['TPortal']['dlaction'] == 'get') {
		// A preview of a pending upload does not grant permission to download its file.
		if (TPdlViewableItem((int) $context['TPortal']['dlitem']) === null) {
			redirectexit($context['user']['is_guest'] ? 'action=login' : 'action=tportal;sa=download;dl');
		}
		TPdownloadme();
	}
	elseif ($context['TPortal']['dlaction'] == 'stats') {
		TPdlstats();
	}
	elseif ($context['TPortal']['dlaction'] == 'results') {
		TPdlresults();
	}
	elseif ($context['TPortal']['dlaction'] == 'search') {
		TPdlsearch();
	}

	loadTemplate('TPdlmanager');
}

function TPDownloadSearchParams(): ?array
{
	$encoded = $_GET['params'] ?? null;
	$json = is_string($encoded) ? base64_decode($encoded, true) : false;
	$params = $json !== false ? json_decode($json, true) : null;

	if (!is_array($params) || !is_string($params['search'] ?? null) || trim($params['search']) === '') {
		return null;
	}

	return ['search' => $params['search'], 'title' => !empty($params['title']), 'body' => !empty($params['body'])];
}

// Highlight visible text only; never modify HTML tags, link attributes or entities.
function TPdlHighlightSearchHtml(string $html, string $what): string
{
	$what = html_entity_decode($what, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	if ($what === '') {
		return $html;
	}

	$parts = preg_split("~(<(?:[^<>\"']|\"[^\"]*\"|'[^']*')*>)~s", $html, -1, PREG_SPLIT_DELIM_CAPTURE);
	if ($parts === false) {
		return $html;
	}

	$pattern = '/(' . preg_quote($what, '/') . ')/iu';
	foreach ($parts as $index => &$part) {
		if ($index % 2 !== 0 || $part === '') {
			continue;
		}

		// Split before escaping so a match cannot break an HTML entity.
		$plain = html_entity_decode($part, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$matches = preg_split($pattern, $plain, -1, PREG_SPLIT_DELIM_CAPTURE);
		if ($matches === false) {
			continue;
		}

		$part = '';
		foreach ($matches as $matchIndex => $match) {
			$safe = htmlspecialchars($match, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
			$part .= $matchIndex % 2 === 0 ? $safe : '<mark class="highlight">' . $safe . '</mark>';
		}
	}
	unset($part);

	return implode('', $parts);
}

function TPdlresults()
{
	global $txt, $scripturl, $context, $smcFunc;

	isAllowedTo('tp_can_search');
	loadLanguage('Search');
	$start = max(0, (int) (TPUtil::filter('start', 'get', 'int') ?: TPUtil::filter('p', 'get', 'int')));
	$max_results = 20;
	if (array_key_exists('dl_search', $_POST)) {
		checkSession('post');
		$search = TPUtil::filter('dl_search', 'post', 'string');
		$searchParams = [
			'search' => is_string($search) ? trim(strip_tags($search)) : '',
			'title' => !empty($_POST['dl_searcharea_name']),
			'body' => !empty($_POST['dl_searcharea_desc']),
		];
	}
	else {
		$searchParams = TPDownloadSearchParams();
	}

	if (!is_string($searchParams['search'] ?? null) || trim($searchParams['search']) === '') {
		fatal_error($txt['tp-nosearchentered'], false);
	}

	$what = $searchParams['search'];
	$usetitle = $searchParams['title'];
	$usebody = $searchParams['body'];
	$encoded = rawurlencode(base64_encode(json_encode($searchParams)));

	// Use an explicit LIKE escape character so literal %, _ and backslashes work in both databases.
	$pattern = '%' . strtr($what, ['!' => '!!', '%' => '!%', '_' => '!_', ' ' => '%']) . '%';

	if ($usetitle && !$usebody) {
		$query = 'd.name LIKE {string:pattern} ESCAPE {string:escape}';
	}
	elseif (!$usetitle && $usebody) {
		$query = 'd.description LIKE {string:pattern} ESCAPE {string:escape}';
	}
	elseif ($usetitle && $usebody) {
		$query = 'd.name LIKE {string:pattern} ESCAPE {string:escape} OR d.description LIKE {string:pattern} ESCAPE {string:escape}';
	}
	else {
		$query = 'd.name LIKE {string:pattern} ESCAPE {string:escape}';
	}

	// Use the same category permission check as a direct download.
	$request = $smcFunc['db_query'](
		'',
		'SELECT id, access FROM {db_prefix}tp_dlmanager WHERE type = {string:type}',
		['type' => 'dlcat']
	);
	$allowedCategories = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		if ((int) $row['id'] > 0 && get_perm((string) $row['access'], 'tp_dlmanager')) {
			$allowedCategories[] = (int) $row['id'];
		}
	}
	$smcFunc['db_free_result']($request);

	// Attached downloads follow the parent item's category. Pending rows
	// have a negative category and are excluded even when attached.
	$visibility = '
        LEFT JOIN {db_prefix}tp_dlmanager AS parent
            ON (parent.id = d.subitem AND parent.type = {string:type})
        WHERE (' . $query . ')
        AND d.type = {string:type}
        AND d.category >= 0
        AND (
            (d.subitem = 0 AND d.category > 0 AND d.category IN ({array_int:categories}))
            OR
            (d.subitem > 0 AND parent.category > 0 AND parent.category IN ({array_int:categories}))
        )';
	$params = [
		'type' => 'dlitem',
		'pattern' => $pattern,
		'escape' => '!',
		'categories' => $allowedCategories ?: [0],
	];

	$context['TPortal']['dlsearchresults'] = [];
	$context['TPortal']['dlsearchterm'] = $what;
	$context['TPortal']['dl_search_params'] = $searchParams;

	// find how many first
	$check = $smcFunc['db_query'](
		'',
		'
		SELECT COUNT(d.id)
		FROM {db_prefix}tp_dlmanager AS d
		' . $visibility,
		$params
	);
	$tt = $smcFunc['db_fetch_row']($check);
	$total = $tt[0];
	$smcFunc['db_free_result']($check);

	$request = $smcFunc['db_query'](
		'substring',
		'
		SELECT d.id, d.created, d.type, d.downloads, d.name, d.description as body, d.author_id as author_id, m.real_name as real_name
		FROM {db_prefix}tp_dlmanager AS d
		LEFT JOIN {db_prefix}members as m ON d.author_id = m.id_member
		' . $visibility . '
		ORDER BY d.created DESC LIMIT {int:limit} OFFSET {int:start}',
		$params + ['limit' => $max_results, 'start' => $start]
	);
	// create pagelinks
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			TPUtil::shortenString($row['body'], 400);

			// Render BBC first so highlighting cannot corrupt BBC links. The title and plain-text body
			// are escaped before adding the only HTML we generate: the highlight marks.
			$body = strip_tags((string) $row['body']);
			$body = $context['TPortal']['dl_wysiwyg'] == 'bbc'
				? parse_bbc($body)
				: htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
			$row['name'] = TPdlHighlightSearchHtml(htmlspecialchars((string) $row['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false), $what);
			$row['body'] = TPdlHighlightSearchHtml($body, $what);

			$context['TPortal']['dlsearchresults'][] = [
				'id' => $row['id'],
				'type' => $row['type'],
				'date' => $row['created'],
				'downloads' => $row['downloads'],
				'name' => $row['name'],
				'body' => $row['body'],
				'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
			];
		}
		$smcFunc['db_free_result']($request);
	}
	$context['TPortal']['dl_search_edit_url'] = $scripturl . '?action=tportal;sa=download;dl=search;params=' . $encoded;
	TPadd_linktree($context['TPortal']['dl_search_edit_url'], $txt['tp-dlsearch']);

	$context['page_index'] = constructPageIndex($scripturl . '?action=tportal;sa=download;dl=results;params=' . $encoded, $start, $total, $max_results, false);
}

function TPdlsearch()
{
	global $txt, $scripturl, $context;

	isAllowedTo('tp_can_search');
	$context['TPortal']['dl_search_params'] = TPDownloadSearchParams() ?? ['search' => '', 'title' => true, 'body' => true];
	TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=search', $txt['tp-dlsearch']);
}

// show some stats
function TPdlStatsOptions()
{
	return ['downloads', 'views', 'category_downloads', 'category_views', 'size', 'recent', 'rating'];
}

function TPdlSelectedStats()
{
	global $context;

	$stored = $context['TPortal']['dl_stats_sections'] ?? 'downloads,views,category_downloads,size';
	return array_intersect(TPdlStatsOptions(), explode(',', $stored));
}

function TPdlstats()
{
	global $scripturl, $smcFunc, $context;

	$sections = TPdlSelectedStats();
	$context['TPortal']['dl_stats_rankings'] = array_fill_keys($sections, []);
	if (!$sections) {
		return;
	}

	$request = $smcFunc['db_query']('', '
		SELECT id, name, access
		FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type}', ['type' => 'dlcat']);
	$categories = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		if ((int) $row['id'] > 0 && get_perm($row['access'], 'tp_dlmanager')) {
			$categories[$row['id']] = [
				'id' => (int) $row['id'],
				'name' => $row['name'],
				'href' => $scripturl . '?action=tportal;sa=download;dl=cat' . $row['id'],
				'category_downloads' => 0,
				'category_views' => 0,
			];
		}
	}
	$smcFunc['db_free_result']($request);
	if (!$categories) {
		return;
	}

	$request = $smcFunc['db_query']('', '
		SELECT id, name, category, downloads, views, filesize, created, rating
		FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type}
			AND subitem = 0
			AND category IN ({array_int:categories})',
		['type' => 'dlitem', 'categories' => array_keys($categories)]
	);
	$files = [];
	$showRating = in_array('rating', $sections, true);
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$categories[$row['category']]['category_downloads'] += (int) $row['downloads'];
		$categories[$row['category']]['category_views'] += (int) $row['views'];

		$votes = $showRating ? array_filter(explode(',', (string) $row['rating']), 'is_numeric') : [];
		$files[] = [
			'id' => (int) $row['id'],
			'name' => $row['name'],
			'href' => $scripturl . '?action=tportal;sa=download;dl=item' . $row['id'],
			'downloads' => (int) $row['downloads'],
			'views' => (int) $row['views'],
			'size' => (int) $row['filesize'],
			'recent' => (int) $row['created'],
			'rating' => $votes ? array_sum($votes) / count($votes) : 0,
		];
	}
	$smcFunc['db_free_result']($request);

	foreach ($sections as $section) {
		$rows = in_array($section, ['category_downloads', 'category_views'], true) ? $categories : $files;
		if ($section === 'rating') {
			$rows = array_filter($rows, static function ($row) {
				return $row['rating'] > 0;
			});
		}
		usort($rows, static function ($a, $b) use ($section) {
			return ($b[$section] <=> $a[$section]) ?: ($b['id'] <=> $a['id']);
		});
		$context['TPortal']['dl_stats_rankings'][$section] = array_slice($rows, 0, 10);
	}
}

// download a file
function TPdownloadme()
{
	global $smcFunc, $context, $boarddir, $txt;

	$item = $context['TPortal']['dlitem'];
	$show = false;
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT * FROM {db_prefix}tp_dlmanager
		WHERE id = {int:item} LIMIT 1',
		['item' => $item]
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		$row = $smcFunc['db_fetch_assoc']($request);
		$myfilename = $row['name'];
		$newname = TPDlgetname($row['file']);
		$real_filename = $row['file'];
		if ($row['subitem'] > 0) {
			$parent = $row['subitem'];
			$req3 = $smcFunc['db_query'](
				'',
				'
				SELECT category FROM {db_prefix}tp_dlmanager
				WHERE id = {int:parent} LIMIT 1',
				['parent' => $parent]
			);
			$what = $smcFunc['db_fetch_assoc']($req3);
			$cat = $what['category'];
			$request2 = $smcFunc['db_query'](
				'',
				'
				SELECT * FROM {db_prefix}tp_dlmanager
				WHERE id = {int:cat}',
				['cat' => $cat]
			);
			if ($smcFunc['db_num_rows']($request2) > 0) {
				$row2 = $smcFunc['db_fetch_assoc']($request2);
				$show = get_perm($row2['access'], 'tp_dlmanager');
				$smcFunc['db_free_result']($request2);
			}
		}
		else {
			$cat = $row['category'];
			$request2 = $smcFunc['db_query'](
				'',
				'
				SELECT * FROM {db_prefix}tp_dlmanager
				WHERE id = {int:cat}',
				['cat' => $cat]
			);
			if ($smcFunc['db_num_rows']($request2) > 0) {
				$row2 = $smcFunc['db_fetch_assoc']($request2);
				$show = get_perm($row2['access'], 'tp_dlmanager');
				$smcFunc['db_free_result']($request2);
			}
		}

		$filename = TPdlHttpUrl($real_filename);
		$external = $filename !== null;
		if (!$external) {
			$filename = TPdlLocalFile($context['TPortal']['download_upload_path'], $real_filename);
		}
		$smcFunc['db_free_result']($request);
		if ($filename === null) {
			redirectexit('action=tportal;sa=download;dl');
		}
	}
	else {
		redirectexit('action=tportal;sa=download;dl');
	}

	// can we actually download?
	if ($show == 1 || allowedTo('tp_dlmanager')) {
		ob_end_clean();

		if ($external == true) {
			TPdlCountDownload((int) $item);
			header('Location: ' . $filename);
		}
		else {
			//does it still exist?
			if (file_exists($filename)) {
				$stream = @fopen($filename, 'rb');
				if ($stream === false) {
					redirectexit('action=tportal;sa=download;dl');
				}

				$stat = fstat($stream);
				if ($stat === false) {
					fclose($stream);
					redirectexit('action=tportal;sa=download;dl');
				}
				$fileSize = (int) $stat['size'];

				// Serve the original bytes without output compression or stray buffered output.
				while (ob_get_level() > 0 && @ob_end_clean()) {
				}
				@ini_set('zlib.output_compression', 'Off');
				header_remove('Content-Encoding');

				// If it hasn't been modified since the last time this attachement was retrieved, there's no need to display it again.
				if (!empty($_SERVER['HTTP_IF_MODIFIED_SINCE'])) {
					list($modified_since) = explode(';', $_SERVER['HTTP_IF_MODIFIED_SINCE']);
					if (strtotime($modified_since) >= filemtime($filename)) {
						fclose($stream);
						// Answer the question - no, it hasn't been modified ;).
						header('HTTP/1.1 304 Not Modified');
						exit;
					}
				}

				// The file is readable and does not require a 304 response.
				TPdlCountDownload((int) $item);

				// Send the attachment headers.
				header('Pragma: no-cache');
				header('Cache-Control: max-age=' . 10 . ', private');
				header('Cache-Control: no-store, no-cache, must-revalidate');
				header('Cache-Control: post-check=0, pre-check=0', false);
				if (!$context['browser']['is_gecko']) {
					header('Content-Transfer-Encoding: binary');
				}
				header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 525600 * 60) . ' GMT');
				header('Last-Modified: ' . gmdate('D, d M Y H:i:s', filemtime($filename)) . ' GMT');
				header('Set-Cookie:');
				header('Connection: close');
				header('Content-Disposition: attachment; filename="' . $newname . '"');
				header('Content-Type: application/octet-stream');

				if ($fileSize > 0) {
					$size = @getimagesize($filename);
					if (!empty($size) && $size[2] > 0 && $size[2] < 4) {
						header('Content-Type: image/' . ($size[2] != 1 ? ($size[2] != 2 ? 'png' : 'jpeg') : 'gif'));
					}
				}

				header('Content-Length: ' . $fileSize);

				@set_time_limit(0);

				// Stream every file in binary mode. Never change its line endings.
				$remaining = $fileSize;
				while ($remaining > 0 && !feof($stream) && !connection_aborted()) {
					$data = fread($stream, min(65536, $remaining));
					if ($data === false || $data === '') {
						break;
					}
					$remaining -= strlen($data);
					echo $data;
					flush();
				}
				fclose($stream);
			}
			else {
				$error = '<div class="errorbox">' . $txt['tp-dlfileerror'] . '.</div><br>' . $txt['tp-dlerrorfile'] . ': <span class="tp-strong">' . $real_filename . '</span>';
				fatal_error($error, false);
			}
		}
		obExit(false);
	}
	else {
		redirectexit('action=tportal;sa=download;dl');
	}
}

function TPdlItemSource($file)
{
	if ($file === '' || $file === '- empty item -') {
		return 'empty';
	}
	return TPdlHttpUrl($file) !== null ? 'url' : 'file';
}

function TPdlPrepareAdminSource($source, array $item, $filename, $url, $uploadError, $directory)
{
	if ($source === 'empty') {
		return ['file' => '- empty item -', 'filesize' => 0];
	}
	if ($source === 'url') {
		$url = is_string($url) ? TPdlHttpUrl(trim($url)) : null;
		return $url === null ? ['error' => 'tp-dl-upload-invalid-url'] : ['file' => $url, 'filesize' => 0];
	}
	if ($source !== 'file') {
		return ['error' => 'tp-dl-upload-source-required'];
	}
	if ($uploadError !== UPLOAD_ERR_NO_FILE) {
		// TPsecureDownloadUpload validates and stores the replacement in the save handler.
		return ['file' => null, 'filesize' => 0];
	}

	if (!is_string($filename) || TPdlItemSource($filename) !== 'file') {
		return ['error' => 'tp-dl-edit-file-required'];
	}
	$path = TPdlLocalFile($directory, $filename);
	if ($path === null) {
		if ($filename === $item['file']) {
			// Keep older entries editable even when their stored file is unavailable.
			return ['file' => $filename, 'filesize' => (int) $item['filesize']];
		}
		return ['error' => 'tp-dlfileerror'];
	}

	return ['file' => $filename, 'filesize' => (int) filesize($path)];
}

function TPdlRemoveScreenshotFiles($directory, $filename)
{
	global $txt;

	// Only remove files managed by the download screenshot uploader.
	$extensions = array_merge(...array_values(\TinyPortal\Upload::IMAGE_EXTENSIONS));
	if ($filename === '' || strpbrk($filename, '/\\:') !== false
		|| !in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), $extensions, true)) {
		return;
	}

	foreach (['', 'thumb/', 'listing/'] as $prefix) {
		$path = TPdlLocalFile($directory, $prefix . $filename);
		if ($path !== null && !@unlink($path) && is_file($path)) {
			log_error(sprintf($txt['tp-dl-screenshot-cleanup-failed'], $prefix . $filename));
		}
	}
}

function TPdlReplaceScreenshot($id)
{
	global $context, $smcFunc, $txt;

	$request = $smcFunc['db_query']('', '
		SELECT screenshot
		FROM {db_prefix}tp_dlmanager
		WHERE id = {int:item} AND type = {string:type}
		LIMIT 1',
		['item' => $id, 'type' => 'dlitem']
	);
	$item = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);
	if (!$item) {
		fatal_error($txt['tp-dl-screenshot-replace-failed'], false);
	}

	$previous = (string) $item['screenshot'];
	$directory = $context['TPortal']['image_upload_path'] . 'dlmanager';
	$size = $context['TPortal']['dl_screenshotsize'];
	$filename = TPuploadpicture('tp_dluploadpic_edit', '1800', $directory, true, false);
	tp_createthumb($directory . '/' . $filename, $size[0], $size[1], $directory . '/thumb/' . $filename);
	tp_createthumb($directory . '/' . $filename, $size[2], $size[3], $directory . '/listing/' . $filename);

	// A concurrent edit can change the stored screenshot while the upload is processed.
	$result = $smcFunc['db_query']('', '
		UPDATE {db_prefix}tp_dlmanager
		SET screenshot = {string:screenshot}
		WHERE id = {int:item} AND type = {string:type} AND screenshot = {string:previous}',
		['screenshot' => $filename, 'item' => $id, 'type' => 'dlitem', 'previous' => $previous]
	);
	if ($result === false || $smcFunc['db_affected_rows']() !== 1) {
		TPdlRemoveScreenshotFiles($directory, $filename);
		fatal_error($txt['tp-dl-screenshot-replace-failed'], false);
	}

	if ($previous !== $filename) {
		TPdlCleanupUnreferencedScreenshot($previous);
	}
}

// Remove related rows and detach additional files when downloads are deleted.
function TPdlDeleteItemRecords(array $ids): bool
{
	global $smcFunc;

	if (!$ids) {
		return true;
	}

	$params = ['ids' => $ids, 'type' => 'dlitem', 'submission' => 'dl_not_approved'];

	return $smcFunc['db_query']('', '
			UPDATE {db_prefix}tp_dlmanager SET subitem = 0
			WHERE subitem IN ({array_int:ids}) AND type = {string:type}', $params) !== false
		&& $smcFunc['db_query']('', '
			DELETE FROM {db_prefix}tp_dldata
			WHERE item IN ({array_int:ids})', $params) !== false
		&& $smcFunc['db_query']('', '
			DELETE FROM {db_prefix}tp_variables
			WHERE type = {string:submission} AND value5 IN ({array_int:ids})', $params) !== false;
}

function TPdlCleanupUnreferencedScreenshot($filename)
{
	global $context, $smcFunc;

	if ($filename === '' || strpbrk($filename, '/\\:') !== false) {
		return;
	}

	$references = [$filename];
	$url = TPdlScreenshotUrl($filename);
	if ($url !== '') {
		$references[] = $url;
	}
	$request = $smcFunc['db_query']('', '
		SELECT id
		FROM {db_prefix}tp_dlmanager
		WHERE screenshot IN ({array_string:references})
		LIMIT 1',
		['references' => $references, 'db_error_skip' => true]
	);
	if ($request !== false) {
		$shared = $smcFunc['db_num_rows']($request) > 0;
		$smcFunc['db_free_result']($request);
		if (!$shared) {
			TPdlRemoveScreenshotFiles($context['TPortal']['image_upload_path'] . 'dlmanager', $filename);
		}
	}
}

function TPdlDeleteItem(int $id): ?int
{
	global $context, $smcFunc, $txt;

	isAllowedTo('tp_dlmanager');
	if ($id < 1) {
		return null;
	}

	$request = $smcFunc['db_query']('', '
		SELECT category, file, screenshot
		FROM {db_prefix}tp_dlmanager
		WHERE id = {int:item} AND type = {string:type}',
		['item' => $id, 'type' => 'dlitem']
	);
	$item = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);
	if (!$item) {
		return null;
	}

	// Delete exactly the record whose files we are about to clean up, and roll back on a database failure.
	$screenshot = (string) $item['screenshot'];
	$filename = (string) $item['file'];
	$deleted = tp_run_in_transaction(static function () use ($smcFunc, $id, $item, $screenshot, $filename) {
		$result = $smcFunc['db_query']('', '
			DELETE FROM {db_prefix}tp_dlmanager
			WHERE id = {int:item} AND type = {string:type} AND category = {int:category}
				AND COALESCE(screenshot, {string:empty}) = {string:screenshot}
				AND COALESCE(file, {string:empty}) = {string:file}',
			['item' => $id, 'type' => 'dlitem', 'category' => (int) $item['category'],
				'screenshot' => $screenshot, 'file' => $filename, 'empty' => '']
		);
		return $result !== false && $smcFunc['db_affected_rows']() === 1 && TPdlDeleteItemRecords([$id]);
	});
	if (!$deleted) {
		fatal_error($txt['tp-dl-delete-failed'], false);
	}

	TPdlCleanupUnreferencedScreenshot($screenshot);

	// Another download can use the same file. Do not delete it if references remain.
	$request = $smcFunc['db_query']('', '
		SELECT id FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type} AND file = {string:file} LIMIT 1',
		['type' => 'dlitem', 'file' => $filename]
	);
	if ($request !== false) {
		$shared = $smcFunc['db_num_rows']($request) > 0;
		$smcFunc['db_free_result']($request);
		$file = $shared ? null : TPdlLocalFile($context['TPortal']['download_upload_path'], $filename);
		if ($file !== null && !unlink($file)) {
			fatal_error($txt['tp-dlfilenotdel'] . ' (' . $filename . ')');
		}
	}

	return (int) $item['category'];
}

// DLmanager admin page
function tp_prepare_download_admin_sort(string $route): array
{
	global $context, $scripturl, $txt;

	$columns = ['id', 'name', 'views', 'downloads', 'file', 'filesize', 'created', 'author_id'];
	$requested = $_GET['dlsort'] ?? '';
	$sort = in_array($requested, $columns, true) ? $requested : 'id';
	$ascending = isset($_GET['asc']);
	$context['TPortal']['dlsort'] = $sort;
	$context['TPortal']['dlsort_way'] = $ascending ? 'asc' : 'desc';

	$urls = [];
	foreach ($columns as $column) {
		$nextDirection = $sort === $column && !$ascending ? 'asc' : 'desc';
		$urls[$column] = $scripturl . '?action=tportal;sa=download;dl=' . $route . ';dlsort=' . $column . ';' . $nextDirection;
	}
	$context['TPortal']['dl_admin_sort_urls'] = $urls;
	$links = [];
	foreach (['id', 'name', 'downloads', 'created', 'author_id'] as $column) {
		$links[] = ['url' => $urls[$column], 'label' => $txt['tp-' . ($column === 'author_id' ? 'author' : $column)], 'active' => $sort === $column];
	}
	$context['TPortal']['sortlinks'] = ['label' => $txt['tp-sortby'], 'ascending' => $ascending, 'links' => $links];

	return [$sort, $context['TPortal']['dlsort_way']];
}

function TPortalDLAdmin()
{
	global $txt, $scripturl, $boarddir, $boardurl, $smcFunc, $context, $settings, $sourcedir;

	// check permissions
	isAllowedTo('tp_dlmanager');

	if (loadLanguage('TPortalAdmin') == false) {
		loadLanguage('TPortalAdmin', 'english');
	}
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		checkSession('post');
	}
	// The editor's file picker submits without a Save button value.
	$adminImage = $_FILES['qup_tp_dladmintext'] ?? null;
	if ($adminImage !== null && $adminImage['error'] !== UPLOAD_ERR_NO_FILE) {
		$uploadPath = $context['TPortal']['image_upload_path'];
		$imageName = TPuploadpicture('qup_tp_dladmintext', $context['TPortal']['image_max_size'], $uploadPath, true, true);
		$imageDir = rtrim($uploadPath, '/\\') . '/';
		tp_createthumb($imageDir . $imageName, 50, 50, $imageDir . 'thumbs/thumb_' . $imageName);

		$returnTo = (string) ($_POST['tp_dladmin_return'] ?? '');
		$userEditId = (int) ($_POST['dl_useredit'] ?? 0);
		if ($userEditId > 0) {
			$returnTo = 'useredit' . $userEditId;
		}
		elseif (!preg_match('/\A(?:adminsettings|adminaddcat|adminitem[0-9]+|admineditcat[0-9]+)\z/', $returnTo)) {
			$returnTo = 'admin';
		}

		redirectexit('action=tportal;sa=download;dl=' . $returnTo);
	}

	// set the linktree
	TPadd_linktree($scripturl . '?action=tpadmin', $txt['tp-admin']);
	TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=admin', 'TPdownloads');

	// add visual options to this section
	$dl_visual = explode(',', $context['TPortal']['dl_visual_options']);
	$dv = ['left', 'right', 'center', 'top', 'bottom', 'lower'];
	foreach ($dv as $v => $val) {
		if (in_array($val, $dl_visual)) {
			$context['TPortal'][$val . 'panel'] = '1';
			$context['TPortal']['dl_' . $val] = '1';
		}
		else {
			$context['TPortal'][$val . 'panel'] = '0';
		}
	}

	if (in_array('showtop', $dl_visual)) {
		$context['TPortal']['showtop'] = true;
		$context['TPortal']['dl_top'] = true;
	}
	else {
		$context['TPortal']['showtop'] = false;
	}

	if ($context['TPortal']['hidebars_admin_only'] == '1') {
		tp_hidebars();
	}
	/*if($context['TPortal']['hidebars_admin_only'] == '0') {
		tp_hidebars('left');
		tp_hidebars('right');
	}*/
	// fetch membergroups so we can quickly set permissions
	// dlmanager, dlupload, dlcreatetopic
	$context['TPortal']['perm_all_groups'] = get_grps();
	$context['TPortal']['perm_groups'] = tp_fetchpermissions(['tp_dlmanager', 'tp_dlupload', 'tp_dlcreatetopic']);
	$context['TPortal']['boards'] = tp_fetchboards();

	$context['TPortal']['all_dlitems'] = [];
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id, name	FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type}
		ORDER BY name ASC',
		['type' => 'dlitem']
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$context['TPortal']['all_dlitems'][] = [
				'id' => $row['id'],
				'name' => $row['name'],
			];
		}
		$smcFunc['db_free_result']($request);
	}

	// Prepare both rich editors on the settings page, as in the article editor.
	if ($context['TPortal']['dlsub'] === 'adminsettings') {
		$context['TPortal']['dl_introtext_editor_value'] = htmlspecialchars(
			(string) $context['TPortal']['dl_introtext'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
		);
		$context['TPortal']['dl_open_sections'] = $_SESSION['tp_dl_open_sections'] ?? [];
		$context['TPortal']['dl_stats_options'] = TPdlStatsOptions();
		$context['TPortal']['dl_stats_selected'] = TPdlSelectedStats();
		$context['TPortal']['switchable_article_editors'] = true;
		$context['TPortal']['editor_id'] = 'tp_dl_introtext';
		$bbcValue = $context['TPortal']['dl_wysiwyg'] === 'bbc' ? $context['TPortal']['dl_introtext_editor_value'] : '';
		TP_prebbcbox($context['TPortal']['editor_id'], $bbcValue);
		$context['controls']['richedit']['tp_dl_introtext']['sce_options']['autofocus'] = false;
		TPwysiwyg_setup(true);
		loadJavaScriptFile('tinyportal/TPDownloadSettings.js', ['default_theme' => true, 'defer' => true], 'tp_download_settings');
	}
	elseif ($context['TPortal']['dl_wysiwyg'] == 'bbc') {
		if ($context['TPortal']['dlsub'] == 'adminaddcat') {
			$context['TPortal']['editor_id'] = 'tp_newdladmintext';
			TP_prebbcbox($context['TPortal']['editor_id']);
		}
		else {
			$context['TPortal']['editor_id'] = 'tp_dl_introtext';
			TP_prebbcbox($context['TPortal']['editor_id'], $context['TPortal']['dl_introtext']);
		}
	}
	elseif ($context['TPortal']['dl_wysiwyg'] == 'html') {
		TPwysiwyg_setup();
	}

	// any items from the ftp screen?
	if (!empty($_POST['ftpdlsend'])) {
		// new category?
		if (!empty($_POST['assign-ftp-newcat'])) {
			$newcat = true;
			$newcatname = $_POST['assign-ftp-newcat'];
			if (isset($_POST['assign-ftp-cat']) && $_POST['assign-ftp-cat'] > 0) {
				$newcatparent = $_POST['assign-ftp-cat'];
			}
			else {
				$newcatparent = 0;
			}
			if ($newcatname == '') {
				$newcatname = '-no name-';
			}
			$icon = TPUtil::downloadIconFilename($_POST['tp_newdladmin_icon'] ?? null) ?? 'blank.gif';
		}
		else {
			$newcat = false;
			$newcatname = '';
			$newcatnow = $_POST['assign-ftp-cat'];
			$newcatparent = 0;
		}

		//check if we have a category
		if (($newcat == false) && ($newcatnow == 0)) {
			redirectexit('action=tportal;sa=download;dl=adminftp;ftpcat=nocat');
		}
		// if new category create it first.
		if ($newcat) {
			$request = $smcFunc['db_insert'](
				'INSERT',
				'{db_prefix}tp_dlmanager',
				[
					'name' => 'string',
					'description' => 'string',
					'icon' => 'string',
					'category' => 'int',
					'type' => 'string',
					'downloads' => 'int',
					'views' => 'int',
					'file' => 'string',
					'created' => 'int',
					'last_access' => 'int',
					'filesize' => 'int',
					'parent' => 'int',
					'access' => 'string',
					'link' => 'string',
					'author_id' => 'int',
					'screenshot' => 'string',
					'rating' => 'string',
					'voters' => 'string',
					'subitem' => 'int'],
				[$newcatname, '', $icon, 0, 'dlcat', 0, 0, '', 0, 0, 0, $newcatparent, '', '', $context['user']['id'], '', '', '', 0],
				['id']
			);
			$newcatnow = $smcFunc['db_insert_id']('{db_prefix}tp_dlmanager', 'id');
		}
		// now go through each file and put it into the table.
		foreach ($_POST as $what => $value) {
			if (substr($what, 0, 19) == 'assign-ftp-checkbox') {
				$fsize = TPdlServerFileSize($context['TPortal']['download_upload_path'], $value);
				if ($fsize === false) {
					continue;
				}
				$name = $value;
				$icon = TPUtil::downloadIconFilename($_POST['tp_newdladmin_icon'] ?? null) ?? 'blank.gif';
				$now = time();
				$smcFunc['db_insert'](
					'INSERT',
					'{db_prefix}tp_dlmanager',
					[
						'name' => 'string',
						'description' => 'string',
						'icon' => 'string',
						'category' => 'int',
						'type' => 'string',
						'downloads' => 'int',
						'views' => 'int',
						'file' => 'string',
						'created' => 'int',
						'last_access' => 'int',
						'filesize' => 'int',
						'parent' => 'int',
						'access' => 'string',
						'link' => 'string',
						'author_id' => 'int',
						'screenshot' => 'string',
						'rating' => 'string',
						'voters' => 'string',
						'subitem' => 'int'],
					[$name, '', $icon, $newcatnow, 'dlitem', 1, 1, $value, $now, $now, $fsize, 0, '', '', $context['user']['id'], '', '', '', 0],
					['id']
				);
			}
		}
		// done, set a value to make member aware of assigned category
		redirectexit('action=tportal;sa=download;dl=adminftp;ftpcat=' . $newcatnow);
	}

	// check for new category
	if (!empty($_POST['newdlsend'])) {
		// get the items
		$name = strip_tags($_POST['newdladmin_name']);
		// no html here
		if (empty($name)) {
			$name = $txt['tp-no_title'];
		}

		$link = $_POST['newdladmin_link'];
		$text = $_POST['tp_newdladmintext'] ?? $_POST['newtp_dladmintext'] ?? '';
		$parent = $_POST['newdladmin_parent'];
		$icon = TPUtil::downloadIconFilename($_POST['newdladmin_icon'] ?? null) ?? 'blank.gif';
		// special case, the access
		$dlgrp = [];
		foreach ($_POST as $what => $value) {
			if (substr($what, 0, 16) == 'newdladmin_group') {
				$vv = substr($what, 16);
				if ($vv != '-2') {
					$dlgrp[] = $vv;
				}
			}
		}
		$access = implode(',', $dlgrp);
		$request = $smcFunc['db_query']('', '
			SELECT MAX(downloads) AS max_position
			FROM {db_prefix}tp_dlmanager
			WHERE type = {string:type} AND parent = {int:parent}',
			['type' => 'dlcat', 'parent' => $parent]
		);
		$row = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		$position = (int) ($row['max_position'] ?? 0) + 1;

		// insert the category
		$request = $smcFunc['db_insert'](
			'INSERT',
			'{db_prefix}tp_dlmanager',
			[
				'name' => 'string',
				'description' => 'string',
				'icon' => 'string',
				'category' => 'int',
				'type' => 'string',
				'downloads' => 'int',
				'views' => 'int',
				'file' => 'string',
				'created' => 'int',
				'last_access' => 'int',
				'filesize' => 'int',
				'parent' => 'int',
				'access' => 'string',
				'link' => 'string',
				'author_id' => 'int',
				'screenshot' => 'string',
				'rating' => 'string',
				'voters' => 'string',
				'subitem' => 'int'],
			[$name, $text, $icon, 0, 'dlcat', $position, 0, '', 0, 0, 0, $parent, $access, $link, $context['user']['id'], '', '', '', 0],
			['id']
		);
		$newcat = $smcFunc['db_insert_id']('{db_prefix}tp_dlmanager', 'id');
		redirectexit('action=tportal;sa=download;dl=admineditcat' . $newcat);
	}

	// check for access value
	if (!empty($_POST['dlsend'])) {
		$sourceChange = null;
		if (isset($_POST['tp_dl_source'])) {
			$id = filter_var($_POST['tp_dluploadfile_editID'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			if ($id === false) {
				fatal_error($txt['tp-dlfileerror'], false);
			}
			$request = $smcFunc['db_query']('', '
				SELECT file, filesize
				FROM {db_prefix}tp_dlmanager
				WHERE id = {int:item} AND type = {string:type}
				LIMIT 1',
				['item' => $id, 'type' => 'dlitem']
			);
			$item = $smcFunc['db_fetch_assoc']($request);
			$smcFunc['db_free_result']($request);
			if (!$item) {
				fatal_error($txt['tp-dlfileerror'], false);
			}
			$sourceChange = TPdlPrepareAdminSource(
				$_POST['tp_dl_source'], $item, $_POST['dladmin_file' . $id] ?? '',
				$_POST['tp_dl_edit_url'] ?? '', $_FILES['tp_dluploadfile_edit']['error'] ?? UPLOAD_ERR_NO_FILE,
				$context['TPortal']['download_upload_path']
			);
			if (isset($sourceChange['error'])) {
				fatal_error($txt[$sourceChange['error']], false);
			}
			$sourceChange['id'] = $id;
		}

		$admgrp = [];
		$groupset = false;
		$dlgrp = [];
		$dlset = false;
		$visual = [];
		$creategrp = [];
		$dlmanager_grp = [];
		$dlupload_grp = [];
		$dlcreatetopic_grp = [];

		// our settings array to send to updateTPSettings();
		$changeArray = [];

		foreach ($_POST as $what => $value) {
			if (substr($what, 0, 13) == 'dladmin_group') {
				$val = substr($what, 13);
				if ($val != '-2') {
					$admgrp[] = $val;
				}
				$groupset = true;
				$id = $value;
			}
			elseif (substr($what, 0, 8) == 'tp_group') {
				if ($value != '-2') {
					$dlgrp[] = $value;
				}
				$dlset = true;
			}
			elseif (substr($what, 0, 20) == 'tp_dl_visual_options') {
				if ($value != 'not') {
					$visual[] = $value;
				}
			}
			elseif (substr($what, 0, 11) == 'tp_dlboards') {
				$creategrp[] = $value;
			}
		}
		if ($groupset) {
			$dlaccess = implode(',', $admgrp);
			$smcFunc['db_query'](
				'',
				'
				UPDATE {db_prefix}tp_dlmanager
				SET access = {string:access}
				WHERE id = {int:item}',
				['access' => $dlaccess, 'item' => $id]
			);
		}

		$go = 0;
		if (!empty($_POST['dlsettings'])) {
			$changeArray['dl_createtopic_boards'] = implode(',', $creategrp);
			$changeArray['dl_visual_options'] = implode(',', $visual);
			if (isset($_POST['tp_dl_stats_settings'])) {
				$selected = $_POST['tp_dl_stats_sections'] ?? [];
				$selected = is_array($selected) ? array_filter($selected, 'is_string') : [];
				updateTPSettings(['dl_stats_sections' => implode(',', array_intersect(TPdlStatsOptions(), $selected))], true);
			}

			// Add boolean download settings here, keyed by their stored setting name.
			// An unchecked field is omitted from POST and saved as 0.
			$checkboxes = [
				'dl_usescreenshot' => 'tp_dl_usescreenshot',
				'dl_createtopic' => 'tp_dl_createtopic',
				'dl_showfeatured' => 'tp_dl_showfeatured',
				'dl_showlatest' => 'tp_dl_showrecent',
				'dl_showstats' => 'tp_dl_showstats',
				'dl_showcategorytext' => 'tp_dl_showcategorytext',
				'dl_approve' => 'tp_dl_approveonly',
			];
			foreach ($checkboxes as $setting => $field) {
				$changeArray[$setting] = TPUtil::checkboxChecked($field) ? 1 : 0;
			}
			$go = 1;
		}

		if ($dlset) {
			$changeArray['dl_approve_groups'] = implode(',', $dlgrp);
		}

		$uploaded = ($_FILES['tp_dluploadpic_edit']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
		if ($uploaded) {
			$id = filter_var($_POST['tp_dluploadpic_editID'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			if ($id === false) {
				fatal_error($txt['tp-dl-screenshot-replace-failed'], false);
			}
			TPdlReplaceScreenshot($id);
		}

		if (isset($_POST['tp_dluploadpic_link']) && !$uploaded) {
			$link = $_POST['tp_dluploadpic_link'];
			$screenshot = $link === '' ? '' : TPdlHttpUrl($link);
			// An existing local screenshot is posted as a filename.
			if ($screenshot !== null) {
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET screenshot = {string:ss}
					WHERE id = {int:item}',
					['ss' => $screenshot, 'item' => $_POST['tp_dluploadpic_editID']]
				);
			}
		}

		if ($sourceChange !== null) {
			if ($sourceChange['file'] === null) {
				$sourceChange['file'] = TPsecureDownloadUpload('tp_dluploadfile_edit', $context['TPortal']['download_upload_path'],
					$context['TPortal']['dl_max_upload_size'], $context['TPortal']['dl_allowed_types']);
				$sourceChange['filesize'] = (int) $_FILES['tp_dluploadfile_edit']['size'];
			}
			$smcFunc['db_query']('', '
				UPDATE {db_prefix}tp_dlmanager
				SET file = {string:file}, filesize = {int:filesize}
				WHERE id = {int:id} AND type = {string:type}',
				$sourceChange + ['type' => 'dlitem']
			);
			$new_upload = true;
			$myid = $sourceChange['id'];
			$go = 2;
		}
		elseif (!empty($_FILES['tp_dluploadfile_edit']['tmp_name']) && is_uploaded_file($_FILES['tp_dluploadfile_edit']['tmp_name'])) {
			$sid = $_POST['tp_dluploadfile_editID'];
			// check the size
			$dlfilesize = filesize($_FILES['tp_dluploadfile_edit']['tmp_name']);
			if ($dlfilesize > (1024 * $context['TPortal']['dl_max_upload_size'])) {
				unlink($_FILES['tp_dluploadfile_edit']['tmp_name']);
				$error = sprintf($txt['tp-dlmaxerror'], $context['TPortal']['dl_max_upload_size'], trim($txt['tp-kb'])) . '<br /><br />' . $txt['tp-dlerrorfile'] . ': ' . ceil($dlfilesize / 1024) . $txt['tp-kb'];
				fatal_error($error, false);
			}

			$sname = TPsecureDownloadUpload('tp_dluploadfile_edit', $context['TPortal']['download_upload_path'], $context['TPortal']['dl_max_upload_size'], $context['TPortal']['dl_allowed_types']);
			$success2 = true;
			$smcFunc['db_query'](
				'',
				'
				UPDATE {db_prefix}tp_dlmanager
				SET file = {string:file}
				WHERE id = {int:item}',
				['file' => $sname, 'item' => $sid]
			);
			$new_upload = true;
			// update filesize as well
			$value = filesize($context['TPortal']['download_upload_path'] . $sname);
			if (!is_numeric($value)) {
				$value = 0;
			}
			$smcFunc['db_query'](
				'',
				'
				UPDATE {db_prefix}tp_dlmanager
				SET filesize = {int:size}
				WHERE id = {int:item}',
				['size' => $value, 'item' => $sid]
			);
			$myid = $sid;
			$go = 2;
		}

		// get all values from forms
		foreach ($_POST as $what => $value) {
			if (substr($what, 0, 12) == 'dladmin_name') {
				$id = substr($what, 12);
				// no html here
				$value = strip_tags($value);
				if (empty($value)) {
					$value = '-no title-';
				}
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET name = {string:name}
					WHERE id = {int:item}',
					['name' => $value, 'item' => $id]
				);
			}
			elseif (substr($what, 0, 12) === 'dladmin_icon') {
				$id = substr($what, 12);
				$val = TPUtil::downloadIconFilename($value);
				if ($val !== null) {
					$smcFunc['db_query'](
						'',
						'
						UPDATE {db_prefix}tp_dlmanager
						SET icon = {string:icon}
						WHERE id = {int:item}',
						['icon' => $val, 'item' => $id]
					);
				}
			}
			elseif (is_string($value) && preg_match('/\Atp_dladmintext([0-9]+)\z/', $what, $descriptionField)) {
				$id = (int) $descriptionField[1];
				if (isset($_POST[$what . '_choice'], $_POST[$what . '_pure']) && $_POST[$what . '_choice'] != 1
					&& is_string($_POST[$what . '_pure'])) {
					$value = $_POST[$what . '_pure'];
				}
				elseif (!empty($_POST[$what . '_mode'])) {
					require_once $sourcedir . '/Subs-Editor.php';
					$value = un_htmlspecialchars(html_to_bbc($value));
				}

				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET description = {string:desc}
					WHERE id = {int:item}',
					['desc' => $value, 'item' => $id]
				);
			}
			elseif (substr($what, 0, 14) == 'dladmin_delete' && $value === 'ON') {
				$id = (int) substr($what, 14);
				$category = TPdlDeleteItem($id);
				if ($category === null) {
					redirectexit('action=tportal;sa=download;dl=admin');
				}
				redirectexit('action=tportal;sa=download;dl=admincat' . abs($category));
			}
			elseif (preg_match('/\A(?:dladmin|dl_admin)_approve-?([0-9]+)\z/', $what, $approve) && $value === 'ON') {
				$id = (int) $approve[1];
				if ($id < 1) {
					continue;
				}
				// Only approve a pending download, never a category or other row.
				$result = $smcFunc['db_query']('', '
					UPDATE {db_prefix}tp_dlmanager
					SET category = 0 - category
					WHERE id = {int:item} AND type = {string:type} AND category < 0',
					['item' => $id, 'type' => 'dlitem']
				);
				if ($result !== false && $smcFunc['db_affected_rows']() === 1) {
					$smcFunc['db_query']('', '
						DELETE FROM {db_prefix}tp_variables
						WHERE type = {string:type} AND value5 = {int:val5}',
						['type' => 'dl_not_approved', 'val5' => $id]
					);
				}
			}
			elseif (substr($what, 0, 16) == 'dladmin_category') {
				$id = substr($what, 16);
				// Keep pending downloads pending when saving their category.
				if ($value > 0) {
					$smcFunc['db_query'](
						'',
						'
						UPDATE {db_prefix}tp_dlmanager
						SET category = CASE WHEN category < 0 THEN 0 - {int:cat} ELSE {int:cat} END
						WHERE id = {int:item}',
						['cat' => $value, 'item' => $id]
					);
				}
			}
			elseif (substr($what, 0, 14) == 'dladmin_parent') {
				$id = (int) substr($what, 14);
				if (!is_string($value) || !ctype_digit($value)) {
					continue;
				}
				$parent = (int) $value;
				$categories = TPdlCategoryTree();
				// Never attach a category to itself, a descendant, a missing parent or an existing cycle.
				$parents = TPdlCategoryParents($parent, $categories);
				if (!isset($categories[$id]) || ($parent > 0 && (!isset($categories[$parent])
					|| !$parents || $parents[0]['parent'] !== 0
					|| in_array($id, array_column($parents, 'id'), true)))) {
					continue;
				}
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET parent = {int:parent}
					WHERE id = {int:item} AND type = {string:type}',
					['parent' => $parent, 'item' => $id, 'type' => 'dlcat']
				);
			}
			elseif (substr($what, 0, 15) == 'dladmin_subitem') {
				$id = substr($what, 15);
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET subitem = {int:sub}
					WHERE id = {int:item}',
					['sub' => $value, 'item' => $id]
				);
			}
			elseif (substr($what, 0, 11) == 'tp_dlcatpos') {
				$id = substr($what, 11);
				if (!empty($_POST['admineditcatval'])) {
					$myid = $_POST['admineditcatval'];
					$go = 4;
				}

				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET downloads = {int:down}
					WHERE id = {int:item}',
					['down' => $value, 'item' => $id]
				);
			}
			elseif (substr($what, 0, 18) == 'dladmin_screenshot') {
				$id = substr($what, 18);
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET screenshot = {string:ss}
					WHERE id = {int:item}',
					['ss' => $value, 'item' => $id]
				);
			}
			elseif (substr($what, 0, 12) == 'dladmin_link') {
				$id = substr($what, 12);
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET link = {string:link}
					WHERE id = {int:item}',
					['link' => $value, 'item' => $id]
				);
			}
			elseif (substr($what, 0, 12) == 'dladmin_file' && !isset($new_upload)) {
				$id = substr($what, 12);
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET file = {string:file}
					WHERE id = {int:item}',
					['file' => $value, 'item' => $id]
				);
				$myid = $id;
				$go = 2;
			}
			elseif (substr($what, 0, 12) == 'dladmin_size' && !isset($new_upload)) {
				$id = substr($what, 12);
				// check the actual size
				$name = $_POST['dladmin_file' . $id];
				$value = filesize($context['TPortal']['download_upload_path'] . $name);
				if (!is_numeric($value)) {
					$value = 0;
				}
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_dlmanager
					SET filesize = {int:size}
					WHERE id = {int:item}',
					['size' => $value, 'item' => $id]
				);
			}
			// from settings in DLmanager
			elseif ($what == 'tp_dl_allowed_types') {
				$changeArray['dl_allowed_types'] = $value;
				$go = 1;
			}
			elseif (substr($what, 0, 20) == 'tp_dl_screenshotsize') {
				// which one
				$who = substr($what, 20);
				// do we already have the results?
				static $all = null;
				if ($all == null) {
					$result = $smcFunc['db_query'](
						'',
						'
						SELECT value FROM {db_prefix}tp_settings
						WHERE name = {string:name} LIMIT 1',
						['name' => 'dl_screenshotsizes']
					);
					$row = $smcFunc['db_fetch_assoc']($result);
					$smcFunc['db_free_result']($result);
					$all = explode(',', $row['value']);
				}
				$all[$who] = $value;
				$changeArray['dl_screenshotsizes'] = implode(',', $all);
				$go = 1;
			}
			elseif ($what == 'tp_dl_wysiwyg' && in_array($value, ['', 'html', 'bbc'], true)) {
				$changeArray['dl_wysiwyg'] = $value;
				$go = 1;
			}
			elseif ($what == 'tp_dl_limit_length') {
				$changeArray['dl_limit_length'] = $value;
				$go = 1;
			}
			elseif ($what == 'tp_dl_featured') {
				$changeArray['dl_featured'] = $value;
				$go = 1;
			}
			elseif ($what == 'tp_dl_introtext' && is_string($value)) {
				$changeArray['dl_introtext'] = trim($value);
				$go = 1;
			}
			elseif ($what == 'tp_dluploadsize') {
				$changeArray['dl_max_upload_size'] = $value;
				$go = 1;
			}
			elseif ($what == 'tp_dlallowupload') {
				$changeArray['dl_allow_upload'] = $value;
				$go = 1;
			}
			elseif ($what == 'tp_dl_fileprefix') {
				$changeArray['dl_fileprefix'] = $value;
				$go = 1;
			}
			elseif ($what == 'tp_dltheme') {
				$changeArray['dlmanager_theme'] = $value;
				$go = 1;
			}
			elseif ($what == 'tp_show_download') {
				$changeArray['show_download'] = $value;
				$go = 1;
			}
		}

		// update all the changes settings finally
		updateTPSettings($changeArray);
		if (array_key_exists('dlmanager_theme', $changeArray)) {
			cache_put_data('tpDLTheme', null, 120);
		}

		// if we came from useredit screen..
		if (isset($_POST['dl_useredit'])) {
			redirectexit('action=tportal;sa=download;dl=useredit' . $_POST['dl_useredit']);
		}

		// guess not, admin screen then
		if ($go == 1) {
			if (!empty($_POST['dlsettings']) && isset($_POST['tp_dl_open_sections']) && is_string($_POST['tp_dl_open_sections'])) {
				$_SESSION['tp_dl_open_sections'] = array_intersect(
					['appearance', 'viewing', 'stats', 'publication'],
					explode(',', $_POST['tp_dl_open_sections'])
				);
			}
			redirectexit('action=tportal;sa=download;dl=adminsettings');
		}
		elseif ($go == 2) {
			redirectexit('action=tportal;sa=download;dl=adminitem' . $myid);
		}
		elseif ($go == 3) {
			redirectexit('action=tportal;sa=download;dl=admineditcat' . $myid);
		}
		elseif ($go == 4) {
			redirectexit('action=tportal;sa=download;dl=admincat' . $myid);
		}
	}
	// ****************

	TP_dlgeticons();
	// get all themes
	$context['TPthemes'] = [];
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT value AS name, id_theme as id_theme
		FROM {db_prefix}themes
		WHERE variable = {string:var}
		AND id_member = {int:id_mem}
		ORDER BY value ASC',
		['var' => 'name', 'id_mem' => 0]
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$context['TPthemes'][] = [
				'id' => $row['id_theme'],
				'name' => $row['name']
			];
		}
		$smcFunc['db_free_result']($request);
	}

	// fetch all files from tp-downloads
	$context['TPortal']['tp-downloads'] = [];
	$count = 1;
	if ($handle = opendir($context['TPortal']['download_upload_path'])) {
		while (false !== ($file = readdir($handle))) {
			$fileSize = TPdlServerFileSize($context['TPortal']['download_upload_path'], $file);
			if ($fileSize !== false) {
				$size = (floor($fileSize / 102.4) / 10);
				$context['TPortal']['tp-downloads'][$count] = [
					'id' => $count,
					'file' => $file,
					'size' => $size,
				];
				$count++;
			}
		}
		closedir($handle);
	}
	// get all membergroups for permissions
	$context['TPortal']['dlgroups'] = get_grps(true, true);

	// fetch all categories
	$sorted = [];
	$context['TPortal']['linkcats'] = [];
	$srequest = $smcFunc['db_query'](
		'',
		'
		SELECT id, name, description, icon, access, parent
		FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type} ORDER BY downloads ASC',
		['type' => 'dlcat']
	);
	if ($smcFunc['db_num_rows']($srequest) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($srequest)) {
			// for the linktree
			$context['TPortal']['linkcats'][$row['id']] = [
				'id' => $row['id'],
				'name' => $row['name'],
				'parent' => $row['parent'],
			];

			$sorted[$row['id']] = [
				'id' => $row['id'],
				'parent' => $row['parent'],
				'name' => $row['name'],
				'text' => $row['description'],
				'icon' => TPUtil::downloadIconUrl($row['icon']),
			];
		}
		$smcFunc['db_free_result']($srequest);
	}
	// sort them
	if (count($sorted) > 1) {
		$context['TPortal']['admuploadcats'] = chain('id', 'parent', 'name', $sorted);
	}
	else {
		$context['TPortal']['admuploadcats'] = $sorted;
	}

	$context['TPortal']['dl_admcats'] = [];
	$context['TPortal']['dl_admcats2'] = [];
	$context['TPortal']['dl_admitems'] = [];
	$context['TPortal']['dl_admcount'] = [];
	$context['TPortal']['dl_admsubmitted'] = [];
	$context['TPortal']['dl_allitems'] = [];
	// count items in each category
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT file, category
		FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type}',
		['type' => 'dlitem']
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			if ($row['category'] < 0) {
				if (isset($context['TPortal']['dl_admsubmitted'][abs($row['category'])])) {
					$context['TPortal']['dl_admsubmitted'][abs($row['category'])]++;
				}
				else {
					$context['TPortal']['dl_admsubmitted'][abs($row['category'])] = 1;
				}
			}
			else {
				if (isset($context['TPortal']['dl_admcount'][$row['category']])) {
					$context['TPortal']['dl_admcount'][$row['category']]++;
				}
				else {
					$context['TPortal']['dl_admcount'][$row['category']] = 1;
				}
			}
			$context['TPortal']['dl_allitems'][] = $row['file'];
		}
		$smcFunc['db_free_result']($request);
	}

	// fetch all categories
	$admsub = substr($context['TPortal']['dlsub'], 5);
	if ($admsub == '') {
		$context['TPortal']['dl_title'] = $txt['tp-dladmin'];
		// fetch all categories with subcats
		$req = $smcFunc['db_query'](
			'',
			'
			SELECT * FROM {db_prefix}tp_dlmanager
			WHERE type = {string:type}
			ORDER BY downloads ASC',
			['type' => 'dlcat']
		);
		if ($smcFunc['db_num_rows']($req) > 0) {
			while ($brow = $smcFunc['db_fetch_assoc']($req)) {
				if (isset($context['TPortal']['dl_admcount'][$brow['id']])) {
					$items = $context['TPortal']['dl_admcount'][$brow['id']];
				}
				else {
					$items = 0;
				}

				if (isset($context['TPortal']['dl_admsubmitted'][$brow['id']])) {
					$sitems = $context['TPortal']['dl_admsubmitted'][$brow['id']];
				}
				else {
					$sitems = 0;
				}

				$context['TPortal']['admcats'][] = [
					'id' => $brow['id'],
					'name' => $brow['name'],
					'icon' => TPUtil::downloadIconUrl($brow['icon']),
					'access' => $brow['access'],
					'parent' => $brow['parent'],
					'description' => $brow['description'],
					'shortname' => $brow['link'],
					'items' => $items,
					'submitted' => $sitems,
					'total' => ($items + $sitems),
					'href' => $scripturl . '?action=tportal;sa=download;dl=admincat' . $brow['id'],
					'href2' => $scripturl . '?action=tportal;sa=download;dl=admineditcat' . $brow['id'],
					'href3' => $scripturl . '?action=tportal;sa=download;dl=admindelcat' . $brow['id'] . ';' . $context['session_var'] . '=' . $context['session_id'],
					'pos' => $brow['downloads'],
				];
			}
			$smcFunc['db_free_result']($req);
		}
	}
	elseif (substr($admsub, 0, 3) == 'cat') {
		$cat = (int) substr($admsub, 3);
		[$dlsort, $dlsort_way] = tp_prepare_download_admin_sort('admincat' . $cat);
		// get the parent first
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT parent, name, link
			FROM {db_prefix}tp_dlmanager
			WHERE type = {string:type}
			AND id = {int:item}',
			['type' => 'dlcat', 'item' => $cat]
		);
		$row = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (!$row) {
			redirectexit('action=tportal;sa=download;dl=admin');
		}
		$catparent = abs((int) $row['parent']);
		$catname = $row['name'];
		$context['TPortal']['dl_admin_category_name'] = $catname;
		$uploadCategory = $cat;
		// Fetch files in the chosen order, using the ID to break ties.
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT dl.*, dl.author_id as author_id,m.real_name as real_name
			FROM {db_prefix}tp_dlmanager AS dl
			LEFT JOIN {db_prefix}members AS m
			ON dl.author_id = m.id_member
			WHERE abs(dl.category) = {int:cat}
			AND dl.type = {string:type}
			AND dl.subitem = {int:sub}
			ORDER BY dl.{raw:column} {raw:direction}' . ($dlsort === 'id' ? '' : ', dl.id {raw:direction}'),
			['cat' => $cat, 'type' => 'dlitem', 'sub' => 0, 'column' => $dlsort, 'direction' => $dlsort_way]
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$context['TPortal']['dl_admitems'][] = [
					'id' => $row['id'],
					'name' => $row['name'],
					'icon' => TPUtil::downloadIconUrl($row['icon']),
					'category' => abs($row['category']),
					'file' => $row['file'],
					'filesize' => floor($row['filesize'] / 1024),
					'views' => $row['views'],
					'author_id' => $row['author_id'],
					'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
					'created' => timeformat($row['created']),
					'last_access' => timeformat($row['last_access']),
					'description' => $row['description'],
					'downloads' => $row['downloads'],
					'sshot' => $row['screenshot'],
					'link' => $row['link'],
					'href' => $scripturl . '?action=tportal;sa=download;dl=adminitem' . $row['id'],
					'approved' => $row['category'] < 0 ? '0' : '1',
					'approve' => $scripturl . '?action=tportal;sa=download;dl=adminapprove' . $row['id'],
				];
			}
			$smcFunc['db_free_result']($request);
		}
		// fetch all categories with subcats
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT * FROM {db_prefix}tp_dlmanager
			WHERE type = {string:type}
			ORDER BY downloads ASC, name ASC',
			['type' => 'dlcat']
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				if (isset($context['TPortal']['dl_admcount'][$row['id']])) {
					$items = $context['TPortal']['dl_admcount'][$row['id']];
				}
				else {
					$items = 0;
				}

				if (isset($context['TPortal']['dl_admsubmitted'][$row['id']])) {
					$sitems = $context['TPortal']['dl_admsubmitted'][$row['id']];
				}
				else {
					$sitems = 0;
				}

				$context['TPortal']['admcats'][] = [
					'id' => $row['id'],
					'name' => $row['name'],
					'pos' => $row['downloads'],
					'icon' => TPUtil::downloadIconUrl($row['icon']),
					'shortname' => $row['link'],
					'access' => $row['access'],
					'parent' => $row['parent'],
					'description' => $row['description'],
					'items' => $items,
					'submitted' => $sitems,
					'total' => ($items + $sitems),
					'href' => $scripturl . '?action=tportal;sa=download;dl=admincat' . $row['id'],
					'href2' => $scripturl . '?action=tportal;sa=download;dl=admineditcat' . $row['id'],
					'href3' => $scripturl . '?action=tportal;sa=download;dl=admindelcat' . $row['id'] . ';' . $context['session_var'] . '=' . $context['session_id'],
				];
			}
			$smcFunc['db_free_result']($request);
		}
		// Make the linktree without walking a cyclic or missing parent forever.
		TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=admin', $txt['tp-dladmin']);
		foreach (TPdlCategoryParents($catparent, $context['TPortal']['linkcats'], $cat) as $parent) {
			TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=admincat' . $parent['id'], $parent['name']);
		}
		// add to the linktree
		TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=admincat' . $cat, $catname);
	}
	elseif ($context['TPortal']['dlsub'] == 'adminsubmission') {
		// check any submissions if admin
		$submitted = [];
		isAllowedTo('tp_dlmanager');
		[$dlsort, $dlsort_way] = tp_prepare_download_admin_sort('adminsubmission');
		$context['TPortal']['dl_admitems'] = [];
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT dl.id, dl.name, dl.icon, dl.file, dl.created, dl.views, dl.downloads, dl.filesize, dl.author_id as author_id, m.real_name as real_name
			FROM {db_prefix}tp_dlmanager AS dl
			LEFT JOIN {db_prefix}members AS m
				ON dl.author_id = m.id_member
			WHERE dl.type = {string:type}
				AND dl.category < 0
			ORDER BY dl.{raw:column} {raw:direction}' . ($dlsort === 'id' ? '' : ', dl.id {raw:direction}'),
			['type' => 'dlitem', 'column' => $dlsort, 'direction' => $dlsort_way]
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$context['TPortal']['dl_admitems'][] = [
					'id' => $row['id'],
					'name' => $row['name'],
					'icon' => TPUtil::downloadIconUrl($row['icon']),
					'file' => $row['file'],
					'views' => $row['views'],
					'downloads' => $row['downloads'],
					'filesize' => floor($row['filesize'] / 1024),
					'href' => $scripturl . '?action=tportal;sa=download;dl=adminitem' . $row['id'],
					'author' => (!empty($row['real_name']) ? '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>' : $txt['tp-guest']),
					'date' => timeformat($row['created']),
				];
				$submitted[] = $row['id'];
			}
			$smcFunc['db_free_result']($request);
		}
		// check that submissions link to downloads
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT id,value5 FROM {db_prefix}tp_variables
			WHERE type = {string:type}',
			['type' => 'dl_not_approved']
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$what = $row['id'];
				if (!in_array($row['value5'], $submitted)) {
					$smcFunc['db_query'](
						'',
						'
						DELETE FROM {db_prefix}tp_variables
						WHERE id = {int:item}',
						['item' => $what]
					);
				}
			}
			$smcFunc['db_free_result']($request);
		}
	}
	elseif (substr($admsub, 0, 7) == 'editcat') {
		$context['TPortal']['dl_title'] = '<a href="' . $scripturl . '?action=tportal;sa=download;dl=admin">' . $txt['tp-dladmin'] . '</a>';
		$cat = substr($admsub, 7);
		// edit category
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT * FROM {db_prefix}tp_dlmanager
			WHERE id = {int:item}
			AND type = {string:type} LIMIT 1',
			['item' => $cat, 'type' => 'dlcat']
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$context['TPortal']['admcats'][] = [
					'id' => $row['id'],
					'name' => $row['name'],
					'access' => $row['access'],
					'shortname' => $row['link'],
					'description' => $row['description'],
					'icon' => TPUtil::downloadIconUrl($row['icon']),
					'parent' => $row['parent'],
				];
			}
			$smcFunc['db_free_result']($request);
		}

		if ($context['TPortal']['dl_wysiwyg'] == 'bbc') {
			$context['TPortal']['editor_id'] = 'tp_dladmintext' . $context['TPortal']['admcats'][0]['id'];
			TP_prebbcbox($context['TPortal']['editor_id'], $context['TPortal']['admcats'][0]['description']);
		}
		elseif ($context['TPortal']['dl_wysiwyg'] == 'html') {
			TPwysiwyg_setup();
		}
	}
	elseif (substr($admsub, 0, 6) == 'delcat') {
		checkSession('get');
		$context['TPortal']['dl_title'] = '<a href="' . $scripturl . '?action=tportal;sa=download;dl=admin">' . $txt['tp-dladmin'] . '</a>';
		$cat = substr($admsub, 6);
		TPdlDeleteCategory((int) $cat);
		redirectexit('action=tportal;sa=download;dl=admin');
	}
	elseif (substr($admsub, 0, 8) == 'settings') {
		$context['TPortal']['dl_title'] = $txt['tp-settings'];
	}
	elseif (substr($admsub, 0, 4) == 'item') {
		$item = substr($admsub, 4);
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT * FROM {db_prefix}tp_dlmanager
			WHERE id = {int:item}
			AND type = {string:type} LIMIT 1',
			['item' => $item, 'type' => 'dlitem']
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			$row = $smcFunc['db_fetch_assoc']($request);

			// is it actually a subitem?
			if ($row['subitem'] > 0) {
				redirectexit('action=tportal;sa=download;dl=adminitem' . $row['subitem']);
			}

			// add in BBC editor before we call in template so the headers are there
			if ($context['TPortal']['dl_wysiwyg'] == 'bbc') {
				$context['TPortal']['editor_id'] = 'tp_dladmintext' . $item;
				TP_prebbcbox($context['TPortal']['editor_id'], $row['description']);
			}
			elseif ($context['TPortal']['dl_wysiwyg'] == 'html') {
				TPwysiwyg_setup();
			}
			// get all items for a list
			$context['TPortal']['admitems'] = [];
			$itemlist = $smcFunc['db_query'](
				'',
				'
				SELECT id, name FROM {db_prefix}tp_dlmanager
				WHERE id != {int:item}
				AND type = {string:type}
				AND subitem = 0
				ORDER BY name ASC',
				['item' => $item, 'type' => 'dlitem']
			);
			if ($smcFunc['db_num_rows']($itemlist) > 0) {
				while ($ilist = $smcFunc['db_fetch_assoc']($itemlist)) {
					$context['TPortal']['admitems'][] = [
						'id' => $ilist['id'],
						'name' => $ilist['name'],
					];
				}
			}

			// any additional files then..?
			$subitem = $row['id'];
			$fdata = [];
			$fetch = $smcFunc['db_query'](
				'',
				'
				SELECT id, name, file, downloads, filesize, created
				FROM {db_prefix}tp_dlmanager
				WHERE type = {string:type}
				AND subitem = {int:sub}',
				['type' => 'dlitem', 'sub' => $subitem]
			);

			if ($smcFunc['db_num_rows']($fetch) > 0) {
				while ($frow = $smcFunc['db_fetch_assoc']($fetch)) {
					$ffs = tp_format_filesize($frow['filesize']);

					$fdata[] = [
						'id' => $frow['id'],
						'name' => $frow['name'],
						'file' => $frow['file'],
						'href' => $scripturl . '?action=tportal;sa=download;dl=item' . $frow['id'],
						'downloads' => $frow['downloads'],
						'created' => $frow['created'],
						'filesize' => $ffs,
					];
				}
				$smcFunc['db_free_result']($fetch);
			}
			$sshot = TPdlScreenshotUrl($row['screenshot']);

			$file_size = floor(max(0, (int) $row['filesize']) / 1024);
			$localFile = TPdlLocalFile($context['TPortal']['download_upload_path'], $row['file']);
			if ($localFile !== null) {
				$localSize = filesize($localFile);
				if ($localSize !== false) {
					$file_size = floor($localSize / 1024);
				}
			}

			$context['TPortal']['dl_admitems'][] = [
				'id' => $row['id'],
				'name' => $row['name'],
				'icon' => TPUtil::downloadIconUrl($row['icon']),
				'category' => $row['category'],
				'file' => $row['file'],
				'source' => TPdlItemSource((string) $row['file']),
				'views' => $row['views'],
				'author_id' => $row['author_id'],
				'description' => $row['description'],
				'created' => timeformat($row['created']),
				'last_access' => timeformat($row['last_access']),
				'filesize' => $file_size,
				'downloads' => $row['downloads'],
				'sshot' => !empty($sshot) ? $sshot : '',
				'screenshot' => $row['screenshot'],
				'link' => $row['link'],
				'href' => $scripturl . '?action=tportal;sa=download;dl=adminitem' . $row['id'],
				'approved' => $row['category'] < 0 ? '0' : '1',
				'approve' => $scripturl . '?action=tportal;sa=download;dl=adminitem' . $row['id'],
				'subitem' => $fdata,
			];
			$author_id = $row['author_id'];
			$catparent = $row['category'];
			$itemname = $row['name'];

			$smcFunc['db_free_result']($request);
			$request = $smcFunc['db_query'](
				'',
				'
				SELECT mem.real_name as real_name
				FROM {db_prefix}members as mem
				WHERE mem.id_member = {int:id_mem}',
				['id_mem' => $author_id]
			);
			if ($smcFunc['db_num_rows']($request) > 0) {
				$row = $smcFunc['db_fetch_assoc']($request);
				$context['TPortal']['admcurrent']['member'] = $row['real_name'];
				$smcFunc['db_free_result']($request);
			}
			else {
				$context['TPortal']['admcurrent']['member'] = '-' . $txt['guest_title'] . '-';
			}
			// Make the linktree, including the category of a pending item.
			TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=admin', $txt['tp-downloads']);
			foreach (TPdlCategoryParents(abs((int) $catparent), $context['TPortal']['linkcats']) as $parent) {
				TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=admincat' . $parent['id'], $parent['name']);
			}
			// add to the linktree
			TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=adminitem' . $item, $itemname);
		}
		else {
			redirectexit('action=tportal;sa=download;dl=admin');
		}
	}

	loadTemplate('TPdladmin');

	// setup admin tabs according to subaction
	$context['admin_area'] = 'tp_dlmanager';
	$context['admin_tabs'] = [
		'title' => $txt['tp-downloads'],
		'help' => $txt['tp-dlheader2'],
		'description' => $txt['tp-dlheader3'],
		'tabs' => [],
	];
	if (allowedTo('tp_dlmanager')) {
		$context['TPortal']['subtabs'] = [
			'settings' => [
				'text' => 'tp-settings',
				'url' => $scripturl . '?action=tportal;sa=download;dl=adminsettings',
				'active' => $context['TPortal']['dlsub'] == 'adminsettings',
			],
			'admin' => [
				'text' => 'tp-tportaladmin-dltabs4',
				'url' => $scripturl . '?action=tportal;sa=download;dl=admin',
				'active' => substr($context['TPortal']['dlsub'], 0, 5) == 'admin' && $context['TPortal']['dlsub'] != 'adminsettings' && $context['TPortal']['dlsub'] != 'adminaddcat' && $context['TPortal']['dlsub'] != 'adminftp' && $context['TPortal']['dlsub'] != 'adminsubmission',
			],
			'addcategory' => [
				'text' => 'tp-addcategory',
				'url' => $scripturl . '?action=tportal;sa=download;dl=adminaddcat',
				'active' => $context['TPortal']['dlsub'] == 'adminaddcat',
			],
			'submissions' => [
				'text' => 'tp-submissions',
				'url' => $scripturl . '?action=tportal;sa=download;dl=adminsubmission',
				'active' => $context['TPortal']['dlsub'] == 'adminsubmission',
			],
			'upload' => [
				'text' => 'tp-upload',
				'url' => $scripturl . '?action=tportal;sa=download;dl=upload' . ($uploadCategory ?? ''),
				'active' => $context['TPortal']['dlsub'] == 'upload',
			],
			'ftp' => [
				'text' => 'tp-tportaladmin-dlftp',
				'url' => $scripturl . '?action=tportal;sa=download;dl=adminftp',
				'active' => $context['TPortal']['dlsub'] == 'adminftp',
			],
		];
	}
	$context['template_layers'][] = 'tpadm';
	$context['template_layers'][] = 'subtab';
	TPadminIndex('');
	$context['current_action'] = 'admin';
}
// edit screen for regular users
// Delete only an additional file belonging to the member and the download being edited.
// Called within the save transaction; defer physical cleanup until after commit.
function TPdlDeleteUserAttachment(int $id, int $parent, int $member, array &$files, array &$screenshots): bool
{
	global $smcFunc;

	$params = ['id' => $id, 'parent' => $parent, 'member' => $member, 'type' => 'dlitem', 'db_error_skip' => true];
	$request = $smcFunc['db_query']('', '
		SELECT file, screenshot FROM {db_prefix}tp_dlmanager
		WHERE id = {int:id} AND subitem = {int:parent} AND author_id = {int:member}
			AND type = {string:type} LIMIT 1 FOR UPDATE', $params);
	if ($request === false) {
		return false;
	}
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);
	if (!$row) {
		return true;
	}

	// Do not orphan any unexpected nested additional files.
	$request = $smcFunc['db_query']('', '
		SELECT id FROM {db_prefix}tp_dlmanager
		WHERE subitem = {int:id} AND type = {string:type} LIMIT 1 FOR UPDATE', $params);
	if ($request === false) {
		return false;
	}
	$hasChildren = $smcFunc['db_num_rows']($request) > 0;
	$smcFunc['db_free_result']($request);
	if ($hasChildren) {
		return true;
	}

	$result = $smcFunc['db_query']('', '
		DELETE FROM {db_prefix}tp_dlmanager
		WHERE id = {int:id} AND subitem = {int:parent} AND author_id = {int:member}
			AND type = {string:type}', $params);
	if ($result === false || (int) $smcFunc['db_affected_rows']() !== 1) {
		return false;
	}

	if ($smcFunc['db_query']('', '
		DELETE FROM {db_prefix}tp_dldata WHERE item = {int:id}', $params) === false
		|| $smcFunc['db_query']('', '
		DELETE FROM {db_prefix}tp_variables WHERE value5 = {int:id} AND type = {string:pending}',
		$params + ['pending' => 'dl_not_approved']) === false) {
		return false;
	}

	$files[] = (string) $row['file'];
	$screenshots[] = (string) $row['screenshot'];
	return true;
}

function TPdlSaveUserEdit(array $item): void
{
	global $context, $smcFunc, $sourcedir, $txt;

	checkSession('post');
	require_once $sourcedir . '/TPcommon.php';

	$id = (int) $item['id'];
	$member = (int) $context['user']['id'];
	if ($member < 1 || $id < 1 || $item['type'] !== 'dlitem' || (int) $item['author_id'] !== $member
		|| empty($context['TPortal']['show_download'])) {
		fatal_lang_error('no_access', false);
	}

	// The editor's file picker submits the form just to add an image to the member's quick list.
	if (($_FILES['qup_tp_dladmintext']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
		// The quicklist is part of the download editor, not an article upload.
		isAllowedTo(['tp_dlupload', 'tp_dlmanager']);
		$path = rtrim($context['TPortal']['image_upload_path'], '/\\') . '/';
		$image = TPuploadpicture('qup_tp_dladmintext', $context['TPortal']['image_max_size'], $path, true, true);
		if ($image !== false) {
			tp_createthumb($path . $image, 50, 50, $path . 'thumbs/thumb_' . $image);
		}
		return;
	}

	$text = static function (string $field): ?string {
		return is_string($_POST[$field] ?? null) ? $_POST[$field] : null;
	};
	$changes = [];

	$name = $text('dladmin_name' . $id);
	if ($name !== null) {
		$name = trim(strip_tags($name));
		$changes['name'] = ['string', $name === '' ? $txt['tp-no_title'] : $name];
	}

	$description = $text('tp_dladmintext' . $id);
	if ($description !== null && $description !== (string) $item['description']) {
		$mode = $context['TPortal']['dl_wysiwyg'];
		if (!empty($_POST['tp_dladmintext' . $id . '_mode']) || ($mode === 'html' && !allowedTo('tp_dlmanager'))) {
			require_once $sourcedir . '/Subs-Editor.php';
			$description = un_htmlspecialchars(html_to_bbc($description));
		}
		// Raw HTML descriptions are rendered directly; never store member-supplied executable markup.
		if (!allowedTo('tp_dlmanager')) {
			$description = htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
			$description = preg_replace('~\[(\/?html)(?=[\s=\]])~i', '&#91;$1', $description);
			if ($mode === 'html') {
				$description = parse_bbc($description);
			}
		}
		$changes['description'] = ['string', $description];
	}

	$icon = TPUtil::downloadIconFilename($text('dladmin_icon' . $id));
	if ($icon !== null) {
		$changes['icon'] = ['string', $icon];
	}

	// Only categories that the member can upload to. Pending items must stay pending.
	TP_dluploadcats();
	$pending = $item['category'] < 0;
	$category = abs((int) $item['category']);
	$newCategory = (int) $text('dladmin_category' . $id);
	if (isset($context['TPortal']['cats'][$newCategory])) {
		$category = $newCategory;
	}

	// Prepare new files before starting the database transaction, but keep track
	// of them in case any later upload, write or commit fails.
	$uploadedFile = null;
	$uploadedScreenshot = null;
	$oldFiles = [];
	$oldScreenshots = [];
	$committed = false;
	$error = $txt['tp-dlfileerror'];
	$uploadError = static function ($message) use (&$error) {
		$error = $message;
	};
	$needsApproval = false;
	$newFile = ($_FILES['tp_dluploadfile_edit']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

	try {
		if ($newFile) {
			if ($category < 1 || !isset($context['TPortal']['cats'][$category])) {
				$error = $txt['tp-dl-upload-category-required'];
				throw new RuntimeException($error);
			}
			$file = TPsecureDownloadUpload('tp_dluploadfile_edit', $context['TPortal']['download_upload_path'],
				$context['TPortal']['dl_max_upload_size'], $context['TPortal']['dl_allowed_types'], false, $uploadError);
			if ($file === false) {
				throw new RuntimeException($error);
			}
			$uploadedFile = $file;
			$changes['file'] = ['string', $file];
			$changes['filesize'] = ['int', (int) $_FILES['tp_dluploadfile_edit']['size']];
			if ($context['TPortal']['dl_approve'] == '1' && !allowedTo('tp_dlmanager') && !$pending) {
				$pending = true;
				$needsApproval = true;
			}
		}
		$changes['category'] = ['int', $pending ? -$category : $category];

		if (($_FILES['tp_dluploadpic_edit']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
			$directory = $context['TPortal']['image_upload_path'] . 'dlmanager';
			$size = $context['TPortal']['dl_screenshotsize'];
			$filename = TPuploadpicture('tp_dluploadpic_edit', '1800', $directory, true, false, $uploadError);
			if ($filename === false) {
				throw new RuntimeException($error);
			}
			$uploadedScreenshot = $filename;
			$thumb = $directory . '/thumb/' . $filename;
			$listing = $directory . '/listing/' . $filename;
			if (!tp_createthumb($directory . '/' . $filename, $size[0], $size[1], $thumb)
				|| !is_file($thumb)
				|| !tp_createthumb($directory . '/' . $filename, $size[2], $size[3], $listing)
				|| !is_file($listing)) {
				$error = $txt['tp-dl-screenshot-replace-failed'];
				throw new RuntimeException($error);
			}
			$changes['screenshot'] = ['string', $filename];
		}
		elseif (($link = $text('tp_dluploadpic_link')) !== null) {
			// A posted local screenshot is an existing filename, not a new external URL.
			$screenshot = $link === '' ? '' : TPdlHttpUrl($link);
			if ($screenshot !== null) {
				$changes['screenshot'] = ['string', $screenshot];
			}
		}

		$committed = tp_run_in_transaction(static function () use ($smcFunc, $context, $id, $member, $item, $pending,
			$category, $needsApproval, $text, $changes, &$oldFiles, &$oldScreenshots) {
			$params = ['id' => $id, 'type' => 'dlitem', 'member' => $member, 'db_error_skip' => true];
			// Recheck ownership and lock the main item. Never overwrite a concurrent
			// change to its file, screenshot, category, or attachment relationship.
			$request = $smcFunc['db_query']('', '
				SELECT file, screenshot, category, subitem FROM {db_prefix}tp_dlmanager
				WHERE id = {int:id} AND type = {string:type} AND author_id = {int:member}
				LIMIT 1 FOR UPDATE', $params);
			if ($request === false) {
				return false;
			}
			$current = $smcFunc['db_fetch_assoc']($request);
			$smcFunc['db_free_result']($request);
			if (!$current || (int) $current['subitem'] !== 0
				|| (int) $current['category'] !== (int) $item['category']
				|| (string) $current['file'] !== (string) $item['file']
				|| (string) $current['screenshot'] !== (string) $item['screenshot']) {
				return false;
			}

			$request = $smcFunc['db_query']('', '
				SELECT id, author_id FROM {db_prefix}tp_dlmanager
				WHERE subitem = {int:id} AND type = {string:type} FOR UPDATE', $params);
			if ($request === false) {
				return false;
			}
			$additional = [];
			$hasChildren = false;
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$hasChildren = true;
				if ((int) $row['author_id'] === $member) {
					$additional[] = (int) $row['id'];
				}
			}
			$smcFunc['db_free_result']($request);
			foreach ($additional as $sub) {
				if ($text('dladmin_delete' . $sub) === 'ON') {
					if (!TPdlDeleteUserAttachment($sub, $id, $member, $oldFiles, $oldScreenshots)) {
						return false;
					}
				}
				elseif ($text('dladmin_subitem' . $sub) === '0') {
					if ($smcFunc['db_query']('', '
						UPDATE {db_prefix}tp_dlmanager SET subitem = 0
						WHERE id = {int:sub} AND type = {string:type}
							AND subitem = {int:id} AND author_id = {int:member}', $params + ['sub' => $sub]) === false) {
						return false;
					}
				}
			}

			// Attach only an approved top-level file to another approved item
			// of the same member/category, without permitting nested attachments.
			$main = (int) $text('dladmin_subitem' . $id);
			if ($main > 0 && $main !== $id && !$hasChildren && !$pending && $category > 0
				&& isset($context['TPortal']['cats'][$category])) {
				$request = $smcFunc['db_query']('', '
					SELECT id FROM {db_prefix}tp_dlmanager
					WHERE id = {int:main} AND type = {string:type} AND author_id = {int:member}
						AND subitem = 0 AND category = {int:category}
					LIMIT 1 FOR UPDATE', $params + ['main' => $main, 'category' => $category]);
				if ($request === false) {
					return false;
				}
				if ($smcFunc['db_num_rows']($request) > 0) {
					$changes['subitem'] = ['int', $main];
				}
				$smcFunc['db_free_result']($request);
			}

			$columns = [];
			foreach ($changes as $column => [$type, $value]) {
				$columns[] = $column . ' = {' . $type . ':new_' . $column . '}';
				$params['new_' . $column] = $value;
			}
			$result = $smcFunc['db_query']('', '
				UPDATE {db_prefix}tp_dlmanager
				SET ' . implode(', ', $columns) . '
				WHERE id = {int:id} AND type = {string:type} AND author_id = {int:member}', $params);
			if ($result === false) {
				return false;
			}

			// db_insert() can invoke SMF's fatal DB error handler. Use a checked
			// query instead so an approval failure rolls back the whole operation.
			if ($needsApproval) {
				if ((int) $smcFunc['db_affected_rows']() !== 1) {
					return false;
				}
				$result = $smcFunc['db_query']('', '
					INSERT INTO {db_prefix}tp_variables (value1, value2, value3, type, value4, value5)
					VALUES ({string:name}, {string:date}, {string:empty}, {string:pending}, {string:empty}, {int:id})',
					$params + ['name' => $changes['name'][1] ?? $item['name'], 'date' => (string) time(),
						'empty' => '', 'pending' => 'dl_not_approved']);
				if ($result === false || (int) $smcFunc['db_affected_rows']() !== 1) {
					return false;
				}
			}
			if (isset($changes['file']) && $changes['file'][1] !== (string) $current['file']) {
				$oldFiles[] = (string) $current['file'];
			}
			if (isset($changes['screenshot']) && $changes['screenshot'][1] !== (string) $current['screenshot']) {
				$oldScreenshots[] = (string) $current['screenshot'];
			}

			return true;
		});
	}
	catch (Throwable $e) {
		// Do not expose database or filesystem error details to the member.
		$committed = false;
	}
	finally {
		if (!$committed) {
			// Remove only the newly staged files, not any file referenced by the old rows.
			if ($uploadedFile !== null) {
				TPdlCleanupUnreferencedDownload($uploadedFile);
			}
			if ($uploadedScreenshot !== null) {
				TPdlCleanupUnreferencedScreenshot($uploadedScreenshot);
			}
		}
	}

	if (!$committed) {
		fatal_error($error, false);
		return;
	}

	// Physical deletion is not transactional. Only remove unreferenced files
	// after the database has successfully committed.
	foreach (array_unique($oldFiles) as $filename) {
		TPdlCleanupUnreferencedDownload($filename);
	}
	foreach (array_unique($oldScreenshots) as $filename) {
		TPdlCleanupUnreferencedScreenshot($filename);
	}
}

function TPortalDLUser($item)
{
	global $txt, $scripturl, $boarddir, $context, $smcFunc;

	if ($context['user']['is_guest'] || empty($context['TPortal']['show_download'])) {
		redirectexit('action=tportal;sa=download;dl');
	}
	$item = (int) $item;

	// check that it is indeed yours
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT * FROM {db_prefix}tp_dlmanager
		WHERE id = {int:item}
		AND type = {string:type}
		AND author_id = {int:auth} LIMIT 1',
		['item' => $item, 'type' => 'dlitem', 'auth' => $context['user']['id']]
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		// ok, it is. :)
		$row = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);

		// is it actually a subitem?
		if ($row['subitem'] > 0) {
			redirectexit('action=tportal;sa=download;dl=useredit' . $row['subitem']);
		}

		if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
			TPdlSaveUserEdit($row);
			redirectexit('action=tportal;sa=download;dl=useredit' . $row['id']);
		}

		// get all items for a list but only your own
		$context['TPortal']['useritems'] = [];
		$context['TPortal']['dl_useredit'] = [];
		$itemlist = $smcFunc['db_query'](
			'',
			'
			SELECT id, name FROM {db_prefix}tp_dlmanager
			WHERE id != {int:item}
			AND author_id = {int:auth}
			AND type = {string:type}
			AND subitem = 0
			ORDER BY name ASC',
			['item' => $item, 'auth' => $context['user']['id'], 'type' => 'dlitem']
		);
		if ($smcFunc['db_num_rows']($itemlist) > 0) {
			while ($ilist = $smcFunc['db_fetch_assoc']($itemlist)) {
				$context['TPortal']['useritems'][] = [
					'id' => $ilist['id'],
					'name' => $ilist['name'],
				];
			}
		}

		// any additional files then..?
		$subitem = $row['id'];
		$fdata = [];
		$fetch = $smcFunc['db_query'](
			'',
			'
			SELECT id, name, file, downloads, filesize, created
			FROM {db_prefix}tp_dlmanager
			WHERE type = {string:type}
			AND subitem = {int:sub} AND author_id = {int:auth}',
			['type' => 'dlitem', 'sub' => $subitem, 'auth' => $context['user']['id']]
		);

		if ($smcFunc['db_num_rows']($fetch) > 0) {
			while ($frow = $smcFunc['db_fetch_assoc']($fetch)) {
				$ffs = tp_format_filesize($frow['filesize']);

				$fdata[] = [
					'id' => $frow['id'],
					'name' => $frow['name'],
					'file' => $frow['file'],
					'href' => $scripturl . '?action=tportal;sa=download;dl=item' . $frow['id'],
					'downloads' => $frow['downloads'],
					'created' => $frow['created'],
					'filesize' => $ffs,
				];
			}
			$smcFunc['db_free_result']($fetch);
		}

		$context['TPortal']['dl_useredit'][] = [
			'id' => $row['id'],
			'name' => $row['name'],
			'icon' => TPUtil::downloadIconUrl($row['icon']),
			'category' => $row['category'],
			'file' => $row['file'],
			'views' => $row['views'],
			'author_id' => $row['author_id'],
			'description' => $row['description'],
			'created' => timeformat($row['created']),
			'last_access' => timeformat($row['last_access']),
			'filesize' => floor(max(0, (int) $row['filesize']) / 1024),
			'downloads' => $row['downloads'],
			'sshot' => $row['screenshot'],
			'screenshot_url' => TPdlScreenshotUrl($row['screenshot']),
			'link' => $row['link'],
			'href' => $scripturl . '?action=tportal;sa=download;dl=adminitem' . $row['id'],
			'approved' => $row['category'] < 0 ? '0' : '1',
			'approve' => $scripturl . '?action=tportal;sa=download;dl=adminitem' . $row['id'],
			'subitem' => $fdata,
		];
		$author_id = $row['author_id'];
		$catparent = $row['category'];
		$itemname = $row['name'];
		$description = $row['description'];

		$request = $smcFunc['db_query'](
			'',
			'
			SELECT real_name as real_name
			FROM {db_prefix}members
			WHERE id_member = {int:auth} LIMIT 1',
			['auth' => $author_id]
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			$row = $smcFunc['db_fetch_assoc']($request);
			$context['TPortal']['admcurrent']['member'] = $row['real_name'];
			$smcFunc['db_free_result']($request);
		}
		else {
			$context['TPortal']['admcurrent']['member'] = '-' . $txt['guest_title'] . '-';
		}
		// add to the linktree
		TPadd_linktree($scripturl . '?action=tportal;sa=download;dl=useredit' . $item, $txt['tp-useredit'] . ': ' . $itemname);
		$context['TPortal']['dlaction'] = 'useredit';
		// fetch allowed categories
		TP_dluploadcats();
		// get the icons
		TP_dlgeticons();

		loadTemplate('TPdlmanager');
		if ($context['TPortal']['dl_wysiwyg'] == 'bbc') {
			$context['TPortal']['editor_id'] = 'tp_dladmintext' . $item;
			TP_prebbcbox($context['TPortal']['editor_id'], $description);
		}
		elseif ($context['TPortal']['dl_wysiwyg'] == 'html') {
			TPwysiwyg_setup(false, ['tp_dlupload', 'tp_dlmanager']);
		}
	}
	else {
		$smcFunc['db_free_result']($request);
		redirectexit('action=tportal;sa=download;dl');
	}
}

// Remove a local managed download only when no surviving item references it.
function TPdlCleanupUnreferencedDownload($filename): void
{
	global $context, $smcFunc, $txt;

	// External URLs and non-managed paths must never be unlinked.
	if ($filename === '' || strpbrk($filename, '/\\:') !== false) {
		return;
	}

	$request = $smcFunc['db_query']('', '
		SELECT id FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type} AND file = {string:file} LIMIT 1',
		['type' => 'dlitem', 'file' => $filename, 'db_error_skip' => true]
	);
	if ($request === false) {
		return;
	}
	$shared = $smcFunc['db_num_rows']($request) > 0;
	$smcFunc['db_free_result']($request);
	$file = $shared ? null : TPdlLocalFile($context['TPortal']['download_upload_path'], $filename);
	if ($file !== null && !@unlink($file) && is_file($file)) {
		log_error($txt['tp-dlfilenotdel'] . ' (' . $filename . ')');
	}
}

function TPdlDeleteCategory(int $category): void
{
	global $smcFunc, $txt;

	isAllowedTo('tp_dlmanager');
	if ($category < 1) {
		return;
	}

	// Collect the files while the item rows are locked, but do not unlink
	// anything until all database changes have committed successfully.
	$files = [];
	$screenshots = [];
	$deleted = tp_run_in_transaction(static function () use ($smcFunc, $category, &$files, &$screenshots) {
		$request = $smcFunc['db_query']('', '
			SELECT parent FROM {db_prefix}tp_dlmanager
			WHERE id = {int:category} AND type = {string:type} LIMIT 1 FOR UPDATE',
			['category' => $category, 'type' => 'dlcat']
		);
		if ($request === false) {
			return false;
		}
		$row = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (!$row) {
			return true;
		}

		// A negative category means that the download waits for approval.
		$request = $smcFunc['db_query']('', '
			SELECT id, file, screenshot FROM {db_prefix}tp_dlmanager
			WHERE type = {string:type} AND category IN ({array_int:categories}) FOR UPDATE',
			['type' => 'dlitem', 'categories' => [$category, -$category]]
		);
		if ($request === false) {
			return false;
		}
		$items = [];
		while ($item = $smcFunc['db_fetch_assoc']($request)) {
			$items[] = (int) $item['id'];
			$files[] = (string) $item['file'];
			$screenshots[] = (string) $item['screenshot'];
		}
		$smcFunc['db_free_result']($request);

		$parent = (int) $row['parent'] === $category ? 0 : (int) $row['parent'];
		// A corrupt direct parent-child cycle must not leave a child pointing at itself.
		if ($parent > 0) {
			$request = $smcFunc['db_query']('', '
				SELECT parent FROM {db_prefix}tp_dlmanager
				WHERE id = {int:parent} AND type = {string:type} LIMIT 1',
				['parent' => $parent, 'type' => 'dlcat']
			);
			if ($request === false) {
				return false;
			}
			$parentRow = $smcFunc['db_fetch_assoc']($request);
			$smcFunc['db_free_result']($request);
			if (!$parentRow || (int) $parentRow['parent'] === $category) {
				$parent = 0;
			}
		}

		return (!$items || ($smcFunc['db_query']('', '
				DELETE FROM {db_prefix}tp_dlmanager
				WHERE id IN ({array_int:items}) AND type = {string:type}
					AND category IN ({array_int:categories})',
				['items' => $items, 'type' => 'dlitem', 'categories' => [$category, -$category]]) !== false
				&& $smcFunc['db_affected_rows']() === count($items) && TPdlDeleteItemRecords($items)))
			&& $smcFunc['db_query']('', '
				UPDATE {db_prefix}tp_dlmanager SET parent = {int:parent}
				WHERE parent = {int:category} AND type = {string:type}',
				['parent' => $parent, 'category' => $category, 'type' => 'dlcat']) !== false
			&& $smcFunc['db_query']('', '
				DELETE FROM {db_prefix}tp_dlmanager
				WHERE id = {int:category} AND type = {string:type}',
				['category' => $category, 'type' => 'dlcat']) !== false;
	});

	if (!$deleted) {
		fatal_error($txt['tp-dl-delete-failed'], false);
		return;
	}

	// Check surviving references after commit; the existing screenshot
	// helper also removes any managed thumb and listing variants.
	foreach (array_unique($screenshots) as $screenshot) {
		TPdlCleanupUnreferencedScreenshot($screenshot);
	}
	foreach (array_unique($files) as $filename) {
		TPdlCleanupUnreferencedDownload($filename);
	}
}

function TPDLgetname($oldname)
{
	if (strlen($oldname) > 13 && is_numeric(substr($oldname, 0, 10))) {
		$newname = substr($oldname, 10);
	}
	else {
		$newname = $oldname;
	}

	return $newname;
}
function TP_dluploadcats()
{
	global $scripturl, $context, $smcFunc;

	// first: fetch all allowed categories
	$sorted = [];
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id, parent, name, access
		FROM {db_prefix}tp_dlmanager
		WHERE type = {string:type}
		ORDER BY name ASC',
		['type' => 'dlcat']
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$show = get_perm($row['access'], 'tp_dlmanager');
			if ($show) {
				$sorted[$row['id']] = [
					'id' => $row['id'],
					'name' => $row['name'],
					'parent' => $row['parent'],
					'href' => $scripturl . '?action=tportal;sa=download;dl=cat' . $row['id'],
				];
			}
		}
		$smcFunc['db_free_result']($request);
	}
	$context['TPortal']['cats'] = [];
	// sort them
	if (count($sorted) > 1) {
		$context['TPortal']['cats'] = $sorted;
		// A category whose parent is hidden from this member is listed at the top level.
		$tree = $sorted;
		foreach ($tree as $id => $category) {
			if (!isset($sorted[$category['parent']])) {
				$tree[$id]['parent'] = 0;
			}
		}
		$context['TPortal']['uploadcats'] = chain('id', 'parent', 'name', $tree) ?? [];
		$context['TPortal']['uploadcats2'] = chain('name', 'parent', 'id', $tree) ?? [];
	}
	else {
		$context['TPortal']['uploadcats'] = $sorted;
		$context['TPortal']['uploadcats2'] = $sorted;
		$context['TPortal']['cats'] = $sorted;
	}
}

function TP_dlgeticons()
{
	global $context;

	$context['TPortal']['dlicons'] = TPUtil::downloadIcons();
}

function TP_dlftpfiles()
{
	global $context, $boarddir;

	$count = 1;
	$sorted = [];
	if ($handle = opendir($context['TPortal']['download_upload_path'])) {
		while (false !== ($file = readdir($handle))) {
			$fileSize = TPdlServerFileSize($context['TPortal']['download_upload_path'], $file);
			if ($fileSize !== false) {
				$size = (floor($fileSize / 102.4) / 10);
				$sorted[$count] = [
					'id' => $count,
					'file' => $file,
					'size' => $size,
				];
				$count++;
			}
		}
		closedir($handle);
	}
	$context['TPortal']['tp-downloads'] = [];
	// sort them
	if (count($sorted) > 1) {
		$context['TPortal']['tp-downloads'] = chain('id', 'size', 'file', $sorted);
	}
	else {
		$context['TPortal']['tp-downloads'] = $sorted;
	}
}

function TPDownloadAdminAreas()
{
	global $context, $scripturl;

	if (allowedTo('tp_dlmanager')) {
		$context['admin_tabs']['custom_modules']['tpdownloads'] = [
			'title' => 'TPdownloads',
			'description' => '',
			'href' => $scripturl . '?action=tportal;sa=download;dl=admin',
			'is_selected' => isset($_GET['dl']),
		];
		$admin_set = true;
	}
}
