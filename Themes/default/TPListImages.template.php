<?php
/**
 * @package TinyPortal
 * @version 3.1.0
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
 
function template_tp_image_manager()
{
	global $context, $scripturl, $settings, $txt;

	$manager = $context['TPortal']['image_manager'];
	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	};
	$url = $escape($manager['url']);
	$pageUrl = $escape($manager['page_url']);
	$filterLabels = [
		'filename' => 'tp-filename',
		'size' => 'tp-image-manager-size',
		'date' => $manager['creation_date'] ? 'tp-created' : 'tp-image-manager-modified',
	];
	$session = '<input type="hidden" name="' . $escape($context['session_var']) . '" value="' . $escape($context['session_id']) . '">';
	$tabs = [];
	foreach ($manager['types'] as $kind => [$label]) {
		$tabs[$kind] = [
			'text' => $label, 'lang' => true, 'active' => $kind === $manager['kind'],
			'url' => $scripturl . '?action=tpadmin;sa=listimage;kind=' . $kind,
		];
	}

	echo '
	<div id="tp-image-manager">
		<div class="cat_bar"><h3 class="catbg">', $txt['tp-image-manager'], '</h3></div>
		<div class="tp-image-manager-tabs tp-responsive-strip-desktop">';
	template_button_strip($tabs, 'left');
	echo '</div>
		<details class="tp-responsive-strip-mobile tp-image-manager-category-menu">
			<summary>', $escape($txt[$tabs[$manager['kind']]['text']]), '</summary>
			<ul>';
	foreach ($tabs as $tab) {
		echo '<li><a href="', $escape($tab['url']), '"', $tab['active'] ? ' aria-current="page"' : '', '>', $escape($txt[$tab['text']]), '</a></li>';
	}
	echo '</ul></details>';
	if (!empty($manager['error'])) {
		echo '<div class="errorbox" role="alert">', $escape($manager['error']), '</div>';
	}
	if (!empty($manager['confirmation'])) {
		$confirmation = $manager['confirmation'];
		echo '
		<div class="noticebox">
			<p>', $escape(sprintf($txt['tp-image-manager-in-use'], $confirmation['name'])), '</p>
			<form class="tp-image-manager-controls" action="', $pageUrl, '" method="post">
				', $session, '
				<input type="hidden" name="image_name" value="', $escape($confirmation['name']), '">
				<input type="hidden" name="image_stem" value="', $escape($confirmation['stem']), '">
				<input type="hidden" name="image_confirm" value="', $escape($confirmation['token']), '">
				<button class="button floatnone" type="submit" name="image_action" value="', $escape($confirmation['action']), '">', $txt[$confirmation['action'] === 'rename' ? 'tp-image-manager-confirm-rename' : 'tp-image-manager-confirm-delete'], '</button>
				<a class="button floatnone" href="', $pageUrl, '">', $txt['tp-cancel'], '</a>
			</form>
		</div>';
	}
	echo '
		<p class="tp-image-manager-directory"><strong>', $txt['tp-image-manager-directory'], '</strong> <span class="tp_wrapanywhere">', $escape($manager['directory']), '</span></p>
		<div class="windowbg noup tp-image-manager-toolbar">
			<div class="tp-image-manager-toolbar-row">
			<form class="tp-image-manager-controls" action="', $url, '" method="post" enctype="multipart/form-data">
				', $session, '
				<label for="tp-image-manager-upload">', $txt['tp-image-manager-upload'], '</label>
				<input id="tp-image-manager-upload" name="image" type="file" accept="image/png,image/jpeg,image/gif" aria-describedby="tp-image-manager-upload-help" required>
				<button type="submit" class="button floatnone" name="image_action" value="upload">', $txt['tp-upload'], '</button>
			</form>
			<div id="tp-image-manager-upload-help" class="smalltext tp-image-manager-hint">', sprintf($txt['tp-image-manager-upload-help'], $manager['max_kb']),
				$manager['kind'] === 'menu' ? ' ' . $txt['tp-image-manager-menu-size'] : '', '</div>
			</div>';

	echo '
			<div class="tp-image-manager-toolbar-row">
		<form class="tp-image-manager-controls" action="', $escape($scripturl), '" method="get">
			<input type="hidden" name="action" value="tpadmin">
			<input type="hidden" name="sa" value="listimage">
			<input type="hidden" name="kind" value="', $escape($manager['kind']), '">
			<input type="hidden" name="image_sort" value="', $escape($manager['sort']), '">
			<input type="hidden" name="image_dir" value="', $escape($manager['direction']), '">
			<label for="tp-image-manager-filter">', $txt['tp-image-manager-filter-by'], '</label>
			<select id="tp-image-manager-filter" name="image_filter">';
	foreach ($filterLabels as $key => $label) {
		echo '<option value="', $key, '"', $manager['filter'] === $key ? ' selected' : '', '>', $txt[$label], '</option>';
	}
	echo '
			</select>
			<input type="text" name="image_query" value="', $escape($manager['query']), '" maxlength="255" aria-label="', $escape($txt['tp-image-manager-filter-value']), '" aria-describedby="tp-image-manager-filter-help">';
	if ($manager['kind'] === 'quicklist') {
		echo '
			<span class="tp-image-manager-member-filter">
				<label for="tp-image-manager-member">', $txt['tp-member'], '</label>
			<select id="tp-image-manager-member" name="image_member">
				<option value="">', $txt['tp-image-manager-all-members'], '</option>';
		foreach ($manager['members'] as $member => $name) {
			echo '<option value="', (int) $member, '"', (int) $member === $manager['member'] ? ' selected' : '', '>', $escape($name), '</option>';
		}
		echo '</select></span>';
	}
	echo '
			<button class="button floatnone" type="submit">', $txt['tp-filter'], '</button>';
	if ($manager['query'] !== '' || $manager['member'] > 0) {
		echo '<a class="button floatnone" href="', $escape($scripturl . '?action=tpadmin;sa=listimage;kind=' . $manager['kind']
			. ';image_sort=' . $manager['sort'] . ';image_dir=' . $manager['direction']), '">', $txt['tp-image-manager-reset-filter'], '</a>';
	}
	echo '
		</form>
		<p id="tp-image-manager-filter-help" class="smalltext tp-image-manager-hint">', $txt['tp-image-manager-filter-help'], '</p>
			</div>
		</div>';

	if (!$manager['usage_available']) {
		echo '<p class="noticebox">', $txt['tp-image-manager-usage-unavailable'], '</p>';
	}
	if ($manager['usage']) {
		echo '
		<div id="tp-image-usage" class="windowbg noup">
			<h4>', sprintf($txt['tp-image-manager-usage-heading'], $escape($manager['usage']['file'])), '</h4>';
		if ($manager['usage']['objects']) {
			$types = [
				'article' => 'tp-article',
				'block' => 'tp-block',
				'comment' => 'tp-image-manager-usage-comment',
				'download' => 'tp-download',
				'category' => 'tp-article-category',
				'menu' => 'tp-image-manager-usage-menu',
				'setting' => 'tp-image-manager-usage-setting',
				'shout' => 'tp-image-manager-usage-shout',
			];
			echo '<ul class="normallist">';
			foreach ($manager['usage']['objects'] as $object) {
				echo '<li><a href="', $escape($object['url']), '">',
					$txt[$types[$object['type']]], ' #', $object['id'],
					$object['title'] !== '' ? ' · ' . $escape($object['title']) : '', '</a></li>';
			}
			echo '</ul>';
		}
		else {
			echo '<p>', $txt['tp-image-manager-usage-no-access'], '</p>';
		}
		echo '</div>';
	}

	if (!$manager['files']) {
		echo '<p class="information">', $txt[$manager['query'] !== '' || $manager['member'] > 0 ? 'tp-image-manager-no-matches' : 'tp-image-manager-empty'], '</p></div>';
		return;
	}
	echo '
		<div class="flow_auto">
		<table class="table_grid tp-image-manager-list">
			<thead>
				<tr class="title_bar">
					<th scope="col" class="tp-image-manager-thumbnail">', $txt['tp-image-manager-preview'], '</th>';
	foreach ($filterLabels as $key => $label) {
		$active = $manager['sort'] === $key;
		$ascending = $manager['direction'] === 'asc';
		echo '
					<th scope="col" class="tp-image-manager-column-', $key, '"', $active ? ' aria-sort="' . ($ascending ? 'ascending' : 'descending') . '"' : '', '>
						<a href="', $escape($manager['sort_urls'][$key]), '">', $txt[$label],
							tp_template_sort_indicator($active, $ascending), '</a>
					</th>';
	}
	echo '
					<th scope="col" class="tp-image-manager-actions">', $txt['tp-actions'], '</th>
				</tr>
			</thead>
			<tbody>';
	foreach ($manager['files'] as $file) {
		$renaming = !$file['protected'] && $file['usage_url'] === '' && $manager['rename'] === $file['name'];
		$sizeBytes = comma_format($file['size'], 0) . $txt['tp-bytes'];
		$size = $file['size'] > 100 ? comma_format($file['size'] / 1024, 2) . $txt['tp-kb'] : $sizeBytes;
		echo '
				<tr class="windowbg">
					<td class="tp-image-manager-thumbnail"><a href="', $escape($file['preview'] . ';full=1'), '" data-tp-image-preview="', $escape($file['display_name']), '"
						target="_blank" rel="noopener" aria-label="', $escape(sprintf($txt['tp-image-manager-open-preview'], $file['display_name'])), '">
						<img class="tp-image-manager-preview" src="', $escape($file['preview']), '" width="36" height="36" loading="lazy" alt="">
					</a></td>
					<td class="tp-image-manager-filename">';
		if ($renaming) {
			echo '<input type="text" name="image_stem" form="tp-image-manager-rename-form" value="', $escape($file['stem']), '"
				maxlength="120" size="24" aria-label="', $escape(sprintf($txt['tp-image-manager-new-name'], $file['display_name'])), '" required autofocus>';
		}
		else {
			echo $escape($file['display_name']);
		}
		echo '</td>
					<td class="tp-image-manager-column-size" title="', $escape($sizeBytes), '">', $escape($size), '</td>
					<td class="tp-image-manager-column-date">', $file['date'] !== false ? timeformat($file['date']) : '–', '</td>
					<td class="tp-image-manager-actions">';
		if ($file['protected'] || $file['usage_url'] !== '') {
			$lockIcon = $escape($settings['tp_images_url'] . '/TPlock1.png');
			if ($file['protected']) {
				$label = $escape($txt['tp-image-manager-protected']);
				echo '<button type="button" class="button floatnone tp-admin-icon-button" disabled title="', $label, '"><img src="', $lockIcon, '" alt="', $label, '"></button>';
			}
			else {
				$label = $escape($txt['tp-image-manager-used']);
				echo '<a class="button floatnone tp-admin-icon-button" href="', $escape($file['usage_url']), '" title="', $label, '"><img src="', $escape($settings['tp_images_url'] . '/TPimage_link.png'), '" alt="', $label, '"></a>';
			}
			echo '</td></tr>';
			continue;
		}
		echo '
						<form class="tp-icon-buttons"', $renaming ? ' id="tp-image-manager-rename-form"' : '', ' action="', $pageUrl, '" method="post">
							', $session, '
							<input type="hidden" name="image_name" value="', $escape($file['name']), '">';
		if ($renaming) {
			echo '
							<button type="submit" class="button floatnone" name="image_action" value="rename">', $txt['save'], '</button>
							<a class="button floatnone" href="', $pageUrl, '">', $txt['tp-cancel'], '</a>';
		}
		else {
			echo '
							<a class="button floatnone tp-admin-icon-button" href="', $escape($manager['page_url'] . ';rename=' . rawurlencode($file['name'])), '"
								aria-label="', $escape($txt['tp-image-manager-rename']), '" title="', $escape($txt['tp-image-manager-rename']), '"><img src="', $escape($settings['tp_images_url'] . '/TPconfig_sm.png'), '" alt=""></a>
							<button type="submit" class="button floatnone tp-admin-icon-button" name="image_action" value="delete"
								aria-label="', $escape($txt['tp-delete']), '" title="', $escape($txt['tp-delete']), '"><img src="', $escape($settings['tp_images_url'] . '/TPdelete2.png'), '" alt=""></button>';
		}
		echo '
						</form>
					</td>
				</tr>';
	}
	echo '
			</tbody>
		</table>
		</div>';
	if ($manager['pagination'] !== '') {
		echo '<div class="pagelinks">', $manager['pagination'], '</div>';
	}
	echo '
		<dialog id="tp-image-manager-preview-dialog" aria-labelledby="tp-image-manager-preview-title">
			<div class="tp-image-manager-controls">
				<strong id="tp-image-manager-preview-title" class="tp_wrapanywhere"></strong>
				<form method="dialog"><button class="button floatnone" type="submit">', $txt['tp-image-manager-close-preview'], '</button></form>
			</div>
			<img class="tp-image-manager-full-image" alt="">
		</dialog>
	</div>';
}
