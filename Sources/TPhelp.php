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
if (!defined('SMF')) {
	die('Hacking attempt...');
}

// TinyPortal module entrance
function TPCredits()
{
	global $context;

	tp_hidebars();
	$context['TPortal']['not_forum'] = false;
	tp_load_credits_template();
}

function tp_load_credits_template()
{
	global $context;

	if (loadLanguage('TPhelp') == false) {
		loadLanguage('TPhelp', 'english');
	}

	loadTemplate('TPhelp');
	$context['sub_template'] = 'tpcredits';
}
