<?php
/**
 * @package TinyPortal
 * @version 3.1.0
 * @author @rjen - https://www.tinyportal.net
 * @license MPL 2.0
 */

if (!defined('SMF')) {
	die('Hacking attempt...');
}

function tp_load_publication_editor()
{
	global $context, $settings;

	if (loadLanguage('TPortalAdmin') == false) {
		loadLanguage('TPortalAdmin', 'english');
	}
	loadTemplate('TPPublication');
	$context['html_headers'] .= '<script defer src="' . $settings['default_theme_url'] . '/scripts/tinyportal/TPBlockSchedule.js?' . TPVERSION . '-publication-choices"></script>';
}
