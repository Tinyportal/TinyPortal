<?php
/**
 * @package TinyPortal
 * @version 3.0.5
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

function ssi_TPIntegrate()
{
	return true;
}

function ssi_TPCategoryArticles($category = 0, $current = '-1', $output = 'echo', $display = 'list')
{
	global $smcFunc, $scripturl;

	// if category is not a number, return
	if (!is_numeric($category)) {
		return;
	}

	$category = (int) $category;
	// SSI is a public listing: require access before fetching any article data.
	if ($category <= 0 || !in_array($category, tp_searchable_article_categories(), true)) {
		return $output === 'array' ? [] : null;
	}

	$articles = [];
	$render = '';

	if ($output != 'array') {
		$render .= '<ul class="tp_articleList">';
	}

	$tpArticle = TPArticle::getInstance();
	$data = $tpArticle->getArticlesInCategory($category, false, true);
	foreach ($data as $article) {
		$render .= '<li';
		if ($current == $article['id'] || strtolower($current) == $article['shortname']) {
			$render .= ' class="current_art"';
		}
		$render .= '><a href="' . $scripturl . '?page=' . $article['shortname'] . '">' . $article['subject_html'] . '</a></li>';
		$articles[] = [
			'id' => $article['id'],
			'subject' => $article['subject'],
			'subject_html' => $article['subject_html'],
			'href' => $scripturl . '?page=' . $article['shortname'],
			'link' => '<a href="' . $scripturl . '?page=' . $article['shortname'] . '">' . $article['subject_html'] . '</a>',
			'selected' => ($current == $article['id'] || strtolower($current) == $article['shortname']) ? true : false,
		];
	}

	if ($output == 'array') {
		return $articles;
	}

	// render it
	if ($display == 'list') {
		echo $render . '</ul>';
	}
	elseif ($articles) {
		$art = [];
		$i = 0;
		$curr = 0;
		foreach ($articles as $rt) {
			$art[$i] = '<a href="' . $rt['href'] . '">' . $rt['subject_html'] . '</a>';
			if ($rt['selected']) {
				$curr = $i;
			}
			$i++;
		}
		if ($curr > 0) {
			$art_previous = $art[$curr - 1];
		}
		else {
			$art_previous = $art[0];
		}

		if ($curr < $i - 1) {
			$art_next = $art[$curr + 1];
		}
		else {
			$art_next = $art[$curr];
		}

		echo '
        <form name="articlejump" id="articlejump" action="#">
            &#171; ' . $art_previous , '
            <select name="articlejump_menu" onchange="javascript:location=document.articlejump.articlejump_menu.options[document.articlejump.articlejump_menu.selectedIndex].value;">';
		foreach ($articles as $art) {
			echo '<option value="' . $art['href'] . '"' , $art['selected'] ? ' selected="selected"' : '' , '>' . $art['subject_html'] . '</option>';
		}
		echo '
            </select>  &nbsp;
            ' . $art_next . ' &#187;
        </form>';
	}
}
