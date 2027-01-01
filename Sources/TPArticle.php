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
use TinyPortal\Block as TPBlock;
use TinyPortal\Mentions as TPMentions;
use TinyPortal\Publication as TPPublication;
use TinyPortal\Util as TPUtil;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

// TinyPortal module entrance
function TPArticle()
{
	global $settings, $context, $txt;

	if (loadLanguage('TParticle') == false) {
		loadLanguage('TParticle', 'english');
	}

	if (loadLanguage('TPortalAdmin') == false) {
		loadLanguage('TPortalAdmin', 'english');
	}

	// a switch to make it clear what is "forum" and not
	$context['TPortal']['not_forum'] = true;

	// call the editor setup
	require_once SOURCEDIR . '/TPcommon.php';

	// clear the linktree first
	TPstrip_linktree();
}

function TPArticleActions(&$subActions)
{
	$subActions = array_merge(
		[
			'showcomments' => ['TPArticle.php', 'articleShowComments', []],
			'comment' => ['TPArticle.php', 'articleInsertComment', []],
			'killcomment' => ['TPArticle.php', 'articleDeleteComment', []],
			'editcomment' => ['TPArticle.php', 'articleEditComment', []],
			'rate_article' => ['TPArticle.php', 'articleRate', []],
			'editarticle' => ['TPArticle.php', 'articleEdit', []],
			'tpattach' => ['TPArticle.php', 'articleAttachment', []],
			'myarticles' => ['TPArticle.php', 'articleShow', []],
			'submitarticle' => ['TPArticle.php', 'articleNew', []],
			'addarticle_html' => ['TPArticle.php', 'articleNew', []],
			'addarticle_bbc' => ['TPArticle.php', 'articleNew', []],
			'publish' => ['TPArticle.php', 'articlePublish', []],
			'savearticle' => ['TPArticle.php', 'articleEdit', []],
			'uploadimage' => ['TPArticle.php', 'articleUploadImage', []],
			'uploadarticleicon' => ['TPArticle.php', 'articleUploadIcon', []],
			'submitsuccess' => ['TPArticle.php', 'articleSubmitSuccess', []],
		],
		$subActions
	);
}

function articleInsertComment()
{
	global $user_info, $context, $txt;

	// check the session
	checkSession('post');

	if (empty($context['user']['id']) || !allowedTo('tp_artcomment')) {
		fatal_error($txt['tp-nocomments'], false);
	}

	$commenter = $context['user']['id'];
	$article = TPUtil::filter('tp_article_id', 'post', 'int');
	$tpArticle = TPArticle::getInstance();
	$target = $article > 0 ? ($tpArticle->getArticle([$article])[0] ?? null) : null;
	if ($target === null || !TPArticle::canViewListedArticle($target)
		|| !in_array('commentallow', explode(',', (string) $target['options']), true)) {
		fatal_error($txt['tp-nocomments'], false);
	}

	$title = tp_article_comment_title('tp_article_comment_title');
	$comment = tp_article_comment_body('tp_article_bodytext');
	if (empty($context['TPortal']['allow_links_article_comments']) && TPUtil::hasLinks($comment)) {
		redirectexit('page=' . TPArticle::articleParameter($target) . '#tp-comment');
	}

	$comment_id = $tpArticle->insertArticleComment($commenter, $article, $comment, $title);
	if ($comment_id > 0) {
		$mention_data['id'] = $article;
		$mention_data['content'] = $comment;
		$mention_data['type'] = 'tp_comment';
		$mention_data['member_id'] = $user_info['id'];
		$mention_data['username'] = $user_info['username'];
		$mention_data['action'] = 'mention';
		$mention_data['event_title'] = 'Article Mention';
		$mention_data['text'] = 'Article';

		$tpMention = TPMentions::getInstance();
		$tpMention->addMention($mention_data);
	}

	// go back to the article
	redirectexit('page=' . TPArticle::articleParameter($target) . '#tp-comment');
}

function tp_article_comment_title(string $field): string
{
	$title = TPUtil::filter($field, 'post', 'string');

	return is_string($title) ? trim($title) : '';
}

function tp_article_comment_body(string $field): string
{
	$comment = $_POST[$field] ?? '';
	if (!is_string($comment) || trim($comment) === '') {
		fatal_lang_error('error_no_message', false);
	}

	if (TP_SMF21) {
		require_once SOURCEDIR . '/Subs-Post.php';
	}
	$comment = TPUtil::htmlspecialchars($comment, ENT_QUOTES);
	preparsecode($comment);

	// The column holds 65535 bytes. Refuse longer comments instead of cutting through an entity or character.
	if (strlen($comment) > 65535) {
		fatal_lang_error('error_long_message', false, [65535]);
	}

	return $comment;
}

function articleShowComments()
{
	global $smcFunc, $scripturl, $user_info, $txt, $context;

	if (loadLanguage('TParticle') == false) {
		loadLanguage('TParticle', 'english');
	}

	require_once SOURCEDIR . '/TPSubs.php';

	$tpstart = max(0, (int) ($context['TPortal']['mystart'] ?? 0));
	$mylast = (int) ($user_info['last_login'] ?? 0);
	$comments_per_page = 15;
	$showall = isset($_GET['showall']);
	$filter = '
        WHERE var.item_type = {string:type}
        AND art.category > 0
        AND art.category IN ({array_int:categories})
        AND art.approved = 1
        AND art.off = 0' . TPArticle::publicationFilter('art', time());
	$params = [
		'type' => 'article_comment',
		'categories' => tp_searchable_article_categories(),
	];
	if (!$showall || $mylast === 0) {
		$filter .= ' AND var.datetime > {int:last}';
		$params['last'] = $mylast;
	}

	$request = $smcFunc['db_query'](
		'',
		'
        SELECT COUNT(var.id)
        FROM {db_prefix}tp_comments AS var
        INNER JOIN {db_prefix}tp_articles AS art ON (art.id = var.item_id)
        ' . $filter,
		$params
	);
	$check = $smcFunc['db_fetch_row']($request);
	$smcFunc['db_free_result']($request);

	$request = $smcFunc['db_query'](
		'',
		'
        SELECT art.subject AS pagename, art.shortname, memb.real_name AS author, art.author_id, var.subject, var.comment, var.member_id,
        var.item_id, var.datetime, mem.real_name AS real_name, var.modified_time, editor.real_name AS editor_name,
        ' . ($user_info['is_guest'] ? '1' : '(COALESCE(log.item, 0) >= var.datetime)') . ' AS is_read
        FROM {db_prefix}tp_comments AS var
        INNER JOIN {db_prefix}tp_articles AS art ON (art.id = var.item_id)
        LEFT JOIN {db_prefix}members AS memb ON (art.author_id = memb.id_member)
        LEFT JOIN {db_prefix}members AS mem ON (var.member_id = mem.id_member)
        LEFT JOIN {db_prefix}members AS editor ON (editor.id_member = var.modified_by)
        LEFT JOIN {db_prefix}tp_data AS log ON (log.value = art.id AND log.type = 1 AND log.id_member = {int:viewer})
        ' . $filter . '
        ORDER BY var.datetime DESC LIMIT {int:limit} OFFSET {int:start}',
		$params + ['viewer' => (int) $context['user']['id'], 'limit' => $comments_per_page, 'start' => $tpstart]
	);

	$context['TPortal']['artcomments']['new'] = [];

	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$context['TPortal']['artcomments']['new'][] = [
				'page' => $row['item_id'],
				'shortname' => $row['shortname'],
				'pagename' => $row['pagename'],
				'pagename_html' => TPArticle::escapeDisplayTitle((string) $row['pagename']),
				'subject' => $row['subject'],
				'title' => $row['subject'],
				'comment' => $row['comment'],
				'membername' => $row['real_name'],
				'time' => timeformat($row['datetime']),
				'last_edit' => TPArticle::commentEditText($row),
				'author' => $row['author'],
				'author_id' => $row['author_id'],
				'member_id' => $row['member_id'],
				'is_read' => $row['is_read'],
				'replies' => $check[0],
			];
		}
		$smcFunc['db_free_result']($request);
	}

	// construct the pages
	$context['TPortal']['pageindex'] = TPageIndex($scripturl . '?action=tportal;sa=showcomments', $tpstart, $check[0], $comments_per_page);
	$context['TPortal']['unreadcomments'] = true;
	$context['TPortal']['showall'] = $showall;
	TPadd_linktree($scripturl . '?action=tportal;sa=showcomments', $txt['tp-showcomments']);
	($showall ? (TPadd_linktree($scripturl . '?action=tportal;sa=showcomments;showall', $txt['tp-showall'])) : '');
	($showall ? ($context['TPortal']['pageindex'] = TPageIndex($scripturl . '?action=tportal;sa=showcomments;showall', $tpstart, $check[0], $comments_per_page)) : '');
	loadTemplate('TParticle');
	$context['sub_template'] = 'showcomments';
}

function articleDeleteComment()
{
	global $context, $txt;

	checkSession('get');

	$member = (int) $context['user']['id'];
	$moderator = allowedTo('tp_articles');
	$id = TPUtil::filter('comment', 'get', 'int');
	if ($member < 1 || $id < 1 || (!$moderator && !allowedTo('tp_artcomment'))) {
		fatal_error($txt['tp-noadmincomments'], false);
	}

	$tpArticle = TPArticle::getInstance();
	$comment = $tpArticle->getArticleComment($id);
	if (!$comment || (!$moderator && (int) $comment['member_id'] !== $member)) {
		fatal_error($txt['tp-noadmincomments'], false);
	}

	$tpArticle->deleteArticleComment($comment['id']);
	redirectexit('page=' . TPArticle::urlParameter((int) $comment['item_id'], $comment['shortname'] ?? null));
}

function articleEditComment()
{
	global $context, $txt;

	if (loadLanguage('TParticle') == false) {
		loadLanguage('TParticle', 'english');
	}

	$saving = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
	if ($saving) {
		checkSession('post');
	}

	$member = (int) $context['user']['id'];
	$moderator = allowedTo('tp_articles');
	$id = (int) ($saving ? TPUtil::filter('tp_editcomment_id', 'post', 'int') : TPUtil::filter('comment', 'get', 'int'));
	if ($member < 1 || $id < 1 || (!$moderator && !allowedTo('tp_artcomment'))) {
		fatal_error($txt['tp-noadmincomments'], false);
	}

	// Members can edit their own comments, article managers can edit all of them.
	$tpArticle = TPArticle::getInstance();
	$comment = $tpArticle->getArticleComment($id);
	if (!$comment || (!$moderator && (int) $comment['member_id'] !== $member)) {
		fatal_error($txt['tp-article-comment-edit-not-allowed'], false);
	}

	// The article must still be visible and open for comments.
	$article = (int) $comment['item_id'];
	$articleParameter = TPArticle::urlParameter($article, $comment['shortname'] ?? null);
	if (!$moderator) {
		$target = $tpArticle->getArticle([$article])[0] ?? null;
		if ($target === null || !TPArticle::canViewListedArticle($target)
			|| !in_array('commentallow', explode(',', (string) $target['options']), true)) {
			fatal_error($txt['tp-article-comment-edit-not-allowed'], false);
		}
	}

	if ($saving) {
		$title = tp_article_comment_title('tp_editcomment_title');
		$body = tp_article_comment_body('tp_editcomment_body');
		if (empty($context['TPortal']['allow_links_article_comments']) && TPUtil::hasLinks($body)) {
			fatal_error($txt['tp-nolinkcomments'], false);
		}

		// Compare the prepared values, including case, before replacing the last editor.
		if ($title !== (string) $comment['subject'] || $body !== (string) $comment['comment']) {
			$tpArticle->updateArticleComment($id, $body, $title);
		}
		redirectexit('page=' . $articleParameter . '#comment' . $id);
	}

	if (TP_SMF21) {
		require_once SOURCEDIR . '/Subs-Post.php';
	}
	$context['TPortal']['comment_edit'] = [
		'id' => $id,
		'article_id' => $article,
		'article_parameter' => $articleParameter,
		'title' => $comment['subject'],
		'body' => un_preparsecode($comment['comment']),
	];
	$context['page_title'] = $txt['tp-editcomment'];
	loadTemplate('TParticle');
	$context['sub_template'] = 'editcomment';
}

function articleRate()
{
	global $context, $txt;

	if (!isset($_POST['tp_article_rating_submit']) || ($_POST['tp_article_type'] ?? '') !== 'article_rating') {
		redirectexit();
	}

	checkSession('post');
	require_once SOURCEDIR . '/TPSubs.php';
	if (loadLanguage('TParticle') == false) {
		loadLanguage('TParticle', 'english');
	}

	$article = (int) TPUtil::filter('tp_article_id', 'post', 'int');
	$rating = tp_submitted_rating($_POST['tp_article_rating'] ?? null);
	$target = $article > 0 ? (TPArticle::getInstance()->getArticle([$article])[0] ?? null) : null;
	$options = $target === null ? [] : explode(',', (string) $target['options']);

	// Only members can rate, and only articles that they can read and that allow ratings.
	if ($context['user']['is_guest'] || $rating === null || $target === null || !TPArticle::canViewListedArticle($target)
		|| !in_array('rating', $options, true) || !in_array('ratingallow', $options, true)) {
		fatal_error($txt['tp-article-rating-not-allowed'], false);
	}

	tp_add_rating('tp_articles', $article, (int) $context['user']['id'], $rating);
	redirectexit('page=' . TPArticle::articleParameter($target));
}

function articleAttachment()
{
	tpattach();
}

function articleEdit()
{
	global $context, $smcFunc;

	checkSession('post');
	isAllowedTo(['admin_forum', 'tp_articles', 'tp_editownarticle', 'tp_submitbbc', 'tp_submithtml']);

	$canManagePhp = allowedTo('admin_forum');
	$canManageArticles = $canManagePhp || allowedTo('tp_articles');
	$uploadIcon = isset($_FILES['tp_article_illupload']['error']) && $_FILES['tp_article_illupload']['error'] !== UPLOAD_ERR_NO_FILE;
	$selectIcon = array_key_exists('tp_article_illustration', $_POST);
	if (($uploadIcon || $selectIcon) && !$canManageArticles) {
		fatal_lang_error('no_access', false);
	}
	$yearlySchedulingAvailable = TPArticle::yearlySchedulingAvailable();
	$recurringSchedulingAvailable = TPArticle::recurringSchedulingAvailable();
	$articleId = $_POST['article'] ?? $_GET['article'] ?? '';
	$where = 0;
	$storedType = null;
	$existing = [];

	if ($articleId !== '') {
		if ((!is_string($articleId) && !is_int($articleId)) || !ctype_digit((string) $articleId) || (int) $articleId < 1) {
			fatal_lang_error('no_access', false);
		}

		$where = (int) $articleId;
		$request = $smcFunc['db_query'](
			'',
			'SELECT author_id, type, locked, date, pub_start, pub_end, illustration, shortname'
			. ($yearlySchedulingAvailable ? ', pub_yearly_start, pub_yearly_end' : '')
			. ($recurringSchedulingAvailable ? ', pub_recurrence' : '') . '
			FROM {db_prefix}tp_articles WHERE id = {int:article_id} LIMIT 1',
			['article_id' => $where]
		);
		$existing = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (!$existing) {
			fatal_lang_error('no_access', false);
		}

		$storedType = strtolower(trim((string) $existing['type'])) ?: 'html';
		if ($storedType === 'import' && !$canManagePhp) {
			fatal_lang_error('no_access', false);
		}
		if (!$canManageArticles
			&& (!allowedTo('tp_editownarticle') || (int) $existing['author_id'] !== (int) $context['user']['id'] || !empty($existing['locked']))) {
			fatal_lang_error('no_access', false);
		}
	}

	$codeReadOnly = $storedType === 'php' && !$canManagePhp;
	$articleType = $codeReadOnly ? $storedType : ($_POST['tp_article_type'] ?? $storedType ?? (allowedTo('tp_submithtml') ? 'html' : 'bbc'));
	if (!in_array($articleType, ['html', 'bbc', 'php', 'import'], true)) {
		loadLanguage('TParticle');
		fatal_lang_error('tp_article_type_invalid', false);
	}
	if (in_array($articleType, ['php', 'import'], true) && !$canManagePhp && !$codeReadOnly) {
		fatal_lang_error('no_access', false);
	}
	if (!$canManageArticles && ($where === 0 || $articleType !== $storedType)) {
		isAllowedTo($articleType === 'bbc' ? 'tp_submitbbc' : 'tp_submithtml');
	}

	$options = [];
	$article_data = $codeReadOnly ? [] : ['type' => $articleType, 'fileimport' => ''];

	// Article shortnames are stored HTML-encoded. Compare the original form value
	// before normalising spaces so an unrelated edit never rewrites a legacy URL.
	if (array_key_exists('tp_article_shortname', $_POST)) {
		$shortname = $_POST['tp_article_shortname'];
		if ($where === 0 || $shortname !== htmlspecialchars_decode((string) $existing['shortname'], ENT_QUOTES)) {
			if (!TPArticle::validShortname($shortname)) {
				if (loadLanguage('TPortalAdmin') == false) {
					loadLanguage('TPortalAdmin', 'english');
				}
				fatal_lang_error('tp-shortname-invalid', false);
			}
			$article_data['shortname'] = htmlspecialchars(str_replace(' ', '-', $shortname), ENT_QUOTES);
		}
	}

	if ($where === 0) {
		$article_data['date'] = time();
	}

	if ($canManageArticles) {
		if (array_key_exists('tp_article_created_at', $_POST)) {
			try {
				$article_data['date'] = TPUtil::parsePublicationDate($_POST['tp_article_created_at'], isset($existing['date']) ? (int) $existing['date'] : null, false);
			}
			catch (InvalidArgumentException $e) {
				loadLanguage('TParticle');
				fatal_lang_error('tp_article_datetime_invalid', false);
			}
		}

		$scheduleInput = $_POST;
		if (!array_key_exists('tp_article_pub_mode', $scheduleInput)
			&& empty($existing['pub_yearly_start']) && empty($existing['pub_yearly_end']) && empty($existing['pub_recurrence'])) {
			foreach (['pub_start' => 'publish_from', 'pub_end' => 'publish_until'] as $field => $legacyField) {
				if (array_key_exists('tp_article_' . $legacyField, $_POST)) {
					$scheduleInput['tp_article_pub_mode'] = 'once';
					$scheduleInput['tp_article_' . $field] = $_POST['tp_article_' . $legacyField];
				}
			}
		}

		if (TPArticle::schedulingEnabled() && array_key_exists('tp_article_pub_mode', $scheduleInput)) {
			try {
				if (!$recurringSchedulingAvailable && $scheduleInput['tp_article_pub_mode'] === 'recurring') {
					throw new InvalidArgumentException('tp-publication-repeat-upgrade');
				}
				$publication = TPPublication::parsePublicationSchedule($scheduleInput, TPArticle::publicationSchedule($existing), 'tp_article_');
			}
			catch (InvalidArgumentException $e) {
				if (loadLanguage('TPortalAdmin') == false) {
					loadLanguage('TPortalAdmin', 'english');
				}
				fatal_lang_error($e->getMessage(), false);
			}

			$article_data += [
				'pub_start' => $publication['pub_start'] ?? 0,
				'pub_end' => $publication['pub_end'] ?? 0,
			];
			if ($yearlySchedulingAvailable) {
				$article_data['pub_yearly_start'] = TPPublication::annualDateKey($publication['pub_yearly_start']);
				$article_data['pub_yearly_end'] = TPPublication::annualDateKey($publication['pub_yearly_end']);
			}
			if ($recurringSchedulingAvailable) {
				$article_data['pub_recurrence'] = $publication['pub_recurrence'] ? json_encode($publication['pub_recurrence'], JSON_THROW_ON_ERROR) : '';
			}
		}
	}

	if ($articleType === 'import') {
		require_once SOURCEDIR . '/TPSubs.php';

		$importName = $_POST['tp_article_fileimport'] ?? '';
		if (tp_external_article_path($importName) === null) {
			loadLanguage('TParticle');
			fatal_lang_error('tp_article_import_invalid', false);
		}
		$article_data['fileimport'] = basename($importName);
	}
	if (!$codeReadOnly && allowedTo('tp_alwaysapproved')) {
		$article_data['approved'] = 1;
	} // No approval needed
	elseif (!$codeReadOnly) {
		$article_data['approved'] = 0;
	} // Preset to false

	if ($selectIcon && !$uploadIcon) {
		$name = $_POST['tp_article_illustration'];
		if (!TPArticle::validIconSelection($name, (string) ($existing['illustration'] ?? ''))) {
			fatal_lang_error('tp-article-icon-invalid', false);
		}
		$article_data['illustration'] = $name;
	}

	foreach ($_POST as $what => $value) {
		if (substr($what, 0, 11) == 'tp_article_') {
			$setting = substr($what, 11);
			if ($codeReadOnly && !$canManageArticles && !in_array($setting, ['title', 'subject', 'shortname'], true)) {
				continue;
			}
			if (substr($setting, 0, 8) == 'options_') {
					$options[] = substr($setting, 8);
			}
			else {
				switch ($setting) {
					case 'type':
					case 'fileimport':
					case 'body_mode':
					case 'intro_mode':
					case 'illupload':
					case 'intro_pure':
					case 'body_pure':
					case 'body_choice':
						// We ignore all these
						break;
					case 'title':
						$article_data['subject'] = $value;
						break;
					case 'authorid':
						if ($canManageArticles) {
							$authorId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
							$currentAuthorId = (int) ($existing['author_id'] ?? $context['user']['id']);
							if ($authorId === false || ($authorId !== $currentAuthorId && !tp_article_author_exists($authorId))) {
								loadLanguage('TPortalAdmin');
								fatal_lang_error('tp-article-author-invalid', false);
							}
							$article_data['author_id'] = $authorId;
						}
						break;
					case 'idtheme':
						$article_data['id_theme'] = $value;
						break;
					case 'category':
						// "None" is a valid choice, but there is no category row for it.
						if ($value === '0') {
							$article_data['category'] = 0;
							break;
						}

						// for the event, get the allowed
						$request = $smcFunc['db_query'](
							'',
							'
							SELECT value3 FROM {db_prefix}tp_variables
							WHERE id = {int:varid} AND type = {string:type} LIMIT 1',
							['varid' => is_numeric($value) ? (int) $value : 0, 'type' => 'category']
						);
						if ($smcFunc['db_num_rows']($request) > 0) {
							$row = $smcFunc['db_fetch_assoc']($request);
							$allowed = $row['value3'];
							// Authors can only use categories that they can see.
							if ($canManageArticles || get_perm((string) $allowed)) {
								$article_data['category'] = (int) $value;
							}
						}
						$smcFunc['db_free_result']($request);
						break;
					case 'shortname':
						// Already validated before processing the other fields.
						break;
					case 'intro':
					case 'body':
						if ($codeReadOnly) {
							break;
						}
						// If we came from WYSIWYG then turn it back into BBC regardless.
						if (!empty($_REQUEST['tp_article_body_mode']) && isset($_REQUEST['tp_article_body'])) {
							require_once SOURCEDIR . '/Subs-Editor.php';
							$_REQUEST['tp_article_body'] = html_to_bbc($_REQUEST['tp_article_body']);
							// We need to unhtml it now as it gets done shortly.
							$_REQUEST['tp_article_body'] = un_htmlspecialchars($_REQUEST['tp_article_body']);
							// We need this for everything else.
							if ($setting == 'body') {
								$value = $_POST['tp_article_body'] = $_REQUEST['tp_article_body'];
							}
							elseif ($setting == 'intro') {
								$value = $_POST['tp_article_intro'] = $_REQUEST['tp_article_intro'];
							}
						}
						// in case of HTML article we need to check it
						if (isset($_POST['tp_article_body_pure']) && isset($_POST['tp_article_body_choice'])) {
							if ($_POST['tp_article_body_choice'] == 0) {
								if ($setting == 'body') {
									$value = $_POST['tp_article_body_pure'];
								}
								elseif ($setting == 'intro') {
									$value = $_POST['tp_article_intro'];
								}
							}
							// save the choice too
							$request = $smcFunc['db_query'](
								'',
								'
								SELECT id FROM {db_prefix}tp_variables
								WHERE subtype2 = {int:sub2}
								AND type = {string:type} LIMIT 1',
								['sub2' => $where, 'type' => 'editorchoice']
							);
							if ($smcFunc['db_num_rows']($request) > 0) {
								$row = $smcFunc['db_fetch_assoc']($request);
								$smcFunc['db_free_result']($request);
								$smcFunc['db_query'](
									'',
									'
									UPDATE {db_prefix}tp_variables
									SET value1 = {string:val1}
									WHERE subtype2 = {int:sub2}
									AND type = {string:type}',
									['val1' => $_POST['tp_article_body_choice'], 'sub2' => $where, 'type' => 'editorchoice']
								);
							}
							else {
								$smcFunc['db_insert'](
									'INSERT',
									'{db_prefix}tp_variables',
									['value1' => 'string', 'type' => 'string', 'subtype2' => 'int'],
									[$_POST['tp_article_body_choice'], 'editorchoice', $where],
									['id']
								);
							}
						}
						if ($articleType === 'bbc' && ($setting === 'body' || $setting === 'intro')) {
							$value = TPUtil::prepareBBCForStorage($value);
						}
						$article_data[$setting] = $value;
						break;
					case 'headers':
						if ($codeReadOnly) {
							break;
						}
						// Fall through to the other article management settings.
					case 'approved':
					case 'off':
					case 'frontpage':
					case 'sticky':
					case 'locked':
					case 'featured':
						if ($canManageArticles) {
							$article_data[$setting] = $value;
						}
						break;
					case 'subject':
					case 'frame':
					case 'parse':
					case 'comments':
					case 'topic':
						$article_data[$setting] = $value;
						break;
				}
			}
		}
	}
	// Save boolean content fields only when the article content form is available.
	if ($articleType !== 'import' && isset($_POST['tp_article_type'])) {
		$article_data['useintro'] = TPUtil::checkboxChecked('tp_article_useintro') ? 1 : 0;
	}

	if ($where === 0 && $canManageArticles) {
		// Add boolean fields from the new article form here.
		foreach (['frontpage', 'sticky', 'locked'] as $setting) {
			$article_data[$setting] = TPUtil::checkboxChecked('tp_article_' . $setting) ? 1 : 0;
		}
	}
	if ($where === 0 && !isset($article_data['author_id'])) {
		$article_data['author_id'] = (int) $context['user']['id'];
	}
	if (!$codeReadOnly || $canManageArticles) {
		$article_data['options'] = implode(',', $options);
	}
	if ($uploadIcon) {
		$name = tp_upload_article_illustration('tp_article_illupload');
		if ($name !== false) {
			$article_data['illustration'] = $name;
		}
	}

	$tpArticle = TPArticle::getInstance();
	if (empty($where)) {
		// We are inserting
		$where = $tpArticle->insertArticle($article_data);
	}
	else {
		// We are updating
		if ($article_data !== []) {
			$conditions = !$canManagePhp ? ['type' => $existing['type']] : [];
			if (!$canManageArticles) {
				$conditions['author_id'] = (int) $context['user']['id'];
				$conditions['locked'] = 0;
			}
			$tpArticle->updateArticle($where, $article_data, $conditions);
		}
	}
	// Update the approved status
	if (($article_data['approved'] ?? 0) == 1) {
		$smcFunc['db_query'](
			'',
			'
			DELETE FROM {db_prefix}tp_variables
			WHERE type = {string:type}
			AND value5 = {int:val5}',
			['type' => 'art_not_approved', 'val5' => $where]
		);
	}
	elseif ($where > 0 && array_key_exists('approved', $article_data) && !in_array((int) $where, tp_unapproved_article_ids([(int) $where]), true)) {
		$smcFunc['db_insert'](
			'insert',
			'{db_prefix}tp_variables',
			[
				'type' => 'string',
				'value5' => 'int'
			],
			[
				'art_not_approved',
				$where
			],
			[
				'id'
			]
		);
	}
	unset($tpArticle);
	// check if uploaded picture
	if (!$codeReadOnly && isset($_FILES['qup_tp_article_body']) && file_exists($_FILES['qup_tp_article_body']['tmp_name'])) {
		$name = TPuploadpicture('qup_tp_article_body', $context['TPortal']['image_max_size'], $context['TPortal']['image_upload_path'], true, true);
		tp_createthumb($context['TPortal']['image_upload_path'] . '/' . $name, 50, 50, $context['TPortal']['image_upload_path'] . '/thumbs/thumb_' . $name);
	}
	// if this was a new article
	if ($canManageArticles && ($article_data['approved'] ?? 0) == 1 && ($article_data['off'] ?? 1) == 0 && isset($_POST['tp_article_approved'], $_POST['tp_article_authorid'])) {
		tp_recordevent($article_data['date'] ?? (int) $existing['date'], $_POST['tp_article_authorid'], 'tp-createdarticle', 'page=' . $where, 'Creation of new article.', (isset($allowed) ? $allowed : 0), $where);
	}

	if (array_key_exists('tpadmin_form', $_POST)) {
		$openSections = $_POST['tp_article_open_sections'] ?? null;
		if ($where > 0 && is_string($openSections)) {
			$_SESSION['tp_article_open_sections'][(int) $where] = array_intersect(
				['management', 'publication', 'appearance', 'viewing'],
				explode(',', $openSections)
			);
		}
		return $_POST['tpadmin_form'] . ';article=' . $where;
	}
	else {
		redirectexit('action=tportal;sa=submitsuccess');
	}
}

function tp_unapproved_article_ids(array $articles): array
{
	global $smcFunc;

	if ($articles === []) {
		return [];
	}

	$request = $smcFunc['db_query']('', '
		SELECT value5 FROM {db_prefix}tp_variables
		WHERE type = {string:type} AND value5 IN ({array_int:articles})',
		['type' => 'art_not_approved', 'articles' => $articles]
	);
	$ids = [];
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$ids[] = (int) $row['value5'];
	}
	$smcFunc['db_free_result']($request);

	return $ids;
}

function tp_prepare_article_publications()
{
	global $context, $scripturl, $smcFunc, $txt;

	TPadd_linktree($scripturl . '?action=tpadmin;sa=articles', $txt['tp-articles']);
	TPadd_linktree($scripturl . '?action=tpadmin;sa=articlepublications', $txt['tp-block-publications']);
	loadTemplate('TPPublication');

	$categories = $context['TPortal']['catnames'];
	asort($categories, SORT_NATURAL | SORT_FLAG_CASE);
	$categories[0] = $txt['tp-uncategorised'];

	$requested = $_GET['category'] ?? '';
	$selected = is_string($requested) && ctype_digit($requested) && isset($categories[(int) $requested])
		? (int) $requested : null;

	$groups = [];
	$enabled = TPArticle::schedulingEnabled();
	$canEditImports = allowedTo('admin_forum');
	$now = time();
	$request = $smcFunc['db_query']('', '
		SELECT art.id, art.subject, art.category, art.type, art.locked, art.off, art.approved, art.pub_start, art.pub_end'
		. (TPArticle::yearlySchedulingAvailable() ? ', art.pub_yearly_start, art.pub_yearly_end' : '')
		. (TPArticle::recurringSchedulingAvailable() ? ', art.pub_recurrence' : '') . '
		FROM {db_prefix}tp_articles AS art
		LEFT JOIN {db_prefix}tp_variables AS cat ON (cat.id = art.category AND cat.type = {string:type})'
		. ($selected === null ? '' : ($selected === 0 ? ' WHERE cat.id IS NULL' : ' WHERE art.category = {int:category}')) . '
		ORDER BY art.subject, art.id',
		['type' => 'category', 'category' => $selected ?? 0]
	);
	while ($row = $smcFunc['db_fetch_assoc']($request)) {
		$category = isset($categories[(int) $row['category']]) ? (int) $row['category'] : 0;
		$schedule = TPArticle::publicationSchedule($row);
		$mode = 'always';
		if (!empty($schedule['pub_recurrence'])) {
			$mode = 'recurring';
		}
		elseif (!empty($schedule['pub_yearly_start']) || !empty($schedule['pub_yearly_end'])) {
			$mode = 'yearly';
		}
		elseif (!empty($schedule['pub_start']) || !empty($schedule['pub_end'])) {
			$mode = 'once';
		}

		$status = 'tp-on';
		if (empty($row['approved'])) {
			$status = 'tp-article-publications-unapproved';
		}
		elseif (!empty($row['off'])) {
			$status = 'tp-off';
		}
		elseif ($mode !== 'always') {
			if (!$enabled) {
				$status = 'tp-block-publications-ignored';
			}
			else {
				$status = TPPublication::isPublished($schedule, $now)
					? 'tp-block-publications-within' : 'tp-block-publications-outside';
			}
		}
		$groups[$category][] = [
			'id' => (int) $row['id'],
			'title' => $row['subject'],
			'schedule' => $schedule,
			'mode' => $mode,
			'status' => $status,
			'editable' => empty($row['locked']) && ($canEditImports || strtolower(trim((string) $row['type'])) !== 'import'),
		];
	}
	$smcFunc['db_free_result']($request);

	$context['TPortal']['article_publications'] = [
		'categories' => $categories,
		'selected' => $selected,
		'groups' => array_replace(array_intersect_key($categories, $groups), $groups),
		'enabled' => $enabled,
	];
}

function articleShow()
{
	global $context, $smcFunc, $scripturl, $txt;

	// show own articles?
	// not for guests
	if ($context['user']['is_guest']) {
		fatal_error($txt['tp-noarticlesfound'], false);
	}

	$articles_per_page = 20;

	// get all articles
	$request = $smcFunc['db_query'](
		'',
		'
        SELECT COUNT(*) FROM {db_prefix}tp_articles
        WHERE author_id = {int:author}',
		['author' => $context['user']['id']]
	);
	$row = $smcFunc['db_fetch_row']($request);
	$allmy = $row[0];

	$mystart = (!empty($_GET['p']) && is_numeric($_GET['p'])) ? $_GET['p'] : 0;
	// sorting?
	$sort = $context['TPortal']['tpsort'] = (!empty($_GET['tpsort']) && in_array($_GET['tpsort'], ['date', 'id', 'subject'])) ? $_GET['tpsort'] : 'date';
	$sortAscending = $context['TPortal']['sort_ascending'] = TPUtil::listSortAscending($sort === 'subject', $_GET['sort_dir'] ?? null);
	$context['TPortal']['pageindex'] = TPageIndex($scripturl . '?action=tportal;sa=myarticles;tpsort=' . $sort . ';sort_dir=' . ($sortAscending ? 'asc' : 'desc'), $mystart, $allmy, $articles_per_page);

	$context['TPortal']['subaction'] = 'myarticles';
	$context['TPortal']['myarticles'] = [];
	$request2 = $smcFunc['db_query'](
		'',
		'
        SELECT id, shortname, subject, date, locked, approved, off FROM {db_prefix}tp_articles
        WHERE author_id = {int:author}
        ORDER BY {raw:sort} {raw:sorter} LIMIT {int:limit} OFFSET {int:start}',
		['author' => $context['user']['id'],
			'sort' => $sort,
			'sorter' => $sortAscending ? 'ASC' : 'DESC',
			'start' => $mystart,
			'limit' => $articles_per_page
		]
	);

	if ($smcFunc['db_num_rows']($request2) > 0) {
		$context['TPortal']['myarticles'] = [];
		while ($row = $smcFunc['db_fetch_assoc']($request2)) {
			$context['TPortal']['myarticles'][] = TPArticle::withDisplayTitle($row);
		}
		$smcFunc['db_free_result']($request2);
	}

	if (loadLanguage('TPortalAdmin') == false) {
		loadLanguage('TPortalAdmin', 'english');
	}

	loadTemplate('TParticle');
	$context['sub_template'] = 'showarticle';
}

function tp_upload_article_illustration(string $field)
{
	global $context;

	$directory = TPArticle::iconDirectory();
	if (is_link($directory)) {
		fatal_lang_error('tp-article-icon-upload-failed', false);
	}
	// Unique names avoid reusing the original name of a legacy thumbnail-only upload.
	$name = TPuploadpicture($field, $context['TPortal']['icon_max_size'], $directory, true, false);
	if ($name === false) {
		return false;
	}

	$original = $directory . '/' . $name;
	$thumbnail = $directory . '/s_' . $name;
	$reservation = @fopen($thumbnail, 'xb');
	if ($reservation !== false) {
		fclose($reservation);
		tp_createthumb($original, $context['TPortal']['icon_width'], $context['TPortal']['icon_height'], $thumbnail);
		if (@getimagesize($thumbnail) !== false) {
			return 's_' . $name;
		}
		@unlink($thumbnail);
	}

	@unlink($original);
	if (loadLanguage('TPortalAdmin') == false) {
		loadLanguage('TPortalAdmin', 'english');
	}
	fatal_lang_error('tp-article-icon-upload-failed', false);
	return false;
}

function tp_article_author_exists($authorId)
{
	global $smcFunc;

	$request = $smcFunc['db_query']('', '
		SELECT id_member
		FROM {db_prefix}members
		WHERE id_member = {int:author_id}',
		['author_id' => $authorId]
	);
	$exists = $smcFunc['db_num_rows']($request) > 0;
	$smcFunc['db_free_result']($request);

	return $exists;
}

function tp_prepare_switchable_article_editors($bbcBody = '')
{
	global $context;

	$context['TPortal']['switchable_article_editors'] = true;
	$context['TPortal']['editor_id'] = 'tp_article_body';
	TP_prebbcbox($context['TPortal']['editor_id'], $bbcBody);
	if (!empty($context['TPortal']['show_wysiwyg'])) {
		TPwysiwyg_setup(true);
	}
}

function tp_prepare_new_article(string $articleType, int $categoryId = 0): void
{
	global $context;

	$context['TPortal']['editarticle'] = [
		'id' => '',
		'date' => time(),
		'body' => '',
		'intro' => '',
		'useintro' => 0,
		'category' => $categoryId,
		'frontpage' => 1,
		'author_id' => $context['user']['id'],
		'subject' => '',
		'author' => $context['user']['name'],
		'frame' => 'theme',
		'approved' => 0,
		'off' => 1,
		'options' => 'date,title,author,linktree,top,cblock,rblock,lblock,bblock,tblock,lbblock,category,catlist,comments,commentallow,commentupshrink,views,rating,ratingallow,avatar,inherit,social,nofrontsetting',
		'parse' => 0,
		'comments' => 0,
		'comments_var' => '',
		'views' => 0,
		'rating' => 0,
		'voters' => '',
		'id_theme' => 0,
		'shortname' => '',
		'sticky' => 0,
		'fileimport' => '',
		'topic' => 0,
		'locked' => 0,
		'illustration' => '',
		'headers' => '',
		'type' => $articleType,
		'featured' => 0,
		'real_name' => $context['user']['name'],
		'articletype' => $articleType,
		'pub_start' => 0,
		'pub_end' => 0,
	];
}

function tp_collect_article_categories(): void
{
	global $context, $smcFunc;

	// fetch all categories and subcategories
	$request = $smcFunc['db_query'](
		'',
		'
		SELECT	id, value1 as name, value2 as parent
		FROM {db_prefix}tp_variables
		WHERE type = {string:type}',
		['type' => 'category']
	);

	$context['TPortal']['allcats'] = [];
	$allsorted = [];

	if ($smcFunc['db_num_rows']($request) > 0) {
		while ($row = $smcFunc['db_fetch_assoc']($request)) {
			$allsorted[$row['id']] = $row;
		}

		$smcFunc['db_free_result']($request);
		if (count($allsorted) > 1) {
			$context['TPortal']['allcats'] = chain('id', 'parent', 'name', $allsorted);
		}
		else {
			$context['TPortal']['allcats'] = $allsorted;
		}
	}
}

function articleNew()
{
	global $context, $settings;

	require_once SOURCEDIR . '/TPcommon.php';
	$canSwitchType = allowedTo('admin_forum') || allowedTo('tp_articles');

	// a BBC article?
	if (isset($_GET['bbc']) || $_GET['sa'] == 'addarticle_bbc') {
		isAllowedTo('tp_submitbbc');
		$context['TPortal']['articletype'] = 'bbc';
		$context['html_headers'] .= '
            <script type="text/javascript" src="' . $settings['default_theme_url'] . '/scripts/editor.js?' . TPVERSION . '"></script>';

		// Add in BBC editor before we call in template so the headers are there
		$context['TPortal']['editor_id'] = 'tp_article_body';
		if (!$canSwitchType) {
			TP_prebbcbox($context['TPortal']['editor_id']);
		}
	}
	elseif ($_GET['sa'] == 'addarticle_html') {
		$context['TPortal']['articletype'] = 'html';
		isAllowedTo('tp_submithtml');
		if (!$canSwitchType) {
			TPwysiwyg_setup();
		}
	}
	else {
		redirectexit('action=forum');
	}

	if ($canSwitchType) {
		tp_prepare_new_article($context['TPortal']['articletype'], (int) TPUtil::filter('cu', 'get', 'int'));
		tp_collectArticleIcons();
		tp_collect_article_categories();
		tp_prepare_switchable_article_editors();
		loadJavaScriptFile('suggest.js', ['minimize' => true], 'smf_suggest');
	}

	$context['TPortal']['subaction'] = $canSwitchType ? 'addarticle_' . $context['TPortal']['articletype'] : 'submitarticle';
	if (TPArticle::schedulingEnabled() && $canSwitchType) {
		require_once SOURCEDIR . '/TPPublication.php';
		tp_load_publication_editor();
	}
	if (loadLanguage('TParticle') == false) {
		loadLanguage('TParticle', 'english');
	}
	if (loadLanguage('TPortalAdmin') == false) {
		loadLanguage('TPortalAdmin', 'english');
	}
	loadTemplate('TParticle');
	$context['sub_template'] = 'submitarticle';
}

function articleSubmitSuccess()
{
	global $context;

	$context['TPortal']['subaction'] = 'submitsuccess';
	loadTemplate('TParticle');
	if (loadLanguage('TParticle') == false) {
		loadLanguage('TParticle', 'english');
	}
	$context['sub_template'] = 'submitsuccess';
}

function articlePublish()
{
	global $context;

	// promoting topics
	if (!isset($_GET['t'])) {
		redirectexit('action=forum');
	}

	$t = filter_var($_GET['t'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

	if ($t === false) {
		redirectexit('action=forum');
	}

	isAllowedTo('tp_settings');
	checkSession('get');
	$existing = TPUtil::positiveIds($context['TPortal']['frontpage_topics']);
	$index = array_search($t, $existing, true);
	if ($index !== false) {
		unset($existing[$index]);
	}
	else {
		$existing[] = $t;
	}

	updateTPSettings(['frontpage_topics' => implode(',', $existing)]);

	redirectexit('topic=' . $t . '.0');
}

function articleUploadIcon()
{
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
		http_response_code(405);
		exit;
	}
	checkSession('post');
	isAllowedTo(['admin_forum', 'tp_articles']);
	require_once SOURCEDIR . '/TPcommon.php';

	$thumbnail = tp_upload_article_illustration('image');
	if ($thumbnail === false) {
		http_response_code(400);
		exit;
	}

	header('Content-Type: application/json; charset=UTF-8');
	echo json_encode([
		'filename' => $thumbnail,
		'url' => TPArticle::iconUrl($thumbnail),
	]);
	exit;
}

function articleUploadImage()
{
	global $context;

	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		fatal_error('POST required.', false);
	}
	checkSession('post');
	isAllowedTo(['tp_articles', 'tp_editownarticle', 'tp_submitbbc', 'tp_submithtml']);
	require_once SOURCEDIR . '/TPcommon.php';
	$name = TPuploadpicture('image', $context['TPortal']['image_max_size'], $context['TPortal']['image_upload_path'],true, true);
	tp_createthumb($context['TPortal']['image_upload_path'] . $name, 50, 50, $context['TPortal']['image_upload_path'] . 'thumbs/thumb_' . $name);
	$response['data'] = TPUtil::imageUrl($name);
	$response['success'] = 'true';
	header('Content-type: application/json');
	echo json_encode($response);
	// we want to just exit
	die;
}

function articleAjax()
{
	global $smcFunc;

	$tpArticle = TPArticle::getInstance();

	// first check any ajax stuff
	if (isset($_GET['arton'])) {
		checksession('get');
		$id = is_numeric($_GET['arton']) ? $_GET['arton'] : '0';
		$col = 'off';
		$tpArticle->toggleColumnArticle($id, $col);
	}
	elseif (isset($_GET['artlock'])) {
		checksession('get');
		$id = is_numeric($_GET['artlock']) ? $_GET['artlock'] : '0';
		$col = 'locked';
		$tpArticle->toggleColumnArticle($id, $col);
	}
	elseif (isset($_GET['artsticky'])) {
		checksession('get');
		$id = is_numeric($_GET['artsticky']) ? $_GET['artsticky'] : '0';
		$col = 'sticky';
		$tpArticle->toggleColumnArticle($id, $col);
	}
	elseif (isset($_GET['artfront'])) {
		checksession('get');
		$id = is_numeric($_GET['artfront']) ? $_GET['artfront'] : '0';
		$col = 'frontpage';
		$tpArticle->toggleColumnArticle($id, $col);
	}
	elseif (isset($_GET['artfeat'])) {
		checksession('get');
		$id = is_numeric($_GET['artfeat']) ? $_GET['artfeat'] : '0';
		$col = 'featured';
		$tpArticle->toggleColumnArticle($id, $col);
	}
	elseif (isset($_GET['catdelete'])) {
		checksession('get');
		tp_delete_article_category((int) TPUtil::filter('catdelete', 'get', 'int'));
		redirectexit('action=tpadmin;sa=categories');
	}
	elseif (isset($_GET['artdelete'])) {
		checksession('get');
		$what = (int) TPUtil::filter('artdelete', 'get', 'int');
		if (empty($cu)) {
			$cu = isset($_GET['cu']) && is_numeric($_GET['cu']) ? $_GET['cu'] : '';
			if ($cu == -1) {
				$strays = true;
				$cu = '';
			}
		}
		if ($what > 0) {
			if (!allowedTo('admin_forum')) {
				$request = $smcFunc['db_query'](
					'',
					'SELECT type FROM {db_prefix}tp_articles WHERE id = {int:artid}',
					['artid' => $what]
				);
				$article = $smcFunc['db_fetch_assoc']($request);
				$smcFunc['db_free_result']($request);
				if (strtolower(trim((string) ($article['type'] ?? ''))) === 'php') {
					fatal_lang_error('no_access', false);
				}
			}
			tp_delete_article($what);
		}
		redirectexit('action=tpadmin' . (!empty($cu) ? ';sa=articles;cu=' . $cu : '') . (isset($strays) ? ';sa=strays' . $cu : ';sa=articles'));
	}

	unset($tpArticle);
}

/**
 * Delete only article categories and move their contents to the parent category.
 */
function tp_delete_article_category(int $category): void
{
	global $smcFunc, $txt;

	if ($category < 1) {
		return;
	}

	require_once SOURCEDIR . '/TPSubs.php';
	$deleted = tp_run_in_transaction(static function () use ($smcFunc, $category) {
		// Validate and lock the category before moving any children or articles.
		$request = $smcFunc['db_query']('', '
			SELECT value2 FROM {db_prefix}tp_variables
			WHERE id = {int:category} AND type = {string:type} LIMIT 1 FOR UPDATE',
			['category' => $category, 'type' => 'category']
		);
		if ($request === false) {
			return false;
		}
		$row = $smcFunc['db_fetch_assoc']($request);
		$smcFunc['db_free_result']($request);
		if (!$row) {
			return true;
		}

		$parent = (int) $row['value2'] === $category ? 0 : (int) $row['value2'];
		$params = ['category' => $category, 'category_text' => (string) $category, 'parent' => $parent, 'parent_text' => (string) $parent, 'type' => 'category'];

		return $smcFunc['db_query']('', '
				UPDATE {db_prefix}tp_variables
				SET value2 = {string:parent_text}
				WHERE value2 = {string:category_text} AND type = {string:type}', $params) !== false
			&& $smcFunc['db_query']('', '
				UPDATE {db_prefix}tp_articles
				SET category = {int:parent}
				WHERE category = {int:category}', $params) !== false
			&& $smcFunc['db_query']('', '
				DELETE FROM {db_prefix}tp_variables
				WHERE id = {int:category} AND type = {string:type}', $params) !== false;
	});

	if (!$deleted) {
		fatal_error($txt['tp-delete-failed'], false);
	}
}

/**
 * Remove an article and its explicitly associated records together.
 */
function tp_delete_article(int $article): void
{
	global $smcFunc, $txt;

	if ($article < 1) {
		return;
	}

	require_once SOURCEDIR . '/TPSubs.php';
	$deleted = tp_run_in_transaction(static function () use ($smcFunc, $article) {
		$params = [
			'article' => $article, 'comment_type' => 'article_comment', 'read_type' => 1,
			'submission_type' => 'art_not_approved', 'editor_type' => 'editorchoice',
		];

		return $smcFunc['db_query']('', '
				DELETE FROM {db_prefix}tp_articles
				WHERE id = {int:article}', $params) !== false
			&& $smcFunc['db_query']('', '
				DELETE FROM {db_prefix}tp_comments
				WHERE item_id = {int:article} AND item_type = {string:comment_type}', $params) !== false
			// The time at which each member last read the comments.
			&& $smcFunc['db_query']('', '
				DELETE FROM {db_prefix}tp_data
				WHERE value = {int:article} AND type = {int:read_type}', $params) !== false
			&& $smcFunc['db_query']('', '
				DELETE FROM {db_prefix}tp_variables
				WHERE (type = {string:submission_type} AND value5 = {int:article})
					OR (type = {string:editor_type} AND subtype2 = {int:article})', $params) !== false;
	});

	if (!$deleted) {
		fatal_error($txt['tp-delete-failed'], false);
	}

	TPArticle::clearFrontPageTheme();
}
