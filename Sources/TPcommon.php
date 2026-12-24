<?php
/**
 * @package TinyPortal
 * @version 3.1.0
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
use TinyPortal\Upload as TPUpload;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

function TPCommonActions(&$subActions)
{
	$subActions = array_merge(
		[
			'upshrink' => ['TPcommon.php', 'upshrink', []],
		],
		$subActions
	);
}

function tp_createthumb($picture, $width, $height, $thumb)
{
	//code modified from http://www.akemapa.com/2008/07/10/php-gd-resize-transparent-image-png-gif/
	//Check if GD extension is loaded
	if (!extension_loaded('gd') && !extension_loaded('gd2')) {
		trigger_error('GD is not loaded', E_USER_WARNING);
		return false;
	}

	//Get Image size info
	$pictureInfo = @getimagesize($picture);
	$im = false;
	switch ($pictureInfo[2] ?? 0) {
		case 1: $im = @imagecreatefromgif($picture); break;
		case 2: $im = @imagecreatefromjpeg($picture); break;
		case 3: $im = @imagecreatefrompng($picture); break;
	}
	if ($im === false) {
		trigger_error('Unsupported filetype!', E_USER_WARNING);
		return false;
	}

	//If image dimension is smaller, do not resize
	if ($pictureInfo[0] <= $width && $pictureInfo[1] <= $height) {
		$nHeight = $pictureInfo[1];
		$nWidth = $pictureInfo[0];
	}
	else {
		//yeah, resize it, but keep it proportional
		if ($width / $pictureInfo[0] > $height / $pictureInfo[1]) {
			$nWidth = $width;
			$nHeight = $pictureInfo[1] * ($width / $pictureInfo[0]);
		}
		else {
			$nWidth = $pictureInfo[0] * ($height / $pictureInfo[1]);
			$nHeight = $height;
		}
	}

	// Very long or tall images could otherwise be scaled down to nothing.
	$nWidth = max(1, (int) round($nWidth));
	$nHeight = max(1, (int) round($nHeight));

	$newpicture = imagecreatetruecolor($nWidth, $nHeight);

	/* Check if this image is PNG or GIF, then set if Transparent*/
	if (($pictureInfo[2] == 1) or ($pictureInfo[2] == 3)) {
		imagealphablending($newpicture, false);
		imagesavealpha($newpicture, true);
		$transparent = imagecolorallocatealpha($newpicture, 255, 255, 255, 127);
		imagefilledrectangle($newpicture, 0, 0, $nWidth, $nHeight, $transparent);
	}
	imagecopyresampled($newpicture, $im, 0, 0, 0, 0, $nWidth, $nHeight, $pictureInfo[0], $pictureInfo[1]);

	//Generate the file, and rename it to $thumb
	switch ($pictureInfo[2]) {
		case 1: imagegif($newpicture, $thumb); break;
		case 2: imagejpeg($newpicture, $thumb); break;
		case 3: imagepng($newpicture, $thumb); break;
		default:  trigger_error('Failed resize image!', E_USER_WARNING); break;
	}

	return $thumb;
}

function TPuploadpicture($widthhat, $maxsize = '1800', $destdir = 'tp-images', bool $useHashedFilename = true, bool $useUserPrefix = true, ?callable $onError = null, int $pngSize = 0)
{
	global $context, $boarddir, $txt;
	$fail = static function ($message) use ($onError) {
		if ($onError !== null) {
			$onError($message);
		}
		else {
			fatal_error($message, false);
		}
		return false;
	};

	loadLanguage('TPdlmanager');

	$upload = TPUpload::getInstance();
	$upload->clear_error();

	// Validate the PHP upload before accessing its temporary file.
	if (
		!isset($_FILES[$widthhat]) ||
		!isset($_FILES[$widthhat]['tmp_name']) ||
		!isset($_FILES[$widthhat]['error']) ||
		$_FILES[$widthhat]['error'] !== UPLOAD_ERR_OK ||
		!is_uploaded_file($_FILES[$widthhat]['tmp_name'])
	) {
		return $fail(sprintf($txt['tp-dlnotuploaded'], 101));
	}

	// Image uploads require an authenticated SMF account. The caller's
	// $prefix argument is retained for API compatibility, but is not
	// trusted for the stored filename.
	if (empty($context['user']['id']) || (int) $context['user']['id'] < 1) {
		return $fail(sprintf($txt['tp-dlnotuploaded'], 101));
	}

	if (!is_null($maxsize)) {
		$upload->set_max_file_size((int) $maxsize);
	}

	// Resolve the destination using TinyPortal's existing path rules.
	if (is_dir($destdir)) {
		$directory = $destdir;
	}
	else {
		$directory = $boarddir . '/' . $destdir;
	}

	if (!is_dir($directory) || !is_writable($directory)) {
		return $fail(sprintf($txt['tp-dlnotuploaded'], 201));
	}

	// Keep the existing TinyPortal convention: user ID followed by uid.
	// Upload.php derives the extension from the decoded image.
	$user_prefix = $useUserPrefix ? (int) $context['user']['id'] . 'uid' : '';

	$name = $upload->upload_image_file(
		$_FILES[$widthhat]['tmp_name'],
		$directory,
		$user_prefix,
		$useHashedFilename ? null : ($_FILES[$widthhat]['name'] ?? ''),
		$pngSize
	);

	if ($name === false) {
		@unlink($_FILES[$widthhat]['tmp_name']);
		$error_string = sprintf($txt['tp-dlnotuploaded'], $upload->get_error(true));
		return $fail($error_string);
	}

	return $name;
}
function tp_groups()
{
	global $txt, $smcFunc;

	// get all membergroups for permissions
	$grp = [];
	$grp[] = [
		'id' => '-1',
		'name' => $txt['tp-guests'],
		'posts' => '-1'
	];
	$grp[] = [
		'id' => '0',
		'name' => $txt['tp-ungroupedmembers'],
		'posts' => '-1'
	];

	$request = $smcFunc['db_query'](
		'',
		'
		SELECT * FROM {db_prefix}membergroups
		WHERE 1=1 ORDER BY id_group'
	);
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$grp[] = [
			'id' => $row['id_group'],
			'name' => $row['group_name'],
			'posts' => $row['min_posts']
		];
	}
	return $grp;
}

function upshrink()
{
	global $settings;

	if (isset($_GET['id']) && isset($_GET['state'])) {
		$blockid = preg_replace('~[^A-Za-z0-9_-]~', '', (string) TPUtil::filter('id', 'get', 'string'));
		if ($blockid === '') {
			redirectexit();
		}
		$state = TPUtil::filter('state', 'get', 'string');
		if (is_string($_COOKIE['tp-upshrinks'] ?? null)) {
			$shrinks = explode(',', $_COOKIE['tp-upshrinks']);
			if ($state == 0 && !in_array($blockid, $shrinks)) {
				$shrinks[] = $blockid;
			}
			elseif ($state == 1 && in_array($blockid, $shrinks)) {
				$spos = array_search($blockid, $shrinks);
				if ($spos > -1) {
					unset($shrinks[$spos]);
				}
			}
			$newshrink = implode(',', $shrinks);
			setcookie('tp-upshrinks', $newshrink, time() + 7776000);
		}
		else {
			if ($state == 0) {
				setcookie('tp-upshrinks', $blockid, (time() + 7776000));
			}
		}
		// Don't output anything...
		$tid = time();
		redirectexit($settings['images_url'] . '/blank.png?ti=' . $tid);
	}
	else {
		redirectexit();
	}
}
