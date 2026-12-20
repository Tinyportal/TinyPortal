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
use TinyPortal\Article as TPArticle;
use TinyPortal\Block as TPBlock;
use TinyPortal\Util as TPUtil;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

function TPBlockActions(&$subActions)
{
	$subActions = array_merge(
		[
			'showblock' => ['TPBlock.php', 'showBlock',   []],
		],
		$subActions
	);
}

function getBlocks()
{
	global $context, $scripturl, $user_info, $smcFunc, $modSettings;

	$tpBlock = TPBlock::getInstance();

	$now = time();
	// setup the containers
	$blocks = $tpBlock->getBlockType();

	$context['TPortal']['hide_frontbar_forum'] = 0;

	$fetch_articles = [];
	$fetch_article_titles = [];

	$count = array_flip($tpBlock->getBlockPanel());
	foreach ($count as $k => $v) {
		$count[$k] = 0;
	}

	$panels = $tpBlock->getBlockBar();
	$availableBlocks = $tpBlock->getBlockPermissions();
	if (is_array($availableBlocks) && count($availableBlocks)) {
		foreach ($availableBlocks as $row) {
			// some tests to minimize sql calls
			if ($row['type'] == TP_BLOCK_THEMEBOX) {
				$test_themebox = true;
			}
			elseif ($row['type'] == TP_BLOCK_ARTICLEBOX) {
				$test_articlebox = true;
				if (is_numeric($row['body'])) {
					$fetch_articles[] = $row['body'];
				}
			}
			elseif ($row['type'] == TP_BLOCK_CATMENU || $row['type'] == TP_BLOCK_SITEMAP) {
				$test_menubox = true;
			}
			elseif ($row['type'] == TP_BLOCK_CATEGORYBOX) {
				$test_catbox = true;
				if (is_numeric($row['body'])) {
					$fetch_article_titles[] = $row['body'];
				}
			}
			elseif ($row['type'] == TP_BLOCK_SHOUTBOX) {
				call_integration_hook('integrate_tp_shoutbox', [&$row]);
			}

			// decode the block settings
			$set = json_decode($row['settings'], true) ?? [];
			$can_manage = allowedTo('tp_blocks');

			$blocks[$panels[$row['bar']]][$count[$panels[$row['bar']]]] = [
				'frame' => $row['frame'],
				'title' => strip_tags($row['title'], '<center>'),
				'type' => $tpBlock->getBlockType($row['type']),
				'body' => $row['body'],
				'visible' => $row['visible'],
				'settings' => $row['settings'],
				'id' => $row['id'],
				'lang' => $row['lang'],
				'display' => $row['display'],
				'can_manage' => $can_manage,
			] + $tpBlock->filterDisplaySettings((int) $row['type'], (array) $set);

			$count[$panels[$row['bar']]]++;
		}
	}

	// if a block displays an article
	if (isset($test_articlebox)) {
		$context['TPortal']['blockarticles'] = [];
		$tpArticle = new TPArticle();
		$articles = $tpArticle->getArticle($fetch_articles);
		if (is_array($articles)) {
			foreach ($articles as $article) {
				if (!TPArticle::canViewListedArticle($article)) {
					continue;
				}
				$context['TPortal']['blockarticles'][$article['id']] = $article;
				// setup the avatar code
				if ($modSettings['avatar_action_too_large'] == 'option_html_resize' || $modSettings['avatar_action_too_large'] == 'option_js_resize') {
					$avatar_width = !empty($modSettings['avatar_max_width_external']) ? ' width="' . $modSettings['avatar_max_width_external'] . '"' : '';
					$avatar_height = !empty($modSettings['avatar_max_height_external']) ? ' height="' . $modSettings['avatar_max_height_external'] . '"' : '';
				}
				else {
					$avatar_width = '';
					$avatar_height = '';
				}
				$context['TPortal']['blockarticles'][$article['id']]['avatar'] = set_avatar_data(
					[
						'avatar' => $article['avatar'],
						'email' => $article['email_address'],
						'filename' => !empty($article['filename']) ? $article['filename'] : '',
						'id_attach' => $article['id_attach'],
						'attachment_type' => $article['attachment_type'],
					]
				)['image'];
				// sort out the options
				$context['TPortal']['blockarticles'][$article['id']]['visual_options'] = [];
				// since these are inside blocks, some stuff has to be left out
				$context['TPortal']['blockarticles'][$article['id']]['frame'] = 'none';
			}
		}
	}

	// any cat listings from blocks?
	if (isset($test_catbox) && !empty($fetch_article_titles)) {
		$tpArticle = new TPArticle();
		$categoryIds = array_intersect(array_map('intval', $fetch_article_titles), tp_searchable_article_categories());
		$categories = $categoryIds ? $tpArticle->getArticlesInCategory(array_values($categoryIds), false, true) : [];
		if (!isset($context['TPortal']['blockarticle_titles'])) {
			$context['TPortal']['blockarticle_titles'] = [];
		}
		if (is_array($categories)) {
			foreach ($categories as $row) {
				if (empty($row['author'])) {
					global $memberContext;
					loadMemberData($row['author_id']);
					loadMemberContext($row['author_id']);
					$row['real_name'] = $memberContext[$row['author_id']]['username'];
				}
				else {
					$row['real_name'] = $row['author'];
				}
				$context['TPortal']['blockarticle_titles'][$row['category']][$row['date'] . '_' . $row['id']] = [
					'id' => $row['id'],
					'subject' => $row['subject'],
					'subject_html' => TPArticle::escapeDisplayTitle((string) $row['subject']),
					'shortname' => $row['shortname'] != '' ? $row['shortname'] : $row['id'],
					'category' => $row['category'],
					'poster' => '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>',
				];
			}
		}
	}

	// get menubox items
	if (isset($test_menubox)) {
		TPortal_menubox();
	}

	// for tpadmin
	$context['TPortal']['adminleftpanel'] = $context['TPortal']['leftpanel'];
	$context['TPortal']['adminrightpanel'] = $context['TPortal']['rightpanel'];
	$context['TPortal']['admincenterpanel'] = $context['TPortal']['centerpanel'];
	$context['TPortal']['adminbottompanel'] = $context['TPortal']['bottompanel'];
	$context['TPortal']['admintoppanel'] = $context['TPortal']['toppanel'];
	$context['TPortal']['adminlowerpanel'] = $context['TPortal']['lowerpanel'];

	// if admin specifies no blocks, no blocks are shown! likewise, if in admin or tpadmin screen, turn off blocks
	if (in_array($context['TPortal']['action'], ['moderate', 'theme', 'tpadmin', 'admin', 'ban', 'boardrecount', 'cleanperms', 'detailedversion', 'dumpdb', 'featuresettings', 'featuresettings2', 'findmember', 'maintain', 'manageattachments', 'manageboards', 'managecalendar', 'managesearch', 'membergroups', 'modlog', 'news', 'optimizetables', 'packageget', 'packages', 'permissions', 'pgdownload', 'postsettings', 'regcenter', 'repairboards', 'reports', 'serversettings', 'serversettings2', 'smileys', 'viewErrorLog', 'viewmembers'])) {
		$in_admin = true;
	}

	if ($context['TPortal']['action'] == 'tportal' && isset($_GET['dl']) && substr($_GET['dl'], 0, 5) == 'admin') {
		$in_admin = true;
		$context['current_action'] = 'admin';
	}

	if (($context['user']['is_admin'] && isset($_GET['noblocks'])) || ($context['TPortal']['hidebars_admin_only'] == '1' && isset($in_admin))) {
		tp_hidebars();
	}

	// check the panels
	foreach ($panels as $p => $panel) {
		// any blocks at all?
		if ($count[$panel] < 1) {
			$context['TPortal'][$panel . 'panel'] = 0;
		}
		// check the hide setting
		if (empty($context['TPortal']['not_forum']) && $context['TPortal']['hide_' . $panel . 'bar_forum'] == 1) {
			tp_hidebars($panel);
		}
	}
	$context['TPortal']['blocks'] = $blocks;
}

// Admin Actions
function TPBlockAdminActions(&$subActions)
{
	$subActions = array_merge(
		[
			'editblock' => ['TPBlock.php', 'editBlock',   []],
			'deleteblock' => ['TPBlock.php', 'deleteBlock', []],
			'saveblock' => ['TPBlock.php', 'saveBlock',   []],
		],
		$subActions
	);
}

function blockAdminTabs(): array
{
	return ['settings', 'left', 'right', 'top', 'center', 'front', 'lower', 'bottom'];
}

function tp_block_publication_tab(): string
{
	$requested = $_GET['block_tab'] ?? 'all';
	return in_array($requested, array_slice(blockAdminTabs(), 1), true) ? $requested : 'all';
}

function tp_prepare_block_publications()
{
	global $context, $scripturl, $txt;

	TPadd_linktree($scripturl . '?action=tpadmin;sa=blocks', $txt['tp-blocks']);
	TPadd_linktree($scripturl . '?action=tpadmin;sa=blocks;publication', $txt['tp-block-publications']);
	loadTemplate('TPPublication');
	loadJavaScriptFile('tinyportal/TPBlockPublications.js', ['default_theme' => true, 'defer' => true], 'tp_block_publications');

	$tpBlock = TPBlock::getInstance();
	$panelTabs = array_slice(blockAdminTabs(), 1);
	$selected = tp_block_publication_tab();
	$panels = array_fill_keys($selected === 'all' ? $panelTabs : [$selected], []);
	$bars = $tpBlock->getBlockBar();
	$blocks = $tpBlock->getBlockData(['id', 'title', 'bar', 'pos', 'off', 'settings'], []) ?? [];
	usort($blocks, static function (array $a, array $b): int {
		return ((int) $a['pos'] <=> (int) $b['pos']) ?: ((int) $a['id'] <=> (int) $b['id']);
	});

	$enabled = !empty($context['TPortal']['use_block_scheduling']);
	$now = time();
	foreach ($blocks as $block) {
		$panel = $bars[$block['bar']] ?? 'unknown';
		if ($selected !== 'all' && $panel !== $selected) {
			continue;
		}
		$saved = json_decode((string) $block['settings'], true);
		$schedule = is_array($saved) ? $saved : [];
		$mode = 'always';
		if (!empty($schedule['pub_recurrence'])) {
			$mode = 'recurring';
		}
		elseif (!empty($schedule['pub_yearly_start']) || !empty($schedule['pub_yearly_end'])) {
			$mode = 'yearly';
		}
		elseif (!empty($schedule['pub_start']) || !empty($schedule['pub_end'])) {
			$mode = 'once';
		}

		$status = 'tp-on';
		if (!empty($block['off'])) {
			$status = 'tp-off';
		}
		elseif ($mode !== 'always') {
			if (!$enabled) {
				$status = 'tp-block-publications-ignored';
			}
			else {
				$status = TPBlock::isPublished($schedule, $now)
					? 'tp-block-publications-within'
					: 'tp-block-publications-outside';
			}
		}

		$panels[$panel][] = ['id' => (int) $block['id'], 'title' => $block['title'], 'schedule' => $schedule, 'mode' => $mode, 'status' => $status];
	}
	$context['TPortal']['block_publication_tabs'] = array_merge(['all'], $panelTabs);
	$context['TPortal']['block_publication_tab'] = $selected;
	$context['TPortal']['block_publications'] = $panels;
}

function adminBlocks()
{
	global $context, $smcFunc, $txt, $settings, $scripturl;

	isAllowedTo('tp_blocks');
	if (isset($_GET['publication'])) {
		tp_prepare_block_publications();
		return;
	}


	$tpBlock = TPBlock::getInstance();
	$tabs = blockAdminTabs();
	$requestedTab = $_GET['block_tab'] ?? 'settings';
	$activeTab = in_array($requestedTab, $tabs, true) ? $requestedTab : 'settings';
	$context['TPortal']['block_tabs'] = $tabs;
	$context['TPortal']['block_tab'] = $activeTab;
	$canManageCodeBlocks = allowedTo('admin_forum');
	$context['TPortal']['can_manage_code_blocks'] = $canManageCodeBlocks;
	$blocksUrl = 'action=tpadmin;sa=blocks;block_tab=' . $activeTab;

	if (($context['TPortal']['subaction'] == 'blocks') && !isset($_GET['overview'])) {
		TPadd_linktree($scripturl . '?' . $blocksUrl, $txt['tp-blocks']);
	}

	if (isset($_GET['addblock'])) {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=addblock', $txt['tp-addblock']);
		$context['TPortal']['blockcodes'] = $canManageCodeBlocks ? TPcollectSnippets() : [];
		$blocks = $tpBlock->getBlocks();
		$context['TPortal']['copyblocks'] = $canManageCodeBlocks ? $blocks : array_filter(
			$blocks,
			static function (array $block): bool {
				return !TPBlock::isExecutableBlockType((int) $block['type']);
			}
		);
	}

	// Move the block up or down in the panel list of blocks
	if (isset($_GET['addpos']) || isset($_GET['subpos'])) {
		checksession('get');
		$positionChange = $_GET['addpos'] ?? $_GET['subpos'];
		$id = is_numeric($positionChange) ? $positionChange : 0;
		$current = $tpBlock->getBlockData(['pos', 'bar'], ['id' => $id])[0] ?? null;

		if ($current === null) {
			redirectexit($blocksUrl);
		}

		$new = $current['pos'] + (isset($_GET['addpos']) ? 1 : -1);
		$existing = $tpBlock->getBlockData('id', ['bar' => $current['bar'], 'pos' => $new])[0] ?? null;
		if ($existing !== null) {
			$tpBlock->updateBlock($existing['id'], ['pos' => $current['pos']]);
		}
		$tpBlock->updateBlock($id, ['pos' => $new]);
		redirectexit($blocksUrl);
	}

	// change the on/off
	if (isset($_GET['blockon'])) {
		checksession('get');
		$id = is_numeric($_GET['blockon']) ? $_GET['blockon'] : 0;
		$current = $tpBlock->getBlock($id);
		if ($current) {
			if ($current['off'] == 1) {
				$tpBlock->updateBlock($id, ['off' => '0']);
			}
			else {
				$tpBlock->updateBlock($id, ['off' => '1']);
			}
		}
		redirectexit($blocksUrl);
	}

	// remove it?
	if (isset($_GET['blockdelete'])) {
		checksession('get');
		$id = TPUtil::filter('blockdelete', 'get', 'int');
		if ($id > 0) {
			$tpBlock->deleteBlock($id);
		}
		redirectexit($blocksUrl);
	}

	foreach (['blockright', 'blockleft', 'blockcenter', 'blockfront', 'blockbottom', 'blocktop', 'blocklower'] as $block_location) {
		if (array_key_exists($block_location, $_GET)) {
			checksession('get');
			$id = is_numeric($_GET[$block_location]) ? $_GET[$block_location] : 0;
			$loc = $tpBlock->getBlockBarId(str_replace('block', '', $block_location));
			$tpBlock->updateBlock($id, ['bar' => $loc]);
			redirectexit($blocksUrl);
		}
	}

	// are we on overview screen?
	if (isset($_GET['overview'])) {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=blocks;overview', $txt['tp-blockoverview']);

		// Group active blocks by panel for the membergroup access overview.
		$blocksByPanel = [];
		$bars = $tpBlock->getBlockBar();
		foreach ($tpBlock->getActiveBlocks() as $row) {
			$panel = $bars[$row['bar']] ?? '';
			$blocksByPanel[$panel][] = [
				'id' => $row['id'],
				'title' => $row['title'],
				'type' => $row['type'],
				'access' => explode(',', $row['access']),
			];
		}
		$overviewTabs = array_slice($tabs, 1);
		$populatedTabs = array_intersect($overviewTabs, array_keys($blocksByPanel));
		$overviewTab = in_array($requestedTab, $overviewTabs, true)
			? $requestedTab
			: (reset($populatedTabs) ?: $overviewTabs[0]);
		$context['TPortal']['block_overview_tabs'] = $overviewTabs;
		$context['TPortal']['block_overview_tab'] = $overviewTab;
		$context['TPortal']['block_overview_open'] = TPUtil::positiveIds($_GET['open_blocks'] ?? []);
		$context['TPortal']['blockoverview'] = $blocksByPanel[$overviewTab] ?? [];
		get_grps(true, true);
		$context['html_headers'] .= '<script defer src="' . $settings['default_theme_url'] . '/scripts/tinyportal/TPBlockAccess.js?' . TPVERSION . '"></script>';
	}

	// or maybe adding it?
	if (isset($_GET['addblock'])) {
		get_articles();
		// check which side its mean to be on
		$context['TPortal']['blockside'] = $_GET['addblock'];
	}

	if ($context['TPortal']['subaction'] == 'panels') {
		TPadd_linktree($scripturl . '?action=tpadmin;sa=panels', $txt['tp-panels']);
	}
	else {
		foreach ($tpBlock->getBlockPanel() as $p => $pan) {
			if (isset($_GET[$pan])) {
				$context['TPortal']['panelside'] = $pan;
			}
		}
		$bars = $tpBlock->getBlockBar();
		$blocks = $tpBlock->getBlocks();
		if (is_countable($blocks) && count($blocks) > 0) {
			$bar = array_column($blocks, 'bar');
			$pos = array_column($blocks, 'pos');
			if (array_multisort($bar, SORT_ASC, $pos, SORT_ASC, $blocks)) {
				foreach ($blocks as $row) {
					// decode the block settings
					$set = json_decode($row['settings'], true) ?? [];
					$context['TPortal']['admin_' . $bars[$row['bar']] . 'block']['blocks'][] = [
						'code_read_only' => !$canManageCodeBlocks && TPBlock::isExecutableBlockType((int) $row['type']),
						'frame' => $row['frame'],
						'title' => $row['title'],
						'type' => $tpBlock->getBlockType($row['type']),
						'body' => $row['body'],
						'id' => $row['id'],
						'access' => $row['access'],
						'pos' => $row['pos'],
						'off' => $row['off'],
						'visible' => $row['visible'],
						'lang' => $row['lang'],
						'display' => $row['display'],
						'loose' => $row['display'] != '' ? true : false
					] + $tpBlock->filterDisplaySettings((int) $row['type'], (array) $set);
				}
			}
		}
	}
	get_articles();

	$context['html_headers'] .= '
	<script type="text/javascript" src="' . $settings['default_theme_url'] . '/scripts/editor.js?fin20"></script>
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
			var img = document.getElementsByTagName("img");
			for(var i = 0; i < img.length; i++)
			{
				if (img[i].classList.contains("toggleButton")) {
					var control = img[i].parentNode.tagName === "BUTTON" ? img[i].parentNode : img[i];
					control.onclick = toggleBlock.bind(img[i]);
				}
			}
		}
		function toggleBlock()
		{
			var target = this;
			var id = target.id.replace("blockonbutton", "");
			var Ajax = getXMLHttpRequest();
			Ajax.open("POST", "?action=tpadmin;blockon=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '");
			Ajax.setRequestHeader("Content-type", "application/x-www-form-urlencode");
			var source = target.src;
			target.src = "' . $settings['tp_images_url'] . '/ajax.gif"
			Ajax.onreadystatechange = function()
			{
				if(Ajax.readyState == 4)
				{
					target.src = source == "' . $settings['tp_images_url'] . '/TPactive1.png" ? "' . $settings['tp_images_url'] . '/TPactive2.png" : "' . $settings['tp_images_url'] . '/TPactive1.png";
				}
			}
			var params = "?action=tpadmin;blockon=" + id + ";' . $context['session_var'] . '=' . $context['session_id'] . '";
			Ajax.send(params);
		}
	// ]]></script>';
}

function editBlock($block_id = 0)
{
	global $settings, $context, $scripturl, $txt, $boarddir, $smcFunc;

	isAllowedTo('tp_blocks');
	if (loadLanguage('TPortalAdmin') == false) {
		loadLanguage('TPortalAdmin', 'english');
	}

	$tpBlock = TPBlock::getInstance();

	if (empty($block_id)) {
		$block_id = TPUtil::filter('id', 'get', 'int');
	}

	if (!is_numeric($block_id)) {
		fatal_error($txt['tp-notablock'], false);
	}

	checksession('get');

	require_once SOURCEDIR . '/TPortalAdmin.php';

	$row = $tpBlock->getBlock($block_id);
	$blockTab = is_array($row) ? $tpBlock->getBlockBar($row['bar']) : null;
	$blocksUrl = $scripturl . '?action=tpadmin;sa=blocks';
	if (in_array($blockTab, blockAdminTabs(), true)) {
		$blocksUrl .= ';block_tab=' . $blockTab;
	}
	TPadd_linktree($blocksUrl, $txt['tp-blocks']);
	TPadd_linktree($scripturl . '?action=tpadmin&amp;sa=editblock&amp;id=' . $block_id . ';' . $context['session_var'] . '=' . $context['session_id'], $txt['tp-editblock']);

	if (is_array($row)) {
		$context['TPortal']['block_code_read_only'] = !allowedTo('admin_forum') && TPBlock::isExecutableBlockType((int) $row['type']);
		$acc2 = explode(',', $row['display']);
		$set = json_decode($row['settings'], true) ?? [];
		$context['TPortal']['blockedit'] = $row + $tpBlock->filterDisplaySettings((int) $row['type'], (array) $set);
		$blockId = (int) $row['id'];
		$context['TPortal']['block_delete_url'] = $blocksUrl . ';' . $context['session_var'] . '=' . $context['session_id'] . ';blockdelete=' . $blockId;
		$context['TPortal']['block_open_sections'] = $_SESSION['tp_block_open_sections'][$blockId] ?? [];
		unset($_SESSION['tp_block_open_sections'][$blockId]);
		if (isset($_GET['open_publication'])) {
			$context['TPortal']['block_open_sections'][] = 'publication';
		}
		$context['TPortal']['block_edit_panels'] = $tpBlock->getBlockBar();
		$context['TPortal']['blockedit']['display2'] = $context['TPortal']['blockedit']['display'];
		$context['TPortal']['blockedit']['body'] = $row['body'];
		unset($context['TPortal']['blockedit']['display']);
		$context['TPortal']['blockedit']['display'] = [
			'action' => [],
			'board' => [],
			'page' => [],
			'cat' => [],
			'lang' => [],
			'tpmod' => [],
			'dlcat' => [],
			'custo' => [],
		];

		foreach ($acc2 as $ss => $svalue) {
			if (substr($svalue, 0, 6) == 'board=') {
				$context['TPortal']['blockedit']['display']['board'][] = substr($svalue, 6);
			}
			elseif (substr($svalue, 0, 6) == 'tpage=') {
				$context['TPortal']['blockedit']['display']['page'][] = substr($svalue, 6);
			}
			elseif (substr($svalue, 0, 6) == 'tpcat=') {
				$context['TPortal']['blockedit']['display']['cat'][] = substr($svalue, 6);
			}
			elseif (substr($svalue, 0, 6) == 'tpmod=') {
				$context['TPortal']['blockedit']['display']['tpmod'][] = substr($svalue, 6);
			}
			elseif (substr($svalue, 0, 6) == 'tlang=') {
				$context['TPortal']['blockedit']['display']['lang'][] = substr($svalue, 6);
			}
			elseif (substr($svalue, 0, 6) == 'dlcat=') {
				$context['TPortal']['blockedit']['display']['dlcat'][] = substr($svalue, 6);
			}
			elseif (substr($svalue, 0, 6) == 'custo=') {
				$context['TPortal']['blockedit']['display']['custo'] = substr($svalue, 6);
			}
			else {
				$context['TPortal']['blockedit']['display']['action'][] = $svalue;
			}
		}

		// Add in BBC editor before we call in template so the headers are there
		if ($context['TPortal']['blockedit']['type'] == '5') {
			$context['TPortal']['editor_id'] = 'tp_block_body';
			TP_prebbcbox($context['TPortal']['editor_id'], TPUtil::prepareBBCForEditor((string) $context['TPortal']['blockedit']['body']));
		}
		elseif ($row['type'] == 8) {
			call_integration_hook('integrate_tp_shoutbox', [&$row]);
		}
		elseif ($row['type'] == 20) {
			call_integration_hook('integrate_tp_blocks', [&$row]);
		}

		if ($context['TPortal']['blockedit']['lang'] != '') {
			$context['TPortal']['blockedit']['langfiles'] = [];
			$lang = explode('|', $context['TPortal']['blockedit']['lang']);
			$num = count($lang);
			for ($i = 0; $i + 1 < $num; $i = $i + 2) {
				$context['TPortal']['blockedit']['langfiles'][$lang[$i]] = $lang[$i + 1];
			}
		}
		// collect all available PHP block snippets
		$context['TPortal']['blockcodes'] = TPcollectSnippets();
		get_catnames();
		get_grps();
		$context['TPortal']['block_title_languages'] = getBlockTitleLanguages();
		get_boards();
		get_articles();
		tp_getDLcats();
		$context['TPortal']['edit_categories'] = [];
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT id, value1 as name
			FROM {db_prefix}tp_variables
			WHERE type = {string:type}
			ORDER BY value1',
			[
				'type' => 'category'
			]
		);

		if ($smcFunc['db_num_rows']($request) > 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$context['TPortal']['article_categories'][] = $row;
			}
			$smcFunc['db_free_result']($request);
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
		$request = $smcFunc['db_query'](
			'',
			'
			SELECT * FROM {db_prefix}tp_variables
			WHERE type = {string:type}
			ORDER BY value1 ASC',
			[
				'type' => 'menus'
			]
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
	}
	// if not throw an error
	else {
		fatal_error($txt['tp-blockfailure'], false);
	}

	$context['sub_template'] = 'editblock';

	if (!empty($context['TPortal']['use_block_scheduling'])) {
		require_once SOURCEDIR . '/TPPublication.php';
		tp_load_publication_editor();
	}
	loadtemplate('TPBlockLayout');
}

function saveBlock($block_id = 0)
{
	global $settings, $context, $scripturl, $txt, $boarddir, $smcFunc;

	checkSession('post');
	isAllowedTo('admin_forum');
	if (loadLanguage('TPortalAdmin') == false) {
		loadLanguage('TPortalAdmin', 'english');
	}

	if (empty($block_id)) {
		$block_id = TPUtil::filter('id', 'get', 'int');
	}

	// save a block?
	if (!is_numeric($block_id)) {
		fatal_error($txt['tp-notablock'], false);
	}

	if ($smcFunc['db_num_rows']($request) > 0) {
		$row = $smcFunc['db_fetch_assoc']($request);
		// check permission
		if (allowedTo('tp_blocks')) {
			$ok = true;
		}
		else {
			fatal_error($txt['tp-blocknotallowed'], false);
		}
		$smcFunc['db_free_result']($request);

		// loop through the values and save them
		foreach ($_POST as $what => $value) {
			if (substr($what, 0, 10) == 'blocktitle') {
				// make sure special charachters can't be done
				$value = strip_tags($value);
				$value = preg_replace('~&#\d+$~', '', $value);
				$val = substr($what, 10);
				$smcFunc['db_query'](
					'',
					'
                    UPDATE {db_prefix}tp_blocks
                    SET title = {string:title}
                    WHERE id = {int:blockid}',
					['title' => $value, 'blockid' => $val]
				);
			}
			elseif (substr($what, 0, 9) == 'blockbody' && substr($what, -4) != 'mode') {
				// If we came from WYSIWYG then turn it back into BBC regardless.
				if (!empty($_REQUEST[$what . '_mode']) && isset($_REQUEST[$what])) {
					require_once SOURCEDIR . '/Subs-Editor.php';
					$_REQUEST[$what] = html_to_bbc($_REQUEST[$what]);
					// We need to unhtml it now as it gets done shortly.
					$_REQUEST[$what] = un_htmlspecialchars($_REQUEST[$what]);
					// We need this for everything else.
					$value = $_POST[$what] = $_REQUEST[$what];
				}

				$val = (int) substr($what, 9);

				$smcFunc['db_query'](
					'',
					'
                    UPDATE {db_prefix}tp_blocks
                    SET body = {string:body}
                    WHERE id = {int:blockid}',
					['body' => $value, 'blockid' => $val]
				);
			}
			elseif (substr($what, 0, 10) == 'blockframe') {
				$val = substr($what, 10);
				$smcFunc['db_query'](
					'',
					'
                    UPDATE {db_prefix}tp_blocks
                    SET frame = {string:frame}
                    WHERE id = {int:blockid}',
					['frame' => $value, 'blockid' => $val]
				);
			}
			elseif (substr($what, 0, 12) == 'blockvisible') {
				$val = substr($what, 12);
				$smcFunc['db_query'](
					'',
					'
                    UPDATE {db_prefix}tp_blocks
                    SET visible = {string:vis}
                    WHERE id = {int:blockid}',
					['vis' => $value, 'blockid' => $val]
				);
			}
		}
		redirectexit('action=tportal;sa=editblock' . $whatID);
	}
	else {
		fatal_error($txt['tp-notablock'], false);
	}
}
