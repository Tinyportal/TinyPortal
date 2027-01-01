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

// Upload page
// Edit file page
// Downloads search page

function template_main()
{
	global $context, $settings, $txt, $scripturl, $modSettings, $boardurl;

	// if dl manager is off, throw a error screen but don't log it.
	if ($context['TPortal']['show_download'] == 0 && !allowedTo('tp_dlmanager')) {
		fatal_error($txt['tp-dlmanageroff'], false);
	}

	if ($context['TPortal']['dlaction'] !== 'results') {
		echo '
			<div id="display_head" class="information">
				<h2 class="display_title tp_wrapanywhere">', ($context['TPortal']['dlaction'] == 'item' || $context['TPortal']['dlaction'] == 'cat') ? $txt['tp-downloads'] . ':&nbsp;' . $context['TPortal']['dlheader'] : $txt['tp-downloads'] ,'</h2>
			</div>';
	}
	echo '
		<div class="tp_dlcontainer">';

	$dlbuttons = [
		'admin' => ['text' => 'admin', 'lang' => true, 'url' => $scripturl . '?action=tportal;sa=download;dl=admin'],
		'frontdl' => ['text' => 'tp-dlfiles', 'lang' => true, 'url' => $scripturl . '?action=tportal;sa=download;dl'],
		'upload' => ['text' => 'tp-upload', 'test' => 'can_tp_dlupload', 'lang' => true, 'url' => $scripturl . '?action=tportal;sa=download;dl=upload' . ($context['TPortal']['dl_upload_category'] ?? '')],
		'search' => ['text' => 'tp-search', 'test' => 'can_tp_search', 'lang' => true, 'url' => $scripturl . '?action=tportal;sa=download;dl=search'],
		'stats' => ['text' => 'tp-stats', 'lang' => true, 'url' => $scripturl . '?action=tportal;sa=download;dl=stats'],
	];

	if (empty($context['can_tp_dlmanager'])) {
		unset($dlbuttons['admin']);
	}

	if (in_array($context['TPortal']['dlaction'], ['frontdl', 'upload', 'search', 'stats'])) {
		$dlbuttons[$context['TPortal']['dlaction']]['active'] = true;
	}
	else {
		$dlbuttons['frontdl']['active'] = true;
	}

	echo '
			<div class="tp-responsive-strip-desktop" style="overflow: hidden; margin: 0 0 5px 0;">';
	template_button_strip($dlbuttons, 'right');
	echo '
			</div>';
	tp_template_mobile_button_strip($dlbuttons);

	if ($context['TPortal']['dlaction'] == '' || $context['TPortal']['dlaction'] == 'cat') {
		if (!empty($context['TPortal']['dl_introtext']) && (!$context['TPortal']['dlaction']) == 'cat') {
			echo '
			<div class="windowbg tpbottom">
				<div id="tp_introtext">' , $context['TPortal']['dl_wysiwyg'] == 'bbc' ? parse_bbc($context['TPortal']['dl_introtext']) : $context['TPortal']['dl_introtext'] , '</div>
			</div>';
		}

		if (!empty($context['TPortal']['dl_showfeatured']) && !empty($context['TPortal']['featured'])) {
			echo '
			<div class="cat_bar"><h3 class="catbg">' . $txt['tp-dlfeatured'] . '</h3></div>
			<div class="windowbg noup">';

			echo '
				<h3 class="h3dl"><a href="' . $scripturl . '?action=tportal;sa=download;dl=item' . $context['TPortal']['featured']['id'] . '">' . htmlspecialchars((string) $context['TPortal']['featured']['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</a></h3>
				<span class="middletext">' . $txt['tp-uploadedby'] . ' <a href="' . $scripturl . '?action=profile;u=' . $context['TPortal']['featured']['author_id'] . '">' . $context['TPortal']['featured']['author'] . '</a></span>
				<div class="tp_dlinfo">';
			if (!empty($context['TPortal']['featured']['sshot'])) {
				echo '
					<div class="tp_dlfeatureshot windowbg" style="width: ' . $context['TPortal']['dl_screenshotsize'][2] . 'px;"><img alt="" src="' . htmlspecialchars($context['TPortal']['featured']['sshot'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" /></div>';
			}
			echo '				
					<p>' . $context['TPortal']['featured']['description'] , '</p>
				</div>
			</div>';
		}

		// render last added and most downloaded.
		if (($context['TPortal']['dl_showlatest'] == 1 || ($context['TPortal']['dl_showstats'] == 1)) && (!empty($context['TPortal']['dl_last_added']))) {
			echo '
			<div class="windowbg tpbottom tpcenter tp-download-list-tabs">';
			if ($context['TPortal']['dl_showlatest'] == 1) {
				echo '
					<a href="javascript:void(0);" onclick="dlshowtab(\'dlrecent\');">' , $txt['tp-recentuploads'] , $context['TPortal']['dlaction'] == 'cat' ? ' ' . $txt['tp-tpdlmanager-incategory'] . '&quot;' . $context['TPortal']['dlheader'] . '&quot;' : '' , '</a>';
			}
			if ($context['TPortal']['dl_showstats'] == 1) {
				echo '
					' , $context['TPortal']['dl_showlatest'] == 1 ? '&nbsp;|&nbsp; ' : '' , '<a href="javascript:void(0);" onclick="dlshowtab(\'dlweekpop\');">' , $txt['tp-mostpopweek'] , $context['TPortal']['dlaction'] == 'cat' ? ' ' . $txt['tp-tpdlmanager-incategory'] . '&quot;' . $context['TPortal']['dlheader'] . '&quot;' : '' , '</a>
					&nbsp;|&nbsp; <a href="javascript:void(0);" onclick="dlshowtab(\'dlpop\');">' , $txt['tp-mostpop'] , $context['TPortal']['dlaction'] == 'cat' ? ' ' . $txt['tp-tpdlmanager-incategory'] . '&quot;' . $context['TPortal']['dlheader'] . '&quot;' : '' , '</a>';
			}
			echo '
			</div>';

			if (($context['TPortal']['dl_showlatest'] == 1) && (!empty($context['TPortal']['dl_last_added']))) {
				// recent files
				echo '
			<div id="dlrecent">
				<div></div>
				<div class="cat_bar"><h3 class="catbg">' , $txt['tp-recentuploads'] , $context['TPortal']['dlaction'] == 'cat' ? ' ' . $txt['tp-tpdlmanager-incategory'] . '&quot;' . $context['TPortal']['dlheader'] . '&quot;' : '' , '</h3></div>
				<div class="tp_dltablelist tp-download-compact-list">';

				$count = 1;
				if (!empty($context['TPortal']['dl_last_added'])) {
					foreach ($context['TPortal']['dl_last_added'] as $last) {
						echo '
					<div class="windowbg">
						<div class="tp_flexrow">';
						if (!empty($last['screenshot'])) {
							echo '
							<div class="tp_dlthumb"><img src="' . htmlspecialchars($last['screenshot'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $last['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '" ></div>';
						}
						elseif (!empty($last['icon']) && strpos($last['icon'], 'blank.gif') == false) {
							echo '
							<div class="tp_dlthumb"><img src="' . htmlspecialchars($last['icon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $last['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '" ></div>';
						}
						else {
							echo '
							<div class="tp_dlthumb"><img src="' . $settings['tp_images_url'] . '/TPnodl.png" alt="TPnodl"></div>';
						}
						echo '
							<div class="tp_dldetails">
								<div class="tp_dltitle"><a href="' . $last['href'] . '">' . htmlspecialchars((string) $last['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</a></div>
								<div class="tp_dlinfo">
									<div>' . $last['date'] . '</div>
									<div>' . $txt['tp-uploadedby'] . ' ' . $last['author'] . '</div>
								</div>
							</div>
							<div class="tp_countblock tp_hidesmall">
								<div class="tp_countblock_a">
									<div class="tp_countnr">' . $last['downloads'] . '</div>
									' . $txt['tp-downloads'] . '
								</div>
							</div>
						</div>
					</div>';
					}
				}
				echo '
				</div>
			</div>';
			}
			if (($context['TPortal']['dl_showstats'] == 1) && (!empty($context['TPortal']['dl_most_downloaded']))) {
				// most downloaded this week
				echo '
			<div id="dlweekpop" ' , $context['TPortal']['dl_showlatest'] == 1 ? 'style="display: none;"' : '' , '>
				<div></div>
				<div class="cat_bar"><h3 class="catbg">' , $txt['tp-mostpopweek'] , $context['TPortal']['dlaction'] == 'cat' ? ' ' . $txt['tp-tpdlmanager-incategory'] . '&quot;' . $context['TPortal']['dlheader'] . '&quot;' : '' , '</h3></div>
				<div class="tp_dltablelist tp-download-compact-list">';

				$count = 1;
				if (!empty($context['TPortal']['dl_week_downloaded'])) {
					foreach ($context['TPortal']['dl_week_downloaded'] as $wost) {
						echo '
					<div class="windowbg">
						<div class="tp_flexrow">';
						if (!empty($wost['screenshot'])) {
							echo '
							<div class="tp_dlthumb"><img src="' . htmlspecialchars($wost['screenshot'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $wost['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '"  ></div>';
						}
						elseif (!empty($wost['icon']) && strpos($wost['icon'], 'blank.gif') == false) {
							echo '
							<div class="tp_dlthumb"><img src="' . htmlspecialchars($wost['icon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $wost['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '"  ></div>';
						}
						else {
							echo '
							<div class="tp_dlthumb"><img src="' . $settings['tp_images_url'] . '/TPnodl.png" alt="' . htmlspecialchars((string) $wost['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '"  ></div>';
						}
						echo '
							<div class="tp_dldetails"><a href="' . $wost['href'] . '"><span class="tp-strong">' . $count . '.&nbsp;' . htmlspecialchars((string) $wost['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</span></a>
								<div class="tp_dlinfo">
									<div>' . $wost['date'] . '</div>
									<div>' . $txt['tp-uploadedby'] . ' ' . $wost['author'] . '</div>
								</div>
							</div>
							<div class="tp_countblock tp_hidesmall">
								<div class="tp_countblock_a">
									<div class="tp_countnr">' . $wost['downloads'] . '</div>
									' . $txt['tp-downloads'] . '
								</div>
							</div>
						</div>
					</div>';
						$count++;
					}
				}
				echo '
				</div>
			</div>';
				// most downloaded ever
				echo '
			<div id="dlpop" style="display: none;">
				<div></div>
				<div class="cat_bar"><h3 class="catbg">' , $txt['tp-mostpop'] , $context['TPortal']['dlaction'] == 'cat' ? ' ' . $txt['tp-tpdlmanager-incategory'] . '&quot;' . $context['TPortal']['dlheader'] . '&quot;' : '' , '</h3></div>
				<div class="tp_dltablelist tp-download-compact-list">';

				$count = 1;
				if (!empty($context['TPortal']['dl_most_downloaded'])) {
					foreach ($context['TPortal']['dl_most_downloaded'] as $wost) {
						echo '
					<div class="windowbg">
						<div class="tp_flexrow">';
						if (!empty($wost['screenshot'])) {
							echo '
							<div class="tp_dlthumb"><img src="' . htmlspecialchars($wost['screenshot'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $wost['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '" ></div>';
						}
						elseif (!empty($wost['icon']) && strpos($wost['icon'], 'blank.gif') == false) {
							echo '
							<div class="tp_dlthumb"><img src="' . htmlspecialchars($wost['icon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $wost['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '" ></div>';
						}
						else {
							echo '
							<div class="tp_dlthumb"><img src="' . $settings['tp_images_url'] . '/TPnodl.png" alt="' . htmlspecialchars((string) $wost['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '" ></div>';
						}
						echo '
							<div class="tp_dldetails"><a href="' . $wost['href'] . '"><span class="tp-strong">' . $count . '.&nbsp;' . htmlspecialchars((string) $wost['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</span></a>
								<div class="tp_dlinfo">
									<div>' . $wost['date'] . '</div>
									<div>' . $txt['tp-uploadedby'] . ' ' . $wost['author'] . '</div>
								</div>
							</div>
							<div class="tp_countblock tp_hidesmall">
								<div class="tp_countblock_a">
									<div class="tp_countnr">' . $wost['downloads'] . '</div>
									' . $txt['tp-downloads'] . '
								</div>
							</div>
						</div>
					</div>';
						$count++;
					}
				}
				echo '
				</div>
			</div>';
			}
		}

		if ($context['TPortal']['dl_showlatest'] == 0) {
			echo '
			<script type="text/javascript"><!-- // --><![CDATA[
			function dlshowtab( target )
			{
				document.getElementById(\'dlpop\').style.display= \'none\';
				document.getElementById(\'dlweekpop\').style.display= \'none\';
				document.getElementById(target).style.display= \'\';
			}
		// ]]></script>';
		}
		elseif ($context['TPortal']['dl_showstats'] == 0) {
			echo '';
		}
		else {
			echo '

			<script type="text/javascript"><!-- // --><![CDATA[
			function dlshowtab( target )
			{
				document.getElementById(\'dlrecent\').style.display= \'none\';
				document.getElementById(\'dlpop\').style.display= \'none\';
				document.getElementById(\'dlweekpop\').style.display= \'none\';

				document.getElementById(target).style.display= \'\';
			}
		// ]]></script>';
		}

		if (sizeof($context['TPortal']['dlcats']) > 0) {
			// output the category block?
			echo '
			<div class="cat_bar">
				<h3 class="catbg">' , $context['TPortal']['dlaction'] == 'cat' ? $txt['tp-childcategories'] : $txt['tp-categories'] , '</h3>
			</div>
			<div class="tp_dltablelist tp-download-compact-list">';
			//show all categories
			foreach ($context['TPortal']['dlcats'] as $dlcat) {
				// any subcategories?
				if (!empty($context['TPortal']['dlcats']) && sizeof($context['TPortal']['dlcatchilds']) > 1) {
					$content = '';
					foreach ($context['TPortal']['dlcatchilds'] as $dlchild) {
						if ($dlchild['parent'] == $dlcat['id']) {
							$content .= '
				<div class="tp_dlsubcat">
					<img src="' . $settings['tp_images_url'] . '/TPboard.png' . '" alt="TPboard">
					<a href="' . $dlchild['href'] . '">' . $dlchild['name'] . '</a>';
							$content .= '' . ($dlchild['files'] == 1 ? '<span class="smalltext"><i> (' . $dlchild['files'] . '&nbsp;' . $txt['tp-dl1file'] . ')</i></span>' : '<span class="smalltext"><i> (' . $dlchild['files'] . ' ' . $txt['tp-dlfiles'] . ')</i></span>') . '';
							$content .= '
				</div>';
						}
					}
				}
				echo '
				<div class="windowbg">
					<div class="tp_flexrow">
						<div class="tp_dlthumb">
							<img src="' , htmlspecialchars(!empty($dlcat['icon']) ? $dlcat['icon'] : $settings['images_url'] . '/board.gif', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') , '" alt="' . $dlcat['name'] . '" />
						</div>
						<div class="tp_dldetails">
							<div class="tp_dltitle"><a href="' . $dlcat['href'] . '">' . $dlcat['name'] . '</a></div>
							<div class="tp_dlinfo">
								<div class="tp_dlshow-on-responsive"><i>', ($dlcat['files'] == 1 ? '' . $dlcat['files'] . ' ' . $txt['tp-dl1file'] . '' : '' . $dlcat['files'] . ' ' . $txt['tp-dlfiles'] . '') ,'</i></div>
							</div>
						</div>
						<div class="tp_countblock tp_hidesmall">
							<div class="tp_countblock_c">', ($dlcat['files'] == 1 ? '<div class="tp_countnr">' . $dlcat['files'] . '</div>' . $txt['tp-dl1file'] . '' : '<div class="tp_countnr">' . $dlcat['files'] . '</div>' . $txt['tp-dlfiles'] . '') ,'</div>
						</div>
					</div>';
				if (!empty($dlcat['description'])) {
					echo '
					<div class="tp_dlcatpost">', (($context['TPortal']['dl_showcategorytext'] == 0) && ($context['TPortal']['dlaction'] == 'cat')) ? '' : $dlcat['description'] , '</div>';
				}
				if (!empty($content)) {
					echo ' 
					<div class="tp_dlsubcats">' . $content . '</div>';
				}
				echo '
				</div>';
			}
			echo '
			</div>';
		}

		// output the files in the category
		if ($context['TPortal']['dlaction'] == 'cat') {
			echo '
			<div class="cat_bar">
				<h3 class="catbg">' , $txt['tp-dlfiles'] , $context['TPortal']['dlaction'] == 'cat' ? ' ' . $txt['tp-tpdlmanager-incategory'] . '&quot;' . $context['TPortal']['dlheader'] . '&quot;' : '' , '</h3>
			</div>
			<div class="tp_dltablelist tp-download-compact-list">';
			// anything to show?
			if ($context['TPortal']['dlaction'] == 'cat' && sizeof($context['TPortal']['dlitem']) > 0) {
				if (!empty($context['TPortal']['sortlinks'])) {
					echo '
				<div class="windowbg tp_dlsortlinks">';
					tp_template_download_sort_links($context['TPortal']['sortlinks']);
					echo '</div>';
				}

				foreach ($context['TPortal']['dlitem'] as $dlitem) {
					echo '
				<div class="windowbg">
					<div class="tp_flexrow">
						<div class="tp_dlthumb">';
					echo '
					' , ($dlitem['icon'] != '' && strpos($dlitem['icon'], 'blank.gif') == false) ? '<img src="' . htmlspecialchars($dlitem['icon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $dlitem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '"  />' : '<img src="' . $settings['tp_images_url'] . '/TPnodl.png" alt="' . htmlspecialchars((string) $dlitem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '"  />' , '
						</div>';
					echo '
						<div class="tp_dldetails">
							<div class="tp_dltitle">
								<a href="' . $dlitem['href'] . '">' . htmlspecialchars((string) $dlitem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</a>
							</div>';

					unset($details);
					$details = [];

					if (isset($dlitem['filesize'])) {
						$details[] = $txt['tp-dlfilesize'] . ': ' . $dlitem['filesize'];
					}
					$details[] = $txt['tp-uploadedby'] . ' ' . $dlitem['author'];
					$details[] = $txt['tp-itemlastdownload'] . ' ' . timeformat($dlitem['date_last']);

					echo '
							<div class="tp_dlinfo">
								<div class="tp_dlshow-on-responsive">' . $dlitem['downloads'] . ' ' . $txt['tp-downloads'] . '</div>
								<div>' , implode('</div><div>', $details) , '</div>
							</div>
						</div>
						<div class="tp_countblock tp_hidesmall">
							<div class="tp_countblock_a"><div class="tp_countnr">' . $dlitem['downloads'] . '</div>' . $txt['tp-downloads'] . '</div>
							<div class="tp_countblock_b"><div class="tp_countnr">' . $dlitem['views'] . '</div>' . $txt['tp-views'] . '</div>
						</div>
					</div>';
					if (!empty($dlitem['description'])) {
						echo '
					<div class="tp_dlsummary">' . $dlitem['description'] . '' . $dlitem['readmore'] . '</div>';
					}
					echo '
				</div>';
				}
				echo '
			</div>
			<p class="clearthefloat"></p>';
				if ($context['TPortal']['dlaction'] != 'item' && !empty($context['TPortal']['pageindex'])) {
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
			<div class="noticebox">' . $txt['tp-nofiles'] . '</div>';
			}
		}
	}
	// display the download item
	elseif ($context['TPortal']['dlaction'] == 'item') {
		echo '
		<div id="tp-download">';

		foreach ($context['TPortal']['dlitem'] as $dlitem) {
			$pending = (int) $dlitem['category'] < 0;
			if ($pending) {
				echo '<div class="noticebox">', $txt['tp-dlnotapprovedyet'], '</div>';
			}

			echo '
			<div class="windowbg">
				<div class="tp_flexrow">
					<div class="tp_dlicon tp-download-item-icon">
						' , ($dlitem['icon'] != '' && strpos($dlitem['icon'], 'blank.gif') == false) ? '<img src="' . htmlspecialchars($dlitem['icon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $dlitem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '"  />' : '<img class="dl_icon" src="' . $settings['tp_images_url'] . '/TPnodl.png" alt="' . htmlspecialchars((string) $dlitem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '"  />' , '
					</div>
					<div class="tp_dldetails">
						<div class="tp_dltitle"><h3 class="h3dl">',$dlitem['file'] == '- empty item -' ? '' . htmlspecialchars((string) $dlitem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '' : '<a href="' . $dlitem['href'] . '">' . htmlspecialchars((string) $dlitem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</a>','</h3></div>
						<div class="tp_dlinfo">
							<div>' . $txt['tp-uploadedby'] . ' ' . $dlitem['author'] . '</div>
						</div>
					</div>';
			// edit the file?
			if (allowedTo('tp_dlmanager')) {
				echo '
					<div class="tp_dlicon"><a href="' . $scripturl . '?action=tportal;sa=download;dl=adminitem' . $dlitem['id'] . '"><img src="' . $settings['tp_images_url'] . '/TPedit2.png" alt="" title="' . $txt['tp-edit'] . '" /></a></div>';
			}
			elseif ($dlitem['author_id'] == $context['user']['id']) {
				echo '
					<div class="tp_dlicon"><a href="' . $scripturl . '?action=tportal;sa=download;dl=useredit' . $dlitem['id'] . '"><img src="' . $settings['tp_images_url'] . '/TPedit2.png" alt="" title="' . $txt['tp-edit'] . '" /></a></div>';
			}
			echo '
				</div>
				<div class="tp_dlpost">
					<p class="tp_floatright">',$dlitem['file'] == '- empty item -' ? '<img title="' . $txt['tp-downloadss3'] . '" src="' . $settings['tp_images_url'] . '/TPnodownloadfile.png" alt="' . $txt['tp-nodownload'] . '" />' : '<a href="' . $dlitem['href'] . '"><img title="' . $txt['tp-downloadss2'] . '" src="' . $settings['tp_images_url'] . '/TPdownloadfile.png" alt="' . $txt['tp-download'] . '" /></a>','</p>
					<ul class="tp_dlpostdetails">
						<li><span class="tp-strong">' . $txt['tp-dlfilesize'] . '</span>: ',isset($dlitem['filesize']) ? $dlitem['filesize'] : '','</li>
						<li><span class="tp-strong">' . $txt['tp-views'] . '</span>: ' . $dlitem['views'] . '</li>
						<li><span class="tp-strong">' . $txt['tp-downloads'] . '</span>: ' . $dlitem['downloads'] . '</li>
						<li><span class="tp-strong">' . $txt['tp-created'] . '</span>: ' . timeformat($dlitem['created']) . '</li>
						<li><span class="tp-strong">' . $txt['tp-itemlastdownload'] . '</span>: ' . timeformat($dlitem['date_last']) . '</li>
					</ul>
					<div id="dl_rating"><span class="tp-strong">' . $txt['tp-ratingaverage'] . '</span> ' . ($context['TPortal']['showstars'] ? (str_repeat('<img src="' . $settings['tp_images_url'] . '/TPblue.png" style="width: .7em; height: .7em; margin-right: 2px;" alt="" />', $dlitem['rating_average'])) : $dlitem['rating_average']) . ' (' . $txt['tp-ratingvotes'] . ' ' . $dlitem['rating_votes'] . ')</div>';

			if ($dlitem['can_rate']) {
				echo '
				<form name="tp_dlitem_rating" action="',$scripturl,'?action=tportal;sa=rate_dlitem" method="post">
					' , $txt['tp-ratedownload'] , '
					<select size="1" name="tp_dlitem_rating">';
				for ($u = $context['TPortal']['maxstars'] ; $u > 0 ; $u--) {
					echo '
						<option value="' . $u . '">' . $u . '</option>';
				}
				echo '
					</select>
					<input type="submit" name="tp_dlitem_rating_submit" value="',$txt['tp_rate'],'" />
					<input type="hidden" name="tp_dlitem_type" value="dlitem_rating" />
					<input type="hidden" name="tp_dlitem_id" value="' . $dlitem['id'] . '" />
					<input type="hidden" name="sc" value="', $context['session_id'], '" />
				</form>
				';
			}
			else {
				if (!$pending && !$context['user']['is_guest']) {
					echo '
					<div class="tp_dlratingoption"><em class="smalltext">' . $txt['tp-dlhaverated'] . '</em></div>';
				}
			}
			echo '
				</div>';
			if (!empty($dlitem['description'])) {
				echo '
			<div class="tp_dlpost">' . $dlitem['description'] . '</div>';
			}

			// any extra files attached?
			if (isset($dlitem['subitem']) && is_array($dlitem['subitem'])) {
				echo '
			<div class="tp_dlmorefiles">
				<h4>' . $txt['tp-dlmorefiles'] . '</h4>
					<ul>';
				foreach ($dlitem['subitem'] as $sub) {
					echo '
						<li><a href="' , $sub['href'] , '">', htmlspecialchars((string) $sub['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ,'</a>&nbsp;&nbsp;<span class="smalltext">' , $sub['filesize'], ' / ', $sub['downloads'],' ',$txt['tp-downloads'],' / ', $sub['views'],' ',$txt['tp-views'],'</span></li>';
				}
				echo '
					</ul>
			</div>';
			}
		}
		// any screenshot?
		if (!empty($dlitem['screenshot'])) {
			echo '
			<div class="tp_dlpost">
				<span class="tp-strong">' . $txt['tp-dlscreenshot'] . '</span>
				' . (!empty($dlitem['sshot']) ? '<div class="windowbg"><img src="' . htmlspecialchars($dlitem['bigshot'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars((string) $dlitem['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '" /></div>' : '<div class="errorbox">' . $txt['tp-dlfileerror'] . '. ' . $txt['tp-dlerrorfile'] . ': ' . htmlspecialchars($dlitem['screenshot'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>') . '
			</div>';
		}
		echo '
			</div>
		</div>';
	}
	//Upload page
	elseif ($context['TPortal']['dlaction'] == 'upload') {
		template_tp_download_upload();
	}

	if ($context['TPortal']['dlaction'] === 'stats') {
		template_tp_download_stats();
	}

	//Edit file page
	if ($context['TPortal']['dlaction'] == 'useredit') {
		foreach ($context['TPortal']['dl_useredit'] as $cat) {
			echo '
		<form accept-charset="', $context['character_set'], '" name="dl_useredit" action="' . $scripturl . '?action=tportal;sa=download;dl=useredit' . $cat['id'] . '" enctype="multipart/form-data" onsubmit="syncTextarea();" method="post">
		<div id="useredit-upfiles" class="tborder">
			<div></div>
			<div class="cat_bar"><h3 class="catbg">' . $txt['tp-useredit'] . ' : ' . htmlspecialchars((string) $cat['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . ' - <a href="' . $scripturl . '?action=tportal;sa=download;dl=item' . $cat['id'] . '">[' . $txt['tp-dlpreview'] . ']</a></h3></div>
			<div class="windowbg noup padding-div">
				<dl class="tp_title settings">
					<dt>
						<label class="tp-strong" for="dladmin_name' . $cat['id'] . '">' . $txt['tp-title'] . '</label>
					</dt>
					<dd>
						<input type="text" id="dladmin_name' . $cat['id'] . '" name="dladmin_name' . $cat['id'] . '" value="' . htmlspecialchars((string) $cat['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '" style="width: 97%;">
					</dd>
					<dt>
						<label class="tp-strong" for="dladmin_category' . $cat['id'] . '">' . $txt['tp-category'] . '</label>
					</dt>
					<dd>
						<select size="1" name="dladmin_category' . $cat['id'] . '" id="dladmin_category' . $cat['id'] . '" style="margin-top: 4px;">';

			foreach ($context['TPortal']['uploadcats'] as $ucats) {
				echo '
						<option value="' . $ucats['id'] . '" ', $ucats['id'] == abs($cat['category']) ? 'selected' : '' ,'>', !empty($ucats['indent']) ? str_repeat('-', $ucats['indent']) : '' ,' ' . $ucats['name'] . '</option>';
			}
			echo '
						</select>
				</dd>
					<dt>
						' . $txt['tp-uploadedby'] . ':
					</dt>
					<dd>
						' . $context['TPortal']['admcurrent']['member'] . '
					</dd>
					<dt>' . $txt['tp-dlviews'] . ':</dt>
					<dd>
						' . $cat['views'] . ' / ' . $cat['downloads'] . '
					</dd>
				</dl>
			<hr>
			<div>
				<div class="tp-strong">' . $txt['tp-dluploadtext'] . '</div>';

			if ($context['TPortal']['dl_wysiwyg'] == 'html') {
				TPwysiwyg('tp_dladmintext' . $cat['id'], htmlspecialchars((string) $cat['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), true, 'qup_tp_dladmintext', isset($context['TPortal']['usersettings']['wysiwyg']) ? $context['TPortal']['usersettings']['wysiwyg'] : true);
			}
			elseif ($context['TPortal']['dl_wysiwyg'] == 'bbc') {
				TP_bbcbox($context['TPortal']['editor_id']);
			}
			else {
				echo '
					<textarea name="tp_dladmintext' . $cat['id'] . '" id="tp_article_body" wrap="auto">' . htmlspecialchars((string) $cat['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</textarea>';
			}

			echo '
			</div>
			<hr>
			<div class="tp-strong padding-div tpcenter"><a href="' . $scripturl . '?action=tportal;sa=download;dl=get' . $cat['id'] . '">[' . $txt['tp-download'] . ']</a></div><br>
				<dl class="settings">
					<dt>
						' . $txt['tp-filename'] . ':' . '
					</dt>
					<dd>
					' . $cat['file'] . '
					</dd>
					<dt>
						' . $txt['tp-dlfilesize'] . '
					</dt>
					<dd>
						' . ($cat['filesize'] * 1024) . ' ' . $txt['tp-bytes'] . '
					</dd>
					<dt>
						' . $txt['tp-uploadnewfileexisting'] . ':</dt>
					<dd>
						<input type="file" name="tp_dluploadfile_edit" accept="' . $context['TPortal']['download_upload_accept'] . '" data-tp-upload-type-error="' . htmlspecialchars($txt['tp-secuploadtypenotallowed'], ENT_QUOTES) . '" style="width: 90%;">
						<div class="smalltext">' . $txt['tp-maxuploadsize'] . ': ' . $context['TPortal']['dl_max_upload_size'] . '' . $txt['tp-kb'] . '</div>
						<input type="hidden" name="tp_dluploadfile_editID" value="' . $cat['id'] . '">
					</dd>
				</dl>
				<hr>
				<dl class="settings">
					<dt>
						' . $txt['tp-icon'] . '
					</dt>
					<dd>
						<select size="1" name="dladmin_icon' . $cat['id'] . '" id="dladmin_icon" onchange="dlcheck(this.value)">
						<option value="blank.gif">' . $txt['tp-none-value'] . '</option>';

			// output the icons
			$selicon = rawurldecode(basename((string) parse_url($cat['icon'], PHP_URL_PATH)));
			foreach ($context['TPortal']['dlicons'] as $value) {
				if ($value === 'blank.gif') {
					continue;
				}
				$label = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
				echo '
							<option ' , ($selicon === $value) ? 'selected="selected" ' : '', 'value="' . $label . '">' . $label . '</option>';
			}

			echo '
						</select>
						<img style="margin-left: 2ex;vertical-align:top" name="dlicon" src="', htmlspecialchars($cat['icon'] ?: $boardurl . '/tp-downloads/icons/blank.gif', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') , '" alt="" />
						<script type="text/javascript">
						function dlcheck(icon)
							{
								document.dlicon.src = ' . json_encode(rtrim($boardurl, '/') . '/tp-downloads/icons/', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ' + encodeURIComponent(icon);
							}
						</script><br><br>
					</dd>
					<dt>
						<label for="tp_dluploadpic_link">' . $txt['tp-uploadnewpicexisting'] . '</label>
					</dt>
					<dd>
						<input type="text" id="tp_dluploadpic_link" name="tp_dluploadpic_link" value="' . htmlspecialchars($cat['sshot'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" size="60"><br>
						<div style="overflow: auto;">' , $cat['screenshot_url'] !== '' ? '<img src="' . htmlspecialchars($cat['screenshot_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="" />' : '' , '</div>
					</dd>
					<dt>
						' . $txt['tp-uploadnewpic'] . '
					</dt>
					<dd>
						<input type="file" name="tp_dluploadpic_edit" ' . template_tp_image_upload_attributes() . ' style="width: 90%;">
						<input type="hidden" name="tp_dluploadpic_editID" value="' . $cat['id'] . '">
					</dd>
				</dl>
				' , $cat['approved'] == '0' ? '
				<dl class="settings">
					<dt>
						<img title="' . $txt['tp-approve'] . '" src="' . $settings['tp_images_url'] . '/TPexclamation.png" alt="' . $txt['tp-dlapprove'] . '"  />
					</dt>
					<dd>
						<span class="tp-strong">' . $txt['tp-dlnotapprovedyet'] . '</span>
					</dd>
				</dl>' : '' , ' ';
		}
		// any extra files?
		if (isset($cat['subitem']) && sizeof($cat['subitem']) > 0) {
			echo '
				<hr>
				<dl class="settings">
					<dt>
						' . $txt['tp-dlmorefiles'] . '
					</dt>
					<dd>';
			foreach ($cat['subitem'] as $sub) {
				echo '<div><a href="' , $sub['href'], '">' , htmlspecialchars((string) $sub['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) , '</a><br>(',$sub['file'],')
							', $sub['filesize'] ,' &nbsp;&nbsp;<br><input type="checkbox" name="dladmin_delete' . $sub['id'] . '" value="ON" onclick="javascript:return confirm(\'' . $txt['tp-confirm'] . '\')"> ' . $txt['tp-dldelete'] . '
							&nbsp;&nbsp;<input type="checkbox" name="dladmin_subitem' . $sub['id'] . '" value="0"> ' . $txt['tp-dlattachloose'] . '
							<br></div>';
			}
			echo '</dd>
				</dl>';
		}
		// no, but maybe it can be a additional file itself?
		else {
			echo '
				<hr>
				<dl class="settings">
					<dt>
						<label for="dladmin_subitem">' . $txt['tp-dlmorefiles2'] . '</label>
					</dt>
					<dd>
						<select size="1" name="dladmin_subitem' . $cat['id'] . '" id="dladmin_subitem" style="margin-top: 4px;">
							<option value="0" selected>' . $txt['tp-no'] . '</option>';

			foreach ($context['TPortal']['useritems'] as $subs) {
				echo '
							<option value="' . $subs['id'] . '">' . $txt['tp-yes'] . ', ' . htmlspecialchars((string) $subs['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '</option>';
			}
			echo '
						</select>
				    </dd>
				</dl>';
		}

		echo '
			<div class="padding-div"><input type="submit" class="button button_submit" name="dlsend" value="' . $txt['tp-send'] . '">
				<input type="hidden" name="sc" value="' . $context['session_id'] . '">
				<input type="hidden" name="dl_useredit" value="' . $cat['id'] . '">
				<input type="hidden" name="', htmlspecialchars($context['session_var'], ENT_QUOTES, 'UTF-8'), '" value="', htmlspecialchars($context['session_id'], ENT_QUOTES, 'UTF-8'), '">
			</div>
		</div>
		</form>';
	}

	// Downloads search page
	if ($context['TPortal']['dlaction'] == 'search') {
		$params = $context['TPortal']['dl_search_params'];

		echo '
		<div class="tborder">
		<form accept-charset="', $context['character_set'], '" id="searchform" action="' . $scripturl . '?action=tportal;sa=download;dl=results" enctype="multipart/form-data" method="post">
			<div class="cat_bar">
				<h3 class="catbg">' . $txt['tp-downloadsection'] . ' - ' . $txt['tp-dlsearch'] . '</h3>
			</div>
			<div id="advanced_search" class="roundframe">
				<dl class="settings" id="search_options">
					<dt><label class="tp-strong" for="searchbox">' . $txt['tp-search'] . ':</label></dt>
					<dd>
						<input type="text" id="searchbox" name="dl_search" value="', htmlspecialchars($params['search'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '" required/><br>
					</dd>
					<dt></dt>
					<dd>
						<input type="checkbox" id="tp-searcharea-name" name="dl_searcharea_name"', $params['title'] ? ' checked' : '', '/><label for="tp-searcharea-name"> ' . $txt['tp-searcharea-name'] . '</label><br>
						<input type="checkbox" id="dl_searcharea_desc" name="dl_searcharea_desc"', $params['body'] ? ' checked' : '', '/><label for="dl_searcharea_desc"> ' . $txt['tp-searcharea-descr'] . '</label><br>
						<input type="hidden" name="sc" value="' . $context['session_id'] . '" />
					</dd>
				</dl>
				<div class="padding-div"><input type="submit" class="button button_submit" value="' . $txt['tp-search'] . '"></div>
			</div>
		</form>
		</div>';
	}

	if ($context['TPortal']['dlaction'] == 'results') {
		echo '
		<div id="search_results">
			<div class="cat_bar">
				<h3 class="catbg">', $txt['search_adjust_query'], '</h3>
			</div>
			<div class="roundframe">
				<form action="', $scripturl, '?action=tportal;sa=download;dl=results" method="post" accept-charset="', $context['character_set'], '">
					<label for="tp_search_again"><span class="tp-strong">', $txt['search_for'], ':</span></label>
					<input type="text" size="40" id="tp_search_again" name="dl_search" value="', htmlspecialchars($context['TPortal']['dlsearchterm'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '" required>
					<input type="hidden" name="dl_searcharea_name" value="', (int) $context['TPortal']['dl_search_params']['title'], '">
					<input type="hidden" name="dl_searcharea_desc" value="', (int) $context['TPortal']['dl_search_params']['body'], '">
					<input type="hidden" name="sc" value="', $context['session_id'], '">
					<input type="submit" class="button" value="', $txt['search_adjust_submit'], '">
				</form>
			</div>
		</div>
		<div id="display_head" class="information">
			<h2 class="display_title">
				<span>', $txt['mlist_search_results'], ': ', htmlspecialchars($context['TPortal']['dlsearchterm'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '</span>
			</h2>
			<div class="floatleft">
				<a class="button" href="', $context['TPortal']['dl_search_edit_url'], '">', $txt['search_adjust_query'], '</a>
			</div>
		</div>';
		if (empty($context['TPortal']['dlsearchresults'])) {
			echo '
			<div class="roundframe noup">', $txt['tp-search-no-results'], '</div>';
		}
		else {
			echo '
			<div class="pagesection">
				<div class="pagelinks">', $context['page_index'], '</div>
			</div>';

			foreach ($context['TPortal']['dlsearchresults'] as $res) {
				echo '
			<div class="windowbg">
				<div class="topic_details">
					<h5><a href="', $scripturl, '?action=tportal;sa=download;dl=item', $res['id'], '">', $res['name'], '</a></h5>
					<span class="smalltext">', $txt['tp-by'], ' ', $res['author'], ' - ', timeformat($res['date']), '</span>
				</div>
				<div class="list_posts">', $res['body'], '</div>
			</div>';
			}

			echo '
			<div class="pagesection">
				<div class="pagelinks">', $context['page_index'], '</div>
			</div>';
		}
	}
	echo '
	</div>';
}

function template_tp_download_stats()
{
	global $context, $txt;

	$icons = [
		'downloads' => 'TPinfo2.png',
		'views' => 'TPinfo.png',
		'category_downloads' => 'TPboard.png',
		'category_views' => 'TPboard.png',
		'size' => 'TPinfo3.png',
		'recent' => 'TPinfo.png',
		'rating' => 'TPinfo2.png',
	];
	echo '
		<div id="stats-page" class="main_section">
			<div class="cat_bar"><h3 class="catbg">', $txt['tp-downloadsection'], ' - ', $txt['tp-stats'], '</h3></div>
			<div class="roundframe">';
	$rankings = $context['TPortal']['dl_stats_rankings'] ?? [];
	if (!$rankings) {
		echo '<p class="padding-div">', $txt['tp-dlstats-empty'], '</p>';
	}
	foreach ($rankings as $metric => $rows) {
		template_tp_download_ranking('tp-dl-stat-' . $metric, $rows, $metric, $icons[$metric]);
	}
	echo '
			</div>
		</div>';
}

function template_tp_download_ranking($title, array $rows, $metric, $icon)
{
	global $settings, $txt;

	echo '
				<section class="half_content tp_download_ranking" aria-labelledby="', $title, '">
					<div class="title_bar"><h4 class="titlebg" id="', $title, '">
						<img class="tp_download_ranking_icon" src="', htmlspecialchars($settings['tp_images_url'] . '/' . $icon, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '" alt="">
						', $txt[$title], '
					</h4></div>';
	if (!$rows) {
		echo '<p class="padding-div">', $txt['tp-dlstats-empty'], '</p></section>';
		return;
	}

	$maximum = max(array_column($rows, $metric));
	echo '
					<dl class="stats flow_auto">';
	foreach ($rows as $row) {
		$value = $row[$metric];
		$percent = number_format($maximum > 0 ? 100 * $value / $maximum : 0, 2, '.', '');
		switch ($metric) {
			case 'size':
				$displayValue = template_tp_download_ranking_size($value);
				break;
			case 'recent':
				$displayValue = timeformat($value);
				break;
			case 'rating':
				$displayValue = comma_format($value, 2);
				break;
			default:
				$displayValue = comma_format($value, 0);
		}
		echo '
						<dt><a href="', htmlspecialchars($row['href'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), '">',
			htmlspecialchars($row['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false), '</a></dt>
						<dd class="statsbar generic_bar righttext">';
		if ($metric !== 'recent' && $value > 0) {
			echo '<div class="bar" style="width: ', $percent, '%;" aria-hidden="true"></div>';
		}
		else {
			echo '<div class="bar empty" aria-hidden="true"></div>';
		}
		echo '
							<span>', $displayValue, '</span>
						</dd>';
	}
	echo '
					</dl>
				</section>';
}

function template_tp_download_ranking_size($bytes)
{
	global $txt;

	$units = [$txt['kilobyte'], $txt['megabyte'], $txt['tp-dlstats-gigabytes']];
	$size = $bytes;
	foreach ($units as $unit) {
		$size /= 1024;
		if ($size < 1024) {
			return comma_format($size, 2) . ' ' . $unit;
		}
	}
	return comma_format($size, 2) . ' ' . $unit;
}

function template_tp_download_upload()
{
	global $context, $settings, $scripturl, $txt, $boardurl;

	$portal = $context['TPortal'];
	$draft = $portal['dl_upload_draft'] ?? [];
	$errors = $portal['dl_upload_errors'] ?? [];
	$escape = static function ($value) {
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	};
	$error = static function ($field) use ($errors, $escape) {
		echo '<div class="tp_upload_error" id="tp-upload-error-', $field, '"', isset($errors[$field]) ? '' : ' hidden',
			' aria-live="polite">', $escape($errors[$field] ?? ''), '</div>';
	};

	$ftp = $portal['dl_upload_ftp'];
	$isFtp = $ftp !== '' && ($draft['tp_dl_source'] ?? 'ftp') === 'ftp';
	$source = $draft['tp_dl_source'] ?? ($portal['can_upload'] ? 'file' : 'url');
	$categories = $portal['uploadcats'];
	$category = (int) ($draft['tp-dluploadcat'] ?? $portal['dlitem']);
	if (!isset($draft['tp-dluploadcat']) && $category === 0 && count($categories) === 1) {
		$first = reset($categories);
		$category = (int) $first['id'];
	}
	$needsApproval = $portal['dl_approve'] == '1' && !allowedTo('tp_dlmanager');
	$extensionList = $portal['download_upload_accept'];
	$maxBytes = $portal['dl_upload_max_bytes'];
	$limits = template_tp_download_upload_limits();
	$icon = $draft['tp_dluploadicon'] ?? ($isFtp ? 'ftp.png' : 'blank.gif');
	$icons = $portal['dlicons'];
	if (!in_array($icon, $icons, true) && $icon !== 'ftp.png') {
		$icon = 'blank.gif';
	}
	$iconDirectory = $boardurl . '/tp-downloads/icons/';

	echo '
	<form accept-charset="', $escape($context['character_set']), '" id="tp_dlupload" name="tp_dlupload"
		action="', $scripturl, '?action=tportal;sa=download;dl=upload" method="post" enctype="multipart/form-data" onsubmit="submitonce(this);">
		<div id="tpUpload" class="tborder tp_download_form">
			<div class="cat_bar"><h3 class="catbg" id="tp-upload-heading">', $txt['tp-upload'], '</h3></div>
			<section class="windowbg noup" aria-labelledby="tp-upload-heading">';
	if ($errors) {
		echo '<div class="errorbox" id="tp-upload-errors" tabindex="-1" role="alert">',
			$txt['tp-dl-upload-correct-errors'], '</div>';
	}
	if (!$categories) {
		echo '<div class="noticebox">', $txt['tp-dl-upload-no-categories'], '</div>';
	}
	if ($needsApproval) {
		echo '<div class="noticebox">', $txt['tp-dl-upload-approval'], '</div>';
	}

	echo '
				<h4>', $txt['tp-dl-upload-details'], '</h4>
				<dl class="tp_title settings">
					<dt><label for="tp-dluploadtitle">', $txt['tp-title'], '</label></dt>
					<dd>
						<input type="text" id="tp-dluploadtitle" name="tp-dluploadtitle" value="', $escape($draft['tp-dluploadtitle'] ?? ($isFtp ? $ftp : '')), '"
							required aria-describedby="tp-upload-error-title"', isset($errors['title']) ? ' aria-invalid="true"' : '', '>';
	$error('title');
	echo '
					</dd>
					<dt><label for="tp-dluploadcat">', $txt['tp-category'], '</label></dt>
					<dd>
						<select id="tp-dluploadcat" name="tp-dluploadcat" required aria-describedby="tp-upload-error-category"',
							isset($errors['category']) ? ' aria-invalid="true"' : '', '>
							<option value="">', $txt['tp-dl-upload-choose-category'], '</option>';
	foreach ($categories as $item) {
		echo '
							<option value="', (int) $item['id'], '"', (int) $item['id'] === $category ? ' selected' : '', '>',
				str_repeat('– ', (int) ($item['indent'] ?? 0)), $escape($item['name']), '</option>';
	}
	echo '
						</select>';
	$error('category');
	echo '
					</dd>
				</dl>';

	if ($isFtp) {
		echo '
				<dl class="tp_title settings">
					<dt>', $txt['tp-dl-upload-ftp-file'], '</dt>
					<dd class="tp_upload_filename">', $escape($ftp), '
						<input type="hidden" name="tp_dl_source" value="ftp">
						<input type="hidden" name="tp-dlupload_ftpstray" value="', $escape($ftp), '">';
		$error('source');
		echo '
					</dd>
				</dl>';
	}
	else {
		echo '
				<fieldset class="tp_upload_source">
					<legend>', $txt['tp-dl-upload-source'], '</legend>
					<div class="tp_upload_choices">';
		$choices = ['file' => 'tp-dl-upload-source-file', 'url' => 'tp-dl-upload-source-url', 'empty' => 'tp-dl-upload-source-empty'];
		foreach ($choices as $value => $label) {
			if ($value === 'file' && !$portal['can_upload']) {
				continue;
			}
			echo '
						<label><input type="radio" name="tp_dl_source" value="', $value, '"',
				$source === $value ? ' checked' : '', ' required> ', $txt[$label], '</label>';
		}
		echo '
					</div>';
		$error('source');
		echo '</fieldset>';
		if ($portal['can_upload']) {
			echo '
				<dl class="tp_title settings" data-tp-upload-source="file">
					<dt><label for="tp-dluploadfile">', $txt['tp-dluploadfile'], '</label></dt>
					<dd>
						<input type="file" id="tp-dluploadfile" name="tp-dluploadfile" data-tp-upload-required accept="', $escape($extensionList),
			'" data-tp-upload-type-error="', $escape($txt['tp-secuploadtypenotallowed']),
			'" data-tp-upload-max-bytes="', $maxBytes, '" data-tp-upload-size-error="',
			$escape(sprintf($txt['tp-dl-upload-file-too-large'], $limits['size'])),
			'" aria-describedby="tp-upload-file-hint tp-upload-error-file"', isset($errors['file']) ? ' aria-invalid="true"' : '', '>
						<div class="smalltext" id="tp-upload-file-hint">', $escape($limits['hint']), '</div>
						<div class="smalltext tp_upload_filename" data-tp-upload-filename></div>';
			$error('file');
			echo '
					</dd>
				</dl>';
		}
		elseif (isset($errors['file'])) {
			$error('file');
		}
		echo '
				<dl class="tp_title settings" data-tp-upload-source="url">
					<dt><label for="tp-dlexternalfile">', $txt['tp-dl-upload-source-url'], ':</label></dt>
					<dd>
						<input type="url" id="tp-dlexternalfile" name="tp-dlexternalfile" inputmode="url" data-tp-upload-required
							value="', $escape($draft['tp-dlexternalfile'] ?? ''), '" data-tp-upload-url-error="', $escape($txt['tp-dl-upload-invalid-url']),
			'" aria-describedby="tp-upload-error-url"', isset($errors['url']) ? ' aria-invalid="true"' : '', '>';
		$error('url');
		echo '
					</dd>
				</dl>';
	}

	echo '
				<div class="tp_upload_description">
					<h4><label for="tp_dluploadtext">', $txt['tp-dluploadtext'], '</label></h4>';
	$description = $escape($draft['tp_dluploadtext'] ?? '');
	if ($portal['dl_wysiwyg'] === 'html') {
		TPwysiwyg('tp_dluploadtext', $description, true, 'qup_tp_dluploadtext', $portal['show_wysiwyg'], true);
	}
	elseif ($portal['dl_wysiwyg'] === 'bbc') {
		TP_bbcbox($portal['editor_id']);
	}
	else {
		echo '<textarea id="tp_dluploadtext" name="tp_dluploadtext" rows="8">', $description, '</textarea>';
	}
	echo '
				</div>
				<hr>
				<details class="tp_form_section" data-tp-section="download-upload:appearance"', isset($errors['screenshot']) ? ' data-tp-section-force-open' : '', isset($errors['screenshot']) ? ' open' : '', '>
					<summary>', $txt['tp-appearance'], '</summary>
					<dl class="tp_title settings">
						<dt><label for="tp_dluploadicon">', $txt['tp-icon'], '</label></dt>
						<dd class="tp_upload_icon">
							<select id="tp_dluploadicon" name="tp_dluploadicon" data-tp-upload-icon>
								<option value="blank.gif">', $txt['tp-none-value'], '</option>';
	if ($isFtp && !in_array('ftp.png', $icons, true)) {
		$icons[] = 'ftp.png';
	}
	foreach ($icons as $item) {
		if ($item !== 'blank.gif') {
			echo '<option value="', $escape($item), '"', $item === $icon ? ' selected' : '', '>', $escape($item), '</option>';
		}
	}
	echo '
							</select>
							<img src="', $escape($iconDirectory . rawurlencode($icon)), '" alt="" data-tp-upload-icon-base="', $escape($iconDirectory), '">
						</dd>
						<dt><label for="tp_dluploadpic">', $txt['tp-dluploadpic'], '</label></dt>
						<dd>
							<input type="file" id="tp_dluploadpic" name="tp_dluploadpic" ', template_tp_image_upload_attributes(),
		' aria-describedby="tp-upload-error-screenshot"', isset($errors['screenshot']) ? ' aria-invalid="true"' : '', '>';
	$error('screenshot');
	echo '
						</dd>
					</dl>
				</details>';

	if ($portal['attachitems'] && !$isFtp) {
		echo '
				<details class="tp_form_section" data-tp-section="download-upload:attachment"', isset($errors['attachment']) ? ' data-tp-section-force-open' : '', !empty($draft['tp_dluploadattach']) || isset($errors['attachment']) ? ' open' : '', '>
					<summary>', $txt['tp-dl-upload-attachment'], '</summary>
					<dl class="tp_title settings">
						<dt><label for="tp_dluploadattach">', $txt['tp-dluploadattach'], '</label></dt>
						<dd>
							<select id="tp_dluploadattach" name="tp_dluploadattach" aria-describedby="tp-upload-error-attachment"',
			isset($errors['attachment']) ? ' aria-invalid="true"' : '', '>
								<option value="0">', $txt['tp-none'], '</option>';
		foreach ($portal['attachitems'] as $item) {
			echo '<option value="', (int) $item['id'], '" data-tp-upload-category="', (int) $item['category'], '"',
				(int) $item['id'] === (int) ($draft['tp_dluploadattach'] ?? 0) ? ' selected' : '', '>', $escape($item['name']), '</option>';
		}
		echo '
							</select>';
		$error('attachment');
		echo '
						</dd>
					</dl>
				</details>';
	}
	elseif (isset($errors['attachment'])) {
		$error('attachment');
	}
	if ($portal['boards']) {
		echo '
				<details class="tp_form_section" data-tp-section="download-upload:topic"', isset($errors['topic']) ? ' data-tp-section-force-open' : '', isset($draft['create_topic']) || isset($errors['topic']) ? ' open' : '', '>
					<summary>', $txt['tp-dl-upload-topic'], '</summary>
					<dl class="tp_title settings">
						<dt><label for="create_topic">', $txt['tp-dlcreatetopic'], '</label></dt>
						<dd><input type="checkbox" id="create_topic" name="create_topic" aria-controls="create_topic_details"',
			isset($draft['create_topic']) ? ' checked' : '', '></dd>
					</dl>
					<div id="create_topic_details" data-tp-download-topic-option>
						<dl class="tp_title settings">
							<dt><label for="create_topic_board">', $txt['tp-dlchooseboard'], '</label></dt>
							<dd>
								<select id="create_topic_board" name="create_topic_board" aria-describedby="tp-upload-error-topic"',
			isset($errors['topic']) ? ' aria-invalid="true"' : '', '>';
		foreach ($portal['boards'] as $board) {
			echo '<option value="', (int) $board['id'], '"', (int) $board['id'] === (int) ($draft['create_topic_board'] ?? 0) ? ' selected' : '',
				'>', $escape($board['name']), '</option>';
		}
		echo '</select>';
		$error('topic');
		echo '</dd>';
		if (allowedTo('admin_forum')) {
			echo '
							<dt>
								<a href="', $scripturl, '?action=helpadmin;help=tp-dlcreatetopic_announce_desc" onclick="return reqOverlayDiv(this.href);"><span class="tptooltip" title="', $txt['help'], '"></span></a><label for="create_topic_announce">', $txt['tp-dlcreatetopic_announce'], '</label>
							</dt>
							<dd><input type="checkbox" id="create_topic_announce" name="create_topic_announce"', isset($draft['create_topic_announce']) ? ' checked' : '', '></dd>';
		}
		if (allowedTo('make_sticky', array_keys($context['TPortal']['boards']), true)) {
			echo '
							<dt><label for="create_topic_sticky">', $txt['tp-dlcreatetopic_sticky'], '</label></dt>
							<dd><input type="checkbox" id="create_topic_sticky" name="create_topic_sticky"', isset($draft['create_topic_sticky']) ? ' checked' : '', '></dd>';
		}
		echo '
						</dl>
						<h4><label for="create_topic_body">', $txt['tp-dl-upload-topic-message'], '</label></h4>';
		$body = $escape($draft['create_topic_body'] ?? '');
		if ($portal['dl_wysiwyg'] === 'html') {
			TPwysiwyg('create_topic_body', $body, false);
		}
		elseif ($portal['dl_wysiwyg'] === 'bbc') {
			echo '<div id="create_topic_smileys"></div><div id="create_topic_bbc"></div>';
			template_control_richedit('create_topic_body', 'create_topic_smileys', 'create_topic_bbc');
		}
		else {
			echo '<textarea id="create_topic_body" name="create_topic_body" rows="6">', $body, '</textarea>';
		}
		echo '
					</div>
				</details>';
	}
	elseif (isset($errors['topic'])) {
		$error('topic');
	}
	echo '
				<div class="padding-div">';
	if ($needsApproval) {
		echo '<p class="smalltext" id="tp-upload-approval">', $txt['tp-dl-upload-approval'], '</p>';
	}
	echo '
					<div class="righttext">
						<input type="submit" class="button button_submit" id="tp-uploadsubmit" name="tp-uploadsubmit" value="',
		$escape($txt['tp-dl-upload-submit']), '"', $needsApproval ? ' aria-describedby="tp-upload-approval"' : '',
		$categories ? '' : ' disabled', '>
					</div>
				</div>
			</section>
		</div>
		<input type="hidden" name="', $escape($context['session_var']), '" value="', $escape($context['session_id']), '">
	</form>';
}

function template_dlsubmitsuccess()
{
	global $txt;

	echo '
		<div class="infobox">
			<p class="centertext"><strong>', $txt['tp-dlsubmitsuccess2'], '</strong></p>
			<p class="centertext">', $txt['tp-dlsubmitsuccess'], '</p>
		</div>';
}
