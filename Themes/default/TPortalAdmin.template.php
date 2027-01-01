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

use TinyPortal\Article as TPArticle;

// ** Sections ** (ordered like in the admin screen):
// TP Admin Main overview page
// General Settings page
// Frontpage Settings page
// Article Categories page
// Edit Article Category Page
// Add category Page
// Category List Page
// Articles page
// Articles in category Page
// Uncategorized articles Page
// Article Submissions Page
// Article Settings Page
// Article icons Page
// Panel Settings Page
// Block Settings Page
// Add Block Page
// Block Access Page
// Menu Manager Page
// Menu Manager Page: single menus
// Add Menu / Add Menu item Page
// Edit menu item Page

function getElementById($id, $url)
{
	$html = new DOMDocument();
	$html->loadHtmlFile($url); //Pull the contents at a URL, or file name

	$xpath = new DOMXPath($html); // So we can use XPath...

	return($xpath->query("//*[@id='$id']")->item(0)); // Return the first item in element matching our id.
}

function template_main()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language;

	echo '
	<div id="tpadmin">';

	$go = isset($context['TPortal']['subaction']) ? 'template_' . $context['TPortal']['subaction'] : '';

	if ($go == 'template_blocks' && isset($_GET['publication'])) {
		$go = 'template_blockpublications';
		$param = '';
	}
	elseif ($go == 'template_blocks' && isset($_GET['latest'])) {
		$go = 'template_latestblocks';
		$param = 'html';
	}
	elseif ($go == 'template_categories' && !empty($_GET['cu']) && is_numeric($_GET['cu'])) {
		$go = 'template_editcategory';
		$param = '';
	}
	elseif ($go == 'template_blocks' && isset($_GET['overview'])) {
		$go = 'template_blockoverview';
		$param = '';
	}
	elseif ($go == 'template_blocks' && isset($_GET['addblock'])) {
		$go = 'template_addblock';
		$param = '';
	}
	else {
		$param = '';
	}

	call_user_func($go, $param);

	echo '
		<p class="clearthefloat"></p>
		<script>
			$(document).ready( function() {
				var $clickme = $(".clickme"),
					$box = $(".box");
				if ($box) {
					$box.hide();
				}
				if ($clickme) {
					$clickme.click( function(e) {
						var $toggle = $(this), expanded = $toggle.text() !== "' . $txt['tp-hide'] . '";
						$toggle.filter("[aria-expanded]").attr("aria-expanded", expanded ? "true" : "false");
						$toggle.text(expanded ? "' . $txt['tp-hide'] . '" : "' . $txt['tp-more'] . '").next(".box").slideToggle();
						e.preventDefault();
					});
				}
			});
		</script>
	</div>';
}

// TP Admin Main overview page
function template_overview()
{
	global $context, $settings, $txt, $boardurl;

	echo '
	<div class="title_bar">
		<h3 class="titlebg">' . $txt['tp-admin'] . '</h3>
	</div>
	<div>
		<div id="tp_overview" class="tp_overview windowbg">';

	if (is_array($context['admin_tabs']) && count($context['admin_tabs']) > 0) {
		foreach ($context['admin_tabs'] as $ad => $tab) {
			$tabs = [];
			foreach ($tab as $t => $tb) {
				$icon = $tb['overview_icon'] ?? 'TPov_' . strtolower($t) . '.png';
				echo '<div class="tp-strong"><a href="' . $tb['href'] . '"><img style="margin-bottom: 8px;" src="' . $settings['tp_images_url'] . '/' . rawurlencode($icon) . '" alt="" /><br>' . $tb['title'] . '</a></div>';
			}
		}
	}
	echo '</div></div>';
}

// General Settings page
function template_settings()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language, $smcFunc;

	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="settings">
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-generalsettings'] . '</h3></div>
		<p class="information">' , $txt['tp-helpsettings'] , '</p>
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-settings'] . '</h3></div>
		<div id="settings">
			<div class="windowbg noup">
			<dl class="settings">
				<dt>
					', $txt['tp-redirectforum'], '
				</dt>
				<dd>
					<input type="radio" name="tp_redirectforum" id="tp_redirectforum1" value="1" ' , $context['TPortal']['redirectforum'] == '1' ? 'checked' : '' , '><label for="tp_redirectforum1"> ' . $txt['tp-redirectforum1'] . '</label>
				</dd>
				<dd>
					<input type="radio" name="tp_redirectforum" id="tp_redirectforum2" value="0" ' , $context['TPortal']['redirectforum'] == '0' ? 'checked' : '' , '><label for="tp_redirectforum2"> ' . $txt['tp-redirectforum2'] . '</label>
				</dd>
			</dl>
				<hr>
			<dl class="settings">
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-use_promotedesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_use_promote">', $txt['tp-use_promote'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_use_promote" name="tp_use_promote" value="1" ' , $context['TPortal']['use_promote'] == '1' ? 'checked' : '' , '>
				</dd>
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-use_groupcolordesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_use_groupcolor">', $txt['tp-use_groupcolor'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_use_groupcolor" name="tp_use_groupcolor" value="1" ' , $context['TPortal']['use_groupcolor'] == '1' ? 'checked' : '' , '>
				</dd>
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-hideprofileoptiondesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_hideprofileoption">', $txt['tp-hideprofileoption'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_hideprofileoption" name="tp_hideprofileoption" value="1" ' , $context['TPortal']['hideprofileoption'] == '1' ? 'checked' : '' , '>
				</dd>
				<dt>
					<label for="tp_oldsidebar">', $txt['tp-useoldsidebar'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_oldsidebar" name="tp_oldsidebar" value="1" ' , $context['TPortal']['oldsidebar'] == '1' ? 'checked' : '' , '>
				</dd>
			</dl>
				<hr>
			<dl class="settings">
				<dt>
					<label for="tp_maxstars">', $txt['tp-maxrating'], '</label>
				</dt>
				<dd>
					<input type="number" id="tp_maxstars" name="tp_maxstars" value="' . $context['TPortal']['maxstars'] . '" class="tp_compact_input" min="1" max="10" step="1">
				</dd>
				<dt>
					<label for="tp_showstars">', $txt['tp-stars'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_showstars" name="tp_showstars" value="1" ' , $context['TPortal']['showstars'] == '1' ? 'checked' : '' , '>
				</dd>
			</dl>
				<hr>
			<dl class="settings">';
	db_extend('extra');
	if (version_compare($smcFunc['db_get_version'](), '5.6', '>=')) {
		echo '
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-fulltextsearchdesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_fulltextsearch">', $txt['tp-fulltextsearch'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_fulltextsearch" name="tp_fulltextsearch" value="1" ' , $context['TPortal']['fulltextsearch'] == '1' ? 'checked' : '' , '>
					</dd>';
	}
	echo '
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-imageproxycheckdesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_imageproxycheck">', $txt['tp-imageproxycheck'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_imageproxycheck" name="tp_imageproxycheck" value="1" ' , $context['TPortal']['imageproxycheck'] == '1' ? 'checked' : '' , '>
				</dd>
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-disabletemplateevaldesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_disable_template_eval">', $txt['tp-disabletemplateeval'], '</label>
				</dt>
				<dd>
					<input ', allowedTo('admin_forum') ? '' : 'disabled', ' type="checkbox" id="tp_disable_template_eval" name="tp_disable_template_eval" value="1" ' , $context['TPortal']['disable_template_eval'] == '1' ? 'checked' : '' , '>
				</dd>
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-imageuploadpathdesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_image_upload_path">', $txt['tp-imageuploadpath'], '</label>
				</dt>
				<dd>
					<input ', allowedTo('admin_forum') ? '' : 'disabled', ' type="text" id="tp_image_upload_path" name="tp_image_upload_path" value="' , htmlspecialchars((string) ($context['TPortal']['image_upload_path'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) , '" size="50"
						aria-describedby="tp_image_path_warning" data-default-path="', htmlspecialchars($boarddir . '/tp-images/', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '"
						data-confirm="', htmlspecialchars($txt['tp-imageuploadpath-confirm'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '">
					<div id="tp_image_path_warning" class="smalltext">', htmlspecialchars($txt['tp-imageuploadpath-warning'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '</div>
				</dd>';
	/*
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-downloaduploadpathdesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_download_upload_path">', $txt['tp-downloaduploadpath'], '</label>
					</dt>
					<dd>
						<input type="text" id="tp_download_upload_path" name="tp_download_upload_path" value="' , !empty($context['TPortal']['download_upload_path']) ? $context['TPortal']['download_upload_path'] : '' , '" size="50">
					</dd>
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-blockcodeuploadpathdesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_blockcode_upload_path">', $txt['tp-blockcodeuploadpath'], '</label>
					</dt>
					<dd>
						<input type="text" id="tp_blockcode_upload_path" name="tp_blockcode_upload_path" value="' , !empty($context['TPortal']['blockcode_upload_path']) ? $context['TPortal']['blockcode_upload_path'] : '' , '" size="50" >
					</dd>
	*/
	echo '
			</dl>
				<hr>
			<dl class="settings">
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-copyrightremovaldesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_copyrightremoval">', $txt['tp-copyrightremoval'], '</label>
				</dt>
				<dd>
					<input type="text" name="tp_copyrightremoval" id="tp_copyrightremoval" value="' , htmlspecialchars((string) ($context['TPortal']['copyrightremoval'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) , '" size="50">
				</dd>
			</dl>
				<input type="submit" class="button" value="' . $txt['tp-send'] . '" name="' . $txt['tp-send'] . '">
			</div>
		</div>
	</form>';
}

// Frontpage Settings page
function template_frontpage()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language, $smcFunc;

	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="frontpage">
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-frontpage'] . '</h3></div>
		<p class="information">' , $txt['tp-helpfrontpage'] , '</p>
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-settings'] . '</h3></div>
		<div id="frontpage-settings">
			<div class="windowbg noup">
				<dl class="settings">
					<dt class="tp-strong">', $txt['tp-status'], '</dt>
					<dd>
						<div class="switch-field">
							<input type="radio" value="1" class="switch-on" name="tp_front_active" id="tp_frontpage_on"',$context['TPortal']['front_active'] == '1' ? ' checked="checked"' : '' ,' /><label for="tp_frontpage_on">' . $txt['tp-on'] . '</label>
							<input type="radio" value="0" class="switch-off" name="tp_front_active" id="tp_frontpage_off"',$context['TPortal']['front_active'] == '0' ? ' checked="checked"' : '' ,' /><label for="tp_frontpage_off">' . $txt['tp-off'] . '</label>
						</div>
					</dd>';
		if ($context['TPortal']['front_active'] == '0') {
			echo '
				</dl>
					<div class="noticebox">' . $txt['tp-front_disabled'] . '</div>
				<dl class="settings">';
		}
			echo '
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-frontpagetitle2" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_frontpage_title">', $txt['tp-frontpagetitle'], '</label>
					</dt>
					<dd>
						<input type="text" name="tp_frontpage_title" id="tp_frontpage_title" value="' , !empty($context['TPortal']['frontpage_title']) ? $context['TPortal']['frontpage_title'] : '' , '" size="50">
					</dd>
				</dl>
				<dl class="settings">
					<dt>
						', $txt['tp-front_placement'], '
					</dt>
					<dd>
						<input type="radio" id="tp_front_placement1" name="tp_front_placement" value="boardindex" ' , $context['TPortal']['front_placement'] == 'boardindex' ? 'checked' : '' , '><label for="tp_front_placement1"> ' . $txt['tp-front_placement_boardindex'] . '</label><br>
						<input type="radio" id="tp_front_placement2" name="tp_front_placement" value="standalone" ' , $context['TPortal']['front_placement'] == 'standalone' ? 'checked' : '' , '><label for="tp_front_placement2"> ' . $txt['tp-front_placement_standalone'] . '</label><br>
					</dd>
				</dl>
				<dl class="settings">
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-front_placement_url2" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_front_placement_url">', $txt['tp-front_placement_url'], '</label>
					</dt>
					<dd>
						<input type="text" id="tp_front_placement_url" name="tp_front_placement_url" value="' , !empty($context['TPortal']['front_placement_url']) ? $context['TPortal']['front_placement_url'] : '' , '" size="50">
					</dd>
				</dl>
				<dl class="settings">
					<dt>
						', $txt['tp-whattoshow'], '
					</dt>
					<dd>
						<input type="radio" id="tp_front_type1" name="tp_front_type" value="forum_selected" ' , $context['TPortal']['front_type'] == 'forum_selected' ? 'checked' : '' , '><label for="tp_front_type1"> ' . $txt['tp-selectedforum'] . '</label><br>
						<input type="radio" id="tp_front_type2" name="tp_front_type" value="forum_selected_articles" ' , $context['TPortal']['front_type'] == 'forum_selected_articles' ? 'checked' : '' , '><label for="tp_front_type2"> ' . $txt['tp-selectbothforum'] . '</label><br>
						<input type="radio" id="tp_front_type3" name="tp_front_type" value="forum_only" ' , $context['TPortal']['front_type'] == 'forum_only' ? 'checked' : '' , '><label for="tp_front_type3"> ' . $txt['tp-onlyforum'] . '</label><br>
						<input type="radio" id="tp_front_type4" name="tp_front_type" value="forum_articles" ' , $context['TPortal']['front_type'] == 'forum_articles' ? 'checked' : '' , '><label for="tp_front_type4"> ' . $txt['tp-bothforum'] . '</label><br>
						<input type="radio" id="tp_front_type5" name="tp_front_type" value="articles_only" ' , $context['TPortal']['front_type'] == 'articles_only' ? 'checked' : '' , '><label for="tp_front_type5"> ' . $txt['tp-onlyarticles'] . '</label><br>
						<input type="radio" id="tp_front_type6" name="tp_front_type" value="single_page"  ' , $context['TPortal']['front_type'] == 'single_page' ? 'checked' : '' , '><label for="tp_front_type6"> ' . $txt['tp-singlepage'] . '</label><br>
						<input type="radio" id="tp_front_type7" name="tp_front_type" value="frontblock"  ' , $context['TPortal']['front_type'] == 'frontblock' ? 'checked' : '' , '><label for="tp_front_type7"> ' . $txt['tp-frontblocks'] . '</label>
					</dd>
				</dl>
				<dl class="settings">
					<dt>
						', $txt['tp-frontblockoption'], '
					</dt>
					<dd>
						<input type="radio" id="tp_frontblock_type1" name="tp_frontblock_type" value="single"  ' , $context['TPortal']['frontblock_type'] == 'single' ? 'checked' : '' , '><label for="tp_frontblock_type1"> ' . $txt['tp-frontblocksingle'] . '</label><br>
						<input type="radio" id="tp_frontblock_type2" name="tp_frontblock_type" value="first"  ' , $context['TPortal']['frontblock_type'] == 'first' ? 'checked' : '' , '><label for="tp_frontblock_type2"> ' . $txt['tp-frontblockfirst'] . '</label><br>
						<input type="radio" id="tp_frontblock_type3" name="tp_frontblock_type" value="last"  ' , $context['TPortal']['frontblock_type'] == 'last' ? 'checked' : '' , '><label for="tp_frontblock_type3"> ' . $txt['tp-frontblocklast'] . '</label>
					</dd>
				</dl>
				<dl class="settings">
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-frontpageoptionsdesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a>',$txt['tp-frontpageoptions'],'
					</dt>
					<dd>
						<input type="checkbox" id="tp_frontpage_visual_left" name="tp_frontpage_visual_left" value="1" ' , $context['TPortal']['frontpage_visualopts_admin']['left'] > 0 ? 'checked' : '' , '><label for="tp_frontpage_visual_left"> ',$txt['tp-displayleftpanel'],'</label><br>
						<input type="checkbox" id="tp_frontpage_visual_right" name="tp_frontpage_visual_right" value="1" ' , $context['TPortal']['frontpage_visualopts_admin']['right'] > 0 ? 'checked' : '' , '><label for="tp_frontpage_visual_right"> ',$txt['tp-displayrightpanel'],'</label><br>
						<input type="checkbox" id="tp_frontpage_visual_top" name="tp_frontpage_visual_top" value="1" ' , $context['TPortal']['frontpage_visualopts_admin']['top'] > 0 ? 'checked' : '' , '><label for="tp_frontpage_visual_top"> ',$txt['tp-displaytoppanel'],'</label><br>
						<input type="checkbox" id="tp_frontpage_visual_center" name="tp_frontpage_visual_center" value="1" ' , $context['TPortal']['frontpage_visualopts_admin']['center'] > 0 ? 'checked' : '' , '><label for="tp_frontpage_visual_center"> ',$txt['tp-displaycenterpanel'],'</label><br>
						<input type="checkbox" id="tp_frontpage_visual_lower" name="tp_frontpage_visual_lower" value="1" ' , $context['TPortal']['frontpage_visualopts_admin']['lower'] > 0 ? 'checked' : '' , '><label for="tp_frontpage_visual_lower"> ',$txt['tp-displaylowerpanel'],'</label><br>
						<input type="checkbox" id="tp_frontpage_visual_bottom" name="tp_frontpage_visual_bottom" value="1" ' , $context['TPortal']['frontpage_visualopts_admin']['bottom'] > 0 ? 'checked' : '' , '><label for="tp_frontpage_visual_bottom"> ',$txt['tp-displaybottompanel'],'</label><br>
					</dd>
				</dl>
				<hr>
				<details class="tp_form_section" data-tp-section="frontpage:layout">
					<summary>', $txt['tp-frontpage-section-layout'], '</summary>';
	echo '
					<span class="tp-strong">', $txt['tp-frontpage_layout'], '</span>
					<div class="tp_layout_previews tp_page_layout_previews">';
	foreach (['A', 'B', 'C', 'D'] as $index => $label) {
		$value = $index + 1;
		echo '
						<label>
							<span>
								<input type="radio" name="tp_frontpage_layout" id="tp_frontpage_layout', $value, '" value="', $value, '"', max(1, (int) $context['TPortal']['frontpage_layout']) == $value ? ' checked' : '', '>
								', $label, '
							</span>
							<img src="', $settings['tp_images_url'], '/edit_art_cat_', strtolower($label), '.png" alt="">
						</label>';
	}
	echo '
					</div>
					<span class="tp-strong">', $txt['tp-articlelayouts'], '</span>
					<div class="tp_layout_previews">';
	foreach ($context['TPortal']['admin_layoutboxes'] as $box) {
		echo '
						<label>
							<span>
								<input type="radio" name="tp_frontpage_catlayout" id="tp_frontpage_catlayout', $box['value'], '" value="', $box['value'], '"', $context['TPortal']['frontpage_catlayout'] == $box['value'] ? ' checked' : '', '>
								', $box['label'], '
							</span>
							<img src="', $settings['tp_images_url'], '/TPcatlayout', $box['value'], '.png" alt="">
						</label>';
	}
	echo '
					</div>';

	if (allowedTo('admin_forum')) {
		if (empty($context['TPortal']['frontpage_template'])) {
			$context['TPortal']['frontpage_template'] = '
<div class="tp_article">
	<div class="cat_bar">
		<h3 class="catbg">{article_title}</h3>
	</div>
	<div class="windowbg">
		<div class="tp_article_info">
			{article_avatar}
			{article_options}
			{article_category}
			{article_date}
			{article_author}
			{article_views}
			{article_rating}
		</div>
		{article_text}
		{article_moreauthor}
		{article_morelinks}
		{article_comments}
	</div>
</div>';
		}
		echo '
			<div>
				<h4>
				<a href="', $scripturl, '?action=helpadmin;help=reset_custom_template_layoutdesc" onclick="return reqOverlayDiv(this.href);">
				<span class="tptooltip" title="', $txt['help'], '"></span></a>', $txt['reset_custom_template_layout'] ,'</h4>
				<textarea class="tp_customlayout" name="tp_frontpage_template">' . htmlspecialchars($context['TPortal']['frontpage_template'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</textarea>
			</div>';
	}
	echo '
				</details>
				<details class="tp_form_section" data-tp-section="frontpage:articles">
					<summary>', $txt['tp-frontpage-section-articles'], '</summary>
				<dl class="settings">
					<dt>
						<label for="tp_frontpage_limit">', $txt['tp-numberofposts'], '</label>
					</dt>
					<dd>
					  <input type="number" id="tp_frontpage_limit" name="tp_frontpage_limit" value="' ,$context['TPortal']['frontpage_limit'], '" class="tp_compact_input" min="1" maxlength="5">
					</dd>
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-sortingoptionsdesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_frontpage_usorting">',$txt['tp-sortingoptions'],'</label>
					</dt>
					<dd>
						<select name="tp_frontpage_usorting" id="tp_frontpage_usorting">
							<option value="date"' , $context['TPortal']['frontpage_visualopts_admin']['sort'] == 'date' ? ' selected="selected"' : '' , '>' , $txt['tp-sortoptions1'] , '</option>
							<option value="author_id"' , $context['TPortal']['frontpage_visualopts_admin']['sort'] == 'author_id' ? ' selected="selected"' : '' , '>' , $txt['tp-sortoptions2'] , '</option>
							<option value="parse"' , $context['TPortal']['frontpage_visualopts_admin']['sort'] == 'parse' ? ' selected="selected"' : '' , '>' , $txt['tp-sortoptions3'] , '</option>
							<option value="id"' , $context['TPortal']['frontpage_visualopts_admin']['sort'] == 'id' ? ' selected="selected"' : '' , '>' , $txt['tp-sortoptions4'] , '</option>
						</select>&nbsp;
						<select name="tp_frontpage_sorting_order">
							<option value="desc"' , $context['TPortal']['frontpage_visualopts_admin']['sortorder'] == 'desc' ? ' selected="selected"' : '' , '>' , $txt['tp-sortdirection1'] , '</option>
							<option value="asc"' , $context['TPortal']['frontpage_visualopts_admin']['sortorder'] == 'asc' ? ' selected="selected"' : '' , '>' , $txt['tp-sortdirection2'] , '</option>
						</select>
					</dd>
				</dl>
				</details>
				<details class="tp_form_section" data-tp-section="frontpage:forum-topics">
					<summary>', $txt['tp-frontpage-section-forum-topics'], '</summary>
				<dl class="settings">
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-allowguestsdesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_allow_guestnews">', $txt['tp-allowguests'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_allow_guestnews" name="tp_allow_guestnews" value="1" ' , $context['TPortal']['allow_guestnews'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						', $txt['tp-showforumposts'], '
					</dt>
					<dd>';
	echo '
						<select name="tp_ssiboard[]" size="5" multiple="multiple" required>
						<option value="0" ' , is_array($context['TPortal']['SSI_boards']) && in_array(0, $context['TPortal']['SSI_boards']) ? ' selected="selected"' : '' , '>' . $txt['tp-none2'] . '</option>';
	if (is_countable($context['TPortal']['boards'])) {
		$tn = count($context['TPortal']['boards']);
	}
	else {
		$tn = 0;
	}

	for ($n = 0 ; $n < $tn; $n++) {
		echo '
							<option value="' . $context['TPortal']['boards'][$n]['id'] . '"' , is_array($context['TPortal']['SSI_boards']) && in_array($context['TPortal']['boards'][$n]['id'], $context['TPortal']['SSI_boards']) ? ' selected="selected"' : '' , '>' . $context['TPortal']['boards'][$n]['name'] . '</option>';
	}
	echo '
						</select>
					</dd>
					<dt>
						<label for="tp_frontpage_limit_len">', $txt['tp-lengthofposts'], '</label>
					</dt>
					<dd>
					  <input type="number" id="tp_frontpage_limit_len" name="tp_frontpage_limit_len"value="' ,$context['TPortal']['frontpage_limit_len'], '" class="tp_compact_input" maxlength="5" >
					</dd>
				</dl>
				<span class="font-strong">' . $txt['tp-details'] . '</span>
				<dl class="settings">
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-forumposts_avatardesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_forumposts_avatar">', $txt['tp-forumposts_avatar'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_forumposts_avatar" name="tp_forumposts_avatar" value="1" ' , $context['TPortal']['forumposts_avatar'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-useattachmentdesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_use_attachment">', $txt['tp-useattachment'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_use_attachment" name="tp_use_attachment" value="1" ' , $context['TPortal']['use_attachment'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_forumposts_author">', $txt['tp-articleoptions3'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_forumposts_author" name="tp_forumposts_author" value="1" ' , $context['TPortal']['forumposts_author'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_forumposts_date">', $txt['tp-articleoptions1'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_forumposts_date" name="tp_forumposts_date" value="1" ' , $context['TPortal']['forumposts_date'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_forumposts_views">', $txt['tp-articleoptions17'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_forumposts_views" name="tp_forumposts_views" value="1" ' , $context['TPortal']['forumposts_views'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_forumposts_replies">', $txt['tp-forumposts_replies'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_forumposts_replies" name="tp_forumposts_replies" value="1" ' , $context['TPortal']['forumposts_replies'] == '1' ? 'checked' : '' , '>
					</dd>
				</dl>
				<span class="font-strong">' . $txt['tp-others'] . '</span>
				<dl class="settings">
					<dt>
						<label for="tp_boardnews_divheader">' . $txt['tp-boardnews_divheader'] . '</label>
					</dt>
					<dd>
						<select id="tp_boardnews_divheader" name="tp_boardnews_divheader" value="' ,$context['TPortal']['boardnews_divheader'], '" >
							<option value="title_bar"' , $context['TPortal']['boardnews_divheader'] == 'title_bar' ? ' selected="selected"' : '' , '>title_bar</option>
							<option value="cat_bar"' , $context['TPortal']['boardnews_divheader'] == 'cat_bar' ? ' selected="selected"' : '' , '>cat_bar</option>
							<option value="tp_half21"' , $context['TPortal']['boardnews_divheader'] == 'tp_half21' ? ' selected="selected"' : '' , '>tp_half21</option>
						</select>
					</dd>
					<dt>
						<label for="tp_boardnews_headerstyle">' . $txt['tp-boardnews_headerstyle'] . '</label>
					</dt>
					<dd>
						<select id="tp_boardnews_headerstyle" name="tp_boardnews_headerstyle" value="' ,$context['TPortal']['boardnews_headerstyle'], '">
							<option value="titlebg"' , $context['TPortal']['boardnews_headerstyle'] == 'titlebg' ? ' selected="selected"' : '' , '>titlebg</option>
							<option value="catbg"' , $context['TPortal']['boardnews_headerstyle'] == 'catbg' ? ' selected="selected"' : '' , '>catbg</option>
						</select>
					</dd>
					<dt>
						<label for="tp_boardnews_divbody">' . $txt['tp-boardnews_divbody'] . '</label>
					</dt>
					<dd>
						<select id="tp_boardnews_divbody" name="tp_boardnews_divbody" value="' ,$context['TPortal']['boardnews_divbody'], '">
							<option value="windowbg"' , $context['TPortal']['boardnews_divbody'] == 'windowbg' ? ' selected="selected"' : '' , '>windowbg</option>
							<option value="windowbg noup"' , $context['TPortal']['boardnews_divbody'] == 'windowbg noup' ? ' selected="selected"' : '' , '>windowbg+noup</option>
							<option value="roundframe"' , $context['TPortal']['boardnews_divbody'] == 'roundframe' ? ' selected="selected"' : '' , '>roundframe</option>
						</select>
					</dd>
				</dl>
				</details>
				<input type="submit" class="button" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">
			</div>
		</div>
	</form>';
}
// Article Categories page
function template_categories()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language;

	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post" enctype="multipart/form-data" onsubmit="syncTextarea();">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="categories">
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-artcat'] . '</h3></div>
		<p class="information">' , $txt['tp-helpcats'] , '</p>
		<div id="edit-category">
			<table class="table_grid tp-article-category-list">
			<thead>
				<tr class="title_bar">
					<th scope="col">
					<div class="tp_flexrow">
						<div class="tp_catname tpleft">' , $txt['tp-artcat'] , '</div>
						<div class="tp-list-article-count">', $txt['tp-articles'], '</div>
						<div class="tp_catactions">' , $txt['tp-actions'] , '</div>
					</div>
					</th>
				</tr>
			</thead>
			<tbody>';

	if (isset($context['TPortal']['editcats']) && count($context['TPortal']['editcats']) > 0) {
		$alt = true;
		foreach ($context['TPortal']['editcats'] as $c => $cat) {
			$articleCount = (int) ($context['TPortal']['cats_count'][$cat['id']] ?? 0);
			$countLabel = htmlspecialchars($articleCount . ' ' . $txt[$articleCount === 1 ? 'tp-article' : 'tp-articles'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
			echo '
					<tr class="windowbg">
					<td>
						<div class="tp_flexrow">
							<div class="tp_catname">
								<div>' , str_repeat('- ', $cat['indent']) , '
								<a href="' . $scripturl . '?action=tpadmin;sa=categories;cu=' . $cat['id'] . '" title="' . $txt['tp-editcategory'] . '">' , $cat['name'] , '</a>
								</div>
							</div>
							<div class="tp-list-article-count">
								<a class="button floatnone tp-admin-icon-button" href="', $scripturl, '?action=tpadmin;sa=articles;cu=', (int) $cat['id'], '">', $countLabel, '</a>
							</div>
							<div class="tp_catactions tp-list-actions tp-icon-buttons">
								<a class="button floatnone tp-admin-icon-button" href="' . TPArticle::categoryUrl($cat) . '" title="' . $txt['tp-viewcategory'] . '"><img src="' . $settings['tp_images_url'] . '/TPfilter.png" alt="" /></a>
								<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;sa=categories;cu=' . $cat['id'] . '" title="' . $txt['tp-editcategory'] . '"><img src="' . $settings['tp_images_url'] . '/TPconfig_sm.png" alt="" /></a>
								<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;sa=addcategory;child;cu=' . $cat['id'] . ';' . $context['session_var'] . '=' . $context['session_id'] . '" title="' . $txt['tp-addsubcategory'] . '"><img src="' . $settings['tp_images_url'] . '/TPadd.png" alt="" /></a>
								<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;sa=addcategory;copy;cu=' . $cat['id'] . ';' . $context['session_var'] . '=' . $context['session_id'] . '" title="' . $txt['tp-copycategory'] . '"><img src="' . $settings['tp_images_url'] . '/TPcopy.png" alt="" /></a>
								<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;' . $context['session_var'] . '=' . $context['session_id'] . ';catdelete=' . $cat['id'] . '" onclick="javascript:return confirm(\'' . $txt['tp-confirmcat1'] . '  \n' . $txt['tp-confirmcat2'] . '\')"><img title="' . $txt['tp-delete'] . '" src="' . $settings['tp_images_url'] . '/TPdelete2.png" alt="' . $txt['tp-delete'] . '" /></a>
							</div>
						</div>
					</td>
					</tr>';
			$alt = !$alt;
		}
	}
	echo '
				</tbody>
				</table>
		</div>
	</form>';
}

// Edit Article Category Page
function template_editcategory()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language, $smcFunc;

	$mg = $context['TPortal']['editcategory'];
	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="editcategory">
		<input type="hidden" name="tpadmin_form_id" value="' . $mg['id'] . '">
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-editcategory'] . ' ' ,html_entity_decode($mg['value1']), '&nbsp;-&nbsp;<a href="' . TPArticle::categoryUrl($mg) . '">[' . $txt['tp-viewcategory'] . ']</a></h3></div>
		<div id="edit-art-category">
			<div class="windowbg noup">
				<dl class="tp_title settings">
					<dt>
						<label class="tp-strong" for="tp_category_value1">', $txt['tp-name'], '</label>
					</dt>
					<dd>
						<input type="text" id="tp_category_value1" style="max-width:97%;" name="tp_category_value1" value="' , htmlentities($mg['value1']), '" size="50" required>
					</dd>
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-shortnamedesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label class="tp-strong" for="tp_category_value8">', $txt['tp-shortname'], '</label>
					</dt>
					<dd>
						<input type="text" id="tp_category_value8" name="tp_category_value8" value="' , htmlspecialchars((string) ($mg['value8'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE) , '" size="20" ><br><br>
					</dd>
					<dt>
						<label for="tp_category_value2">', $txt['tp-parent'], '</label>
					</dt>
					<dd>
						<select name="tp_category_value2" id="tp_category_value2" style="max-width:100%;">
							<option value="0"' , $mg['value2'] == 0 ? ' selected="selected"' : '' , '>' , $txt['tp-noname'] , '</option>';
	foreach ($context['TPortal']['editcats'] as $b => $parent) {
		if ($parent['id'] != $mg['id']) {
			echo '
							<option value="' . $parent['id'] . '"' , $parent['id'] == $mg['value2'] ? ' selected="selected"' : '' , '>' , str_repeat('-', $parent['indent']) ,' ' , html_entity_decode($parent['name']) , '</option>';
		}
	}
	echo '
						</select>
					</dd>
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-categorysortingdesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_category_sort">', $txt['tp-sorting'], '</label>
					</dt>
					<dd>
						<select name="tp_category_sort" id="tp_category_sort">
							<option value="date"' , isset($mg['sort']) && $mg['sort'] == 'date' ? ' selected="selected"' : '' , '>' , $txt['tp-sortoptions1'] , '</option>
							<option value="author_id"' , isset($mg['sort']) && $mg['sort'] == 'author_id' ? ' selected="selected"' : '' , '>' , $txt['tp-sortoptions2'] , '</option>
							<option value="parse"' , isset($mg['sort']) && $mg['sort'] == 'parse' ? ' selected="selected"' : '' , '>' , $txt['tp-sortoptions3'] , '</option>
							<option value="id"' , isset($mg['sort']) && $mg['sort'] == 'id' ? ' selected="selected"' : '' , '>' , $txt['tp-sortoptions4'] , '</option>
						</select>
						<select name="tp_category_sortorder">
							<option value="desc"' , isset($mg['sortorder']) && $mg['sortorder'] == 'desc' ? ' selected="selected"' : '' , '>' , $txt['tp-sortdirection1'] , '</option>
							<option value="asc"' , isset($mg['sortorder']) && $mg['sortorder'] == 'asc' ? ' selected="selected"' : '' , '>' , $txt['tp-sortdirection2'] , '</option>
						</select>
					</dd>
					<dt>
						<label for="tp_category_articlecount">', $txt['tp-articlecount'], '</label>
					</dt>
					<dd>
						<input type="number" id="tp_category_articlecount" name="tp_category_articlecount" value="' , empty($mg['articlecount']) ? $context['TPortal']['frontpage_limit'] : $mg['articlecount']  , '" class="tp_compact_input">
					</dd>
					<dt>
						<label for="tp_category_showchild">', $txt['tp-showchilds'], '</label>
					</dt>
					<dd>
						<input type="checkbox" name="tp_category_showchild" id="tp_category_showchild" value="1"', !empty($mg['showchild']) ? ' checked' : '', '>
					</dd>
				</dl>
				<input type="submit" class="button floatnone" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">
				<hr>
				<details class="tp_form_section" data-tp-section="article-category:appearance">
					<summary>', $txt['tp-appearance'], '</summary>';
	echo '
					<span class="tp-strong">', $txt['tp-catlayouts'], '</span>
					<div class="tp_layout_previews tp_page_layout_previews">';
	foreach (['A', 'B', 'C', 'D'] as $index => $label) {
		$value = $index + 1;
		echo '
						<label>
							<span>
								<input type="radio" name="tp_category_layout" id="tp_category_layout', $value, '" value="', $value, '"', $mg['layout'] == $value ? ' checked' : '', '>
								', $label, '
							</span>
							<img src="', $settings['tp_images_url'], '/edit_art_cat_', strtolower($label), '.png" alt="">
						</label>';
	}
	echo '
					</div>
					<span class="tp-strong">', $txt['tp-articlelayouts'], '</span>
					<div class="tp_layout_previews">';
	foreach ($context['TPortal']['admin_layoutboxes'] as $box) {
		echo '
						<label>
							<span>
								<input type="radio" name="tp_category_catlayout" id="tp_category_catlayout', $box['value'], '" value="', $box['value'], '"', $mg['catlayout'] == $box['value'] ? ' checked' : '', '>
								', $box['label'], '
							</span>
							<img src="', $settings['tp_images_url'], '/TPcatlayout', $box['value'], '.png" alt="">
						</label>';
	}
	echo '
					</div>';

	if (allowedTo('admin_forum')) {
		if (empty($mg['value9'])) {
			$mg['value9'] = '
<div class="tp_article">
	<div class="cat_bar">
		<h3 class="catbg">{article_title}</h3>
	</div>
	<div class="windowbg">
		<div class="tp_article_info">
			{article_avatar}
			{article_options}
			{article_category}
			{article_date}
			{article_author}
			{article_views}
			{article_rating}
		</div>
		{article_text}
		{article_moreauthor}
		{article_morelinks}
		{article_comments}
	</div>
</div>';
		}
		echo '
					<h4>
					<a href="', $scripturl, '?action=helpadmin;help=reset_custom_template_layoutdesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a>', $txt['reset_custom_template_layout'] ,'</h4>
					<textarea class="tp_customlayout" name="tp_category_value9">' . htmlspecialchars((string) $mg['value9'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</textarea><br><br>';
	}
	echo '
				<dl class="tp_title settings">
					<dt>
						<span class="tp-strong">', $txt['tp-panels'], '</span>
					</dt>
					<dt>
						<label for="tp_category_leftpanel">', $txt['tp-displayleftpanel'], '</label> 
					</dt>
					<dd>
						' . (($context['TPortal']['adminleftpanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_category_leftpanel" name="tp_category_leftpanel" value="1"' . (!empty($mg['leftpanel']) ? ' checked="checked"' : '') . ' />') . '
					</dd>
					<dt>
						<label for="tp_category_rightpanel">', $txt['tp-displayrightpanel'], '</label>
					</dt>
					<dd>
						' . (($context['TPortal']['adminrightpanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_category_rightpanel" name="tp_category_rightpanel" value="1"' . (!empty($mg['rightpanel']) ? ' checked="checked"' : '') . ' />') . '
					</dd>
					<dt>
						<label for="tp_category_toppanel">', $txt['tp-displaytoppanel'], '</label>
					</dt>
					<dd>
						' . (($context['TPortal']['admintoppanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_category_toppanel" name="tp_category_toppanel" value="1"' . (!empty($mg['toppanel']) ? ' checked="checked"' : '') . ' />') . '
					</dd>
					<dt>
						<label for="tp_category_centerpanel">', $txt['tp-displaycenterpanel'], '</label>
					</dt>
					<dd>
						' . (($context['TPortal']['admincenterpanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_category_centerpanel" name="tp_category_centerpanel" value="1"' . (!empty($mg['centerpanel']) ? ' checked="checked"' : '') . ' />') . '
					</dd>
					<dt>
						<label for="tp_category_lowerpanel">', $txt['tp-displaylowerpanel'], '</label>
					</dt>
					<dd>
						' . (($context['TPortal']['adminlowerpanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_category_lowerpanel" name="tp_category_lowerpanel" value="1"' . (!empty($mg['lowerpanel']) ? ' checked="checked"' : '') . ' />') . '
					</dd>
					<dt>
						<label for="tp_category_bottompanel">', $txt['tp-displaybottompanel'], '</label>
					</dt>
					<dd>
						' . (($context['TPortal']['adminbottompanel'] !== '1') ? ' ' . $txt['tp-paneloff'] . '' : '<input type="checkbox" id="tp_category_bottompanel" name="tp_category_bottompanel" value="1"' . (!empty($mg['bottompanel']) ? ' checked="checked"' : '') . ' />') . '
					</dd>
				</dl>
				</details>
				<details class="tp_form_section" data-tp-section="article-category:visibility">
					<summary>', $txt['tp-block-section-visibility'], '</summary>
				<dl class="tp_title settings">
					<dt>
						' . $txt['tp-allowedgroups'] . '
					</dt>
					<dd>
						<div class="tp_largelist2">';
	// loop through and set membergroups
	$tg = explode(',', $mg['value3']);
	foreach ($context['TPmembergroups'] as $g) {
		if ($g['posts'] == '-1' && $g['id'] != '1') {
			echo '<input name="tp_category_group_' . $g['id'] . '" id="' . $g['name'] . '" type="checkbox" value="' . $mg['id'] . '"';
			if (in_array($g['id'], $tg)) {
				echo ' checked';
			}
			echo '><label for="' . $g['name'] . '"> ' . $g['name'] . ' </label><br>';
		}
	}
	// if none is chosen, have a control value
	echo '
						</div><br>
						<input type="checkbox" id="tp_catgroup-2" onclick="invertAll(this, this.form, \'tp_category_group\');" /><label for="tp_catgroup-2"> ' . $txt['tp-checkall'] . '</label>
						<input type="hidden" name="tp_catgroup-2" value="' . $mg['id'] . '">
					</dd>
				</dl>
				</details>
				<input type="submit" class="button" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">
			</div>
		</div>
	</form>';
}

// Add category Page
function template_addcategory()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language;

	if (isset($_GET['cu']) && is_numeric($_GET['cu'])) {
		$currcat = $_GET['cu'];
	}

	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="addcategory">
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-artcat'] . ' - ' . $txt['tp-addcategory'] . '</h3></div>
		<p class="information">' , $txt['tp-helpaddcategory'] , '</p>
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-addcategory'] . '</h3></div>
		<div id="new-category">
			<div class="windowbg noup ">
				<dl class="tp_title settings">
					<dt>
						<label class="tp-strong" for="tp_cat_name">' . $txt['tp-name'] . '</label>
					</dt>
					<dd>
						<input type="text" id="tp_cat_name" style="max-width:97%;" name="tp_cat_name" value="" size="50" required>
					</dd>
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-shortnamedesc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label class="tp-strong" for="tp_cat_shortname">', $txt['tp-shortname'], '</label>
					</dt>
					<dd>
						<input type="text" id="tp_cat_shortname" name="tp_cat_shortname" value="" size="20" ><br><br>
					</dd>
					<dt>
						<label for="tp_cat_parent">' . $txt['tp-parent'] . '</label>
					</dt>
					<dd>
						<select size="1" name="tp_cat_parent" id="tp_cat_parent">
							<option value="0">' . $txt['tp-none2'] . '</option>';
	if (isset($context['TPortal']['editcats'])) {
		foreach ($context['TPortal']['editcats'] as $s => $submg) {
			echo '
							<option value="' . $submg['id'] . '"' , isset($currcat) && $submg['id'] == $currcat ? ' selected="selected"' : '' , '>' . str_repeat('-', $submg['indent']) . ' ' . $submg['name'] . '</option>';
		}
	}
	echo '
						</select><input type="hidden" name="newcategory" value="1">
					</dd>
				</dl>
				<input type="submit" class="button" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">
			</div>
		</div>
	</form>';
}

// Category List Page
function template_clist()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language;

	echo '
	<form  accept-charset="', $context['character_set'], '" name="TPadmin" action="' . $scripturl . '?action=tpadmin" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="clist">
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-artcat'] . ' - ' . $txt['tp-tabs11'] . '</h3></div>
		<p class="information">' , $txt['tp-helpclist'] , '</p>
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-tabs11'] . '</h3></div>
		<div id="clist">
			<div class="windowbg noup">
				<p class="tp-strong">' . $txt['tp-clist'] . '</p>';

	$clist = explode(',', $context['TPortal']['cat_list']);
	echo '
					<input type="hidden" name="tp_clist-1" value="-1">';
	foreach ($context['TPortal']['catnames'] as $ta => $val) {
		echo '
					<input type="checkbox" name="tp_clist' . $ta . '" value="' . $ta . '"';
		if (in_array($ta, $clist)) {
			echo ' checked';
		}
		echo '>  ' . html_entity_decode($val) . '<br>';
	}
	echo '
					<br><input type="checkbox" id="invertall" onclick="invertAll(this, this.form, \'tp_clist\');" />  ' . $txt['tp-checkall'] . '
				<input type="submit" class="button" name="send" value="' . $txt['tp-send'] . '">
			</div>
		</div>
	</form>';
}

// Articles page
function template_articles()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language;

	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post" enctype="multipart/form-data" onsubmit="syncTextarea();">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="articles">
		<div class="cat_bar"><h3 class="catbg">' , !empty($context['TPortal']['categoryNAME']) ? sprintf($txt['tp-articles-in-category'], htmlspecialchars($context['TPortal']['categoryNAME'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)) : $txt['tp-articles'] ,  '</h3></div>
		<div id="edit-articles">
		<p class="information">' , empty($context['TPortal']['categoryNAME']) ? $txt['tp-helparticles'] : $txt['tp-helparticles2'] , '</p>';

	if (isset($context['TPortal']['cats']) && count($context['TPortal']['cats']) > 0) {
		echo '
		<table class="table_grid tp_admin tp-article-category-list">
		<thead>
			<tr class="title_bar">
				<th scope="col">
				<div class="tp_flexrow">
					<div class="tp_catname tpleft">' , $txt['tp-artcat'] , '</div>
					<div class="tp-list-article-count">', $txt['tp-articles'], '</div>
					<div class="tp_artactions">' , $txt['tp-actions'] , '</div>
				</div>
				</th>
			</tr>
		</thead>
		<tbody>';
		$alt = true;
		foreach ($context['TPortal']['cats'] as $c => $cat) {
			$articleCount = (int) ($context['TPortal']['cats_count'][$cat['id']] ?? 0);
			$countLabel = htmlspecialchars($articleCount . ' ' . $txt[$articleCount === 1 ? 'tp-article' : 'tp-articles'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
			echo '
					<tr class="windowbg">
					<td>
					<div class="tp_flexrow">
						<div class="tp_catname">
							<div>' , (!empty($cat['indent']) ? str_repeat('- ', $cat['indent']) : '') , '
								<a href="' . $scripturl . '?action=tpadmin;sa=articles;cu=' . $cat['id'] . '" title="' . $txt['tp-articleoptions12'] . '">' , $cat['name'] , '</a>
							</div>
						</div>
						<div class="tp-list-article-count">
							<a class="button floatnone tp-admin-icon-button" href="', $scripturl, '?action=tpadmin;sa=articles;cu=', (int) $cat['id'], '">', $countLabel, '</a>
						</div>
						<div class="tp_artactions tp-list-actions tp-icon-buttons">
							<a class="button floatnone tp-admin-icon-button" href="' . TPArticle::categoryUrl($cat) . '" title="' . $txt['tp-viewcategory'] . '"><img src="' . $settings['tp_images_url'] . '/TPfilter.png" alt="" /></a>
							<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;sa=categories;cu=' . $cat['id'] . ';' . $context['session_var'] . '=' . $context['session_id'] . '" title="' . $txt['tp-editcategory'] . '"><img src="' . $settings['tp_images_url'] . '/TPconfig_sm.png" alt="" /></a>
						</div>
					</div>
					</td>
					</tr>';
			$alt = !$alt;
		}
		echo '
		</tbody>
	</table><br>';
	}
	// Articles in category Page
	if (isset($context['TPortal']['arts'])) {
		echo '
	<table class="table_grid tp_admin tp-article-list">
		<thead>
			<tr class="title_bar">
				<th scope="col" class="tp-table-outer-cell">
				<div class="tp_admflexbox">
				<div class="tp_admfirst">
					<div class="tp_pos tp-table-cell">' , '<a title="' . $txt['tp-sort-on-position'] . '" href="' . $context['TPortal']['article_sort_urls']['parse'] . '">' , $txt['tp-pos'], tp_template_sort_indicator($context['TPortal']['sort'] == 'parse', $context['TPortal']['sort_ascending']), '</a></div>
					<div class="tp_name float-items tp-table-cell">' , '<a title="' . $txt['tp-sort-on-subject'] . '" href="' . $context['TPortal']['article_sort_urls']['subject'] . '">' , $txt['tp-title'], tp_template_sort_indicator($context['TPortal']['sort'] == 'subject', $context['TPortal']['sort_ascending']), '</a></div>
					<div class="tp_author title-admin-area float-items tp-table-cell"> ' , '<a title="' . $txt['tp-sort-on-author'] . '" href="' . $context['TPortal']['article_sort_urls']['author_id'] . '">' , $txt['tp-author'], tp_template_sort_indicator($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']), '</a></div>
					<div class="tp_date title-admin-area float-items tp-table-cell"> ' , '<a title="' . $txt['tp-sort-on-date'] . '" href="' . $context['TPortal']['article_sort_urls']['date'] . '">' , $txt['tp-date'], tp_template_sort_indicator($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']), '</a></div>
					<div class="tp_articleopts title-admin-area float-items tpcenter tp-table-cell">', $txt['tp-actions'], '</div>
					<div class="tp_arttype title-admin-area float-items tp-table-cell"> ' , '<a title="' . $txt['tp-sort-on-type'] . '" href="' . $context['TPortal']['article_sort_urls']['type'] . '">' , $txt['tp-type'], tp_template_sort_indicator($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']), '</a></div>
					<div class="tp_artdel title-admin-area float-items tpcenter tp-table-cell"></div>
					<p class="clearthefloat"></p>
				</div>
				</th>
			</tr>
		</thead>
		<tbody> ';
		foreach ($context['TPortal']['arts'] as $a => $alink) {
			$alink['pos'] = $alink['pos'] == '' ? 0 : $alink['pos'];
			$catty = $alink['category'];
			if ($alink['approved'] == '1') {
				$class = 'windowbg';
			}
			else {
				$class = 'windowbg sticky';
			}

			echo '
			<tr class="' . $class . '">
			<td class="tp-table-outer-cell">
				<div class="tp_admflexbox">
					<div class="tp_admfirst">
						<div class="tp_pos tp-table-cell">
							<a name="article' . $alink['id'] . '"></a><input type="number" value="' . $alink['pos'] . '" name="tp_article_pos' . $alink['id'] . '" style="width: 5em" />
						</div>
						<div class="tp_name float-items tp-table-cell">
							' , $alink['locked'] == 0 ? '<a href="' . $scripturl . '?action=tpadmin;sa=editarticle;article=' . $alink['id'] . '">' . $alink['subject_html'] . '</a>' : '<img title="' . $txt['tp-islocked'] . '" src="' . $settings['tp_images_url'] . '/TPlock1.png" alt="' . $txt['tp-islocked'] . '"  />&nbsp;' . $alink['subject_html'] , '
						</div>
					</div>
					<div class="tp_admlast">
						<a href="" class="clickme" aria-expanded="false">' . $txt['tp-more'] . '</a>
						<div class="box">
							<div class="tp_author fullwidth-on-res-layout float-items tp-table-cell">
								<div class="show-on-responsive"> ' , '<a title="' . $txt['tp-sort-on-author'] . '" href="' . $context['TPortal']['article_sort_urls']['author_id'] . '">' , $txt['tp-author'], tp_template_sort_indicator($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']), '</a>
								</div>
								<div class="size-on-responsive"><a href="' . $scripturl . '?action=profile;u=' , $alink['author_id'], '">' . $alink['author'] . '</a>
								</div>
							</div>
							<div class="tp_date fullwidth-on-res-layout float-items tp-table-cell">
								<div class="show-on-responsive"> ' , '<a title="' . $txt['tp-sort-on-date'] . '" href="' . $context['TPortal']['article_sort_urls']['date'] . '">' , $txt['tp-date'], tp_template_sort_indicator($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']), '</a>
								</div>
								<div class="size-on-responsive">' , timeformat($alink['date'], get_date_or_time_format('date')) , '</div>
							</div>
							<div class="tp_articleopts fullwidth-on-res-layout float-items tp-table-cell">
								<div class="show-on-responsive">' . $txt['tp-actions'] . '</div>
';
			template_article_action_buttons($alink);
			echo '
							</div>
							<div class="tp_arttype fullwidth-on-res-layout float-items tp-table-cell">
								<div class="show-on-responsive">
								' , '<a title="' . $txt['tp-sort-on-type'] . '" href="' . $context['TPortal']['article_sort_urls']['type'] . '">' , $txt['tp-type'], tp_template_sort_indicator($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']), '</a>
								</div>
								<div style="text-transform:uppercase;">' , empty($alink['type']) ? 'html' : $alink['type'] , '</div>
							</div>
							<div class="tp_artdel fullwidth-on-res-layout float-items tpcenter tp-table-cell">
								<div class="show-on-responsive">' . $txt['tp-delete'] . '</div>
								';
								if (strtolower(trim((string) $alink['type'])) !== 'php' || allowedTo('admin_forum')) {
									echo '
								<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;' . $context['session_var'] . '=' . $context['session_id'] . ';artdelete=' . $alink['id'] , !empty($_GET['cu']) ? ';cu=' . $_GET['cu'] : '' , '" onclick="javascript:return confirm(\'' . $txt['tp-articleconfirmdelete'] . '\')">
								<img title="' . $txt['tp-delete'] . '" src="' . $settings['tp_images_url'] . '/TPdelete2.png" alt="' . $txt['tp-delete'] . '"  /></a>';
								}
								echo '
							</div>
							<p class="clearthefloat"></p>
						</div>
					</div>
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
						<a href="#top" class="button floatnone" id="bot">', $txt['go_up'], '</a>
						' . $context['TPortal']['pageindex'] . '
					</div>
				</div>';
		}
		echo '
			<input type="submit" class="button" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">
			<input type="hidden" name="tpadmin_form_category" value="' . $catty . '">';
	}
	else 
		if (!empty($context['TPortal']['categoryNAME'])) {
			echo '
				<div class="noticebox">' . $txt['tp-noarticlesfound'] . '</div>';
			}
	echo '
		</div>
	</form>';
}

function template_article_action_buttons(array $alink)
{
	global $settings, $scripturl, $txt;

	echo '
	<div class="size-on-responsive tp-icon-buttons">
		<button type="button" class="button floatnone tp-admin-icon-button"><img class="toggleActive tp_cursor_pointer" id="artActive' . $alink['id'] . '" title="' . $txt['tp-activate'] . '" src="' . $settings['tp_images_url'] . '/TPactive' , $alink['off'] == '1' ? '1' : '2' , '.png" alt="' . $txt['tp-activate'] . '"  /></button>
		<a class="button floatnone tp-admin-icon-button" href="',$scripturl, '?page=',TPArticle::articleParameter($alink),'"><img title="' . $txt['tp-viewarticle'] . '" src="' . $settings['tp_images_url'] . '/TPfilter.png" alt="' . $txt['tp-viewarticle'] . '" /></a>
		' , $alink['locked'] == 0 ?
		'<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;sa=editarticle;article=' . $alink['id'] . '"><img title="' . $txt['tp-edit'] . '" src="' . $settings['tp_images_url'] . '/TPconfig_sm.png" alt="' . $txt['tp-edit'] . '"  /></a>' : '<button type="button" class="button floatnone tp-admin-icon-button" disabled><img title="' . $txt['tp-islocked'] . '" src="' . $settings['tp_images_url'] . '/TPconfig_sm2.png" alt="' . $txt['tp-islocked'] . '"  /></button>' , '
		<button type="button" class="button floatnone tp-admin-icon-button"><img class="toggleSticky tp_cursor_pointer" id="artSticky' . $alink['id'] . '" title="' . $txt['tp-setsticky'] . '" src="' . $settings['tp_images_url'] . '/TPsticky' , $alink['sticky'] == '1' ? '1' : '2' , '.png" alt="' . $txt['tp-setsticky'] . '"  /></button>
		<button type="button" class="button floatnone tp-admin-icon-button"><img class="toggleLock tp_cursor_pointer" id="artLock' . $alink['id'] . '" title="' . $txt['tp-setlock'] . '" src="' . $settings['tp_images_url'] . '/TPlock' , $alink['locked'] == '1' ? '1' : '2' , '.png" alt="' . $txt['tp-setlock'] . '"  /></button>
		<button type="button" class="button floatnone tp-admin-icon-button"><img class="toggleFront tp_cursor_pointer" id="artFront' . $alink['id'] . '" title="' . $txt['tp-setfrontpage'] . '" src="' . $settings['tp_images_url'] . '/TPfront' , $alink['frontpage'] == '1' ? '' : '2' , '.png" alt="' . $txt['tp-setfrontpage'] . '"  /></button>
		<button type="button" class="button floatnone tp-admin-icon-button"><img class="toggleFeatured tp_cursor_pointer" id="artFeatured' . $alink['id'] . '" title="' . $txt['tp-featured'] . '" src="' . $settings['tp_images_url'] . '/TPflag' , $alink['featured'] == '1' ? '' : '2' , '.png" alt="' . $txt['tp-featured'] . '"  /></button>
	</div>';
}

// Uncategorized articles Page
function template_strays()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language;

	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post" enctype="multipart/form-data" onsubmit="syncTextarea();">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="strays">
		<div class="cat_bar"><h3 class="catbg">' , $txt['tp-articles'] , ' - ' . $txt['tp-uncategorised'] . '</h3></div>
		<p class="information">' , $txt['tp-helpstrays'] , '</p>';

	if (isset($context['TPortal']['arts_nocat'])) {
		echo '
			<div id="uncategorized">
				<table class="table_grid tp_admin tp-article-list">
				<thead>
					<tr class="title_bar">
						<th scope="col" class="tp-table-outer-cell">
						<div class="tp_admflexbox">
							<div class="tp_admfirst">
								<div class="tp_pos tp-table-cell">' . $txt['tp-select'] . '</div>
								<div class="tp_name tp-table-cell">' , '<a title="' . $txt['tp-sort-on-subject'] . '" href="' . $scripturl . '?action=tpadmin;sa=strays;sort=subject' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'subject', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-title'], tp_template_sort_indicator($context['TPortal']['sort'] == 'subject', $context['TPortal']['sort_ascending']), '</a></div>
								<div class="tp_author title-admin-area tp-table-cell"> ' , '<a title="' . $txt['tp-sort-on-author'] . '" href="' . $scripturl . '?action=tpadmin;sa=strays;sort=author_id' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-author'], tp_template_sort_indicator($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']), '</a></div>
								<div class="tp_date title-admin-area tp-table-cell"> ' , '<a title="' . $txt['tp-sort-on-date'] . '" href="' . $scripturl . '?action=tpadmin;sa=strays;sort=date' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-date'], tp_template_sort_indicator($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']), '</a></div>
								<div class="tp_articleopts title-admin-area tpcenter tp-table-cell">' . $txt['tp-actions'] . '</div>
								<div class="tp_arttype title-admin-area float-items tp-table-cell"> ' , '<a title="' . $txt['tp-sort-on-type'] . '" href="' . $scripturl . '?action=tpadmin;sa=strays;sort=type' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-type'], tp_template_sort_indicator($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']), '</a></div>
								<div class="tp_artdel title-admin-area tpcenter tp-table-cell"></div>
							</div>
						</div>
						</th>
					</tr>
				</thead>
				<tbody>';

		foreach ($context['TPortal']['arts_nocat'] as $a => $alink) {
			$alink['pos'] = $alink['pos'] == '' ? 0 : $alink['pos'];
			$catty = $alink['category'];
			if ($alink['approved'] == '1') {
				$class = 'windowbg';
			}
			else {
				$class = 'windowbg sticky';
			}
			echo '
					<tr class="' . $class . '">
					<td class="tp-table-outer-cell">
						<div class="tp_admflexbox">
							<div class="tp_admfirst">
								<div class="tp_pos tp-table-cell">
									<input type="checkbox" name="tp_article_stray' . $alink['id'] . '" value="1"  />&nbsp;&nbsp;
								</div>
								<div class="tp_name tp-table-cell">
									' , $alink['locked'] == 0 ? '<a href="' . $scripturl . '?action=tpadmin;sa=editarticle;article=' . $alink['id'] . '">' . (!empty($alink['subject_html']) ? $alink['subject_html'] : $txt['tp-noname']) . '</a>' : '<img title="' . $txt['tp-islocked'] . '" src="' . $settings['tp_images_url'] . '/TPlock1.png" alt="' . $txt['tp-islocked'] . '"  />&nbsp;' . (!empty($alink['subject_html']) ? $alink['subject_html'] : $txt['tp-noname']) , '
								</div>
							</div>
							<div class="tp_admlast">
								<a href="" class="clickme" aria-expanded="false">' . $txt['tp-more'] . '</a>
								<div class="box">
									<div class="tp_author fullwidth-on-res-layout float-items tp-table-cell">
										<div class="show-on-responsive">
											' , '<a title="' . $txt['tp-sort-on-author'] . '" href="' . $scripturl . '?action=tpadmin;sa=strays;sort=author_id' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-author'], tp_template_sort_indicator($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']), '</a>
										</div>
										<div class="size-on-responsive">
											<a href="' . $scripturl . '?action=profile;u=' , $alink['author_id'], '">' . $alink['author'] . '</a>
										</div>
									</div>
									<div class="tp_date fullwidth-on-res-layout float-items tp-table-cell">
										<div class="show-on-responsive">
											' , '<a title="' . $txt['tp-sort-on-date'] . '" href="' . $scripturl . '?action=tpadmin;sa=strays;sort=date' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-date'], tp_template_sort_indicator($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']), '</a>
										</div>
										<div class="size-on-responsive">' , timeformat($alink['date'], get_date_or_time_format('date')) , '</div>
									</div>
									<div class="tp_articleopts fullwidth-on-res-layout float-items tp-table-cell">
										<div class="show-on-responsive">' . $txt['tp-actions'] . '</div>
';
			template_article_action_buttons($alink);
			echo '
									</div>
									<div class="tp_arttype fullwidth-on-res-layout float-items tp-table-cell" >
										<div class="show-on-responsive">
										' , '<a title="' . $txt['tp-sort-on-type'] . '" href="' . $scripturl . '?action=tpadmin;sa=strays;sort=type' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-type'], tp_template_sort_indicator($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']), '</a>
										</div>
										<div style="text-transform:uppercase;">' , empty($alink['type']) ? 'html' : $alink['type'] , '</div>
									</div>
									<div class="tp_artdel fullwidth-on-res-layout float-items tpcenter tp-table-cell">
										<div class="show-on-responsive">' . $txt['tp-delete'] . '</div>
										';
										if (strtolower(trim((string) $alink['type'])) !== 'php' || allowedTo('admin_forum')) {
											echo '
										<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;cu=-1;' . $context['session_var'] . '=' . $context['session_id'] . ';artdelete=' . $alink['id'] . '" onclick="javascript:return confirm(\'' . $txt['tp-articleconfirmdelete'] . '\')">
										<img title="' . $txt['tp-delete'] . '" src="' . $settings['tp_images_url'] . '/TPdelete2.png" alt="' . $txt['tp-delete'] . '"  /></a>';
										}
										echo '
									</div>
									<p class="clearthefloat"></p>
								</div>
							</div>
						</div>
					</td>
					</tr>';
		}
		echo '
					</tbody>
					</table>
					<div class="padding-div"><input type="checkbox" id="toggleoptions" onclick="invertAll(this, this.form, \'tp_article_stray\');" /><label for="toggleoptions">', $txt['tp-checkall'], '</label></div>';
			if (!empty($context['TPortal']['pageindex'])) {
				echo '
				<div class="pagesection">
					<div class="pagelinks floatleft">
							<a href="#top" class="button floatnone" id="bot">', $txt['go_up'], '</a>
							' . $context['TPortal']['pageindex'] . '
					</div>
				</div>';
			}
		echo '
				</div>';

		if (isset($context['TPortal']['allcats'])) {
			echo '
				<hr>
				<dl class="tp_title settings">
					<dt>
						<select name="tp_article_cat">
							<option value="0">' . $txt['tp-createnew'] . '</option>';
			foreach ($context['TPortal']['allcats'] as $submg) {
				echo '
								<option value="' . $submg['id'] . '">',  (isset($submg['indent']) && $submg['indent'] > 1) ? str_repeat('-', ($submg['indent'] - 1)) : '' , ' ' . $txt['tp-assignto'] . $submg['name'] . '</option>';
			}
			echo '
						</select>
					</dt>
					<dd>
						<input name="tp_article_new" size="40" placeholder= "' . $txt['tp-createnewcategory'] . '" value="">
					</dd>
				</dl>';
		}
		echo '
				<input type="submit" class="button" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">';
	}
	else {
		echo '
			<div class="infobox">' . $txt['tp-noarticlesfound'] . '</div>';
	}
	echo '
	</form>';
}

// Article Submissions Page
function template_submission()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language;

	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post" enctype="multipart/form-data" onsubmit="syncTextarea();">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="submission">
		<div class="cat_bar"><h3 class="catbg">' , $txt['tp-articles'] , ' - ' . $txt['tp-submissions'] . '</h3></div>
		<p class="information">' , $txt['tp-helpsubmissions'] , '</p>';

	if (isset($context['TPortal']['arts_submissions'])) {
		echo '
			<div id="submissions">
				<table class="table_grid tp_admin tp-article-list">
					<thead>
						<tr class="title_bar">
							<th scope="col" class="tp-table-outer-cell">
							<div class="tp_admflexbox">
							<div class="tp_admfirst">
								<div class="tp_pos tp-table-cell">' . $txt['tp-select'] . '</div>
								<div class="tp_name tp-table-cell">' , '<a title="' . $txt['tp-sort-on-subject'] . '" href="' . $scripturl . '?action=tpadmin;sa=submission;sort=subject' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'subject', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-title'], tp_template_sort_indicator($context['TPortal']['sort'] == 'subject', $context['TPortal']['sort_ascending']), '</a></div>
								<div class="tp_author title-admin-area float-items tp-table-cell"> ' , '<a title="' . $txt['tp-sort-on-author'] . '" href="' . $scripturl . '?action=tpadmin;sa=submission;sort=author_id' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-author'], tp_template_sort_indicator($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']), '</a></div>
								<div class="tp_date title-admin-area float-items tp-table-cell"> ' , '<a title="' . $txt['tp-sort-on-date'] . '" href="' . $scripturl . '?action=tpadmin;sa=submission;sort=date' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-date'], tp_template_sort_indicator($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']), '</a></div>
								<div class="tp_articleopts title-admin-area tpcenter tp-table-cell">' . $txt['tp-actions'] . '</div>
								<div class="tp_arttype title-admin-area float-items tp-table-cell"> ' , '<a title="' . $txt['tp-sort-on-type'] . '" href="' . $scripturl . '?action=tpadmin;sa=submission;sort=type' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-type'], tp_template_sort_indicator($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']), '</a></div>
								<div class="tp_artdel title-admin-area float-items tpcenter tp-table-cell"></div>
								<p class="clearthefloat"></p>
							</th>
						</tr>
					</thead>
					<tbody>';

		foreach ($context['TPortal']['arts_submissions'] as $a => $alink) {
			$alink['pos'] = $alink['pos'] == '' ? 0 : $alink['pos'];
			$catty = $alink['category'];

			echo '
						<tr class="windowbg">
						<td class="tp-table-outer-cell">
							<div class="tp_admflexbox">
								<div class="tp_admfirst">
									<div class="tp_pos tp-table-cell">
										<input type="checkbox" name="tp_article_submission' . $alink['id'] . '" value="1"  />
									</div>
									<div class="tp_name tp-table-cell">
										' , $alink['locked'] == 0 ? '<a href="' . $scripturl . '?action=tpadmin;sa=editarticle;article=' . $alink['id'] . '"> ' . (!empty($alink['subject_html']) ? $alink['subject_html'] : $txt['tp-noname']) . '</a>' : '<img title="' . $txt['tp-islocked'] . '" src="' . $settings['tp_images_url'] . '/TPlock1.png" alt="' . $txt['tp-islocked'] . '"  />&nbsp;' . (!empty($alink['subject_html']) ? $alink['subject_html'] : $txt['tp-noname']) , '
									</div>
								</div>
								<div class="tp_admlast">
									<a href="" class="clickme" aria-expanded="false">' . $txt['tp-more'] . '</a>
									<div class="box">
										<div class="tp_author fullwidth-on-res-layout float-items tp-table-cell">
											<div class="show-on-responsive"> ' , '<a title="' . $txt['tp-sort-on-author'] . '" href="' . $scripturl . '?action=tpadmin;sa=submission;sort=author_id' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-author'], tp_template_sort_indicator($context['TPortal']['sort'] == 'author_id', $context['TPortal']['sort_ascending']), '</a></div>
											<div class="size-on-responsive"><a href="' . $scripturl . '?action=profile;u=' , $alink['author_id'], '">' . $alink['author'] . '</a></div>
										</div>
										<div class="tp_date fullwidth-on-res-layout float-items tp-table-cell">
											<div class="show-on-responsive"> ' , '<a title="' . $txt['tp-sort-on-date'] . '" href="' . $scripturl . '?action=tpadmin;sa=submission;sort=date' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-date'], tp_template_sort_indicator($context['TPortal']['sort'] == 'date', $context['TPortal']['sort_ascending']), '</a></div>
											<div class="size-on-responsive">' , timeformat($alink['date'], get_date_or_time_format('date')) , '</div>
										</div>
										<div class="tp_articleopts fullwidth-on-res-layout float-items tp-table-cell">
											<div class="show-on-responsive">' . $txt['tp-actions'] . '</div>
';
			template_article_action_buttons($alink);
			echo '
										</div>
										<div class="tp_arttype fullwidth-on-res-layout float-items tp-table-cell">
											<div class="show-on-responsive"> ' , '<a title="' . $txt['tp-sort-on-type'] . '" href="' . $scripturl . '?action=tpadmin;sa=submission;sort=type' . tp_template_next_sort_direction($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']) . '">' , $txt['tp-type'], tp_template_sort_indicator($context['TPortal']['sort'] == 'type', $context['TPortal']['sort_ascending']), '</a></div>
											<div style="text-transform:uppercase;">' , empty($alink['type']) ? 'html' : $alink['type'] , '</div>
										</div>
										<div class="tp_artdel fullwidth-on-res-layout float-items tpcenter tp-table-cell">
											<div class="show-on-responsive">' . $txt['tp-delete'] . '</div>
											';
											if (strtolower(trim((string) $alink['type'])) !== 'php' || allowedTo('admin_forum')) {
												echo '
											<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;cu=-1;' . $context['session_var'] . '=' . $context['session_id'] . ';artdelete=' . $alink['id'] . '" onclick="javascript:return confirm(\'' . $txt['tp-articleconfirmdelete'] . '\')">
											<img title="' . $txt['tp-delete'] . '" src="' . $settings['tp_images_url'] . '/TPdelete2.png" alt="' . $txt['tp-delete'] . '"  /></a>';
											}
											echo '
										</div>
										<p class="clearthefloat"></p>
									</div>
								</div>
							</div>
						</td>
						</tr>';
		}
		echo '
					</tbody>
				</table>
				<div class="padding-div"><input type="checkbox" id="toggleoptions" onclick="invertAll(this, this.form, \'tp_article_submission\');" /><label for="toggleoptions">', $txt['tp-checkall'], '</label></div>';

			if (!empty($context['TPortal']['pageindex'])) {
				echo '
				<div class="pagesection">
					<div class="pagelinks floatleft">
							<a href="#top" class="button floatnone" id="bot">', $txt['go_up'], '</a>
							' . $context['TPortal']['pageindex'] . '
					</div>
				</div>';
			}

		if (isset($context['TPortal']['allcats'])) {
			echo '
				<hr>
				<dl class="tp_title settings">
					<dt>
					<select name="tp_article_cat">
						<option value="0">' . $txt['tp-createnew2'] . '</option>';
			foreach ($context['TPortal']['allcats'] as $submg) {
				echo '
						<option value="' . $submg['id'] . '">' . $txt['tp-approveto'] . $submg['name'] . '</option>';
			}
			echo '
					</select>
					</dt>
					<dd>
					<input name="tp_article_new" value="" size="40" placeholder= "' . $txt['tp-createnewcategory'] . '">
					</dd>
				</dl>';
		}
		echo '
				<input type="submit" class="button" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">
			</div>';
	}
	else {
		echo '
			<div class="infobox">' . $txt['tp-nosubmissions'] . '</div>';
	}

	echo '
	</form>';
}

// Article Settings Page
function template_artsettings()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language, $date;

	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input  type="hidden"name="tpadmin_form" value="artsettings">
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-artsettings'] . '</h3></div>
		<p class="information">' , $txt['tp-helpartsettings'] , '</p>
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-settings'] . '</h3></div>
		<div id="article-settings">
			<div class="windowbg noup">
				<dl class="settings">
					<dt>
						<label for="tp_use_wysiwyg">', $txt['tp-usewysiwyg'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_use_wysiwyg" name="tp_use_wysiwyg" value="1" ' , $context['TPortal']['use_wysiwyg'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_editorheight">', $txt['tp-editorheight'], '</label>
					</dt>
					<dd>
						<input type="number" id="tp_editorheight" name="tp_editorheight" value="' , $context['TPortal']['editorheight'] , '" class="tp_compact_input" min="200" />
					</dd>
					<dt>
						<label for="tp_use_dragdrop">', $txt['tp-usedragdrop'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_use_dragdrop" name="tp_use_dragdrop" value="1" ' , $context['TPortal']['use_dragdrop'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_imagemaxsize">' . $txt['tp-imagemaxsize'] . '</label>
					</dt>
					<dd>
						<input type="number" name="tp_image_max_size" id="tp_imagemaxsize" value="' . $context['TPortal']['image_max_size'] . '" class="tp_compact_input" maxlength="4"> ' . $txt['tp-kb'] . '
					</dd>
				</dl>
				<hr>
				<dl class="settings">
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-use-article-scheduling-desc" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_use_article_scheduling">', $txt['tp-use-article-scheduling'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_use_article_scheduling" name="tp_use_article_scheduling" value="1"', \TinyPortal\Article::schedulingEnabled() ? ' checked' : '', '>
					</dd>
				</dl>
				<hr>
				<dl class="settings">
					<dt>
						<label for="tp_articles_divheader">' . $txt['tp-articles_divheader'] . '</label>
					</dt>
					<dd>
						<select id="tp_articles_divheader" name="tp_articles_divheader" value="' ,$context['TPortal']['articles_divheader'], '" >
							<option value="title_bar"' , $context['TPortal']['articles_divheader'] == 'title_bar' ? ' selected="selected"' : '' , '>title_bar</option>
							<option value="cat_bar"' , $context['TPortal']['articles_divheader'] == 'cat_bar' ? ' selected="selected"' : '' , '>cat_bar</option>
							<option value="tp_half21"' , $context['TPortal']['articles_divheader'] == 'tp_half21' ? ' selected="selected"' : '' , '>tp_half21</option>
						</select>
					</dd>
					<dt>
						<label for="tp_articles_headerstyle">' . $txt['tp-articles_headerstyle'] . '</label>
					</dt>
					<dd>
						<select id="tp_articles_headerstyle" name="tp_articles_headerstyle" value="' ,$context['TPortal']['articles_headerstyle'], '">
							<option value="titlebg"' , $context['TPortal']['articles_headerstyle'] == 'titlebg' ? ' selected="selected"' : '' , '>titlebg</option>
							<option value="catbg"' , $context['TPortal']['articles_headerstyle'] == 'catbg' ? ' selected="selected"' : '' , '>catbg</option>
						</select>
					</dd>
					<dt>
						<label for="tp_articles_divbody">' . $txt['tp-articles_divbody'] . '</label>
					</dt>
					<dd>
						<select id="tp_articles_divbody" name="tp_articles_divbody" value="' ,$context['TPortal']['articles_divbody'], '">
							<option value="windowbg"' , $context['TPortal']['articles_divbody'] == 'windowbg' ? ' selected="selected"' : '' , '>windowbg</option>
							<option value="windowbg noup"' , $context['TPortal']['articles_divbody'] == 'windowbg noup' ? ' selected="selected"' : '' , '>windowbg+noup</option>
							<option value="roundframe"' , $context['TPortal']['articles_divbody'] == 'roundframe' ? ' selected="selected"' : '' , '>roundframe</option>
						</select>
					</dd>
				</dl>
				<hr>
				<dl class="settings">
					<dt>
						<label for="tp_hide_editarticle_link">', $txt['tp-hidearticle-link'], '&nbsp;&nbsp;<img src="' . $settings['tp_images_url'] . '/TPedit2.png" alt="" /></label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_hide_editarticle_link" name="tp_hide_editarticle_link" value="1" ' , $context['TPortal']['hide_editarticle_link'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_print_articles">' . $txt['tp-printarticles'] . '&nbsp;&nbsp;<img src="' . $settings['tp_images_url'] . '/TPprint.png" alt="" /></label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_print_articles" name="tp_print_articles" value="1" ' , $context['TPortal']['print_articles'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_allow_links_article_comments">', $txt['tp-allow-links-article-comments'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_allow_links_article_comments" name="tp_allow_links_article_comments" value="1" ' , $context['TPortal']['allow_links_article_comments'] == '1' ? 'checked' : '' , '>
					</dd>
				</dl>
				<hr>
				<dl class="settings">
					<dt>
						<label for="tp_hide_article_facebook">', $txt['tp-hidearticle-facebook'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_hide_article_facebook" name="tp_hide_article_facebook" value="1" ' , $context['TPortal']['hide_article_facebook'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_hide_article_twitter">', $txt['tp-hidearticle-twitter'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_hide_article_twitter" name="tp_hide_article_twitter" value="1" ' , $context['TPortal']['hide_article_twitter'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_hide_article_reddit">', $txt['tp-hidearticle-reddit'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_hide_article_reddit" name="tp_hide_article_reddit" value="1" ' , $context['TPortal']['hide_article_reddit'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_hide_article_digg">', $txt['tp-hidearticle-digg'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_hide_article_digg" name="tp_hide_article_digg" value="1" ' , $context['TPortal']['hide_article_digg'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_hide_article_delicious">', $txt['tp-hidearticle-delicious'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_hide_article_delicious" name="tp_hide_article_delicious" value="1" ' , $context['TPortal']['hide_article_delicious'] == '1' ? 'checked' : '' , '>
					</dd>
					<dt>
						<label for="tp_hide_article_stumbleupon">', $txt['tp-hidearticle-stumbleupon'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_hide_article_stumbleupon" name="tp_hide_article_stumbleupon" value="1" ' , $context['TPortal']['hide_article_stumbleupon'] == '1' ? 'checked' : '' , '>
					</dd>
				</dl>
				<hr>
				<dl class="settings">
					<dt>
						<label for="tp_icon_width">' . $txt['tp-iconsize'] . '</label>
					</dt>
					<dd>
						<input type="number" name="tp_icon_width" id="tp_icon_width" value="' . $context['TPortal']['icon_width'] . '" class="tp_compact_input" maxlength="3"> x <input type="number" name="tp_icon_height"value="' . $context['TPortal']['icon_height'] . '" class="tp_compact_input" maxlength="3" > px
					</dd>
					<dt>
						<label for="tp_iconmaxsize">' . $txt['tp-iconmaxsize'] . '</label>
					</dt>
					<dd>
						<input type="number" name="tp_icon_max_size" id="tp_iconmaxsize" value="' . $context['TPortal']['icon_max_size'] . '" class="tp_compact_input" maxlength="4"> ' . $txt['tp-kb'] . '
					</dd>
				</dl>
				<input type="submit" class="button" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">
			</div>
		</div>
	</form>';
}

// Article icons Page
// Panel Settings Page
function template_panels()
{
	global $context, $txt, $scripturl;

	$activeTab = $context['TPortal']['panel_tab'];
	$tabs = [];
	foreach ($context['TPortal']['panel_tabs'] as $tab) {
		$tabs[$tab] = [
			'text' => $tab === 'general' ? 'tp-generalsettings' : 'tp-' . $tab . 'panel',
			'url' => $scripturl . '?action=tpadmin;sa=panels;panel_tab=' . $tab,
			'active' => $tab === $activeTab,
			'custom' => $tab === $activeTab ? 'aria-current="page"' : '',
		];
	}

	echo '
		<div class="cat_bar"><h3 class="catbg">', $txt['tp-panels'], '</h3></div>
		<p class="information">', $txt['tp-helppanels'], '</p>';
	tp_template_button_strip($tabs, 'left', ['id' => 'panel-admin-tabs', 'responsive' => true]);

	echo '
		<div id="panels-admin" class="windowbg noup">
			<form accept-charset="', $context['character_set'], '" action="', $scripturl, '?action=tpadmin" method="post">
				<input type="hidden" name="sc" value="', $context['session_id'], '">
				<input type="hidden" name="tpadmin_form" value="panels">
				<input type="hidden" name="panel_tab" value="', $activeTab, '">';

	if ($activeTab === 'general') {
		template_panels_general();
	}
	else {
		template_panels_panel($activeTab);
	}

	echo '
				<input type="submit" class="button floatnone" value="', $txt['tp-send'], '">
			</form>
		</div>';
}

function template_panels_general()
{
	global $context, $txt, $scripturl;

	echo '
		<dl class="settings">
			<dt>
				<label for="tp_showcollapse">', $txt['tp-hidecollapse'], '</label>
			</dt>
			<dd>
				<input type="checkbox" id="tp_showcollapse" name="tp_showcollapse" value="1" ' , $context['TPortal']['showcollapse'] == '1' ? 'checked' : '' , '>
			</dd>
			<dt>
				<label for="tp_padding">' . $txt['tp-padding_between'] . '</label>
			</dt>
			<dd>
				<input type="number" id="tp_padding" name="tp_padding" value="' ,$context['TPortal']['padding'], '" class="tp_compact_input" maxlength="5">
				<span class="smalltext">' . $txt['tp-inpixels'] . '</span>
			</dd>
			<dt>
				<label for="tp_useroundframepanels">', $txt['tp-useroundframepanels'], '</label>
			</dt>
			<dd>
				<input type="checkbox" id="tp_useroundframepanels" name="tp_useroundframepanels" value="1" ' , $context['TPortal']['useroundframepanels'] == '1' ? 'checked' : '' , '>
			</dd>
		</dl>
		<dl class="settings">
			<dt>
				<span class="tp-strong">', $txt['tp-hidebarsall'] ,'</span>
			</dt>
			<dd></dd>
			<dt>
				<label for="tp_hidebars_admin_only">', $txt['tp-hidebarsadminonly'] ,'</label>
			</dt>
			<dd>
				<input type="checkbox" id="tp_hidebars_admin_only" name="tp_hidebars_admin_only" value="1" ', $context['TPortal']['hidebars_admin_only'] == '1' ? 'checked' : '' ,'>
			</dd>
			<dt>
				<label for="tp_hidebars_profile">', $txt['tp-hidebarsprofile'] ,'</label>
			</dt>
			<dd>
				<input type="checkbox" id="tp_hidebars_profile" name="tp_hidebars_profile" value="1" ' , $context['TPortal']['hidebars_profile'] == '1' ? 'checked' : '' , '>
			</dd>
			<dt>
				<label for="tp_hidebars_pm">', $txt['tp-hidebarspm'], '</label>
			</dt>
			<dd>
				<input type="checkbox" id="tp_hidebars_pm" name="tp_hidebars_pm" value="1" ' , $context['TPortal']['hidebars_pm'] == '1' ? 'checked' : '' , '>
			</dd>
			<dt>
				<label for="tp_hidebars_memberlist">', $txt['tp-hidebarsmemberlist'], '</label>
			</dt>
			<dd>
				<input type="checkbox" id="tp_hidebars_memberlist" name="tp_hidebars_memberlist" value="1" ' , $context['TPortal']['hidebars_memberlist'] == '1' ? 'checked' : '' , '>
			</dd>
			<dt>
				<label for="tp_hidebars_search">', $txt['tp-hidebarssearch'], '</label>
			</dt>
			<dd>
				<input type="checkbox" id="tp_hidebars_search" name="tp_hidebars_search" value="1" ' , $context['TPortal']['hidebars_search'] == '1' ? 'checked' : '' , '>
			</dd>
			<dt>
				<label for="tp_hidebars_calendar">', $txt['tp-hidebarscalendar'], '</label>
			</dt>
			<dd>
				<input type="checkbox" id="tp_hidebars_calendar" name="tp_hidebars_calendar" value="1" ' , $context['TPortal']['hidebars_calendar'] == '1' ? 'checked' : '' , '>
			</dd>
		</dl>
		<dl class="settings">
			<dt>
				<a href="', $scripturl, '?action=helpadmin;help=tp-hidebarscustomdesc" onclick="return reqOverlayDiv(this.href);">
				<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_hidebars_custom">' . $txt['tp-hidebarscustom'] . '</label>
			</dt>
			<dd>
				<textarea cols="40" style="width: 94%; height: 100px;" name="tp_hidebars_custom" id="tp_hidebars_custom">' . $context['TPortal']['hidebars_custom'] . '</textarea>
			</dd>
		</dl>';
}

function template_panels_panel($panl)
{
	global $context, $settings, $txt, $scripturl;

	$types = tp_getblockstyles21();

	echo '
		<dl class="settings">
				<dt class="tp-strong">
					' . $txt['tp-' . $panl . 'panel'] . '
				</dt>
				<dd>
				';
	if ($panl != 'front') {
		echo '
			<a name="' . $panl . '"></a><img src="' . $settings['tp_images_url'] . '/TPpanel_' . $panl . '' , $context['TPortal']['admin' . $panl . 'panel'] ? '' : '_off' , '.png" alt="" />';
	}
	else {
		echo '
			<a name="' . $panl . '"></a><img src="' . $settings['tp_images_url'] . '/TPpanel_' . $panl . '.png" alt="" />';
	}
	echo '
				</dd>
			</dl>
			<dl class="settings">';
	if ($panl != 'front') {
		echo '
				<dt>
					' . $txt['tp-use' . $panl . 'panel'] . '
				</dt>
				<dd>
					<div class="switch-field">
						<input type="radio" class="switch-on" id="tp_' . $panl . 'panelon" name="tp_' . $panl . 'panel" value="1" ' , $context['TPortal']['admin' . $panl . 'panel'] == 1 ? 'checked' : '' , '><label for="tp_' . $panl . 'panelon"> ' . $txt['tp-on'] . '</label>
						<input type="radio" class="switch-off" id="tp_' . $panl . 'paneloff" name="tp_' . $panl . 'panel" value="0" ' , $context['TPortal']['admin' . $panl . 'panel'] == 0 ? 'checked' : '' , '><label for="tp_' . $panl . 'paneloff"> ' . $txt['tp-off'] . '</label>
					</div>
				</dd>
				<dt>
					' . $txt['tp-hide_' . $panl . 'bar_forum'] . '
				</dt>
				<dd>
					<input type="radio" id="tp_hide_' . $panl . 'bar_forumon" name="tp_hide_' . $panl . 'bar_forum" value="1" ' , $context['TPortal']['hide_' . $panl . 'bar_forum'] == 1 ? 'checked' : '' , '><label for="tp_hide_' . $panl . 'bar_forumon"> ' . $txt['tp-yes'] . '</label>
					<input type="radio" id="tp_hide_' . $panl . 'bar_forumoff" name="tp_hide_' . $panl . 'bar_forum" value="0" ' , $context['TPortal']['hide_' . $panl . 'bar_forum'] == 0 ? 'checked' : '' , '><label for="tp_hide_' . $panl . 'bar_forumoff"> ' . $txt['tp-no'] . '</label>
					<br><br>
				</dd>';
	}
	else
		if ($context['TPortal']['front_active'] == '0') {
			echo '
				<dt></dt>
				<dd>
					<div class="noticebox">' . $txt['tp-front_disabled'] . '</div>
				</dd>';
		}

	if (in_array($panl, ['left', 'right'])) {
		echo '
				<dt>
					<label for="tp_' . $panl . 'bar_width">' . $txt['tp-panelwidth'] . '</label>
				</dt>
				<dd>
					<input type="number" id="tp_' . $panl . 'bar_width" name="tp_' . $panl . 'bar_width" value="' , $context['TPortal'][$panl . 'bar_width'] , '" min="1" class="tp_compact_input" maxlength="5">
					<span class="smalltext">' . $txt['tp-inpixels'] . '</span>
				</dd>';
	}
	echo '
				<dt>
					' . $txt['tp-blockflow'] . '
				</dt>
				<dd>
					<input type="radio" id="tp_block_layout_' . $panl . '1" name="tp_block_layout_' . $panl . '" value="vert" ' , $context['TPortal']['block_layout_' . $panl] == 'vert' ? 'checked' : '' , '>
					<label for="tp_block_layout_' . $panl . '1">' . $txt['tp-vertical'] . '</label></br>
					<input type="radio" id="tp_block_layout_' . $panl . '2" name="tp_block_layout_' . $panl . '" value="horiz" ' , $context['TPortal']['block_layout_' . $panl] == 'horiz' ? 'checked' : '' , '>
					<label for="tp_block_layout_' . $panl . '2">' . $txt['tp-horizontal'] . '</label></br>
					<input type="radio" id="tp_block_layout_' . $panl . '3" name="tp_block_layout_' . $panl . '" value="horiz2" ' , $context['TPortal']['block_layout_' . $panl] == 'horiz2' ? 'checked' : '' , '>
					<label for="tp_block_layout_' . $panl . '3">' . $txt['tp-flexgrid2cols'] . '</label></br>
					<input type="radio" id="tp_block_layout_' . $panl . '4" name="tp_block_layout_' . $panl . '" value="horiz3" ' , $context['TPortal']['block_layout_' . $panl] == 'horiz3' ? 'checked' : '' , '>
					<label for="tp_block_layout_' . $panl . '4">' . $txt['tp-flexgrid3cols'] . '</label></br>
					<input type="radio" id="tp_block_layout_' . $panl . '5" name="tp_block_layout_' . $panl . '" value="horiz4" ' , $context['TPortal']['block_layout_' . $panl] == 'horiz4' ? 'checked' : '' , '>
					<label for="tp_block_layout_' . $panl . '5">' . $txt['tp-flexgrid4cols'] . '</label></br>
					<input type="radio" id="tp_block_layout_' . $panl . '6" name="tp_block_layout_' . $panl . '" value="grid" ' , $context['TPortal']['block_layout_' . $panl] == 'grid' ? 'checked' : '' , '>
					<label for="tp_block_layout_' . $panl . '6">' . $txt['tp-grid'] . '</label></br>
				</dd>
				<dt>&nbsp;</dt>
				<dd>
					<hr><p>
					<div class="floatleft"><input type="radio" id="tp_blockgrid_' . $panl . '2" name="tp_blockgrid_' . $panl . '" value="colspan2" ' , $context['TPortal']['blockgrid_' . $panl] == 'colspan2' ? 'checked' : '' , ' />
					<label for="tp_blockgrid_' . $panl . '2"><img src="' . $settings['tp_images_url'] . '/TPcolspan2.png" alt="colspan" /></label></div>
					<div class="floatleft"><input type="radio" id="tp_blockgrid_' . $panl . '3" name="tp_blockgrid_' . $panl . '" value="colspan3" ' , $context['TPortal']['blockgrid_' . $panl] == 'colspan3' ? 'checked' : '' , ' />
					<label for="tp_blockgrid_' . $panl . '3"><img src="' . $settings['tp_images_url'] . '/TPcolspan3.png" alt="colspan" /></label></div>
					<div class="floatleft"><input type="radio" id="tp_blockgrid_' . $panl . '4" name="tp_blockgrid_' . $panl . '" value="rowspan1" ' , $context['TPortal']['blockgrid_' . $panl] == 'rowspan1' ? 'checked' : '' , ' />
					<label for="tp_blockgrid_' . $panl . '4"><img src="' . $settings['tp_images_url'] . '/TPcolspan4.png" alt="rowspan" /></label></div>
					</p>
				</dd>
			</dl>
			<dl class="settings">
				<dt>
					<label for="tp_blockheight_' . $panl . '">' . $txt['tp-blockheight'] . '</label>
				</dt>
				<dd>
					<input type="text" id="tp_blockheight_' . $panl . '" name="tp_blockheight_' . $panl . '" value="' ,$context['TPortal']['blockheight_' . $panl], '" size="5" maxlength="5">
					<span class="smalltext">' . $txt['tp-pixelsorpercentage'] . '</span>
				</dd>
			</dl>
			<a href="', $scripturl, '?action=helpadmin;help=tp-panelstylehelpdesc" onclick="return reqOverlayDiv(this.href);">
			<span class="tptooltip" title="', $txt['help'], '"></span></a>' . $txt['tp-panelstylehelp'] . '
			<div class="tp_panelstyles-bg">';

	foreach ($types as $blo => $bl) {
		echo '
				<div class="tp_panelstyles">
					<div class="smalltext">
						<input type="radio" id="tp_panelstyle_' . $panl . '' . $blo . '" name="tp_panelstyle_' . $panl . '" value="' . $blo . '" ' , $context['TPortal']['panelstyle_' . $panl] == $blo ? 'checked' : '' , '><label for="tp_panelstyle_' . $panl . '' . $blo . '">
						<span' , $context['TPortal']['panelstyle_' . $panl] == $blo ? ' style="color: red;">' : '>' , $bl['class'] , '</span></label>
					</div>
					' . $bl['code_title_left'] . 'title' . $bl['code_title_right'] . '
					' . $bl['code_top'] . 'body' . $bl['code_bottom'] . '
				</div>';
	}
	echo '</div>';
}

// All the blocks (is this still used?)
function template_latestblocks()
{
	tp_latestblockcodes();
}

// Block Settings Page
function template_blocks()
{
	global $context, $settings, $txt, $scripturl;

	$activeTab = $context['TPortal']['block_tab'];
	$tabs = [];
	foreach ($context['TPortal']['block_tabs'] as $tab) {
		$tabs[$tab] = [
			'text' => $tab === 'settings' ? 'tp-generalsettings' : 'tp-' . $tab . 'panel',
			'url' => $scripturl . '?action=tpadmin;sa=blocks;block_tab=' . $tab,
			'active' => $tab === $activeTab,
			'custom' => $tab === $activeTab ? 'aria-current="page"' : '',
		];
	}

	echo '
		<div class="cat_bar"><h3 class="catbg">', $txt['tp-blocks'], '</h3></div>
		<p class="information">', $txt['tp-helpblocks'], '</p>';
	tp_template_button_strip($tabs, 'left', ['id' => 'block-admin-tabs', 'responsive' => true]);

	echo '
	<div id="all-the-blocks" class="windowbg noup">
		<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="', $scripturl, '?action=tpadmin" method="post">
			<input type="hidden" name="sc" value="', $context['session_id'], '">
			<input type="hidden" name="tpadmin_form" value="blocks">
			<input type="hidden" name="block_tab" value="', $activeTab, '">';

	if ($activeTab === 'settings') {
		echo '
			<dl class="settings">
				<dt>
					<label for="tp_uselangoption">', $txt['tp-uselangoption'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_uselangoption" name="tp_uselangoption" value="1" ' , $context['TPortal']['uselangoption'] == '1' ? 'checked' : '' , '>
				</dd>
				<dt>
					<label for="tp_blocks_edithide">', $txt['tp-hideediticon'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_blocks_edithide" name="tp_blocks_edithide" value="1" ' , $context['TPortal']['blocks_edithide'] == '1' ? 'checked' : '' , '>
				</dd>
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-admin_showblocksdesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_admin_showblocks">', $txt['tp-admin_showblocks'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_admin_showblocks" name="tp_admin_showblocks" value="1" ' , $context['TPortal']['admin_showblocks'] == '1' ? 'checked' : '' , '>
				</dd>
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-use-block-scheduling-desc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_use_block_scheduling">', $txt['tp-use-block-scheduling'], '</label>
				</dt>
				<dd>
					<input type="checkbox" id="tp_use_block_scheduling" name="tp_use_block_scheduling" value="1"', !empty($context['TPortal']['use_block_scheduling']) ? ' checked' : '', '>
				</dd>
			</dl>';
	}
	else {
		$canManageCodeBlocks = $context['TPortal']['can_manage_code_blocks'];
		$blockActionUrl = $scripturl . '?action=tpadmin;block_tab=' . $activeTab . ';' . $context['session_var'] . '=' . $context['session_id'];
		echo '
				<div class="tp_pad">
					<span class="tp-strong">' . $txt['tp-' . $activeTab . 'sideblocks'] . '</span>
					<a href="' . $scripturl . '?action=tpadmin;addblock=' . $activeTab . ';' . $context['session_var'] . '=' . $context['session_id'] . '">
					<div class="button">' , $txt['tp-addblock'] , '</div></a>
				</div>';
		if (isset($context['TPortal']['admin' . $activeTab . 'panel']) && $context['TPortal']['admin' . $activeTab . 'panel'] == 0 && $activeTab != 'front') {
			echo '
				<div class="noticebox"><a href="' . $scripturl . '?action=tpadmin;sa=panels">',$txt['tp-panelclosed'] , '</a></div>';
		}
		if ($context['TPortal']['front_active'] == '0' && $activeTab == 'front') {
			echo '
				<div class="noticebox"><a href="' . $scripturl . '?action=tpadmin;sa=frontpage">' . $txt['tp-front_disabled'] . '</a></div>';
		}

		if (isset($context['TPortal']['admin_' . $activeTab . 'block']['blocks'])) {
			$tn = count($context['TPortal']['admin_' . $activeTab . 'block']['blocks']);
		}
		else {
			$tn = 0;
		}

		if ($tn > 0) {
			echo '
				<table class="table_grid tp_admin tp-block-list">
					<thead>
						<tr class="title_bar">
							<th scope="col" class="blocks tp-table-outer-cell">
								<div style="width:10%;" class="pos float-items tp-block-value">' . $txt['tp-pos'] . '</div>
								<div style="width:20%;" class="name float-items tp-block-value">' . $txt['tp-title'] . '</div>
								<div style="width:20%;" class="title-admin-area float-items tp-block-value">' . $txt['tp-type'] . '</div>
								<div style="width:10%;" class="title-admin-area float-items tpcenter">' . $txt['tp-activate'] . '</div>
								<div style="width:20%;" class="title-admin-area float-items tpcenter">' . $txt['tp-move'] . '</div>
								<div style="width:20%;" class="title-admin-area float-items tpcenter">' . $txt['tp-actions'] . '</div>
								<p class="clearthefloat"></p>
							</th>
						</tr>
					</thead>
					<tbody>';
		}
		else {
			echo '<div class="noticebox">' . $txt['tp-noblocks'] . '</div>';
		}
		$n = 0;
		if ($tn > 0) {
			foreach ($context['TPortal']['admin_' . $activeTab . 'block']['blocks'] as $lblock) {
				$newtitle = $lblock['title'];

				if (!$lblock['loose']) {
					$class = 'windowbg sticky locked';
				}
				else {
					$class = 'windowbg';
				}
				echo '
						<tr class="',$class,'">
						<td class="blocks tp-table-outer-cell">
							<div style="width:10%;" class="adm-pos float-items tp-block-value">
								<input type="number" name="pos' . $lblock['id'] . '" value="' . $lblock['pos'] . '" style="width: 3em" maxlength="3">
								<a name="block' . $lblock['id'] . '"></a>';
				echo '
								<a class="tpbut" title="' . $txt['tp-sortdown'] . '" href="' . $blockActionUrl . ';addpos=' . $lblock['id'] . '"><img src="' . $settings['tp_images_url'] . '/TPsort_down.png" value="' . (($n * 10) + 11) . '" /></a>';

				if ($n > 0) {
					echo '
								<a class="tpbut" title="' . $txt['tp-sortup'] . '"  href="' . $blockActionUrl . ';subpos=' . $lblock['id'] . '"><img src="' . $settings['tp_images_url'] . '/TPsort_up.png" value="' . (($n * 10) - 11) . '" /></a>';
				}

				echo '
							</div>
						<div style="width:20%;max-width:100%;" class="adm-name float-items tp-block-value">
						     <input type="text" name="title' . $lblock['id'] . '" value="' . htmlspecialchars($newtitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '" size="25" required>
						</div>
						<div style="width:20%;" class="fullwidth-on-res-layout block-opt float-items tp-block-value">
						    <div class="show-on-responsive">
								<div class="smalltext">' . $txt['tp-type'] . '</div>
							</div>
							<select size="1" name="type', $lblock['id'], '"', $lblock['code_read_only'] ? ' disabled' : '', '>
								<option value="0"' ,$lblock['type'] == 'no' ? ' selected' : '' , '>', $txt['tp-blocktype0'] , '</option>
								<option value="8"' ,$lblock['type'] == 'shoutbox' ? ' selected' : '' , '>', $txt['tp-blocktype8'] , '</option>
								<option value="18"' ,$lblock['type'] == 'articlebox' ? ' selected' : '' , '>', $txt['tp-blocktype18'] , '</option>
								<option value="19"' ,$lblock['type'] == 'categorybox' ? ' selected' : '' , '>', $txt['tp-blocktype19'] , '</option>
								<option value="14"' ,$lblock['type'] == 'module' ? ' selected' : '' , '>', $txt['tp-blocktype14'] , '</option>
								<option value="5"' ,$lblock['type'] == 'html' ? ' selected' : '' , '>', $txt['tp-blocktype5'] , '</option>
								', ($canManageCodeBlocks || $lblock['code_read_only']) ? '
								<option value="11"' . ($lblock['type'] === 'scriptbox' ? ' selected' : '') . '>' . $txt['tp-blocktype11'] . '</option>
								<option value="10"' . ($lblock['type'] === 'phpbox' ? ' selected' : '') . '>' . $txt['tp-blocktype10'] . '</option>' : '', '
								<option value="9"' ,$lblock['type'] == 'catmenu' ? ' selected' : '' , '>', $txt['tp-blocktype9'] , '</option>
								<option value="2"' ,$lblock['type'] == 'newsbox' ? ' selected' : '' , '>', $txt['tp-blocktype2'] , '</option>
								<option value="6"' ,$lblock['type'] == 'onlinebox' ? ' selected' : '' , '>', $txt['tp-blocktype6'] , '</option>
								<option value="12"' ,$lblock['type'] == 'recentbox' ? ' selected' : '' , '>', $txt['tp-blocktype12'] , '</option>
								<option value="15"' ,$lblock['type'] == 'rss' ? ' selected' : '' , '>', $txt['tp-blocktype15'] , '</option>
								<option value="4"' ,$lblock['type'] == 'searchbox' ? ' selected' : '' , '>', $txt['tp-blocktype4'] , '</option>
								<option value="16"' ,$lblock['type'] == 'sitemap' ? ' selected' : '' , '>', $txt['tp-blocktype16'] , '</option>
								<option value="13"' ,$lblock['type'] == 'ssi' ? ' selected' : '' , '>', $txt['tp-blocktype13'] , '</option>
								<option value="3"' ,$lblock['type'] == 'statsbox' ? ' selected' : '' , '>', $txt['tp-blocktype3'] , '</option>
								<option value="7"' ,$lblock['type'] == 'themebox' ? ' selected' : '' , '>', $txt['tp-blocktype7'] , '</option>
								<option value="1"' ,$lblock['type'] == 'userbox' ? ' selected' : '' , '>', $txt['tp-blocktype1'] , '</option>
								<option value="21"' ,$lblock['type'] == 'promotedbox' ? ' selected' : '' , '>', $txt['tp-blocktype21'] , '</option>';
				echo '	</select>
						</div>
						<div style="width:10%;" class="smalltext fullwidth-on-res-layout float-items tpcenter">
						    <div class="show-on-responsive">' . $txt['tp-activate'] . '</div>
							<a name="' . $lblock['id'] . '"></a><button type="button" class="button floatnone tp-admin-icon-button"><img class="toggleButton" id="blockonbutton' . $lblock['id'] . '" title="' . $txt['tp-activate'] . '" src="' . $settings['tp_images_url'] . '/TP' , $lblock['off'] == '0' ? 'active2' : 'active1' , '.png" alt="' . $txt['tp-activate'] . '"  /></button>';
				echo '
						</div>
						<div style="width:20%;" class="smalltext fullwidth-on-res-layout float-items tpcenter">
							<div class="show-on-responsive">' . $txt['tp-move'] . '</div>';

				switch ($activeTab) {
					case 'left':
						echo '
							<a href="' . $blockActionUrl . ';blocktop=' . $lblock['id'] . '"><img title="' . $txt['tp-moveup'] . '" src="' . $settings['tp_images_url'] . '/TPselect_top.png" alt="' . $txt['tp-moveup'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockcenter=' . $lblock['id'] . '"><img title="' . $txt['tp-movecenter'] . '" src="' . $settings['tp_images_url'] . '/TPselect_center.png" alt="' . $txt['tp-movecenter'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockfront=' . $lblock['id'] . '"><img title="' . $txt['tp-movefront'] . '" src="' . $settings['tp_images_url'] . '/TPselect_front.png" alt="' . $txt['tp-movefront'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocklower=' . $lblock['id'] . '"><img title="' . $txt['tp-movelower'] . '" src="' . $settings['tp_images_url'] . '/TPselect_lower.png" alt="' . $txt['tp-movelower'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockbottom=' . $lblock['id'] . '"><img title="' . $txt['tp-movedown'] . '" src="' . $settings['tp_images_url'] . '/TPselect_bottom.png" alt="' . $txt['tp-movedown'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockright=' . $lblock['id'] . '"><img title="' . $txt['tp-moveright'] . '" src="' . $settings['tp_images_url'] . '/TPselect_right.png" alt="' . $txt['tp-moveright'] . '" /></a>';
						break;
					case 'right':
						echo '
							<a href="' . $blockActionUrl . ';blockleft=' . $lblock['id'] . '"><img title="' . $txt['tp-moveleft'] . '" src="' . $settings['tp_images_url'] . '/TPselect_left.png" alt="' . $txt['tp-moveleft'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocktop=' . $lblock['id'] . '"><img title="' . $txt['tp-moveup'] . '" src="' . $settings['tp_images_url'] . '/TPselect_top.png" alt="' . $txt['tp-moveup'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockcenter=' . $lblock['id'] . '"><img title="' . $txt['tp-movecenter'] . '" src="' . $settings['tp_images_url'] . '/TPselect_center.png" alt="' . $txt['tp-movecenter'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockfront=' . $lblock['id'] . '"><img title="' . $txt['tp-movefront'] . '" src="' . $settings['tp_images_url'] . '/TPselect_front.png" alt="' . $txt['tp-movefront'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocklower=' . $lblock['id'] . '"><img title="' . $txt['tp-movelower'] . '" src="' . $settings['tp_images_url'] . '/TPselect_lower.png" alt="' . $txt['tp-movelower'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockbottom=' . $lblock['id'] . '"><img title="' . $txt['tp-movedown'] . '" src="' . $settings['tp_images_url'] . '/TPselect_bottom.png" alt="' . $txt['tp-movedown'] . '" /></a>';
						break;
					case 'center':
						echo '
							<a href="' . $blockActionUrl . ';blockleft=' . $lblock['id'] . '"><img title="' . $txt['tp-moveleft'] . '" src="' . $settings['tp_images_url'] . '/TPselect_left.png" alt="' . $txt['tp-moveleft'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocktop=' . $lblock['id'] . '"><img title="' . $txt['tp-moveup'] . '" src="' . $settings['tp_images_url'] . '/TPselect_top.png" alt="' . $txt['tp-moveup'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockfront=' . $lblock['id'] . '"><img title="' . $txt['tp-movefront'] . '" src="' . $settings['tp_images_url'] . '/TPselect_front.png" alt="' . $txt['tp-movefront'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocklower=' . $lblock['id'] . '"><img title="' . $txt['tp-movelower'] . '" src="' . $settings['tp_images_url'] . '/TPselect_lower.png" alt="' . $txt['tp-movelower'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockbottom=' . $lblock['id'] . '"><img title="' . $txt['tp-movedown'] . '" src="' . $settings['tp_images_url'] . '/TPselect_bottom.png" alt="' . $txt['tp-movedown'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockright=' . $lblock['id'] . '"><img title="' . $txt['tp-moveright'] . '" src="' . $settings['tp_images_url'] . '/TPselect_right.png" alt="' . $txt['tp-moveright'] . '" /></a>
';
						break;
					case 'front':
						echo '
							<a href="' . $blockActionUrl . ';blockleft=' . $lblock['id'] . '"><img title="' . $txt['tp-moveleft'] . '" src="' . $settings['tp_images_url'] . '/TPselect_left.png" alt="' . $txt['tp-moveleft'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocktop=' . $lblock['id'] . '"><img title="' . $txt['tp-moveup'] . '" src="' . $settings['tp_images_url'] . '/TPselect_top.png" alt="' . $txt['tp-moveup'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockcenter=' . $lblock['id'] . '"><img title="' . $txt['tp-movecenter'] . '" src="' . $settings['tp_images_url'] . '/TPselect_center.png" alt="' . $txt['tp-movecenter'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocklower=' . $lblock['id'] . '"><img title="' . $txt['tp-movelower'] . '" src="' . $settings['tp_images_url'] . '/TPselect_lower.png" alt="' . $txt['tp-movelower'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockbottom=' . $lblock['id'] . '"><img title="' . $txt['tp-movedown'] . '" src="' . $settings['tp_images_url'] . '/TPselect_bottom.png" alt="' . $txt['tp-movedown'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockright=' . $lblock['id'] . '"><img title="' . $txt['tp-moveright'] . '" src="' . $settings['tp_images_url'] . '/TPselect_right.png" alt="' . $txt['tp-moveright'] . '" /></a>
';
						break;
					case 'bottom':
						echo '
							<a href="' . $blockActionUrl . ';blockleft=' . $lblock['id'] . '"><img title="' . $txt['tp-moveleft'] . '" src="' . $settings['tp_images_url'] . '/TPselect_left.png" alt="' . $txt['tp-moveleft'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocktop=' . $lblock['id'] . '"><img title="' . $txt['tp-moveup'] . '" src="' . $settings['tp_images_url'] . '/TPselect_top.png" alt="' . $txt['tp-moveup'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockcenter=' . $lblock['id'] . '"><img title="' . $txt['tp-movecenter'] . '" src="' . $settings['tp_images_url'] . '/TPselect_center.png" alt="' . $txt['tp-movecenter'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockfront=' . $lblock['id'] . '"><img title="' . $txt['tp-movefront'] . '" src="' . $settings['tp_images_url'] . '/TPselect_front.png" alt="' . $txt['tp-movefront'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocklower=' . $lblock['id'] . '"><img title="' . $txt['tp-movelower'] . '" src="' . $settings['tp_images_url'] . '/TPselect_lower.png" alt="' . $txt['tp-movelower'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockright=' . $lblock['id'] . '"><img title="' . $txt['tp-moveright'] . '" src="' . $settings['tp_images_url'] . '/TPselect_right.png" alt="' . $txt['tp-moveright'] . '" /></a>
';
						break;
					case 'top':
						echo '
							<a href="' . $blockActionUrl . ';blockleft=' . $lblock['id'] . '"><img title="' . $txt['tp-moveleft'] . '" src="' . $settings['tp_images_url'] . '/TPselect_left.png" alt="' . $txt['tp-moveleft'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockcenter=' . $lblock['id'] . '"><img title="' . $txt['tp-movecenter'] . '" src="' . $settings['tp_images_url'] . '/TPselect_center.png" alt="' . $txt['tp-movecenter'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockfront=' . $lblock['id'] . '"><img title="' . $txt['tp-movefront'] . '" src="' . $settings['tp_images_url'] . '/TPselect_front.png" alt="' . $txt['tp-movefront'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocklower=' . $lblock['id'] . '"><img title="' . $txt['tp-movelower'] . '" src="' . $settings['tp_images_url'] . '/TPselect_lower.png" alt="' . $txt['tp-movelower'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockbottom=' . $lblock['id'] . '"><img title="' . $txt['tp-movedown'] . '" src="' . $settings['tp_images_url'] . '/TPselect_bottom.png" alt="' . $txt['tp-movedown'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockright=' . $lblock['id'] . '"><img title="' . $txt['tp-moveright'] . '" src="' . $settings['tp_images_url'] . '/TPselect_right.png" alt="' . $txt['tp-moveright'] . '" /></a>';
						break;
					case 'lower':
						echo '
							<a href="' . $blockActionUrl . ';blockleft=' . $lblock['id'] . '"><img title="' . $txt['tp-moveleft'] . '" src="' . $settings['tp_images_url'] . '/TPselect_left.png" alt="' . $txt['tp-moveleft'] . '" /></a>
							<a href="' . $blockActionUrl . ';blocktop=' . $lblock['id'] . '"><img title="' . $txt['tp-moveup'] . '" src="' . $settings['tp_images_url'] . '/TPselect_top.png" alt="' . $txt['tp-moveup'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockcenter=' . $lblock['id'] . '"><img title="' . $txt['tp-movecenter'] . '" src="' . $settings['tp_images_url'] . '/TPselect_center.png" alt="' . $txt['tp-movecenter'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockfront=' . $lblock['id'] . '"><img title="' . $txt['tp-movefront'] . '" src="' . $settings['tp_images_url'] . '/TPselect_front.png" alt="' . $txt['tp-movefront'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockbottom=' . $lblock['id'] . '"><img title="' . $txt['tp-movedown'] . '" src="' . $settings['tp_images_url'] . '/TPselect_bottom.png" alt="' . $txt['tp-movedown'] . '" /></a>
							<a href="' . $blockActionUrl . ';blockright=' . $lblock['id'] . '"><img title="' . $txt['tp-moveright'] . '" src="' . $settings['tp_images_url'] . '/TPselect_right.png" alt="' . $txt['tp-moveright'] . '" /></a>';
						break;
				}
				echo '
						</div>
						<div style="width:20%;" class="smalltext fullwidth-on-res-layout float-items tpcenter">
						    <div class="show-on-responsive">' . $txt['tp-actions'] . '</div>
							<div class="tp-icon-buttons">
								<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin&amp;sa=editblock&amp;id=' . $lblock['id'] . ';' . $context['session_var'] . '=' . $context['session_id'] . '"><img title="' . $txt['tp-edit'] . '" src="' . $settings['tp_images_url'] . '/TPconfig_sm.png" alt="' . $txt['tp-edit'] . '"  /></a>
								<button type="submit" class="button floatnone tp-admin-icon-button" formnovalidate><img height="16" src="', $settings['tp_images_url'], '/TPsave.png" title="', $txt['tp-send'], '" alt="', $txt['tp-send'], '"></button>
								<a class="button floatnone tp-admin-icon-button" href="' . $blockActionUrl . ';blockdelete=' . $lblock['id'] . '" onclick="javascript:return confirm(\'' . $txt['tp-blockconfirmdelete'] . '\')"><img title="' . $txt['tp-delete'] . '"  src="' . $settings['tp_images_url'] . '/TPdelete2.png" alt="' . $txt['tp-delete'] . '"  /></a>
							</div>
						</div>
						<p class="clearthefloat"></p>
					</td>
					</tr>';
				if ($lblock['type'] == 'recentbox') {
					// check to see if it is numeric
					if (!is_numeric($lblock['body'])) {
						$lblock['body'] = '10';
					}
					echo '
					<tr class="windowbg">
					<td class="blocks tp-table-outer-cell">
						<div class="padding-div tpcenter">
							' . $txt['tp-numberofrecenttopics'] . '<input name="blockbody' . $lblock['id'] . '" value="' . htmlspecialchars((string) $lblock['body'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" size=4>
						</div>
					</td>
					</tr>';
				}
				elseif ($lblock['type'] == 'ssi') {
					// SSI block..which function?
					if (!in_array($lblock['body'], ['recenttopics', 'recentposts', 'recentpoll', 'recentattachments', 'topboards', 'topreplies', 'topviews', 'toppoll', 'topposters', 'latestmember', 'randommember', 'online', 'welcome', 'calendar', 'birthday', 'holiday', 'event', 'recentevent', 'boardstats', 'news', 'boardnews', 'quicksearch'])) {
						$lblock['body'] = '';
					}
					echo '
					<tr class="windowbg">
					<td class="blocks tp-table-outer-cell">
						<div class="padding-div tpcenter">
							<select name="blockbody' . $lblock['id'] . '" class="tp_blockselect">
								<option value="" ' , $lblock['body'] == '' ? 'selected' : '' , '>' . $txt['tp-none'] . '</option>';
					echo '
								<option value="recenttopics" ' , $lblock['body'] == 'recenttopics' ? 'selected' : '' , '>' . $txt['tp-ssi-recenttopics'] . '</option>';
					echo '
								<option value="recentposts" ' , $lblock['body'] == 'recentposts' ? 'selected' : '' , '>' . $txt['tp-ssi-recentposts'] . '</option>';
					echo '
								<option value="recentpoll" ' , $lblock['body'] == 'recentpoll' ? 'selected' : '' , '>' . $txt['tp-ssi-recentpoll'] . '</option>';
					echo '
								<option value="recentattachments" ' , $lblock['body'] == 'recentattachments' ? 'selected' : '' , '>' . $txt['tp-ssi-recentattachments'] . '</option>';
					echo '
								<option value="topboards" ' , $lblock['body'] == 'topboards' ? 'selected' : '' , '>' . $txt['tp-ssi-topboards'] . '</option>';
					echo '
								<option value="topreplies" ' , $lblock['body'] == 'topreplies' ? 'selected' : '' , '>' . $txt['tp-ssi-topreplies'] . '</option>';
					echo '
								<option value="topviews" ' , $lblock['body'] == 'topviews' ? 'selected' : '' , '>' . $txt['tp-ssi-topviews'] . '</option>';
					echo '
								<option value="toppoll" ' , $lblock['body'] == 'toppoll' ? 'selected' : '' , '>' . $txt['tp-ssi-toppoll'] . '</option>';
					echo '
								<option value="topposters" ' , $lblock['body'] == 'topposters' ? 'selected' : '' , '>' . $txt['tp-ssi-topposters'] . '</option>';
					echo '
								<option value="latestmember" ' , $lblock['body'] == 'latestmember' ? 'selected' : '' , '>' . $txt['tp-ssi-latestmember'] . '</option>';
					echo '
								<option value="randommember" ' , $lblock['body'] == 'randommember' ? 'selected' : '' , '>' . $txt['tp-ssi-randommember'] . '</option>';
					echo '
								<option value="online" ' , $lblock['body'] == 'online' ? 'selected' : '' , '>' . $txt['tp-ssi-online'] . '</option>';
					echo '
								<option value="welcome" ' , $lblock['body'] == 'welcome' ? 'selected' : '' , '>' . $txt['tp-ssi-welcome'] . '</option>';
					echo '
								<option value="calendar" ' , $lblock['body'] == 'calendar' ? 'selected' : '' , '>' . $txt['tp-ssi-calendar'] . '</option>';
					echo '
								<option value="birthday" ' , $lblock['body'] == 'birthday' ? 'selected' : '' , '>' . $txt['tp-ssi-birthday'] . '</option>';
					echo '
								<option value="holiday" ' , $lblock['body'] == 'holiday' ? 'selected' : '' , '>' . $txt['tp-ssi-holiday'] . '</option>';
					echo '
								<option value="event" ' , $lblock['body'] == 'event' ? 'selected' : '' , '>' . $txt['tp-ssi-event'] . '</option>';
					echo '
								<option value="recentevents" ' , $lblock['body'] == 'recentevents' ? 'selected' : '' , '>' . $txt['tp-ssi-recentevents'] . '</option>';
					echo '
								<option value="boardstats" ' , $lblock['body'] == 'boardstats' ? 'selected' : '' , '>' . $txt['tp-ssi-boardstats'] . '</option>';
					echo '
								<option value="news" ' , $lblock['body'] == 'news' ? 'selected' : '' , '>' . $txt['tp-ssi-news'] . '</option>';
					echo '
								<option value="boardnews" ' , $lblock['body'] == 'boardnews' ? 'selected' : '' , '>' . $txt['tp-ssi-boardnews'] . '</option>';
					echo '
								<option value="quicksearch" ' , $lblock['body'] == 'quicksearch' ? 'selected' : '' , '>' . $txt['tp-ssi-quicksearch'] . '</option>
							</select>
						</div>
					</td>
					</tr>';
				}
				elseif ($lblock['type'] == 'rss') {
					echo '
					<tr class="windowbg">
					<td class="blocks tp-table-outer-cell">
						<div class="padding-div tpcenter">
							' . $txt['tp-rssblock'] . '<input name="blockbody' . $lblock['id'] . '" value="' . htmlspecialchars((string) $lblock['body'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" style="width: 75%;">
						</div>
					</td>
					</tr>';
				}
				elseif ($lblock['type'] == 'module') {
					echo '
					<tr class="windowbg">
					<td class="blocks tp-table-outer-cell">
						<div class="padding-div tpcenter">
							<select name="blockbody' . $lblock['id'] . '" class="tp_blockselect">
								<option value="dl-stats" ' , $lblock['body'] == 'dl-stats' ? 'selected' : '' , '>' . $txt['tp-module1'] . '</option>
								<option value="dl-stats2" ' , $lblock['body'] == 'dl-stats2' ? 'selected' : '' , '>' . $txt['tp-module2'] . '</option>
								<option value="dl-stats3" ' , $lblock['body'] == 'dl-stats3' ? 'selected' : '' , '>' . $txt['tp-module3'] . '</option>
								<option value="dl-stats4" ' , $lblock['body'] == 'dl-stats4' ? 'selected' : '' , '>' . $txt['tp-module4'] . '</option>
								<option value="dl-stats5" ' , $lblock['body'] == 'dl-stats5' ? 'selected' : '' , '>' . $txt['tp-module5'] . '</option>
								<option value="dl-stats6" ' , $lblock['body'] == 'dl-stats6' ? 'selected' : '' , '>' . $txt['tp-module6'] . '</option>
								<option value="dl-stats7" ' , $lblock['body'] == 'dl-stats7' ? 'selected' : '' , '>' . $txt['tp-module7'] . '</option>
								<option value="dl-stats8" ' , $lblock['body'] == 'dl-stats8' ? 'selected' : '' , '>' . $txt['tp-module8'] . '</option>
								<option value="dl-stats9" ' , $lblock['body'] == 'dl-stats9' ? 'selected' : '' , '>' . $txt['tp-module9'] . '</option>
							</select>
						</div>
					</td>
					</tr>';
				}
				elseif ($lblock['type'] == 'articlebox') {
					// check to see if it is numeric
					if (!is_numeric($lblock['body'])) {
						$lblock['body'] = '';
					}
					echo '
					<tr class="windowbg">
					<td class="blocks tp-table-outer-cell">
						<div class="padding-div tpcenter">
							<select name="blockbody' . $lblock['id'] . '" class="tp_blockselect">
							<option value="0">' . $txt['tp-none2'] . '</option>';
					foreach ($context['TPortal']['edit_articles'] as $article) {
						echo '
							<option value="' . $article['id'] . '" ' ,$lblock['body'] == $article['id'] ? ' selected' : '' ,' >' . $article['subject_html'] . '</option>';
					}
					echo '
							</select>
						</div>
					</td>
					</tr>';
				}
				elseif ($lblock['type'] == 'categorybox') {
					// check to see if it is numeric
					if (!is_numeric($lblock['body'])) {
						$lblock['body'] = '';
					}

					echo '
					<tr class="windowbg">
					<td class="blocks tp-table-outer-cell">
						<div class="padding-div tpcenter">
							<select name="blockbody' . $lblock['id'] . '" class="tp_blockselect">
							<option value="0">' . $txt['tp-none2'] . '</option>';
					if (isset($context['TPortal']['catnames']) && count($context['TPortal']['catnames']) > 0) {
						foreach ($context['TPortal']['catnames'] as $cat => $val) {
							echo '
								<option value="' . $cat . '" ' , $lblock['body'] == $cat ? ' selected' : '' ,' >' . html_entity_decode($val) . '</option>';
						}
					}
					echo '
							</select>
						</div>
					</td>
					</tr>';
				}
				$n++;
			}
			echo '
					</tbody>
				</table>';
		}
	}

	echo '
			<div class="padding-div"><input type="submit" class="button floatnone" value="', $txt['tp-send'], '"></div>
		</form>
	</div>';
}

// Add Block Page
function template_addblock()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language;

	$side = $_GET['addblock'];
	$panels = ['1' => $txt['tp-leftpanel'], '2' => $txt['tp-rightpanel'], '3' => $txt['tp-centerpanel'], '4' => $txt['tp-frontpanel'], '5' => $txt['tp-bottompanel'], '6' => $txt['tp-toppanel'], '7' => $txt['tp-lowerpanel']];

	echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" enctype="multipart/form-data" action="' . $scripturl . '?action=tpadmin" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="addblock">
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-addblock'] . '</h3></div>
		<div id="add-block">
			<div class="windowbg noup">
				<dl class="tp_title settings">
					<dt><h3>' , $txt['tp-title'] , ':</h3>
					</dt>
					<dd>
						<input type="input" name="tp_addblocktitle" value="" size="50" style="max-width:97%;" required>
					</dd>
					<dt><h3>' , $txt['tp-choosepanel'] , '</h3></dt>
					<dd>
						<select size="1" name="tp_addblockpanel" required>
							<option value="" selected="selected">' , $txt['tp-makeselection'] , '</option>
							<option value="1" ' , $side == 'left' ? 'selected' : '' , ' />' . $txt['tp-leftpanel'] . '</option>
							<option value="2" ' , $side == 'right' ? 'selected' : '' , ' />' . $txt['tp-rightpanel'] . '</option>
							<option value="6" ' , $side == 'top' ? 'selected' : '' , ' />' . $txt['tp-toppanel'] . '</option>
							<option value="3" ' , $side == 'center' ? 'selected' : '' , ' />' . $txt['tp-centerpanel'] . '</option>
							<option value="4" ' , $side == 'front' ? 'selected' : '' , ' />' . $txt['tp-frontpanel'] . '</option>
							<option value="7" ' , $side == 'lower' ? 'selected' : '' , ' />' . $txt['tp-lowerpanel'] . '</option>
							<option value="5" ' , $side == 'bottom' ? 'selected' : '' , ' />' . $txt['tp-bottompanel'] . '</option>
						</select>
					</dd>
				</dl>
				<hr>
				<dl class="tp_title settings">
					<dt><h3>' , $txt['tp-chooseblock'] , '</h3></dt>
					<dd>
						<div class="tp_largelist2">
							<input type="radio" id="tp_addblock18" name="tp_addblock" value="18" checked /><label for="tp_addblock18">' . $txt['tp-blocktype18'] . '</label><br>
							<input type="radio" id="tp_addblock19" name="tp_addblock" value="19" /><label for="tp_addblock19">' . $txt['tp-blocktype19'] . '</label><br>
							<input type="radio" id="tp_addblock14" name="tp_addblock" value="14" /><label for="tp_addblock14">' . $txt['tp-blocktype14'] . '</label><br>
							<input type="radio" id="tp_addblock5" name="tp_addblock" value="5" /><label for="tp_addblock5">' . $txt['tp-blocktype5'] . '</label><br>
							' , $context['TPortal']['can_manage_code_blocks'] ? '
							<input type="radio" id="tp_addblock11" name="tp_addblock" value="11" /><label for="tp_addblock11">' . $txt['tp-blocktype11'] . '</label><br>
							<input type="radio" id="tp_addblock10" name="tp_addblock" value="10" /><label for="tp_addblock10">' . $txt['tp-blocktype10'] . '</label><br>' : '' , '
							<input type="radio" id="tp_addblock9" name="tp_addblock" value="9" /><label for="tp_addblock9">' . $txt['tp-blocktype9'] . '</label><br>
							<input type="radio" id="tp_addblock2" name="tp_addblock" value="2" /><label for="tp_addblock2">' . $txt['tp-blocktype2'] . '</label><br>
							<input type="radio" id="tp_addblock6" name="tp_addblock" value="6" /><label for="tp_addblock6">' . $txt['tp-blocktype6'] . '</label><br>
							<input type="radio" id="tp_addblock12" name="tp_addblock" value="12" /><label for="tp_addblock12">' . $txt['tp-blocktype12'] . '</label><br>
							<input type="radio" id="tp_addblock15" name="tp_addblock" value="15" /><label for="tp_addblock15">' . $txt['tp-blocktype15'] . '</label><br>
							<input type="radio" id="tp_addblock4" name="tp_addblock" value="4" /><label for="tp_addblock4">' . $txt['tp-blocktype4'] . '</label><br>
							<input type="radio" id="tp_addblock8" name="tp_addblock" value="8" /><label for="tp_addblock8">' . $txt['tp-blocktype8'] . '</label><br>
							<input type="radio" id="tp_addblock16" name="tp_addblock" value="16" /><label for="tp_addblock16">' . $txt['tp-blocktype16'] . '</label><br>
							<input type="radio" id="tp_addblock13" name="tp_addblock" value="13" /><label for="tp_addblock13">' . $txt['tp-blocktype13'] . '</label><br>
							<input type="radio" id="tp_addblock3" name="tp_addblock" value="3" /><label for="tp_addblock3">' . $txt['tp-blocktype3'] . '</label><br>
							<input type="radio" id="tp_addblock7" name="tp_addblock" value="7" /><label for="tp_addblock7">' . $txt['tp-blocktype7'] . '</label><br>
							<input type="radio" id="tp_addblock1" name="tp_addblock" value="1" /><label for="tp_addblock1">' . $txt['tp-blocktype1'] . '</label><br>
							<input type="radio" id="tp_addblock21" name="tp_addblock" value="21" /><label for="tp_addblock21">' . $txt['tp-blocktype21'] . '</label><br>
						</div>
					</dd>
				</dl>';

	if (!empty($context['TPortal']['blockcodes'])) {
		echo '
				<dl class="tp_title settings">
					<dt><h3>' , $txt['tp-chooseblocktype'] , '</h3></dt>
					<dd>
						<div class="tp_largelist2">';

		foreach ($context['TPortal']['blockcodes'] as $bc) {
			echo '
						<div class="padding-div">
							<input type="radio" id="tp_addblock' . $bc['name'] . '" name="tp_addblock" value="' . $bc['file'] . '"  />
							<label for="tp_addblock' . $bc['name'] . '"><span class="tp-strong">' . $bc['name'] . '</span> ' . $txt['tp-by'] . ' ' . $bc['author'] . '</b></label>
							<div style="margin: 4px 0; padding-left: 24px;" class="smalltext">' , $bc['text'] , '</div>
						</div>';
		}

		echo '
						</div>
					</dd>
				</dl>';
	}

	echo '
				<dl class="tp_title settings">
					<dt><h3 class="padding-div">' , $txt['tp-chooseblockcopy'] , '</h3></dt>
					<dd>
						<div class="tp_largelist2">';

	foreach ($context['TPortal']['copyblocks'] as $bc) {
		echo '
					<div class="padding-div">
						<input type="radio" id="tp_addblock_' . $bc['id'] . '" name="tp_addblock" value="mb_' . $bc['id'] . '"  /><label class="tp-strong" for="tp_addblock_' . $bc['id'] . '">' . $bc['title'] . ' </label> [' . $panels[$bc['bar']] . ']
					</div>';
	}

	echo '
						</div>
					</dd>
				</dl>
				<input type="submit" class="button" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">
			</div>
		</div>
	</form>';
}

// Block Access Page
function template_blockpublications()
{
	global $context, $scripturl, $txt;

	$panels = $context['TPortal']['block_publications'];
	$selected = $context['TPortal']['block_publication_tab'];
	$tabs = [];
	foreach ($context['TPortal']['block_publication_tabs'] as $panel) {
		$tabs[$panel] = [
			'text' => $panel === 'all' ? 'tp-block-publications-all' : 'tp-' . $panel . 'panel',
			'url' => $scripturl . '?action=tpadmin;sa=blocks;publication;block_tab=' . $panel,
			'active' => $panel === $selected,
			'custom' => $panel === $selected ? 'aria-current="page"' : '',
		];
	}
	echo '<div class="cat_bar"><h3 class="catbg">', $txt['tp-block-publications'], '</h3></div>
		<p class="information">', $txt['tp-block-publications-help'], '</p>';
	if (empty($context['TPortal']['use_block_scheduling'])) {
		echo '<p class="noticebox">', $txt['tp-block-publications-disabled'], '</p>';
	}
	tp_template_button_strip($tabs, 'left', ['id' => 'block-admin-tabs', 'responsive' => true]);
	echo '<div class="windowbg noup">';

	$session = ';' . $context['session_var'] . '=' . $context['session_id'];
	$editUrl = static function (array $block) use ($scripturl, $context, $session): string {
		return $scripturl . '?action=tpadmin;sa=editblock;id=' . $block['id'] . $session
			. (!empty($context['TPortal']['use_block_scheduling']) ? ';open_publication=1#tp-block-publication' : '');
	};
	foreach ($panels as $panel => $blocks) {
		$panelTitle = $txt['tp-' . $panel . 'sideblocks'] ?? $txt['tp-block-publications-unknown-panel'];
		echo '<details class="tp_form_section" data-tp-section="block-publication:', htmlspecialchars($panel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '" open><summary>', $panelTitle, '</summary>';
		template_tp_publication_overview_table($blocks, $txt['tp-block'], $txt['tp-block-publications-empty'], $txt['tp-block-access-untitled'], $editUrl);
		echo '</details>';
	}
	echo '</div>';
}

function template_articlepublications()
{
	global $context, $scripturl, $txt;

	$overview = $context['TPortal']['article_publications'];
	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	};
	echo '<div class="cat_bar"><h3 class="catbg">', $txt['tp-block-publications'], '</h3></div>
		<p class="information">', $txt['tp-article-publications-help'], '</p>';
	if (!$overview['enabled']) {
		echo '<p class="noticebox">', $txt['tp-article-publications-disabled'], '</p>';
	}
	echo '<form action="', $escape($scripturl), '" method="get" class="tp_pad">
		<input type="hidden" name="action" value="tpadmin">
		<input type="hidden" name="sa" value="articlepublications">
		<label for="tp-article-publications-category">', $txt['tp-category'], '</label>
		<select id="tp-article-publications-category" name="category">
			<option value="">', $txt['tp-block-publications-all'], '</option>';
	foreach ($overview['categories'] as $id => $title) {
		echo '<option value="', $id, '"', $id === $overview['selected'] ? ' selected' : '', '>', $escape($title), '</option>';
	}
	echo '</select> <button type="submit" class="button floatnone">', $txt['tp-article-publications-show'], '</button></form>
		<div class="windowbg noup">';

	$editUrl = static function (array $article) use ($scripturl, $overview): string {
		if (!$article['editable']) {
			return '';
		}
		return $scripturl . '?action=tpadmin;sa=editarticle;article=' . $article['id']
			. ($overview['enabled'] ? ';open_publication=1#tp-article-publication' : '');
	};
	if (!$overview['groups']) {
		echo '<div class="noticebox">', $txt['tp-article-publications-empty'], '</div>';
	}
	foreach ($overview['groups'] as $id => $articles) {
		echo '<div class="tp_pad"><span class="tp-strong">', $escape($overview['categories'][$id]), '</span></div>';
		template_tp_publication_overview_table($articles, $txt['tp-article'], $txt['tp-article-publications-empty'], $txt['tp-noname'], $editUrl);
	}
	echo '</div>';
}

function template_blockoverview()
{
	global $context, $txt, $scripturl;

	$blocks = $context['TPortal']['blockoverview'] ?? [];
	$activeTab = $context['TPortal']['block_overview_tab'];
	$openBlocks = $context['TPortal']['block_overview_open'] ?? [];
	$tabs = [];
	foreach ($context['TPortal']['block_overview_tabs'] as $tab) {
		$tabs[$tab] = [
			'text' => 'tp-' . $tab . 'panel',
			'url' => $scripturl . '?action=tpadmin;sa=blocks;overview;block_tab=' . $tab,
			'active' => $tab === $activeTab,
			'custom' => $tab === $activeTab ? 'aria-current="page"' : '',
		];
	}
	$groups = $context['TPmembergroups'] ?? [];
	$groupIds = array_column($groups, 'id');
	$groupCount = count($groupIds);
	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	};

	echo '
		<div class="cat_bar"><h3 class="catbg">', $txt['tp-blockoverview'], '</h3></div>
		<p class="information">', $txt['tp-block-access-help'], '</p>';
	tp_template_button_strip($tabs, 'left', ['id' => 'block-admin-tabs', 'responsive' => true]);

	echo '
	<div id="block-access" class="windowbg noup"
			data-no-groups="', $escape($txt['tp-block-access-no-groups']), '"
			data-all-groups="', $escape($txt['tp-block-access-all-groups']), '"
			data-group-count="', $escape($txt['tp-block-access-count']), '">
		<form accept-charset="', $context['character_set'], '" action="', $scripturl, '?action=tpadmin" method="post">
			<input type="hidden" name="sc" value="', $context['session_id'], '">
			<input type="hidden" name="tpadmin_form" value="blockoverview">
			<input type="hidden" name="block_tab" value="', $activeTab, '">
			<input type="hidden" name="open_blocks" value="">';

	if ($blocks === []) {
		echo '<p class="padding-div">', $txt['tp-block-access-empty'], '</p>';
	}
	else {
		foreach ($blocks as $block) {
			$id = (int) $block['id'];
			$selected = count(array_intersect($groupIds, $block['access']));
			$accessSummary = $selected === 0 ? $txt['tp-block-access-no-groups']
				: ($selected === $groupCount ? $txt['tp-block-access-all-groups']
					: sprintf($txt['tp-block-access-count'], $selected, $groupCount));
			$editUrl = $scripturl . '?action=tpadmin;sa=editblock;id=' . $id . ';' . $context['session_var'] . '=' . $context['session_id'];

			echo '
			<details class="tp-block-access-row" data-tp-section="block-access:', $id, '" data-block-id="', $id, '"', in_array($id, $openBlocks, true) ? ' open' : '', '>
				<summary>
					', $escape($block['title'] !== '' ? $block['title'] : $txt['tp-block-access-untitled']), '
					<span class="smalltext">', $txt['tp-blocktype' . $block['type']] ?? $txt['tp-blocktype0'], '</span>
					<span class="smalltext" data-block-access-summary aria-live="polite">', $escape($accessSummary), '</span>
				</summary>
				<input type="hidden" name="00000tpblock', $id, '" value="control">
				<div class="tp-block-access-groups">';

			foreach ($groups as $index => $group) {
				echo '
					<label><input type="checkbox" name="', sprintf('%05d', $index + 1), 'tpblock', $id, '" value="', (int) $group['id'], '"',
						in_array((string) $group['id'], $block['access'], true) ? ' checked' : '', '> ', $escape($group['name']), '</label>';
			}

			echo '
				</div>
				<div class="tp-block-access-actions">
					<span data-block-access-tools hidden>
						<button type="button" class="button" data-block-access-set="all">', $txt['tp-checkall'], '</button>
						<button type="button" class="button" data-block-access-set="none">', $txt['tp-block-access-clear-all'], '</button>
					</span>
					<a class="button" href="', $escape($editUrl), '">', $txt['tp-edit'], '</a>
				</div>
			</details>';
		}
		echo '<div class="padding-div"><button type="submit" class="button">', $escape($txt['save']), '</button></div>';
	}

	echo '
			<input type="hidden" name="block_access_complete" value="1">
		</form>
	</div>';
}

// Menu Manager Page
function template_menubox()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl, $language;

	// is it a single menu?
	if (isset($_GET['mid'])) {
		$mid = is_numeric($_GET['mid']) ? $_GET['mid'] : 0;
		if ($mid == 0) {
			template_smf_menu();
			return;
		}


		echo '
	<form accept-charset="', $context['character_set'], '" name="tpadmin_news" action="' . $scripturl . '?action=tpadmin" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '" />
		<input type="hidden" name="tpadmin_form" value="menuitems">
		<input type="hidden" name="tp_menuid" value="' . $mid . '">
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-menumanager'] . ' - ' . $context['TPortal']['menus'][$mid]['name'] . '</h3></div>
		<p class="information">' , $txt['tp-helpmenuitems'] , '</p>
		<div id="menu-manager">
			<div class="buttonlist righttext">
				<a class="button floatnone" href="', $scripturl, '?action=tpadmin;sa=addmenu;mid=', $mid, '">', $txt['tp-addmenuitem'], '</a>
			</div>
			<table class="table_grid tp_admin">
				<thead>
					<tr class="title_bar">
						<th scope="col" class="menuitems tp-table-outer-cell">
							<div class="tp-menu-grid">
							<div style="width:7%;" class="pos float-items">' . $txt['tp-pos'] . '</div>
							<div style="width:15%;" class="name float-items">' . $txt['tp-title'] . '</div>
							<div class="tp-menu-details title-admin-area float-items">
							<div style="width:10%;" class="title-admin-area float-items">' . $txt['tp-type'] . '</div>
							<div style="width:15%;" class="title-admin-area float-items">' . $txt['tp-menu-destination'] . '</div>
							<div style="width:10%;" class="title-admin-area float-items">' . $txt['tp-menu-indent'] . '</div>

							<div style="width:11%;" class="title-admin-area float-items">' . $txt['tp-windowopen'] . '</div>
							<div style="width:10%;" class="title-admin-area float-items">' . $txt['tp-sitemap_on'] . '</div>
								</div>
								<div class="tp-menu-actions-heading tpcenter">' . $txt['tp-actions'] . '</div>
							</div>
							<p class="clearthefloat"></p>
						</th>
					</tr>
				</thead>
				<tbody>';
		if (!empty($context['TPortal']['menubox'][$mid])) {
			$tn = sizeof($context['TPortal']['menubox'][$mid]);
			$n = 1;
			foreach ($context['TPortal']['menubox'][$mid] as $lbox) {
				$hasDestination = !in_array($lbox['type'], ['head', 'spac'], true);
				$sitemapEligible = in_array($lbox['type'], ['cats', 'arti', 'link'], true);
				$active = (int) $lbox['off'] === 0;
				$toggleLabel = $txt[$active ? 'tp-deactivate' : 'tp-activate'];
				echo '
					<tr class="windowbg', $hasDestination ? '' : ' tp-menu-layout-item', '">
					<td class="blocks tp-table-outer-cell">
						<div class="tp-menu-grid">
						<div style="width:7%;" class="adm-pos float-items">
							<input type="number" name="menu_pos' . $lbox['id'] . '" value="' . (empty($lbox['subtype']) ? '0' : $lbox['subtype']) . '" style="width: 5em">
						</div>
						<div style="width:15%;" class="adm-name float-items">
							<a href="' . $scripturl . '?action=tpadmin;linkedit=' . $lbox['id'] . ';' . $context['session_var'] . '=' . $context['session_id'] . '">' . $lbox['name'] . '</a>
						</div>
						<a href="" class="clickme" aria-expanded="false">' . $txt['tp-more'] . '</a>
						<div class="tp-menu-details box tp_floatleft" style="width:78%;">
							<div style="width:13%;" class="smalltext fullwidth-on-res-layout float-items">
								<div class="show-on-responsive">' . $txt['tp-type'] . '</div>';
				if ($lbox['type'] == 'cats') {
					echo $txt['tp-category'];
				}
				elseif ($lbox['type'] == 'arti') {
					echo $txt['tp-article'];
				}
				elseif ($lbox['type'] == 'head') {
					echo $txt['tp-header'];
				}
				elseif ($lbox['type'] == 'spac') {
					echo $txt['tp-spacer'];
				}
				elseif ($lbox['type'] == 'menu') {
					echo $txt['tp-menu'];
				}
				else {
					echo $txt['tp-link'];
				}

				echo '
							</div>
							<div style="width:19.2%; overflow:hidden;" class="smalltext fullwidth-on-res-layout float-items tp-menu-link-field">
								<div class="show-on-responsive">' . $txt['tp-menu-destination'] . '</div>
								<div class="size-on-responsive">';
				if ($lbox['type'] == 'cats') {
					// is it a cats ( category)?
					foreach ($context['TPortal']['editcats'] as $bmg) {
						if ($lbox['IDtype'] == $bmg['id']) {
							echo html_entity_decode($bmg['name']);
						}
					}
				}
				elseif ($lbox['type'] == 'arti') {
					// or a arti (article)?
					foreach ($context['TPortal']['edit_articles'] as $bmg) {
						if ($lbox['IDtype'] == $bmg['id']) {
							echo $bmg['subject_html'];
						}
					}
				}
				elseif ($lbox['type'] == 'head') {
					// or a head (header)?
					echo ' ';
				}
				elseif ($lbox['type'] == 'spac') {
					echo ' ';
				}
				elseif ($lbox['type'] == 'menu') {
					echo '<span title="' . $lbox['IDtype'] . '">' . $lbox['IDtype'] . '</span>';
				}
				else {
					// its a link then.
					echo '<span title="' . $lbox['IDtype'] . '">' . $lbox['IDtype'] . '</span>';
				}

				echo '
								</div>
							</div>
								<div style="width:13%;" class="smalltext fullwidth-on-res-layout float-items">';
				if ($lbox['type'] !== 'menu') {
					echo '
									<div class="show-on-responsive">' . $txt['tp-menu-indent'] . '</div>
									<select name="menu_sub', (int) $lbox['id'], '" aria-label="', htmlspecialchars($txt['tp-menu-indent'], ENT_QUOTES), '">';
					for ($level = 0; $level <= 3; $level++) {
						echo '<option value="', $level, '"', (int) $lbox['sub'] === $level ? ' selected' : '', '>', $level, '</option>';
					}
					echo '</select>';
				}
				else {
					echo '
									<div class="show-on-responsive">' . $txt['tp-menu-indent'] . '</div>
									' . $txt['tp-none'] . '';
				}
				echo '
								</div>
								<div style="width:15%;" class="smalltext fullwidth-on-res-layout float-items tp-menu-link-field">';
				if ($hasDestination) {
					echo '
									<div class="show-on-responsive">' . $txt['tp-windowopen'] . '</div>';
					if ($lbox['newlink'] == '1') {
						echo $txt['tp-windowmenu'];
					}
					else {
						echo $txt['tp-nowindowmenu'];
					}
				}
				echo '
								</div>
								<div style="width:15%;" class="smalltext fullwidth-on-res-layout float-items', $sitemapEligible ? '' : ' tp-menu-link-field', '">';
				if ($sitemapEligible) {
					echo '
									<div class="show-on-responsive">' . $txt['tp-sitemap_on'] . '</div>
									<select name="tp_menu_sitemap', (int) $lbox['id'], '" aria-label="', htmlspecialchars($txt['tp-sitemap_on'], ENT_QUOTES), '">
										<option value="1"', in_array($lbox['id'], $context['TPortal']['sitemap']) ? ' selected' : '', '>', $txt['tp-yes'], '</option>
										<option value="0"', in_array($lbox['id'], $context['TPortal']['sitemap']) ? '' : ' selected', '>', $txt['tp-no'], '</option>
									</select>';
				}
				echo '
								</div>
								<p class="clearthefloat"></p>
							</div>
							<div class="tp-menu-actions tpcenter">
								<div class="tp-icon-buttons">
										<a class="button floatnone tp-admin-icon-button" href="', $scripturl, '?action=tpadmin;', $active ? 'linkoff=' : 'linkon=', (int) $lbox['id'], ';mid=', $mid, ';', $context['session_var'], '=', $context['session_id'], '"><img title="', $toggleLabel, '" src="', $settings['tp_images_url'], $active ? '/TPactive2.png' : '/TPactive1.png', '" alt="', $toggleLabel, '"></a>
										<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;linkedit=' . $lbox['id'] . ';' . $context['session_var'] . '=' . $context['session_id'] . '">
										<img title="' . $txt['tp-edit'] . '" src="' . $settings['tp_images_url'] . '/TPconfig_sm.png" alt="' . $txt['tp-edit'] . '"  /></a>
										<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tpadmin;' . $context['session_var'] . '=' . $context['session_id'] . ';linkdelete=' . $lbox['id'] . ';mid=' , (isset($_GET['mid']) && is_numeric($_GET['mid'])) ? $_GET['mid'] : 0 , '" onclick="javascript:return confirm(\'' . $txt['tp-suremenu'] . '\')"><img title="' . $txt['tp-delete'] . '" src="' . $settings['tp_images_url'] . '/TPdelete2.png" alt="' . $txt['tp-delete'] . '"  /></a>
								</div>
							</div>
							</div>
							<p class="clearthefloat"></p>
						</td>
						</tr>';
				$n++;
			}
		}
		else {
			echo '
				<tr class="windowbg">
					<td class="smalltext fullwidth-on-res-layout float-items">
					<div>' . $txt['tp-nomenuitem'] . '</div>
					</td>
				</tr>';
		}
		echo '
				</tbody>
			</table>';
	}

	else {
		template_menu_overview();
		return;
	}
	echo '
			<div class="padding-div">
				<input type="submit" class="button" name="' . $txt['tp-send'] . '" value="' . $txt['tp-send'] . '">
			</div>
		</div>
	</form>';
}

function template_menu_overview()
{
	global $context, $settings, $scripturl, $txt;

	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	};
	$adminUrl = $scripturl . '?action=tpadmin';
	$menuUrl = $adminUrl . ';sa=menubox;mid=';
	$session = $context['session_var'] . '=' . $context['session_id'];
	$menus = $context['TPortal']['menus'];
	$editLabel = $escape($txt['tp-edit']);
	$deleteLabel = $escape($txt['tp-delete']);

	echo '
	<div class="cat_bar"><h3 class="catbg">', $txt['tp-menumanager'], '</h3></div>
	<form id="tp-add-menu" accept-charset="', $context['character_set'], '" action="', $adminUrl, '" method="post" hidden>
		<input type="hidden" name="sc" value="', $context['session_id'], '">
		<input type="hidden" name="tpadmin_form" value="menuadd">
	</form>
	<form id="single-menus" accept-charset="', $context['character_set'], '" action="', $adminUrl, '" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '">
		<input type="hidden" name="tpadmin_form" value="menus">
		<p class="information">', $txt['tp-helpmenus'], '</p>
		<table class="table_grid tp_admin">
			<thead>
				<tr class="title_bar">
					<th scope="col" class="lefttext">', $txt['tp-title'], '</th>
					<th scope="col" class="menu-overview-actions">', $txt['tp-actions'], '</th>
				</tr>
			</thead>
			<tbody>
				<tr class="windowbg">
					<td><strong>', $txt['tp-internalmenu'], '</strong></td>
					<td class="menu-overview-actions">
						<div class="tp-icon-buttons">
						<a class="button floatnone tp-admin-icon-button" href="', $escape($menuUrl . '0'), '" title="', $editLabel, '"><img height="16" src="', $settings['tp_images_url'], '/TPconfig_sm.png" alt="', $editLabel, '"></a>
						</div>
					</td>
				</tr>';

	foreach ($menus as $menu) {
		$id = (int) $menu['id'];
		if ($id === 0) {
			continue;
		}

		$deleteUrl = $adminUrl . ';' . $session . ';linkdelete=' . $id . ';fullmenu';
		echo '
				<tr class="windowbg">
					<td><input type="text" name="tp_menu_name', $id, '" value="', $escape($menu['name']), '" aria-label="', $escape($txt['tp-title']), '" required></td>
					<td class="menu-overview-actions">
						<div class="tp-icon-buttons">
						<a class="button floatnone tp-admin-icon-button" href="', $escape($menuUrl . $id), '" title="', $editLabel, '"><img height="16" src="', $settings['tp_images_url'], '/TPconfig_sm.png" alt="', $editLabel, '"></a>
						<a class="button floatnone tp-admin-icon-button" href="', $escape($deleteUrl), '" data-confirm="', $escape($txt['tp-suremenu']), '" onclick="return confirm(this.dataset.confirm);" title="', $deleteLabel, '"><img height="16" src="', $settings['tp_images_url'], '/TPdelete2.png" alt="', $deleteLabel, '"></a>
						</div>
					</td>
				</tr>';
	}

	if (count($menus) > 1) {
		echo '
				<tr class="windowbg">
					<td colspan="2" class="righttext"><button type="submit" class="button floatnone">', $txt['save'], '</button></td>
				</tr>';
	}

	echo '
			</tbody>
			<tfoot>
				<tr class="windowbg">
					<td colspan="2">
						<div class="menu-overview-add">
							<input type="text" name="tp_menu_title" form="tp-add-menu" placeholder="', $escape($txt['tp-new-menu']), '" aria-label="', $escape($txt['tp-new-menu']), '" required>
							<button type="submit" form="tp-add-menu" class="button floatnone">', $txt['tp-addmenu'], '</button>
						</div>
					</td>
				</tr>
			</tfoot>
		</table>
	</form>';
}


function template_smf_menu()
{
	global $context, $settings, $scripturl, $txt;

	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	};
	$session = $context['session_var'] . '=' . $context['session_id'];
	$adminUrl = $scripturl . '?action=tpadmin';
	$columns = ['tp-menu-destination', 'tp-menu-place-after', 'tp-pos', 'tp-menu-icon', 'tp-windowopen'];
	$destinationLabels = [
		'arti' => 'tp-article',
		'cats' => 'tp-article-category',
		'dlitem' => 'tp-download',
		'dlcat' => 'tp-menu-download-category',
		'link' => 'tp-menu-url',
		'separator' => 'tp-menu-separator',
	];
	foreach (tp_menu_actions() as $key => [$route, $label]) {
		$destinationLabels[$key] = $label;
	}

	echo '
	<div class="cat_bar"><h3 class="catbg">', $txt['tp-internalmenu'], '</h3></div>
	<p class="information">', $txt['tp-smf-menu-help'], '</p>
	<div id="smf-menu-manager">
		<div class="buttonlist righttext">
			<a class="button floatnone" href="', $adminUrl, ';sa=addmenu;mid=0">', $txt['tp-addmenuitem'], '</a>
		</div>
		<form action="', $escape($adminUrl), '" method="post">
		<input type="hidden" name="', $escape($context['session_var']), '" value="', $escape($context['session_id']), '">
		<input type="hidden" name="tpadmin_form" value="smfmenupositions">
		<table class="table_grid tp_admin">
			<thead>
				<tr class="title_bar">
					<th scope="col" class="menuitems tp-table-outer-cell">
						<div class="tp-menu-grid">
							<div class="name float-items">', $txt['tp-menu-label'], '</div>
							<div class="tp-menu-details title-admin-area float-items">';
	foreach ($columns as $column) {
		echo '
							<div class="float-items', in_array($column, ['tp-pos', 'tp-menu-icon'], true) ? ' tpcenter' : '', '">', $txt[$column === 'tp-menu-icon' ? 'tp-icon' : $column], '</div>';
	}
	echo '
							</div>
							<div class="tp-menu-actions-heading tpcenter">', $txt['tp-actions'], '</div>
						</div>
						<p class="clearthefloat"></p>
					</th>
				</tr>
			</thead>
			<tbody>';

	if (empty($context['TPortal']['smf_menu_buttons'])) {
		echo '
				<tr class="windowbg"><td class="smalltext fullwidth-on-res-layout float-items">', $txt['tp-nomenuitem'], '</td></tr>';
	}

	$hasSubmenus = false;
	foreach (tp_order_smf_menu_rows($context['TPortal']['smf_menu_buttons'] ?? [], $context['menu_buttons'] ?? []) as $button) {
		if (isset($button['heading'])) {
			echo '
				<tr class="windowbg">
					<td class="blocks tp-table-outer-cell">
						<div class="tp-menu-grid">
							<div class="adm-name float-items"><strong>', $escape($button['heading']), '</strong></div>
						</div>
					</td>
				</tr>';
			continue;
		}

		$id = (int) $button['id'];
		$hasSubmenus = $hasSubmenus || isset($button['submenu_pos']);
		$active = (int) $button['off'] === 0;
		$position = $button['position'];
		$parent = strpos($position, 'child:') === 0 ? substr($position, 6) : '';
		$positionTitle = $parent === ''
			? strip_tags($context['menu_buttons'][$position]['title'] ?? $position)
			: sprintf($txt['tp-menu-child-of'], $context['TPortal']['smf_menu_parents'][$parent] ?? strip_tags($context['menu_buttons'][$parent]['title'] ?? $parent));
		$editUrl = $adminUrl . ';linkedit=' . $id . ';' . $session;
		$toggleUrl = $adminUrl . ($active ? ';linkoff=' : ';linkon=') . $id . ';mid=0;' . $session;
		$deleteUrl = $adminUrl . ';linkdelete=' . $id . ';mid=0;' . $session;
		$details = [
			'tp-menu-destination' => $txt[$destinationLabels[$button['destination_type']] ?? 'tp-menu-url'],
			'tp-menu-place-after' => $positionTitle === '' ? $txt['tp-none'] : $escape($positionTitle),
			'tp-pos' => '',
			'tp-menu-icon' => empty($button['menuicon_url']) ? $txt['tp-none'] : '<img src="' . $escape($button['menuicon_url']) . '" alt="' . $escape($button['menuicon']) . '">',
			'tp-windowopen' => $button['newlink'] == '1' ? $txt['tp-windowmenu'] : $txt['tp-nowindowmenu'],
		];

		echo '
				<tr class="windowbg">
					<td class="blocks tp-table-outer-cell">
						<div class="tp-menu-grid">
							<div class="adm-name float-items"><a', $parent === '' ? '' : ' class="tp-smf-submenu-name"', ' href="', $escape($editUrl), '">', $escape($button['destination_type'] === 'separator' ? $txt['tp-menu-separator'] : $button['name']), '</a></div>
						<a href="" class="clickme" aria-expanded="false">', $txt['tp-more'], '</a>
						<div class="tp-menu-details box tp_floatleft">';
		foreach ($details as $column => $value) {
			echo '
							<div class="smalltext fullwidth-on-res-layout float-items', in_array($column, ['tp-pos', 'tp-menu-icon'], true) ? ' tpcenter' : '', '">';
			if ($column !== 'tp-pos' || isset($button['submenu_pos'])) {
				echo '
								<div class="show-on-responsive">', $txt[$column === 'tp-menu-icon' ? 'tp-icon' : $column], '</div>
								<div class="size-on-responsive">', $value;
				if ($column === 'tp-pos') {
					echo '<input type="number" class="tp_compact_input tp-smf-submenu-pos" name="tp_submenu_pos[', $id, ']" value="', $button['submenu_pos'], '" min="1" max="2147483647" required aria-label="', $escape($txt['tp-pos'] . ' ' . $button['name']), '">';
				}
				echo '</div>';
			}
			echo '
							</div>';
		}
		echo '
							<p class="clearthefloat"></p>
						</div>
						<div class="tp-menu-actions tpcenter">
							<div class="tp-icon-buttons">
									<a class="button floatnone tp-admin-icon-button" href="', $escape($toggleUrl), '"><img src="', $settings['tp_images_url'], $active ? '/TPactive2.png' : '/TPactive1.png', '" alt="', $txt[$active ? 'tp-deactivate' : 'tp-activate'], '" title="', $txt[$active ? 'tp-deactivate' : 'tp-activate'], '"></a>
									<a class="button floatnone tp-admin-icon-button" href="', $escape($editUrl), '"><img src="', $settings['tp_images_url'], '/TPconfig_sm.png" alt="', $txt['tp-edit'], '" title="', $txt['tp-edit'], '"></a>
									';
		if (!empty($button['protected'])) {
			echo '<button type="button" class="button floatnone tp-admin-icon-button" disabled title="', $escape($txt['tp-menu-protected']), '"><img src="', $settings['tp_images_url'], '/TPlock1.png" alt="', $escape($txt['tp-menu-protected']), '"></button>';
		}
		else {
			echo '<a class="button floatnone tp-admin-icon-button" href="', $escape($deleteUrl), '" data-confirm="', $escape($txt['tp-suremenu']), '" onclick="return confirm(this.dataset.confirm);"><img src="', $settings['tp_images_url'], '/TPdelete2.png" alt="', $txt['tp-delete'], '" title="', $txt['tp-delete'], '"></a>';
		}
		echo '
							</div>
						</div>
						</div>
						<p class="clearthefloat"></p>
					</td>
				</tr>';
	}

	echo '
			</tbody>
		</table>';
	if ($hasSubmenus) {
		echo '
		<div class="padding-div righttext"><button type="submit" class="button floatnone">', $txt['save'], '</button></div>';
	}
	echo '
		</form>
	</div>';
}


function template_addmenu()
{
	template_menucore();
}


function template_linkmanager()
{
	global $context;

	if (!empty($context['TPortal']['editmenuitem'])) {
		template_menucore($context['TPortal']['editmenuitem']);
	}
}

function template_menucore(array $item = [])
{
	global $context, $txt, $scripturl;

	$editing = isset($item['id']);
	$mid = (int) ($item['menuID'] ?? $_GET['mid'] ?? 0);
	$menus = $context['TPortal']['menus'];
	if (!empty($item['protected'])) {
		$menus = [0 => $menus[0]];
	}
	$mid = isset($menus[$mid]) ? $mid : 0;
	$mainMenu = $mid === 0;
	$type = $item['type'] ?? 'link';
	$destination = (string) ($item['IDtype'] ?? '');
	$position = !empty($item['position']) ? $item['position'] : 'home';
	$parent = strpos($position, 'child:') === 0 ? substr($position, 6) : '';
	$topLevel = $mainMenu && $parent === '';
	$isSeparator = $type === 'separator';
	$actions = tp_menu_actions();
	$showAutoTitle = isset($actions[$type]) || (!empty($item['protected']) && $type === 'link' && $destination === '#');
	$automatic = $showAutoTitle && !empty($item['auto_title']);
	$showTranslations = !$automatic && !empty($context['TPortal']['menu_title_languages']) && !$isSeparator && $type !== 'spac';
	$showVisibility = $mainMenu && !$isSeparator;
	$hasLink = !in_array($type, ['head', 'spac', 'separator'], true);
	$parents = [];
	foreach ($context['menu_buttons'] ?? [] as $key => $button) {
		if (!preg_match('/^tpbutton[0-9]+$/D', $key)) {
			$parents[$key] = strip_tags($button['title']);
		}
	}
	$parents += $context['TPortal']['smf_menu_parents'];
	unset($parents['item:' . ($item['id'] ?? 0)]);
	if (!empty($item['protected'])) {
		$parents = [];
	}
	if ($parent !== '' && !isset($parents[$parent])) {
		$parents[$parent] = $parent;
	}
	$indent = (int) ($item['sub'] ?? 0);
	$icons = $context['TPortal']['menu_icons'];
	$selectedIcon = (string) ($item['menuicon'] ?? (isset($icons['menu_tpmenu.png']) ? 'menu_tpmenu.png' : ''));
	$iconPreview = $icons[$selectedIcon] ?? '';
	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	};

	$destinations = [
		'arti' => ['tp-article', 'tp_menu_article', 'tp-menu-select-article', $context['TPortal']['edit_articles'], 'subject_html'],
		'cats' => ['tp-article-category', 'tp_menu_category', 'tp-menu-select-category', $context['TPortal']['editcats'], 'name'],
		'dlitem' => ['tp-download', 'tp_menu_dlitem', 'tp-menu-download-select', $context['TPortal']['menu_downloads']['dlitem'], 'name'],
		'dlcat' => ['tp-menu-download-category', 'tp_menu_dlcat', 'tp-menu-download-category-select', $context['TPortal']['menu_downloads']['dlcat'], 'name'],
	];
	$blockAttributes = ' data-menu-block' . ($mainMenu ? ' hidden disabled' : '');
	$destinationOptions = [
		'link' => [$txt['tp-menu-url'], ''],
		'separator' => [$txt['tp-menu-separator'], ' data-menu-separator' . ($mainMenu && !$topLevel ? '' : ' hidden disabled')],
		'head' => [$txt['tp-header'], $blockAttributes],
		'spac' => [$txt['tp-spacer'], $blockAttributes],
	];
	foreach ($destinations as $key => [$label, $field, $placeholder, $rows]) {
		$destinationOptions[$key] = [$txt[$label], $type !== $key && empty($rows) ? ' disabled' : ''];
	}
	foreach ($actions as $key => [$route, $label]) {
		$destinationOptions[$key] = [$txt[$label], ' data-menu-action'];
	}
	uasort($destinationOptions, static function ($a, $b) {
		return strnatcasecmp($a[0], $b[0]);
	});

	echo '
	<div class="cat_bar"><h3 class="catbg">', $txt[$editing ? 'tp-editmenu' : 'tp-new-menu-item'], '</h3></div>';
	if ($editing) {
		$navigation = tp_menu_item_navigation($item);
		if (!empty($navigation['previous']) || !empty($navigation['next'])) {
			echo '
	<div class="buttonlist righttext">';
			foreach ($navigation as $direction => $id) {
				if ($id !== null) {
					$editUrl = $scripturl . '?action=tpadmin;linkedit=' . $id . ';' . $context['session_var'] . '=' . $context['session_id'];
					echo '
		<a class="button floatnone" href="', $escape($editUrl), '">', $txt['tp-menu-' . $direction . '-item'], '</a>';
				}
			}
			echo '
	</div>';
		}
	}
	echo '
	<form id="tp-menu-item" accept-charset="', $context['character_set'], '" action="', $scripturl, '?action=tpadmin" method="post">
		<input type="hidden" name="sc" value="', $context['session_id'], '">
		<input type="hidden" name="tpadmin_form" value="', $editing ? 'singlemenuedit' : 'menuaddsingle', '">';
	if ($editing) {
		echo '
		<input type="hidden" name="tpadmin_form_id" value="', (int) $item['id'], '">';
	}

	echo '
		<div class="windowbg noup">
		<dl class="tp_title settings">
			<dt><label for="tp_menu_menuid">', $txt['tp-menu-add-to'], '</label></dt>
			<dd><select name="tp_menu_menuid" id="tp_menu_menuid">';
	foreach ($menus as $id => $menu) {
		echo '
				<option value="', (int) $id, '"', (int) $id === $mid ? ' selected' : '', '>', $escape($menu['name']), '</option>';
	}

	echo '
			</select></dd>
			<dt data-menu-scope="main"', $mainMenu ? '' : ' hidden', '><label for="tp_menu_parent">', $txt['tp-menu-parent'], '</label></dt>
			<dd data-menu-scope="main"', $mainMenu ? '' : ' hidden', '>
				<select name="tp_menu_parent" id="tp_menu_parent"', $mainMenu ? '' : ' disabled', '>
					<option value="">', $txt['tp-menu-top-level'], '</option>';
	foreach ($parents as $key => $title) {
		echo '
					<option value="', $escape($key), '"', (string) $key === $parent ? ' selected' : '', '>', $escape($title), '</option>';
	}
	echo '
				</select>
			</dd>
			<dt><label for="tp_menu_type">', $txt['tp-menu-destination'], '</label></dt>
			<dd><select name="tp_menu_type" id="tp_menu_type">';
	foreach ($destinationOptions as $key => [$label, $attributes]) {
		echo '
				<option value="', $key, '"', $attributes, $type === $key ? ' selected' : '', '>', $label, '</option>';
	}

	echo '
			</select></dd>
			<dt data-menu-destination="link"', $type === 'link' ? '' : ' hidden', '><label for="tp_menu_link">', $txt['tp-menu-url'], '</label></dt>
			<dd data-menu-destination="link"', $type === 'link' ? '' : ' hidden', '><input type="text" name="tp_menu_link" id="tp_menu_link" size="40" value="', $type === 'link' ? $escape($destination) : '', '"', $type === 'link' ? ' required' : ' disabled', '></dd>';

	foreach ($destinations as $key => [$label, $field, $placeholder, $rows, $nameKey]) {
		$selected = $type === $key;
		$found = false;
		echo '
			<dt data-menu-destination="', $key, '"', $selected ? '' : ' hidden', '><label for="', $field, '">', $txt[$label], '</label></dt>
			<dd data-menu-destination="', $key, '"', $selected ? '' : ' hidden', '><select name="', $field, '" id="', $field, '"', $selected ? ' required' : ' disabled', '>
				<option value="">', $txt[$placeholder], '</option>';
		foreach ($rows as $row) {
			$matches = $selected && (string) $row['id'] === $destination;
			$found = $found || $matches;
			echo '
				<option value="', (int) $row['id'], '"', $matches ? ' selected' : '', '>', $escape($row[$nameKey]), '</option>';
		}
		if ($selected && !$found && (int) $destination > 0) {
			echo '
				<option value="', (int) $destination, '" selected>#', (int) $destination, '</option>';
		}
		echo '
			</select></dd>';
	}

	echo '
			<dt data-menu-label', $isSeparator ? ' hidden' : '', '><label for="tp_menu_name">', $txt['tp-menu-label'], '</label></dt>
			<dd data-menu-label', $isSeparator ? ' hidden' : '', '><input type="text" name="tp_menu_name" id="tp_menu_name" size="40" value="', $escape($item['name'] ?? ''), '"', $automatic ? ' readonly' : ($isSeparator ? ' disabled' : ($type === 'spac' ? '' : ' required')), '></dd>
			<dt data-menu-auto-title', $showAutoTitle ? '' : ' hidden', '>
				<a href="', $scripturl, '?action=helpadmin;help=tp-menu-auto-title-help" onclick="return reqOverlayDiv(this.href);" aria-label="', $escape($txt['help'] . ' - ' . $txt['tp-menu-auto-title']), '">
					<span class="tptooltip" title="', $escape($txt['tp-menu-auto-title-help']), '"></span>
				</a><label for="tp_menu_auto_title">', $txt['tp-menu-auto-title'], '</label>
			</dt>
			<dd data-menu-auto-title', $showAutoTitle ? '' : ' hidden', '>
				<input type="checkbox" id="tp_menu_auto_title" name="tp_menu_auto_title" value="1" aria-describedby="tp_menu_auto_help"', !empty($item['protected']) ? ' data-menu-root' : '', !empty($item['auto_title']) ? ' checked' : '', $showAutoTitle ? '' : ' disabled', '>
				<span hidden id="tp_menu_auto_help">', $txt['tp-menu-auto-title-help'], '</span>
			</dd>
			<dt data-menu-scope="top"', $topLevel ? '' : ' hidden', '><label for="tp_menu_position">', $txt['tp-menu-place-after'], '</label></dt>
			<dd data-menu-scope="top"', $topLevel ? '' : ' hidden', '><select name="tp_menu_position" id="tp_menu_position"', $topLevel ? '' : ' disabled', '>';
	foreach ($context['menu_buttons'] as $key => $button) {
		echo '
				<option value="', $escape($key), '"', $key === $position ? ' selected' : '', '>', $button['title'], '</option>';
	}

	echo '
			</select></dd>
			<dt data-menu-link', $hasLink ? '' : ' hidden', '><label for="tp_menu_newlink">', $txt['tp-menu-new-tab'], '</label></dt>
			<dd data-menu-link', $hasLink ? '' : ' hidden', '><input type="checkbox" name="tp_menu_newlink" id="tp_menu_newlink" value="1"', $hasLink ? '' : ' disabled', !empty($item['newlink']) ? ' checked' : '', '></dd>
			<dt data-menu-scope="top"', $topLevel ? '' : ' hidden', '>
				<a href="', $scripturl, '?action=helpadmin;help=tp-menu-icon2" onclick="return reqOverlayDiv(this.href);" aria-label="', $escape($txt['help'] . ' - ' . $txt['tp-menu-icon']), '">
					<span class="tptooltip" title="', $escape($txt['help']), '"></span>
				</a><label for="tp_menu_icon">', $txt['tp-menu-icon'], '</label>
			</dt>
			<dd data-menu-scope="top"', $topLevel ? '' : ' hidden', '>
				<select name="tp_menu_icon" id="tp_menu_icon"', $topLevel ? '' : ' disabled', '>
					<option value="">', $txt['tp-none'], '</option>';
	foreach ($icons as $icon => $preview) {
		echo '
					<option value="', $escape($icon), '" data-preview="', $escape($preview), '"', $icon === $selectedIcon ? ' selected' : '', '>', $escape($icon), '</option>';
	}
	if ($selectedIcon !== '' && $selectedIcon !== '0' && !isset($icons[$selectedIcon])) {
		echo '
					<option value="', $escape($selectedIcon), '" selected>', $escape($selectedIcon), '</option>';
	}

	echo '
				</select>
				<img id="tp-menu-icon-preview" alt="" width="24" height="24"', $iconPreview !== '' ? ' src="' . $escape($iconPreview) . '"' : ' hidden', '>
			</dd>
			<dt data-menu-scope="top" style="padding-top: 1lh;"', $topLevel ? '' : ' hidden', '><label for="tp-menu-icon-upload">', $txt['tp-menu-icon-upload'], '</label></dt>
			<dd data-menu-scope="top" style="padding-top: 1lh;"', $topLevel ? '' : ' hidden', '>
				<input type="file" id="tp-menu-icon-upload" accept="image/png,image/jpeg,image/gif" disabled
					data-upload-url="', $escape($scripturl . '?action=tpadmin;sa=uploadmenuicon'), '"
					data-session-var="', $escape($context['session_var']), '" data-session-id="', $escape($context['session_id']), '"
					data-max-bytes="', TP_MENU_ICON_MAX_KB * 1024, '" data-uploading="', $escape($txt['tp-menu-icon-uploading']), '"
					data-too-large="', $escape(sprintf($txt['tp-image-too-large'], TP_MENU_ICON_MAX_KB)), '"
					data-upload-failed="', $escape($txt['tp-menu-icon-upload-failed']), '" aria-describedby="tp-menu-icon-upload-help">
				<div id="tp-menu-icon-upload-help" class="smalltext">', sprintf($txt['tp-menu-icon-upload-help'], TP_MENU_ICON_MAX_KB), '</div>
				<div id="tp-menu-icon-upload-status" class="smalltext" role="status"></div>
			</dd>
			<dt data-menu-scope="block"', $mainMenu ? ' hidden' : '', '><label for="tp_menu_sub">', $txt['tp-menu-indent'], '</label></dt>
			<dd data-menu-scope="block"', $mainMenu ? ' hidden' : '', '><select name="tp_menu_sub" id="tp_menu_sub"', $mainMenu ? ' disabled' : '', '>
				<option value="0">', $txt['tp-menu-no-indent'], '</option>';
	for ($level = 1; $level <= 3; $level++) {
		echo '
				<option value="', $level, '"', $level === $indent ? ' selected' : '', '>', sprintf($txt['tp-menu-indent-level'], $level), '</option>';
	}

	echo '
			</select></dd>
		</dl>
		<hr data-menu-section-divider', $showTranslations || $showVisibility ? '' : ' hidden', '>';
	if (!empty($context['TPortal']['menu_title_languages'])) {
		echo '
		<details class="tp_form_section" data-tp-section="menu-item:translations" data-menu-translations', $showTranslations ? '' : ' hidden', '>
			<summary>', $txt['tp-menu-language-titles'], '</summary>
			<p class="smalltext">', $txt['tp-menu-language-titles-help'], '</p>
			<dl class="tp_title settings">';
		foreach ($context['TPortal']['menu_title_languages'] as $languageId => $languageName) {
			$field = 'tp_menu_title_' . $escape($languageId);
			echo '
				<dt><label for="', $field, '">', $escape($languageName), '</label></dt>
				<dd><input type="text" id="', $field, '" name="tp_menu_titles[', $escape($languageId), ']" size="40" value="', $escape($item['language_titles'][$languageId] ?? ''), '"', $showTranslations ? '' : ' disabled', '></dd>';
		}
		echo '
			</dl>
		</details>';
	}
	echo '
		<details class="tp_form_section" data-tp-section="menu-item:visibility" data-menu-scope="main"', $showVisibility ? '' : ' hidden', '>
			<summary id="tp-menu-visible-groups">', $txt['tp-menu-visible-groups'], '</summary>
			<fieldset aria-labelledby="tp-menu-visible-groups"', $showVisibility ? '' : ' disabled', '>
				<p class="smalltext">', $txt['tp-menu-visible-groups-help'], '</p>
				<p class="smalltext">', $txt['tp-menu-action-groups-help'], '</p>
				<div class="tp-block-access-groups">';
	foreach ($context['TPortal']['menu_membergroups'] as $group) {
		$id = (string) $group['id'];
		$deniedActions = [];
		foreach ($context['TPortal']['menu_action_groups'] as $action => $allowedGroups) {
			if (!in_array((int) $id, $allowedGroups, true)) {
				$deniedActions[] = $action;
			}
		}
		$disabled = in_array($type, $deniedActions, true);
		echo '
					<label><input type="checkbox" name="tp_menu_groups[]" value="', $escape($id), '" data-menu-denied-actions="', $escape(implode(' ', $deniedActions)), '"',
				$disabled ? ' disabled' : (in_array($id, $item['visibility_groups'] ?? [], true) ? ' checked' : ''), '> ', $escape($group['name']), '</label>';
	}
	echo '
				</div>
				<label hidden><input type="checkbox" data-menu-toggle-groups> ', $txt['tp-checkall'], '</label>
			</fieldset>
		</details>
			<div class="padding-div clear righttext">
				<a class="button floatnone" href="', $scripturl, '?action=tpadmin;sa=menubox;mid=', $mid, '">', $txt['tp-cancel'], '</a>
				<button type="submit" class="button floatnone">', $txt[$editing ? 'save' : 'tp-addmenuitem'], '</button>
			</div>
		</div>
	</form>';
}
