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
use TinyPortal\Admin as TPAdmin;
use TinyPortal\Article as TPArticle;
use TinyPortal\Block as TPBlock;
use TinyPortal\Publication as TPPublication;
use TinyPortal\Upload as TPUpload;
use TinyPortal\Util as TPUtil;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

const TP_MENU_ICON_MAX_KB = 1024;
// Reserved numeric subtype for the protected top-level menu button.
const TP_PROTECTED_MENU_SUBTYPE = '-2147483648';

// TinyPortal admin
function TPortalAdmin()
{
	global $scripturl, $sourcedir, $context, $txt;

	if (loadLanguage('TPortalAdmin') == false) {
		loadLanguage('TPortalAdmin', 'english');
	}
	if (loadLanguage('TPortal') == false) {
		loadLanguage('TPortal', 'english');
	}

	if (($_GET['sa'] ?? '') === 'uploadmenuicon') {
		tp_upload_menu_icon();
	}

	require_once $sourcedir . '/TPcommon.php';
	if (TP_SMF21) {
		require_once $sourcedir . '/Subs-Post.php';
	}

	$context['TPortal']['frontpage_visualopts_admin'] = [
		'left' => 0,
		'right' => 0,
		'center' => 0,
		'top' => 0,
		'bottom' => 0,
		'lower' => 0,
		'nolayer' => 0,
		'sort' => 'date',
		'sortorder' => 'desc'
	];

	$w = explode(',', $context['TPortal']['frontpage_visual']);

	if (in_array('left', $w)) {
		$context['TPortal']['frontpage_visualopts_admin']['left'] = 1;
	}
	if (in_array('right', $w)) {
		$context['TPortal']['frontpage_visualopts_admin']['right'] = 1;
	}
	if (in_array('center', $w)) {
		$context['TPortal']['frontpage_visualopts_admin']['center'] = 1;
	}
	if (in_array('top', $w)) {
		$context['TPortal']['frontpage_visualopts_admin']['top'] = 1;
	}
	if (in_array('bottom', $w)) {
		$context['TPortal']['frontpage_visualopts_admin']['bottom'] = 1;
	}
	if (in_array('lower', $w)) {
		$context['TPortal']['frontpage_visualopts_admin']['lower'] = 1;
	}
	if (in_array('nolayer', $w)) {
		$context['TPortal']['frontpage_visualopts_admin']['nolayer'] = 1;
	}
	foreach ($w as $r) {
		if (substr($r, 0, 5) == 'sort_') {
			$context['TPortal']['frontpage_visualopts_admin']['sort'] = substr($r, 5);
		}
		elseif (substr($r, 0, 10) == 'sortorder_') {
			$context['TPortal']['frontpage_visualopts_admin']['sortorder'] = substr($r, 10);
		}
	}

	TPadd_linktree($scripturl . '?action=tpadmin', $txt['tp-admin']);

	// some GET values set up
	$context['TPortal']['tpstart'] = isset($_GET['tpstart']) ? $_GET['tpstart'] : 0;

	// a switch to make it clear what is "forum" and not
	$context['TPortal']['not_forum'] = true;

	// get all member groups
	tp_groups();

	// get the layout schemes
	get_catlayouts();

	// get the categories
	get_catnames();

	if (isset($_GET['id'])) {
		$context['TPortal']['subaction_id'] = $_GET['id'];
	}

	// check POST values
	$return = do_postchecks();

	if (!empty($return)) {
		redirectexit('action=tpadmin;sa=' . $return);
	}

	$tpsub = '';

	$subAction = TPUtil::filter('sa', 'get', 'string');
	$subActions = [];

	call_integration_hook('integrate_tp_pre_admin_subactions', [&$subActions]);

	$context['TPortal']['subaction'] = $subAction;
	// If it exists in our new subactions array load it
	if (!empty($subAction) && array_key_exists($subAction, $subActions)) {
		if (!empty($subActions[$subAction][0])) {
			require_once SOURCEDIR . '/' . $subActions[$subAction][0];
		}

		call_user_func_array($subActions[$subAction][1], $subActions[$subAction][2]);
	}
	elseif ($subAction === 'addarticle') {
		$categoryId = TPUtil::filter('cu', 'get', 'int');
		redirectexit('action=tpadmin;sa=addarticle_html' . ($categoryId > 0 ? ';cu=' . $categoryId : ''));
	}
	elseif (isset($_GET['sa'])) {
		$context['TPortal']['subaction'] = $tpsub = $_GET['sa'];
		if (substr($_GET['sa'], 0, 11) == 'editarticle') {
			if (loadLanguage('TParticle') == false) {
				loadLanguage('TParticle', 'english');
			}
			loadTemplate('TParticle');
			$context['sub_template'] = 'submitarticle';
			$tpsub = 'articles';
			$context['TPortal']['subaction'] = 'editarticle';
		}
		elseif (substr($_GET['sa'], 0, 11) == 'addarticle_') {
			if (in_array($_GET['sa'], ['addarticle_php', 'addarticle_import'], true)) {
				isAllowedTo('admin_forum');
			}
			if (loadLanguage('TParticle') == false) {
				loadLanguage('TParticle', 'english');
			}
			loadTemplate('TParticle');
			$context['sub_template'] = 'submitarticle';
			$tpsub = 'articles';
			$context['TPortal']['subaction'] = $_GET['sa'];
		}
		if (in_array(substr($subAction, 0, 11), ['editarticle', 'addarticle_'], true) && TPArticle::schedulingEnabled()
			&& (allowedTo('admin_forum') || allowedTo('tp_articles'))) {
			require_once SOURCEDIR . '/TPPublication.php';
			tp_load_publication_editor();
		}
		do_subaction($tpsub);
	}
	elseif (isset($_GET['blktype']) || isset($_GET['addblock']) || isset($_GET['blockon']) || isset($_GET['blockoff']) || isset($_GET['blockleft']) || isset($_GET['blockright']) || isset($_GET['blockcenter']) || isset($_GET['blocktop']) || isset($_GET['blockbottom']) || isset($_GET['blockfront']) || isset($_GET['blocklower']) || isset($_GET['blockdelete']) || isset($_GET['addpos']) || isset($_GET['subpos'])) {
		if (allowedTo('tp_blocks')) {
			$context['TPortal']['subaction'] = $tpsub = 'blocks';
			do_blocks($tpsub);
		}
		else {
			fatal_error($txt['tp-noadmin'], false);
		}
	}
	elseif (isset($_GET['linkon']) || isset($_GET['linkoff']) || isset($_GET['linkedit']) || isset($_GET['linkdelete']) || isset($_GET['linkdelete'])) {
		if (allowedTo('tp_blocks')) {
			$context['TPortal']['subaction'] = $tpsub = 'linkmanager';
			do_menus($tpsub);
		}
		else {
			fatal_error($txt['tp-noadmin'], false);
		}
	}
	elseif (isset($_GET['catdelete']) || isset($_GET['artfeat']) || isset($_GET['artfront']) || isset($_GET['artdelete']) || isset($_GET['arton']) || isset($_GET['artoff']) || isset($_GET['artsticky']) || isset($_GET['artlock']) || isset($_GET['catcollapse'])) {
		if (allowedTo('tp_articles')) {
			$context['TPortal']['subaction'] = $tpsub = 'articles';
			do_articles($tpsub);
		}
		else {
			fatal_error($txt['tp-noadmin'], false);
		}
	}
	else {
		$context['TPortal']['subaction'] = $tpsub = 'overview';
		do_admin($tpsub);
	}

	// done with all POST values, go to the correct screen
	$context['TPortal']['subtabs'] = '';
	if (in_array($tpsub, ['articles', 'articlepublications', 'addarticle_php', 'addarticle_html', 'addarticle_bbc', 'addarticle_import', 'strays', 'submission']) && allowedTo('tp_articles')) {
		$context['TPortal']['subtabs'] = [
			'articles' => [
				'lang' => true,
				'text' => 'tp-articles',
				'url' => $scripturl . '?action=tpadmin;sa=articles',
				'active' => ($context['TPortal']['subaction'] == 'articles' || $context['TPortal']['subaction'] == 'editarticle') && $context['TPortal']['subaction'] != 'strays',
			],
			'articlepublications' => [
				'lang' => true,
				'text' => 'tp-block-publications',
				'url' => $scripturl . '?action=tpadmin;sa=articlepublications',
				'active' => $tpsub === 'articlepublications',
			],
			'articles_nocat' => [
				'lang' => true,
				'text' => 'tp-uncategorised',
				'url' => $scripturl . '?action=tpadmin;sa=articles;sa=strays',
				'active' => $context['TPortal']['subaction'] == 'strays',
			],
			'submissions' => [
				'lang' => true,
				'text' => 'tp-submissions',
				'url' => $scripturl . '?action=tpadmin;sa=articles;sa=submission',
				'active' => $context['TPortal']['subaction'] == 'submission',
			],
			'addarticle' => [
				'lang' => true,
				'text' => 'tp-tabs2',
				'url' => $scripturl . '?action=tpadmin;sa=addarticle_html' . (isset($_GET['cu']) ? ';cu=' . $_GET['cu'] : ''),
				'active' => $context['TPortal']['subaction'] == 'addarticle_html',
			],
			'addarticle_bbc' => [
				'lang' => true,
				'text' => 'tp-addbbc',
				'url' => $scripturl . '?action=tpadmin;sa=addarticle_bbc' . (isset($_GET['cu']) ? ';cu=' . $_GET['cu'] : ''),
				'active' => $context['TPortal']['subaction'] == 'addarticle_bbc',
			],
			'addarticle_php' => [
				'lang' => true,
				'text' => 'tp-tabs3',
				'url' => $scripturl . '?action=tpadmin;sa=addarticle_php' . (isset($_GET['cu']) ? ';cu=' . $_GET['cu'] : ''),
				'active' => $context['TPortal']['subaction'] == 'addarticle_php',
			],
			'article_import' => [
				'lang' => true,
				'text' => 'tp-addimport',
				'url' => $scripturl . '?action=tpadmin;sa=addarticle_import' . (isset($_GET['cu']) ? ';cu=' . $_GET['cu'] : ''),
				'active' => $context['TPortal']['subaction'] == 'addarticle_import',
			],
		];
		if (!allowedTo('admin_forum')) {
			unset($context['TPortal']['subtabs']['addarticle_php'], $context['TPortal']['subtabs']['article_import']);
		}
	}
	elseif (in_array($tpsub, ['categories', 'addcategory', 'clist']) && allowedTo('tp_articles')) {
		$context['TPortal']['subtabs'] = [
			'categories' => [
				'lang' => true,
				'text' => 'tp-categories',
				'url' => $scripturl . '?action=tpadmin;sa=categories',
				'active' => $tpsub == 'categories',
			],
			'addcategory' => [
				'lang' => true,
				'text' => 'tp-addcategory',
				'url' => $scripturl . '?action=tpadmin;sa=addcategory',
				'active' => $tpsub == 'addcategory',
			],
			'clist' => [
				'lang' => true,
				'text' => 'tp-tabs11',
				'url' => $scripturl . '?action=tpadmin;sa=clist',
				'active' => $tpsub == 'clist',
			],
		];
	}
	elseif (in_array($tpsub, ['blocks']) && allowedTo('tp_blocks')) {
		$context['TPortal']['subtabs'] = [
			'blocks' => [
				'lang' => true,
				'text' => 'tp-blocks',
				'url' => $scripturl . '?action=tpadmin;sa=blocks',
				'active' => $tpsub == 'blocks' && !isset($_GET['overview']) && !isset($_GET['publication']) && !isset($_GET['addblock']),
			],
			'blockoverview' => [
				'lang' => true,
				'text' => 'tp-blockoverview',
				'url' => $scripturl . '?action=tpadmin;sa=blocks;overview',
				'active' => $tpsub == 'blocks' && isset($_GET['overview']) && !isset($_GET['publication']),
			],
			'blockpublications' => [
				'lang' => true,
				'text' => 'tp-block-publications',
				'url' => $scripturl . '?action=tpadmin;sa=blocks;publication',
				'active' => isset($_GET['publication']),
			],
			'addblock' => [
				'lang' => true,
				'text' => 'tp-addblock',
				'url' => $scripturl . '?action=tpadmin;addblock=;' . $context['session_var'] . '=' . $context['session_id'] . '',
				'active' => $tpsub == 'blocks' && isset($_GET['addblock']),
			],
		];
	}
	elseif (in_array($tpsub, ['menubox', 'addmenu']) && allowedTo('tp_blocks')) {
		$context['TPortal']['subtabs'] = [
			'menumanager' => [
				'lang' => true,
				'text' => 'tp-menumanager',
				'url' => $scripturl . '?action=tpadmin;sa=menubox',
				'active' => $tpsub == 'menubox',
			],
		];
	}

	if (array_search('tpadm', $context['template_layers']) === false) {
		// TP Admin menu layer
		$context['template_layers'][] = 'tpadm';
		// Shows subtab layer above for admin submenu links
		$context['template_layers'][] = 'subtab';
	}

	if ($tpsub === 'credits') {
		require_once SOURCEDIR . '/TPhelp.php';
		tp_load_credits_template();
	}
	else {
		loadTemplate('TPortalAdmin');
	}
	TPadminIndex($tpsub);

	call_integration_hook('integrate_tp_post_admin_subactions');
}

/* ******************************************************************************************************************** */
function do_subaction($tpsub)
{
	global $context, $txt;

	if (in_array($tpsub, ['addarticle_html', 'addarticle_bbc', 'addarticle_php', 'addarticle_import'], true)) {
		isAllowedTo('tp_articles');
		do_articles();
	}
	elseif ($tpsub === 'articlepublications') {
		isAllowedTo('tp_articles');
		require_once SOURCEDIR . '/TPArticle.php';
		tp_prepare_article_publications();
	}
	elseif (in_array($tpsub, ['articles', 'strays', 'categories', 'addcategory', 'submission', 'artsettings', 'clist']) && allowedTo(['tp_articles', 'tp_editownarticle'])) {
		do_articles();
	}
	elseif (in_array($tpsub, ['blocks', 'panels']) && (allowedTo('tp_blocks'))) {
		if ($tpsub === 'panels') {
			$tabs = panelAdminSettings();
			$tab = $_GET['panel_tab'] ?? 'general';
			$context['TPortal']['panel_tabs'] = array_keys($tabs);
			$context['TPortal']['panel_tab'] = is_string($tab) && isset($tabs[$tab]) ? $tab : 'general';
		}
		do_blocks();
	}
	elseif (in_array($tpsub, ['menubox', 'addmenu']) && (allowedTo('tp_blocks'))) {
		do_menus();
	}
	elseif (in_array($tpsub, ['frontpage', 'overview', 'credits', 'permissions']) && (allowedTo('tp_settings'))) {
		do_admin($tpsub);
	}
	elseif ($tpsub == 'settings' && (allowedTo('tp_settings'))) {
		do_admin('settings');
	}
	elseif (!$context['user']['is_admin']) {
		fatal_error($txt['tp-noadmin'], false);
	}
	else {
		redirectexit('action=tpadmin');
	}
}

function do_blocks()
{
	require_once SOURCEDIR . '/TPBlock.php';
	adminBlocks();
}

function tp_upload_menu_icon()
{
	global $boarddir;

	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
		http_response_code(405);
		exit;
	}
	checkSession('post');
	isAllowedTo('tp_blocks');

	$file = $_FILES['image'] ?? [];
	if (in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
		|| (is_int($file['size'] ?? null) && $file['size'] > TP_MENU_ICON_MAX_KB * 1024)) {
		http_response_code(413);
		exit;
	}
	if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_string($file['name'] ?? null)) {
		http_response_code(400);
		exit;
	}

	$directory = $boarddir . '/tp-images/menuicons';
	$upload = TPUpload::getInstance();
	$upload->set_max_file_size(TP_MENU_ICON_MAX_KB);
	$filename = $upload->upload_image_file($file['tmp_name'], $directory, 'menu', $file['name'], 16);
	if ($filename === false) {
		http_response_code($upload->get_error(true) === 103 ? 413 : 400);
		exit;
	}

	header('Content-Type: application/json; charset=UTF-8');
	echo json_encode(['filename' => $filename, 'url' => TPUtil::menuIconUrl($filename)]);
	exit;
}

function do_menus()
{
	global $txt, $context, $scripturl, $smcFunc, $settings, $boarddir;
	TPadd_linktree($scripturl . '?action=tpadmin;sa=menubox', $txt['tp-menumanager']);

	if ($context['TPortal']['subaction'] === 'addmenu' && isset($_GET['fullmenu'])) {
		redirectexit('action=tpadmin;sa=menubox');
	}

	$mid = isset($_GET['mid']) && is_numeric($_GET['mid']) ? $_GET['mid'] : 0;
	// first check any link stuff
	if (isset($_GET['linkon'])) {
		checksession('get');
		$what = is_numeric($_GET['linkon']) ? $_GET['linkon'] : 0;

		if ($what > 0) {
			$smcFunc['db_query'](
				'',
				'
				UPDATE {db_prefix}tp_variables
				SET value5 = {int:val5}
				WHERE id = {int:varid}',
				['val5' => 0, 'varid' => $what]
			);
			updateSettings(['settings_updated' => time()]);
		}
		redirectexit('action=tpadmin;sa=menubox;mid=' . $mid);
	}
	elseif (isset($_GET['linkoff'])) {
		checksession('get');
		$what = is_numeric($_GET['linkoff']) ? $_GET['linkoff'] : '0';

		if ($what > 0) {
			$smcFunc['db_query'](
				'',
				'
				UPDATE {db_prefix}tp_variables
				SET value5 = {int:val5}
				WHERE id = {int:varid}',
				['val5' => 1, 'varid' => $what]
			);
			updateSettings(['settings_updated' => time()]);
		}

		redirectexit('action=tpadmin;sa=menubox;mid=' . $mid);
	}
	elseif (isset($_GET['linkdelete'])) {
		checksession('get');
		$what = filter_var($_GET['linkdelete'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

		if ($what !== false) {
			if (tp_is_protected_menu_item_by_id($what)) {
				fatal_lang_error('tp-menu-protected', false);
			}
			if (!$smcFunc['db_transaction']('begin')) {
				fatal_lang_error('tp-menu-delete-failed', false);
			}

			try {
				$deleted = $smcFunc['db_query']('', '
					DELETE FROM {db_prefix}tp_variables
					WHERE id = {int:id} AND type = {string:type}',
					['id' => $what, 'type' => 'menubox']
				);
				if ($deleted === false) {
					throw new \RuntimeException();
				}
				if ($smcFunc['db_affected_rows']() > 0) {
					$updated = $smcFunc['db_query']('', '
						UPDATE {db_prefix}tp_variables
						SET value5 = {int:off}
						WHERE type = {string:type} AND subtype2 = 0 AND value7 = {string:parent} AND value5 = {int:active}',
						['off' => 1, 'type' => 'menubox', 'parent' => 'child:item:' . $what, 'active' => 0]
					);
					if ($updated === false) {
						throw new \RuntimeException();
					}
				}
				if (!$smcFunc['db_transaction']('commit')) {
					throw new \RuntimeException();
				}
			}
			catch (\Throwable $error) {
				$smcFunc['db_transaction']('rollback');
				fatal_lang_error('tp-menu-delete-failed', false);
			}
		}

		updateSettings(['settings_updated' => time()]);
		$returnToOverview = isset($_GET['fullmenu']) || !isset($_GET['mid']);
		redirectexit('action=tpadmin;sa=menubox' . ($returnToOverview ? '' : ';mid=' . $mid));
	}

	$context['TPortal']['menubox'] = [];
	$context['TPortal']['editmenuitem'] = [];
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT * FROM {db_prefix}tp_variables
		WHERE type = {string:type}
		ORDER BY subtype ASC',
		['type' => 'menubox']
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			if ($row['value5'] == '-1') {
				$p = 'off';
				$status = '1';
			}
			else {
				$status = '0';
				$p = $row['value5'];
			}
			$mtype = substr($row['value3'], 0, 4);
			$idtype = substr($row['value3'], 4);

			if ($mtype != 'cats' && $mtype != 'arti' && $mtype != 'head' && $mtype != 'spac' && $mtype != 'menu') {
				$mtype = 'link';
				$idtype = $row['value3'];
			}
			elseif ($mtype == 'menu') {
				$idtype = substr($row['value3'], 4);
				$menuicon = $row['value8'];
			}

			if ($row['value2'] == '') {
				$newlink = '0';
			}
			else {
				$newlink = $row['value2'];
			}

			if ($mtype == 'head') {
				$mtype = 'head';
				$idtype = $row['value1'];
			}

			$context['TPortal']['menubox'][$row['subtype2']][] = [
				'id' => $row['id'],
				'menuID' => $row['subtype2'],
				'name' => $row['value1'],
				'pos' => $p,
				'type' => $mtype,
				'IDtype' => $idtype,
				'protected' => tp_is_protected_menu_item($row),
				'destination_type' => $mtype === 'menu' ? ($row['value4'] === 'url' ? 'link' : tp_menu_destination($idtype)[0]) : $mtype,
				'off' => $row['value5'],
				'sub' => $row['value4'],
				'position' => $row['value7'],
				'menuicon' => $row['value8'],
				'menuicon_url' => !empty($row['value8']) && $mtype === 'menu' ? TPUtil::menuIconUrl($row['value8']) : '',
				'subtype' => $row['subtype'],
				'newlink' => $newlink,
			];
			if ($context['TPortal']['subaction'] == 'linkmanager') {
				$menuid = (int) ($_GET['linkedit'] ?? 0);
				if ($menuid == $row['id']) {
					$menuSettings = TPUtil::menuItemSettings($row['value9']);
					$context['TPortal']['editmenuitem'] = [
						'id' => $row['id'],
						'menuID' => $row['subtype2'],
						'name' => $row['value1'],
						'pos' => $p,
						'type' => $mtype,
						'IDtype' => $idtype,
						'off' => $status,
						'sub' => $row['value4'],
						'position' => $row['value7'],
						'menuicon' => $row['value8'],
						'subtype' => $row['subtype'],
						'protected' => tp_is_protected_menu_item($row),
						'visibility_groups' => explode(',', $menuSettings['groups']),
						'language_titles' => $menuSettings['titles'],
						'newlink' => $newlink,
					];
				}
			}
		}
		$smcFunc['db_free_result']($request);
	}

	$request = $smcFunc['db_query'](
		'',
		'
		SELECT * FROM {db_prefix}tp_variables
		WHERE type = {string:type}
		ORDER BY value1 ASC',
		['type' => 'menus']
	);
	$context['TPortal']['menus'] = [];
	$context['TPortal']['menus'][0] = [
		'id' => 0,
		'name' => $txt['tp-internalmenu'],
	];

	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$context['TPortal']['menus'][$row['id']] = [
				'id' => $row['id'],
				'name' => $row['value1'],
			];
		}
	}

	if (($context['TPortal']['subaction'] === 'menubox' && isset($_GET['mid']) && $mid == 0) || !empty($context['TPortal']['editmenuitem'])) {
		$context['TPortal']['smf_menu_buttons'] = array_filter(
			$context['TPortal']['menubox'][0] ?? [],
			static function ($item) {
				return $item['type'] === 'menu';
			}
		);
	}


	get_articles();
	// collect categories
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT	id, value1 as name, value2 as parent
		FROM {db_prefix}tp_variables
		WHERE type = {string:type}',
		['type' => 'category']
	);

	$context['TPortal']['editcats'] = [];
	$allsorted = [];
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$row['indent'] = 0;
			$allsorted[$row['id']] = $row;
		}
		$smcFunc['db_free_result']($request);
		if (count($allsorted) > 1) {
			$context['TPortal']['editcats'] = chain('id', 'parent', 'name', $allsorted);
		}
		else {
			$context['TPortal']['editcats'] = $allsorted;
		}
	}
	// add to linktree
	if (isset($_GET['mid'])) {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=menubox;mid=' . $_GET['mid'], $context['TPortal']['menus'][$_GET['mid']]['name']);
	}
	elseif (!empty($context['TPortal']['editmenuitem'])) {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=menubox;mid=' . $context['TPortal']['editmenuitem']['menuID'], $context['TPortal']['menus'][$context['TPortal']['editmenuitem']['menuID']]['name']);
		TPadd_linktree($scripturl . '?action=tpadmin;linkedit=' . $_GET['linkedit'], $context['TPortal']['editmenuitem']['name']);
	}
	$context['TPortal']['smf_menu_parents'] = [];
	foreach ($context['TPortal']['menubox'][0] ?? [] as $button) {
		if ($button['type'] === 'menu' && strpos($button['position'], 'child:') !== 0) {
			$context['TPortal']['smf_menu_parents']['item:' . $button['id']] = $button['name'];
		}
	}

	if ($context['TPortal']['subaction'] === 'addmenu' || !empty($context['TPortal']['editmenuitem'])) {
		get_langfiles();
		$context['TPortal']['menu_title_languages'] = count($context['TPortal']['langfiles']) > 1 ? $context['TPortal']['langfiles'] : [];
		$context['TPortal']['menu_membergroups'] = tp_menu_membergroups();
		$context['TPortal']['menu_action_groups'] = tp_menu_action_groups($context['TPortal']['menu_membergroups']);
		$context['TPortal']['menu_downloads'] = ['dlitem' => [], 'dlcat' => []];
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT id, name, type
			FROM {db_prefix}tp_dlmanager
			WHERE type = {string:category}
				OR (type = {string:item} AND category > 0 AND subitem = 0)
			ORDER BY name, id',
			['category' => 'dlcat', 'item' => 'dlitem']
		);
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$context['TPortal']['menu_downloads'][$row['type']][] = $row;
		}
		$smcFunc['db_free_result']($request);


		$iconsDir = $boarddir . '/tp-images/menuicons';
		$icons = [];
		foreach (is_dir($iconsDir) ? (scandir($iconsDir, SCANDIR_SORT_NONE) ?: []) : [] as $filename) {
			if (TPUtil::menuIconFilename($filename) === $filename && is_file($iconsDir . '/' . $filename)) {
				$icons[] = $filename;
			}
		}

		natcasesort($icons);
		$context['TPortal']['menu_icons'] = [];
		foreach ($icons as $icon) {
			$context['TPortal']['menu_icons'][$icon] = TPUtil::menuIconUrl($icon);
		}


		$menuScript = '/scripts/tinyportal/TPMenuItem.js';
		$menuScriptPath = $settings['default_theme_dir'] . $menuScript;
		$menuScriptVersion = is_file($menuScriptPath) ? (filemtime($menuScriptPath) ?: TPVERSION) : TPVERSION;
		loadJavaScriptFile($settings['default_theme_url'] . $menuScript . '?v=' . $menuScriptVersion, ['external' => true, 'defer' => true], 'tp_menu_item');
		if ($context['TPortal']['subaction'] === 'addmenu') {
			TPadd_linktree($scripturl . '?action=tpadmin;sa=addmenu', $txt['tp-addmenuitem']);
		}
		else {
			$item = &$context['TPortal']['editmenuitem'];
			$item['menuicon'] = TPUtil::menuIconFilename($item['menuicon']);
			if ($item['type'] === 'menu' || $item['type'] === 'link') {
				[$item['type'], $item['IDtype']] = $item['sub'] === 'url' ? ['link', $item['IDtype']] : tp_menu_destination($item['IDtype']);
			}
			unset($item);
		}
	}
}

// articles
function tp_is_protected_menu_item(array $row): bool
{
	return $row['type'] === 'menubox' && (int) $row['subtype2'] === 0
		&& strpos((string) $row['value3'], 'menu') === 0
		&& strpos((string) $row['value7'], 'child:') !== 0
		&& ($row['subtype'] === TP_PROTECTED_MENU_SUBTYPE || strcasecmp((string) $row['value1'], 'TinyPortal') === 0);
}

function tp_is_protected_menu_item_by_id(int $id): bool
{
	global $smcFunc;

	$request = $smcFunc['db_query']('', '
		SELECT type, subtype, subtype2, value1, value3, value7
		FROM {db_prefix}tp_variables
		WHERE id = {int:id} AND type = {string:type}
		LIMIT 1',
		['id' => $id, 'type' => 'menubox']
	);
	if ($request === false) {
		fatal_lang_error('tp-menu-protected-check-failed', false);
	}
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	return $row && tp_is_protected_menu_item($row);
}

function tp_menu_membergroups(): array
{
	global $txt;

	return array_merge([
		['id' => -1, 'name' => $txt['tp-guests']],
		['id' => 0, 'name' => $txt['tp-ungroupedmembers']],
	], get_grps(true, false));
}

function tp_menu_actions()
{
	return TPUtil::menuActions();
}

function tp_menu_action_groups(array $groups): array
{
	global $smcFunc;

	$actions = tp_menu_actions();
	$permissions = [];
	foreach ($actions as $action) {
		$permissions = array_merge($permissions, $action[2]);
	}

	$request = $smcFunc['db_query']('', '
		SELECT id_group, permission, add_deny
		FROM {db_prefix}permissions
		WHERE permission IN ({array_string:permissions})',
		['permissions' => array_values(array_unique($permissions))]
	);
	$grants = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		if (!empty($row['add_deny'])) {
			$grants[$row['id_group']][$row['permission']] = true;
		}
	}
	$smcFunc['db_free_result']($request);

	$allowed = [];
	foreach ($actions as $type => $action) {
		$allowed[$type] = [];
		foreach ($groups as $group) {
			$id = (int) $group['id'];
			if ($id === 1 || (($action[3] ?? '') !== 'member' || $id !== -1)
				&& (!$action[2] || array_intersect($action[2], array_keys($grants[$id] ?? [])))) {
				$allowed[$type][] = $id;
			}
		}
	}

	return $allowed;
}

function tp_menu_destination($url)
{
	global $scripturl;

	if ($url === ':separator') {
		return ['separator', ''];
	}

	$query = strpos($url, $scripturl . '?') === 0 ? substr($url, strlen($scripturl)) : $url;
	$type = TPUtil::menuActionType($url);
	if ($type !== null) {
		return [$type, ''];
	}

	$routes = [
		'?page=' => 'arti',
		'?cat=' => 'cats',
		'?action=tportal;sa=download;dl=item' => 'dlitem',
		'?action=tportal;sa=download;dl=cat' => 'dlcat',
	];
	foreach ($routes as $route => $type) {
		if (preg_match('~^' . preg_quote($route, '~') . '([1-9][0-9]*)$~D', $query, $match)) {
			return [$type, $match[1]];
		}
	}

	return ['link', $url];
}

function tp_order_smf_menu_rows(array $items, array $menuButtons)
{
	$mainItems = [];
	$children = [];
	foreach ($items as $item) {
		$position = (string) $item['position'];
		if (strpos($position, 'child:') === 0) {
			$children[substr($position, 6)][$item['id']] = $item;
		}
		else {
			$mainItems['item:' . $item['id']] = $item;
		}
	}

	// Follow SMF's final menu order for visible buttons, using database IDs for custom parents.
	$order = [];
	$visible = [];
	foreach ($menuButtons as $key => $button) {
		$itemKey = isset($button['tp_menu_item_id']) ? 'item:' . $button['tp_menu_item_id'] : $key;
		$order[] = $itemKey;
		$visible[$key] = $itemKey;
	}

	// Include inactive items at their configured placement where the anchor still exists.
	foreach ($mainItems as $key => $item) {
		if (in_array($key, $order, true)) {
			continue;
		}
		$anchor = $visible[$item['position']] ?? $item['position'];
		$index = array_search($anchor, $order, true);
		array_splice($order, $index === false ? count($order) : $index + 1, 0, [$key]);
	}

	$rows = [];
	foreach (array_unique($order) as $key) {
		if (isset($mainItems[$key])) {
			$rows[] = $mainItems[$key];
		}
		elseif (isset($children[$key])) {
			$rows[] = ['heading' => strip_tags($menuButtons[$key]['title'] ?? $key)];
		}

		if (isset($children[$key])) {
			$rows = array_merge($rows, array_values(TPUtil::orderMenuChildren($children[$key])));
			unset($children[$key]);
		}
	}

	// Items with an unavailable parent must remain accessible for editing.
	foreach ($children as $siblings) {
		$rows = array_merge($rows, array_values(TPUtil::orderMenuChildren($siblings)));
	}

	return $rows;
}

function tp_menu_item_navigation(array $item): array
{
	global $context;

	$mid = (int) $item['menuID'];
	$rows = $mid === 0
		? tp_order_smf_menu_rows($context['TPortal']['smf_menu_buttons'] ?? [], $context['menu_buttons'] ?? [])
		: ($context['TPortal']['menubox'][$mid] ?? []);
	$ids = array_map('intval', array_column($rows, 'id'));
	$index = array_search((int) $item['id'], $ids, true);
	if ($index === false) {
		return [];
	}

	return [
		'previous' => $ids[$index - 1] ?? null,
		'next' => $ids[$index + 1] ?? null,
	];
}

function do_articles()
{
	global $context, $txt, $settings, $boardurl, $scripturl, $smcFunc;

	if (allowedTo('tp_articles') == false) {
		if (allowedTo('tp_editownarticle') && isset($_GET['sa']) && substr($_GET['sa'], 0, 11) == 'editarticle') {
			$article = TPUtil::filter('article', 'get', 'string');
			$request = $smcFunc['db_query'](
				'',
				'
		        SELECT id FROM {db_prefix}tp_articles
		        WHERE id = {int:article_id}
                AND author_id = {int:member_id} AND locked = 0',
				[
					'article_id' => $article,
					'member_id' => $context['user']['id']
				]
			);
			if ($smcFunc['db_num_rows']($request) == 0) {
				fatal_error($txt['tp-noadmin'], false);
			}
			$smcFunc['db_free_result']($request);
		}
		else {
			fatal_error($txt['tp-noadmin'], false);
		}
	}

	// do an update of stray articles and categories
	$acats = [];
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id FROM {db_prefix}tp_variables
		WHERE type = {string:type}',
		['type' => 'category']
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$acats[] = $row['id'];
		}
		$smcFunc['db_free_result']($request);
	}
	if (count($acats) > 0) {
		$smcFunc['db_query'](
			'',
			'
			UPDATE {db_prefix}tp_variables
			SET value2 = {int:val2}
			WHERE type = {string:type}
			AND value2 NOT IN ({array_string:value2})',
			['val2' => 0, 'type' => 'category', 'value2' => $acats]
		);
		$smcFunc['db_query'](
			'',
			'
			UPDATE {db_prefix}tp_articles
			SET category = {int:cat}
			WHERE category NOT IN({array_int:category})
			AND category > 0',
			['cat' => 0, 'category' => $acats]
		);
	}

	require_once SOURCEDIR . '/TPArticle.php';
	if (allowedTo('tp_articles')) {
		articleAjax();
	}

	// for the non-category articles, do a count.
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT COUNT(*) as total
		FROM {db_prefix}tp_articles
		WHERE category = 0 OR category = 9999'
	);

	$row = $smcFunc['db_fetch_assoc']($request);
	$context['TPortal']['total_nocategory'] = $row['total'];
	$smcFunc['db_free_result']($request);

	// for the submissions too
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT COUNT(*) as total
		FROM {db_prefix}tp_articles
		WHERE approved = 0'
	);

	$row = $smcFunc['db_fetch_assoc']($request);
	$context['TPortal']['total_submissions'] = $row['total'];
	$smcFunc['db_free_result']($request);

	// we are on categories screen
	if (in_array($context['TPortal']['subaction'], ['categories', 'addcategory', 'clist'])) {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=categories', $txt['tp-categories']);
		// first check if we simply want to copy or set as child
		if (isset($_GET['cu']) && is_numeric($_GET['cu'])) {
			$ccat = $_GET['cu'];
			if (isset($_GET['copy'])) {
				checkSession('get');
				$request = $smcFunc['db_query'](
					'',
					'
					SELECT * FROM {db_prefix}tp_variables
					WHERE id = {int:varid}',
					['varid' => $ccat]
				);
				if ($smcFunc['db_num_rows']($request) > 0) {
					$row = $smcFunc['db_fetch_assoc']($request);
					$row['value1'] .= $txt['tp-copystring'];
					$smcFunc['db_free_result']($request);
					$smcFunc['db_insert'](
						'insert',
						'{db_prefix}tp_variables',
						[
							'value1' => 'string',
							'value2' => 'string',
							'value3' => 'string',
							'type' => 'string',
							'value4' => 'string',
							'value5' => 'int',
							'subtype' => 'string',
							'value7' => 'string',
							'value8' => 'string',
							'subtype2' => 'int'
						],
						[
							(isset($row['value1']) ? $row['value1'] : ''),
							(isset($row['id']) ? $row['id'] : ''),
							(isset($row['value3']) ? $row['value3'] : ''),
							(isset($row['type']) ? $row['type'] : ''),
							(isset($row['value4']) ? $row['value4'] : ''),
							(isset($row['value5']) ? $row['value5'] : ''),
							(isset($row['subtype']) ? $row['subtype'] : ''),
							(isset($row['value7']) ? $row['value7'] : ''),
							(isset($row['value8']) ? $row['value8'] : ''),
							(isset($row['subtype2']) ? $row['subtype2'] : '')
						],
						['id']
					);
				}
				redirectexit('action=tpadmin;sa=categories');
			}
			elseif (isset($_GET['child'])) {
				checkSession('get');
				$request = $smcFunc['db_query'](
					'',
					'
					SELECT * FROM {db_prefix}tp_variables
					WHERE id = {int:varid}',
					['varid' => $ccat]
				);
				if ($smcFunc['db_num_rows']($request) > 0) {
					$row = $smcFunc['db_fetch_assoc']($request);
					$row['value1'] .= $txt['tp-copystring'];
					$smcFunc['db_free_result']($request);
					$smcFunc['db_insert'](
						'INSERT',
						'{db_prefix}tp_variables',
						[
							'value1' => 'string',
							'value2' => 'string',
							'value3' => 'string',
							'type' => 'string',
							'value4' => 'string',
							'value5' => 'int',
							'subtype' => 'string',
							'value7' => 'string',
							'value8' => 'string',
							'subtype2' => 'int'
						],
						[
							(isset($row['value1']) ? $row['value1'] : ''),
							(isset($row['id']) ? $row['id'] : ''),
							(isset($row['value3']) ? $row['value3'] : ''),
							(isset($row['type']) ? $row['type'] : ''),
							(isset($row['value4']) ? $row['value4'] : ''),
							(isset($row['value5']) ? $row['value5'] : ''),
							(isset($row['subtype']) ? $row['subtype'] : ''),
							(isset($row['value7']) ? $row['value7'] : ''),
							(isset($row['value8']) ? $row['value8'] : ''),
							(isset($row['subtype2']) ? $row['subtype2'] : '')
						],
						['id']
					);
				}
				redirectexit('action=tpadmin;sa=categories');
			}
			// guess we only want the category then
			else {
				// get membergroups
				get_grps();
				$context['html_headers'] .= '
			<script type="text/javascript"><!-- // --><![CDATA[
				function changeIllu(node,name)
				{
					node.src = \'' . $boardurl . '/tp-files/tp-articles/illustrations/\' + name;
				}
			// ]]></script>';

				$request = $smcFunc['db_query'](
					'',
					'
					SELECT * FROM {db_prefix}tp_variables
					WHERE id = {int:varid} LIMIT 1',
					['varid' => $ccat]
				);
				if ($smcFunc['db_num_rows']($request) > 0) {
					$row = $smcFunc['db_fetch_assoc']($request);
					$o = explode('|', $row['value7']);
					foreach ($o as $t => $opt) {
						$b = explode('=', $opt);
						if (isset($b[1])) {
							$row[$b[0]] = $b[1];
						}
					}
					$smcFunc['db_free_result']($request);
					$check = ['layout', 'catlayout', 'toppanel', 'bottompanel', 'leftpanel', 'rightpanel', 'centerpanel', 'lowerpanel', 'showchild'];
					foreach ($check as $c => $ch) {
						if (!isset($row[$ch])) {
							$row[$ch] = 0;
						}
					}
					$context['TPortal']['editcategory'] = $row;
				}
				// fetch all categories and subcategories
				$request = $smcFunc['db_query'](
					'',
					'
					SELECT	id, value1 as name, value2 as parent, value3, value4,
						value5, subtype, value7, value8, subtype2
					FROM {db_prefix}tp_variables
					WHERE type = {string:type}',
					['type' => 'category']
				);

				$context['TPortal']['editcats'] = [];
				$allsorted = [];
				$alcats = [];
				if ($smcFunc['db_num_rows']($request) > 0) {
					while ($row = $smcFunc['db_fetch_assoc']($request)) {
						$row['indent'] = 0;
						$allsorted[$row['id']] = $row;
						$alcats[] = $row['id'];
					}
					$smcFunc['db_free_result']($request);
					if (count($allsorted) > 1) {
						$context['TPortal']['editcats'] = chain('id', 'parent', 'name', $allsorted);
					}
					else {
						$context['TPortal']['editcats'] = $allsorted;
					}
				}
				TPadd_linktree($scripturl . '?action=tpadmin;sa=categories;cu=' . $ccat, $txt['tp-editcategory']);
			}
			return;
		}

		// fetch all categories and subcategories
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT id, value1 as name, value2 as parent, value3, value4,
				value5, subtype, value7, value8, subtype2
			FROM {db_prefix}tp_variables
			WHERE type = {string:type}',
			['type' => 'category']
		);

		$context['TPortal']['editcats'] = [];
		$allsorted = [];
		$alcats = [];
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$row['indent'] = 0;
				$allsorted[$row['id']] = $row;
				$alcats[] = $row['id'];
			}
			$smcFunc['db_free_result']($request);
			if (count($allsorted) > 1) {
				$context['TPortal']['editcats'] = chain('id', 'parent', 'name', $allsorted);
			}
			else {
				$context['TPortal']['editcats'] = $allsorted;
			}
		}
		// get the filecount as well
		if (count($alcats) > 0) {
			$request = $smcFunc['db_query'](
				'',
				'
				SELECT	art.category as id, COUNT(art.id) as files
				FROM {db_prefix}tp_articles as art
				WHERE art.category IN ({array_int:cats})
				GROUP BY art.category',
				['cats' => $alcats]
			);

			$context['TPortal']['cats_count'] = [];
			if ($smcFunc['db_num_rows']($request) > 0) {
				while ($row = $smcFunc['db_fetch_assoc']($request)) {
					$context['TPortal']['cats_count'][$row['id']] = $row['files'];
				}
				$smcFunc['db_free_result']($request);
			}
		}
		if ($context['TPortal']['subaction'] == 'addcategory') {
			TPadd_linktree($scripturl . '?action=tpadmin;sa=addcategory', $txt['tp-addcategory']);
		}
		if ($context['TPortal']['subaction'] == 'clist') {
			TPadd_linktree($scripturl . '?action=tpadmin;sa=clist', $txt['tp-tabs11']);
		}

		return;
	}
	TPadd_linktree($scripturl . '?action=tpadmin;sa=articles', $txt['tp-articles']);
	// are we inside a category?
	if (isset($_GET['cu']) && is_numeric($_GET['cu'])) {
		$where = $_GET['cu'];
	}
	// show the no category articles?
	if (isset($_GET['sa']) && $_GET['sa'] == 'strays') {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=strays', $txt['tp-uncategorised']);
		$show_nocategory = true;
	}

	// submissions?
	if (isset($_GET['sa']) && $_GET['sa'] == 'submission') {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=submission', $txt['tp-submissions']);
		$show_submission = true;
	}

	// single article?
	if (isset($_GET['sa']) && substr($_GET['sa'], 0, 11) == 'editarticle') {
		$whatarticle = TPUtil::filter('article', 'get', 'string');
		TPadd_linktree($scripturl . '?action=tpadmin;sa=' . $_GET['sa'] . ';article=' . $whatarticle, $txt['tp-editarticle']);
	}
	// are we starting a new one?
	if (isset($_GET['sa']) && substr($_GET['sa'], 0, 11) == 'addarticle_') {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=' . $_GET['sa'], $txt['tp-addarticle']);
		$context['TPortal']['editarticle'] = [
			'id' => '',
			'date' => time(),
			'body' => '',
			'intro' => '',
			'useintro' => 0,
			'category' => !empty($_GET['cu']) ? $_GET['cu'] : 0,
			'frontpage' => 1,
			'author_id' => $context['user']['id'],
			'subject' => '',
			'author' => $context['user']['name'],
			'frame' => 'theme',
			'approved' => 0,
			'off' => 1,
			'options' => 'date,title,author,linktree,top,cblock,rblock,lblock,bblock,tblock,lbblock,category,catlist,comments,commentallow,commentupshrink,views,rating,ratingallow,avatar,inherit,social,nofrontsetting',
			'parse' => 0,
			'comments' => 0,
			'comments_var' => '',
			'views' => 0,
			'rating' => 0,
			'voters' => '',
			'id_theme' => 0,
			'shortname' => '',
			'sticky' => 0,
			'fileimport' => '',
			'topic' => 0,
			'locked' => 0,
			'illustration' => '',
			'headers' => '',
			'type' => substr($_GET['sa'], 11),
			'featured' => 0,
			'real_name' => $context['user']['name'],
			'author_id' => $context['user']['id'],
			'articletype' => substr($_GET['sa'], 11),
			'id_theme' => 0,
			'pub_start' => 0,
			'pub_end' => 0,
		];
		$context['html_headers'] .= '
			<script type="text/javascript"><!-- // --><![CDATA[
				function changeIllu(node,name)
				{
					node.src = \'' . $boardurl . '/tp-files/tp-articles/illustrations/\' + name;
				}
			// ]]></script>';
		tp_prepare_switchable_article_editors();
	}

	// fetch categories and subcategories
	if (!isset($show_nocategory)) {
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT DISTINCT var.id AS id, var.value1 AS name, var.value2 AS parent
			FROM {db_prefix}tp_variables AS var
			WHERE var.type = {string:type}
			' . (isset($where) ? 'AND var.value2' . ((TP_PGSQL == true) ? '::Integer' : ' ') . ' = {int:whereval}' : '') . '
			ORDER BY parent, id DESC',
			['type' => 'category', 'whereval' => isset($where) ? $where : 0]
		);

		if ($smcFunc['db_num_rows']($request) > 0) {
			$context['TPortal']['basecats'] = isset($where) ? [$where] : ['0', '9999'];
			$cats = [];
			$context['TPortal']['cats'] = [];
			$sorted = [];
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$sorted[$row['id']] = $row;
				$cats[] = $row['id'];
			}
			$smcFunc['db_free_result']($request);
			if (count($sorted) > 1) {
				$context['TPortal']['cats'] = chain('id', 'parent', 'name', $sorted);
			}
			else {
				$context['TPortal']['cats'] = $sorted;
			}
		}
	}

	if (isset($show_submission) && $context['TPortal']['total_submissions'] > 0) {
		// check if we have any start values
		$start = (!empty($_GET['p']) && is_numeric($_GET['p'])) ? $_GET['p'] : 0;
		// sorting?
		$sort = $context['TPortal']['sort'] = (!empty($_GET['sort']) && in_array($_GET['sort'], ['date', 'id', 'author_id', 'type', 'subject', 'parse'])) ? $_GET['sort'] : 'date';
		$sortAscending = $context['TPortal']['sort_ascending'] = TPUtil::listSortAscending(!in_array($sort, ['sticky', 'locked', 'frontpage', 'date', 'active'], true), $_GET['sort_dir'] ?? null);
		$articles_per_page = 20;
		$context['TPortal']['pageindex'] = TPageIndex($scripturl . '?action=tpadmin;sa=submission;sort=' . $sort . ';sort_dir=' . ($sortAscending ? 'asc' : 'desc'), $start, $context['TPortal']['total_submissions'], $articles_per_page);
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT	art.id, art.date, art.frontpage, art.category, art.author_id as author_id,
				COALESCE(mem.real_name, art.author) as author, art.subject, art.approved,
				art.sticky, art.type, art.featured, art.locked, art.off, art.parse as pos
			FROM {db_prefix}tp_articles AS art
			LEFT JOIN {db_prefix}members AS mem ON (art.author_id = mem.id_member)
			WHERE art.approved = {int:approved}
			ORDER BY art.{raw:col} {raw:sort}
			LIMIT {int:start}, {int:limit}',
			[
				'approved' => 0,
				'col' => $sort,
				'start' => $start,
				'sort' => $sortAscending ? 'ASC' : 'DESC',
				'limit' => $articles_per_page,
			]
		);

		if ($smcFunc['db_num_rows']($request) > 0) {
			$context['TPortal']['arts_submissions'] = [];
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$context['TPortal']['arts_submissions'][] = TPArticle::withDisplayTitle($row);
			}
			$smcFunc['db_free_result']($request);
		}
	}

	if (isset($show_nocategory) && $context['TPortal']['total_nocategory'] > 0) {
		// check if we have any start values
		$start = (!empty($_GET['p']) && is_numeric($_GET['p'])) ? $_GET['p'] : 0;
		// sorting?
		$sort = $context['TPortal']['sort'] = (!empty($_GET['sort']) && in_array($_GET['sort'], ['off', 'date', 'id', 'author_id', 'locked', 'frontpage', 'sticky', 'featured', 'type', 'subject', 'parse'])) ? $_GET['sort'] : 'date';
		$sortAscending = $context['TPortal']['sort_ascending'] = TPUtil::listSortAscending(!in_array($sort, ['sticky', 'locked', 'frontpage', 'date', 'active'], true), $_GET['sort_dir'] ?? null);
		$articles_per_page = 20;
		$context['TPortal']['pageindex'] = TPageIndex($scripturl . '?action=tpadmin;sa=strays;sort=' . $sort . ';sort_dir=' . ($sortAscending ? 'asc' : 'desc'), $start, $context['TPortal']['total_nocategory'], $articles_per_page);
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT	art.id, art.date, art.frontpage, art.category, art.author_id as author_id,
				COALESCE(mem.real_name, art.author) as author, art.subject, art.approved, art.sticky,
				art.type, art.featured,art.locked, art.off, art.parse as pos
			FROM {db_prefix}tp_articles AS art
			LEFT JOIN {db_prefix}members AS mem ON (art.author_id = mem.id_member)
			WHERE (art.category = 0 OR art.category = 9999)
			ORDER BY art.{raw:col} {raw:sort}
			LIMIT {int:start}, {int:limit}',
			[
				'col' => $sort,
				'sort' => $sortAscending ? 'ASC' : 'DESC',
				'start' => $start,
				'limit' => $articles_per_page,
			]
		);

		if ($smcFunc['db_num_rows']($request) > 0) {
			$context['TPortal']['arts_nocat'] = [];
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$context['TPortal']['arts_nocat'][] = TPArticle::withDisplayTitle($row);
			}
			$smcFunc['db_free_result']($request);
		}
	}
	// ok, fetch single article
	if (isset($whatarticle)) {
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT	art.*,  COALESCE(mem.real_name, art.author) AS real_name, art.author_id AS author_id,
				art.type as articletype, art.id_theme as id_theme
			FROM {db_prefix}tp_articles as art
			LEFT JOIN {db_prefix}members as mem ON (art.author_id = mem.id_member)
			WHERE art.id = {int:artid}',
			[
				'artid' => is_numeric($whatarticle) ? $whatarticle : 0,
			]
		);

		if ($smcFunc['db_num_rows']($request) > 0) {
			$context['TPortal']['editarticle'] = TPArticle::withDisplayTitle($smcFunc['db_fetch_assoc']($request));
			$context['TPortal']['editarticle']['subject_input'] = htmlentities($context['TPortal']['editarticle']['subject'], ENT_QUOTES, $context['character_set']);
			$storedType = strtolower(trim((string) $context['TPortal']['editarticle']['type']));
			if ($storedType === 'import') {
				isAllowedTo('admin_forum');
			}
			$context['TPortal']['article_code_read_only'] = $storedType === 'php' && !allowedTo('admin_forum');
			if ($context['TPortal']['article_code_read_only'] && loadLanguage('TParticle') == false) {
				loadLanguage('TParticle', 'english');
			}
			$context['TPortal']['editarticle']['articletype'] = $storedType;
			$context['TPortal']['editing_article'] = true;
			$articleId = (int) $context['TPortal']['editarticle']['id'];
			$context['TPortal']['article_open_sections'] = $_SESSION['tp_article_open_sections'][$articleId] ?? [];
			unset($_SESSION['tp_article_open_sections'][$articleId]);
			if (isset($_GET['open_publication'])) {
				$context['TPortal']['article_open_sections'][] = 'publication';
			}
			if (!in_array($storedType, ['bbc', 'php'], true)) {
				$context['TPortal']['editarticle']['body'] = $smcFunc['htmlspecialchars']($context['TPortal']['editarticle']['body'], ENT_QUOTES);
			}
			$smcFunc['db_free_result']($request);
		}
		else {
			fatal_error($txt['tp-articlenotexist'], false);
		}

		if (empty($context['TPortal']['article_code_read_only'])) {
			tp_prepare_switchable_article_editors($storedType === 'bbc' ? TPUtil::prepareBBCForEditor((string) $context['TPortal']['editarticle']['body']) : '');
		}

		// fetch the WYSIWYG value
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT value1 FROM {db_prefix}tp_variables
			WHERE subtype2 = {int:subtype}
			AND type = {string:type} LIMIT 1',
			[
				'subtype' => is_numeric($whatarticle) ? $whatarticle : 0, 'type' => 'editorchoice',
			]
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			$row = $smcFunc['db_fetch_assoc']($request);
			$smcFunc['db_free_result']($request);
			$context['TPortal']['editorchoice'] = $row['value1'];
		}
		else {
			$context['TPortal']['editorchoice'] = 1;
		}

		$context['html_headers'] .= '
			<script type="text/javascript"><!-- // --><![CDATA[
				function changeIllu(node,name)
				{
					node.src = \'' . $boardurl . '/tp-files/tp-articles/illustrations/\' + name;
				}
			// ]]></script>';
	}
	if (($context['sub_template'] ?? '') === 'submitarticle' && (allowedTo('admin_forum') || allowedTo('tp_articles'))) {
		loadJavaScriptFile('suggest.js', ['minimize' => true], 'smf_suggest');
	}
	// fetch article count for these
	if (isset($cats)) {
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT	art.category as id, COUNT(art.id) as files
			FROM {db_prefix}tp_articles as art
			WHERE art.category IN ({array_int:cat})
			GROUP BY art.category',
			['cat' => $cats]
		);

		$context['TPortal']['cats_count'] = [];
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$context['TPortal']['cats_count'][$row['id']] = $row['files'];
			}
			$smcFunc['db_free_result']($request);
		}
	}
	// get the icons needed
	tp_collectArticleIcons();

	// fetch all categories and subcategories
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT	id, value1 as name, value2 as parent
		FROM {db_prefix}tp_variables
		WHERE type = {string:type}',
		['type' => 'category']
	);

	$context['TPortal']['allcats'] = [];
	$allsorted = [];

	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$allsorted[$row['id']] = $row;
		}

		$smcFunc['db_free_result']($request);
		if (count($allsorted) > 1) {
			$context['TPortal']['allcats'] = chain('id', 'parent', 'name', $allsorted);
		}
		else {
			$context['TPortal']['allcats'] = $allsorted;
		}
	}
	// not quite done yet lol, now we need to sort out if articles are to be listed
	if (isset($where)) {
		// check if we have any start values
		$start = (!empty($_GET['p']) && is_numeric($_GET['p'])) ? $_GET['p'] : 0;
		// sorting?
		$sort = $context['TPortal']['sort'] = (!empty($_GET['sort']) && in_array($_GET['sort'], ['off', 'date', 'id', 'author_id', 'locked', 'frontpage', 'sticky', 'featured', 'type', 'subject', 'parse'])) ? $_GET['sort'] : 'date';
		$sortAscending = $context['TPortal']['sort_ascending'] = TPUtil::listSortAscending(!in_array($sort, ['sticky', 'locked', 'frontpage', 'date', 'active'], true), $_GET['sort_dir'] ?? null);
		$articles_per_page = 20;
		$context['TPortal']['categoryID'] = $where;
		$listUrl = $scripturl . '?action=tpadmin;sa=articles;cu=' . (int) $where;
		$context['TPortal']['article_sort_urls'] = [];
		foreach (['parse', 'subject', 'author_id', 'date', 'type'] as $column) {
			$direction = ($column === $sort ? !$sortAscending : $column !== 'date') ? 'asc' : 'desc';
			$context['TPortal']['article_sort_urls'][$column] = $listUrl . ';sort=' . $column . ';sort_dir=' . $direction;
		}
		// get the name
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT value1
			FROM {db_prefix}tp_variables
			WHERE id = {int:varid} LIMIT 1',
			[
				'varid' => $where
			]
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			$f = $smcFunc['db_fetch_assoc']($request);
			$smcFunc['db_free_result']($request);
			$context['TPortal']['categoryNAME'] = $f['value1'];
		}
		else {
			fatal_error($txt['tp-categorynotexist'], false);
		}
		// get the total first
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT	COUNT(*) as total
			FROM {db_prefix}tp_articles
			WHERE category = {int:cat}',
			[
				'cat' => $where
			]
		);

		$row = $smcFunc['db_fetch_assoc']($request);
		$context['TPortal']['pageindex'] = TPageIndex($listUrl . ';sort=' . $sort . ';sort_dir=' . ($sortAscending ? 'asc' : 'desc'), $start, $row['total'], $articles_per_page);
		$smcFunc['db_free_result']($request);

		$request = $smcFunc['db_query'](
			'',
			'
			SELECT art.id, art.date, art.frontpage, art.category, art.author_id AS author_id,
				COALESCE(mem.real_name, art.author) AS author, art.subject, art.approved, art.sticky,
				art.type, art.featured, art.locked, art.off, art.parse AS pos
			FROM {db_prefix}tp_articles AS art
			LEFT JOIN {db_prefix}members AS mem ON (art.author_id = mem.id_member)
			WHERE art.category = {int:cat}
			ORDER BY art.{raw:sort} {raw:sorter}' . ($sort === 'id' ? '' : ', art.id {raw:sorter}') . '
			LIMIT {int:limit} OFFSET {int:start}',
			['cat' => $where,
				'sort' => $sort,
				'sorter' => $sortAscending ? 'ASC' : 'DESC',
				'start' => $start,
				'limit' => $articles_per_page
			]
		);
		TPadd_linktree($scripturl . '?action=tpadmin;sa=articles;cu=' . $where, $txt['tp-blocktype19']);

		if ($smcFunc['db_num_rows']($request) > 0) {
			$context['TPortal']['arts'] = [];
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$context['TPortal']['arts'][] = TPArticle::withDisplayTitle($row);
			}
			$smcFunc['db_free_result']($request);
		}
	}

	// get all themes for selection
	$context['TPthemes'] = [];
	$request = $smcFunc['db_query'](
		'',
		'
            SELECT th.value AS name, th.id_theme as id_theme, tb.value AS path
            FROM {db_prefix}themes AS th
            LEFT JOIN {db_prefix}themes AS tb ON th.id_theme = tb.id_theme
            WHERE th.variable = {string:thvar}
            AND tb.variable = {string:tbvar}
            AND th.id_member = {int:id_member}
            ORDER BY th.value ASC',
		[
			'thvar' => 'name', 'tbvar' => 'images_url', 'id_member' => 0,
		]
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$context['TPthemes'][] = [
				'id' => $row['id_theme'],
				'path' => $row['path'],
				'name' => $row['name']
			];
		}
		$smcFunc['db_free_result']($request);
	}

	$context['html_headers'] .= '
	<script type="text/javascript" src="' . $settings['default_theme_url'] . '/scripts/editor.js?rc1"></script>
	<script type="text/javascript"><!-- // --><![CDATA[
		function getXMLHttpRequest()
		{
			if (window.XMLHttpRequest)
				return new XMLHttpRequest;
			else if (window.ActiveXObject)
				return new ActiveXObject("MICROSOFT.XMLHTTP");
			else
				alert("Sorry, but your browser does not support Ajax");
		}

		$(document).ready(function() {
			startToggle();
		});

		function startToggle()
		{
			var handlers = {
				toggleFront: toggleFront,
				toggleSticky: toggleSticky,
				toggleLock: toggleLock,
				toggleActive: toggleActive,
				toggleFeatured: toggleFeatured
			};

			Object.keys(handlers).forEach(function (name) {
				document.querySelectorAll("img." + name).forEach(function (image) {
					var control = image.parentNode.tagName === "BUTTON" ? image.parentNode : image;
					control.onclick = handlers[name].bind(image);
				});
			});
		}


		function toggleActive()
		{
			var target = this;

			var id = target.id.replace("artActive", "");
			var Ajax = getXMLHttpRequest();

			Ajax.open("POST", "?action=tpadmin;arton=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '");
			Ajax.setRequestHeader("Content-type", "application/x-www-form-urlencode");

			var source = target.src;
			target.src = "' . $settings['tp_images_url'] . '/ajax.gif"

			Ajax.onreadystatechange = function()
			{
				if(Ajax.readyState == 4)
				{
					target.src = source == "' . $settings['tp_images_url'] . '/TPactive2.png" ? "' . $settings['tp_images_url'] . '/TPactive1.png" : "' . $settings['tp_images_url'] . '/TPactive2.png";
				}
			}

			var params = "?action=tpadmin;arton=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '";
			Ajax.send(params);
		}
		function toggleFront()
		{
			var target = this;

			var id = target.id.replace("artFront", "");
			var Ajax = getXMLHttpRequest();

			Ajax.open("POST", "?action=tpadmin;artfront=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '");
			Ajax.setRequestHeader("Content-type", "application/x-www-form-urlencode");

			var source = target.src;
			target.src = "' . $settings['tp_images_url'] . '/ajax.gif"

			Ajax.onreadystatechange = function()
			{
				if(Ajax.readyState == 4)
				{
					target.src = source == "' . $settings['tp_images_url'] . '/TPfront.png" ? "' . $settings['tp_images_url'] . '/TPfront2.png" : "' . $settings['tp_images_url'] . '/TPfront.png";
				}
			}

			var params = "?action=tpadmin;artfront=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '";
			Ajax.send(params);
		}
		function toggleSticky()
		{
			var target = this;

			var id = target.id.replace("artSticky", "");
			var Ajax = getXMLHttpRequest();

			Ajax.open("POST", "?action=tpadmin;artsticky=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '");
			Ajax.setRequestHeader("Content-type", "application/x-www-form-urlencode");

			var source = target.src;
			target.src = "' . $settings['tp_images_url'] . '/ajax.gif"

			Ajax.onreadystatechange = function()
			{
				if(Ajax.readyState == 4)
				{
					target.src = source == "' . $settings['tp_images_url'] . '/TPsticky1.png" ? "' . $settings['tp_images_url'] . '/TPsticky2.png" : "' . $settings['tp_images_url'] . '/TPsticky1.png";
				}
			}

			var params = "?action=tpadmin;artsticky=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '";
			Ajax.send(params);
		}
		function toggleLock()
		{
			var target = this;

			var id = target.id.replace("artLock", "");
			var Ajax = getXMLHttpRequest();

			Ajax.open("POST", "?action=tpadmin;artlock=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '");
			Ajax.setRequestHeader("Content-type", "application/x-www-form-urlencode");

			var source = target.src;
			target.src = "' . $settings['tp_images_url'] . '/ajax.gif"

			Ajax.onreadystatechange = function()
			{
				if(Ajax.readyState == 4)
				{
					target.src = source == "' . $settings['tp_images_url'] . '/TPlock1.png" ? "' . $settings['tp_images_url'] . '/TPlock2.png" : "' . $settings['tp_images_url'] . '/TPlock1.png";
				}
			}

			var params = "?action=tpadmin;artlock=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '";
			Ajax.send(params);
		}
		function toggleFeatured()
		{
			var target = this;

			var aP=document.getElementsByTagName(\'img\');
			for(var i=0; i<aP.length; i++)
			{
				if(aP[i].classList.contains(\'toggleFeatured\') && aP[i] != target)
				{
					aP[i].src=\'' . $settings['tp_images_url'] . '/TPflag2.png\';
				}
			}


			var id = target.id.replace("artFeatured", "");
			var Ajax = getXMLHttpRequest();

			Ajax.open("POST", "?action=tpadmin;artfeat=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '");
			Ajax.setRequestHeader("Content-type", "application/x-www-form-urlencode");

			var source = target.src;
			target.src = "' . $settings['tp_images_url'] . '/ajax.gif"

			Ajax.onreadystatechange = function()
			{
				if(Ajax.readyState == 4)
				{
					target.src = source == "' . $settings['tp_images_url'] . '/TPflag.png" ? "' . $settings['tp_images_url'] . '/TPflag2.png" : "' . $settings['tp_images_url'] . '/TPflag.png";
				}
			}

			var params = "?action=tpadmin;artfeat=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '";
			Ajax.send(params);
		}
	// ]]></script>';

	if ($context['TPortal']['subaction'] == 'artsettings') {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=artsettings', $txt['tp-artsettings']);
	}
}

function do_admin($tpsub = 'overview')
{
	global $context, $txt, $scripturl, $settings;

	get_boards();
	$context['TPortal']['SSI_boards'] = explode(',', $context['TPortal']['SSI_board']);

	if ($tpsub == 'overview') {
		if (!TPcheckAdminAreas()) {
			fatal_error($txt['tp-noadmin'], false);
		}
	}
	elseif ($tpsub == 'permissions') {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=permissions', $txt['tp-permissions']);
		$context['TPortal']['perm_all_groups'] = get_grps(true, true);
		$context['TPortal']['perm_groups'] = tp_fetchpermissions($context['TPortal']['modulepermissions']);
	}
	else {
		if ($tpsub == 'settings') {
			TPadd_linktree($scripturl . '?action=tpadmin;sa=settings', $txt['tp-settings']);
		}
		elseif ($tpsub == 'frontpage') {
			TPadd_linktree($scripturl . '?action=tpadmin;sa=frontpage', $txt['tp-frontpage']);
			$context['html_headers'] .= '<script defer src="' . $settings['default_theme_url'] . '/scripts/tinyportal/TPFrontpageSettings.js?' . TPVERSION . '"></script>';
		}

		isAllowedTo('tp_settings');
	}
}

function panelAdminSettings()
{
	$tabs = [
		'general' => [
			'padding', 'hidebars_custom', 'useroundframepanels', 'showcollapse',
			'hidebars_admin_only', 'hidebars_profile', 'hidebars_pm',
			'hidebars_memberlist', 'hidebars_search', 'hidebars_calendar',
		],
	];
	foreach (['left', 'right', 'top', 'center', 'front', 'lower', 'bottom'] as $panel) {
		$tabs[$panel] = ['block_layout_' . $panel, 'blockgrid_' . $panel, 'blockheight_' . $panel, 'panelstyle_' . $panel];
		if ($panel !== 'front') {
			$tabs[$panel][] = $panel . 'panel';
			$tabs[$panel][] = 'hide_' . $panel . 'bar_forum';
		}
		if ($panel === 'left' || $panel === 'right') {
			$tabs[$panel][] = $panel . 'bar_width';
		}
	}

	return $tabs;
}

function do_postchecks()
{
	global $context, $txt, $settings, $boarddir, $smcFunc, $sourcedir, $scripturl;

	// If we have any setting changes add them to this array
	$updateArray = [];
	if ($context['TPortal']['action'] && (isset($_GET['sa']) && $_GET['sa'] == 'settings')) {
		// get all the themes
		$context['TPallthem'] = [];
		$request = $smcFunc['db_query'](
			'',
			'
				SELECT th.value AS name, th.id_theme as id_theme, tb.value AS path
				FROM {db_prefix}themes AS th
				LEFT JOIN {db_prefix}themes AS tb ON th.id_theme = tb.id_theme
				WHERE th.variable = {string:thvar}
				AND tb.variable = {string:tbvar}
				AND th.id_member = {int:id_member}
				ORDER BY th.value ASC',
			[
				'thvar' => 'name', 'tbvar' => 'images_url', 'id_member' => 0,
			]
		);
		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$context['TPallthem'][] = [
					'id' => $row['id_theme'],
					'path' => $row['path'],
					'name' => $row['name']
				];
			}
			$smcFunc['db_free_result']($request);
		}
	}
	// which screen do we come from?
	if (!empty($_POST['tpadmin_form'])) {
		// get it
		$from = $_POST['tpadmin_form'];
		// block permissions overview
		if ($from == 'blockoverview') {
			checkSession('post');
			isAllowedTo('tp_blocks');

			// PHP can truncate large forms before the final field, leaving an incomplete set of permissions.
			if (($_POST['block_access_complete'] ?? '') !== '1') {
				fatal_lang_error('tp-block-access-incomplete', false);
			}

			$block = [];
			foreach ($_POST as $what => $value) {
				if (substr($what, 5, 7) == 'tpblock') {
					// get the id
					$bid = substr($what, 12);
					if (!isset($block[$bid])) {
						$block[$bid] = [];
					}

					if ($value != 'control' && !in_array($value, $block[$bid])) {
						$block[$bid][] = $value;
					}
				}
			}
			foreach ($block as $bl => $blo) {
				$request = $smcFunc['db_query'](
					'',
					'
					SELECT access, type FROM {db_prefix}tp_blocks
					WHERE id = {int:blockid}',
					['blockid' => $bl]
				);
				if ($smcFunc['db_num_rows']($request) > 0) {
					$row = $smcFunc['db_fetch_assoc']($request);
					$smcFunc['db_free_result']($request);
					$request = $smcFunc['db_query'](
						'',
						'
						UPDATE {db_prefix}tp_blocks
						SET access = {string:access} WHERE id = {int:blockid}',
						[
							'access' => implode(',', $blo),
							'blockid' => $bl,
						]
					);
				}
			}
			require_once SOURCEDIR . '/TPBlock.php';
			$tab = $_POST['block_tab'] ?? null;
			if (!in_array($tab, array_slice(blockAdminTabs(), 1), true)) {
				return 'blocks;overview';
			}

			$openBlocks = array_intersect(TPUtil::positiveIds($_POST['open_blocks'] ?? []), array_keys($block));
			return 'blocks;overview;block_tab=' . $tab . ($openBlocks ? ';open_blocks=' . implode(',', $openBlocks) : '');
		}
		elseif (in_array($from, ['settings', 'frontpage', 'artsettings', 'panels'])) {
			checkSession('post');
			isAllowedTo('tp_settings');
			$w = [];
			$ssi = [];
			$checkboxes = [];
			$default_image_upload_path = $boarddir . "/tp-images/";
			$panelTab = null;
			$panelFields = [];
			$canManagePathsAndTemplates = allowedTo('admin_forum');
			if ($from === 'panels' && array_key_exists('panel_tab', $_POST)) {
				$tabs = panelAdminSettings();
				$panelTab = $_POST['panel_tab'];
				if (!is_string($panelTab) || !isset($tabs[$panelTab])) {
					return 'panels';
				}
				$panelFields = $tabs[$panelTab];
			}

			$fields = [
				'settings' => ['redirectforum', 'maxstars', 'image_upload_path', 'copyrightremoval'],
				'frontpage' => [
					'front_active', 'front_placement', 'front_placement_url', 'front_type', 'frontblock_type',
					'frontpage_title', 'frontpage_layout', 'frontpage_catlayout', 'frontpage_template',
					'frontpage_limit', 'frontpage_limit_len', 'boardnews_divheader', 'boardnews_headerstyle', 'boardnews_divbody',
					'frontpage_visual_left', 'frontpage_visual_right', 'frontpage_visual_top', 'frontpage_visual_center',
					'frontpage_visual_lower', 'frontpage_visual_bottom', 'frontpage_usorting', 'frontpage_sorting_order', 'ssiboard',
				],
				'artsettings' => ['editorheight', 'icon_height', 'icon_max_size', 'icon_width', 'image_max_size',
					'articles_divbody', 'articles_divheader', 'articles_headerstyle'],
				'panels' => $panelTab === null ? array_merge(...array_values(panelAdminSettings())) : $panelFields,
			];
			$allowedFields = array_fill_keys($fields[$from], true);
			if (!$canManagePathsAndTemplates) {
				unset($allowedFields['image_upload_path'], $allowedFields['frontpage_template']);
			}

			// Add boolean checkbox settings to the list for the form that renders them.
			// Omitted fields in that form are saved as 0.
			switch ($from) {
				case 'settings':
					$checkboxes = ['imageproxycheck', 'oldsidebar', 'disable_template_eval', 'fulltextsearch', 'hideprofileoption', 'use_promote', 'use_groupcolor', 'showstars'];
					break;
				case 'frontpage':
					$checkboxes = ['allow_guestnews', 'forumposts_author', 'forumposts_date', 'forumposts_views', 'forumposts_replies', 'forumposts_avatar', 'use_attachment'];
					break;
				case 'artsettings':
					$checkboxes = ['use_wysiwyg', 'use_dragdrop', 'use_article_scheduling', 'hide_editarticle_link', 'print_articles', 'allow_links_article_comments', 'hide_article_facebook', 'hide_article_twitter', 'hide_article_reddit', 'hide_article_digg', 'hide_article_delicious', 'hide_article_stumbleupon'];
					break;
				case 'panels':
					if ($panelTab === null || $panelTab === 'general') {
						// Also register new panel settings in panelAdminSettings().
						$checkboxes = [
							'useroundframepanels', 'showcollapse', 'hidebars_admin_only', 'hidebars_profile',
							'hidebars_pm', 'hidebars_memberlist', 'hidebars_search', 'hidebars_calendar',
						];
					}
					break;
				default:
					break;
			}

			if (!$canManagePathsAndTemplates) {
				$checkboxes = array_diff($checkboxes, ['disable_template_eval']);
			}

			if (!empty($checkboxes)) {
				foreach ($checkboxes as $setting) {
					$field = 'tp_' . $setting;
					$updateArray[$setting] = TPUtil::checkboxChecked($field) ? 1 : 0;
					// Skip these fields in the generic POST loop.
					unset($_POST[$field]);
				}
			}

			foreach ($_POST as $what => $value) {
				if (strncmp($what, 'tp_', 3) !== 0 || !isset($allowedFields[substr($what, 3)])) {
					continue;
				}

				$where = substr($what, 3);
				if ($where === 'ssiboard') {
					$ssi = TPUtil::positiveIds($value);
				}
				elseif (!is_string($value)) {
					continue;
				}
				elseif (strncmp($where, 'frontpage_visual_', 17) === 0) {
					if ($value === '1') {
						$w[] = substr($where, 17);
					}
				}
				elseif ($where === 'frontpage_usorting') {
					if (in_array($value, ['date', 'author_id', 'parse', 'id'], true)) {
						$w[] = 'sort_' . $value;
					}
				}
				elseif ($where === 'frontpage_sorting_order') {
					if (in_array($value, ['asc', 'desc'], true)) {
						$w[] = 'sortorder_' . $value;
					}
				}
				elseif ($where === 'frontpage_catlayout' && !$canManagePathsAndTemplates
					&& !in_array($value, ['1', '2', '3', '4', '5', '6', '8', '9'], true)) {
					continue;
				}
				elseif ($where === 'image_upload_path') {
					$destination = $value === '' ? $default_image_upload_path : $value;
					try {
						$updateArray[$where] = TPAdmin::copyImageDirectory($boarddir, $context['TPortal'][$where], $destination);
					}
					catch (RuntimeException $e) {
						fatal_lang_error('tp-imageuploadpath-failed', false);
					}
				}
				else {
					$updateArray[$where] = $value;
				}
			}

			if ($from === 'frontpage') {
				$updateArray['frontpage_visual'] = implode(',', $w);
				$updateArray['SSI_board'] = $ssi ? implode(',', $ssi) : '0';
			}
			updateTPSettings($updateArray, $from === 'artsettings' && !isset($context['TPortal']['use_article_scheduling']));
			return $panelTab === null ? $from : 'panels;panel_tab=' . $panelTab;
		}
		// categories
		elseif ($from == 'categories') {
			checkSession('post');
			isAllowedTo('tp_articles');

			foreach ($_POST as $what => $value) {
				if (substr($what, 0, 3) == 'tp_') {
					// for frontpage, do some extra
					if ($from == 'categories') {
						if (substr($what, 0, 19) == 'tp_category_value2_') {
							$where = substr($what, 19);
							//make sure parent are not its own parent
							$request = $smcFunc['db_query'](
								'',
								'
								SELECT value2 FROM {db_prefix}tp_variables
								WHERE id = {string:varid} LIMIT 1',
								[
									'varid' => $value
								]
							);
							$row = $smcFunc['db_fetch_assoc']($request);
							$smcFunc['db_free_result']($request);
							if ($row['value2'] == $where) {
								$smcFunc['db_query'](
									'',
									'
									UPDATE {db_prefix}tp_variables
									SET value2 = {string:val2}
									WHERE id = {string:varid}',
									[
										'val2' => '0',
										'varid' => $value,
									]
								);
							}

							$smcFunc['db_query'](
								'',
								'
								UPDATE {db_prefix}tp_variables
								SET value2 = {string:val2}
								WHERE id = {string:varid}',
								[
									'val2' => $value,
									'varid' => $where,
								]
							);
						}
					}
				}
			}
			return $from;
		}
		// articles
		elseif ($from == 'articles') {
			checkSession('post');
			isAllowedTo('tp_articles');

			foreach ($_POST as $what => $value) {
				if (substr($what, 0, 14) == 'tp_article_pos') {
					$where = substr($what, 14);
					$smcFunc['db_query'](
						'',
						'
							UPDATE {db_prefix}tp_articles
							SET parse = {int:parse}
							WHERE id = {int:artid}',
						[
							'parse' => $value,
							'artid' => $where,
						]
					);
				}
			}
			if (isset($_POST['tpadmin_form_category']) && is_numeric($_POST['tpadmin_form_category'])) {
				return $from . ';cu=' . $_POST['tpadmin_form_category'];
			}
			else {
				return $from;
			}
		}
		// all the items
		elseif ($from === 'smfmenupositions') {
			checkSession('post');
			isAllowedTo('tp_blocks');

			$positions = $_POST['tp_submenu_pos'] ?? [];
			foreach (is_array($positions) ? $positions : [] as $id => $value) {
				$id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				$position = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
				if ($id === false || $position === false) {
					continue;
				}
				$smcFunc['db_query']('', '
					UPDATE {db_prefix}tp_variables
					SET subtype = {string:position}
					WHERE id = {int:id} AND type = {string:type} AND subtype2 = 0
						AND value3 LIKE {string:menu} AND value7 LIKE {string:child}',
					['position' => (string) $position, 'id' => $id, 'type' => 'menubox', 'menu' => 'menu%', 'child' => 'child:%']
				);
			}
			updateSettings(['settings_updated' => time()]);
			redirectexit('action=tpadmin;sa=menubox;mid=0');
		}
		elseif ($from == 'menuitems') {
			checkSession('post');
			isAllowedTo('tp_blocks');

			$all = explode(',', $context['TPortal']['sitemap_items']);
			foreach ($_POST as $what => $value) {
				if (substr($what, 0, 8) == 'menu_pos') {
					$smcFunc['db_query'](
						'',
						'
						UPDATE {db_prefix}tp_variables
						SET subtype = {string:subtype}
						WHERE id = {int:varid}',
						[
							'subtype' => $value,
							'varid' => substr($what, 8),
						]
					);
				}
				elseif (substr($what, 0, 8) == 'menu_sub') {
					$smcFunc['db_query'](
						'',
						'
						UPDATE {db_prefix}tp_variables
						SET value4 = {string:val4}
						WHERE id = {int:varid}',
						[
							'val4' => $value,
							'varid' => substr($what, 8),
						]
					);
				}
				elseif (substr($what, 0, 15) == 'tp_menu_sitemap') {
					$new = substr($what, 15);
					if ($value == 0 && in_array($new, $all)) {
						foreach ($all as $key => $value) {
							if ($all[$key] == $new) {
								unset($all[$key]);
							}
						}
					}
					elseif ($value == 1 && !in_array($new, $all)) {
						$all[] = $new;
					}

					$updateArray['sitemap_items'] = implode(',', $all);
				}
			}
			updateTPSettings($updateArray);

			redirectexit('action=tpadmin;sa=menubox;mid=' . $_POST['tp_menuid']);
		}
		// all the menus
		elseif ($from == 'menus') {
			checkSession('post');
			isAllowedTo('tp_blocks');

			foreach ($_POST as $what => $value) {
				if (substr($what, 0, 12) == 'tp_menu_name') {
					$smcFunc['db_query'](
						'',
						'
						UPDATE {db_prefix}tp_variables
						SET value1 = {string:val1}
						WHERE id = {int:varid}',
						[
							'val1' => $value,
							'varid' => substr($what, 12),
						]
					);
				}
			}
			redirectexit('action=tpadmin;sa=menubox');
		}
		// add a category
		elseif ($from == 'addcategory') {
			checkSession('post');
			isAllowedTo('tp_articles');
			$name = !empty($_POST['tp_cat_name']) ? $_POST['tp_cat_name'] : $txt['tp-noname'];
			$parent = !empty($_POST['tp_cat_parent']) ? $_POST['tp_cat_parent'] : '0';
			$shortname = !empty($_POST['tp_cat_shortname']) ? $_POST['tp_cat_shortname'] : '';

			$smcFunc['db_insert'](
				'INSERT',
				'{db_prefix}tp_variables',
				[
					'value1' => 'string',
					'value2' => 'string',
					'value3' => 'string',
					'type' => 'string',
					'value4' => 'string',
					'value5' => 'int',
					'subtype' => 'string',
					'value7' => 'string',
					'value8' => 'string',
					'subtype2' => 'int'
				],
				[strip_tags($name), $parent, '', 'category', '', 0, '', 'sort=date|sortorder=desc|articlecount=5|layout=1|catlayout=1|showchild=0|leftpanel=1|rightpanel=1|toppanel=1|centerpanel=1|lowerpanel=1|bottompanel=1', $shortname, 0],
				['id']
			);

			$go = $smcFunc['db_insert_id']('{db_prefix}tp_variables', 'id');
			redirectexit('action=tpadmin;sa=categories;cu=' . $go);
		}
		// the categort list
		elseif ($from == 'clist') {
			checkSession('post');
			isAllowedTo('tp_articles');

			$cats = [];
			foreach ($_POST as $what => $value) {
				if (substr($what, 0, 8) == 'tp_clist') {
					$cats[] = $value;
				}
			}
			if (sizeof($cats) > 0) {
				$catnames = implode(',', $cats);
			}
			else {
				$catnames = '';
			}

			$updateArray['cat_list'] = $catnames;

			updateTPSettings($updateArray);

			return $from;
		}

		// edit a category
		elseif ($from == 'editcategory') {
			checkSession('post');
			isAllowedTo('tp_articles');

			// Add boolean options from the category edit form here.
			$options = ['showchild=' . (TPUtil::checkboxChecked('tp_category_showchild') ? 1 : 0)];
			$groups = [];
			$where = $_POST['tpadmin_form_id'];
			$canManageTemplate = allowedTo('admin_forum');
			$layoutSubmitted = false;
			foreach ($_POST as $what => $value) {
				if (strpos($what, 'tp_category_') === 0 && $what !== 'tp_category_showchild' && is_string($value)) {
					$param = substr($what, 12);
					if ($param === 'catlayout') {
						if ($canManageTemplate || in_array($value, ['1', '2', '3', '4', '5', '6', '8', '9'], true)) {
							$options[] = 'catlayout=' . $value;
							$layoutSubmitted = true;
						}
						continue;
					}
					if (in_array($param, ['value5', 'value6', 'value8'])) {
						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_variables
							SET ' . $param . ' = {string:val}
							WHERE id = {int:varid}',
							['val' => $value, 'varid' => $where]
						);
					}
					// parents needs some checking..
					elseif ($param == 'value2') {
						//make sure parent are not its own parent
						$request = $smcFunc['db_query'](
							'',
							'
							SELECT value2 FROM {db_prefix}tp_variables
							WHERE id = {int:varid} LIMIT 1',
							['varid' => $value]
						);
						$row = $smcFunc['db_fetch_assoc']($request);
						$smcFunc['db_free_result']($request);
						if (isset($row['value2']) && ($row['value2'] == $where)) {
							$smcFunc['db_query'](
								'',
								'
								UPDATE {db_prefix}tp_variables
								SET value2 = {string:val2}
								WHERE id = {int:varid}',
								['val2' => '0', 'varid' => $value]
							);
						}

						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_variables
							SET value2 = {string:val2}
							WHERE id = {int:varid}',
							['val2' => $value, 'varid' => $where]
						);
					}
					elseif ($param == 'value1') {
						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_variables
							SET value1 = {string:val1}
							WHERE id = {int:varid}',
							['val1' => strip_tags($value), 'varid' => $where]
						);
					}
					elseif ($param == 'value4') {
						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_variables
							SET value4 = {string:val4}
							WHERE id = {int:varid}',
							['val4' => $value, 'varid' => $where]
						);
					}
					elseif ($param === 'value9' && $canManageTemplate) {
						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_variables
							SET value9 = {string:val9}
							WHERE id = {int:varid}',
							['val9' => $value, 'varid' => $where]
						);
					}
					elseif (substr($param, 0, 6) == 'group_') {
						$groups[] = substr($param, 6);
					}
					elseif (in_array($param, ['sort', 'sortorder', 'articlecount', 'layout', 'leftpanel', 'rightpanel', 'toppanel', 'bottompanel', 'centerpanel', 'lowerpanel'], true)
						&& strpos($value, '|') === false) {
						$options[] = $param . '=' . $value;
					}
				}
			}
			if (!$canManageTemplate && !$layoutSubmitted) {
				$request = $smcFunc['db_query']('', 'SELECT value7 FROM {db_prefix}tp_variables WHERE id = {int:varid}', ['varid' => $where]);
				$current = $smcFunc['db_fetch_assoc']($request);
				$smcFunc['db_free_result']($request);
				if (preg_match('~(?:^|\|)catlayout=([1-9])(?:\||$)~', $current['value7'] ?? '', $layout)) {
					$options[] = 'catlayout=' . $layout[1];
				}
			}

			$smcFunc['db_query'](
				'',
				'
				UPDATE {db_prefix}tp_variables
				SET value3 = {string:val3}, value7 = {string:val7}
				WHERE id = {int:varid}',
				['val3' => implode(',', $groups), 'val7' => implode('|', $options), 'varid' => $where]
			);
			$from = 'categories;cu=' . $where;
			return $from;
		}
		// stray articles
		elseif ($from == 'strays') {
			checkSession('post');
			isAllowedTo('tp_articles');

			$ccats = [];
			// check if we have some values
			foreach ($_POST as $what => $value) {
				if (substr($what, 0, 16) == 'tp_article_stray') {
					$ccats[] = substr($what, 16);
				}
				elseif ($what == 'tp_article_cat') {
					$straycat = $value;
				}
				elseif ($what == 'tp_article_new') {
					$straynewcat = $value;
				}
			}
			// if new category create it first.
			if (isset($straycat) && sizeof($ccats) > 0) {
				$category = $straycat;
				if ($category == 0 && !empty($straynewcat)) {
					$request = $smcFunc['db_insert'](
						'INSERT',
						'{db_prefix}tp_variables',
						['value1' => 'string', 'value2' => 'string', 'value3' => 'string', 'type' => 'string', 'value4' => 'string', 'subtype' => 'string', 'value7' => 'string', 'value8' => 'string', 'value9' => 'string'],
						[strip_tags($straynewcat), '0', '', 'category', '', '', 'sort=date|sortorder=desc|articlecount=10|layout=1|catlayout=1|showchild=1|leftpanel=1|rightpanel=1|toppanel=1|centerpanel=1|lowerpanel=1|bottompanel=1', strip_tags($straynewcat), ''],
						['id']
					);

					$newcategory = $smcFunc['db_insert_id']('{db_prefix}tp_variables', 'id');
				}
				// now go through each article and put it into the category.
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_articles
					SET category = {int:cat}
					WHERE id IN ({array_int:artid})',
					[
						'cat' => (!empty($newcategory) ? $newcategory : $category),
						'artid' => $ccats,
					]
				);
			}
			return $from;
		}
		// adding a full menu.
		elseif ($from == 'menuadd') {
			checkSession('post');
			isAllowedTo('tp_blocks');

			$mtitle = is_string($_POST['tp_menu_title'] ?? null) ? trim(strip_tags($_POST['tp_menu_title'])) : '';
			if ($mtitle !== '') {
				$smcFunc['db_insert'](
					'INSERT',
					'{db_prefix}tp_variables',
					['value1' => 'string', 'type' => 'string'],
					[$mtitle, 'menus'],
					['id']
				);
			}
			redirectexit('action=tpadmin;sa=menubox');
		}
		// Adding or editing a menu item.
		elseif ($from === 'menuaddsingle' || $from === 'singlemenuedit') {
			checkSession('post');
			isAllowedTo('tp_blocks');

			$mid = (int) ($_POST['tp_menu_menuid'] ?? 0);
			$mtitle = strip_tags($_POST['tp_menu_name'] ?? '');
			if ($mtitle == '') {
				$mtitle = $txt['tp-no_title'];
			}

			$mtype = $_POST['tp_menu_type'] ?? '';
			$isFreeUrl = in_array($mtype, ['link', 'menu'], true);
			$menuActions = tp_menu_actions();
			$mcat = isset($_POST['tp_menu_category']) ? $_POST['tp_menu_category'] : '';
			$mart = isset($_POST['tp_menu_article']) ? $_POST['tp_menu_article'] : '';
			$mlink = isset($_POST['tp_menu_link']) ? $_POST['tp_menu_link'] : '';
			$mhead = isset($_POST['tp_menu_head']) ? $_POST['tp_menu_head'] : '';
			$mnewlink = isset($_POST['tp_menu_newlink']) ? $_POST['tp_menu_newlink'] : '0';
			$parent = $mid === 0 ? ($_POST['tp_menu_parent'] ?? '') : '';
			$editingId = $from === 'singlemenuedit' ? (int) ($_POST['tpadmin_form_id'] ?? 0) : 0;
			$isProtected = $editingId > 0 && tp_is_protected_menu_item_by_id($editingId);
			if ($isProtected && ($mid !== 0 || $parent !== '')) {
				fatal_lang_error('tp-menu-protected-parent', false);
			}
			if (!is_string($parent) || ($parent !== '' && !preg_match('/^(?:item:[1-9][0-9]*|[a-zA-Z0-9_-]+)$/D', $parent))) {
				fatal_lang_error('tp-menu-invalid-parent', false);
			}
			if ($parent !== '' && strpos($parent, 'item:') === 0) {
				$parentId = (int) substr($parent, 5);
				$request = $smcFunc['db_query']('', '
					SELECT id FROM {db_prefix}tp_variables
					WHERE id = {int:id} AND type = {string:type} AND subtype2 = 0
						AND value3 LIKE {string:menu} AND value7 NOT LIKE {string:child}',
					['id' => $parentId, 'type' => 'menubox', 'menu' => 'menu%', 'child' => 'child:%']
				);
				$validParent = $parentId !== $editingId && $smcFunc['db_fetch_assoc']($request);
				$smcFunc['db_free_result']($request);
				if (!$validParent) {
					fatal_lang_error('tp-menu-invalid-parent', false);
				}
			}
			elseif ($parent !== '' && preg_match('/^tpbutton[0-9]+$/D', $parent)) {
				fatal_lang_error('tp-menu-invalid-parent', false);
			}

			if ($editingId > 0 && ($parent !== '' || $mid !== 0)) {
				$request = $smcFunc['db_query']('', '
					SELECT id FROM {db_prefix}tp_variables
					WHERE type = {string:type} AND subtype2 = 0 AND value7 = {string:parent}
					LIMIT 1',
					['type' => 'menubox', 'parent' => 'child:item:' . $editingId]
				);
				$hasChildren = $smcFunc['db_fetch_assoc']($request);
				$smcFunc['db_free_result']($request);
				if ($hasChildren) {
					fatal_lang_error('tp-menu-parent-has-children', false);
				}
			}

			$menuicon = $mid === 0 && $parent === '' ? TPUtil::menuIconFilename($_POST['tp_menu_icon'] ?? null) : '';

			$isSeparator = $mtype === 'separator';
			if ($isSeparator) {
				if ($mid !== 0 || $parent === '') {
					fatal_lang_error('tp-menu-invalid-destination', false);
				}
				$mtype = 'menu:separator';
				$mtitle = $txt['tp-menu-separator'];
				$mnewlink = '0';
			}
			elseif (is_string($mtype) && isset($menuActions[$mtype])) {
				$mtype = ($mid === 0 ? 'menu' : '') . $menuActions[$mtype][0];
			}
			elseif ($mtype === 'cats' || $mtype === 'arti') {
				$id = filter_var($mtype === 'cats' ? $mcat : $mart, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				if ($id === false) {
					fatal_lang_error('tp-menu-invalid-destination', false);
				}

				$route = $mtype === 'cats' ? 'cat' : 'page';
				$mtype = $mid === 0 ? 'menu?' . $route . '=' . $id : $mtype . $id;
			}
			elseif ($mtype === 'dlitem' || $mtype === 'dlcat') {
				$id = filter_var($_POST['tp_menu_' . $mtype] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				if ($id === false) {
					fatal_lang_error('tp-menu-invalid-destination', false);
				}

				$url = '?action=tportal;sa=download;dl=' . substr($mtype, 2) . $id;
				$mtype = $mid === 0 ? 'menu' . $url : $url;
			}
			elseif ($mtype === 'link' || $mtype === 'menu') {
				$mlink = is_string($mlink) ? trim($mlink) : '';
				if ($mlink === '' || preg_match('~[\x00-\x1f\x7f"<>]|^(?!https?://)[a-z][a-z0-9+.-]*:~i', html_entity_decode($mlink, ENT_QUOTES, 'UTF-8'))) {
					fatal_lang_error('tp-menu-invalid-destination', false);
				}

				$mtype = $mid === 0 || $mtype === 'menu' ? 'menu' . $mlink : $mlink;
			}
			elseif ($mid !== 0 && $mtype == 'head') {
				$mtype = 'head' . $mhead;
			}
			elseif ($mid !== 0 && $mtype == 'spac') {
				$mtype = 'spac';
			}
			else {
				fatal_lang_error('tp-menu-invalid-destination', false);
			}

			$msub = $mid === 0 ? ($isFreeUrl ? 'url' : '0') : max(0, min(3, (int) ($_POST['tp_menu_sub'] ?? 0)));
			$mpos = $mid === 0 ? ($parent !== '' ? 'child:' . $parent : ($_POST['tp_menu_position'] ?? 'home')) : '';
			if (!is_string($mpos) || ($parent === '' && strpos($mpos, 'child:') === 0)) {
				fatal_lang_error('tp-menu-invalid-parent', false);
			}

			$visibilityGroups = '';
			if ($mid === 0 && !$isSeparator) {
				$selectedGroups = $_POST['tp_menu_groups'] ?? [];
				$selectedGroups = is_array($selectedGroups) ? array_filter($selectedGroups, 'is_string') : [];
				$groups = tp_menu_membergroups();
				$availableGroups = array_column($groups, 'id');
				$actionType = $isFreeUrl ? null : TPUtil::menuActionType(substr($mtype, 4));
				if ($actionType !== null) {
					$availableGroups = tp_menu_action_groups($groups)[$actionType];
				}
				$visibilityGroups = implode(',', array_intersect($availableGroups, $selectedGroups));
				if ($selectedGroups && $visibilityGroups === '') {
					fatal_lang_error('tp-menu-no-allowed-groups', false);
				}
			}

			$languageTitles = [];
			if (!$isSeparator && $mtype !== 'spac') {
				if ($editingId > 0) {
					$request = $smcFunc['db_query']('', '
						SELECT value9 FROM {db_prefix}tp_variables
						WHERE id = {int:id} AND type = {string:type} LIMIT 1',
						['id' => $editingId, 'type' => 'menubox']
					);
					$stored = $smcFunc['db_fetch_assoc']($request);
					$smcFunc['db_free_result']($request);
					$languageTitles = TPUtil::menuItemSettings($stored['value9'] ?? null)['titles'];
				}

				$submittedTitles = $_POST['tp_menu_titles'] ?? [];
				if (is_array($submittedTitles) && $submittedTitles) {
					get_langfiles();
					foreach ($context['TPortal']['langfiles'] as $languageId => $languageName) {
						if (!isset($submittedTitles[$languageId]) || !is_string($submittedTitles[$languageId])) {
							continue;
						}
						$title = trim(strip_tags($submittedTitles[$languageId]));
						if ($title === '') {
							unset($languageTitles[$languageId]);
						}
						else {
							$languageTitles[$languageId] = $title;
						}
					}
				}
			}
			$menuSettings = $languageTitles ? json_encode(['groups' => $visibilityGroups, 'titles' => $languageTitles], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : $visibilityGroups;

			if ($from === 'singlemenuedit') {
				$id = filter_var($_POST['tpadmin_form_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				if ($id === false) {
					redirectexit('action=tpadmin;sa=menubox;mid=' . $mid);
				}

				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_variables
					SET value1 = {string:name}, value2 = {string:newlink}, value3 = {string:destination},
						value4 = {string:indent}, subtype2 = {int:menu}, value7 = {string:position}, value8 = {string:icon},
						value9 = {string:menu_settings},
						subtype = CASE WHEN {int:protected} = 1 THEN {string:protected_marker} ELSE subtype END
					WHERE id = {int:id} AND type = {string:type}',
					[
						'name' => $mtitle,
						'newlink' => $mnewlink,
						'destination' => $mtype,
						'indent' => $msub,
						'menu' => $mid,
						'position' => $mpos,
						'icon' => $menuicon,
						'menu_settings' => $menuSettings,
						'protected' => (int) $isProtected,
						'protected_marker' => TP_PROTECTED_MENU_SUBTYPE,
						'id' => $id,
						'type' => 'menubox',
					]
				);

				updateSettings(['settings_updated' => time()]);
				redirectexit('action=tpadmin;linkedit=' . $id . ';' . $context['session_var'] . '=' . $context['session_id']);
			}


			$smcFunc['db_insert'](
				'INSERT',
				'{db_prefix}tp_variables',
				[
					'value1' => 'string',
					'value2' => 'string',
					'value3' => 'string',
					'type' => 'string',
					'value4' => 'string',
					'value5' => 'int',
					'subtype2' => 'int',
					'value7' => 'string',
					'value8' => 'string',
					'value9' => 'string',
				],
				[$mtitle, $mnewlink, $mtype, 'menubox', $msub, -1, $mid, $mpos, $menuicon, $menuSettings],
				['id']
			);

			redirectexit('action=tpadmin;sa=menubox;mid=' . $mid);
		}
		// submitted ones
		elseif ($from == 'submission') {
			checkSession('post');
			isAllowedTo('tp_articles');

			$ccats = [];
			// check if we have some values
			foreach ($_POST as $what => $value) {
				if (substr($what, 0, 21) == 'tp_article_submission') {
					$ccats[] = substr($what, 21);
				}
				elseif ($what == 'tp_article_cat') {
					$straycat = $value;
				}
				elseif ($what == 'tp_article_new') {
					$straynewcat = $value;
				}
			}
			// update
			if (isset($straycat) && sizeof($ccats) > 0) {
				$category = $straycat;
				if ($category == 0 && !empty($straynewcat)) {
					// if new category create it first.
					$request = $smcFunc['db_insert'](
						'INSERT',
						'{db_prefix}tp_variables',
						[
							'value1' => 'string',
							'value2' => 'string',
							'type' => 'string',
						],
						[$straynewcat, '0', 'category'],
						['id']
					);
					$newcategory = $smcFunc['db_insert_id']('{db_prefix}tp_variables', 'id');
				}
				// now go through each article and put it into the category.
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_articles
					SET approved = {int:approved}, category = {int:cat}
					WHERE id IN ({array_int:artid})',
					[
						'approved' => 1,
						'cat' => !empty($newcategory) ? $newcategory : $category,
						'artid' => $ccats,
					]
				);
				$smcFunc['db_query'](
					'',
					'
					DELETE FROM {db_prefix}tp_variables
					WHERE type = {string:type}
					AND value5 IN ({array_int:val5})',
					[
						'type' => 'art_not_approved',
						'val5' => $ccats,
					]
				);
			}
			return $from;
		}
		// from blocks screen
		elseif ($from == 'blocks') {
			checkSession('post');

			require_once SOURCEDIR . '/TPBlock.php';
			$blockTab = $_POST['block_tab'] ?? null;
			if ($blockTab !== null && !in_array($blockTab, blockAdminTabs(), true)) {
				return 'blocks';
			}

			if (($blockTab === null || $blockTab === 'settings') && allowedTo('tp_settings')) {
				// Add boolean fields from the block settings form here.
				foreach (['admin_showblocks', 'blocks_edithide', 'uselangoption', 'use_block_scheduling'] as $setting) {
					$field = 'tp_' . $setting;
					$updateArray[$setting] = TPUtil::checkboxChecked($field) ? 1 : 0;
					// Skip these fields in the generic POST loop.
					unset($_POST[$field]);
				}
				updateTPSettings($updateArray, !isset($context['TPortal']['use_block_scheduling']));
			}

			if ($blockTab !== 'settings' && allowedTo('tp_blocks')) {
				$canManageCodeBlocks = allowedTo('admin_forum');
				$typeCondition = $canManageCodeBlocks ? '' : ' AND type NOT IN (10, 11)';
				foreach ($_POST as $what => $value) {
					if (!$canManageCodeBlocks && substr($what, 0, 4) === 'type' && TPBlock::isExecutableBlockType((int) $value)) {
						continue;
					}
					if (substr($what, 0, 3) == 'pos') {
						$where = substr($what, 3);
						if (is_numeric($where)) {
							$smcFunc['db_query'](
								'',
								'
								UPDATE {db_prefix}tp_blocks
								SET pos = {int:pos}
								WHERE id = {int:blockid}',
								[
									'pos' => $value,
									'blockid' => $where
								]
							);
						}
					}
					elseif (substr($what, 0, 6) == 'addpos') {
						$where = substr($what, 6);
						if (is_numeric($where)) {
							$smcFunc['db_query'](
								'',
								'
								UPDATE {db_prefix}tp_blocks
								SET pos = (pos + 11)
								WHERE id = {int:blockid}',
								[
									'blockid' => $where
								]
							);
						}
					}
					elseif (substr($what, 0, 6) == 'subpos') {
						$where = substr($what, 6);
						if (is_numeric($where)) {
							$smcFunc['db_query'](
								'',
								'
								UPDATE {db_prefix}tp_blocks SET pos = (pos - 11)
								WHERE id = {int:blockid}',
								[
									'blockid' => $where
								]
							);
						}
					}
					elseif (substr($what, 0, 5) == 'title') {
						$where = strip_tags(substr($what, 5));
						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_blocks
							SET title = {string:title}
							WHERE id = {int:blockid}',
							[
								'title' => $canManageCodeBlocks ? $value : htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false),
								'blockid' => $where,
							]
						);
					}
					elseif (substr($what, 0, 9) == 'blockbody') {
						$where = substr($what, 9);
						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_blocks
							SET body = {string:body}
							WHERE id = {int:blockid}' . $typeCondition,
							[
								'body' => $value,
								'blockid' => $where,
							]
						);
					}
					elseif (substr($what, 0, 4) == 'type') {
						// Check to see if the type has changed.
						$where = substr($what, 4);
						$request = $smcFunc['db_query'](
							'',
							'
                        	SELECT type FROM {db_prefix}tp_blocks
                        	WHERE id = {int:id} LIMIT 1',
							['id' => $where]
						);
						if ($smcFunc['db_num_rows']($request) > 0) {
							$row = $smcFunc['db_fetch_assoc']($request);
							$smcFunc['db_free_result']($request);
							if ($row['type'] != $value) {
								$defaultSetting = TPBlock::getInstance()->getBlockDefault($value) ?? '';
								$smcFunc['db_query'](
									'',
									'
									UPDATE {db_prefix}tp_blocks
									SET settings = {string:data}, type = {int:blocktype}, body = {string:defaultbody}
									WHERE id = {int:blockid}' . $typeCondition,
									['data' => json_encode($defaultSetting), 'blocktype' => $value, 'blockid' => $where, 'defaultbody' => '']
								);
							}
						}
					}
				}
			}
			return $blockTab === null ? 'blocks' : 'blocks;block_tab=' . $blockTab;
		}
		// from editing block
		elseif ($from == 'addblock') {
			checkSession('post');
			isAllowedTo('tp_blocks');

			$title = empty($_POST['tp_addblocktitle']) ? $txt['tp-no_title'] : ($_POST['tp_addblocktitle']);
			$panel = $_POST['tp_addblockpanel'];
			$type = $_POST['tp_addblock'];
			if (!is_numeric($type)) {
				if (substr($type, 0, 3) == 'mb_') {
					$request = $smcFunc['db_query'](
						'',
						'
						SELECT * FROM {db_prefix}tp_blocks
						WHERE id = {int:blockid}',
						[
							'blockid' => substr($type, 3)
						]
					);
					if ($smcFunc['db_num_rows']($request) > 0) {
						$cp = $smcFunc['db_fetch_assoc']($request);
						$smcFunc['db_free_result']($request);
					}
				}
				else {
					isAllowedTo('admin_forum');
					$od = TPparseModfile(file_get_contents($context['TPortal']['blockcode_upload_path'] . $type . '.blockcode'), ['code']);
				}
			}
			$defblocks = ['18', '19'];
			if (in_array($type, $defblocks)) {
				$body = '0';
			}
			else {
				$body = '';
			}
			if (isset($od['code'])) {
				$body = tp_convertphp($od['code']);
				$type = 10;
			}
			if (TPBlock::isExecutableBlockType((int) ($cp['type'] ?? $type))) {
				isAllowedTo('admin_forum');
			}

			$request = $smcFunc['db_query'](
				'',
				'
                SELECT pos FROM {db_prefix}tp_blocks
                WHERE bar = {int:bar}
                ORDER BY pos DESC LIMIT 1',
				[
					'bar' => $panel
				]
			);
			if ($smcFunc['db_num_rows']($request) > 0) {
				$pos = $smcFunc['db_fetch_assoc']($request);
				$pos = $pos['pos'] + 1;
				$smcFunc['db_free_result']($request);
			}
			else {
				$pos = 0;
			}

			if (isset($cp)) {
				$smcFunc['db_insert'](
					'INSERT',
					'{db_prefix}tp_blocks',
					[
						'type' => 'int',
						'frame' => 'string',
						'title' => 'string',
						'body' => 'string',
						'access' => 'string',
						'bar' => 'int',
						'pos' => 'int',
						'off' => 'int',
						'visible' => 'string',
						'lang' => 'string',
						'display' => 'string',
						'settings' => 'string',
					],
					[
						$cp['type'],
						$cp['frame'],
						$title,
						$cp['body'],
						$cp['access'],
						$panel,
						$pos,
						1,
						1,
						$cp['lang'],
						$cp['display'],
						$cp['settings'],
					],
					['id']
				);
			}
			else {
				$defaultBlock = TPBlock::getInstance()->getBlockDefault();

				$smcFunc['db_insert'](
					'INSERT',
					'{db_prefix}tp_blocks',
					[
						'type' => 'int',
						'frame' => 'string',
						'title' => 'string',
						'body' => 'string',
						'access' => 'string',
						'bar' => 'int',
						'pos' => 'int',
						'off' => 'int',
						'visible' => 'string',
						'lang' => 'string',
						'display' => 'string',
						'settings' => 'string',
					],
					[$type, 'theme', $title, $body, '-1,0,1', $panel, $pos, 1, 1, '', 'allpages', json_encode($defaultBlock[$type])],
					['id']
				);
			}

			$where = $smcFunc['db_insert_id']('{db_prefix}tp_blocks', 'id');
			if (!empty($where)) {
				redirectexit('action=tpadmin&amp;sa=editblock&amp;id=' . $where . ';sesc=' . $context['session_id']);
			}
			else {
				redirectexit('action=tpadmin;sa=blocks');
			}
		}
		// from editing block
		elseif ($from == 'blockedit') {
			checkSession('post');
			isAllowedTo('tp_blocks');

			$where = is_numeric($_POST['tpadmin_form_id']) ? (int) $_POST['tpadmin_form_id'] : 0;
			$tpBlock = TPBlock::getInstance();
			$block = $tpBlock->getBlock($where);
			if (empty($block)) {
				fatal_lang_error('tp-notablock', false);
			}

			$blockType = (int) $block['type'];
			$canManageCodeBlocks = allowedTo('admin_forum');
			$codeReadOnly = !$canManageCodeBlocks && TPBlock::isExecutableBlockType($blockType);
			$requestedType = (int) ($_POST['tp_block_type'] ?? $blockType);
			if (!is_string($tpBlock->getBlockType($requestedType))) {
				$requestedType = $blockType;
			}
			if (!$canManageCodeBlocks && !$codeReadOnly && TPBlock::isExecutableBlockType($requestedType)) {
				isAllowedTo('admin_forum');
			}
			$typeCondition = $canManageCodeBlocks ? '' : ' AND type = ' . $blockType;
			$blockSettings = (array) json_decode($block['settings'], true);
			if (!empty($context['TPortal']['use_block_scheduling'])) {
				try {
					$publication = TPPublication::parsePublicationSchedule($_POST, $blockSettings, 'tp_block_');
				}
				catch (InvalidArgumentException $e) {
					fatal_lang_error($e->getMessage(), false);
				}
			}
			else {
				$publication = array_fill_keys(['pub_start', 'pub_end', 'pub_yearly_start', 'pub_yearly_end', 'pub_recurrence'], null);
				$publication = array_intersect_key($blockSettings, $publication) + $publication;
			}

			$tpgroups = [];
			$access = [];
			$titleLanguages = getBlockTitleLanguages();
			$translatedTitles = [];
			foreach (array_chunk(explode('|', $block['lang']), 2) as $translation) {
				if (isset($translation[1]) && $translation[0] !== '') {
					$translatedTitles[$translation[0]] = $translation[1];
				}
			}
			$typechange = !$codeReadOnly && $blockType !== $requestedType;
			if ($typechange) {
				$blockSettings = $tpBlock->getBlockDefault()[$requestedType] ?? [];
			}

			foreach ($_POST as $what => $value) {
				// We have a empty post value just skip it
				//				if(empty($value) && $value == '') {
				//					continue;
				//				}
				if (substr($what, 0, 9) == 'tp_block_') {
					$setting = substr($what, 9);

					if ($setting == 'body' && !$codeReadOnly) {
						// If we came from WYSIWYG then turn it back into BBC regardless.
						if (!empty($_REQUEST['tp_block_body_mode']) && isset($_REQUEST['tp_block_body'])) {
							require_once $sourcedir . '/Subs-Editor.php';
							$_REQUEST['tp_block_body'] = html_to_bbc($_REQUEST['tp_block_body']);
							// We need to unhtml it now as it gets done shortly.
							$_REQUEST['tp_block_body'] = un_htmlspecialchars($_REQUEST['tp_block_body']);
							// We need this for everything else.
							$value = $_POST['tp_block_body'] = $_REQUEST['tp_block_body'];
						}

						if ($requestedType == 5) {
							$value = TPUtil::prepareBBCForStorage($value);
						}

						// PHP block?
						if ($requestedType == 10) {
							$snippet = $_POST['tp_blockcode'] ?? '0';
							if ($canManageCodeBlocks && (int) $block['type'] === 10 && isset($_POST['blockcode_save'])
								&& is_string($snippet) && $snippet !== '' && $snippet !== '0' && strpbrk($snippet, "/\\\0") === false) {
								$path = $context['TPortal']['blockcode_upload_path'] . $snippet . '.blockcode';
								$file = @file_get_contents($path);
								$code = $file === false ? [] : TPparseModfile($file, ['code']);
								if (isset($code['code']) && $code['code'] !== '') {
									if (isset($_POST['blockcode_overwrite'])) {
										$value = $code['code'];
									}
									else {
										$separator = $value === '' || substr($value, -1) === "\n" ? '' : "\n";
										$value .= $separator . $code['code'];
									}
								}
							}
							$value = tp_convertphp($value);
						}

						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_blocks
							SET body = {string:value}
							WHERE id = {int:blockid}' . $typeCondition,
							['value' => $value, 'blockid' => $where]
						);
					}
					elseif ($setting == 'title') {
						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_blocks
							SET title = {string:title}
							WHERE id = {int:blockid}' . $typeCondition,
							['title' => $canManageCodeBlocks ? $value : htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false), 'blockid' => $where]
						);
					}
					elseif ($setting == 'body_mode' || $setting == 'body_choice' || $setting == 'body_pure') {
						$go = '';
					}
					elseif ($setting == 'frame' && (!$codeReadOnly || in_array($value, ['theme', 'frame', 'title', 'none'], true))) {
						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_blocks
							SET frame = {string:val}
							WHERE id = {int:blockid}' . $typeCondition,
							['val' => $value, 'blockid' => $where]
						);
					}
					elseif (substr($setting, 0, 4) == 'set_') {
						$name = substr($setting, 4);
						if (!$codeReadOnly || in_array($name, ['panelstyle', 'showwidth', 'custblockstyle'], true)) {
							$blockSettings = $tpBlock->filterDisplaySettings($codeReadOnly ? $blockType : $requestedType, [$name => $value]) + $blockSettings;
						}
					}
					elseif (in_array($setting, ['off', 'visible'], true) && in_array($value, ['0', '1'], true)) {
						$smcFunc['db_query'](
							'',
							'
							UPDATE {db_prefix}tp_blocks
							SET ' . $setting . ' = {int:val}
							WHERE id = {int:blockid}' . $typeCondition,
							['val' => (int) $value, 'blockid' => $where]
						);
					}
				}
				elseif (substr($what, 0, 8) == 'tp_group') {
					$tpgroups[] = substr($what, 8);
				}
				elseif (substr($what, 0, 10) == 'actiontype') {
					$access[] = '' . $value;
				}
				elseif (substr($what, 0, 9) == 'boardtype') {
					$access[] = 'board=' . $value;
				}
				elseif (substr($what, 0, 11) == 'articletype') {
					$access[] = 'tpage=' . $value;
				}
				elseif (substr($what, 0, 12) == 'categorytype') {
					$access[] = 'tpcat=' . $value;
				}
				elseif (substr($what, 0, 8) == 'langtype') {
					$access[] = 'tlang=' . $value;
				}
				elseif (substr($what, 0, 9) == 'dlcattype') {
					$access[] = 'dlcat=' . $value;
				}
				elseif (substr($what, 0, 9) == 'tpmodtype') {
					$access[] = 'tpmod=' . $value;
				}
				elseif (substr($what, 0, 9) == 'custotype' && !empty($value)) {
					$items = explode(',', $value);
					foreach ($items as $iti => $it) {
						$access[] = '' . $it;
					}
				}
				elseif (substr($what, 0, 8) == 'tp_lang_') {
					$titleLanguage = substr($what, 8);
					if (isset($titleLanguages[$titleLanguage]) && is_string($value)) {
						$translatedTitles[$titleLanguage] = $canManageCodeBlocks ? $value : htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
					}
				}
				elseif (substr($what, 0, 18) == 'tp_userbox_options') {
					if (!isset($userbox)) {
						$userbox = [];
					}
					$userbox[] = $value;
				}
				elseif (substr($what, 0, 8) == 'tp_theme') {
					$theme = substr($what, 8);
					if (!isset($themebox)) {
						$themebox = [];
					}
					// get the path too
					if (isset($_POST['tp_path' . $theme])) {
						$tpath = $_POST['tp_path' . $theme];
					}
					else {
						$tpath = '';
					}

					$themebox[] = $theme . '|' . $value . '|' . $tpath;
				}
			}
			$lang = [];
			foreach ($translatedTitles as $titleLanguage => $translatedTitle) {
				$lang[] = $titleLanguage . '|' . $translatedTitle;
			}

			// construct the access++
			$smcFunc['db_query'](
				'',
				'
				UPDATE {db_prefix}tp_blocks
				SET	display = {string:acc2},
					access = {string:acc},
					lang = {string:lang},
					type = {int:blocktype},
					settings = {string:settings}' . ($typechange ? ', body = {string:defaultbody}' : '') . '
				WHERE id = {int:blockid}' . $typeCondition,
				[
					'acc2' => implode(',', $access),
					'acc' => implode(',', $tpgroups),
					'lang' => implode('|', $lang),
					'blocktype' => $codeReadOnly ? $blockType : $requestedType,
					'settings' => json_encode($publication + $tpBlock->filterDisplaySettings($codeReadOnly ? $blockType : $requestedType, $blockSettings)),
					'blockid' => $where,
				] + ($typechange ? ['defaultbody' => ''] : [])
			);

			if (isset($userbox)) {
				$updateArray['userbox_options'] = implode(',', $userbox);
			}

			if (!$codeReadOnly && !$typechange && isset($themebox)) {
				$smcFunc['db_query'](
					'',
					'
					UPDATE {db_prefix}tp_blocks
					SET body = {string:body}
					WHERE id = {int:blockid}' . $typeCondition,
					['body' => implode(',', $themebox), 'blockid' => $where, ]
				);
			}

			// check if uploaded picture
			if (!$codeReadOnly && isset($_FILES['qup_blockbody']) && file_exists($_FILES['qup_blockbody']['tmp_name'])) {
				$name = TPuploadpicture('qup_blockbody', null, $context['TPortal']['image_upload_path'], true, true);
				tp_createthumb($context['TPortal']['image_upload_path'] . $name, 50, 50, $context['TPortal']['image_upload_path'] . 'thumbs/thumb_' . $name);
			}

			$panel = $_POST['tp_block_panel'] ?? null;
			$panelId = is_string($panel) ? $tpBlock->getBlockBarId($panel) : false;
			if ($panelId !== false && $panelId !== (int) $block['bar']) {
				$tpBlock->updateBlock($where, ['bar' => $panelId]);
			}

			updateTPSettings($updateArray);

			$openSections = $_POST['tp_block_open_sections'] ?? null;
			if (is_string($openSections)) {
				$_SESSION['tp_block_open_sections'][$where] = array_intersect(
					['management', 'publication', 'visibility', 'appearance', 'placement'],
					explode(',', $openSections)
				);
			}

			redirectexit('action=tpadmin&amp;sa=editblock&amp;id=' . $where . ';' . $context['session_var'] . '=' . $context['session_id']);
		}
		// Editing an article?
		elseif (substr($from, 0, 11) == 'editarticle') {
			require_once SOURCEDIR . '/TPArticle.php';
			return articleEdit();
		}
	}
	else {
		return;
	}
}

function get_langfiles()
{
	global $context;

	// Get all installed languages for language-specific titles.
	$context['TPortal']['langfiles'] = [];
	$languages = getLanguages();

	if (is_array($languages)) {
		foreach ($languages as $l => $ln) {
			$context['TPortal']['langfiles'][$l] = $ln['name'];
		}
	}
}

function getBlockTitleLanguages(): array
{
	global $context;

	get_langfiles();
	$languages = $context['TPortal']['langfiles'];

	return count($languages) > 1 ? $languages : [];
}

function get_catlayouts()
{
	global $context, $txt;

	// setup the layoutboxes
	$context['TPortal']['admin_layoutboxes'] = [
		['value' => '1', 'label' => $txt['tp-catlayout1']],
		['value' => '2', 'label' => $txt['tp-catlayout2']],
		['value' => '4', 'label' => $txt['tp-catlayout4']],
		['value' => '8', 'label' => $txt['tp-catlayout8']],
		['value' => '6', 'label' => $txt['tp-catlayout6']],
		['value' => '5', 'label' => $txt['tp-catlayout5']],
		['value' => '3', 'label' => $txt['tp-catlayout3']],
		['value' => '9', 'label' => $txt['tp-catlayout9']],
	];
	if (allowedTo('admin_forum')) {
		$context['TPortal']['admin_layoutboxes'][] = ['value' => '7', 'label' => $txt['tp-catlayout7']];
	}
}

function get_boards()
{
	global $context, $smcFunc;

	$context['TPortal']['boards'] = [];
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT b.id_board as id, b.name, b.board_order
		FROM {db_prefix}boards as b
		WHERE 1=1
		ORDER BY b.board_order ASC',
		[]
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$context['TPortal']['boards'][] = $row;
		}

		$smcFunc['db_free_result']($request);
	}
}

function get_articles()
{
	global $context, $smcFunc;

	$context['TPortal']['edit_articles'] = [];

	$request = $smcFunc['db_query']('', '
		SELECT id, subject, shortname FROM {db_prefix}tp_articles
		WHERE approved = 1 AND off = 0
		ORDER BY subject ASC');

	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$context['TPortal']['edit_articles'][] = TPArticle::withDisplayTitle($row);
		}

		$smcFunc['db_free_result']($request);
	}
}

function get_catnames()
{
	global $context, $smcFunc;

	$context['TPortal']['catnames'] = [];

	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id, value1 FROM {db_prefix}tp_variables
		WHERE type = {string:type}',
		['type' => 'category']
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$context['TPortal']['catnames'][$row['id']] = $row['value1'];
		}

		$smcFunc['db_free_result']($request);
	}
}
