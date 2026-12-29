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

namespace TinyPortal;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

class Integrate
{
	public static function hookPreLoad()
	{
		global $boardurl;

		$paths = [
			// Downloads
			'~^action=tpmod;dl=item([0-9]+)[\/]?$~' => '%1$s/index.php?action=tportal;sa=download;dl=item%2$s',
			'~^action=tpmod;dl=cat([0-9]+)[\/]?$~' => '%1$s/index.php?action=tportal;sa=download;dl=cat%2$s',
			'~^action=tpmod;dl=get([0-9]+)[\/]?$~' => '%1$s/index.php?action=tportal;sa=download;dl=get%2$s',
		];

		if (is_array($_SERVER) && isset($_SERVER['QUERY_STRING'])) {
			foreach ($paths as $route => $destination) {
				if (preg_match($route, $_SERVER['QUERY_STRING'], $matches)) {
					if (count($matches) > 1) {
						$matches[0] = $boardurl;
						$newUrl = vsprintf($destination, $matches);
						header("Location: $newUrl", true, 301);
						exit;
					}
				}
			}
		}

		// Set up TinyPortal independently of other mods using the SMF compatibility flag.
		if (!defined('SMF_BACKWARDS_COMPAT')) {
			define('SMF_BACKWARDS_COMPAT', true);
		}
		self::setup_smf_backwards_compat();
		self::registerAutoloader();

		$hooks = [
			'SSI' => '$sourcedir/TPSSI.php|ssi_TPIntegrate',
			'load_permissions' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookPermissions',
			'load_illegal_guest_permissions' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookIllegalPermissions',
			'buffer' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookBuffer',
			'credits' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookCredits',
			'menu_buttons' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookMenuButtons',
			'current_action' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookCurrentAction',
			'display_buttons' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookDisplayButton',
			'actions' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookActions',
			'whos_online' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookWhosOnline',
			'pre_log_stats' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookPreLogStats',
			'tp_pre_subactions' => [
				'$sourcedir/TPArticle.php|TPArticleActions',
				'$sourcedir/TPSearch.php|TPSearchActions',
				'$sourcedir/TPBlock.php|TPBlockActions',
				'$sourcedir/TPdlmanager.php|TPDownloadActions',
				'$sourcedir/TPcommon.php|TPCommonActions',
			],
			'tp_post_subactions' => [
			],
			'tp_post_init' => [
				'$sourcedir/TPBlock.php|getBlocks',
				'$sourcedir/TPShout.php|TPShoutLoad',
			],
			'tp_admin_areas' => [
				'$sourcedir/TPdlmanager.php|TPDownloadAdminAreas',
				'$sourcedir/TPShout.php|TPShoutAdminAreas',
				'$sourcedir/TPListImages.php|TPListImageAdminAreas',
			],
			'tp_shoutbox' => [
				'$sourcedir/TPShout.php|TPShoutBlock',
			],
			'tp_block' => [
			],
			'tp_pre_admin_subactions' => [
				'$sourcedir/TPBlock.php|TPBlockAdminActions',
				'$sourcedir/TPShout.php|TPShoutAdminActions',
				'$sourcedir/TPListImages.php|TPListImageAdminActions',
			],

		];

		$hooks['redirect'] = '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookRedirect';
		$hooks['pre_profile_areas'] = '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookProfileArea';
		$hooks['pre_load_theme'] = '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookPreLoadTheme';
		$hooks['load_theme'] = '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookLoadTheme';
		$hooks['helpadmin'] = '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookHelpadmin';
		$hooks['admin_areas'] = '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookAdminAreas';

		// We can use a hook of sorts for the default actions now
		updateSettings(['integrate_default_action' => '$boarddir/TinyPortal/Integrate.php|TinyPortal\Integrate::hookDefaultAction']);

		foreach ($hooks as $hook => $callable) {
			if (is_array($callable)) {
				foreach ($callable as $call) {
					self::TPAddIntegrationFunction('integrate_' . $hook, $call, false);
				}
			}
			else {
				self::TPAddIntegrationFunction('integrate_' . $hook, $callable, false);
			}
		}
	}

	public static function TPAddIntegrationFunction($hook, $call, $perm)
	{
		add_integration_function($hook, $call, $perm);
	}

	private static function registerAutoloader()
	{
		static $registered = false;

		if (!$registered) {
			$registered = spl_autoload_register(self::class . '::TPortalAutoLoadClass');
		}
	}

	public static function TPortalAutoLoadClass($className)
	{
		if (strncmp($className, 'TinyPortal\\', 11) !== 0) {
			return;
		}

		// This file is in the same directory as the classes.
		$classFile = __DIR__ . '/' . str_replace('\\', '/', substr($className, 11)) . '.php';

		if (file_exists($classFile)) {
			require_once $classFile;
		}
	}

	public static function setup_smf_backwards_compat()
	{
		global $boarddir, $cachedir, $sourcedir, $db_type, $languagesdir;

		// SMF 2.1 is the only supported version that has SMF_FULL_VERSION and isn't SMF 3.0.
		$constants = [
			'TP_SMF21' => defined('SMF_FULL_VERSION') && substr(SMF_FULL_VERSION, 0, 7) !== 'SMF 3.0',
			'BOARDDIR' => $boarddir,
			'CACHEDIR' => $cachedir,
			'SOURCEDIR' => $sourcedir,
			'TPLANGUAGEDIR' => $languagesdir ?? $boarddir . '/Themes/default/languages',
			'TPVERSION' => 'v320rc2',
			'TP_PGSQL' => $db_type == 'postgresql',
		];

		// Some of these names are generic enough to be in use already.
		foreach ($constants as $name => $value) {
			if (!defined($name)) {
				define($name, $value);
			}
		}
	}

	public static function hookAdminAreas(&$adminArea)
	{
		global $txt;

		if (!allowedTo('admin_forum')) {
			return;
		}

		if (loadLanguage('TPortal') == false) {
			loadLanguage('TPortal', 'english');
		}

		$adminArea['tinyportal'] = [
			'title' => $txt['tp-tphelp'],
			'permission' => ['admin_forum'],
			'areas' => [
				'tinyportal_admin' => [
					'label' => $txt['tp-adminmenu'],
					'function' => 'TinyPortal\Integrate::redirectAdminArea',
					'permission' => ['admin_forum'],
					'icon' => 'administration',
				],
			],
		];
	}

	public static function redirectAdminArea()
	{
		isAllowedTo('admin_forum');
		redirectexit('action=tpadmin');
	}

	public static function hookPermissions(&$permissionGroups, &$permissionList, &$leftPermissionGroups, &$hiddenPermissions, &$relabelPermissions)
	{
		$permissionList['membergroup'] = array_merge(
			[
				'tp_settings' => [false, 'tp', 'tp'],
				'tp_blocks' => [false, 'tp', 'tp'],
				'tp_articles' => [false, 'tp', 'tp'],
				'tp_submithtml' => [false, 'tp', 'tp'],
				'tp_submitbbc' => [false, 'tp', 'tp'],
				'tp_editownarticle' => [false, 'tp', 'tp'],
				'tp_alwaysapproved' => [false, 'tp', 'tp'],
				'tp_artcomment' => [false, 'tp', 'tp'],
				'tp_can_admin_shout' => [false, 'tp', 'tp'],
				'tp_can_shout' => [false, 'tp', 'tp'],
				'tp_dlmanager' => [false, 'tp', 'tp'],
				'tp_dlupload' => [false, 'tp', 'tp'],
				'tp_dlcreatetopic' => [false, 'tp', 'tp'],
				'tp_can_list_images' => [false, 'tp', 'tp'],
				'tp_can_search' => [false, 'tp', 'tp'],
			],
			$permissionList['membergroup']
		);
	}

	// Adds TP copyright in the buffer so we don't have to edit an SMF file
	public static function hookBuffer($buffer)
	{
		global $context, $scripturl, $txt;
		global $image_proxy_enabled, $image_proxy_secret, $boardurl;

		$bodyid = '';
		$bclass = '';

		// add upshrink buttons
		if (array_key_exists('TPortal', $context) && !empty($context['TPortal']['upshrinkpanel'])) {
			$buffer = preg_replace('~<div class="navigate_section">\s*<ul>~', '<div class="navigate_section"><ul><li class="tp_upshrink">' . $context['TPortal']['upshrinkpanel'] . '</li>', $buffer, 1);
		}

		// apply user membergroup colors ony when set in TP settings.
		if (!empty($context['TPortal']['use_groupcolor'])) {
			$user_match = '~href="' . preg_quote($scripturl, '~') . '\?action=profile;u=(\d+)"~';
			if (preg_match_all($user_match, $buffer, $matches)) {
				$user_colour = TPGetMemberColour(array_values(array_unique($matches[1])));
				// Replace matching links in one pass.
				$coloured = preg_replace_callback(
					$user_match,
					static function ($match) use ($user_colour) {
						return empty($user_colour[$match[1]]) ? $match[0] : ' style="color:' . htmlspecialchars($user_colour[$match[1]], ENT_QUOTES, 'UTF-8') . ';" ' . $match[0];
					},
					$buffer
				);
				$buffer = $coloured ?? $buffer;
			}
		}

		// Dynamic body ID
		if (isset($context['TPortal']) && $context['TPortal']['action'] == 'profile') {
			$bodyid = 'profilepage';
		}
		elseif (isset($context['TPortal']) && $context['TPortal']['action'] == 'pm') {
			$bodyid = 'pmpage';
		}
		elseif (isset($context['TPortal']) && $context['TPortal']['action'] == 'calendar') {
			$bodyid = 'calendarpage';
		}
		elseif (isset($context['TPortal']) && $context['TPortal']['action'] == 'mlist') {
			$bodyid = 'mlistpage';
		}
		elseif (isset($context['TPortal']) && in_array($context['TPortal']['action'], ['search', 'search2'])) {
			$bodyid = 'searchpage';
		}
		elseif (isset($context['TPortal']) && $context['TPortal']['action'] == 'forum') {
			$bodyid = 'forumpage';
		}
		elseif (isset($_GET['board']) && !isset($_GET['topic'])) {
			$bodyid = 'boardpage';
		}
		elseif (isset($_GET['board']) && isset($_GET['topic'])) {
			$bodyid = 'topicpage';
		}
		elseif (isset($_GET['page'])) {
			$bodyid = 'page';
		}
		elseif (isset($_GET['cat'])) {
			$bodyid = 'catpage';
		}
		elseif (isset($context['TPortal']) && $context['TPortal']['is_frontpage']) {
			$bodyid = 'frontpage';
		}
		else {
			$bodyid = 'tpbody';
		}

		// Dynamic body classes
		if (isset($_GET['board']) && !isset($_GET['topic'])) {
			$bclass = 'boardpage board' . $_GET['board'];
		}
		elseif (isset($_GET['board']) && isset($_GET['topic'])) {
			$bclass = 'boardpage board' . $_GET['board'] . ' ' . 'topicpage topic' . $_GET['topic'];
		}
		elseif (isset($_GET['page'])) {
			$bclass = 'page' . $_GET['page'];
		}
		elseif (isset($_GET['cat'])) {
			$bclass = 'cat' . $_GET['cat'];
		}
		else {
			$bclass = 'tpcontainer';
		}

		$tpversion = isset($context['TPortal']['version']) ? $context['TPortal']['version'] : ' ';
		$string = '<a target="_blank" href="https://www.tinyportal.net" title="TinyPortal">TinyPortal ' . $tpversion . '</a> &copy; <a href="' . $scripturl . '?action=tportal;sa=credits" title="Credits">2005-2026</a>';

		if (SMF == 'SSI' || empty($context['template_layers']) || strpos($buffer, $string) !== false) {
			return $buffer;
		}

		$find = [
			'<body>',
			'class="copywrite"',
		];
		$replace = [
			'<body id="' . $bodyid . '" class="' . $bclass . '">',
			'class="copywrite" style="line-height: 1;"',
		];

		$buffer = str_replace($find, $replace, $buffer);

		$tmpurl = parse_url($boardurl, PHP_URL_HOST);
		if (!empty($context['TPortal']['copyrightremoval']) && (sha1('TinyPortal' . $tmpurl) == $context['TPortal']['copyrightremoval'])) {
			return $buffer;
		}
		else {
			$tmp = isset($txt['tp-tphelp']) ? $txt['tp-tphelp'] : 'Help';
			$find = '<a href="' . $scripturl . '?action=help">' . $txt['help'] . '</a>';
			$replace = '<a href="https://www.tinyportal.net/docs/" target=_blank title="TinyPortal 3.2.0 RC2">' . $tmp . '</a>';
			$buffer = str_replace($find, $replace . ' | ' . $find, $buffer);
		}

		if ($image_proxy_enabled && (array_key_exists('TPortal', $context) && $context['TPortal']['imageproxycheck'] > 0)) {
			if (!empty($buffer) && stripos($buffer, 'http://') !== false) {
				$buffer = preg_replace_callback(
					"~<img([\w\W]+?)/>~",
					function ($matches) use ($boardurl, $image_proxy_secret) {
						if (stripos($matches[0], 'http://') !== false) {
							$matches[0] = preg_replace_callback(
								"~src\=(?:\"|\')(.+?)(?:\"|\')~",
								function ($src) use ($boardurl, $image_proxy_secret) {
									if (stripos($src[1], 'http://') !== false) {
										return ' src="' . $boardurl . '/proxy.php?request=' . urlencode($src[1]) . '&hash=' . md5($src[1] . $image_proxy_secret) . '"';
									}
									else {
										return $src[0];
									}
								},
								$matches[0]
							);
						}
						return $matches[0];
					},
					$buffer
				);
			}
		}

		return $buffer;
	}

	public static function hookIllegalPermissions()
	{
		global $context;

		if (empty($context['non_guest_permissions'])) {
			$context['non_guest_permissions'] = [];
		}

		$tp_illegal_perms = [
			'tp_settings',
			'tp_blocks',
			'tp_articles',
			'tp_submithtml',
			'tp_submitbbc',
			'tp_editownarticle',
			'tp_alwaysapproved',
			'tp_artcomment',
			'tp_can_admin_shout',
			'tp_can_shout',
			'tp_dlmanager',
			'tp_dlupload',
			'tp_dlcreatetopic',
			'tp_can_list_images',
		];
		$context['non_guest_permissions'] = array_merge($context['non_guest_permissions'], $tp_illegal_perms);
	}

	public static function hookMenuButtons(&$buttons)
	{
		global $context, $scripturl, $txt;

		// If SMF throws a fatal_error TP is not loaded. So don't even worry about menu items.
		if (!isset($context['TPortal']) || isset($context['uninstalling'])) {
			return;
		}
		// This is only needed if the frontpage is activated...
		if ($context['TPortal']['front_active'] == '1') {
			// Set the forum button activated if needed.
			if (empty($_GET)) {
				$context['current_action'] = 'home';
			}
			elseif (!isset($_GET['action']) && empty($context['TPortal']['not_forum'])) {
				$context['current_action'] = 'forum';
			}

			// Change the href of the 'home' button
			if ($context['TPortal']['front_placement'] == 'standalone') {
				$buttons['home']['href'] = $context['TPortal']['front_placement_url'];
			}

			// Change the href in the linktree
			if (!empty($context['linktree'])) {
				if ($context['TPortal']['front_placement'] == 'standalone') {
					$context['linktree'][0]['url'] = $context['TPortal']['front_placement_url'];
				}

				if (array_key_exists('TPortal', $context) && empty($context['TPortal']['not_forum'])) {
					array_splice(
						$context['linktree'],
						1,
						0,
						[
							[
								'url' => $scripturl . '?action=forum',
								'name' => isset($txt['tp-forum']) ? $txt['tp-forum'] : 'Forum'
							]
						]
					);
				}

				if (!empty($context['linktree'][2]) && array_key_exists('url', $context['linktree'][2]) && $context['TPortal']['front_placement'] == 'boardindex') {
					$context['linktree'][2]['url'] = str_replace('#', '?action=forum#', $context['linktree'][2]['url']);
				}
			}

			// Add the forum button
			$buttons = array_merge(
				array_slice($buttons, 0, array_search('home', array_keys($buttons), true) + 1),
				[
					'forum' => [
						'title' => isset($txt['tp-forum']) ? $txt['tp-forum'] : 'Forum',
						'href' => $scripturl . '?action=forum',
						'show' => true,
						'icon' => 'menu_tpforum',
					],
				],
				$buttons
			);
		};

		$dB = Database::getInstance();

		$request = $dB->db_query(
			'',
			'
            SELECT id, subtype, value1 AS name, value2 AS newlink, value3 AS href, value5 AS off, value7 AS position, value8 AS menuicon, value9 AS menu_settings, value4 AS destination_marker
            FROM {db_prefix}tp_variables
            WHERE type = {string:type}
            AND value3 LIKE {string:mainmenu}
            AND subtype2 = 0
            AND (value5 = 0 OR value7 LIKE {string:child})',
			[
				'type' => 'menubox',
				'mainmenu' => 'menu%',
				'child' => 'child:%',
			]
		);

		$children = [];
		$parentKeys = [];
		$i = 0;
		while ($row = $dB->db_fetch_assoc($request)) {
			$href = substr($row['href'], 4);
			$row['name'] = Util::menuItemTitle((string) $row['name'], $row['menu_settings'], $href);
			$row['href'] = strpos($href, '?') === 0 ? $scripturl . $href : $href;
			if (strpos($row['position'], 'child:') === 0) {
				$children[substr($row['position'], 6)][$row['id']] = $row;
				continue;
			}

			if ($href === ':separator') {
				continue;
			}

			$key = 'tpbutton' . ++$i;
			$parentKeys['item:' . $row['id']] = $key;
			$filename = Util::menuIconFilename($row['menuicon']);
			$buttons = array_merge(
				array_slice($buttons, 0, array_search($row['position'], array_keys($buttons), true) + 1),
				[
					$key => [
						'tp_menu_item_id' => (int) $row['id'],
						'icon' => $filename === '' ? '0' : 'tp_menu_' . (int) $row['id'],
						'tp_menu_icon' => $filename,
						'title' => $row['name'],
						'target' => $row['newlink'] == 1 ? ' target="_blank"' : '',
						'href' => $row['href'],
						'show' => Util::canSeeMenuItem($row['menu_settings']),
						'tp_free_url' => $row['destination_marker'] === 'url',
					],
				],
				$buttons
			);
		}
		$dB->db_free_result($request);

		foreach ($children as $parent => $siblings) {
			$key = $parentKeys[$parent] ?? $parent;
			if (empty($buttons[$key]['show'])) {
				continue;
			}

			foreach (Util::orderMenuChildren($siblings) as $row) {
				if ((int) $row['off'] !== 0 || !Util::canSeeMenuItem($row['menu_settings'])) {
					continue;
				}
				if ($row['href'] === ':separator') {
					$buttons[$key]['sub_buttons']['tpseparator' . $row['id']] = [
						'title' => '',
						'href' => '#tp-smf-submenu-separator',
						'show' => true,
					];
					continue;
				}

				$child = [
					'title' => $row['name'],
					'href' => $row['href'],
					'show' => true,
					'tp_free_url' => $row['destination_marker'] === 'url',
				];
				if ($row['newlink'] == 1) {
					$child['target'] = '_blank';
				}
				$buttons[$key]['sub_buttons']['tpchild' . $row['id']] = $child;
			}
		}
	}

	public static function canSeeMenuDestination($url)
	{
		global $context, $scripturl;

		$type = Util::menuActionType($url);
		if ($type !== null) {
			$action = Util::menuActions()[$type];
			$condition = $action[3] ?? '';
			return ($condition !== 'downloads' || !empty($context['TPortal']['show_download']))
				&& ($condition !== 'member' || empty($context['user']['is_guest']))
				&& (!$action[2] || allowedTo($action[2]));
		}

		$route = strpos($url, $scripturl . '?') === 0 ? substr($url, strlen($scripturl)) : $url;
		switch ($route) {
			case '?action=tpshout;shout=show20':
				return allowedTo('tp_can_shout');
			default:
				return true;
		}
	}

	// Resolve only TinyPortal destinations after SMF has loaded its ID-based menu cache.
	private static function resolveMenuUrls(array &$buttons, array $menuLinks): void
	{
		global $scripturl;

		$linked = ['arti' => [], 'cats' => []];
		$links = [];
		$pattern = '~^' . preg_quote($scripturl, '~') . '\?(page|cat)=([1-9][0-9]*)$~D';
		foreach ($menuLinks as [$key, $href, $childKey, $freeUrl]) {
			if ($freeUrl || !preg_match($pattern, $href, $match)) {
				continue;
			}

			$type = $match[1] === 'page' ? 'arti' : 'cats';
			$linked[$type][] = (int) $match[2];
			$links[] = [$key, $childKey, $type, $match[1], (int) $match[2]];
		}

		if (!$links) {
			return;
		}

		$names = Article::menuShortNames($linked);
		foreach ($links as [$key, $childKey, $type, $route, $id]) {
			$url = $scripturl . '?' . $route . '=' . Article::urlParameter($id, $names[$type][$id] ?? null);
			if ($childKey === null) {
				$buttons[$key]['href'] = $url;
			}
			else {
				$buttons[$key]['sub_buttons'][$childKey]['href'] = $url;
			}
		}
	}

	public static function hookCurrentAction(&$current_action)
	{
		global $context, $scripturl, $settings;

		if (!isset($context['TPortal'], $context['menu_buttons']) || isset($context['uninstalling'])) {
			return;
		}

		// Remove the former built-in button from existing SMF menu cache entries.
		unset($context['menu_buttons']['tpadmin']);
		if ($current_action === 'tpadmin') {
			$current_action = 'home';
		}

		// Cache only filenames in SMF. Resolve the current image directory on each request.
		$icons = [];
		foreach (['menu_tp', 'menu_tparticle', 'menu_tpdownload', 'menu_tpshout', 'menu_tpforum'] as $icon) {
			$icons[$icon] = $icon . '.png';
		}

		// Check current permissions after SMF loads its menu cache.
		foreach ($context['menu_buttons'] as $key => $button) {
			if (preg_match('/^tpbutton[0-9]+$/D', $key) && empty($button['tp_free_url'])
				&& !self::canSeeMenuDestination($button['href'])) {
				unset($context['menu_buttons'][$key]);
				if ($current_action === $key) {
					$current_action = 'home';
				}
				continue;
			}
			if (!empty($button['tp_menu_icon']) && isset($button['tp_menu_item_id'])) {
				$icons['tp_menu_' . (int) $button['tp_menu_item_id']] = $button['tp_menu_icon'];
			}
			foreach ($button['sub_buttons'] ?? [] as $childKey => $child) {
				if (preg_match('/^tpchild[0-9]+$/D', $childKey) && empty($child['tp_free_url'])
					&& !self::canSeeMenuDestination($child['href'])) {
					unset($context['menu_buttons'][$key]['sub_buttons'][$childKey]);
				}
			}
		}

		$css = '';
		foreach ($icons as $class => $filename) {
			$url = Util::menuIconUrl($filename);
			if ($url !== '') {
				$css .= '.main_icons.' . $class . '::before{background:url("' . $url . '") center center / contain no-repeat}';
			}
		}
		addInlineCss($css);

		// Keep separators only between the remaining visible submenu items.
		$hasSeparators = false;
		foreach ($context['menu_buttons'] as &$button) {
			if (empty($button['sub_buttons'])) {
				continue;
			}
			$visible = [];
			$pending = null;
			foreach ($button['sub_buttons'] as $key => $child) {
				if (strpos($key, 'tpseparator') === 0 && ($child['href'] ?? '') === '#tp-smf-submenu-separator') {
					if ($visible && $pending === null) {
						$pending = $key;
					}
					continue;
				}
				if ($pending !== null) {
					$visible[$pending] = $button['sub_buttons'][$pending];
					$hasSeparators = true;
					$pending = null;
				}
				$visible[$key] = $child;
			}
			$button['sub_buttons'] = $visible;
		}
		unset($button);

		if ($hasSeparators) {
			loadJavaScriptFile($settings['default_theme_url'] . '/scripts/tinyportal/TPMenuSeparators.js',
				['external' => true, 'defer' => true], 'tp_menu_separators');
		}

		$portal = $context['TPortal'];
		$route = self::portalMenuRoute($_GET);
		$targets = [];
		if ($route === 'page' && !empty($portal['article']['id'])) {
			$targets = [(string) $portal['article']['id'], (string) ($portal['article']['shortname'] ?? '')];
		}
		elseif ($route === 'cat' && !empty($portal['category']['id'])) {
			$targets = [(string) $portal['category']['id'], (string) ($portal['category']['value8'] ?? '')];
		}
		elseif ($route === 'dl' && isset($portal['dlsub'])) {
			$targets = [(string) $portal['dlsub']];
		}

		$scriptPath = parse_url($scripturl, PHP_URL_PATH) ?? '';
		$localUrls = ['', $scripturl, $scriptPath, basename($scriptPath)];
		if ($route !== 'dl' && ($portal['front_placement'] ?? '') === 'standalone' && !empty($portal['front_placement_url'])) {
			$localUrls[] = explode('?', $portal['front_placement_url'], 2)[0];
		}

		$request = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2);
		$requestPath = $request[0];
		$requestParams = self::menuQueryParams($request[1] ?? '');
		preg_match('~^https?://[^/]+~i', $scripturl, $origin);
		$portalMatch = null;

				// Read SMF's final menu so this also works when the menu came from cache.
		$menuLinks = [];
		foreach ($context['menu_buttons'] as $key => $button) {
			if (preg_match('/^tpbutton[0-9]+$/D', $key) && !empty($button['href'])) {
				$menuLinks[] = [$key, $button['href'], null, !empty($button['tp_free_url'])];
			}
			foreach ($button['sub_buttons'] ?? [] as $childKey => $child) {
				if (preg_match('/^tpchild[0-9]+$/D', $childKey) && !empty($child['href'])) {
					$menuLinks[] = [$key, $child['href'], $childKey, !empty($child['tp_free_url'])];
				}
			}
		}
		self::resolveMenuUrls($context['menu_buttons'], $menuLinks);

		foreach ($menuLinks as [$key, $href]) {
			$url = html_entity_decode($href, ENT_QUOTES, 'UTF-8');
			$destination = explode('#', $url, 2)[0];
			if ($destination === '') {
				continue;
			}

			$parts = explode('?', $destination, 2);
			$params = self::menuQueryParams($parts[1] ?? '');
			if ($requestPath !== '' && $params === $requestParams && self::menuLinkPath($parts[0], $requestPath, $origin[0] ?? '') === $requestPath) {
				$current_action = $key;
				return;
			}

			if ($portalMatch === null && $targets && in_array($parts[0], $localUrls, true) && self::portalMenuRoute($params) === $route) {
				$target = $route === 'dl' && $params['dl'] === '' ? '0' : $params[$route];
				if (in_array($target, $targets, true)) {
					$portalMatch = $key;
				}
			}
		}

		if ($portalMatch !== null) {
			$current_action = $portalMatch;
			return;
		}
	}

	private static function menuQueryParams($query)
	{
		parse_str(str_replace(';', '&', $query), $params);
		ksort($params);

		return $params;
	}

	private static function menuLinkPath($link, $requestPath, $origin)
	{
		if ($link === '') {
			return $requestPath;
		}

		if ($origin !== '' && strncasecmp($link, $origin . '/', strlen($origin) + 1) === 0) {
			return substr($link, strlen($origin));
		}

		if (strpos($link, '//') === 0 || preg_match('~^[a-z][a-z0-9+.-]*:~i', $link)) {
			return null;
		}

		if ($link[0] === '/') {
			return $link;
		}

		return substr($requestPath, 0, strrpos($requestPath, '/') + 1) . $link;
	}


	private static function portalMenuRoute(array $params)
	{
		$action = $params['action'] ?? '';
		if (($action === 'tportal' && ($params['sa'] ?? '') === 'download') || $action === 'tpmod') {
			return is_string($params['dl'] ?? null) && preg_match('/^(?:cat[0-9]+|item[0-9]+|0)?$/D', $params['dl']) ? 'dl' : null;
		}

		if ($action !== '' || isset($params['board']) || isset($params['topic'])) {
			return null;
		}

		foreach (['page', 'cat'] as $route) {
			if (isset($params[$route])) {
				return is_string($params[$route]) && $params[$route] !== '' ? $route : null;
			}
		}

		return null;
	}


	public static function hookProfileArea(&$profile_areas)
	{
		global $txt, $context;

		if (!$context['TPortal']['hideprofileoption'] == '1') {
			$profile_areas['tp'] = [
				'title' => 'TinyPortal',
				'areas' => [],
			];

			$profile_areas['tp']['areas']['tpsummary'] = [
				'label' => $txt['tpsummary'],
				'file' => 'TPSubs.php',
				'function' => 'tp_summary',
				'icon' => 'menu_tp',
				'permission' => [
					'own' => 'profile_view_own',
					'any' => 'profile_view_any',
				],
			];

			if (!$context['TPortal']['use_wysiwyg'] == '0') {
				$profile_areas['tp']['areas']['tparticles'] = [
					'label' => $txt['tp-articles'],
					'file' => 'TPSubs.php',
					'function' => 'tp_articles',
					'icon' => 'menu_tparticle',
					'permission' => [
						'own' => 'profile_view_own',
						'any' => 'profile_view_any',
					],
					'subsections' => [
						'articles' => [$txt['tp-articles'], ['profile_view_own', 'profile_view_any']],
						'settings' => [$txt['tp-settings'], ['profile_view_own', 'profile_view_any']],
					],
				];
			}
			else {
				$profile_areas['tp']['areas']['tparticles'] = [
					'label' => $txt['tp-articles'],
					'file' => 'TPSubs.php',
					'function' => 'tp_articles',
					'icon' => 'menu_tparticle',
					'permission' => [
						'own' => 'profile_view_own',
						'any' => 'profile_view_any',
					],
				];
			}

			if (!empty($context['TPortal']['show_download'])) {
				$profile_areas['tp']['areas']['tpdownload'] = [
					'label' => $txt['downloadsprofile'],
					'file' => 'TPSubs.php',
					'function' => 'tp_download',
					'icon' => 'menu_tpdownload',
					'permission' => [
						'own' => 'profile_view_own',
						'any' => 'profile_view_any',
					],
				];
			}

			if (!$context['TPortal']['profile_shouts_hide']) {
				$profile_areas['tp']['areas']['tpshoutbox'] = [
					'label' => $txt['shoutboxprofile'],
					'file' => 'TPShout.php',
					'function' => 'tp_shoutb',
					'icon' => 'menu_tpshout',
					'permission' => [
						'own' => 'profile_view_own',
						'any' => 'profile_view_any',
					],
				];
			}
		}
	}

	public static function hookCredits()
	{
		global $context, $scripturl, $boardurl;

		$context['copyrights']['mods'][] = '<a target="_blank" href="https://www.tinyportal.net" title="TinyPortal">TinyPortal ' . $context['TPortal']['version'] . '</a> by the TinyPortal team &copy; <a href="' . $scripturl . '?action=tportal;sa=credits" title="TinyPortal - Credits">2005-2026</a>';
	}

	public static function hookActions(&$actionArray)
	{
		$actionArray['tpadmin'] = ['TPortalAdmin.php',     'TPortalAdmin'];
		$actionArray['tportal'] = ['TPortal.php',          'TPortal'];
		$actionArray['tpshout'] = ['TPShout.php',          'TPShout'];

		$actionArray['forum'] = ['', self::class . '::forumIndex'];
	}

	public static function forumIndex()
	{
		global $context, $scripturl;

		if (TP_SMF21) {
			require_once SOURCEDIR . '/BoardIndex.php';
			\BoardIndex();
		}
		else {
			\SMF\Actions\BoardIndex::call();
		}

		// The main URL serves the portal when the front page replaces the board index.
		if ($context['TPortal']['front_active'] == '1' && $context['TPortal']['front_placement'] == 'boardindex') {
			$context['canonical_url'] = $scripturl . '?action=forum';
		}
	}

	public static function hookDefaultAction()
	{
		global $topic, $board, $context;

		$theAction = false;
		// first..if the action is set, but empty, don't go any further
		if (isset($_REQUEST['action']) && $_REQUEST['action'] == '') {
			if (TP_SMF21) {
				require_once SOURCEDIR . '/BoardIndex.php';
				$theAction = 'BoardIndex';
			}
			else {
				$theAction = 'SMF\\Actions\\BoardIndex::call';
			}
		}
		if ($context['TPortal']['front_active'] == '1')
		{
			// Action and board are both empty... maybe the portal page?
			if (empty($board) && empty($topic) && $context['TPortal']['front_placement'] == 'boardindex') {
				require_once SOURCEDIR . '/TPortal.php';
				$theAction = 'TPortalMain';
			}
			// If frontpage set to boardindex but it's an article or category
			if (empty($board) && empty($topic) && $context['TPortal']['front_placement'] != 'boardindex' && (isset($_GET['cat']) || isset($_GET['page']))) {
				require_once SOURCEDIR . '/TPortal.php';
				$theAction = 'TPortalMain';
			}
			// Action and board are still both empty...and no portal startpage - BoardIndex!
			elseif (empty($board) && empty($topic) && $context['TPortal']['front_placement'] != 'boardindex') {
				if (TP_SMF21) {
					require_once SOURCEDIR . '/BoardIndex.php';
					$theAction = 'BoardIndex';
				}
				else {
					$theAction = 'SMF\\Actions\\BoardIndex::call';
				}
			}
		}
		else {
			// If frontpage set to boardindex but it's an article or category
			if (empty($board) && empty($topic) && (isset($_GET['cat']) || isset($_GET['page']))) {
				require_once SOURCEDIR . '/TPortal.php';
				$theAction = 'TPortalMain';
			}
			elseif (empty($board) && empty($topic)) {
				if (TP_SMF21) {
					require_once SOURCEDIR . '/BoardIndex.php';
					$theAction = 'BoardIndex';
				}
				else {
					$theAction = 'SMF\\Actions\\BoardIndex::call';
				}
			}
		}

		// We need to manually call the action as this function was called be default
		call_user_func($theAction);
	}

	public static function hookWhosOnline($actions)
	{
		global $txt, $scripturl, $context;

		loadLanguage('TPortal');

		$action = $actions['action'] ?? '';
		$sa = $actions['sa'] ?? '';
		if (!is_string($action) || !is_string($sa)) {
			return;
		}

		if ($action === '' && !isset($actions['topic']) && !isset($actions['board'])) {
			if (isset($actions['page']) && is_scalar($actions['page'])) {
				$dB = Database::getInstance();
				$page = (string) $actions['page'];
				$request = $dB->db_query('', '
					SELECT art.id, art.shortname, art.subject, art.category, art.off, art.approved, cat.value3
					FROM {db_prefix}tp_articles AS art
					INNER JOIN {db_prefix}tp_variables AS cat ON (cat.id = art.category AND cat.type = {string:type})
					WHERE ' . (is_numeric($page) ? 'art.id = {int:page}' : 'art.shortname = {string:page}') . Article::publicationFilter('art', time()) . '
					LIMIT 1', ['type' => 'category', 'page' => is_numeric($page) ? (int) $page : $page]);
				$article = $dB->db_fetch_assoc($request);
				$dB->db_free_result($request);
				if ($article && Article::canViewListedArticle($article, true)) {
					return sprintf($txt['tp-who-article'], Article::escapeDisplayTitle($article['subject']), Article::articleParameter($article), $scripturl);
				}
				return $txt['tp-who-articles'];
			}
			if (isset($actions['cat']) && is_scalar($actions['cat'])) {
				$dB = Database::getInstance();
				$cat = (string) $actions['cat'];
				$request = $dB->db_query('', '
					SELECT id, value1, value3, value8 FROM {db_prefix}tp_variables
					WHERE type = {string:type} AND ' . (is_numeric($cat) ? 'id = {int:cat}' : 'value8 = {string:cat}') . '
					LIMIT 1', ['type' => 'category', 'cat' => is_numeric($cat) ? (int) $cat : $cat]);
				$category = $dB->db_fetch_assoc($request);
				$dB->db_free_result($request);
				if ($category && get_perm((string) $category['value3'], 'tp_articles')) {
					return sprintf($txt['tp-who-category'], Article::escapeDisplayTitle($category['value1']), Article::urlParameter((int) $category['id'], $category['value8']), $scripturl);
				}
				return $txt['tp-who-categories'];
			}
			if (!isset($actions['action']) && !empty($context['TPortal']['front_active']) && ($context['TPortal']['front_placement'] ?? '') === 'boardindex') {
				return $txt['tp-who-frontpage'];
			}
		}

		if ($action === 'forum') {
			return $txt['tp-who-forum-index'];
		}

		if ($action === 'tportal') {
			if ($sa === 'download' || isset($actions['dl'])) {
				return self::whoDownload(is_scalar($actions['dl'] ?? null) ? (string) $actions['dl'] : '');
			}
			$routes = [
				'searcharticle' => 'tp-who-article-search',
				'searcharticle2' => 'tp-who-article-search',
				'myarticles' => 'tp-who-myarticles',
				'addarticle_html' => 'tp-who-write-html',
				'addarticle_bbc' => 'tp-who-write-bbc',
				'submitarticle' => 'tp-who-write-article',
				'submitsuccess' => 'tp-who-write-article',
				'editarticle' => 'tp-who-edit-article',
				'savearticle' => 'tp-who-edit-article',
				'publish' => 'tp-who-edit-article',
				'showcomments' => 'tp-who-article-comments',
				'comment' => 'tp-who-article-comments',
				'editcomment' => 'tp-who-article-comments',
				'killcomment' => 'tp-who-article-comments',
				'rate_article' => 'tp-who-articles',
				'tpattach' => 'tp-who-articles',
				'uploadimage' => 'tp-who-edit-article',
				'uploadarticleicon' => 'tp-who-edit-article',
				'rate_dlitem' => 'tp-who-downloads',
				'showblock' => 'tp-who-block',
				'credits' => 'tp-who-credits',
				'updatelog' => 'tp-who-admin',
				'savesettings' => 'tp-who-admin-settings',
			];
			return $txt[$routes[$sa] ?? 'tp-who-portal'];
		}

		if ($action === 'tpadmin') {
			$routes = [
				'settings' => 'tp-who-admin-settings',
				'frontpage' => 'tp-who-admin-settings',
				'permissions' => 'tp-who-admin-settings',
				'articles' => 'tp-who-admin-articles',
				'strays' => 'tp-who-admin-articles',
				'submission' => 'tp-who-admin-articles',
				'artsettings' => 'tp-who-admin-articles',
				'articlepublications' => 'tp-who-admin-articles',
				'categories' => 'tp-who-admin-categories',
				'addcategory' => 'tp-who-admin-categories',
				'clist' => 'tp-who-admin-categories',
				'blocks' => 'tp-who-admin-blocks',
				'panels' => 'tp-who-admin-blocks',
				'editblock' => 'tp-who-admin-blocks',
				'saveblock' => 'tp-who-admin-blocks',
				'deleteblock' => 'tp-who-admin-blocks',
				'menubox' => 'tp-who-admin-menu',
				'addmenu' => 'tp-who-admin-menu',
				'uploadmenuicon' => 'tp-who-admin-menu',
				'listimage' => 'tp-who-admin-images',
				'imagemanager' => 'tp-who-admin-images',
				'shout' => 'tp-who-admin-shout',
				'addarticle_html' => 'tp-who-write-html',
				'addarticle_bbc' => 'tp-who-write-bbc',
				'addarticle_php' => 'tp-who-write-article',
				'addarticle_import' => 'tp-who-write-article',
				'credits' => 'tp-who-credits',
			];
			if (isset($actions['linkedit']) || isset($actions['linkon']) || isset($actions['linkoff']) || isset($actions['linkdelete'])) {
				return $txt['tp-who-admin-menu'];
			}
			if (strpos($sa, 'editarticle') === 0) {
				return $txt['tp-who-edit-article'];
			}
			return $txt[$routes[$sa] ?? 'tp-who-admin'];
		}

		if ($action === 'tpshout') {
			return $txt[($actions['shout'] ?? '') === 'admin' ? 'tp-who-admin-shout' : 'tp-who-shout'];
		}
		if ($action === 'profile' && in_array($actions['area'] ?? '', ['tpsummary', 'tparticles'], true)) {
			return $txt['tp-who-profile'];
		}
	}

	private static function whoDownload(string $route): string
	{
		global $txt, $scripturl, $context;

		if (strpos($route, 'admin') === 0 || $route === 'submission') {
			return $txt['tp-who-admin-downloads'];
		}
		if (strpos($route, 'useredit') === 0) {
			return $txt['tp-who-edit-download'];
		}
		if (strpos($route, 'upload') === 0) {
			return $txt['tp-who-upload'];
		}
		if (in_array($route, ['search', 'results'], true)) {
			return $txt['tp-who-download-search'];
		}
		if ($route === 'stats') {
			return $txt['tp-who-download-stats'];
		}
		$numeric = preg_match('/^(cat|item|get)([0-9]+)$/D', $route, $parts);
		if (!$numeric && ($route === '' || $route === '0')) {
			return $txt['tp-who-downloads'];
		}

		$isCategory = !$numeric || $parts[1] === 'cat';
		$isDownload = $numeric && $parts[1] === 'get';
		$general = !$numeric ? 'tp-who-downloads' : ($isCategory ? 'tp-who-download-categories' : ($isDownload ? 'tp-who-downloading' : 'tp-who-download-items'));
		if (empty($context['TPortal']['show_download'])) {
			return $txt[$general];
		}
		$dB = Database::getInstance();
		$request = $dB->db_query('', '
			SELECT item.id, item.name, cat.access FROM {db_prefix}tp_dlmanager AS item
			INNER JOIN {db_prefix}tp_dlmanager AS cat ON (cat.id = ' . ($isCategory ? 'item.id' : 'item.category') . ' AND cat.type = {string:category})
			WHERE ' . ($numeric ? 'item.id = {int:id}' : 'item.link = {string:id}') . ' AND item.type = {string:type}' . ($isCategory ? '' : ' AND item.subitem = 0') . '
			LIMIT 1', ['id' => $numeric ? (int) $parts[2] : $route, 'type' => $isCategory ? 'dlcat' : 'dlitem', 'category' => 'dlcat']);
		$item = $dB->db_fetch_assoc($request);
		$dB->db_free_result($request);
		if (!$item || !get_perm((string) $item['access'], 'tp_dlmanager')) {
			return $txt[$general];
		}
		$label = $isCategory ? 'tp-who-download-category' : ($isDownload ? 'tp-who-downloading-item' : 'tp-who-download-item');
		return sprintf($txt[$label], Article::escapeDisplayTitle($item['name']), (int) $item['id'], $scripturl);
	}

	public static function hookPreLogStats(&$no_stat_actions)
	{
		$shout = $_REQUEST['shout'] ?? '';
		if (!is_string($shout) || ($shout !== 'admin' && !preg_match('/^show[0-9]+$/D', $shout))) {
			$no_stat_actions['tpshout'] = true;
		}
	}

	public static function hookRedirect(&$setLocation, &$refresh, &$permanent)
	{
		global $scripturl, $context;

		if ($setLocation == $scripturl && !empty($context['TPortal']['redirectforum'])) {
			$setLocation .= '?action=forum';
		}
	}

	public static function hookSearchLayers()
	{
		global $context;

		// are we on search page? then add TP search options as well!
		if ($context['TPortal']['action'] == 'search' && allowedTo(['tp_can_search'])) {
			$context['template_layers'][] = 'TPsearch';
		}
	}

	public static function hookDisplayButton(&$normal_buttons)
	{
		global $context, $scripturl;

		if (allowedTo(['tp_settings']) && ($context['TPortal']['use_promote'] == 1)) {
			if (!in_array($context['current_topic'], explode(',', $context['TPortal']['frontpage_topics']))) {
				$normal_buttons['publish'] = ['active' => false, 'text' => 'tp-publish', 'lang' => true, 'url' => $scripturl . '?action=tportal;sa=publish;t=' . $context['current_topic'] . ';' . $context['session_var'] . '=' . $context['session_id']];
			}
			else {
				$normal_buttons['unpublish'] = ['active' => true, 'text' => 'tp-unpublish', 'lang' => true, 'url' => $scripturl . '?action=tportal;sa=publish;t=' . $context['current_topic'] . ';' . $context['session_var'] . '=' . $context['session_id']];
			}
		}
	}

	public static function hookLoadTheme()
	{
		require_once SOURCEDIR . '/TPortal.php';
		\TPortal_init();
	}

	public static function hookPreLoadTheme(&$id_theme)
	{
		global $modSettings, $user_info;

		require_once SOURCEDIR . '/TPSubs.php';

		$theme = 0;
		$dB = Database::getInstance();

		// are we on a article? check it for custom theme
		if (isset($_GET['page']) && !isset($_GET['action'])) {
			// Each article needs its own theme cache entry.
			$pag = (string) Util::filter('page', 'get', 'string');
			$cacheKey = 'tpArticleTheme_' . md5($pag);
			if (($theme = cache_get_data($cacheKey, 120)) === null) {
				$theme = 0;
				if (is_numeric($pag)) {
					$request = $dB->db_query(
						'',
						'
                        SELECT id_theme FROM {db_prefix}tp_articles
                        WHERE id = {int:page}',
						['page' => (int) $pag]
					);
				}
				else {
					$request = $dB->db_query(
						'',
						'
                        SELECT id_theme FROM {db_prefix}tp_articles
                        WHERE shortname = {string:short}',
						['short' => $pag]
					);
				}
				if ($dB->db_num_rows($request) > 0) {
					$theme = $dB->db_fetch_row($request)[0];
				}
				$dB->db_free_result($request);

				if (!empty($modSettings['cache_enable'])) {
					cache_put_data($cacheKey, (int) $theme ?: 'none', 120);
				}
			}
		}
		// A single-page frontpage inherits only the theme of a visible, published article.
		elseif (!isset($_GET['page']) && !isset($_GET['action']) && !isset($_GET['board']) && !isset($_GET['topic'])) {
			// The normal TP settings have not been initialised at this point in theme loading.
			$tpSettings = cache_get_data('tpSettings', 90);
			if (!is_array($tpSettings)) {
				$tpSettings = [];
				$request = $dB->db_query(
					'',
					'SELECT name, value FROM {db_prefix}tp_settings WHERE name IN ({array_string:names})',
					['names' => ['front_type', 'use_article_scheduling']]
				);
				while ($row = $dB->db_fetch_assoc($request)) {
					$tpSettings[$row['name']] = $row['value'];
				}
				$dB->db_free_result($request);
			}

			if (($tpSettings['front_type'] ?? '') === 'single_page') {
				$params = ['category_type' => 'category'];
				$artgroups = Article::featuredCategoryFilter($user_info['groups'] ?? [], !empty($user_info['is_admin']), $params);
				// Do not share the resolved theme across users or publication schedule boundaries.
				$request = $dB->db_query(
					'',
					'
                        SELECT art.id_theme
                        FROM {db_prefix}tp_articles AS art
                        LEFT JOIN {db_prefix}tp_variables AS var ON (var.id = art.category AND var.type = {string:category_type})
                        WHERE art.featured = 1 AND art.off = 0 AND art.approved = 1
                        ' . $artgroups . '
                        ' . Article::publicationFilter('art', time(), !empty($tpSettings['use_article_scheduling'] ?? '1')) . '
                        LIMIT 1',
					$params
				);
				if ($dB->db_num_rows($request) > 0) {
					$theme = $dB->db_fetch_row($request)[0];
				}
				$dB->db_free_result($request);
			}
		}
		// how about dlmanager, any custom theme there?
		elseif (($_GET['action'] ?? '') === 'tportal' && (($_GET['sa'] ?? '') === 'download' || isset($_GET['dl']))) {
			if (($theme = cache_get_data('tpDLTheme', 120)) === null) {
				$theme = 0;
				// fetch the custom theme if any
				$request = $dB->db_query(
					'',
					'
                    SELECT value FROM {db_prefix}tp_settings
                    WHERE name = {string:name}',
					['name' => 'dlmanager_theme']
				);
				if ($dB->db_num_rows($request) > 0) {
					$theme = $dB->db_fetch_row($request)[0];
				}
				$dB->db_free_result($request);
				if (!empty($modSettings['cache_enable'])) {
					cache_put_data('tpDLTheme', (int) $theme ?: 'none', 120);
				}
			}
		}

		// Convert the cached "none" sentinel to zero before applying a custom theme.
		$theme = (int) $theme;
		if ($theme != $id_theme && $theme > 0) {
			$id_theme = $theme;
		}

		return $id_theme;
	}

	public static function hookHelpadmin()
	{
		if (isset($_GET['help'])) {
			loadLanguage('TPortal');
			loadLanguage('TPortalAdmin');
			loadLanguage('TPdlmanager');
		}
	}
}
