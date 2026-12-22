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

// Credits Page
function template_tpcredits()
{
	global $txt, $context;

	echo '
	<div class="tborder">
		<div class="cat_bar">
			<h3 class="catbg">' . $txt['tp-credits'] . ' (v' . $context['TPortal']['version'] . ')</h3>
		</div><div></div>
		<p class="information">' , $txt['tp-creditack2']  , '</p>
		<div class="windowbg">
			<div class="content">
				' . $txt['tp-credit1'] . '
				<br><br>
				' . $txt['tp-credit-image-link'] . '
			</div>
		</div>
	</div>';
}
