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

namespace TinyPortal;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

class Article extends Base
{
	private static $_instance = null;
	private $dBStructure = [];

	public static function menuShortNames(array $linked): array
	{
		$db = Database::getInstance();
		// Look up the short names by ID, instead of scanning both tables for every menu item.
		$shortnames = ['arti' => [], 'cats' => []];
		foreach (['arti' => 'SELECT id, shortname FROM {db_prefix}tp_articles WHERE id IN ({array_int:ids})',
			'cats' => 'SELECT id, value8 AS shortname FROM {db_prefix}tp_variables WHERE id IN ({array_int:ids}) AND type = {string:category}'] as $type => $query) {
			if (!empty($linked[$type])) {
				$request = $db->db_query('', $query, ['ids' => array_unique($linked[$type]), 'category' => 'category']);
				while ($row = $db->db_fetch_assoc($request)) {
					$shortnames[$type][$row['id']] = $row['shortname'];
				}
				$db->db_free_result($request);
			}
		}
		return $shortnames;
	}

	// Validate only new or changed shortnames; legacy values are left untouched.
	public static function validShortname($name): bool
	{
		return is_string($name) && preg_match('~[\'";:<>\x00-\x1f\x7f]~', $name) === 0;
	}

	// Both routes interpret numeric parameters as IDs.
	public static function urlParameter(int $id, ?string $name): string
	{
		$name = htmlspecialchars_decode((string) $name, ENT_QUOTES);
		return trim($name) === '' || is_numeric($name) ? (string) $id : rawurlencode($name);
	}

	public static function articleParameter(array $article): string
	{
		return self::urlParameter((int) $article['id'], $article['shortname'] ?? null);
	}

	public static function categoryUrl(array $category): string
	{
		global $scripturl;

		return $scripturl . '?cat=' . self::urlParameter((int) $category['id'], $category['value8'] ?? null);
	}

	public static function iconDirectory(): string
	{
		global $boarddir;

		return $boarddir . '/tp-files/tp-articles/illustrations';
	}

	public static function iconExists(string $name): bool
	{
		if (strlen($name) > 255 || !preg_match('~^[^/\x5c:\x00-\x1f]+\.(?:png|jpe?g|gif|webp|avif|bmp|ico)$~iD', $name)) {
			return false;
		}

		$directory = self::iconDirectory();
		$file = $directory . '/' . $name;
		return !is_link($directory) && !is_link($file) && is_file($file) && is_readable($file);
	}

	// Older articles can reference either member of the pair. Prefer the stored file.
	public static function resolveIcon(string $stored): string
	{
		if ($stored === '' || self::iconExists($stored)) {
			return $stored;
		}

		$alternate = strpos($stored, 's_') === 0 ? substr($stored, 2) : 's_' . $stored;
		return self::iconExists($alternate) ? $alternate : '';
	}

	public static function validIconSelection($name, string $stored): bool
	{
		if ($name === '') {
			return true;
		}
		if (!is_string($name) || !self::iconExists($name)) {
			return false;
		}
		// Only the current legacy selection may refer to an original without the s_ prefix.
		return strpos($name, 's_') === 0 || $name === self::resolveIcon($stored);
	}

	public static function iconUrl(string $name): string
	{
		global $boardurl;

		return $boardurl . '/tp-files/tp-articles/illustrations/' . rawurlencode($name);
	}

	public static function getInstance()
	{
		if (self::$_instance == null) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	// Empty Clone method
	private function __clone()
	{
	}

	public function __construct()
	{
		parent::__construct();

		$this->dBStructure = [
			'id' => 'int',
			'date' => 'int',
			'body' => 'string',
			'intro' => 'string',
			'useintro' => 'int',
			'category' => 'int',
			'frontpage' => 'int',
			'subject' => 'string',
			'author_id' => 'int',
			'author' => 'string',
			'frame' => 'string',
			'approved' => 'int',
			'off' => 'int',
			'options' => 'string',
			'parse' => 'int',
			'comments' => 'int',
			'comments_var' => 'string',
			'views' => 'int',
			'rating' => 'string',
			'voters' => 'string',
			'id_theme' => 'int',
			'shortname' => 'string',
			'sticky' => 'int',
			'fileimport' => 'string',
			'topic' => 'int',
			'locked' => 'int',
			'illustration' => 'string',
			'headers' => 'string',
			'type' => 'string',
			'featured' => 'int',
			'pub_start' => 'int',
			'pub_end' => 'int',
			'pub_yearly_start' => 'int',
			'pub_yearly_end' => 'int',
			'pub_recurrence' => 'string',
		];
	}

	public static function schedulingEnabled(): bool
	{
		global $context;

		return !empty($context['TPortal']['use_article_scheduling'] ?? '1');
	}

	public static function yearlySchedulingAvailable(): bool
	{
		$columns = self::publicationColumns();
		return in_array('pub_yearly_start', $columns, true) && in_array('pub_yearly_end', $columns, true);
	}

	public static function recurringSchedulingAvailable(): bool
	{
		return in_array('pub_recurrence', self::publicationColumns(), true);
	}

	private static function publicationColumns(): array
	{
		global $smcFunc;
		static $columns;

		if ($columns === null) {
			if (!isset($smcFunc['db_list_columns']) && function_exists('db_extend')) {
				db_extend('packages');
			}
			$result = isset($smcFunc['db_list_columns']) ? $smcFunc['db_list_columns']('{db_prefix}tp_articles') : [];
			$columns = is_array($result) ? $result : [];
		}
		return $columns;
	}

	public static function publicationFilter(string $alias, int $now, ?bool $schedulingEnabled = null): string
	{
		if (!($schedulingEnabled ?? self::schedulingEnabled())) {
			return '';
		}

		$schedule = "($alias.pub_start = 0 OR $alias.pub_start < $now)
			AND ($alias.pub_end = 0 OR $alias.pub_end > $now)";
		if (self::yearlySchedulingAvailable()) {
			$clock = Publication::annualDateKey(Publication::annualClock($now));
			$start = $alias . '.pub_yearly_start';
			$end = $alias . '.pub_yearly_end';
			$schedule = "(($start = 0 AND $end = 0 AND $schedule)
				OR ($start <> 0 AND $end <> 0 AND (
					($start < $end AND $clock >= $start AND $clock < $end)
					OR ($start > $end AND ($clock >= $start OR $clock < $end))
				)))";
		}
		if (self::recurringSchedulingAvailable()) {
			$active = self::publishedRecurringIds($now);
			$schedule = "(($alias.pub_recurrence IS NULL OR $alias.pub_recurrence = '') AND $schedule)";
			if ($active) {
				$schedule .= " OR $alias.id IN (" . implode(',', $active) . ')';
			}
		}

		return " AND ($schedule) ";
	}

	// Applies to the single-page article and its theme, including before TP settings load.
	public static function featuredCategoryFilter(array $groups, bool $isAdmin, array &$params): string
	{
		if ($isAdmin) {
			return '';
		}
		if (allowedTo('tp_articles')) {
			return 'AND (art.category = 0 OR var.id IS NOT NULL)';
		}

		$conditions = [];
		foreach (array_values($groups) as $key => $group) {
			$param = 'single_page_group_' . $key;
			$params[$param] = (string) $group;
			$conditions[] = TP_PGSQL
				? '{string:' . $param . '} = ANY (string_to_array(var.value3, {string:group_separator}))'
				: 'FIND_IN_SET({string:' . $param . '}, var.value3)';
		}
		if (TP_PGSQL && $conditions) {
			$params['group_separator'] = ',';
		}

		return 'AND (art.category = 0' . ($conditions ? ' OR (var.id IS NOT NULL AND (' . implode(' OR ', $conditions) . '))' : '') . ')';
	}

	private static function publishedRecurringIds(int $now): array
	{
		global $smcFunc;
		static $rows;
		static $checkedAt;
		static $active;

		if ($rows === null) {
			$request = $smcFunc['db_query']('', '
				SELECT id, pub_recurrence FROM {db_prefix}tp_articles
				WHERE pub_recurrence <> {string:empty}', ['empty' => '']);
			$rows = [];
			if ($request) {
				while ($row = $smcFunc['db_fetch_assoc']($request)) {
					$rows[] = $row;
				}
				$smcFunc['db_free_result']($request);
			}
		}
		if ($checkedAt !== $now) {
			$active = [];
			foreach ($rows as $row) {
				if (Publication::isPublished($row, $now)) {
					$active[] = (int) $row['id'];
				}
			}
			$checkedAt = $now;
		}
		return $active;
	}

	public static function publicationSchedule(array $article): array
	{
		if (!isset($article['pub_yearly_start'], $article['pub_yearly_end'])) {
			unset($article['pub_yearly_start'], $article['pub_yearly_end']);
			return $article;
		}

		foreach (['pub_yearly_start', 'pub_yearly_end'] as $field) {
			if (!empty($article[$field])) {
				$key = sprintf('%08d', $article[$field]);
				$article[$field] = substr($key, 0, 2) . '-' . substr($key, 2, 2) . ' ' . substr($key, 4, 2) . ':' . substr($key, 6, 2);
			}
		}

		return $article;
	}

	public static function escapeDisplayTitle(string $title): string
	{
		return htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
	}

	public static function withDisplayTitle(array $article): array
	{
		$title = (string) $article['subject'];
		$article['subject_html'] = self::escapeDisplayTitle($title);
		$article['subject_url'] = rawurlencode(html_entity_decode($title, ENT_QUOTES, 'UTF-8'));

		return $article;
	}

	// Comments and ratings must still require ordinary category access.
	public static function canViewListedArticle(array $article, bool $allowArticleManagers = false): bool
	{
		$category = (int) $article['category'];

		return $category > 0
			&& (int) $article['off'] === 0 && (int) $article['approved'] === 1
			&& isset($article['value3']) && get_perm((string) $article['value3'], $allowArticleManagers ? 'tp_articles' : '');
	}

	public function getArticle($article)
	{
		if (empty($article)) {
			return;
		}

		$now = time();
		if (is_array($article)) {
			$where = 'art.id IN ({array_string:page})';
		}
		else {
			$where = is_numeric($article) ? 'art.id = {int:page}' : 'art.shortname = {string:page}';
			$article = is_numeric($article) ? (int)$article : $article;
		}

		$request = $this->dB->db_query(
			'',
			'
            SELECT
                art.*, art.author_id AS author_id, art.id_theme AS id_theme, var.value1 AS category_name, var.value2,
                var.value3, var.value4, var.value5, var.value7, var.value8 AS category_shortname, art.type AS rendertype, mem.email_address AS email_address,
                COALESCE(mem.real_name,art.author) AS real_name, mem.avatar, mem.posts, mem.date_registered AS date_registered, mem.last_login AS last_login,
                COALESCE(a.id_attach, 0) AS id_attach, a.filename, a.attachment_type AS attachment_type, var.value9, mem.email_address AS email_address
            FROM {db_prefix}tp_articles AS art
            LEFT JOIN {db_prefix}members AS mem ON (mem.id_member = art.author_id)
            LEFT JOIN {db_prefix}attachments AS a ON (a.id_member = art.author_id AND a.attachment_type != 3)
            LEFT JOIN {db_prefix}tp_variables AS var ON (var.id = art.category AND var.type = {string:category_type})
            WHERE ' . $where . (is_array($article) || !allowedTo('tp_articles') ? self::publicationFilter('art', $now) : ''),
			[
				'page' => $article,
				'category_type' => 'category',
			]
		);

		$articles = [];

		if ($this->dB->db_num_rows($request) > 0) {
			while ($row = $this->dB->db_fetch_assoc($request)) {
				$articles[] = self::withDisplayTitle($row);
			}
			$this->dB->db_free_result($request);
		}

		return $articles;
	}

	public function getArticleData($columns, $where)
	{
		$values = null;

		if (empty($columns)) {
			return $values;
		}
		elseif (is_array($columns)) {
			foreach ($columns as $column) {
				if (!array_key_exists($column, $this->dBStructure)) {
					return $values;
				}
			}
			$columns = implode(',', $columns);
		}
		else {
			if (!array_key_exists($columns, $this->dBStructure)) {
				return $values;
			}
		}

		if (empty($where)) {
			$where = '1=1';
		}
		elseif (is_array($where)) {
			$where_data = [];
			foreach ($where as $key => $value) {
				if (array_key_exists($key, $this->dBStructure)) {
					$where_data[] = $key . ' = ' . $value;
				}
				elseif (strpos($key, '!') === 0) {
					$where_data[] = substr($key, strpos($key, '!') + 1) . ' != ' . $value;
				}
			}
			$where = implode(' AND ', array_values($where_data));
		}
		else {
			return $values;
		}

		$request = $this->dB->db_query(
			'',
			'
            SELECT {raw:columns}
            FROM {db_prefix}tp_articles
            WHERE {raw:where}',
			[
				'columns' => $columns,
				'where' => $where,
			]
		);

		if ($this->dB->db_num_rows($request) > 0) {
			while ($value = $this->dB->db_fetch_assoc($request)) {
				$values = $value;
			}
		}

		return $values;
	}

	public static function commentEditText(array $comment): string
	{
		global $txt;

		if (empty($comment['modified_time'])) {
			return '';
		}

		$time = timeformat((int) $comment['modified_time']);
		$name = (string) ($comment['editor_name'] ?? '');
		if ($name === '') {
			return sprintf($txt['tp-comment-last-edit'], $time);
		}

		$format = TP_SMF21 && isset($txt['last_edit_by']) ? $txt['last_edit_by'] : $txt['tp-comment-last-edit-by'];
		return sprintf($format, $time, self::escapeDisplayTitle($name));
	}

	public function getArticleComments($user_id, $item_id)
	{
		return parent::getComments('1', $user_id, $item_id);
	}

	public function getArticleComment($comment_id)
	{
		return parent::getComment($comment_id, 'article_comment');
	}

	public function updateArticleComment(int $comment_id, string $comment, string $title)
{
    return parent::updateComment($comment_id, 'article_comment', $comment, $title);
}

	public function insertArticleComment($user_id, $item_id, $comment, $title)
	{
		// check if the article indeed exists
		$request = $this->dB->db_query(
			'',
			'
            SELECT id FROM {db_prefix}tp_articles
            WHERE id = {int:artid}',
			[
				'artid' => $item_id
			]
		);
		$exists = $this->dB->db_num_rows($request) > 0;
		$this->dB->db_free_result($request);
		if (!$exists) {
			return 0;
		}

		$comment_id = parent::insertComment('1', $user_id, $item_id, $comment, $title);
		$this->updateCommentCount((int) $item_id);

		return $comment_id;
	}

	public function deleteArticleComment($comment_id)
	{
		$comment = $this->getArticleComment($comment_id);
		if (!$comment) {
			return;
		}

		parent::deleteComment($comment_id, 'article_comment');
		$this->updateCommentCount((int) $comment['item_id']);
	}

	private function updateCommentCount(int $article_id)
	{
		$this->dB->db_query(
			'',
			'
            UPDATE {db_prefix}tp_articles
            SET comments = (
                SELECT COUNT(*) FROM {db_prefix}tp_comments
                WHERE item_id = {int:artid} AND item_type = {string:type}
            )
            WHERE id = {int:artid}',
			[
				'artid' => $article_id,
				'type' => 'article_comment',
			]
		);
	}

	public function updateArticleViews($article_id)
	{
		// update views
		$this->dB->db_query(
			'',
			'
            UPDATE {db_prefix}tp_articles
            SET views = views + 1
            WHERE ' . (is_numeric($article_id) ? 'id = {int:page}' : 'shortname = {string:page}'),
			[
				'page' => $article_id
			]
		);
	}

	public static function clearFrontPageTheme(): void
	{
		cache_put_data('tpFrontTheme', null, 120);
	}

	public function insertArticle($article_data)
	{
		$result = self::insertSQL($article_data, $this->dBStructure, 'tp_articles');
		if (!empty($article_data['featured'])) {
			self::clearFrontPageTheme();
		}

		return $result;
	}

	public function updateArticle($article_id, $article_data, array $conditions = [])
	{
		$result = self::updateSQL($article_id, $article_data, $this->dBStructure, 'tp_articles', $conditions);
		if (array_intersect_key($article_data, array_flip(['featured', 'off', 'approved', 'id_theme']))) {
			self::clearFrontPageTheme();
		}

		return $result;
	}

	public function deleteArticle($article_id)
	{
		$result = self::deleteSQL($article_id, 'tp_articles');
		self::clearFrontPageTheme();

		return $result;
	}

	public function toggleColumnArticle($article_id, $column)
	{
		// We can only toggle certain fields so check that the column is in the list
		if ($article_id < 1 || !in_array($column, ['off', 'locked', 'sticky', 'frontpage', 'featured'], true)) {
			return;
		}

		if ($column === 'featured') {
			// Do not clear the current featured article if the requested article does not exist.
			$request = $this->dB->db_query(
				'',
				'SELECT id FROM {db_prefix}tp_articles WHERE id = {int:id} LIMIT 1',
				['id' => $article_id]
			);
			$exists = $this->dB->db_num_rows($request) > 0;
			$this->dB->db_free_result($request);
			if (!$exists) {
				return;
			}

			// Only one article can be featured, so clear the previous one in the same query.
			$this->dB->db_query(
				'',
				'
                UPDATE {db_prefix}tp_articles
                SET featured = CASE WHEN id = {int:id} AND featured <> 1 THEN 1 ELSE 0 END
                WHERE id = {int:id} OR featured = 1',
				['id' => $article_id]
			);
			self::clearFrontPageTheme();
			return;
		}

		$this->dB->db_query(
			'',
			'
            UPDATE {db_prefix}tp_articles
            SET {raw:column} = CASE WHEN {raw:column} = 1 THEN 0 ELSE 1 END
            WHERE id = {int:id}',
			[
				'id' => $article_id,
				'column' => $column
			]
		);
		if ($column === 'off') {
			self::clearFrontPageTheme();
		}
	}

	// Keep profile rows and author counts in sync, even when scheduling is disabled.
	public static function authorArticleFilter(array &$params, ?int $publicationTime, bool $activeOnly): string
	{
		$where = $activeOnly ? ' AND art.off = 0 AND art.approved = 1' : '';
		if (!allowedTo('tp_articles')) {
			// The category helper returns [0] when no categories are accessible.
			$params['categories'] = tp_searchable_article_categories();
			$where .= ' AND art.category > 0 AND art.category IN ({array_int:categories})';
		}
		if ($publicationTime !== null) {
			$where .= self::publicationFilter('art', $publicationTime);
		}

		return $where;
	}

	public function getTotalAuthorArticles($author_id, $off = false, $approved = true, ?int $publicationTime = null, bool $publishedOnly = false)
	{
		$params = ['author' => $author_id];
		$num_articles = 0;
		$statusCount = !$publishedOnly && ($off || !$approved);
		$activeOnly = $publishedOnly || (!$statusCount && !allowedTo('tp_articles'));
		if ($publishedOnly) {
			$publicationTime = $publicationTime ?? time();
		}
		$where = self::authorArticleFilter($params, $publicationTime, $activeOnly);
		if ($statusCount) {
			if ($off) {
				$where .= ' AND art.off = 1';
			}
			if (!$approved) {
				$where .= ' AND art.approved = 0';
			}
		}

		$request = $this->dB->db_query(
			'',
			'
			SELECT COUNT(art.id) AS articles FROM {db_prefix}tp_articles AS art
			WHERE art.author_id = {int:author}' . $where,
			$params
		);
		if ($this->dB->db_num_rows($request) > 0) {
			$num_articles = $this->dB->db_fetch_assoc($request)['articles'];
			$this->dB->db_free_result($request);
		}

		return $num_articles;
	}

	// Both public lists select COALESCE(mem.real_name, art.author) AS real_name.
	public static function listOrderBy(string $sort, string $order): string
	{
		$direction = strtolower($order) === 'asc' ? 'ASC' : 'DESC';
		if ($sort === 'author_id' || $sort === 'authorID') {
			// Keep equal display names in a stable order across pages.
			return 'real_name ' . $direction . ', art.id ' . $direction;
		}

		$column = in_array($sort, ['date', 'id', 'parse'], true) ? $sort : 'date';
		return 'art.' . $column . ' ' . $direction;
	}

	public static function frontPageGroupFilter(): string
	{
		global $context, $user_info;

		if (!empty($context['user']['is_admin']) || allowedTo('tp_articles')) {
			return '';
		}
		return empty($user_info['groups']) ? 'AND 1 = 0' : Util::find_in_set($user_info['groups'], 'var.value3', 'AND');
	}

	// Keep frontpage lists and counts on the same publication snapshot.
	public static function frontPageArticleFilter(string $group, int $now): string
	{
		return 'art.off = 0
            AND art.approved = 1
            AND art.category > 0
            AND (art.frontpage = 1 OR art.featured = 1)'
			. ' ' . $group . ' ' . self::publicationFilter('art', $now);
	}

	public function getTotalArticles($group = '', ?int $now = null)
	{
		$num_articles = 0;

		$request = $this->dB->db_query(
			'',
			'
            SELECT COUNT(art.id) AS num_articles
            FROM {db_prefix}tp_articles AS art
            INNER JOIN {db_prefix}tp_variables AS var ON (var.id = art.category AND var.type = {string:category_type})
            WHERE ' . self::frontPageArticleFilter($group, $now ?? time()),
			['category_type' => 'category']
		);

		if ($this->dB->db_num_rows($request) > 0) {
			$num_articles = $this->dB->db_fetch_assoc($request)['num_articles'];
			$this->dB->db_free_result($request);
		}

		return $num_articles;
	}

	public function getArticlesInCategory($category, $active = true, $approved = true)
	{
		if (is_array($category)) {
			$where = 'art.category IN ({array_int:cat})';
		}
		else {
			$where = 'art.category = {int:cat}';
		}

		if ($active == false) {
			$where .= ' AND art.off = 0 ';
		}
		else {
			$where .= ' AND art.off = 1 ';
		}

		if ($approved == false) {
			$where .= ' AND art.approved = 0 ';
		}
		else {
			$where .= ' AND art.approved = 1 ';
		}

		$articles = [];
		$request = $this->dB->db_query(
			'',
			'
            SELECT art.id, art.subject, art.date, art.category, art.author_id, art.shortname, art.author,
                COALESCE(NULLIF(art.author, {string:empty}), mem.real_name, {string:empty}) AS real_name
            FROM {db_prefix}tp_articles AS art
            LEFT JOIN {db_prefix}members AS mem ON (mem.id_member = art.author_id)
            WHERE ' . $where . self::publicationFilter('art', time()) . '
            ORDER BY art.date DESC',
			[
				'cat' => $category, 'empty' => '',
			]
		);

		if ($this->dB->db_num_rows($request) > 0) {
			while ($row = $this->dB->db_fetch_assoc($request)) {
				if (empty($row['shortname'])) {
					$row['shortname'] = $row['id'];
				}
				$articles[] = self::withDisplayTitle($row);
			}
		}
		$this->dB->db_free_result($request);

		return $articles;
	}

	public static function frontpageSortKey(int $date, int $id, bool $sticky = false, bool $featured = false): string
	{
		return sprintf('k%d%d%012d%012d', $featured, $sticky, max(0, $date), $id);
	}

	public function getForumPosts($post_ids)
	{
		global $context, $memberContext, $txt, $scripturl;

		$forumPosts = $posts = [];
		// ok we got the post ids now, fetch each one, forum first
		if (count($post_ids) > 0) {
			$forumPosts = ssi_fetchPosts($post_ids, true, 'array');
		}

		// insert the forumposts into $posts
		if (is_array($forumPosts) && count($forumPosts) > 0) {
			// Load topic statistics and thumbnails for the whole page at once.
			$topicData = [];
			$topics = array_values(array_unique(array_map('intval', array_column($forumPosts, 'topic'))));
			$request = $this->dB->db_query(
				'',
				'
				SELECT t.id_topic, t.num_views AS views, t.num_replies AS replies, t.locked, COALESCE(thumb.id_attach, 0) AS thumb_id, thumb.filename AS thumb_filename
				FROM {db_prefix}topics AS t
				LEFT JOIN {db_prefix}attachments AS thumb
				    ON (t.id_first_msg = thumb.id_msg AND thumb.attachment_type = 3)
				WHERE t.id_topic IN ({array_int:topics})
				ORDER BY thumb.id_attach DESC',
				['topics' => $topics]
			);
			while ($data = $this->dB->db_fetch_assoc($request)) {
				// The oldest thumbnail has the lowest ID and is kept last.
				$topicData[$data['id_topic']] = $data;
			}
			$this->dB->db_free_result($request);

			$authors = [];
			foreach ($forumPosts as $row) {
				if (!empty($row['poster']['id']) && !isset($memberContext[$row['poster']['id']])) {
					$authors[$row['poster']['id']] = (int) $row['poster']['id'];
				}
			}
			if ($authors) {
				loadMemberData(array_values($authors));
			}

			$length = (int) ($context['TPortal']['frontpage_limit_len'] ?? 0);
			foreach ($forumPosts as $k => $row) {
				$messageId = (int) $row['id'];
				$row['date'] = $row['timestamp'];
				$row['real_name'] = $row['poster']['name'];
				$row['author_id'] = $row['poster']['id'];
				$row['category'] = $row['board']['name'];
				$row['date_registered'] = 0;
				$row['id'] = $row['topic'];
				$row['category_name'] = $row['board']['name'];
				$row['category'] = $row['board']['id'];

				$data = $topicData[$row['topic']] ?? [];
				$row['views'] = isset($data['views']) ? $data['views'] : 0;
				$row['replies'] = isset($data['replies']) ? $data['replies'] : 0;
				$row['locked'] = isset($data['locked']) ? $data['locked'] : 0;
				$row['thumb_id'] = isset($data['thumb_id']) ? $data['thumb_id'] : 0;
				$row['thumb_filename'] = isset($data['thumb_filename']) ? $data['thumb_filename'] : 0;
				$row['parsed_bbc'] = true;

				// Load their context data.
				if (!empty($row['author_id']) && !isset($memberContext[$row['author_id']])) {
					loadMemberContext($row['author_id']);
				}

				// Store this member's information.
				if (!is_null($memberContext) && array_key_exists($row['author_id'], $memberContext)) {
					$avatar = $memberContext[$row['author_id']];
					$row['avatar'] = $avatar['avatar']['image'];
				}
				else {
					$row['avatar'] = '';
				}

				if (Util::shortenString($row['body'], $length, true)) {
					$row['readmore'] = '... <p class="tp_readmore"><a href="' . $scripturl . '?topic=' . $row['id'] . '">' . $txt['tp-readmore'] . '</a></p>';
				}

				// some needed addons
				$row['rendertype'] = 'bbc';
				$row['frame'] = 'theme';
				$row['boardnews'] = 1;

				if (!isset($context['TPortal']['frontpage_visopts'])) {
					$context['TPortal']['frontpage_visopts'] = 'title' . ($context['TPortal']['forumposts_date'] == 1 ? ',date' : '').''.($context['TPortal']['forumposts_author'] == 1 ? ',author' : '').''.($context['TPortal']['forumposts_replies'] == 1 ? ',replies' : '').''.($context['TPortal']['forumposts_views'] == 1 ? ',views' : '').''.($context['TPortal']['forumposts_avatar'] == 1 ? ',avatar' : '');
				}

				$row['visual_options'] = explode(',', $context['TPortal']['frontpage_visopts']);
				$row['useintro'] = '0';

				if (!empty($row['thumb_id'])) {
					$row['illustration'] = $scripturl . '?action=tportal;sa=tpattach;attach=' . $row['thumb_id'] . ';image';
				}

				$posts[self::frontpageSortKey((int) $row['timestamp'], $messageId) . 'm'] = self::withDisplayTitle($row);
			}
		}

		return $posts;
	}
}
