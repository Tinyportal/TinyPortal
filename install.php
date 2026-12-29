<?php
/**
 * install.php
 *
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

define('TP_MINIMUM_PHP_VERSION', '7.3.0');

global $smcFunc, $db_prefix, $modSettings, $existing_tables, $boardurl, $db_type, $boarddir, $render, $context, $scripturl;
$manual = false;
$render = '';

if (!defined('SMF') && file_exists('SSI.php')) {
	require_once 'SSI.php';
	isAllowedTo('admin_forum');
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		echo '<form method="post"><p>Install or update TinyPortal database tables?</p>'
			. '<input type="hidden" name="' . htmlspecialchars($context['session_var'], ENT_QUOTES, 'UTF-8')
			. '" value="' . htmlspecialchars($context['session_id'], ENT_QUOTES, 'UTF-8') . '">'
			. '<button type="submit">Continue</button></form>';
		return;
	}
	checkSession('post');
	$manual = true;
}
elseif (!defined('SMF')) {
	die('<strong>Install Error:</strong> - please verify you put this file the same directory as SMF\'s index.php.');
}

if ((!function_exists('version_compare') || version_compare(TP_MINIMUM_PHP_VERSION, PHP_VERSION, '>'))) {
	die('<strong>Install Error:</strong> - please install PHP version ' . TP_MINIMUM_PHP_VERSION . ' or later.');
}

// make sure we avoid timeouts
@set_time_limit(0);

// make sure we have all the $smcFunc stuff
if (!array_key_exists('db_create_table', $smcFunc)) {
	db_extend('packages');
}

// grab the tables so we can check if they exist
$existing_tables = $smcFunc['db_list_tables'](false, '%tp%');
// are we using UTF8 or not?
$utf8 = (bool)($db_type == 'mysql' && !empty($modSettings['global_character_set']) && $modSettings['global_character_set'] === 'UTF-8');

// Direct installation may include the database name in the prefix, but db_list_tables returns unqualified names.
$smf_prefix = strpos($db_prefix, '.') === false ? $db_prefix : ltrim(strstr($db_prefix, '.'), '.');

if ($manual) {
	$render .= '
	<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
	<html xmlns="http://www.w3.org/1999/xhtml"><head>
		<title>TinyPortal - v3.2.0 RC2 for SMF2.1 and SMF3.</title>
		 <link rel="stylesheet" type="text/css" href="' . $boardurl . '/Themes/default/css/index.css" />
	</head><body>';
}

$render .= '<div id="hidemenow" style="z-index: 200; margin-bottom: 1em; position: absolute; top: 120px; left: 25%; width: 50%; background: inherit;
-webkit-box-shadow: 5px 5px 40px 0 rgba(0,0,0,0.6); box-shadow: 5px 5px 40px 0 rgba(0,0,0,0.6); border-radius: 12px 12px 0 0;">
<script>
	function closeNav() {
    document.getElementById("hidemenow").style.width = "0px";
    document.getElementById("hidemenow").style.height = "0px";
    document.getElementById("hidemenow").style.overflow = "hidden";
    }
</script>
<div class="cat_bar" style="position:relative;"><a href="javascript:void(0)" style="position:absolute;top:5px;right:5px;font-weight:bold;color:red;" onclick="closeNav()"><img src="' . $boardurl . '/Themes/default/images/tinyportal/TPdelete2.png" alt="*" /></a><h3 class="catbg">Install/Upgrade TinyPortal v3.2.0 RC2 for SMF 2.1.x</h3></div>
	<div class="windowbg" style="overflow: auto;">
		<ul class="normallist" style="line-height: 1.7em;">';

$tables = [
	'tp_articles' => [
		'columns' => [
			['name' => 'id', 'type' => 'int', 'size' => 11, 'auto' => true, ],
			['name' => 'date', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'body', 'type' => ($db_type == 'mysql' ? 'longtext' : 'text'), 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'intro', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'useintro', 'type' => 'smallint', 'size' => 1, 'default' => 0, ],
			['name' => 'category', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'frontpage', 'type' => 'smallint', 'size' => 1, 'default' => 0, ],
			['name' => 'subject', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'author_id', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'author', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'frame', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'approved', 'type' => 'smallint', 'size' => 6, 'default' => 0, ],
			['name' => 'off', 'type' => 'smallint', 'size' => 6, 'default' => 0, ],
			['name' => 'options', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'parse', 'type' => 'smallint', 'size' => 6, 'default' => 0, ],
			['name' => 'comments', 'type' => 'smallint', 'size' => 4, 'default' => 0, ],
			['name' => 'comments_var', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'views', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'rating', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'voters', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'id_theme', 'type' => 'smallint', 'size' => 6, 'default' => 0, ],
			['name' => 'shortname', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'sticky', 'type' => 'smallint', 'size' => 6, 'default' => 0, ],
			['name' => 'fileimport', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'topic', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'locked', 'type' => 'smallint', 'size' => 6, 'default' => 0, ],
			['name' => 'illustration', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'headers', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'type', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'featured', 'type' => 'smallint', 'size' => 6, 'default' => 0, ],
			['name' => 'pub_start', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'pub_end', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'pub_yearly_start', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'pub_yearly_end', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'pub_recurrence', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id']],
		],
	],
	'tp_blocks' => [
		'columns' => [
			['name' => 'id', 'type' => 'int', 'size' => 11, 'auto' => true, ],
			['name' => 'type', 'type' => 'smallint', 'size' => 6, 'default' => 0, ],
			['name' => 'frame', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'title', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'body', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'bar', 'type' => 'smallint', 'size' => 4, 'default' => 0],
			['name' => 'pos', 'type' => 'int', 'size' => 11, 'default' => 0],
			['name' => 'off', 'type' => 'smallint', 'size' => 1, 'default' => 0],
			['name' => 'visible', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'lang', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'access', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'display', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'settings', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id']],
		],
	],
	'tp_comments' => [
		'columns' => [
			['name' => 'id', 'type' => 'int', 'size' => 11, 'auto' => true, ],
			['name' => 'item_type', 'type' => 'varchar', 'size' => 255, 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'item_id', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'datetime', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'subject', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'comment', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'member_id', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'modified_time', 'type' => 'int', 'size' => 11, 'default' => 0],
			['name' => 'modified_by', 'type' => 'int', 'size' => 11, 'default' => 0],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id']],
		],
	],
	'tp_data' => [
		'columns' => [
			['name' => 'id', 'type' => 'int', 'size' => 11, 'auto' => true, ],
			['name' => 'type', 'type' => 'smallint', 'size' => 4, 'default' => 0, ],
			['name' => 'id_member', 'type' => 'int', 'size' => 11, 'default' => 0, 'old_name' => 'ID_MEMBER'],
			['name' => 'value', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'item', 'type' => 'int', 'size' => 11, 'default' => 0, ],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id'], ],
		],
	],
	'tp_dldata' => [
		'columns' => [
			['name' => 'id', 'type' => 'bigint', 'size' => 20, 'auto' => true, ],
			['name' => 'views', 'type' => 'bigint', 'size' => 20, 'default' => 0],
			['name' => 'downloads', 'type' => 'bigint', 'size' => 20, 'default' => 0],
			['name' => 'item', 'type' => 'int', 'size' => 11, 'default' => 0],
			['name' => 'week', 'type' => 'smallint', 'size' => 4, 'default' => 0],
			['name' => 'year', 'type' => 'smallint', 'size' => 6, 'default' => 0],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id']],
		],
	],
	'tp_dlmanager' => [
		'columns' => [
			['name' => 'id', 'type' => 'int', 'size' => 11, 'auto' => true, ],
			['name' => 'name', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'description', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'icon', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'category', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'type', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'downloads', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'views', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'file', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'created', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'last_access', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'filesize', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'parent', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'access', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'link', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'author_id', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'screenshot', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'rating', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'voters', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'subitem', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'files', 'type' => 'int', 'size' => 11, 'default' => 0, ],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id']],
		],
	],
	'tp_events' => [
		'columns' => [
			['name' => 'id', 'type' => 'int', 'size' => 11, 'auto' => true, ],
			['name' => 'id_member', 'type' => 'int', 'size' => 11, 'default' => 0],
			['name' => 'date', 'type' => 'int', 'size' => 11, 'default' => 0],
			['name' => 'textvariable', 'type' => 'mediumtext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'link', 'type' => 'mediumtext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'description', 'type' => 'mediumtext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'allowed', 'type' => 'mediumtext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'eventid', 'type' => 'int', 'size' => 11, 'default' => 0],
			['name' => 'on', 'type' => 'smallint', 'size' => 4, 'default' => 0],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id']],
		],
	],
	'tp_menu' => [
		'columns' => [
			['name' => 'id', 'type' => 'int', 'size' => 11, 'auto' => true, ],
			['name' => 'name', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'type', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'link', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'parent', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'permissions', 'type' => 'mediumtext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'enabled', 'type' => 'smallint', 'size' => 4, 'default' => 0],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id']],
		],
	],
	'tp_shoutbox' => [
		'columns' => [
			['name' => 'id', 'type' => 'int', 'size' => 11, 'auto' => true, ],
			['name' => 'shoutbox_id', 'type' => 'int', 'size' => 3, 'default' => 1],
			['name' => 'member_id', 'type' => 'int', 'size' => 11, 'default' => -2],
			['name' => 'content', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'time', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'type', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'member_ip', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'member_link', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'edit', 'type' => 'smallint', 'size' => 4, 'default' => 0],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id']],
		],
	],
	'tp_variables' => [
		'columns' => [
			['name' => 'id', 'type' => 'int', 'size' => 11, 'auto' => true, ],
			['name' => 'value1', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'value2', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'value3', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'type', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'value4', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'value5', 'type' => 'int', 'size' => 11, 'default' => -2, ],
			['name' => 'subtype', 'type' => 'tinytext', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'value7', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'value8', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'subtype2', 'type' => 'int', 'size' => 11, 'default' => 0, ],
			['name' => 'value9', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id']],
		],
	],
	'tp_settings' => [
		'columns' => [
			['name' => 'id', 'type' => 'mediumint', 'size' => 9, 'auto' => true, ],
			['name' => 'name', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
			['name' => 'value', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')],
		],
		'indexes' => [
			['type' => 'primary', 'columns' => ['id'], ],
		],
	],
];

foreach ($tables as $table => $col) {
	if (in_array($smf_prefix . $table, $existing_tables, true)) {
		// updating the tables if they already exist
		$render .= '
            <li>' . $table . ' already exists. Updating table if necessary.</li>';

		// Match the charset before changing column definitions, which may inherit the table default.
		if ($utf8) {
			matchTableCharset($table, true);
		}

		// change old column names to newer names
		if ($table == 'tp_articles') {
			articleChanges();
			if ($db_type != 'mysql') {
				foreach ($col['columns'] as $column) {
					if (in_array($column['name'], ['pub_yearly_start', 'pub_yearly_end', 'pub_recurrence'], true)) {
						$smcFunc['db_add_column']('{db_prefix}tp_articles', $column);
					}
				}
			}
		}
		elseif ($table == 'tp_blocks') {
			$column = ['name' => 'settings', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')];
			$smcFunc['db_add_column']('{db_prefix}' . $table, $column);
			updateBlocks();
		}
		elseif ($table == 'tp_comments') {
			updateComments();
			// MySQL adds missing columns in the common upgrade loop below.
			if ($db_type != 'mysql') {
				foreach ($col['columns'] as $column) {
					if (in_array($column['name'], ['modified_time', 'modified_by'], true)) {
						$smcFunc['db_add_column']('{db_prefix}tp_comments', $column, [], 'ignore');
					}
				}
			}
		}
		elseif ($table == 'tp_data') {
			dataTableChanges();
		}
		elseif ($table == 'tp_dlmanager') {
			updateDownLoads();
		}
		elseif ($table == 'tp_shoutbox') {
			updateShoutbox();
		}

		if ($db_type == 'mysql') {
			foreach ($col['columns'] as $column) {
				if (!isset($column['old_name']) || !$smcFunc['db_change_column']($db_prefix . $table, $column['old_name'], $column)) {
					$smcFunc['db_add_column']('{db_prefix}' . $table, $column);
				}
			}
		}
	}
	// creating the tables
	else {
		$smcFunc['db_create_table']($db_prefix . $table, $col['columns'], $col['indexes'], [], 'ignore');

		if ($utf8) {
			matchTableCharset($table, false);
		}

		$render .= '
            <li>' . $table . ' table has been created.</li>';
	}
	checkTextColumnNull($table);
}

// Both new installations and upgrades need the search indexes.
addFulltextIndexes();

addTableIndexes();

updateDownloadIcons();

normalizeLegacyArticleCategory();

// remove unused database tables
$smcFunc['db_drop_table']('{db_prefix}tp_modules');
$smcFunc['db_drop_table']('{db_prefix}tp_rates');
$smcFunc['db_drop_table']('{db_prefix}tp_ratestats');

// Read the installed version before updating settings.
$request = $smcFunc['db_query'](
	'',
	'
    SELECT * FROM {db_prefix}tp_settings
    WHERE name = {string:name} LIMIT 1',
	['name' => 'version']
);

$convertblocks = false;
$convertaccess = false;
$convertmenus = false;

$row = $smcFunc['db_fetch_assoc']($request);
if (isset($row['value'])) {
	$installedVersion = ltrim(trim($row['value']), 'vV');
	if (preg_match('/^[0-9]{3}$/D', $installedVersion)) {
		$installedVersion = implode('.', str_split($installedVersion));
	}
	$convertmenus = $installedVersion !== '' && version_compare($installedVersion, '3.1.0', '<');

	$version = preg_replace('/[^0-9]/', '', $row['value']);
	if (substr($version, 0, 3) < 104) {
		$convertblocks = true;
	}
	if (substr($version, 0, 3) < 109) {
		$convertaccess = true;
	}
}

$smcFunc['db_free_result']($request);

if ($convertblocks) {
	$categoriesUpdated = countInstallerChanges(
		'
		UPDATE {db_prefix}tp_variables
		SET value3 = {string:val3}
		WHERE value3 =\'\'
		AND type = {string:cat}',
		['val3' => '-1,0', 'cat' => 'category']
	);
	if ($categoriesUpdated > 0) {
		$render .= '<li>Updated existing article categories.</li>';
	}
}

if ($convertaccess) {
	$blocksUpdated = 0;
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id ,display FROM {db_prefix}tp_blocks WHERE 1=1'
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		$new = [];
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			unset($new);
			$new = [];
			$a = explode('|', $row['display']);
			if (count($a) > 1) {
				foreach ($a as $b => $what) {
					$first = substr($what, 0, 6);
					$second = substr($what, 6);
					$third = explode(',', $second);
					// build new ones
					if (count($third) > 1) {
						foreach ($third as $t => $tr) {
							$new[] = $first . $tr;
						}
					}
					else {
						$new[] = $first . $second;
					}
				}
			}
			else {
				$new[] = $row['display'];
			}

			$blocksUpdated += countInstallerChanges(
				'
				UPDATE {db_prefix}tp_blocks
				SET display = {string:display}
				WHERE id = {int:blockid} AND display <> {string:display}',
				[
					'blockid' => $row['id'],
					'display' => count($new) > 1 ? implode(',', $new) : $new[0],
				]
			);
		}
	}
	$smcFunc['db_free_result']($request);
	if ($blocksUpdated > 0) {
		$render .= '<li>Updated existing blocks.</li>';
	}
}

if ($convertmenus) {
	renameInternalMenu();
	migrateInternalMenuItems();
}
elseif (!$row) {
	installDefaultArticleCategory();
}

// SMF installs tp-images in the forum root even when a different image directory is configured.
installImageDirectory($convertmenus);
if ($convertmenus) {
	updateMenuIconNames();
}

// Create the default SMF menu if the TinyPortal button is missing.
// Keep the database operations in place, but list menu and settings after sample content.
$tpInstallSummary = [];
if (installDefaultSmfMenu()) {
	$tpInstallSummary[] = '<li>Added the default TinyPortal menu to SMF Menu.</li>';
}
// Discard cached buttons containing pre-upgrade image paths.
updateSettings(['settings_updated' => time()]);

// now we process all settings
$settings_array = [
	// KEEP TRACK OF INTERNAL VERSION HERE
	'version' => '3.2.0 RC2',
	'frontpage_title' => '',
	'showforumfirst' => '0',
	'hideprofileoption' => '0',
	'useroundframepanels' => '0',
	'showcollapse' => '1',
	'blocks_edithide' => '0',
	'use_article_scheduling' => '1',
	'uselangoption' => '0',
	'use_promote' => '0',
	'use_groupcolor' => '0',
	'maxstars' => '5',
	'showstars' => '1',
	'oldsidebar' => '1',
	'admin_showblocks' => '1',
	'imageproxycheck' => '1',
	'fulltextsearch' => '0',
	'disable_template_eval' => '1',
	'copyrightremoval' => '',
	'image_upload_path' => $boarddir . '/tp-images/',
	'download_upload_path' => $boarddir . '/tp-downloads/',
	'blockcode_upload_path' => $boarddir . '/tp-files/tp-blockcodes/',
	// frontpage
	'front_active' => '1',
	'front_placement' => 'boardindex',
	'front_placement_url' => $boardurl . '/TPStandalone.php',
	'front_type' => 'forum_articles',
	'frontblock_type' => 'first',
	'frontpage_visual' => 'left,right,center,top,bottom,lower,header',
	'frontpage_layout' => '1',
	'frontpage_catlayout' => '1',
	'frontpage_template' => '',
	'allow_guestnews' => '1',
	'SSI_board' => '1',
	'frontpage_limit' => '5',
	'frontpage_limit_len' => '300',
	'frontpage_topics' => '',
	'forumposts_author' => '1',
	'forumposts_date' => '1',
	'forumposts_views' => '1',
	'forumposts_replies' => '1',
	'forumposts_avatar' => '1',
	'use_attachment' => '0',
	'boardnews_divheader' => 'cat_bar',
	'boardnews_headerstyle' => 'catbg',
	'boardnews_divbody' => 'windowbg noup',
	'articles_divheader' => 'title_bar',
	'articles_headerstyle' => 'titlebg',
	'articles_divbody' => 'windowbg noup',
	// article settings
	'use_wysiwyg' => '0',
	'editorheight' => '400',
	'use_dragdrop' => '0',
	'hide_editarticle_link' => '1',
	'print_articles' => '1',
	'allow_links_article_comments' => '1',
	'hide_article_facebook' => '0',
	'hide_article_twitter' => '0',
	'hide_article_reddit' => '0',
	'hide_article_digg' => '0',
	'hide_article_delicious' => '0',
	'hide_article_stumbleupon' => '0',
	'icon_width' => '100',
	'icon_height' => '100',
	'icon_max_size' => '500',
	'image_max_size' => '2048',
	'art_imagesizes' => '80,40,400,200',
	// Panels
	'hidebars_admin_only' => '1',
	'hidebars_profile' => '1',
	'hidebars_pm' => '1',
	'hidebars_memberlist' => '1',
	'hidebars_search' => '1',
	'hidebars_calendar' => '1',
	'hidebars_custom' => '',
	'padding' => '4',
	'leftbar_width' => '200',
	'rightbar_width' => '200',
	'showtop' => '1',
	'leftpanel' => '1',
	'rightpanel' => '1',
	'toppanel' => '1',
	'centerpanel' => '1',
	'frontpanel' => '1',
	'lowerpanel' => '1',
	'bottompanel' => '1',
	'hide_leftbar_forum' => '0',
	'hide_rightbar_forum' => '0',
	'hide_topbar_forum' => '0',
	'hide_centerbar_forum' => '0',
	'hide_lowerbar_forum' => '0',
	'hide_bottombar_forum' => '0',
	'block_layout_left' => 'vert',
	'block_layout_right' => 'vert',
	'block_layout_top' => 'vert',
	'block_layout_center' => 'vert',
	'block_layout_front' => 'vert',
	'block_layout_lower' => 'vert',
	'block_layout_bottom' => 'vert',
	'blockgrid_left' => 'colspan3',
	'blockgrid_right' => 'colspan3',
	'blockgrid_top' => 'colspan3',
	'blockgrid_center' => 'colspan3',
	'blockgrid_front' => 'colspan3',
	'blockgrid_lower' => 'colspan3',
	'blockgrid_bottom' => 'colspan3',
	'blockheight_left' => '',
	'blockheight_right' => '',
	'blockheight_top' => '',
	'blockheight_center' => '',
	'blockheight_front' => '',
	'blockheight_lower' => '',
	'blockheight_bottom' => '',
	'panelstyle_left' => '0',
	'panelstyle_right' => '0',
	'panelstyle_top' => '0',
	'panelstyle_center' => '0',
	'panelstyle_front' => '0',
	'panelstyle_lower' => '0',
	'panelstyle_bottom' => '0',
	// Shoutbox
	'show_shoutbox_smile' => '1',
	'show_shoutbox_icons' => '1',
	'shout_allow_links' => '0',
	'shoutbox_usescroll' => '0',
	'shoutbox_scrollduration' => '5',
	'shoutbox_refresh' => '0',
	'shout_submit_returnkey' => '0',
	'shoutbox_limit' => '5',
	'shoutbox_maxlength' => '256',
	'shoutbox_timeformat2' => '%Y-%m-%d, %H:%M:%S',
	'shoutbox_use_groupcolor' => '1',
	'shoutbox_textcolor' => '#000',
	'shoutbox_timecolor' => '#787878',
	'shoutbox_linecolor1' => '#f0f4f7',
	'shoutbox_linecolor2' => '#fdfdfd',
	'profile_shouts_hide' => '0',
	// Other
	'bottombar' => '1',
	'cat_list' => '1,2',
	'featured_article' => '0',
	'redirectforum' => '1',
	'rss_notitles' => '0',
	'sitemap_items' => '3',
	'temapaths' => '',
	'userbox_options' => 'avatar,logged,time,unread,stats,online,stats_all',
	// Downloads
	'show_download' => '1',
	'dl_allowed_types' => 'zip,rar,doc,docx,pdf,jpg,gif,png',
	'dl_max_upload_size' => '2000',
	'dl_fileprefix' => 'K',
	'dl_usescreenshot' => '1',
	'dl_screenshotsizes' => '80,80,200,200',
	'dl_approve' => '1',
	'dl_createtopic' => 1,
	'dl_createtopic_boards' => '',
	'dl_wysiwyg' => 'html',
	'dl_introtext' => '<p><strong>Welcome to the TinyPortal download manager!</strong></p>
<p><br></p>
<p>TPdownloads is a built-in function for TinyPortal that lets you offer files for your members to browse and download. It works by having the downloadable files placed in categories. These categories have permissions on them, letting you restrict membergroups access level for each category. You may also allow members to upload files, control which membergroups are allowed and what types of files they may upload.<br><br>Admins can access the TPdownloads settings from the menu &quot;TinyPortal &gt; Manage TPdownloads&quot; and select the [Settings] button.<br></p>
<p>If you do not wish to use TPdownloads you can deactivate the function completely by setting the option "Show Downloads" to OFF in the settings. The Downloads menu option will no longer be displayed to your users in the menu when TPdownloads is deactivated.</p>
<p><br></p>
<p>We hope you enjoy using TinyPortal.&nbsp; If you have any problems, please feel free to <a href="https://www.tinyportal.net/index.php">ask us for assistance</a>.<br></p>
<p><br>Thanks!<br>The TinyPortal team</p>',
	'dl_showfeatured' => '1',
	'dl_featured' => '',
	'dl_showlatest' => '1',
	'dl_showstats' => '1',
	'dl_showcategorytext' => '1',
	'dl_limit_length' => '300',
	'dl_visual_options' => 'left,right,center,top',
	'dlmanager_theme' => '0',
	'dl_allow_upload' => '1',
	'dl_approve_groups' => '',
];
$updates = 0;
$bars = ['leftpanel' => 'leftbar', 'rightpanel' => 'rightbar', 'toppanel' => 'topbar', 'centerpanel' => 'centerbar', 'bottompanel' => 'bottombar', 'lowerpanel' => 'lowerbar'];
$barskey = array_keys($bars);

$updateSettings = ['blockcode_upload_path'];
$updateBlockgrid = ['blockgrid_left', 'blockgrid_right', 'blockgrid_top', 'blockgrid_center', 'blockgrid_front', 'blockgrid_lower', 'blockgrid_bottom'];

// check each setting if it exists, and if not add it
foreach ($settings_array as $what => $val) {
	$request = $smcFunc['db_query'](
		'',
		'
        SELECT * FROM {db_prefix}tp_settings
        WHERE name = {string:name}',
		['name' => $what]
	);
	if ($smcFunc['db_num_rows']($request) < 1) {
		$smcFunc['db_insert'](
			'INSERT',
			'{db_prefix}tp_settings',
			['name' => 'string', 'value' => 'string'],
			[$what, $val],
			['id']
		);
		$updates++;
	}
	elseif ($smcFunc['db_num_rows']($request) > 0 && $what == 'version') {
		$versionUpdated = countInstallerChanges(
			'
            UPDATE {db_prefix}tp_settings
            SET value = {string:val}
            WHERE name = {string:name} AND (value <> {string:val} OR value IS NULL)',
			['val' => $val, 'name' => $what]
		);
		if ($versionUpdated > 0) {
			$tpInstallSummary[] = '<li>Updated the internal version number to ' . $val . '.</li>';
		}
		$smcFunc['db_free_result']($request);
	}
	elseif ($smcFunc['db_num_rows']($request) > 0 && in_array($what, $updateSettings)) {
		$smcFunc['db_query'](
			'',
			'
            UPDATE {db_prefix}tp_settings
            SET value = {string:val}
            WHERE name = {string:name}',
			['val' => $val, 'name' => $what]
		);
		$smcFunc['db_free_result']($request);
	}
	elseif ($smcFunc['db_num_rows']($request) > 0 && in_array($what, $updateBlockgrid)) {
		$smcFunc['db_query'](
			'',
			'
            UPDATE {db_prefix}tp_settings
            SET value = {string:val}
            WHERE name = {string:name}
			AND value = \'\'',
			['val' => $val, 'name' => $what]
		);
		$smcFunc['db_free_result']($request);
	}
	elseif ($smcFunc['db_num_rows']($request) > 0 && in_array($what, $barskey)) {
		$row = $smcFunc['db_fetch_row']($request);
		$val = $row[2];
		$smcFunc['db_query'](
			'',
			'
            UPDATE {db_prefix}tp_settings
            SET value = {string:val}
            WHERE name = {string:name}',
			['val' => $val, 'name' => $what]
		);
		$smcFunc['db_query'](
			'',
			'
            UPDATE {db_prefix}tp_settings
            SET value = {string:val}
            WHERE name = {string:name}',
			['val' => '0', 'name' => $bars[$what]]
		);
	}
	else {
		$smcFunc['db_free_result']($request);
	}
}
if ($updates > 0) {
	$tpInstallSummary[] = '<li>Added ' . $updates . ($updates === 1 ? ' new setting' : ' new settings') . '.</li>';
}

// convert settings from "" to 0 for PHP8
$checkboxes = [];
$checkboxes = array_merge($checkboxes, ['imageproxycheck', 'admin_showblocks', 'oldsidebar', 'disable_template_eval', 'fulltextsearch', 'hideprofileoption', 'useroundframepanels', 'showcollapse', 'blocks_edithide', 'uselangoption', 'use_promote', 'use_groupcolor', 'showstars']);
$checkboxes = array_merge($checkboxes, ['allow_guestnews', 'forumposts_author', 'forumposts_date', 'forumposts_views', 'forumposts_replies', 'forumposts_avatar', 'use_attachment']);
$checkboxes = array_merge($checkboxes, ['use_wysiwyg', 'use_dragdrop', 'hide_editarticle_link', 'print_articles', 'allow_links_article_comments', 'hide_article_facebook', 'hide_article_twitter', 'hide_article_reddit', 'hide_article_digg', 'hide_article_delicious', 'hide_article_stumbleupon']);
$checkboxes = array_merge($checkboxes, ['hidebars_admin_only', 'hidebars_profile', 'hidebars_pm', 'hidebars_memberlist', 'hidebars_search', 'hidebars_calendar']);

$updates = 0;

foreach ($checkboxes as $check) {
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT * FROM {db_prefix}tp_settings
		WHERE name = {string:name} LIMIT 1',
		['name' => $check]
	);

	$row = $smcFunc['db_fetch_assoc']($request);
	if (isset($row['value']) && ($row['value'] == '')) {
		$updates += countInstallerChanges(
			'
            UPDATE {db_prefix}tp_settings
            SET value = {string:val}
            WHERE name = {string:name} AND value = {string:old}',
			['val' => 0, 'name' => $check, 'old' => '']
		);
	}
	$smcFunc['db_free_result']($request);
}

// convert front_placement disabled setting to front_active
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT * FROM {db_prefix}tp_settings
		WHERE name = {string:name} LIMIT 1',
		['name' => 'front_placement']
	);

	$row = $smcFunc['db_fetch_assoc']($request);
	if (isset($row['value']) && ($row['value'] == 'disabled')) {
		$updates += countInstallerChanges(
			'
            UPDATE {db_prefix}tp_settings
            SET value = {string:val}
            WHERE name = {string:name} AND value = {string:old}',
			['val' => 'boardindex', 'name' => 'front_placement', 'old' => 'disabled']
		);
		$updates += countInstallerChanges(
			'
            UPDATE {db_prefix}tp_settings
            SET value = {string:val}
            WHERE name = {string:name} AND (value <> {string:val} OR value IS NULL)',
			['val' => 0, 'name' => 'front_active']
		);
	}
	$smcFunc['db_free_result']($request);

if ($updates > 0) {
	$tpInstallSummary[] = '<li>Updated ' . $updates . ($updates === 1 ? ' setting' : ' settings') . '.</li>';
}

// remove unused settings from settings table
$delete_settings_array = [
	'allowed_membergroups',
	'approved_membergroups',
	'article_layout',
	'article_layout_width',
	'article_layout_cols',
	'articles_comment_captcha',
	'dl_maxfiles',
	'dl_total_items',
	'dl_totalcats',
	'dl_totalfiles',
	'dl_upload_max',
	'dl_uploadpath',
	'fixed_width',
	'front_module',
	'guest_shout',
	'hide_article_google',
	'linkmanager_theme',
	'margins',
	'opt_wysiwyg',
	'resp',
	'shoutbox_height',
	'shoutbox_layout',
	'shoutbox_scrolldelay',
	'shoutbox_scrolldirection',
	'shoutbox_scrolleasing',
	'shoutbox_stitle',
	'shoutbox_version',
	'shoutbox_whisper',
	'show_arcade',
	'show_gallery',
	'show_linkmanager',
	'show_shoutbox_archive',
	'show_teampage',
	'tagboards',
	'tagtopics',
	'teampage_theme',
	'temaer',
	'temanames',
	'topbar_align',
	'tpgallery_theme',
	'use_SSI',
	'use_tpads',
	'use_tpblog',
	'use_tpfrontpage',
	'use_tpgallery',
	'use_tpmainmenu',
	'shoutbox_timeformat',
	'panelstyle_upper',
	'blockwidth_left',
	'blockwidth_right',
	'blockwidth_top',
	'blockwidth_center',
	'blockwidth_front',
	'blockwidth_lower',
	'blockwidth_bottom',
];
$deletes = 0;

foreach ($delete_settings_array as $what) {
	$request = $smcFunc['db_query'](
		'',
		'
        SELECT * FROM {db_prefix}tp_settings
        WHERE name = {string:name}',
		['name' => $what]
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		$deletes += countInstallerChanges(
			'
        DELETE FROM {db_prefix}tp_settings
        WHERE name = {string:name}',
			['name' => $what]
		);
	}
	$smcFunc['db_free_result']($request);
}
if ($deletes > 0) {
	$tpInstallSummary[] = '<li>Removed ' . $deletes . ($deletes === 1 ? ' old setting' : ' old settings') . '.</li>';
}

// add the default for blocks and articles settings here
addDefaults();
$render .= implode('', $tpInstallSummary);

// add the changes for articles
if ($db_type == 'mysql') {
	articleUpdates();
}

$render .= '</ul>
		<hr><p>TinyPortal\'s table structure is now installed/updated. </p>
		<b class="tp-strong">Thank you for trying out TinyPortal!</b>';

if (!$manual) {
	$render .= '
		<div style="padding-top: 3em; padding-right: 50px; text-align: center;">
			<a class="button_submit" style="font-size: 1.2em; display: block; width: 250px; padding: 1em;margin:0 auto;" href="' . $scripturl . '?action=tpadmin">Redirect to TP admin</a>
		</div>';
}

$render .= '
	</div></div>';

if ($manual) {
	echo $render . '</body></html>';
}
else {
	echo $render;
}

/**
 * Get the collations of the table's character columns.
 */
function tableCollations($table)
{
	global $smcFunc;

	$collations = [];
	$request = $smcFunc['db_query']('', 'SHOW FULL COLUMNS FROM {db_prefix}{raw:table}', ['table' => $table]);
	if ($request !== false) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			if (!empty($row['Collation'])) {
				$collations[$row['Field']] = $row['Collation'];
			}
		}
		$smcFunc['db_free_result']($request);
	}

	return $collations;
}

/**
 * Include the table default as well as individual columns when deciding whether conversion is needed.
 */
function tableDefaultCollation($table)
{
	global $smcFunc, $db_prefix;

	$parts = explode('.', $db_prefix, 2);
	$params = ['name' => trim(end($parts), '`') . $table];
	$schema = 'DATABASE()';
	if (count($parts) === 2) {
		$schema = '{string:schema}';
		$params['schema'] = trim($parts[0], '`');
	}

	$request = $smcFunc['db_query']('', '
		SELECT TABLE_COLLATION
		FROM information_schema.TABLES
		WHERE TABLE_SCHEMA = ' . $schema . ' AND TABLE_NAME = {string:name}', $params);
	if ($request === false) {
		return '';
	}

	$row = $smcFunc['db_fetch_row']($request);
	$smcFunc['db_free_result']($request);

	return $row[0] ?? '';
}

/**
 * Follow the forum's Unicode collation without downgrading an existing utf8mb4 table.
 */
function matchTableCharset($table, $report)
{
	global $smcFunc, $render;
	static $target = null;

	if ($target === null) {
		$target = tableCollations('messages')['body'] ?? '';
	}

	$current = array_values(array_unique(tableCollations($table)));
	$default = tableDefaultCollation($table);
	if ($default !== '' && !in_array($default, $current, true)) {
		$current[] = $default;
	}

	$largest = preg_grep('~^utf8mb4_~', $current);
	$collation = strpos($target, 'utf8mb4_') !== 0 && $largest ? reset($largest) : $target;
	if ($current === [] || $current === [$collation] || !preg_match('~^(utf8|utf8mb3|utf8mb4)_[a-z0-9_]+$~D', $collation, $match)) {
		return;
	}

	// This converts the default and all character columns together.
	$result = $smcFunc['db_query']('', '
		ALTER TABLE {db_prefix}{raw:table}
		CONVERT TO CHARACTER SET {raw:charset} COLLATE {raw:collation}',
		['table' => $table, 'charset' => $match[1], 'collation' => $collation]
	);
	if ($report && $result !== false) {
		$render .= '<li>' . $table . ' now uses the ' . $collation . ' collation.</li>';
	}
}

function countInstallerChanges($query, $params = [])
{
	global $smcFunc;

	$result = $smcFunc['db_query']('', $query, $params);

	return $result === false ? 0 : (int) $smcFunc['db_affected_rows']();
}

/**
 * Read complete index definitions. An index with a different name can already
 * provide the required ordered BTREE keys; custom indexes must be left alone.
 * Null means metadata could not be read, so do not risk creating duplicates.
 */
function tableIndexDefinitions($table, $mysql): ?array
{
	global $smcFunc, $db_prefix;

	if ($mysql) {
		$request = $smcFunc['db_query']('', 'SHOW INDEX FROM {db_prefix}{raw:table}',
			['table' => $table, 'db_error_skip' => true]);
	}
	else {
		$request = $smcFunc['db_query']('', '
			SELECT c.relname AS name, pg_get_indexdef(i.indexrelid) AS definition,
				CASE WHEN i.indisvalid AND i.indisready AND i.indpred IS NULL AND i.indexprs IS NULL
				THEN 1 ELSE 0 END AS usable
			FROM pg_index AS i
			JOIN pg_class AS c ON c.oid = i.indexrelid
			WHERE i.indrelid = to_regclass({string:relation})',
			['relation' => $db_prefix . $table, 'db_error_skip' => true]);
	}
	if ($request === false) {
		return null;
	}

	$definitions = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		if ($mysql) {
			$name = $row['Key_name'];
			if (!isset($definitions[$name])) {
				$definitions[$name] = ['usable' => true, 'columns' => []];
			}
			$column = $row['Column_name'] ?? '';
			// Full-text, spatial, HASH, expression, and disabled indexes are not equivalent.
			if (strtoupper($row['Index_type']) !== 'BTREE' || $column === ''
				|| ($row['Visible'] ?? 'YES') === 'NO' || ($row['Ignored'] ?? 'NO') === 'YES'
				|| ($row['Collation'] ?? 'A') !== 'A') {
				$definitions[$name]['usable'] = false;
			}
			$prefix = $row['Sub_part'] ?? null;
			$definitions[$name]['columns'][(int) $row['Seq_in_index']] = strtolower($column)
				. ($prefix === null ? '' : '(' . (int) $prefix . ')');
		}
		else {
			$name = $row['name'];
			$definitions[$name] = ['usable' => false, 'columns' => []];
			// Only an ordinary BTREE over these exact keys qualifies. In particular,
			// do not confuse partial, expression or non-BTREE indexes with this one.
			if ((int) $row['usable'] === 1
				&& preg_match('~\bUSING btree \(([^()]+)\)(?:$| (?:WITH|TABLESPACE)\b)~i', $row['definition'], $match)) {
				$definitions[$name] = ['usable' => true, 'columns' => array_map('trim', explode(',', $match[1]))];
			}
		}
	}
	$smcFunc['db_free_result']($request);

	foreach ($definitions as &$definition) {
		ksort($definition['columns'], SORT_NUMERIC);
		$definition['columns'] = array_values($definition['columns']);
	}
	unset($definition);
	return $definitions;
}

function addTableIndexes()
{
	global $smcFunc, $db_type, $db_prefix, $render;

	$mysql = $db_type == 'mysql';
	if (!$mysql && $db_type != 'postgresql') {
		return;
	}

	// MySQL requires a prefix length when indexing text columns.
	$indexes = [
		'tp_articles' => ['category' => 'category', 'author' => 'author_id', 'shortname' => $mysql ? 'shortname(50)' : 'shortname'],
		'tp_comments' => ['item' => 'item_id'],
		'tp_data' => ['member' => 'id_member, type, value'],
		'tp_dldata' => ['item' => 'item, year, week'],
		'tp_dlmanager' => ['category' => 'category', 'subitem' => 'subitem', 'author' => 'author_id'],
		'tp_shoutbox' => ['shoutbox' => 'shoutbox_id', 'member' => 'member_id'],
		'tp_variables' => ['type' => $mysql ? 'type(20)' : 'type'],
	];

	$added = 0;
	// PostgreSQL index names must be unqualified and unique in their schema.
	$prefix = strrpos($db_prefix, '.') === false ? $db_prefix : substr($db_prefix, strrpos($db_prefix, '.') + 1);
	foreach ($indexes as $table => $list) {
		$existing = tableIndexDefinitions($table, $mysql);
		if ($existing === null) {
			continue;
		}
		foreach ($list as $name => $columns) {
			$keys = array_map('trim', explode(',', $columns));
			foreach ($existing as $definition) {
				if ($definition['usable'] && $definition['columns'] === $keys) {
					continue 2;
				}
			}
			// A custom index may even use our preferred name for different keys.
			// Choose an unused name rather than modifying or dropping that index.
			$preferred = ($mysql ? '' : $prefix . $table . '_') . 'tp_idx_' . $name;
			if (!$mysql && strlen($preferred) > 58) {
				$preferred = substr($preferred, 0, 42) . '_' . substr(sha1($preferred), 0, 12);
			}
			$name = $preferred;
			for ($suffix = 2; isset($existing[$name]); $suffix++) {
				$name = $preferred . '_' . $suffix;
			}
			if ($mysql) {
				$result = $smcFunc['db_query']('', 'ALTER TABLE {db_prefix}{raw:table} ADD INDEX {raw:name} ({raw:columns})',
					['table' => $table, 'name' => $name, 'columns' => $columns]);
			}
			else {
				$indexName = '"' . str_replace('"', '""', $name) . '"';
				$result = $smcFunc['db_query']('', 'CREATE INDEX IF NOT EXISTS {raw:name} ON {db_prefix}{raw:table} ({raw:columns})',
					['table' => $table, 'name' => $indexName, 'columns' => $columns]);
			}
			if ($result !== false) {
				$existing[$name] = ['usable' => true, 'columns' => $keys];
				$added++;
			}
		}
	}

	if ($added > 0) {
		$render .= '<li>Added ' . $added . ($added === 1 ? ' database index' : ' database indexes') . '.</li>';
	}
}

function articleChanges()
{
	global $smcFunc, $render, $db_type;

	$columnsBefore = $smcFunc['db_list_columns']('{db_prefix}tp_articles', true);
	$smcFunc['db_change_column']('{db_prefix}tp_articles', 'category', ['name' => 'category', 'type' => 'int', 'size' => 11, 'default' => '0']);
	$smcFunc['db_change_column']('{db_prefix}tp_articles', 'parse', ['name' => 'parse', 'type' => 'smallint', 'size' => 6, 'default' => '0']);
	$smcFunc['db_change_column']('{db_prefix}tp_articles', 'ID_THEME', ['name' => 'id_theme', 'type' => 'smallint', 'size' => 6, 'default' => '0']);
	$smcFunc['db_change_column']('{db_prefix}tp_articles', 'authorID', ['name' => 'author_id', 'type' => 'int', 'size' => 11, 'default' => '0']);
	$smcFunc['db_change_column']('{db_prefix}tp_articles', 'body', ['name' => 'body', 'type' => ($db_type == 'mysql' ? 'longtext' : 'text'), 'default' => ($db_type == 'mysql' ? null : '')]);
	if ($columnsBefore != $smcFunc['db_list_columns']('{db_prefix}tp_articles', true)) {
		$render .= '<li>Updated column definitions in the articles table.</li>';
	}
}

function addFulltextIndexes()
{
	global $smcFunc, $db_type;

	if ($db_type != 'mysql') {
		return;
	}

	db_extend('extra');
	if (!version_compare($smcFunc['db_get_version'](), '5.6', '>=')) {
		return;
	}

	// Use the index names to avoid trying to recreate an existing index.
	$existing = $smcFunc['db_list_indexes']('{db_prefix}tp_articles');
	foreach (['search' => 'subject, body', 'search_subject' => 'subject', 'search_body' => 'body'] as $name => $columns) {
		if (!in_array($name, $existing, true)) {
			$smcFunc['db_query']('', 'CREATE FULLTEXT INDEX {raw:name} ON {db_prefix}tp_articles ({raw:columns})',
				['name' => $name, 'columns' => $columns]);
		}
	}
}

function normalizeLegacyArticleCategory()
{
	global $smcFunc;

	$request = $smcFunc['db_query']('', '
		SELECT id FROM {db_prefix}tp_variables
		WHERE id = {int:legacy} AND type = {string:type}',
		['legacy' => 9999, 'type' => 'category']);
	if ($request === false) {
		return;
	}
	$hasCategory = $smcFunc['db_num_rows']($request) > 0;
	$smcFunc['db_free_result']($request);
	if ($hasCategory) {
		return;
	}

	// Without a real 9999 category, these are old references to the virtual root.
	$smcFunc['db_query']('', '
		UPDATE {db_prefix}tp_articles SET category = 0
		WHERE category = {int:legacy}', ['legacy' => 9999]);
	$smcFunc['db_query']('', '
		UPDATE {db_prefix}tp_variables SET value2 = {string:root}
		WHERE type = {string:type} AND value2 = {string:legacy}',
		['root' => '0', 'type' => 'category', 'legacy' => '9999']);
}

function articleUpdates()
{
	global $smcFunc, $render;
	// change to types
	$smcFunc['db_query'](
		'',
		'
		UPDATE {db_prefix}tp_articles
		SET type = {string:type}, useintro = {int:useintro}
		WHERE useintro = -1',
		['type' => 'php', 'useintro' => 0]
	);
	$smcFunc['db_query'](
		'',
		'
		UPDATE {db_prefix}tp_articles
		SET type = {string:type}, useintro = {int:useintro}
		WHERE useintro = -2',
		['type' => 'bbc', 'useintro' => 0]
	);
	$smcFunc['db_query'](
		'',
		'
		UPDATE {db_prefix}tp_articles
		SET type = {string:type}, useintro = {int:useintro}
		WHERE useintro = -3',
		['type' => 'import', 'useintro' => 0]
	);

	// make sure featured is updated
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT value FROM {db_prefix}tp_settings
		WHERE name = {string:name}',
		['name' => 'featured_article']
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		$row = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (!empty($row['value'])) {
			$smcFunc['db_query'](
				'',
				'
				UPDATE {db_prefix}tp_articles
				SET featured = 1
				WHERE id = {int:art_id}',
				['art_id' => $row['value']]
			);
		}
	}
}

function updateBlocks()
{
	global $smcFunc, $render, $db_type;

	$columnsBefore = $smcFunc['db_list_columns']('{db_prefix}tp_blocks');
	$blocksUpdated = 0;

	$smcFunc['db_change_column']('{db_prefix}tp_blocks', 'access2', ['name' => 'display', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')]);

	$blocksUpdated += countInstallerChanges(
		'
		UPDATE {db_prefix}tp_blocks
		SET display = {string:display}
		WHERE display = \'\'',
		['display' => 'allpages']
	);

	// make sure display is comma separated, change | to , in display field
	$blocksUpdated += countInstallerChanges(
		'
        UPDATE {db_prefix}tp_blocks
        SET display = REPLACE(display, \'|\', \',\')
        WHERE display LIKE \'%|%\''
	);

	// remove action= from display field of blocks<
	$blocksUpdated += countInstallerChanges(
		'
        UPDATE {db_prefix}tp_blocks
        SET display = REPLACE(display, \'actio=\', \'\')
        WHERE REPLACE(display, \'actio=\', \'\') <> display'
	);

	// update block order
	$request = $smcFunc['db_query'](
		'',
		'
        SELECT id, pos, bar
        FROM {db_prefix}tp_blocks
        WHERE 1=1',
		[

		]
	);

	$data = [];
	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$data[] = $row;
		}

		$pos = array_column($data, 'pos');
		$bar = array_column($data, 'bar');

		array_multisort($bar, SORT_ASC, $pos, SORT_ASC, $data);

		$newPos = 0;
		$oldBar = null;

		foreach ($data as $row) {
			if ($row['bar'] != $oldBar) {
				$newPos = 0;
				$oldBar = $row['bar'];
			}
			$blocksUpdated += countInstallerChanges(
				'
                UPDATE {db_prefix}tp_blocks
                SET pos = {int:pos}
                WHERE id = {int:id} AND (pos <> {int:pos} OR pos IS NULL)',
				[
					'id' => $row['id'],
					'pos' => $newPos++,
				]
			);
		}
	}
	$smcFunc['db_free_result']($request);
	$smcFunc['db_remove_column']('{db_prefix}tp_blocks', 'editgroups');

	// convert tp_blocks settings
	$changes = [];
	$columns = $smcFunc['db_list_columns']('{db_prefix}tp_blocks');
	foreach ($columns as $id => $name) {
		switch ($name) {
			case 'var1':
			case 'var2':
			case 'var3':
			case 'var4':
			case 'var5':
				$changes[] = $name;
				break;
			default:
				break;
		}
	}

	if (is_array($changes) && (count($changes) > 0)) {
		$str = implode(', ', $changes);
		// update the blocks table columns if needed.
		$request = $smcFunc['db_query'](
			'',
			'
            SELECT id, ' . $str . ' FROM {db_prefix}tp_blocks WHERE 1=1'
		);
		if ($smcFunc['db_num_rows']($request) != 0) {
			while ($row = $smcFunc['db_fetch_assoc']($request)) {
				$id = array_shift($row);
				foreach (['var1', 'var2', 'var3', 'var4', 'var5'] as $key) {
					if (!array_key_exists($key, $row)) {
						$row[$key] = '0';
					}
				}
				$data = json_encode($row);
				$blocksUpdated += countInstallerChanges(
					'UPDATE {db_prefix}tp_blocks
                        SET settings = {string:data}
                        WHERE id = {int:id} AND (settings <> {string:data} OR settings IS NULL)',
					['data' => $data, 'id' => $id]
				);
			}
			$smcFunc['db_free_result']($request);
		}

		foreach ($changes as $column) {
			$smcFunc['db_remove_column']('{db_prefix}tp_blocks', $column);
		}
	}

	// update Shoutbox blocks to new settings for 2.1.x
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT value FROM {db_prefix}tp_settings
		WHERE name = {string:value} LIMIT 1',
		['value' => 'shoutbox_height']
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		$row = $smcFunc['db_fetch_assoc']($request);
		$shoutbox_height = $row['value'];
	}

	$request = $smcFunc['db_query'](
		'',
		'
		SELECT value FROM {db_prefix}tp_settings
		WHERE name = {string:value} LIMIT 1',
		['value' => 'shoutbox_layout']
	);
	if ($smcFunc['db_num_rows']($request) > 0) {
		$row = $smcFunc['db_fetch_assoc']($request);
		$shoutbox_layout = $row['value'];
	}

	$blocksUpdated += countInstallerChanges(
		'
		UPDATE {db_prefix}tp_blocks
		SET type = {string:type}, body = {int:body}, settings = {string:settings}
		WHERE type = 20',
		['type' => '8', 'body' => 0, 'settings' => '{"var1":"1","var2":"1","var3":"' . (!empty($shoutbox_layout) ? $shoutbox_layout : '0') . '","var4":"' . (!empty($shoutbox_height) ? $shoutbox_height : '250') . '","var5":"99"}']
	);

	$settingUpdates = [
		'1' => ['var5' => 'panelstyle'],																										// User
		'2' => ['var5' => 'panelstyle'],																										// News
		'3' => ['var5' => 'panelstyle'],																										// Stats
		'4' => ['var5' => 'panelstyle'],																										// Search
		'5' => ['var5' => 'panelstyle'],																										// BBC
		'6' => ['var1' => 'useavatar', 'var5' => 'panelstyle'],																				// Online
		'7' => ['var5' => 'panelstyle'],																										// Theme
		'8' => ['var2' => 'shoutbox_id', 'var3' => 'shoutbox_layout', 'var4' => 'shoutbox_height', 'var5' => 'panelstyle'], 					// Shoutbox
		'9' => ['var1' => 'style', 'var5' => 'panelstyle'],																					// Menu
		'10' => ['var5' => 'panelstyle'],																										// Php
		'11' => ['var5' => 'panelstyle'],																										// Script
		'12' => ['var1' => 'useavatar', 'var2' => 'boards', 'var3' => 'include', 'var4' => 'length', 'var5' => 'panelstyle'],					// Recent Topics
		'13' => ['var5' => 'panelstyle'],																										// SSI
		'14' => ['var5' => 'panelstyle'],																										// Module: Downloads/stats
		'15' => ['var1' => 'utf', 'var2' => 'showtitle', 'var3' => 'maxwidth', 'var4' => 'maxshown', 'var5' => 'panelstyle'],					// RSS
		'16' => ['var5' => 'panelstyle'],																										// Sitemap
		'18' => ['var5' => 'panelstyle'],																										// Article
		'19' => ['var1' => 'block_height', 'var2' => 'block_author', 'var5' => 'panelstyle'],													// Categories
	];

	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id, type, settings FROM {db_prefix}tp_blocks
		WHERE 1=1'
	);

	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			if (array_key_exists($row['type'], $settingUpdates)) {
				$type = $row['type'];
				$original = json_decode((string) $row['settings'], true) ?? [];
				$original = is_array($original) ? $original : [];
				$updated = [];
				foreach ($original as $k => $v) {
					if (array_key_exists($k, $settingUpdates[$type])) {
						$key = $settingUpdates[$type][$k];
						$updated[$key] = $v;
					}
				}
				if (!empty($updated)) {
					if ($type == 8) {
						$updated['shoutbox_avatar'] = 1;
						$updated['shoutbox_barposition'] = 1;
						$updated['shoutbox_direction'] = 0;
					}
					$blocksUpdated += countInstallerChanges(
						'
						UPDATE {db_prefix}tp_blocks
						SET settings = {string:settings}
						WHERE id = {int:id} AND (settings <> {string:settings} OR settings IS NULL)',
						['id' => $row['id'], 'settings' => json_encode($updated)]
					);
				}
			}
		}
	}

	if ($blocksUpdated > 0 || $columnsBefore != $smcFunc['db_list_columns']('{db_prefix}tp_blocks')) {
		$render .= '<li>Processed existing blocks.</li>';
	}
}

function updateComments()
{
	global $smcFunc, $render, $db_type;

	// move comments from variables to comments table
	$request = $smcFunc['db_query'](
		'',
		'
        SELECT var.*
        FROM {db_prefix}tp_variables AS var
        WHERE var.type = {string:type}',
		[
			'type' => 'article_comment',
		]
	);

	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$smcFunc['db_insert'](
				'INSERT',
				'{db_prefix}tp_comments',
				[
					'item_id' => 'int',
					'item_type' => 'string',
					'subject' => 'string',
					'datetime' => 'int',
					'comment' => 'string',
					'member_id' => 'int'
				],
				[
					$row['value5'],
					'article_comment',
					$row['value1'],
					$row['value4'],
					$row['value2'],
					$row['value3'],
				],
				['id']
			);
		}

		// remove article comments from variables table
		$commentsMoved = countInstallerChanges(
			'
			DELETE FROM {db_prefix}tp_variables
			WHERE type = {string:type}',
			[
				'type' => 'article_comment',
			]
		);
		if ($commentsMoved > 0) {
			$render .= '<li>Updated the comments table.</li>';
		}
	}
}

function dataTableChanges()
{
	global $smcFunc, $render;

	$columnsBefore = $smcFunc['db_list_columns']('{db_prefix}tp_data', true);
	// update column names tp_data
	$smcFunc['db_change_column']('{db_prefix}tp_data', 'ID_MEMBER', ['name' => 'id_member', 'type' => 'int', 'size' => 11, 'default' => '0']);
	// This holds article IDs, a smallint is too small for those.
	$smcFunc['db_change_column']('{db_prefix}tp_data', 'value', ['name' => 'value', 'type' => 'int', 'size' => 11, 'default' => '0']);
	if ($columnsBefore != $smcFunc['db_list_columns']('{db_prefix}tp_data', true)) {
		$render .= '<li>Updated column names in the data table.</li>';
	}
}

function updateDownLoads()
{
	global $smcFunc, $render;

	$columnsBefore = $smcFunc['db_list_columns']('{db_prefix}tp_dlmanager', true);
	// update column names tp_dlmanager
	$smcFunc['db_change_column']('{db_prefix}tp_dlmanager', 'authorID', ['name' => 'author_id', 'type' => 'int', 'size' => 11, 'default' => '0']);
	if ($columnsBefore != $smcFunc['db_list_columns']('{db_prefix}tp_dlmanager', true)) {
		$render .= '<li>Updated column names in the downloads table.</li>';
	}
}

function updateDownloadIcons()
{
	global $smcFunc, $render;

	$updated = 0;

	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id, icon
		FROM {db_prefix}tp_dlmanager
		WHERE icon <> {string:empty}',
		['empty' => '']
	);

	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$url = parse_url(trim($row['icon']));
		if (empty($url['host']) || !in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true)) {
			continue;
		}

		$filename = rawurldecode(substr(strrchr($url['path'] ?? '', '/') ?: '/', 1));
		if ($filename === '' || $filename === '.' || $filename === '..' || strpbrk($filename, "/\\\0") !== false) {
			continue;
		}

		$updated += countInstallerChanges(
			'
			UPDATE {db_prefix}tp_dlmanager
			SET icon = {string:filename}
			WHERE id = {int:id} AND icon = {string:original}',
			['filename' => $filename, 'id' => $row['id'], 'original' => $row['icon']]
		);

	}

	$smcFunc['db_free_result']($request);

	if ($updated > 0) {
		$render .= '<li>Corrected ' . $updated . ($updated === 1 ? ' download icon URL' : ' download icon URLs') . '.</li>';
	}
}

function installDefaultArticleCategory()
{
	global $smcFunc, $render;

	$request = $smcFunc['db_query']('', '
		SELECT id FROM {db_prefix}tp_variables
		WHERE type = {string:type}
		LIMIT 1',
		['type' => 'category']
	);
	if ($request === false) {
		$render .= '<li>Could not check the existing article categories.</li>';
		return;
	}
	$hasCategory = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);
	if ($hasCategory) {
		return;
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
			'subtype' => 'string',
			'value7' => 'string',
			'value8' => 'string',
			'subtype2' => 'int',
			'value9' => 'string',
		],
		['General Articles', '0', '-1,0,2,3', 'category', '', -2, '',
			'sort=date|sortorder=desc|articlecount=5|layout=1|catlayout=1|showchild=0|leftpanel=1|rightpanel=1|toppanel=1|centerpanel=1|lowerpanel=1|bottompanel=1',
			'General', 0, ''],
		['id']
	);
	if ($smcFunc['db_affected_rows']() === 1) {
		$render .= '<li>Added the default General Articles category.</li>';
	}
	else {
		$render .= '<li>Could not create the default article category.</li>';
	}
}

function installDefaultSmfMenu(): bool
{
	global $smcFunc, $render;

	$destinations = [
		'menu?action=tportal;sa=download;dl=0' => 'Downloads',
		'menu?action=tportal;sa=addarticle_html' => 'Write HTML Article',
		'menu?action=tportal;sa=addarticle_bbc' => 'Write BBC Article',
		'menu:separator' => 'Separator',
		'menu?action=tpadmin' => 'TinyPortal admin menu',
		'menu?action=tpadmin;sa=articles' => 'Articles',
		'menu?action=tpadmin;sa=blocks' => 'Blocks',
		'menu?action=tpadmin;sa=menubox' => 'Menu manager',
	];
	$autoSettings = json_encode(['groups' => '', 'titles' => [], 'auto_title' => true]);


	// If the TinyPortal top-level button exists, preserve its custom configuration.
	$request = $smcFunc['db_query']('', '
		SELECT id, subtype, value1, value3, value9 FROM {db_prefix}tp_variables
		WHERE type = {string:type} AND subtype2 = 0
			AND (LOWER(value1) = {string:name} OR subtype = {string:protected_marker})
			AND value3 LIKE {string:menu}
			AND (value7 IS NULL OR value7 NOT LIKE {string:child})
		LIMIT 1',
		['type' => 'menubox', 'name' => 'tinyportal', 'protected_marker' => '-2147483648', 'menu' => 'menu%', 'child' => 'child:%']
	);
	if ($request === false) {
		$render .= '<li>Could not check the existing SMF menu items.</li>';
		return false;
	}
	$hasTinyPortalButton = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);
	if ($hasTinyPortalButton) {
		if ((string) $hasTinyPortalButton['subtype'] === '-2147483648') {
			upgradeDefaultMenuTitles($hasTinyPortalButton, $destinations);
		}
		return false;
	}

	if (!$smcFunc['db_transaction']('begin')) {
		$render .= '<li>Could not create the default TinyPortal menu.</li>';
		return false;
	}

	$columns = [
		'value1' => 'string',
		'value2' => 'string',
		'value3' => 'string',
		'type' => 'string',
		'value4' => 'string',
		'value5' => 'int',
		'subtype' => 'string',
		'value7' => 'string',
		'value8' => 'string',
		'subtype2' => 'int',
		'value9' => 'string',
	];

	try {
		$parentId = (int) $smcFunc['db_insert'](
			'INSERT', '{db_prefix}tp_variables', $columns,
			['TinyPortal', '0', 'menu#', 'menubox', '0', 0, '-2147483648', 'calendar', 'menu_tp.png', 0, $autoSettings],
			['id'], 1
		);
		if ($parentId <= 0) {
			throw new RuntimeException();
		}

		$children = [];
		foreach ($destinations as $destination => $title) {
			$children[] = [$title, '0', $destination, 'menubox', '0', 0, (string) (count($children) + 1),
				'child:item:' . $parentId, '', 0, $destination === 'menu:separator' ? '' : $autoSettings];
		}

		$smcFunc['db_insert']('INSERT', '{db_prefix}tp_variables', $columns, $children, ['id']);
		if ($smcFunc['db_affected_rows']() !== count($children) || !$smcFunc['db_transaction']('commit')) {
			throw new RuntimeException();
		}
	}
	catch (Throwable $error) {
		$smcFunc['db_transaction']('rollback');
		$render .= '<li>Could not create the default TinyPortal menu.</li>';
		return false;
	}

	return true;
}

// Recognise only the original protected button and its unchanged built-in actions.
function upgradeDefaultMenuTitles(array $parent, array $destinations)
{
	global $smcFunc, $render;

	unset($destinations['menu:separator']);
	$request = $smcFunc['db_query']('', '
		SELECT id, value1, value3, value9 FROM {db_prefix}tp_variables
		WHERE type = {string:type} AND subtype2 = 0 AND value7 = {string:parent}
			AND value4 = {string:marker}',
		['type' => 'menubox', 'parent' => 'child:item:' . $parent['id'], 'marker' => '0']
	);
	if ($request === false) {
		$render .= '<li>Could not check the default menu titles.</li>';
		return;
	}
	$items = [];
	if ($parent['value3'] === 'menu#' && $parent['value1'] === 'TinyPortal') {
		$items[] = $parent;
	}
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		if (isset($destinations[$row['value3']]) && $destinations[$row['value3']] === $row['value1']) {
			$items[] = $row;
		}
	}
	$smcFunc['db_free_result']($request);

	$changed = 0;
	foreach ($items as $item) {
		$raw = (string) $item['value9'];
		// Earlier versions stored either a list of group IDs or JSON with translations.
		if (preg_match('~^(?:-?[0-9]+(?:,-?[0-9]+)*)?$~D', $raw)) {
			$settings = ['groups' => $raw, 'titles' => []];
		}
		else {
			$settings = json_decode($raw, true);
			if (!is_string($settings['groups'] ?? null) || array_key_exists('auto_title', $settings) || !empty($settings['titles'])) {
				continue;
			}
		}
		$settings['auto_title'] = true;
		$encoded = json_encode($settings, JSON_UNESCAPED_UNICODE);
		if ($encoded === false || !$smcFunc['db_query']('', '
			UPDATE {db_prefix}tp_variables SET value9 = {string:settings}
			WHERE id = {int:id} AND type = {string:type} AND subtype2 = 0',
			['settings' => $encoded, 'id' => (int) $item['id'], 'type' => 'menubox']
		)) {
			$render .= '<li>Could not update a default menu title.</li>';
			continue;
		}
		$changed++;
	}
	if ($changed) {
		$render .= '<li>Enabled automatic translations for ' . $changed . ($changed === 1 ? ' default menu title' : ' default menu titles') . '.</li>';
	}
}

function renameInternalMenu()
{
	global $smcFunc, $render;

	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id, value1 FROM {db_prefix}tp_variables
		WHERE type = {string:type} AND value1 = {string:old_name}',
		['type' => 'menus', 'old_name' => 'Internal']
	);

	$updated = 0;
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		if ($row['value1'] !== 'Internal') {
			continue;
		}

		$updated += countInstallerChanges(
			'
			UPDATE {db_prefix}tp_variables
			SET value1 = {string:new_name}
			WHERE id = {int:id} AND type = {string:type} AND value1 = {string:old_name}',
			['new_name' => 'SMF Menu', 'id' => $row['id'], 'type' => 'menus', 'old_name' => 'Internal']
		);
	}

	$smcFunc['db_free_result']($request);
	if ($updated > 0) {
		$render .= '<li>Renamed the Internal menu to SMF Menu.</li>';
	}
}


function migrateInternalMenuItems()
{
	global $smcFunc, $render;

	// Released versions use the virtual menu ID 0 for Internal.
	$filter = '
		WHERE type = {string:type} AND subtype2 = 0
			AND (value3 IS NULL OR value3 NOT LIKE {string:menu_button})';
	$params = ['type' => 'menubox', 'menu_button' => 'menu%'];
	$request = $smcFunc['db_query']('', '
		SELECT id FROM {db_prefix}tp_variables' . $filter . '
		LIMIT 1', $params);
	if ($request === false) {
		$render .= '<li>Could not read the Internal menu items.</li>';
		return;
	}
	$hasLegacyItems = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);
	if (!$hasLegacyItems) {
		return;
	}

	if (!$smcFunc['db_transaction']('begin')) {
		$render .= '<li>Could not migrate the Internal menu items.</li>';
		return;
	}

	try {
		$menuId = (int) $smcFunc['db_insert'](
			'INSERT',
			'{db_prefix}tp_variables',
			['value1' => 'string', 'type' => 'string'],
			['Internal (legacy)', 'menus'],
			['id'],
			1
		);
		if ($menuId <= 0) {
			throw new \RuntimeException();
		}

		$result = $smcFunc['db_query']('', '
			UPDATE {db_prefix}tp_variables SET subtype2 = {int:menu_id}' . $filter,
			$params + ['menu_id' => $menuId]
		);
		if ($result === false) {
			throw new \RuntimeException();
		}
		$moved = (int) $smcFunc['db_affected_rows']();
		if ($moved === 0) {
			$smcFunc['db_transaction']('rollback');
			return;
		}

		// Existing menu blocks that use Internal must follow the migrated items.
		$result = $smcFunc['db_query']('', '
			UPDATE {db_prefix}tp_blocks SET body = {string:menu_id}
			WHERE type = {int:block_type}
				AND (body IS NULL OR body IN ({array_string:internal_values}))',
			['menu_id' => (string) $menuId, 'block_type' => 9, 'internal_values' => ['', '0']]
		);
		if ($result === false || !$smcFunc['db_transaction']('commit')) {
			throw new \RuntimeException();
		}
	}
	catch (\Throwable $error) {
		$smcFunc['db_transaction']('rollback');
		$render .= '<li>Could not migrate the Internal menu items.</li>';
		return;
	}

	$render .= '<li>Moved ' . $moved . ($moved === 1 ? ' menu item' : ' menu items') . ' to Internal (legacy).</li>';
}

function installImageDirectory($legacy)
{
	global $boarddir, $smcFunc, $render;

	$request = $smcFunc['db_query']('', '
		SELECT value FROM {db_prefix}tp_settings WHERE name = {string:name} LIMIT 1',
		['name' => 'image_upload_path']);
	$row = $smcFunc['db_fetch_assoc']($request);
	$smcFunc['db_free_result']($request);

	$default = $boarddir . '/tp-images';
	$directory = rtrim(($row['value'] ?? '') ?: $default, '/\\');
	$root = realpath($boarddir);
	$path = realpath($directory);
	if ($root === false || $path === false || !is_dir($path) || is_link($directory)
		|| strpos($path, $root . DIRECTORY_SEPARATOR) !== 0 || is_link($default)) {
		$render .= '<li>Could not install image files. Check the configured image directory.</li>';
		return;
	}

	// Migrate legacy icons before adding package defaults with the same names.
	if ($legacy) {
		$icons = $path . DIRECTORY_SEPARATOR . 'menuicons';
		if (is_link($icons) || (!is_dir($icons) && !@mkdir($icons, 0755) && !is_dir($icons))
			|| realpath($icons) !== $icons) {
			$render .= '<li>Could not prepare the menuicons folder.</li>';
		}
		else {
			migrateMenuIcons($icons);
		}
	}

	// SMF has already installed the default tree. Only supplement a custom directory.
	if ($path === realpath($default)) {
		return;
	}

	// Only the unpacked package distinguishes shipped files from old forum uploads.
	$source = __DIR__ . DIRECTORY_SEPARATOR . 'tp-images';
	$package = realpath($source);
	if ($package === false || !is_dir($package) || is_link($source) || $package === realpath($default)
		|| strpos($path . DIRECTORY_SEPARATOR, $package . DIRECTORY_SEPARATOR) === 0) {
		$render .= '<li>Could not identify a separate tp-images package folder. Use the SMF package manager to add missing files to the configured image directory.</li>';
		return;
	}

	installImageDirectoryContents($package, $path);
}

function installImageDirectoryContents($source, $target, $relative = '')
{
	global $render;

	$entries = @scandir($source, SCANDIR_SORT_NONE);
	if ($entries === false) {
		$render .= '<li>Could not read the packaged image folder ' . htmlspecialchars($relative, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.</li>';
		return;
	}

	foreach ($entries as $name) {
		if ($name === '.' || $name === '..') {
			continue;
		}

		$from = $source . DIRECTORY_SEPARATOR . $name;
		$to = $target . DIRECTORY_SEPARATOR . $name;
		$file = $relative . $name;
		if (!is_link($from) && !is_link($to) && realpath($from) === $from) {
			if (is_dir($from)) {
				if ((is_dir($to) || @mkdir($to, 0755) || is_dir($to)) && realpath($to) === $to) {
					installImageDirectoryContents($from, $to, $file . '/');
					continue;
				}
			}
			elseif (is_file($from) && installMissingImageFile($from, $to)) {
				continue;
			}
		}

		$render .= '<li>Could not install image directory entry ' . htmlspecialchars($file, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.</li>';
	}
}

function installMissingImageFile($source, $target)
{
	if (file_exists($target)) {
		return is_file($target);
	}

	// Exclusive creation also protects files added after the existence check.
	$input = @fopen($source, 'rb');
	if ($input === false) {
		return false;
	}
	$output = @fopen($target, 'xb');
	if ($output === false) {
		fclose($input);
		return false;
	}
	$written = @stream_copy_to_stream($input, $output);
	fclose($input);
	if (!@fclose($output) || $written === false || $written !== @filesize($source)) {
		@unlink($target);
		return false;
	}
	return true;
}

function migrateMenuIcons($destination)
{
	global $boarddir, $render;

	$source = $boarddir . '/Themes/default/images/tinyportal';
	if (!is_dir($source)) {
		return;
	}

	copyReferencedMenuIcons($source, $destination);

	$files = @scandir($source, SCANDIR_SORT_NONE);
	if ($files === false) {
		clearstatcache(true, $source);
		if (is_dir($source)) {
			$render .= '<li>Could not read the old menu icon directory.</li>';
		}
		return;
	}

	$moved = 0;
	foreach ($files as $filename) {
		if (!preg_match('~^menu_[^"<>?#%\x00-\x1f]+\.(?:png|gif|jpe?g|webp|svg|ico|avif|bmp)$~iD', $filename)) {
			continue;
		}

		$oldFile = $source . '/' . $filename;
		if (is_link($oldFile) || !is_file($oldFile)) {
			continue;
		}

		if (is_link($destination . '/' . $filename) || file_exists($destination . '/' . $filename)) {
			continue;
		}

		if (!@rename($oldFile, $destination . '/' . $filename)) {
			$render .= '<li>Could not move the menu icon ' . htmlspecialchars($filename, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.</li>';
			continue;
		}

		$moved++;
	}

	if ($moved > 0) {
		$render .= '<li>Moved ' . $moved . ($moved === 1 ? ' menu icon' : ' menu icons') . ' to the configured menuicons folder.</li>';
	}
}

function copyReferencedMenuIcons($source, $destination)
{
	global $smcFunc, $render;

	$request = $smcFunc['db_query']('', '
		SELECT DISTINCT value8 FROM {db_prefix}tp_variables
		WHERE type = {string:type} AND value8 <> {string:empty}',
		['type' => 'menubox', 'empty' => '']
	);

	$files = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$filename = installerMenuIconFilename($row['value8']);
		if ($filename !== '' && stripos($filename, 'menu_') !== 0) {
			$files[$filename] = true;
		}
	}
	$smcFunc['db_free_result']($request);

	$copied = 0;
	foreach (array_keys($files) as $filename) {
		$oldFile = $source . '/' . $filename;
		if (is_link($oldFile) || !is_file($oldFile)) {
			continue;
		}

		$newFile = $destination . '/' . $filename;
		if (is_link($newFile) || file_exists($newFile)) {
			continue;
		}
		if (!@copy($oldFile, $newFile)) {
			$render .= '<li>Could not copy the referenced menu icon ' . htmlspecialchars($filename, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '.</li>';
			continue;
		}

		$copied++;
	}

	if ($copied > 0) {
		$render .= '<li>Copied ' . $copied . ($copied === 1 ? ' referenced menu icon' : ' referenced menu icons') . ' to the configured menuicons folder.</li>';
	}
}

function installerMenuIconFilename($value)
{
	$path = str_replace('\\', '/', trim($value));
	if (preg_match('~^(?:https?:)?//~i', $path)) {
		$urlPath = parse_url($path, PHP_URL_PATH);
		$path = is_string($urlPath) ? str_replace('\\', '/', rawurldecode($urlPath)) : '';
	}

	$filename = basename($path);
	return preg_match('~^[^"<>:?#%\x00-\x1f]+\.(?:png|gif|jpe?g|webp|svg|ico|avif|bmp)$~iD', $filename) ? $filename : '';
}

function updateMenuIconNames()
{
	global $smcFunc, $render;

	$request = $smcFunc['db_query'](
		'',
		'
		SELECT id, value8 FROM {db_prefix}tp_variables
		WHERE type = {string:type} AND value8 <> {string:empty}',
		['type' => 'menubox', 'empty' => '']
	);

	$updated = 0;
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$filename = installerMenuIconFilename($row['value8']);

		if ($filename === $row['value8']) {
			continue;
		}

		$updated += countInstallerChanges(
			'
			UPDATE {db_prefix}tp_variables SET value8 = {string:filename}
			WHERE id = {int:id} AND type = {string:type} AND value8 = {string:original}',
			['filename' => $filename, 'id' => $row['id'], 'type' => 'menubox', 'original' => $row['value8']]
		);
	}

	$smcFunc['db_free_result']($request);
	if ($updated > 0) {
		$render .= '<li>Updated the stored menu icon filename for ' . $updated . ($updated === 1 ? ' menu item' : ' menu items') . '.</li>';
	}
}


function updateShoutbox()
{
	global $smcFunc, $render, $db_type;

	$columnsBefore = $smcFunc['db_list_columns']('{db_prefix}tp_shoutbox', true);

	$smcFunc['db_change_column']('{db_prefix}tp_shoutbox', 'value1', ['name' => 'content', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')]);
	$smcFunc['db_change_column']('{db_prefix}tp_shoutbox', 'value2', ['name' => 'time', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')]);
	$smcFunc['db_change_column']('{db_prefix}tp_shoutbox', 'value3', ['name' => 'member_link', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')]);
	$smcFunc['db_change_column']('{db_prefix}tp_shoutbox', 'value4', ['name' => 'member_ip', 'type' => 'text', 'default' => ($db_type == 'mysql' ? null : '')]);
	$smcFunc['db_change_column']('{db_prefix}tp_shoutbox', 'value5', ['name' => 'member_id', 'type' => 'int', 'size' => 11, 'default' => '-2']);
	$smcFunc['db_add_column']('{db_prefix}tp_shoutbox', ['name' => 'shoutbox_id', 'type' => 'int', 'size' => 3, 'default' => '1']);
	$smcFunc['db_remove_column']('{db_prefix}tp_shoutbox', 'value6');
	$smcFunc['db_remove_column']('{db_prefix}tp_shoutbox', 'value7');
	$smcFunc['db_remove_column']('{db_prefix}tp_shoutbox', 'value8');
	$smcFunc['db_remove_column']('{db_prefix}tp_shoutbox', 'sticky');
	$smcFunc['db_remove_column']('{db_prefix}tp_shoutbox', 'sticky_layout');
	$smcFunc['db_remove_column']('{db_prefix}tp_shoutbox', 'sitcky');
	$smcFunc['db_remove_column']('{db_prefix}tp_shoutbox', 'sitcky_layout');

	if ($columnsBefore != $smcFunc['db_list_columns']('{db_prefix}tp_shoutbox', true)) {
		$render .= '<li>Updated column names in the shoutbox table.</li>';
	}
}

function addDefaults()
{
	global $smcFunc, $render, $boardurl;

	// remove the module server
	$result = $smcFunc['db_query'](
		'',
		'
		DELETE FROM {db_prefix}package_servers
		WHERE name = {string:name}',
		[
			'name' => 'TinyPortal',
		]
	);

	// check for blocks in table, if none insert default.
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT * FROM {db_prefix}tp_blocks LIMIT 1'
	);

	if ($request === false) {
		$render .= '<li>Could not check existing blocks.</li>';
	}
	elseif ($smcFunc['db_num_rows']($request) < 1) {
		$blocks = [
			'search' => [
				'type' => 4,
				'frame' => 'theme',
				'title' => 'Search',
				'body' => '',
				'bar' => 1,
				'pos' => 0,
				'off' => 0,
				'visible' => '',
				'lang' => '',
				'access' => '-1,0,1,2,3',
				'display' => 'allpages',
				'settings' => json_encode(['panelstyle' => 99]),
			],
			'user' => [
				'type' => 1,
				'frame' => 'theme',
				'title' => 'User',
				'body' => '',
				'bar' => 1,
				'pos' => 1,
				'off' => 0,
				'visible' => '',
				'lang' => '',
				'access' => '-1,0,1,2,3',
				'display' => 'allpages',
				'settings' => json_encode(['panelstyle' => 99]),
			],
			'shout' => [
				'type' => 8,
				'frame' => 'theme',
				'title' => 'Shoutbox',
				'body' => '',
				'bar' => 1,
				'pos' => 2,
				'off' => 0,
				'visible' => '',
				'lang' => '',
				'access' => '-1,0,1,2,3',
				'display' => 'allpages',
				'settings' => json_encode(['panelstyle' => 99, 'shoutbox_id' => 1, 'shoutbox_layout' => 0, 'shoutbox_height' => 250, 'shoutbox_avatar' => 1, 'shoutbox_barposition' => 1, 'shoutbox_direction' => 0]),
			],
			'recent' => [
				'type' => 12,
				'frame' => 'theme',
				'title' => 'Recent',
				'body' => '10',
				'bar' => 2,
				'pos' => 0,
				'off' => 0,
				'visible' => '',
				'lang' => '',
				'access' => '-1,0,1,2,3',
				'display' => 'allpages',
				'settings' => json_encode(['panelstyle' => 99, 'useavatar' => 1, 'boards' => '', 'include' => 0, 'length' => 25]),
			],
			'stats' => [
				'type' => 3,
				'frame' => 'theme',
				'title' => 'Stats',
				'body' => '10',
				'bar' => 2,
				'pos' => 1,
				'off' => 0,
				'visible' => '',
				'lang' => '',
				'access' => '-1,0,1,2,3',
				'display' => 'allpages',
				'settings' => json_encode(['panelstyle' => 99]),
			],
			'online' => [
				'type' => 6,
				'frame' => 'theme',
				'title' => 'Online',
				'body' => '',
				'bar' => 3,
				'pos' => 0,
				'off' => 0,
				'visible' => '0',
				'lang' => '',
				'access' => '-1,0,1,2,3',
				'display' => 'allpages',
				'settings' => json_encode(['panelstyle' => 99, 'useavatar' => 0]),
			],
		];

		$smcFunc['db_insert'](
			'INSERT',
			'{db_prefix}tp_blocks',
			[
				'type' => 'int',
				'frame' => 'string',
				'title' => 'string',
				'body' => 'string',
				'bar' => 'int',
				'pos' => 'int',
				'off' => 'int',
				'visible' => 'string',
				'lang' => 'string',
				'access' => 'string',
				'display' => 'string',
				'settings' => 'string',
			],
			$blocks,
			['id']
		);
		$render .= $smcFunc['db_affected_rows']() === count($blocks)
			? '<li>Added sample blocks.</li>'
			: '<li>Could not add sample blocks.</li>';
	}
	if ($request !== false) {
		$smcFunc['db_free_result']($request);
	}

	// check for categories in downloads table, if none insert default.
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT * FROM {db_prefix}tp_dlmanager LIMIT 1'
	);
	if ($request === false) {
		$render .= '<li>Could not check existing download categories.</li>';
	}
	elseif ($smcFunc['db_num_rows']($request) < 1) {
		$smcFunc['db_insert'](
			'INSERT',
			'{db_prefix}tp_dlmanager',
			['name' => 'string', 'icon' => 'string', 'access' => 'string', 'type' => 'string'],
			['General', 'folder.png', '-1,0,1', 'dlcat'],
			['id']
		);
		$render .= $smcFunc['db_affected_rows']() === 1
			? '<li>Added the sample download category.</li>'
			: '<li>Could not add the sample download category.</li>';
	}
	if ($request !== false) {
		$smcFunc['db_free_result']($request);
	}
}

function checkTextColumnNull($table)
{
	global $smcFunc, $db_type;

	if ($db_type != 'mysql') {
		return;
	}

	$request = $smcFunc['db_query']('', 'SHOW FULL COLUMNS FROM {db_prefix}{raw:table}', ['table' => $table]);
	if ($request === false) {
		return;
	}
	$columns = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		// Only change the columns that need it.
		if ($row['Null'] === 'NO' && in_array(strtolower($row['Type']), ['tinytext', 'text', 'mediumtext', 'longtext'], true)) {
			$columns[] = $row;
		}
	}
	$smcFunc['db_free_result']($request);

	foreach ($columns as $column) {
		$collation = (string) $column['Collation'];
		if (!preg_match('~^([a-z0-9]+)_[a-z0-9_]+$~D', $collation, $match)) {
			continue;
		}

		// Preserve the character set and collation instead of inheriting the table default.
		$smcFunc['db_query']('', 'ALTER TABLE {db_prefix}{raw:table} CHANGE {raw:name} {raw:name} {raw:type} CHARACTER SET {raw:charset} COLLATE {raw:collation} DEFAULT NULL',
			['table' => $table, 'name' => '`' . str_replace('`', '``', $column['Field']) . '`', 'type' => strtolower($column['Type']), 'charset' => $match[1], 'collation' => $collation]
		);
	}
}
