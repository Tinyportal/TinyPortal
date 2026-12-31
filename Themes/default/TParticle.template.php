<?php
/**
 * @package TinyPortal
 * @version 3.2.0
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

// ** Sections **
// Submit Article
// My Articles

// Submit Article
function template_submitarticle()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language, $smcFunc;

	if (!empty($context['TPortal']['editarticle'])) {
		$mg = $context['TPortal']['editarticle'];
	}
	else {
		// Set some defaults
		$mg = ['off' => 1, 'id' => '', 'body' => '', 'subject' => '', 'shortname' => '', 'useintro' => 0, 'date' => time(), 'intro' => ''];
	}

	if (!isset($context['TPortal']['category_name'])) {
		$context['TPortal']['category_name'] = $txt['tp-uncategorised'];
	}

	$articleSubaction = $context['TPortal']['subaction'] ?? '';
	$useEditSections = $articleSubaction === 'editarticle' || strpos($articleSubaction, 'addarticle_') === 0;

	$openSections = $context['TPortal']['article_open_sections'] ?? [];
	$action = 'tportal;sa=savearticle';
	if (allowedTo('admin_forum') || allowedTo('tp_articles')) {
		$action = 'tpadmin';
	}
	elseif (isset($mg['id'])) {
		$action .= ';article=' . $mg['id'];
	}

	if (empty($mg['articletype']) && !empty($context['TPortal']['articletype'])) {
		$article_type = $context['TPortal']['articletype'];
	}
	elseif (!empty($mg['articletype'])) {
		$article_type = $mg['articletype'];
	}
	else {
		$article_type = 'html'; // Default to HTML
	}

	echo '
	<form accept-charset="', $context['character_set'], '" name="TPadmin3" action="' . $scripturl . '?action=' . $action . '" enctype="multipart/form-data" method="post" onsubmit="submitonce(this);">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />';

	if (allowedTo('admin_forum') || allowedTo('tp_articles')) {
		echo '<input type="hidden" name="article" value="' . $mg['id'] . '">';
		echo '<input type="hidden" name="tpadmin_form" value="editarticle">';
		if ($useEditSections) {
			echo '<input type="hidden" name="tp_article_open_sections" value="">';
		}
	}

	echo'
		<div class="cat_bar"><h3 class="catbg"><img class="tp_article_on" src="' . $settings['tp_images_url'] . '/TP' , $mg['off'] == '1' ? 'red' : 'green' , '.png" alt=""  />' , $mg['id'] == '' ? sprintf($txt['tp-addarticle-in-category'], htmlspecialchars($context['TPortal']['category_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)) : $txt['tp-editarticle'] . ' ' . $mg['subject_html'] , '' , empty($mg['id']) ? '' : '&nbsp;-&nbsp;<a href="' . $scripturl . '?page=' . TPArticle::articleParameter($mg) . '">[' . $txt['tp-viewarticle'] . ']</a>';
	echo '</h3></div>
		<div id="edit-add-single-article">
		<div class="windowbg noup">
			<dl class="tp_title settings">
				<dt>
					<label class="tp-strong" for="tp_article_subject">' , $txt['tp-title'] , '</label>
				</dt>
				<dd>
					<input type="text" id="tp_article_subject" name="tp_article_subject" value="' . ($mg['subject_input'] ?? '') . '" required>
				</dd>
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-shortname_articledesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label class="tp-strong" for="tp_article_shortname">' . $txt['tp-shortname'] . '</label>
				</dt>
				<dd>
					<input type="text" id="tp_article_shortname" name="tp_article_shortname" value="' . htmlspecialchars(htmlspecialchars_decode((string) ($mg['shortname'] ?? ''), ENT_QUOTES), ENT_QUOTES | ENT_SUBSTITUTE) . '" size=20 >
				</dd>
			</dl>';
	$codeReadOnly = !empty($context['TPortal']['article_code_read_only']);
	$isExternalArticle = $article_type === 'import';
	$showArticleType = !empty($mg['id']) && (allowedTo('admin_forum') || allowedTo('tp_articles'));
	if ($showArticleType) {
		echo '
				<dl class="tp_title settings">
					<dt>
						', $txt['tp-switchmode'], '
					</dt>
					<dd>';
			if ($codeReadOnly) {
				echo $txt['tp-gophp'];
			}
			else {
				echo '
						<input type="radio" id="gohtml" name="tp_article_type" value="html"' , $article_type == 'html' ? ' checked="checked"' : '' ,'><label for="gohtml"> ' . $txt['tp-gohtml'] . '</label><br>
						<input type="radio" id="gobbc" name="tp_article_type" value="bbc"' , $article_type == 'bbc' ? ' checked="checked"' : '' ,'><label for="gobbc"> ' . $txt['tp-gobbc'] . '</label><br>';
				if (allowedTo('admin_forum')) {
					echo '
						<input type="radio" id="gophp" name="tp_article_type" value="php"' , $article_type == 'php' ? ' checked="checked"' : '' ,'><label for="gophp"> ' . $txt['tp-gophp'] . '</label><br>
						<input type="radio" id="goimport" name="tp_article_type" value="import"' , $article_type == 'import' ? ' checked="checked"' : '' ,'><label for="goimport"> ' . $txt['tp-goimport'] . '</label>';
				}
			}
			echo '
					</dd>';
		echo '</dl>';
	}
	elseif (!$codeReadOnly) {
		echo '<input type="hidden" name="tp_article_type" value="', $article_type, '">';
	}

	if (allowedTo('admin_forum') && !$codeReadOnly && ($isExternalArticle || $showArticleType)) {
		echo '
			<dl id="tp_article_external" class="tp_title settings"', $isExternalArticle ? '' : ' hidden', '>
				<dt><label for="tp_article_fileimport">', $txt['tp-importarticle'], '</label></dt>
				<dd>
					<input type="text" id="tp_article_fileimport" name="tp_article_fileimport" value="',
						htmlspecialchars($mg['fileimport'] ?? '', ENT_QUOTES, 'UTF-8'), '" size="50"', $isExternalArticle ? ' required' : ' disabled', '>
					<div class="smalltext">', $txt['tp_article_import_hint'], '</div>
				</dd>
			</dl>';
	}

	echo '
			<fieldset id="tp_article_content"', $isExternalArticle ? ' hidden disabled' : '', '>';

	$editorTypes = [$article_type];
	if ($showArticleType && !$codeReadOnly) {
		$editorTypes = allowedTo('admin_forum') ? ['html', 'bbc', 'php'] : ['html', 'bbc'];
	}
	$multipleEditors = count($editorTypes) > 1;

	foreach ($editorTypes as $editorType) {
		template_tp_article_editor($editorType, 'body', $article_type, $mg, $codeReadOnly, $multipleEditors);
	}

	echo '
			<dl class="tp_title settings">
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-useintrodesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_article_useintro">', $txt['tp-tparticle-useintro'], '</label>
					</dt>
					<dd>
						<input type="checkbox" name="tp_article_useintro" id="tp_article_useintro" value="1"', $mg['useintro'] == '1' ? ' checked' : '', '>
					</dd>
				</dl>
					';
	echo '<div id="tp_article_show_intro"', empty($mg['useintro']) ? ' hidden' : '', '>';
	foreach ($editorTypes as $editorType) {
		template_tp_article_editor($editorType, 'intro', $article_type, $mg, $codeReadOnly, $multipleEditors);
	}
	echo '</div>';
	echo '</fieldset>';

	if (allowedTo('admin_forum') || allowedTo('tp_articles')) {
		echo '<hr>';
		if ($useEditSections) {
			echo '
				<details class="tp_article_section" data-tp-section="article-edit:management" data-tp-article-section="management"', in_array('management', $openSections, true) ? ' open' : '', '>
					<summary>', $txt['tp-article-management'], '</summary>';
		}

		echo '
				<dl class="tp_title settings">
					<dt>
						<label for="tp_article_author_search">', $txt['tp-author'], '</label>
					</dt>
					<dd>
						<input type="hidden" id="tp_article_authorid" name="tp_article_authorid" value="', (int) $mg['author_id'], '">
						<input type="text" id="tp_article_author_search" value="',
							htmlspecialchars($mg['real_name'] ?? $context['user']['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false),
							'" placeholder="', htmlspecialchars($txt['tp-assignnewauthor'], ENT_QUOTES, 'UTF-8'),
							'" data-selection-message="', htmlspecialchars($txt['tp-article-author-invalid'], ENT_QUOTES, 'UTF-8'),
							'" autocomplete="off">
					</dd>
					<dt>
						<label for="tp_article_created_at">', $txt['tp-created'], '</label>
					</dt>
					<dd>
						<input type="datetime-local" id="tp_article_created_at" name="tp_article_created_at" value="', date('Y-m-d\TH:i', $mg['date']), '" required>
					</dd>';

		if (!empty($context['TPortal']['allcats'])) {
			echo '
					<dt>
						<label for="tp_article_category">', $txt['tp-category'], '</label>
					</dt>
					<dd>
						<div>
							<select size="1" name="tp_article_category" id="tp_article_category">
								<option value="0">' . $txt['tp-none2'] . '</option>';
			foreach ($context['TPortal']['allcats'] as $cats) {
				if ($cats['id'] > 0) {
					echo '<option value="' . $cats['id'] . '" ', $cats['id'] == $mg['category'] ? 'selected' : '' ,'>' . str_repeat('-', isset($cats['indent']) ? $cats['indent'] : 0) . ' ' . $cats['name'] . '</option>';
				}
			}
			echo '
							</select>
						</div>
					</dd>
				</dl>
				<dl class="tp_title settings">
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-statusdesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a>', $txt['tp-status'], '
					</dt>
					<dd>';
			if (!empty($context['TPortal']['editing_article'])) {
				// show checkboxes since we have these features aren't available until the article is saved.
				echo '
						<img class="toggleFront tp_cursor_pointer" id="artFront' . $mg['id'] . '" title="' . $txt['tp-setfrontpage'] . '" src="' . $settings['tp_images_url'] . '/TPfront' , $mg['frontpage'] == '1' ? '' : '2' , '.png" alt="' . $txt['tp-setfrontpage'] . '"  />
						<img class="toggleSticky tp_cursor_pointer" id="artSticky' . $mg['id'] . '" title="' . $txt['tp-setsticky'] . '" src="' . $settings['tp_images_url'] . '/TPsticky' , $mg['sticky'] == '1' ? '1' : '2' , '.png" alt="' . $txt['tp-setsticky'] . '"  />
						<img class="toggleLock tp_cursor_pointer" id="artLock' . $mg['id'] . '" title="' . $txt['tp-setlock'] . '" src="' . $settings['tp_images_url'] . '/TPlock' , $mg['locked'] == '1' ? '1' : '2' , '.png" alt="' . $txt['tp-setlock'] . '"  />';
			}
			else {
				// Must be a new article, so lets show the check boxes instead.
				echo '
						<input type="checkbox" id="artFront' . $mg['id'] . '" name="tp_article_frontpage" value="1" /><label for="artFront' . $mg['id'] . '">' . $txt['tp-setfrontpage'] . '</label><br>
						<input type="checkbox" id="artSticky' . $mg['id'] . '" name="tp_article_sticky" value="1" /><label for="artSticky' . $mg['id'] . '">' . $txt['tp-setsticky'] . '</label><br>
						<input type="checkbox" id="artLock' . $mg['id'] . '" name="tp_article_locked" value="1" /><label for="artLock' . $mg['id'] . '">' . $txt['tp-setlock'] . '</label>';
			}
			echo '
				</dd>
			</dl>';
		}
		else {
			echo '</dl>';
		}
		echo '
			<dl class="tp_title settings">
				<dt>
					', $txt['tp-approved'], '
				</dt>
				<dd>
				<div class="switch-field">
					<input type="radio" class="switch-on" id="tp_article_approvedyes" name="tp_article_approved" value="1" ', $mg['approved'] == '1' ? 'checked' : '' ,'><label for="tp_article_approvedyes">' . $txt['tp-yes'] . '</label>
					<input type="radio" class="switch-off" id="tp_article_approvedno" name="tp_article_approved" value="0" ', $mg['approved'] == '0' ? 'checked' : '' ,'><label for="tp_article_approvedno">' . $txt['tp-no'] . '</label>
				</div>
				</dd>
				<dt>
					', $txt['tp-status'], '
				</dt>
				<dd>
				<div class="switch-field">
					<input type="radio" class="switch-on" id="tp_article_on" name="tp_article_off" value="0" ' , $mg['off'] == '0' ? 'checked' : '' , '><label for="tp_article_on"> ' . $txt['tp-articleon'] . '</label>
					<input type="radio" class="switch-off" id="tp_article_off" name="tp_article_off" value="1" ' , $mg['off'] == '1' ? 'checked' : '' , '><label for="tp_article_off"> ' . $txt['tp-articleoff'] . '</label>
				</div>
				</dd>';
		if (!empty($mg['id']) && !$codeReadOnly) {
			echo '
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-articledeletedesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a>', $txt['tp-articledelete'], '
				</dt>
				<dd>
					<a href="' . $scripturl . '?action=tpadmin;' . $context['session_var'] . '=' . $context['session_id'] . ';artdelete=' . $mg['id'] , !empty($_GET['cu']) ? ';cu=' . $_GET['cu'] : '' , '" onclick="javascript:return confirm(\'' . $txt['tp-articleconfirmdelete'] . '\')">
					<div class="padding-div"><input type="delete" class="button button_submit" name="' . $txt['tp-delete'] . '" value="' . $txt['tp-delete'] . '" ></div></a>
				</dd>';
		}
		echo '
			</dl>';

		if ($useEditSections) {
			echo '</details>';
		}

		if (\TinyPortal\Article::schedulingEnabled()) {
			if ($useEditSections) {
				echo '
				<details id="tp-article-publication" class="tp_article_section" data-tp-section="article-edit:publication" data-tp-article-section="publication"', isset($_GET['open_publication']) ? ' data-tp-section-force-open' : '', in_array('publication', $openSections, true) ? ' open' : '', '>
					<summary>', $txt['tp-publication-mode'], '</summary>';
			}
			template_tp_publication_schedule(
				\TinyPortal\Article::publicationSchedule($mg),
				'tp_article_',
				\TinyPortal\Article::recurringSchedulingAvailable()
			);
			if ($useEditSections) {
				echo '</details>';
			}
		}
	}

	if (allowedTo('admin_forum') || allowedTo('tp_articles')) {
		$icons = $context['TPortal']['articons'];
		$defaultIcon = htmlspecialchars(\TinyPortal\Article::iconUrl('TPno_illustration.png'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		$preview = $icons['selected'] === '' ? $defaultIcon : htmlspecialchars(\TinyPortal\Article::iconUrl($icons['selected']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		if ($useEditSections) {
			echo '
				<details class="tp_article_section" data-tp-section="article-edit:appearance" data-tp-article-section="appearance"', in_array('appearance', $openSections, true) ? ' open' : '', '>
					<summary>', $txt['tp-appearance'], '</summary>';
		}
		echo '
					<dl class="tp_title settings">
						<dt>
							', $txt['tp-display'], '
						</dt>
						<dd>
							<input type="radio" id="usetheme" name="tp_article_frame" value="theme" ' , $mg['frame'] == 'theme' ? 'checked' : '' , '><label for="usetheme"> ' . $txt['tp-useframe'] . '</label><br>
							<input type="radio" id="useframe" name="tp_article_frame" value="frame" ' , $mg['frame'] == 'frame' ? 'checked' : '' , '><label for="useframe"> ' . $txt['tp-useframe2'] . '</label><br>
							<input type="radio" id="usetitle" name="tp_article_frame" value="title" ' , $mg['frame'] == 'title' ? 'checked' : '' , '><label for="usetitle"> ' . $txt['tp-usetitle'] . ' </label><br>
							<input type="radio" id="noframe" name="tp_article_frame" value="none" ' , $mg['frame'] == 'none' ? 'checked' : '' , '><label for="noframe"> ' . $txt['tp-noframe'] . '</label><br><br>
						</dd>
						<dt>
							', $txt['tp-illustration'], '
						</dt>
						<dd>
							<div class="tp_article_icon" style="width: ' . $context['TPortal']['icon_width'] . 'px; max-height: ' . $context['TPortal']['icon_width'] . 'px;"><img src="', $preview, '" alt=""></div><br>
						</dd>
						<dt>
							<label for="tp_article_illustration">', $txt['tp-illustration2'], '</label>
						</dt>
						<dd>
							<select size="1" name="tp_article_illustration" id="tp_article_illustration">';
		if ($icons['missing']) {
			// A disabled selection is omitted from POST. Only an explicit None clears the stored reference.
			echo '<option disabled selected>', $txt['tp-article-icon-missing'], '</option>';
		}
		echo '<option value="" data-preview="', $defaultIcon, '"', !$icons['missing'] && $icons['selected'] === '' ? ' selected' : '', '>', $txt['tp-none2'], '</option>';
		foreach ($icons['illustrations'] as $ill) {
			$filename = htmlspecialchars($ill['file'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
			echo '<option value="', $filename, '" data-preview="', htmlspecialchars($ill['background'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '"',
				$ill['file'] === $icons['selected'] ? ' selected' : '', '>', $filename, '</option>';
		}
		echo '
							</select><br>
							<img id="tp-illu" class="tp-illu" src="', $preview, '" alt="" /><br><br>
						</dd>
						<dt>
							<a href="', $scripturl, '?action=helpadmin;help=tp-adminiconsinfo" onclick="return reqOverlayDiv(this.href);">
							<span class="tptooltip" title="', $txt['help'], '"></span></a>' . $txt['tp-uploadicon'] . '<br>
							<span class="smalltext">', $txt['tp-maxsize'] ,' ', $context['TPortal']['icon_max_size'] ,' ' . $txt['tp-kb'] . '</span>
						</dt>
						<dd>
						<input type="file" name="tp_article_illupload" ' . template_tp_article_icon_upload_attributes() . '>
					</dd>
				</dl>';
		if ($useEditSections) {
			echo '</details>';
		}

		$opts = ['', 'date', 'title', 'author', 'linktree', 'top', 'cblock', 'rblock', 'lblock', 'bblock', 'tblock', 'lbblock', 'category', 'catlist', 'comments', 'commentallow', 'commentupshrink', 'views', 'rating', 'ratingallow', 'nolayer', 'avatar', 'inherit', 'social', 'nofrontsetting'];
		$tmp = explode(',', $mg['options']);
		$options = [];
		foreach ($tmp as $tp => $val) {
			$options[$val] = 1;
		}
		if (!$useEditSections) {
			echo '<hr>';
		}
		if ($useEditSections) {
			echo '
				<details class="tp_article_section" data-tp-section="article-edit:viewing" data-tp-article-section="viewing"', in_array('viewing', $openSections, true) ? ' open' : '', '>
					<summary>', $txt['tp-articleoptions'], '</summary>';
		}
		else {
			echo '
				<div>
					<span class="font-strong">', $txt['tp-articleoptions'], '</span>';
		}
		echo '
					<div class="article-details">';
		// article details options
		echo '
					<dl class="tp_title settings">
						<dt>
							<label for="toggleoptions">', $txt['tp-checkall'], '</label><br>
						</dt>
						<dd>
							<input type="checkbox" id="toggleoptions" onclick="invertAll(this, this.form, \'tp_article_options_\');" />
						</dd>
					</dl>
					<span class="font-strong">' . $txt['tp-details'] . '</span>
					<dl class="tp_title settings">';
		$articleOption = [4, 2, 13, 3, 1, 17, 19, 18, 21, 23, 12, 15, 14];
		foreach ($articleOption as $k) {
			echo '
						<dt>
							<label for="tp_article_options_' . $opts[$k] . '">', $txt['tp-articleoptions' . $k], '</label><br>
						</dt>
						<dd>
							<input type="checkbox" id="tp_article_options_' . $opts[$k] . '" name="tp_article_options_' . $opts[$k] . '" value="' . $mg['id'] . '" ' , isset($options[$opts[$k]]) ? 'checked' : '' , '>
						</dd>';
		}
		echo '
					</dl>
					<span class="font-strong">' . $txt['tp-panels'] . '</span>
					<dl class="tp_title settings">
						<dt>
							<label for="tp_article_options_' . $opts[8] . '">', $txt['tp-displayleftpanel'], '</label><br>
						</dt>
							<dd>
							' . (($context['TPortal']['adminleftpanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_article_options_' . $opts[8] . '" name="tp_article_options_' . $opts[8] . '" value="' . $mg['id'] . '" ' . (isset($options[$opts[8]]) ? 'checked' : '') . '>') . '
						</dd>
						<dt>
							<label for="tp_article_options_' . $opts[7] . '">', $txt['tp-displayrightpanel'], '</label><br>
						</dt>
						<dd>
							' . (($context['TPortal']['adminrightpanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_article_options_' . $opts[7] . '" name="tp_article_options_' . $opts[7] . '" value="' . $mg['id'] . '" ' . (isset($options[$opts[7]]) ? 'checked' : '') . '>') . '
						</dd>
						<dt>
							<label for="tp_article_options_' . $opts[10] . '">', $txt['tp-displaytoppanel'], '</label><br>
						</dt>
						<dd>
							' . (($context['TPortal']['admintoppanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_article_options_' . $opts[10] . '" name="tp_article_options_' . $opts[10] . '" value="' . $mg['id'] . '" ' . (isset($options[$opts[10]]) ? 'checked' : '') . '>') . '
						</dd>
						<dt>
							<label for="tp_article_options_' . $opts[6] . '">', $txt['tp-displaycenterpanel'], '</label><br>
						</dt>
						<dd>
							' . (($context['TPortal']['admincenterpanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_article_options_' . $opts[6] . '" name="tp_article_options_' . $opts[6] . '" value="' . $mg['id'] . '" ' . (isset($options[$opts[6]]) ? 'checked' : '') . '>') . '
						</dd>
						<dt>
							<label for="tp_article_options_' . $opts[11] . '">', $txt['tp-displaylowerpanel'], '</label><br>
						</dt>
						<dd>
							' . (($context['TPortal']['adminlowerpanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_article_options_' . $opts[11] . '" name="tp_article_options_' . $opts[11] . '" value="' . $mg['id'] . '" ' . (isset($options[$opts[11]]) ? 'checked' : '') . '>') . '
						</dd>
						<dt>
							<label for="tp_article_options_' . $opts[9] . '">', $txt['tp-displaybottompanel'], '</label><br>
						</dt>
						<dd>
							' . (($context['TPortal']['adminbottompanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_article_options_' . $opts[9] . '" name="tp_article_options_' . $opts[9] . '" value="' . $mg['id'] . '" ' . (isset($options[$opts[9]]) ? 'checked' : '') . '>') . '
						</dd>
					</dl>
					<br>
					<dl class="tp_title settings">
						<dt>
							<label for="tp_article_options_' . $opts[22] . '">', $txt['tp-articleoptions24'], '</label><br>
						</dt>
						<dd>
							<input type="checkbox" id="tp_article_options_' . $opts[22] . '" name="tp_article_options_' . $opts[22] . '" value="' . $mg['id'] . '" ' , isset($options[$opts[22]]) ? 'checked' : '' , '>
						</dd>
					</dl>
					<span class="font-strong">' . $txt['tp-others'] . '</span>
					<dl class="tp_title settings">
						<dt>
							<label for="tp_article_idtheme">', $txt['tp-chosentheme'], '</label><br>
						</dt>
						<dd>
							<select size="1" name="tp_article_idtheme" id="tp_article_idtheme">';
		echo '
							<option value="0" ', $mg['id_theme'] == 0 ? 'selected' : '' ,'>' . $txt['tp-none'] . '</option>';
		foreach ($context['TPthemes'] as $them) {
			echo '
									<option value="' . $them['id'] . '" ',$them['id'] == $mg['id_theme'] ? 'selected' : '' ,'>' . $them['name'] . '</option>';
		}
		echo '
							</select>
						</dd>
						<dt>
							<label for="tp_article_options_' . $opts[20] . '">', $txt['tp-articleoptions20'], '</label><br>
						</dt>
						<dd>
							<input type="checkbox" id="tp_article_options_' . $opts[20] . '" name="tp_article_options_' . $opts[20] . '" value="' . $mg['id'] . '" ' , isset($options[$opts[20]]) ? 'checked' : '' , '>
						</dd>
					</dl>
					<div>
						' , $txt['tp-articleheaders'] , '<br>
						<textarea id="tp_article_headers" rows="5" cols="40"', $codeReadOnly ? ' readonly' : ' name="tp_article_headers"', '>', htmlspecialchars((string) $mg['headers'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '</textarea>
					</div>
				</div>', $useEditSections ? '</details>' : '</div>';
	}
	elseif (!$codeReadOnly) {
		// set defaults for submissions?
		echo '	<input type="hidden" name="tp_article_authorid" value="' . $context['user']['id'] . '">
						<input type="hidden" name="tp_article_frame" value="theme">
						<input type="hidden" name="tp_article_options_date" value="date">
						<input type="hidden" name="tp_article_options_title" value="title">
						<input type="hidden" name="tp_article_options_author" value="author">
						<input type="hidden" name="tp_article_options_linktree" value="linktree">
						<input type="hidden" name="tp_article_options_views" value="views">
						<input type="hidden" name="tp_article_options_inherit" value="inherit">
						<input type="hidden" name="tp_article_options_social" value="social">';
	}

	echo '
			<div class="tp_article_actions">
				<input type="submit" class="button" name="', $txt['tp-send'], '" value="', $txt['tp-send'], '">
			</div>
			</div>
		</div>
	</form>';

	$editorScript = '/scripts/tinyportal/TPArticleEditor.js';
	$editorScriptPath = $settings['default_theme_dir'] . $editorScript;
	$editorScriptVersion = is_file($editorScriptPath) ? (hash_file('sha256', $editorScriptPath) ?: TPVERSION) : TPVERSION;
	echo '<script defer src="', $settings['default_theme_url'], $editorScript, '?v=', $editorScriptVersion, '"></script>';
}

// Article editor
function template_tp_article_editor($editorType, $field, $articleType, $article, $codeReadOnly, $multipleEditors)
{
	global $context, $txt;

	if ($editorType === 'import') {
		return;
	}

	$name = 'tp_article_' . $field;
	$id = $name;
	$bbcEditor = $editorType === 'bbc' && $field === 'body' && !empty($context['TPortal']['editor_id']);
	if ($multipleEditors && !$bbcEditor) {
		$id .= '_' . $editorType;
	}

	$active = $editorType === $articleType;
	$htmlEditor = $editorType === 'html' && !empty($context['TPortal']['show_wysiwyg'])
		&& ($active || !empty($context['TPortal']['switchable_article_editors']));
	$value = $active ? (string) $article[$field] : '';

	echo '<fieldset class="tp_article_editor" data-tp-article-editor="', $editorType, '"', $active ? '' : ' hidden disabled', '>';
	if ($field === 'intro') {
		echo '<label class="font-strong" for="', $id, '">', $txt['tp-introtext'], '</label>';
	}
	elseif ($codeReadOnly) {
		echo '<p class="noticebox">', $txt['tp_article_code_readonly'], '</p>';
	}

	if ($bbcEditor) {
		TP_bbcbox($context['TPortal']['editor_id']);
	}
	elseif ($htmlEditor) {
		TPwysiwyg($id, $value, $field === 'body', 'qup_' . $name, $context['TPortal']['show_wysiwyg'], true, $name);
	}
	else {
		if ($editorType === 'php') {
			$value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		}
		echo '<textarea id="', $id, '"', $codeReadOnly ? ' readonly' : ' name="' . $name . '"',
			$field === 'intro' ? ' rows="5" cols="20"' : ' rows="12"', '>', $value, '</textarea>';
	}
	echo '</fieldset>';
}

// Submit Success
function template_submitsuccess()
{
	global $txt, $scripturl;

	echo '
		<div class="infobox">
			<p class="centertext">' . $txt['tp-submitsuccess'] . '<a href="' . $scripturl . '?action=tportal;sa=myarticles">' . $txt['tp-myarticles'] . '</a></p>
		</div>';
}

function template_editcomment()
{
	global $txt, $scripturl, $context;

	if (!isset($context['TPortal']['comment_edit'])) {
		return;
	}

	$comment = $context['TPortal']['comment_edit'];
	echo '
		<div class="cat_bar">
			<h3 class="catbg">', $txt['tp-editcomment'], '</h3>
		</div>
		<form class="windowbg tp_comment_edit" accept-charset="', $context['character_set'], '" name="tp_edit_comment" action="', $scripturl, '?action=tportal;sa=editcomment" method="post">
			<div>
				<label for="tp_editcomment_title" class="tp-strong">', $txt['subject'], '</label>
				<input type="text" id="tp_editcomment_title" name="tp_editcomment_title" value="', htmlspecialchars((string) $comment['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false), '">
			</div>
			<div>
				<label for="tp_editcomment_body" class="tp-strong">', $txt['tp-comment'], '</label>
				<textarea id="tp_editcomment_body" name="tp_editcomment_body" rows="8" cols="60" required>', htmlspecialchars((string) $comment['body'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false), '</textarea>
			</div>
			<div class="tp_comment_edit_actions">
				<a class="button" href="', $scripturl, '?page=', $comment['article_parameter'], '#comment', (int) $comment['id'], '">', $txt['tp-cancel'], '</a>
				<button type="submit" class="button" id="tp_editcomment_submit">', $txt['save'], '</button>
			</div>
			<input type="hidden" name="tp_editcomment_type" value="article_comment">
			<input type="hidden" name="tp_editcomment_id" value="', (int) $comment['id'], '">
			<input type="hidden" name="', $context['session_var'], '" value="', $context['session_id'], '">
		</form>';
}

function template_showcomments()
{
	global $context, $txt, $scripturl, $smcFunc;

	if (!empty($context['TPortal']['showall'])) {

		echo '
		<div id="display_head" class="information">
			<h2 class="display_title">', $txt['tp-commentall'] ,'</h2>
		</div>';

		if (empty($context['TPortal']['artcomments']['new'])) {
			echo '
			<div class="infobox">
				<p class="centertext">' . $txt['tp-nocomments2'] . '</p>
			</div>';
		}
		else {
			echo '
			<div id="show-art-comm">
			<div class="pagesection">
				<div class="pagelinks floatleft">
					<a href="#bot" class="button">', $txt['go_down'], '</a>
					' . $context['TPortal']['pageindex'] . '
				</div>
			</div>
			<table class="table_grid">
				<thead>
					<tr class="title_bar">
					<th scope="col" class="tp_comments">
					<div style="word-break:break-all;">
						<div class="float-items tpleft" style="width:30%;">' . $txt['tp-article'] . '</div>
						<div class="float-items tpleft" style="width:15%;">' . $txt['tp-author'] . '</div>
						<div class="float-items tpleft" style="width:30%;">' . $txt['tp-comment'] . '</div>
						<div class="float-items tpleft" style="width:25%;">' . $txt['by'] . '</div>
						<p class="clearthefloat"></p>
					</div>
					</th>
					</tr>
				</thead>
				<tbody>';
		}

		foreach ($context['TPortal']['artcomments']['new'] as $mes) {
			echo '
					<tr class="windowbg">
						<td class="tp_comments">
						<div>
							<div class="float-items" style="width:30%;"><a href="' . $scripturl . '?page=' . TPArticle::urlParameter((int) $mes['page'], $mes['shortname'] ?? null) . '#tp-comment">' . $mes['pagename_html'] . '</a></div>
							<div class="float-items" style="width:15%;"><a href="' . $scripturl . '?action=profile;u=' . $mes['author_id'] . '">' . $mes['author'] . '</a></div>
							<div class="float-items" style="width:30%;"><div class="smalltext">' , htmlspecialchars((string) $mes['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) , '<br> ' , $smcFunc['substr'](strip_tags(preg_replace('~<br\s*/?>~i', ' ', (string) $mes['comment'])), 0, 150) , '...</div></div>
							<div class="float-items" style="width:25%;">' , !empty($mes['member_id']) ? ' <a href="' . $scripturl . '?action=profile;u=' . $mes['member_id'] . '">' . $mes['membername'] . '</a> ' : $txt['tp-guest'] , '<div class="smalltext">' . $mes['time'] . '</div>' , !empty($mes['last_edit']) ? '<div class="smalltext"><em>' . $mes['last_edit'] . '</em></div>' : '' , '
							</div>
							<p class="clearthefloat"></p>
						</div>
						</td>
					</tr>';
		}
		echo '
				</tbody>
			</table>
				<div class="pagesection">
					<div class="pagelinks floatleft">
						<a href="#top" class="button" id="bot">', $txt['go_up'], '</a>
						' . $context['TPortal']['pageindex'] . '
					</div>
				</div>
			</div>';
	}
	else {
		echo '
		<div id="display_head" class="information">
			<h2 class="display_title">', $txt['tp-commentnew'] ,'</h2>
		</div>';

		if (empty($context['TPortal']['artcomments']['new'])) {
			echo '
				<div class="infobox">
					<p class="centertext">' . $txt['tp-nocomments3'] . '. <a href="' . $scripturl . '?action=tportal;sa=showcomments;showall">' . $txt['tp-showall'] . '</a></p>
				</div>';
		}
		else {
			echo '
				<div class="cat_bar"><h3 class="catbg">' . $txt['tp-commentnew'] . '. <a href="' . $scripturl . '?action=tportal;sa=showcomments;showall">' . $txt['tp-showall'] . '</a></h3></div>
				<div id="latest-art-comm">
				<div class="pagesection">
					<div class="pagelinks floatleft">
						<a href="#bot" class="button">', $txt['go_down'], '</a>
						' . $context['TPortal']['pageindex'] . '
					</div>
				</div>
				<table class="table_grid">
					<thead>
						<tr class="title_bar">
						<th scope="col" class="tp_comments">
						<div>
							<div class="float-items tpleft" style="width:30%;">' . $txt['tp-article'] . '</div>
							<div class="float-items tpleft" style="width:15%;">' . $txt['tp-author'] . '</div>
							<div class="float-items tpleft" style="width:30%;">' . $txt['tp-comment'] . '</div>
							<div class="float-items tpleft" style="width:25%;">' . $txt['by'] . '</div>
							<p class="clearthefloat"></p>
						</div>
						</th>
						</tr>
					</thead>
					<tbody>';
			foreach ($context['TPortal']['artcomments']['new'] as $mes) {
				echo '
					<tr class="windowbg">
					<td class="tp_comments">
					<div>
						<div class="float-items" style="width:30%;"><a href="' . $scripturl . '?page=' . TPArticle::urlParameter((int) $mes['page'], $mes['shortname'] ?? null) . '#tp-comment">' . $mes['pagename_html'] . '</a><div class="smalltext"> ' , htmlspecialchars((string) $mes['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) , '</div></div>
						<div class="float-items" style="width:15%;"><a href="' . $scripturl . '?action=profile;u=' . $mes['author_id'] . '">' . $mes['author'] . '</a></div>
						<div class="float-items" style="width:30%;">' , htmlspecialchars((string) $mes['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) , '<br> ' , $mes['comment'] , '</div>
						<div class="float-items" style="width:25%;">' , !empty($mes['member_id']) ? ' <a href="' . $scripturl . '?action=profile;u=' . $mes['member_id'] . '">' . $mes['membername'] . '</a> ' : $txt['tp-guest'] , '<div class="smalltext">' . $mes['time'] . '</div>' , !empty($mes['last_edit']) ? '<div class="smalltext"><em>' . $mes['last_edit'] . '</em></div>' : '' , '</div>
						<p class="clearthefloat"></p>
					</div>
					</td>
					</tr>';
			}
			echo '
					</tbody>
				</table>
				<div class="pagesection">
					<div class="pagelinks floatleft">
						<a href="#top" class="button" id="bot">', $txt['go_up'], '</a>
						' . $context['TPortal']['pageindex'] . '
					</div>
				</div>
			</div>';
		}
	}
}

// My Articles
function template_showarticle()
{
	global $txt, $context, $settings, $scripturl;

	echo '
		<div id="display_head" class="information">
			<h2 class="display_title">', $txt['tp-myarticles'] ,'</h2>
		</div>
		<div id="myarticles">';

	if (count($context['TPortal']['myarticles']) > 0) {
	echo '
		<div class="pagesection">
			<div class="pagelinks floatleft">
				<a href="#bot" class="button">', $txt['go_down'], '</a>
				' . $context['TPortal']['pageindex'] . '
			</div>
		</div>
		<table class="table_grid">
			<thead>
				<tr class="title_bar">
				<th scope="col" class="myarticles">
					<div class="tp_flexrow">
						<div class="tp_admfirst">
							<div class="tp_name tpleft">', '<a href="' . $scripturl . '?action=tportal;sa=myarticles;tpsort=subject' . tp_template_next_sort_direction($context['TPortal']['tpsort'] == 'subject', $context['TPortal']['sort_ascending']) . '">' . $txt['tp-title'], tp_template_sort_indicator($context['TPortal']['tpsort'] == 'subject', $context['TPortal']['sort_ascending']), '</a></div>
						</div>
					</div>
				</th>
				</tr>
			</thead>
			<tbody>';

		foreach ($context['TPortal']['myarticles'] as $art) {
			echo '
			<tr class="windowbg">
				<td>
					<div class="tp_flexrow">
					<div class="tp_admfirst">
						<div class="tp_catname">';

			if ($art['off'] == 0 && $art['approved'] == 1) {
				echo '
						<a href="' . $scripturl . '?page=' . TPArticle::articleParameter($art) . '" title="' . $txt['tp-viewarticle'] . '">' . $art['subject_html'] . '</a>';
			}
			else {
				echo '
					(<i>' . $art['subject_html'] . '</i>)';
			}

			echo '
						</div>
						<div class="tp_articleopts80 tpright">';
			if ($art['approved'] == 0) {
				echo '<img src="' . $settings['tp_images_url'] . '/TPthumbdown.png" title="' . $txt['tp-notapproved'] . '" alt="*" />&nbsp; ';
			}
			if ((allowedTo('tp_editownarticle') || allowedTo('tp_articles')) && $art['locked'] == 0) {
				echo '
						<a href="' . $scripturl . '?action=tpadmin;sa=editarticle;article=' . $art['id'] . '" title="' . $txt['tp-editarticle'] . '"><img src="' . $settings['tp_images_url'] . '/TPmodify.png" alt="*" /></a>&nbsp; ';
			}
			if ($art['off'] == 0) {
				echo '<img src="' . $settings['tp_images_url'] . '/TPactive2.png" title="" alt="*" />&nbsp; ';
			}
			else {
				echo '<img src="' . $settings['tp_images_url'] . '/TPactive1.png" title="' . $txt['tp-noton'] . '" alt="*" />&nbsp; ';
			}
			echo '
						</div>
					</div>';

			if ($art['locked'] == 1) {
				echo '
						<img title="' . $txt['tp-islocked'] . '" src="' . $settings['tp_images_url'] . '/TPlock1.png" alt="' . $txt['tp-islocked'] . '"  />&nbsp';
			}
			echo '
						</div>
						</div>
					</td>
					</tr>';
		}

	echo '
			</tbody>
		</table>';

		if (!empty($context['TPortal']['pageindex'])) {
			echo '
			<div class="pagesection">
				<div class="pagelinks floatleft">
					<a href="#top" class="button" id="bot">', $txt['go_up'], '</a>
					' . $context['TPortal']['pageindex'] . '
				</div>
			</div>';
		}
	}
	else {
		echo '
			<div class="infobox">' . $txt['tp-noarticlesfound'] . '</div>';
	}
	echo '
		</div>';
}
