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
use TinyPortal\Util as TPUtil;
use TinyPortal\Database as TPDatabase;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

function TPSearch($results = false)
{
	global $scripturl, $txt, $context;

	isAllowedTo('tp_can_search');

	if (loadLanguage('TPortal') == false) {
		loadLanguage('TPortal', 'english');
	}

	loadLanguage('Search');
	loadTemplate('TPSearch');

	$searchUrl = $scripturl . '?action=tportal;sa=searcharticle';
	if ($results || array_key_exists('tpsearch_what', $_POST)) {
		TPSearchArticle();
		$searchUrl = $context['TPortal']['search_edit_url'];
		$context['sub_template'] = 'article_search_results';
	}
	else {
		$context['TPortal']['article_search_params'] = TPArticleSearchParams() ?? ['search' => '', 'title' => true, 'body' => true];
		$context['sub_template'] = 'article_search_form';
	}

	TPadd_linktree($searchUrl, $txt['tp-searcharticles2']);
}

function TPSearchActions(&$subActions)
{
	$subActions = array_merge(
		[
			'searcharticle' => ['TPSearch.php', 'TPSearch', []],
			'searcharticle2' => ['TPSearch.php', 'TPSearch', [true]],
		],
		$subActions
	);
}

function TPArticleSearchParams(): ?array
{
	$encoded = $_GET['params'] ?? null;
	$json = is_string($encoded) ? base64_decode($encoded, true) : false;
	$params = $json !== false ? json_decode($json, true) : null;

	if (!is_array($params) || !is_string($params['search'] ?? null) || trim($params['search']) === '') {
		return null;
	}

	return ['search' => $params['search'], 'title' => !empty($params['title']), 'body' => !empty($params['body'])];
}

function TPSearchArticle()
{
	global $scripturl, $txt, $context;

	isAllowedTo('tp_can_search');

	$start = max(0, (int) TPUtil::filter('start', 'get', 'int'));
	$max_results = 20;
	if (array_key_exists('tpsearch_what', $_POST)) {
		checkSession('post');
		$search = TPUtil::filter('tpsearch_what', 'post', 'string');
		$searchParams = [
			'search' => $search,
			'title' => !empty($_POST['tpsearch_title']),
			'body' => !empty($_POST['tpsearch_body']),
		];
	}
	else {
		$searchParams = TPArticleSearchParams();
	}

	if (!is_string($searchParams['search'] ?? null) || trim($searchParams['search']) === '') {
		fatal_error($txt['tp-nosearchentered'], false);
	}

	$what = $searchParams['search'];
	$usetitle = $searchParams['title'];
	$usebody = $searchParams['body'];
	$encoded = rawurlencode(base64_encode(json_encode($searchParams)));

	$context['TPortal']['searchterm'] = $what;
	$context['TPortal']['article_search_params'] = $searchParams;
	$context['TPortal']['search_edit_url'] = $scripturl . '?action=tportal;sa=searcharticle;params=' . $encoded;

	$highlightTerms = [$what];
	$select = '';
	$query = '';
	$order_by = '';
	if (TP_PGSQL || $context['TPortal']['fulltextsearch'] == 0) {
		// Escape literal LIKE metacharacters, with an explicit portable escape character.
		$literal = strtr($what, ['!' => '!!', '%' => '!%', '_' => '!_']);
		$search = TPDatabase::getInstance()->db_quote('{string:what}', ['what' => '%' . $literal . '%']) . " ESCAPE '!'";
		if ($usetitle && !$usebody) {
			$query = 'a.subject LIKE ' . $search;
		}
		elseif (!$usetitle && $usebody) {
			$query = 'a.body LIKE ' . $search;
		}
		elseif ($usetitle && $usebody) {
			$query = 'a.subject LIKE ' . $search . ' OR a.body LIKE ' . $search;
		}
		else {
			$query = 'a.subject LIKE ' . $search;
		}
	}
	else {
		$splitWords = preg_split("#\s{1,}#", $what, -1, PREG_SPLIT_NO_EMPTY);
		if (is_array($splitWords)) {
			$words = [];
			$highlightTerms = [];
			foreach ($splitWords as $word) {
				$word = trim($word);
				$operator = substr($word, 0, 1);
				// First Character
				switch ($operator) {
					// Allowed operators
					case '-':
					case '+':
					case '>':
					case '<':
					case '~':
						$word = substr($word, 1);
						break;
					default:
						// Last Character of a word
						$operator = substr($word, -1);
						switch ($operator) {
							// Allowed operators
							case '-':
							case '+':
							case '>':
							case '<':
							case '~':
								$word = substr($word, 0, -1);
								break;
							default:
								$operator = '';
								break;
						}
				}
				// Strip boolean syntax except the existing single operator and a trailing wildcard.
				$word = ltrim(preg_replace('#[-+<>~@"()%]#', '', $word), '*');
				$wildcard = substr($word, -1) === '*';
				$word = str_replace('*', '', $word);
				if ($word !== '') {
					$words[] = $operator . $word . ($wildcard ? '*' : '');
					$highlightTerms[] = $word;
				}
			}
			if (!$words) {
				fatal_error($txt['tp-nosearchentered'], false);
			}
			$search = TPDatabase::getInstance()->db_quote('{string:what}', ['what' => implode(' ', $words)]);
		}
		if ($usetitle && !$usebody) {
			$select = ', MATCH (subject) AGAINST (' . $search . ' IN BOOLEAN MODE) AS score';
			$query = 'MATCH (subject) AGAINST (' . $search . ' IN BOOLEAN MODE) > 0';
		}
		elseif (!$usetitle && $usebody) {
			$select = ', MATCH (body) AGAINST (' . $search . ' IN BOOLEAN MODE) AS score';
			$query = 'MATCH (body) AGAINST (' . $search . ' IN BOOLEAN MODE) > 0';
		}
		elseif ($usetitle && $usebody) {
			// PHP articles may match by title, but their source must not affect relevance.
			$select = ', CASE WHEN LOWER(TRIM(a.type)) = \'php\'
				THEN MATCH (subject) AGAINST (' . $search . ' IN BOOLEAN MODE)
				ELSE MATCH (subject, body) AGAINST (' . $search . ' IN BOOLEAN MODE)
				END AS score';
			$query = 'MATCH (subject, body) AGAINST (' . $search . ' IN BOOLEAN MODE) > 0';
		}
		else {
			$select = ', MATCH (subject) AGAINST (' . $search . ' IN BOOLEAN MODE) AS score';
			$query = 'MATCH (subject) AGAINST (' . $search . ' IN BOOLEAN MODE) > 0';
		}
		$order_by = 'score DESC, ';
	}
	// Never match the source code of a PHP article, only its title.
	if ($usebody) {
		$titleQuery = TP_PGSQL || $context['TPortal']['fulltextsearch'] == 0
			? 'a.subject LIKE ' . $search
			: 'MATCH (subject) AGAINST (' . $search . ' IN BOOLEAN MODE) > 0';
		$query = '(LOWER(TRIM(a.type)) <> \'php\' AND (' . $query . '))'
			. ($usetitle ? ' OR (LOWER(TRIM(a.type)) = \'php\' AND ' . $titleQuery . ')' : '');
	}
	$num_results = 0;
	$context['TPortal']['searchresults'] = [];
	$context['TPortal']['searchpage'] = $start;
	require_once SOURCEDIR . '/TPSubs.php';
	$allowedCategories = tp_searchable_article_categories();
	$now = time();
	$request = TPDatabase::getInstance()->db_query(
		'',
		'
        SELECT a.id, a.shortname, a.date, a.views, a.subject, a.body AS body, a.author_id AS author_id, a.type, m.real_name AS real_name {raw:select}
        FROM {db_prefix}tp_articles AS a
        LEFT JOIN {db_prefix}members as m ON a.author_id = m.id_member
        WHERE ({raw:query})
        AND a.category > 0
        AND a.category IN ({array_int:categories})
        AND a.approved = 1
        AND a.off = 0
        ' . TPArticle::publicationFilter('a', $now) . '
        ORDER BY {raw:order_by} a.date DESC LIMIT {int:limit} OFFSET {int:start}',
		[
			'select' => $select,
			'query' => $query,
			'categories' => $allowedCategories,
			'limit' => $max_results,
			'start' => $start,
			'order_by' => $order_by,
		]
	);
	if (TPDatabase::getInstance()->db_num_rows($request) > 0) {
		while ($row = TPDatabase::getInstance()->db_fetch_assoc($request)) {
			$articleType = strtolower(trim((string) $row['type']));
			if ($articleType === 'php') {
				$row['body'] = '[PHP]';
			}
			else {
				TPUtil::shortenString($row['body'], 400, $articleType === 'html');
				$row['body'] = $articleType === 'bbc' ? parse_bbc($row['body']) : htmlspecialchars(strip_tags($row['body']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
			}

			$row['subject'] = TPArticle::escapeDisplayTitle((string) $row['subject']);
			$row['subject'] = TPHighlightArticleSearchHtml($row['subject'], $highlightTerms);
			$row['body'] = TPHighlightArticleSearchHtml($row['body'], $highlightTerms);
			$context['TPortal']['searchresults'][] = [
				'id' => $row['id'],
				'shortname' => $row['shortname'],
				'date' => $row['date'],
				'views' => $row['views'],
				'subject' => $row['subject'],
				'body' => $row['body'],
				'author' => '<a href="' . $scripturl . '?action=profile;u=' . $row['author_id'] . '">' . $row['real_name'] . '</a>',
			];
		}
		TPDatabase::getInstance()->db_free_result($request);
	}

	$request = TPDatabase::getInstance()->db_query(
		'',
		'
        SELECT COUNT(a.id) AS num_results
        FROM {db_prefix}tp_articles AS a
        LEFT JOIN {db_prefix}members as m ON a.author_id = m.id_member
        WHERE ({raw:query})
        AND a.category > 0
        AND a.category IN ({array_int:categories})
        AND a.approved = 1
        AND a.off = 0' . TPArticle::publicationFilter('a', $now),
		[
			'query' => $query,
			'categories' => $allowedCategories,
		]
	);

	$num_results = TPDatabase::getInstance()->db_fetch_assoc($request)['num_results'];
	TPDatabase::getInstance()->db_free_result($request);

	// Now that we know how many results to expect we can start calculating the page numbers.
	$context['page_index'] = constructPageIndex($scripturl . '?action=tportal;sa=searcharticle2;params=' . $encoded, $start, $num_results, $max_results, false);
}


// Highlight visible text without modifying attributes, HTML tags or encoded entities.
function TPHighlightArticleSearchHtml(string $html, array $terms): string
{
	$terms = array_values(array_unique(array_filter($terms, static function ($term) {
		return $term !== '';
	})));
	if (!$terms) {
		return $html;
	}

	usort($terms, static function ($a, $b) {
		return strlen($b) <=> strlen($a);
	});
	$pattern = '~(' . implode('|', array_map(static function ($term) {
		return preg_quote($term, '~');
	}, $terms)) . ')~iu';
	$parts = preg_split("~(<!--.*?-->|<(?:[^<>\"']|\"[^\"]*\"|'[^']*')*>)~s", $html, -1, PREG_SPLIT_DELIM_CAPTURE);
	if ($parts === false) {
		return $html;
	}

	foreach ($parts as $index => $part) {
		if ($index % 2 === 1 || $part === '') {
			continue;
		}
		$decoded = html_entity_decode($part, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$matches = preg_split($pattern, $decoded, -1, PREG_SPLIT_DELIM_CAPTURE);
		if ($matches === false || count($matches) === 1) {
			continue;
		}
		foreach ($matches as $key => $match) {
			$escaped = htmlspecialchars($match, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
			$matches[$key] = $key % 2 === 1 ? '<mark class="highlight">' . $escaped . '</mark>' : $escaped;
		}
		$parts[$index] = implode('', $matches);
	}
	return implode('', $parts);
}
