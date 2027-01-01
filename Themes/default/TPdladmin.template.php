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

// Settings page
// Admin page
// Files in category page
// Submissions page
// FTP page
// Edit category page
// Add category page

function template_main()
{
	global $context, $settings, $options, $txt, $scripturl, $modSettings, $boarddir, $boardurl;

	echo '
	<div>
		<script>
			$(document).ready( function() {
				var $clickme = $(".clickme"),
					$box = $(".box");
				if ($box) {
					$box.hide();
				}
				if ($clickme) {
					$clickme.attr("aria-expanded", "false").click( function(e) {
						var $toggle = $(this), expanded = $toggle.attr("aria-expanded") !== "true";
						$toggle.attr("aria-expanded", expanded ? "true" : "false").text(expanded ? "' . $txt['tp-hide'] . '" : "' . $txt['tp-more'] . '").next(".box").slideToggle();
						e.preventDefault();
					});
				}
			});
		</script>
	</div>';
	// setup the screen
	echo '
	<div id="tpadmin">
		<form accept-charset="', $context['character_set'], '"  name="dl_admin" action="' . $scripturl . '?action=tportal;sa=download;dl=admin" enctype="multipart/form-data" method="post" onsubmit="submitonce(this);">	';

	// Settings page
	if ($context['TPortal']['dlsub'] == 'adminsettings') {
		echo '
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-settings'] . '</h3></div>
		<div id="dlsettings">
			<div class="windowbg noup">
				<dl class="settings">
					<dt>
						<label for="tp_show_download_on">',$txt['tp-showdownload'], '</label>
					</dt>
					<dd>
						<div class="switch-field">
							<input type="radio" class="switch-on" id="tp_show_download_on" name="tp_show_download" value="1" ', $context['TPortal']['show_download'] == '1' ? 'checked' : '' ,'>
							<label for="tp_show_download_on"> ' . $txt['tp-on'] . '</label>
							<input type="radio" class="switch-off" id="tp_show_download_off" name="tp_show_download" value="0" ', $context['TPortal']['show_download'] == '0' ? 'checked' : '' ,'>
							<label for="tp_show_download_off"> ' . $txt['tp-off'] . '</label>
						</div>
					</dd>
					<dt>
						<label for="tp_dl_allowed_types">' . $txt['tp-dlallowedtypes'] . '</label>
					</dt>
					<dd>
						<input type="text" id="tp_dl_allowed_types" name="tp_dl_allowed_types" value="' . $context['TPortal']['dl_allowed_types'] . '" size=60>
					</dd>
					<dt>
						<label for="tp_dluploadsize">' . $txt['tp-maxuploadsize'] . '</label>
					</dt>
					<dd>
						<input type="number" id="tp_dluploadsize" name="tp_dluploadsize" value="' . $context['TPortal']['dl_max_upload_size'] . '" size="10"> ' . $txt['tp-kb'] . '
					</dd>
					<dt>
						<label for="tp_dl_fileprefix">' . $txt['tp-dluseformat'] . '</label>
					</dt>
					<dd>
						<input type="radio" id="tp_dl_fileprefix1" name="tp_dl_fileprefix" value="K" ', $context['TPortal']['dl_fileprefix'] == 'K' ? 'checked' : '' ,'><label for="tp_dl_fileprefix1">' . $txt['tp-kb'] . '</label>
						<input type="radio" id="tp_dl_fileprefix2" name="tp_dl_fileprefix" value="M" ', $context['TPortal']['dl_fileprefix'] == 'M' ? 'checked' : '' ,'><label for="tp_dl_fileprefix2">' . $txt['tp-mb'] . '</label>
						<input type="radio" id="tp_dl_fileprefix3" name="tp_dl_fileprefix" value="G" ', $context['TPortal']['dl_fileprefix'] == 'G' ? 'checked' : '' ,'><label for="tp_dl_fileprefix3">' . $txt['tp-gb'] . '</label>
					</dd>
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-dlapprovalhelp" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_dl_approveonly">', $txt['tp-dlmustapprove'], '</label>
					</dt>
					<dd>
						<input type="checkbox" id="tp_dl_approveonly" name="tp_dl_approveonly" value="1" ', $context['TPortal']['dl_approve'] == '1' ? 'checked' : '' ,'>
					</dd>
					<dt>
						<a href="', $scripturl, '?action=helpadmin;help=tp-dl-editor-help" onclick="return reqOverlayDiv(this.href);">
						<span class="tptooltip" title="', $txt['help'], '"></span></a>
						' . $txt['tp-dlwysiwyg'] . '
					</dt>
					<dd>
						<input type="radio" id="tp_dl_wysiwyg1" name="tp_dl_wysiwyg" value="" ', $context['TPortal']['dl_wysiwyg'] == '' ? 'checked' : '' ,'><label for="tp_dl_wysiwyg1"> ' . $txt['tp-no'] . '</label><br>
						<input type="radio" id="tp_dl_wysiwyg2" name="tp_dl_wysiwyg" value="html" ', $context['TPortal']['dl_wysiwyg'] == 'html' ? 'checked' : '' ,'><label for="tp_dl_wysiwyg2"> ' . $txt['tp-yes'] . ', HTML</label><br>
						<input type="radio" id="tp_dl_wysiwyg3" name="tp_dl_wysiwyg" value="bbc" ', $context['TPortal']['dl_wysiwyg'] == 'bbc' ? 'checked' : '' ,'><label for="tp_dl_wysiwyg3"> ' . $txt['tp-yes'] . ', BBC</label>
					</dd>
				</dl>
			<hr>
				<div>
					<div>
						<span class="tp-strong">' . $txt['tp-dlintrotext'] . '</span>
					</div>';
		$activeEditor = $context['TPortal']['dl_wysiwyg'];
		$introText = $context['TPortal']['dl_introtext_editor_value'];

		echo '<fieldset class="tp_dl_intro_editor" data-tp-dl-editor=""', $activeEditor === '' ? '' : ' hidden disabled', '>
			<textarea id="tp_dl_introtext_plain" name="tp_dl_introtext" rows="8">', $activeEditor === '' ? $introText : '', '</textarea>
		</fieldset>
		<fieldset class="tp_dl_intro_editor" data-tp-dl-editor="html"', $activeEditor === 'html' ? '' : ' hidden disabled', '>';
		TPwysiwyg('tp_dl_introtext_html', $activeEditor === 'html' ? $introText : '', true, 'qup_tp_dladmintext', $context['TPortal']['usersettings']['wysiwyg'] ?? 0, true, 'tp_dl_introtext');
		echo '</fieldset>
		<fieldset class="tp_dl_intro_editor" data-tp-dl-editor="bbc"', $activeEditor === 'bbc' ? '' : ' hidden disabled', '>';
		TP_bbcbox($context['TPortal']['editor_id']);
		echo '</fieldset>';
		echo '
				</div>
			<hr>
				<details class="tp_form_section" data-tp-section="download-settings:appearance" data-tp-dl-section="appearance"', in_array('appearance', $context['TPortal']['dl_open_sections'], true) ? ' open' : '', '>
					<summary>', $txt['tp-appearance'], '</summary>
					<dl class="settings">
						<dt><label for="tp_dl_usescreenshot">' . $txt['tp-dlusescreenshot'] . '</label></dt>
						<dd>
							<input type="checkbox" id="tp_dl_usescreenshot" name="tp_dl_usescreenshot" value="1" ', $context['TPortal']['dl_usescreenshot'] == '1' ? 'checked' : '' ,'>
						</dd>
						<dt>
							' . $txt['tp-dlscreenshotsize1'] . '
						</dt>
						<dd>
							<input type="number" name="tp_dl_screenshotsize0" value="' . $context['TPortal']['dl_screenshotsize'][0] . '" size="6" maxlength="3"> x <input type="number" name="tp_dl_screenshotsize1"value="' . $context['TPortal']['dl_screenshotsize'][1] . '" size="6" maxlength="3" > px
						</dd>
						<dt>
							' . $txt['tp-dlscreenshotsize2'] . '
						</dt>
						<dd>
							<input type="number" name="tp_dl_screenshotsize2" value="' . $context['TPortal']['dl_screenshotsize'][2] . '" size="6" maxlength="3"> x <input type="number" name="tp_dl_screenshotsize3" value="' . $context['TPortal']['dl_screenshotsize'][3] . '" size="6" maxlength="3"> px
						</dd>
						<dt>
							<label for="tp_dltheme">',$txt['tp-chosentheme'],'</label>
						</dt>
						<dd>
							<select size="1" name="tp_dltheme" id="tp_dltheme">';
		echo '<option value="0" ', $context['TPortal']['dlmanager_theme'] == '0' ? 'selected' : '' ,'>' . $txt['tp-none-value'] . '</option>';

		foreach ($context['TPthemes'] as $them) {
			echo '<option value="' . $them['id'] . '" ',$them['id'] == $context['TPortal']['dlmanager_theme'] ? 'selected' : '' ,'>' . $them['name'] . '</option>';
		}

		echo '
							</select>
						</dd>
					</dl>
					<h4 class="tp-strong">', $txt['tp-panels'], '</h4>
					<dl class="settings">';
		foreach ([1 => 'left', 2 => 'right', 4 => 'top', 3 => 'center', 6 => 'lower', 5 => 'bottom'] as $index => $panel) {
			echo '
						<dt>
							<label for="tp_dl_visual_options', $index, '">', $txt['tp-display' . $panel . 'panel'], '</label>
						</dt>
						<dd>
							<input type="checkbox" id="tp_dl_visual_options', $index, '" name="tp_dl_visual_options', $index, '" value="', $panel, '"', isset($context['TPortal']['dl_' . $panel]) ? ' checked' : '', '>
						</dd>';
		}
		echo '
					</dl>
				</details>
				<details class="tp_form_section" data-tp-section="download-settings:viewing" data-tp-dl-section="viewing"', in_array('viewing', $context['TPortal']['dl_open_sections'], true) ? ' open' : '', '>
					<summary>', $txt['tp-articleoptions'], '</summary>
					<dl class="settings">
						<dt><label for="tp_dl_showfeatured">' . $txt['tp-dlusefeatured'] . '</label></dt>
						<dd>
							<input type="checkbox" id="tp_dl_showfeatured" name="tp_dl_showfeatured" value="1" ', $context['TPortal']['dl_showfeatured'] == '1' ? 'checked' : '' ,'>
						</dd>
						<dt>
							<label for="tp_dl_featured">' . $txt['tp-dlfeatured'] . '</label>
						</dt>
						<dd>
							<select size="1" name="tp_dl_featured" id="tp_dl_featured">';

		foreach ($context['TPortal']['all_dlitems'] as $item) {
			echo '<option value="' . $item['id'] . '"' , $context['TPortal']['dl_featured'] == $item['id'] ? ' selected="selected"' : '' , '>' . htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</option>';
		}

		echo '
						</select>
						</dd>
						<dt><label for="tp_dl_showrecent">' . $txt['tp-dluselatest'] . '</label></dt>
						<dd>
							<input type="checkbox" id="tp_dl_showrecent" name="tp_dl_showrecent" value="1" ', $context['TPortal']['dl_showlatest'] == '1' ? 'checked' : '' ,'>
						</dd>
						<dt><label for="tp_dl_showstats">' . $txt['tp-dlusestats'] . '</label></dt>
						<dd>
							<input type="checkbox" id="tp_dl_showstats" name="tp_dl_showstats" value="1" ', $context['TPortal']['dl_showstats'] == '1' ? 'checked' : '' ,'>
						</dd>
						<dt><label for="tp_dl_showcategorytext">' . $txt['tp-dlusecategorytext'] . '</label></dt>
						<dd>
							<input type="checkbox" id="tp_dl_showcategorytext" name="tp_dl_showcategorytext" value="1" ', $context['TPortal']['dl_showcategorytext'] == '1' ? 'checked' : '' ,'>
						</dd>
						<dt>
							<label for="tp_dl_limit_length">', $txt['tp-dllimitlength'], '</label>
							</dt>
							<dd>
							  <input type="number" id="tp_dl_limit_length" name="tp_dl_limit_length"value="' ,$context['TPortal']['dl_limit_length'], '" class="tp_compact_input" maxlength="5" min="100">
							</dd>
					</dl>
				</details>
				<details class="tp_form_section" data-tp-section="download-settings:stats" data-tp-dl-section="stats"', in_array('stats', $context['TPortal']['dl_open_sections'], true) ? ' open' : '', '>
					<summary>', $txt['tp-dl-section-stats'], '</summary>
					<input type="hidden" name="tp_dl_stats_settings" value="1">
					<dl class="settings">';
		foreach ($context['TPortal']['dl_stats_options'] as $stat) {
			echo '
						<dt><label for="tp_dl_stat_', $stat, '">', $txt['tp-dl-stat-' . $stat], '</label></dt>
						<dd><input type="checkbox" id="tp_dl_stat_', $stat, '" name="tp_dl_stats_sections[]" value="', $stat, '"', in_array($stat, $context['TPortal']['dl_stats_selected'], true) ? ' checked' : '', '></dd>';
		}
		echo '
					</dl>
				</details>
				<details class="tp_form_section" data-tp-section="download-settings:publication" data-tp-dl-section="publication"', in_array('publication', $context['TPortal']['dl_open_sections'], true) ? ' open' : '', '>
					<summary>', $txt['tp-dl-section-publication'], '</summary>
					<dl class="settings">
						<dt>
							<a href="', $scripturl, '?action=helpadmin;help=tp-dl-allow-topic-help" onclick="return reqOverlayDiv(this.href);">
							<span class="tptooltip" title="', $txt['help'], '"></span></a><label for="tp_dl_createtopic">', $txt['tp-dl-allow-topic'], '</label>
						</dt>
						<dd>
							<input type="checkbox" id="tp_dl_createtopic" name="tp_dl_createtopic" value="1" ', $context['TPortal']['dl_createtopic'] == '1' ? 'checked' : '' ,'>
						</dd>
						<dt>
							' . $txt['tp-dlcreatetopicboards'] . '
						</dt>
						<dd>
							<div class="tp_largelist" id="dl_createboard" ' , in_array('dl_createboard', $context['tp_panels']) ? ' style="display: none;"' : '' , '>
							';
		$brds = explode(',', $context['TPortal']['dl_createtopic_boards']);
		foreach ($context['TPortal']['boards'] as $brd) {
			echo '<div class="perm"><input type="checkbox" value="' . $brd['id'] . '" name="tp_dlboards' . $brd['id'] . '" id="tp_dlboards' . $brd['id'] . '" ' , in_array($brd['id'], $brds) ? ' checked="checked"' : '' , ' /><label for="tp_dlboards' . $brd['id'] . '"> ' . $brd['name'] . '</label></div>';
		}

		echo '
							</div>
						</dd>
					</dl>
				</details>
				<input type="hidden" name="dlsettings" value="1" />
				<input type="hidden" name="tp_dl_open_sections" value="', implode(',', $context['TPortal']['dl_open_sections']), '">
				<input type="submit" class="button" name="dlsend" value="' . $txt['tp-send'] . '">
				<input type="hidden" name="', htmlspecialchars($context['session_var'], ENT_QUOTES, 'UTF-8'), '" value="', htmlspecialchars($context['session_id'], ENT_QUOTES, 'UTF-8'), '">
			</div>
		</div>';
	}
	// Admin page
	elseif ($context['TPortal']['dlsub'] == 'admin') {
		echo '
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-tportaladmin-dltabs4'] . ' - ' . $txt['tp-categories'] . '</h3></div>
		<div id="user-download">
			<p class="information">' , $txt['tp-helpdownload1'] , '</p>';
		echo '
			<div class="flow_auto">
			<table class="table_grid tp_admin tp-download-category-list">';
		template_tp_download_category_header();
		echo '
				<tbody>';
		// output all the categories, sort after childs
		if (isset($context['TPortal']['admcats']) && $context['TPortal']['admcats'] > 0) {
			foreach ($context['TPortal']['admcats'] as $cat) {
				if ($cat['parent'] == 0) {
					echo '
					<tr class="windowbg">
					<td class="tp-table-outer-cell">
						<div class="tp_admflexbox">
							<div class="tp_admfirst">
								<div class="tp_pos tpleft tp-table-cell">
									<input type="text" name="tp_dlcatpos' . $cat['id'] . '" value="' . $cat['pos'] . '" size="6">
								</div>
								<div class="tp_name float-items tpleft tp-table-cell">
									<a href="' . $cat['href'] . '">' . $cat['name'] . '</a>
								</div>
							</div>
							<div class="tp_admlast">
								<a href="" class="clickme">' . $txt['tp-more'] . '</a>
								<div class="box">
									<div class="fullwidth-on-res-layout float-items tpcenter tp-table-cell">
										<div class="show-on-responsive">' . $txt['tp-icon'] . '</div>
										', !empty($cat['icon']) ? '<img src="' . htmlspecialchars($cat['icon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="" />' : '' ,'
									</div>
									<div class="fullwidth-on-res-layout float-items tpcenter tp-table-cell">
										<div class="show-on-responsive">' . $txt['tp-dlfiles'] . '</div>
										' . $cat['items'] . '
									</div>
									<div class="fullwidth-on-res-layout float-items tpcenter tp-table-cell">
										<div class="show-on-responsive">' . $txt['tp-dlsubmitted'] . '</div>
										' . $cat['submitted'] . '
									</div>
									<p class="clearthefloat"></p>
								</div>
							</div>
							<div class="tp-download-list-actions tpcenter tp-table-cell">';
					template_tp_download_category_actions($cat);
					echo '
							</div>
						</div>
					</td>
					</tr>';
				}
			}
		}
		else {
			echo '
					<tr class="windowbg">
					<td class="tp-table-outer-cell">
						<div class="float-items tp-download-category-empty">' . $txt['tp-nocats'] . '</div>
					</td>
					</tr>';
		}
		echo '
					</tbody>
				</table>
			</div>
			<div class="padding-div"><input type="submit" class="button" name="dlsend" value="' . $txt['tp-send'] . '"></div>
		</div>';
	}
	// Files in category page
	elseif (substr($context['TPortal']['dlsub'], 0, 8) == 'admincat') {
		$mycat = substr($context['TPortal']['dlsub'], 8);
		$ccount = 0;
		if (isset($context['TPortal']['admcats'])) {
			foreach ($context['TPortal']['admcats'] as $list) {
				if ($list['parent'] == $mycat) {
					$ccount++;
				}
			}
		}
		// output any subcats
		echo '
		<div class="cat_bar"><h3 class="catbg tp_wrapanywhere">', $txt['tp-tportaladmin-dltabs4'];
		if (($context['TPortal']['dl_admin_category_name'] ?? '') !== '') {
			echo ' - ', htmlspecialchars($context['TPortal']['dl_admin_category_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
		}
		echo '</h3></div>
		<div id="any-subcats">
			<p class="information">' , $txt['tp-helpdownload2'] , '</p>';
		if (isset($context['TPortal']['admcats']) && $ccount > 0) {
			echo '
			<div class="tp-strong padding-div">' . $txt['tp-childcategories'] . '</div>
			<div class="flow_auto">
			<table class="table_grid tp_admin tp-download-category-list">';
			template_tp_download_category_header();
			echo '
				<tbody>';
			foreach ($context['TPortal']['admcats'] as $cat) {
				if ($cat['parent'] == $mycat) {
					echo '
					<tr class="windowbg">
					<td class="tp-table-outer-cell">
						<div class="tp_admflexbox">
							<div class="tp_admfirst">
								<div class="tp_pos tpleft tp-table-cell">
									<input type="text" name="tp_dlcatpos' . $cat['id'] . '" value="' . $cat['pos'] . '" size="6">
								</div>
								<div class="tp_name float-items tpleft tp-table-cell">
									<a href="' . $cat['href'] . '">' . $cat['name'] . '</a>
								</div>
							</div>
							<div class="tp_admlast">
								<a href="" class="clickme">' . $txt['tp-more'] . '</a>
								<div class="box">
									<div class="smalltext fullwidth-on-res-layout float-items tpcenter tp-table-cell">
										<div class="show-on-responsive">' . $txt['tp-icon'] . '</div>
										', !empty($cat['icon']) ? '<img src="' . htmlspecialchars($cat['icon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="" />' : '' ,'
									</div>
									<div class="fullwidth-on-res-layout float-items tpcenter tp-table-cell">
										<div class="show-on-responsive">' . $txt['tp-dlfiles'] . '</div>
										' . $cat['items'] . '
									</div>
									<div class="fullwidth-on-res-layout float-items tpcenter tp-table-cell">
										<div class="show-on-responsive">' . $txt['tp-dlsubmitted'] . '</div>
										' . $cat['submitted'] . '
									</div>
								</div>
							</div>
							<div class="tp-download-list-actions tpcenter tp-table-cell">';
					template_tp_download_category_actions($cat);
					echo '
							</div>
						</div>
					</td>
					</tr>';
				}
			}
			echo '
				</tbody>
			</table>
			</div>
			<div class="padding-div"><input type="submit" class="button" name="dlsend" value="' . $txt['tp-send'] . '"></div>
		</div>
		<p class="clearthefloat"></p>';
		}
		// output any subcats files
		echo '
		<div class="padding-div">
			<span class="tp-strong">' . $txt['tp-dlfiles'] . '</span>';
		if (!empty($context['TPortal']['sortlinks'])) {
			echo '
			<div class="tp_dlsortlinks floatright">';
			tp_template_download_sort_links($context['TPortal']['sortlinks']);
			echo '</div>';
		}
		echo '
		</div>';

		if (!empty($context['TPortal']['dl_admitems'])) {
			template_tp_download_admin_list();
		}
		else {
			echo '
				<div class="noticebox">' . $txt['tp-nofiles'] . '</div>';
		}

		echo '
	</div>
	<p class="clearthefloat"></p>';
	}
	// Edit file page
	elseif (substr($context['TPortal']['dlsub'], 0, 9) == 'adminitem') {
		foreach ($context['TPortal']['dl_admitems'] ?? [] as $item) {
			template_tp_download_admin_item($item);
		}
	}
	// Submissions page
	elseif ($context['TPortal']['dlsub'] == 'adminsubmission') {
		echo '
		<div class="cat_bar"><h3 class="catbg">', $txt['tp-submissions'], '</h3></div>
		<p class="information">', $txt['tp-helpdlsubmissions'], '</p>
		<div id="any-submitted">';

		if (!empty($context['TPortal']['dl_admitems'])) {
			echo '<div class="tp_dlsortlinks tpright">';
			tp_template_download_sort_links($context['TPortal']['sortlinks']);
			echo '</div>';
			template_tp_download_admin_list(true);
		}
		else {
			echo '
			<div class="infobox">', $txt['tp-nosubmissions'], '</div>';
		}

		echo '
		</div>';
	}
	// FTP page
	elseif ($context['TPortal']['dlsub'] == 'adminftp') {
		echo '
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-tportaladmin-dlftp'] . '</h3></div>
		<p class="information">' . $txt['tp-assignftp'] . '</p>
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-ftpstrays'] . '</h3></div>
		<div id="ftp-files" class="windowbg noup">
			<dl class="tp_title settings">
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-ftpfolderdesc" onclick="return reqOverlayDiv(this.href);">
					<span class="tptooltip" title="', $txt['help'], '"></span></a>' . $txt['tp-ftpfolder'] . '
				</dt>
				<dd>
					' . $context['TPortal']['download_upload_path'] . '
				</dd>
			</dl>';

		if (!empty($_GET['ftpcat'])) {
			// alert or information processsing multiple files
			if ($_GET['ftpcat'] === 'nocat') {
				echo '
				<div class="errorbox">' . $txt['tp-adminftp_nonewfiles'] . '</div>';
			}
			else {
				echo '
				<div class="infobox">' . $txt['tp-adminftp_newfiles'] . '<a href="' . $scripturl . '?action=tportal;sa=download;dl=admincat' . $_GET['ftpcat'] . '">' . $txt['tp-adminftp_newfilescat'] . '</a></div>';
			}
		}
		if (!empty($_GET['ftpitem'])) {
			// alert or information processing a single file
			if ($_GET['ftpitem'] === 'noitem') {
				echo '
				<div class="errorbox">' . $txt['tp-adminftp_nonewfiles'] . '</div>';
			}
			else {
				echo '
				<div class="infobox">' . $txt['tp-adminftp_newfile'] . '<a href="' . $scripturl . '?action=tportal;sa=download;dl=adminitem' . $_GET['ftpitem'] . '">' . $txt['tp-adminftp_newfileview'] . '</a></div>';
			}
		}
		$ccount = 0;
		echo '
				<div class="tp_largelist2">';
		foreach ($context['TPortal']['tp-downloads'] as $file) {
			if (!in_array($file['file'], $context['TPortal']['dl_allitems'])) {
				echo '
					<div><input type="checkbox" name="assign-ftp-checkbox' . $ccount . '" value="' . $file['file'] . '"> ' . substr($file['file'], 0, 40) . '', strlen($file['file']) > 40 ? '..' : '' , '  [' . $file['size'] . ' ' . $txt['tp-kb'] . ']  - <a href="' . $scripturl . '?action=tportal;sa=download;dl=upload;ftp=' . $file['file'] . '"><span class="tp-strong">' . $txt['tp-dlmakeitem'] . '</span></a></div>';
				$ccount++;
			}
		}
		if ($ccount == 0) {
			echo '
					<div class="padding-div">' . $txt['tp-noftpstrays'] . '</div>';
		}
		echo '
				</div>';
		if ($ccount > 0) {
			echo '
				<div class="padding-div"><input type="checkbox" id="toggleoptions" onclick="invertAll(this, this.form, \'assign-ftp-checkbox\');" /><label for="toggleoptions">', $txt['tp-checkall'], '</label></div>
				<hr>
				<dl class="tp_title settings">
					<dt>
						<select name="assign-ftp-cat">
						<option value="0">' . $txt['tp-createnew'] . '</option>';
			if (count($context['TPortal']['admuploadcats']) > 0) {
				foreach ($context['TPortal']['admuploadcats'] as $ucats) {
					echo '
						<option value="' . $ucats['id'] . '">', (!empty($ucats['indent']) ? str_repeat('-', $ucats['indent']) : '') ,' ' . $txt['tp-assigncatparent'] . $ucats['name'] . '</option>';
				}
			}
			else {
				echo '
					<option value="0">' . $txt['tp-none'] . '</option>';
			}
			echo '
					</select>
				</dt>
				<dd>
					<input type="text" name="assign-ftp-newcat" placeholder= "' . $txt['tp-createnewcategory'] . '" value="" size="40">
				</dd>
				<dt>
					<label for="tp_newdladmin_icon">' . $txt['tp-icon'] . '</label>
				</dt>
				<dd>
					<select size="1" name="tp_newdladmin_icon" id="tp_newdladmin_icon" onchange="dlcheck(this.value)">
					<option value="ftp.png">ftp.png</option>';

			// output the icons
			$selicon = 'ftp.png';
			foreach ($context['TPortal']['dlicons'] as $value) {
				$label = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
				echo '
						<option ' , ($selicon === $value) ? 'selected="selected" ' : '', 'value="' . $label . '">' . $label . '</option>';
			}
			echo '
					</select>
					<img style="margin-left: 2ex;vertical-align:top" name="dlicon" src="' . htmlspecialchars(rtrim($boardurl, '/') . '/tp-downloads/icons/' . rawurlencode($selicon), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="" />
				<script type="text/javascript">
				function dlcheck(icon) {
						document.dlicon.src = ' . json_encode(rtrim($boardurl, '/') . '/tp-downloads/icons/', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ' + encodeURIComponent(icon);
				}
				</script><br>
				</dd>
			</dl>';
			echo '
				<input type="submit" class="button" name="ftpdlsend" value="' . $txt['tp-submitftp'] . '">
			</div>';
		}
	}
	// Edit category page
	elseif (substr($context['TPortal']['dlsub'], 0, 12) == 'admineditcat') {
		if (isset($context['TPortal']['admcats']) && count($context['TPortal']['admcats']) > 0) {
			foreach ($context['TPortal']['admcats'] as $cat) {
				echo '
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-dlcatedit'] . '</h3></div>
		<div id="editupcat">
			<div class="windowbg noup">
				<dl class="tp_title settings">
					<dt>
						<label class="tp-strong" for="dladmin_name">' . $txt['tp-name'] . '</label>
					</dt>
					<dd>
						<input type="text" id="dladmin_name"  name="dladmin_name' . $cat['id'] . '" value="' . $cat['name'] . '" size="50" style="max-width:92%;" required>
					</dd>
					<dt>
						<label class="tp-strong" for="dladmin_link">' . $txt['tp-shortname'] . '</label>
					</dt>
					<dd>
						<input type="text" id="dladmin_link" name="dladmin_link' . $cat['id'] . '" value="' . $cat['shortname'] . '" size="20" pattern="[^\'\x22;:]+"><br><br>
					</dd>
					<dt>
						<label for="dladmin_parent">' . $txt['tp-dlparent'] . '</label>
					</dt>
					<dd>';
				// which parent category?
				echo '
					<select size="1" name="dladmin_parent' . $cat['id'] . '" id="dladmin_parent" style="margin-top: 4px;">
						<option value="0" ', $cat['parent'] == 0 ? 'selected' : '' ,'>' . $txt['tp-dlnocategory'] . '</option>';

				if (count($context['TPortal']['admuploadcats']) > 0) {
					foreach ($context['TPortal']['admuploadcats'] as $ucats) {
						if ($ucats['id'] != $cat['id']) {
							echo '
						<option value="' . $ucats['id'] . '" ', $ucats['id'] == $cat['parent'] ? 'selected' : '' ,'>', (!empty($ucats['indent']) ? str_repeat('-', $ucats['indent']) : '') ,' ' . $ucats['name'] . '</option>';
						}
					}
				}
				else {
					echo '
						<option value="0">' . $txt['tp-none'] . '</option>';
				}
			}
			echo '
					</select><br>
					</dd>';
			template_tp_download_category_icon('dladmin_icon', 'dladmin_icon' . $cat['id'], $cat['icon']);
			echo '
				</dl>
				<hr>
				<div class="padding-div tp-strong">' . $txt['tp-dluploadtext'] . ':<br>';

			if ($context['TPortal']['dl_wysiwyg'] == 'html') {
				TPwysiwyg('tp_dladmintext' . $cat['id'], html_entity_decode($cat['description'], ENT_QUOTES), true, 'qup_tp_dladmintext', isset($context['TPortal']['usersettings']['wysiwyg']) ? $context['TPortal']['usersettings']['wysiwyg'] : 0, true);
			}
			elseif ($context['TPortal']['dl_wysiwyg'] == 'bbc') {
				TP_bbcbox($context['TPortal']['editor_id']);
			}
			else {
				echo '<textarea name="tp_dladmintext' . $cat['id'] . '" id="tp_article_body">' . html_entity_decode($cat['description'], ENT_QUOTES) . '</textarea>';
			}

			echo '
				</div>
			<hr>
			<details class="tp_form_section" data-tp-section="download-category:visibility">
				<summary>', $txt['tp-block-section-visibility'], '</summary>
				<dl class="tp_title settings">
					<dt>', $txt['tp-allowedgroups'], '</dt>
					<dd><div class="tp_largelist2">';
			// access groups
			// loop through and set membergroups
			if (!empty($cat['access'])) {
				$tg = explode(',', $cat['access']);
			}
			else {
				$tg = [];
			}

			foreach ($context['TPortal']['dlgroups'] as $mg) {
				if ($mg['posts'] == '-1' && $mg['id'] != '1') {
					echo '
					<input type="checkbox" id="dladmin_group' . $mg['id'] . '" name="dladmin_group' . $mg['id'] . '" value="' . $cat['id'] . '"';
					if (in_array($mg['id'], $tg)) {
						echo ' checked';
					}
					echo '><label for="dladmin_group' . $mg['id'] . '"> ' . $mg['name'] . ' </label><br>';
				}
			}
			// if none is chosen, have a control value
			echo '</div><br><input type="checkbox" id="tp-checkall" onclick="invertAll(this, this.form, \'dladmin_group\');" /><label for="tp-checkall">' . $txt['tp-checkall'] . '</label>
					<input type="hidden" name="dladmin_group-2" value="' . $cat['id'] . '">
					</dd>
				</dl>
			</details>';
		}
		echo '
			<input type="submit" class="button" name="dlsend" value="' . $txt['tp-send'] . '">
		</div>
	</div>';
	}
	elseif ($context['TPortal']['dlsub'] == 'adminaddcat') {
		// Add category page
		echo '
		<div class="cat_bar"><h3 class="catbg">' . $txt['tp-addcategory'] . '</h3></div>
		<div id="dl-addcat">
			<div class="windowbg noup">
				<dl class="tp_title settings">
					<dt>
						<label class="tp-strong" for="newdladmin_name">' . $txt['tp-name'] . '</label>
					</dt>
					<dd>
						<input type="text" id="newdladmin_name" name="newdladmin_name" value="" size="50" style="max-width:92%;" required>
					</dd>
					<dt>
						<label class="tp-strong" for="newdladmin_link">' . $txt['tp-shortname'] . '</label>
					</dt>
					<dd>
						<input type="text" id="newdladmin_link" name="newdladmin_link" value="" size="20" pattern="[^\'\x22;:]+"><br><br>
					</dd>
					<dt>
						<label for="newdladmin_parent">' . $txt['tp-dlparent'] . '</label>
					</dt>
					<dd>';
		// which parent category?
		echo '
					<select size="1" name="newdladmin_parent" id="newdladmin_parent" style="margin-top: 4px;">
						<option value="0" selected>' . $txt['tp-dlnocategory'] . '</option>';

		foreach ($context['TPortal']['admuploadcats'] as $ucats) {
			echo '
					<option value="' . $ucats['id'] . '">', (!empty($ucats['indent']) ? str_repeat('-', $ucats['indent']) : '') ,' ' . $ucats['name'] . '</option>';
		}
		echo '
					</select><br>
					</dd>';
		template_tp_download_category_icon('newdladmin_icon', 'newdladmin_icon');
		echo '
				</dl>
				<hr>
				<div class="padding-div tp-strong">' . $txt['tp-dluploadtext'] . ':<br>';

		if ($context['TPortal']['dl_wysiwyg'] == 'html') {
			TPwysiwyg('tp_newdladmintext', '', true, 'qup_tp_dladmintext', isset($context['TPortal']['usersettings']['wysiwyg']) ? $context['TPortal']['usersettings']['wysiwyg'] : 0, true);
		}
		elseif ($context['TPortal']['dl_wysiwyg'] == 'bbc') {
			TP_bbcbox($context['TPortal']['editor_id']);
		}
		else {
			echo '<textarea name="tp_newdladmintext" id="tp_article_body"></textarea>';
		}
		echo '
				</div>
				<hr>
				<details class="tp_form_section" data-tp-section="download-category:visibility">
					<summary>', $txt['tp-block-section-visibility'], '</summary>
					<dl class="tp_title settings">
						<dt>', $txt['tp-allowedgroups'], '</dt>
						<dd><div class="tp_largelist2">';
		foreach ($context['TPortal']['dlgroups'] as $mg) {
			if ($mg['posts'] == '-1' && $mg['id'] != '1') {
				echo '
							<input type="checkbox" id="newdladmin_group', $mg['id'], '" name="newdladmin_group', $mg['id'], '" value="1"><label for="newdladmin_group', $mg['id'], '"> ', $mg['name'], ' </label><br>';
			}
		}

		echo '</div><br><input type="checkbox" id="dladmin_group-2" onclick="invertAll(this, this.form, \'newdladmin_group\');" /><label for="dladmin_group-2">' . $txt['tp-checkall'] . '</label>
							<input type="hidden" name="dladmin_group-2" value="1">
						</dd>
					</dl>
				</details>';

		echo '
				<input type="submit" class="button" name="newdlsend" value="' . $txt['tp-send'] . '">
			</div>
		</div>';
	}
	echo '
		<input type="hidden" name="tp_dladmin_return" value="', htmlspecialchars($context['TPortal']['dlsub'], ENT_QUOTES, 'UTF-8'), '">
		<input type="hidden" name="', htmlspecialchars($context['session_var'], ENT_QUOTES, 'UTF-8'), '" value="', htmlspecialchars($context['session_id'], ENT_QUOTES, 'UTF-8'), '">
		</form>';
	if (strpos($context['TPortal']['dlsub'], 'adminitem') === 0) {
		foreach ($context['TPortal']['dl_admitems'] ?? [] as $item) {
			echo '
		<form id="tp_delete_download', (int) $item['id'], '" action="', $scripturl, '?action=tportal;sa=download;dl=admin" method="post" data-tp-confirm-delete="', htmlspecialchars($txt['tp-confirm'], ENT_QUOTES, 'UTF-8'), '">
			<input type="hidden" name="dlsend" value="1">
			<input type="hidden" name="', htmlspecialchars($context['session_var'], ENT_QUOTES, 'UTF-8'), '" value="', htmlspecialchars($context['session_id'], ENT_QUOTES, 'UTF-8'), '">
		</form>';
		}
	}
	echo '
	</div>';
}


function template_tp_download_category_header()
{
	global $txt;

	echo '
				<thead>
					<tr class="title_bar">
						<th scope="col" class="tp-table-outer-cell">
							<div class="tp_admflexbox">
								<div class="tp_admfirst">
									<div class="tp_pos tpleft tp-table-cell">' . $txt['tp-pos'] . '</div>
									<div class="tp_name tpleft tp-table-cell">' . $txt['tp-category'] . '</div>
									<div class="title-admin-area tpcenter tp-table-cell">' . $txt['tp-icon'] . '</div>
									<div class="title-admin-area tpcenter tp-table-cell">' . $txt['tp-dlfiles'] . '</div>
									<div class="title-admin-area tpcenter tp-table-cell">' . $txt['tp-dlsubmitted'] . '</div>
									<div class="title-admin-area tpcenter tp-table-cell">' . $txt['tp-actions'] . '</div>
								</div>
							</div>
						</th>
					</tr>
				</thead>';
}

function template_tp_download_category_actions(array $cat)
{
	global $settings, $scripturl, $txt;

	echo '
	<div class="size-on-responsive tp-icon-buttons">
		<a class="button floatnone tp-admin-icon-button" href="',$scripturl, '?action=tportal;sa=download;dl=cat',$cat['id'],'"><img title="' . $txt['tp-dlviewcat'] . '" src="' . $settings['tp_images_url'] . '/TPfilter.png" alt="' . $txt['tp-dlviewcat'] . '" /></a>
		<a class="button floatnone tp-admin-icon-button" href="' . $cat['href2'] . '"><img title="' . $txt['tp-edit'] . '" src="' . $settings['tp_images_url'] . '/TPconfig_sm.png" alt="' . $txt['tp-edit'] . '"  /></a>
		<a class="button floatnone tp-admin-icon-button" href="' . $cat['href3'] . '" onclick="javascript:return confirm(\'' . $txt['tp-tportaladmin-confirmdelete'] . '\')"><img title="' . $txt['tp-dldelete'] . '" src="' . $settings['tp_images_url'] . '/TPdelete2.png" alt="' . $txt['tp-dldelete'] . '"  /></a>
	</div>';
}

function template_tp_download_category_icon($id, $name, $iconUrl = '')
{
	global $boardurl, $context, $txt;

	$directory = rtrim($boardurl, '/') . '/tp-downloads/icons/';
	$selected = rawurldecode(basename($iconUrl));
	$icons = $context['TPortal']['dlicons'];
	if (!in_array($selected, $icons, true)) {
		$selected = 'blank.gif';
	}
	$preview = $selected === 'blank.gif' ? $directory . $selected : $iconUrl;

	echo '
					<dt><label for="', $id, '">', $txt['tp-icon'], '</label></dt>
					<dd class="tp_upload_icon">
						<select id="', $id, '" name="', $name, '" data-tp-upload-icon>
							<option value="blank.gif">', $txt['tp-none-value'], '</option>';
	foreach ($icons as $icon) {
		if ($icon === 'blank.gif') {
			continue;
		}
		$value = htmlspecialchars($icon, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		echo '
							<option value="', $value, '"', $icon === $selected ? ' selected' : '', '>', $value, '</option>';
	}
	echo '
						</select>
						<img src="', htmlspecialchars($preview, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
		'" alt="" data-tp-upload-icon-base="', htmlspecialchars($directory, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '">
					</dd>';
}

function template_tp_download_admin_list(bool $submissions = false)
{
	global $context, $scripturl, $settings, $txt;

	echo '
	<table class="table_grid tp_admin tp-download-file-list', $submissions ? ' tp-download-submission-list' : '', '">
		<thead>
			<tr class="title_bar">
				<th scope="col" class="tp-table-outer-cell">
					<div class="tp_admflexbox">
						<div class="tp_admfirst">
							<div class="tp_dlicon tpcenter tp-table-cell">', $txt['tp-icon'], '</div>
							<div class="tp_name tpleft tp-table-cell">', template_tp_download_admin_sort_link('name', $txt['tp-name']), '</div>
						</div>
						', $submissions ? '<div class="tp_date title-admin-area float-items tp-table-cell">' . template_tp_download_admin_sort_link('created', $txt['tp-created']) . '</div>' : '', '
						<div class="tp_counter title-admin-area float-items tpcenter tp-table-cell">', template_tp_download_admin_sort_link('views', $txt['tp-views']), ' / ', template_tp_download_admin_sort_link('downloads', $txt['tp-downloads']), '</div>
						<div class="tp_filename title-admin-area float-items tpleft tp-table-cell">', template_tp_download_admin_sort_link('file', $txt['tp-dlfile']), '</div>
						<div class="tp_filesize title-admin-area float-items tp-table-cell">', template_tp_download_admin_sort_link('filesize', $txt['tp-dlfilesize']), '</div>
						', !$submissions ? '<div class="tp_pos title-admin-area tp-table-cell"></div>' : '', '
					</div>
				</th>
			</tr>
		</thead>
		<tbody>';

	foreach ($context['TPortal']['dl_admitems'] as $item) {
		$icon = $item['icon'] ?? '';
		$hasIcon = $icon !== '' && strpos($icon, 'blank.gif') === false;
		$filename = $item['file'] === '' || $item['file'] === '- empty item -' ? $txt['tp-none-value'] : $item['file'];

		echo '
			<tr class="windowbg">
				<td class="tp-table-outer-cell">
					<div class="tp_admflexbox">
						<div class="tp_admfirst">
							<div class="tp_dlicon tpcenter tp-table-cell">
								<img', $hasIcon ? '' : ' class="dl_icon"', ' src="', htmlspecialchars($hasIcon ? $icon : $settings['tp_images_url'] . '/TPnodl.png', ENT_QUOTES), '" alt="">
							</div>
							<div class="tp_name tpleft tp-table-cell">
								<a href="', htmlspecialchars($item['href'], ENT_QUOTES), '">', htmlspecialchars($item['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false), '</a>
							</div>
						</div>
						<div class="tp_admlast">
							<a href="" class="clickme">', $txt['tp-more'], '</a>
							<div class="box">
								', $submissions ? '<div class="tp_date fullwidth-on-res-layout float-items tp-table-cell">
									<div class="show-on-responsive">' . template_tp_download_admin_sort_link('created', $txt['tp-created']) . '</div>
									<div class="size-on-responsive">' . $item['date'] . '</div>
								</div>' : '', '
								<div class="tp_counter fullwidth-on-res-layout float-items tpcenter tp-table-cell">
									<div class="show-on-responsive">', template_tp_download_admin_sort_link('views', $txt['tp-views']), ' / ', template_tp_download_admin_sort_link('downloads', $txt['tp-downloads']), '</div>
									<div class="size-on-responsive">', $item['views'], ' / ', $item['downloads'], '</div>
								</div>
								<div class="tp_filename fullwidth-on-res-layout float-items tp-table-cell">
									<div class="show-on-responsive">', template_tp_download_admin_sort_link('file', $txt['tp-dlfile']), '</div>
									<div class="size-on-responsive">
										<div>', htmlspecialchars($filename, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false), '</div>
										<div>', $txt['tp-authorby'], ' ', $item['author'], '</div>
									</div>
								</div>
								<div class="tp_filesize fullwidth-on-res-layout float-items tpright tp-table-cell">
									<div class="show-on-responsive">', template_tp_download_admin_sort_link('filesize', $txt['tp-dlfilesize']), '</div>
									<div class="size-on-responsive">', $item['filesize'], $txt['tp-kb'], '</div>
								</div>
								<p class="clearthefloat"></p>
							</div>
						</div>
						', !$submissions ? '<div class="tp-download-list-actions tpcenter tp-table-cell">
							<a class="button floatnone tp-admin-icon-button" href="' . $scripturl . '?action=tportal;sa=download;dl=item' . $item['id'] . '"><img title="' . $txt['tp-dlpreview'] . '" src="' . $settings['tp_images_url'] . '/TPfilter.png" alt="' . $txt['tp-dlpreview'] . '"></a>
						</div>' : '', '
					</div>
				</td>
			</tr>';
	}

	echo '
		</tbody>
	</table>';
}

function template_tp_download_admin_sort_link(string $column, string $label): string
{
	global $context;

	$url = htmlspecialchars($context['TPortal']['dl_admin_sort_urls'][$column], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	return '<a href="' . $url . '">' . $label . tp_template_sort_indicator(
		$context['TPortal']['dlsort'] === $column,
		$context['TPortal']['dlsort_way'] === 'asc'
	) . '</a>';
}

function template_tp_download_admin_item(array $item)
{
	global $context, $settings, $scripturl, $txt, $boardurl;

	$portal = $context['TPortal'];
	$id = (int) $item['id'];
	$source = $item['source'];
	$limits = template_tp_download_upload_limits();
	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	};
	$itemUrl = $scripturl . '?action=tportal;sa=download;dl=item' . $id;
	$fileUrl = $scripturl . '?action=tportal;sa=download;dl=get' . $id;
	$iconDirectory = $boardurl . '/tp-downloads/icons/';
	$selectedIcon = rawurldecode(basename($item['icon']));
	$descriptionId = 'tp_dladmintext' . $id;
	$confirmDelete = $escape($txt['tp-confirm']);

	echo '
	<div id="edit-up-item" class="tborder tp_download_form">
		<div class="cat_bar"><h3 class="catbg" id="tp-edit-download-heading">', $txt['tp-useredit'], ' · ', $escape($item['name']),
			'&nbsp;-&nbsp;<a href="', $escape($itemUrl), '">[', $txt['tp-dlpreview'], ']</a></h3></div>
		<section class="windowbg noup" aria-labelledby="tp-edit-download-heading">
			<h4>', $txt['tp-details'], '</h4>
			<dl class="tp_title settings">
				<dt><label for="tp-dluploadtitle">', $txt['tp-title'], '</label></dt>
				<dd><input type="text" id="tp-dluploadtitle" name="dladmin_name', $id, '"
					value="', $escape($item['name']), '" required></dd>
				<dt><label for="dladmin_category', $id, '">', $txt['tp-category'], '</label></dt>
				<dd>
					<select name="dladmin_category', $id, '" id="dladmin_category', $id, '">';
	foreach ($portal['admuploadcats'] as $category) {
		echo '
						<option value="', (int) $category['id'], '"', (int) $category['id'] === abs((int) $item['category']) ? ' selected' : '', '>',
			str_repeat('– ', (int) ($category['indent'] ?? 0)), $escape($category['name']), '</option>';
	}
	echo '
					</select>
				</dd>
				<dt>', $txt['tp-uploadedby'], '</dt>
				<dd>', $portal['admcurrent']['member'], '</dd>
				<dt>', $txt['tp-dlviews'], '</dt>
				<dd>', (int) $item['views'], ' / ', (int) $item['downloads'], '</dd>
			</dl>
			<fieldset class="tp_upload_source">
				<legend>', $txt['tp-dl-upload-source'], '</legend>
				<div class="tp_upload_choices">';
	$choices = ['file' => 'tp-dl-upload-source-file', 'url' => 'tp-dl-upload-source-url', 'empty' => 'tp-dl-upload-source-empty'];
	foreach ($choices as $value => $label) {
		echo '
					<label><input type="radio" name="tp_dl_source" value="', $value, '"',
			$source === $value ? ' checked' : '', ' required> ', $txt[$label], '</label>';
	}
	echo '
				</div>
			</fieldset>
			<input type="hidden" name="tp_dluploadfile_editID" value="', $id, '">
			<dl class="tp_title settings" data-tp-upload-source="file">
				<dt><label for="dladmin_file">', $txt['tp-filename'] . ':', '</label></dt>
				<dd class="tp_upload_filename">';
	if ($source === 'file') {
		echo '<input type="text" name="dladmin_file', $id, '" id="dladmin_file" value="', $escape($item['file']), '">';
	}
	else {
		echo '
					<select name="dladmin_file', $id, '" id="dladmin_file">
						<option value="">', $txt['tp-none-value'], '</option>';
		foreach ($portal['tp-downloads'] as $file) {
			echo '
						<option value="', $escape($file['file']), '">', $escape($file['file']), ' – ', $escape($file['size']), ' ', $txt['kilobyte'], '</option>';
		}
		echo '
					</select>';
	}
	echo '
				</dd>';
	if ($source === 'file') {
		echo '
				<dt>', $txt['tp-dlfilesize'], '</dt>
				<dd>', $escape($item['filesize']), ' ', $txt['kilobyte'], ' · <a href="', $escape($fileUrl), '">', $txt['tp-download'], '</a></dd>';
	}
	echo '
				<dt><label for="tp_dluploadfile_edit">', $source === 'file' ? $txt['tp-uploadnewfileexisting'] : $txt['tp-dl-upload-source-file'], '</label></dt>
				<dd>
					<input type="file" id="tp_dluploadfile_edit" name="tp_dluploadfile_edit" accept="', $escape($portal['download_upload_accept']),
		'" data-tp-upload-type-error="', $escape($txt['tp-secuploadtypenotallowed']), '" aria-describedby="tp-edit-download-file-limit">
					<div class="smalltext" id="tp-edit-download-file-limit">', $escape($limits['hint']), '</div>
				</dd>
			</dl>
			<dl class="tp_title settings" data-tp-upload-source="url">
				<dt><label for="tp_dl_edit_url">', $txt['tp-dl-upload-source-url'], '</label></dt>
				<dd>
					<input type="url" id="tp_dl_edit_url" name="tp_dl_edit_url" inputmode="url" data-tp-upload-required
						value="', $source === 'url' ? $escape($item['file']) : '', '">';
	if ($source === 'url') {
		echo ' <a href="', $escape($fileUrl), '">', $txt['tp-download'], '</a>';
	}
	echo '
				</dd>
			</dl>
			<div class="tp_upload_description">
				<h4><label for="', $descriptionId, '">', $txt['tp-dluploadtext'], '</label></h4>';
	if ($portal['dl_wysiwyg'] === 'html') {
		TPwysiwyg($descriptionId, $escape(html_entity_decode($item['description'], ENT_QUOTES, 'UTF-8')), true,
			'qup_tp_dladmintext', $portal['usersettings']['wysiwyg'] ?? 0, true);
	}
	elseif ($portal['dl_wysiwyg'] === 'bbc') {
		TP_bbcbox($portal['editor_id']);
	}
	else {
		echo '<textarea name="', $descriptionId, '" id="', $descriptionId, '" rows="8">', $escape($item['description']), '</textarea>';
	}
	echo '
			</div>
			<hr>
			<details class="tp_form_section" data-tp-section="download-edit:appearance">
				<summary>', $txt['tp-appearance'], '</summary>
				<dl class="tp_title settings">
					<dt><label for="dladmin_icon">', $txt['tp-icon'], '</label></dt>
					<dd class="tp_upload_icon">
						<select name="dladmin_icon', $id, '" id="dladmin_icon" data-tp-upload-icon>
							<option value="blank.gif">', $txt['tp-none-value'], '</option>';
	foreach ($portal['dlicons'] as $icon) {
		if ($icon !== 'blank.gif') {
			echo '<option value="', $escape($icon), '"', $selectedIcon === $icon ? ' selected' : '', '>', $escape($icon), '</option>';
		}
	}
	echo '
						</select>
						<img src="', $escape($item['icon'] ?: $iconDirectory . 'blank.gif'), '" alt="" data-tp-upload-icon-base="', $escape($iconDirectory), '">
					</dd>
					<dt><label for="tp_dluploadpic_link">', $txt['tp-uploadnewpicexisting'], '</label></dt>
					<dd>
						<input type="text" id="tp_dluploadpic_link" name="tp_dluploadpic_link" value="', $escape($item['screenshot']), '">';
	if ($item['sshot'] !== '') {
		echo '<div class="padding-div"><img class="tp_download_screenshot" src="', $escape($item['sshot']), '" alt=""></div>';
	}
	echo '
					</dd>
					<dt><label for="tp_dluploadpic_edit">', $txt['tp-uploadnewpic'], '</label></dt>
					<dd>
						<input type="file" id="tp_dluploadpic_edit" name="tp_dluploadpic_edit" ', template_tp_image_upload_attributes(), '>
						<input type="hidden" name="tp_dluploadpic_editID" value="', $id, '">
					</dd>
				</dl>
			</details>
			<details class="tp_form_section" data-tp-section="download-edit:linked">
				<summary>', $txt['tp-dl-edit-linked'], '</summary>
				<dl class="tp_title settings">';
	if (!empty($item['subitem'])) {
		echo '
					<dt>', $txt['tp-dlmorefiles'], '</dt>
					<dd>';
		foreach ($item['subitem'] as $file) {
			$fileId = (int) $file['id'];
			echo '
						<div class="tp_download_linked_file tp_upload_filename">
							<div><a class="tp-strong" href="', $escape($file['href']), '">', $escape($file['name']), '</a></div>
							<div>', $escape($file['file']), ' · ', $escape($file['filesize']), '</div>
							<div class="tp_upload_choices">
								<label><input type="checkbox" name="dladmin_delete', $fileId, '" value="ON" data-tp-confirm-delete="', $confirmDelete, '"> ', $txt['tp-dldelete'], '</label>
								<label><input type="checkbox" name="dladmin_subitem', $fileId, '" value="0"> ', $txt['tp-dlattachloose'], '</label>
							</div>
						</div>';
		}
		echo '
					</dd>';
	}
	else {
		echo '
					<dt><label for="dladmin_subitem">', $txt['tp-dlmorefiles2'], '</label></dt>
					<dd>
						<select name="dladmin_subitem', $id, '" id="dladmin_subitem">
							<option value="0" selected>', $txt['tp-no'], '</option>';
		foreach ($portal['admitems'] as $itemOption) {
			echo '
							<option value="', (int) $itemOption['id'], '">', $txt['tp-yes'], ', ', $escape($itemOption['name']), '</option>';
		}
		echo '
						</select>
					</dd>';
	}
	echo '
				</dl>
			</details>';
	if ($item['approved'] == '0') {
		echo '
			<details class="tp_form_section" data-tp-section="download-edit:publication" open>
				<summary>', $txt['tp-dl-section-publication'], '</summary>
				<dl class="tp_title settings">
					<dt id="dl_admin_approve_label', $id, '">', $txt['tp-approved'], '</dt>
					<dd>
						<div class="switch-field" role="group" aria-labelledby="dl_admin_approve_label', $id, '">
							<input type="radio" class="switch-on" id="dl_admin_approve_yes', $id, '" name="dl_admin_approve', $id, '" value="ON">
							<label for="dl_admin_approve_yes', $id, '">', $txt['tp-yes'], '</label>
							<input type="radio" class="switch-off" id="dl_admin_approve_no', $id, '" name="dl_admin_approve', $id, '" value="0" checked>
							<label for="dl_admin_approve_no', $id, '">', $txt['tp-no'], '</label>
						</div>
					</dd>
				</dl>
			</details>';
	}
	echo '
			<dl class="tp_title settings">
				<dt>
					<a href="', $scripturl, '?action=helpadmin;help=tp-dl-edit-delete-help" onclick="return reqOverlayDiv(this.href);"><span class="tptooltip" title="', $txt['help'], '"></span></a>
					<label for="dladmin_delete', $id, '">', $txt['tp-dl-edit-delete'], '</label>
				</dt>
				<dd>
					<div class="padding-div">
						<button type="submit" class="button button_submit floatnone" id="dladmin_delete', $id, '" form="tp_delete_download', $id, '" name="dladmin_delete', $id, '" value="ON">', $txt['tp-delete'], '</button>
					</div>
				</dd>
			</dl>
			<div class="padding-div">
				<input type="submit" class="button button_submit" name="dlsend" value="', $escape($txt['tp-send']), '">
			</div>
		</section>
	</div>';
}
?>
