<?php
/**
 * Handles all TPBase operations
 *
 * @name        TinyPortal
 * @package     TPBase
 * @copyright   TinyPortal
 * @license     MPL 1.1
 *
 * This file contains code covered by:
 * author: tinoest - https://tinoest.co.uk
 * license: BSD-3-Clause
 *
 * @version 3.1.1
 *
 */

namespace TinyPortal;

if (!defined('SMF')) {
	die('Hacking attempt...');
}

define('ARTICLE_COMMENT', 1);

class Base
{
	protected $dB = null;
	protected $modSettings = null;

	public function __construct()
	{
		global $modSettings;

		if (is_null($this->dB)) {
			$this->dB = Database::getInstance();
		}

		$this->modSettings = $modSettings;
	}

	protected function getComments($type, $user_id, $item_id)
	{
		// fetch and update last access by member(to log which comment is new)
		$now = time();
		$last = $now;
		$comments = [];

		// Guests have no read state of their own, so don't write a shared one on every page view.
		if ($user_id > 0) {
			$request = $this->dB->db_query(
				'',
				'
                SELECT item FROM {db_prefix}tp_data
                WHERE id_member = {int:id_mem}
                AND type = {int:type}
                AND value = {int:val} LIMIT 1',
				[
					'id_mem' => $user_id,
					'type' => $type,
					'val' => $item_id
				]
			);

			$read = $this->dB->db_fetch_assoc($request);
			$this->dB->db_free_result($request);
			if ($read) {
				$last = $read['item'];
				$this->dB->db_query(
					'',
					'
                    UPDATE {db_prefix}tp_data
                    SET item = {int:item}
                    WHERE id_member = {int:id_member}
                    AND type = {int:type}
                    AND value = {int:val}',
					[
						'item' => $now,
						'id_member' => $user_id,
						'type' => $type,
						'val' => $item_id
					]
				);
			}
			else {
				$this->dB->db_insert(
					'INSERT',
					'{db_prefix}tp_data',
					[
						'type' => 'int',
						'id_member' => 'int',
						'value' => 'int',
						'item' => 'int'
					],
					[
						$type,
						$user_id,
						$item_id,
						$now
					],
					['id']
				);
			}
		}

		// fetch any comments
		$request = $this->dB->db_query(
			'',
			'
            SELECT c.id AS id, c.subject AS subject, c.comment AS comment, c.datetime AS datetime, c.member_id AS member_id,
            c.modified_time, editor.real_name AS editor_name,
            COALESCE(mem.real_name, \'\') AS real_name, mem.avatar,
            COALESCE(a.id_attach, 0) AS id_attach, a.filename, a.attachment_type AS attachment_type, mem.email_address AS email_address
            FROM {db_prefix}tp_comments AS c
            LEFT JOIN {db_prefix}members AS editor ON (editor.id_member = c.modified_by)
            LEFT JOIN {db_prefix}members AS mem ON ( c.member_id' . ((TP_PGSQL == true) ? '::Integer' : ' ') . ' = mem.id_member)
            LEFT JOIN {db_prefix}attachments AS a ON (a.id_member = mem.id_member AND a.attachment_type != 3)
            WHERE c.item_type = {string:type}
            AND c.item_id = {int:item_id}
            ORDER BY c.datetime ASC',
			[
				'type' => 'article_comment',
				'item_id' => $item_id
			]
		);

		$comment_count = 0;
		$new_count = 0;
		if ($this->dB->db_num_rows($request) > 0) {
			while ($row = $this->dB->db_fetch_assoc($request)) {
				$comments[] = $row;
				$comment_count++;
				if ($user_id > 0 && $row['datetime'] > $last) {
					$new_count++;
				}
			}
		}
		$this->dB->db_free_result($request);

		$comments['new_count'] = $new_count;
		$comments['comment_count'] = $comment_count;
		$comments['last'] = $last;

		return $comments;
	}

	protected function getComment($comment_id, $item_type)
	{
		$articleComment = $item_type === 'article_comment';
		$request = $this->dB->db_query(
			'',
			'
            SELECT c.id AS id, c.item_id AS item_id, c.subject AS subject, c.comment AS comment, c.datetime AS datetime, c.member_id AS member_id'
			. ($articleComment ? ', art.shortname' : '') . '
            FROM {db_prefix}tp_comments AS c'
			. ($articleComment ? ' LEFT JOIN {db_prefix}tp_articles AS art ON (art.id = c.item_id)' : '') . '
            WHERE c.item_type = {string:type}
            AND c.id = {int:id}',
			[
				'type' => $item_type,
				'id' => $comment_id
			]
		);

		$comment = false;

		if ($this->dB->db_num_rows($request) > 0) {
			$comment = $this->dB->db_fetch_assoc($request);
		}

		return $comment;
	}

	protected function updateComment(int $comment_id, string $item_type, string $comment, string $title)
	{
		global $context;

		return $this->dB->db_query(
			'',
			'
            UPDATE {db_prefix}tp_comments
            SET subject = {string:subject}, comment = {string:comment},
                modified_time = {int:modified_time}, modified_by = {int:modified_by}
            WHERE id = {int:id}
            AND item_type = {string:type}',
			[
				'subject' => $title,
				'comment' => $comment,
				'modified_time' => time(),
				'modified_by' => (int) $context['user']['id'],
				'id' => $comment_id,
				'type' => $item_type,
			]
		);
	}

	protected function insertComment($type, $user_id, $item_id, $comment, $title)
	{
		$time = time();

		// insert the comment
		
		$this->dB->db_insert(
			'INSERT',
			'{db_prefix}tp_comments',
			[
				'subject' => 'string',
				'comment' => 'string',
				'member_id' => 'int',
				'item_type' => 'string',
				'datetime' => 'int',
				'item_id' => 'int',
			],
			[
				$title,
				$comment,
				$user_id,
				'article_comment',
				$time,
				$item_id
			],
			['id']
		);

		return $this->dB->db_insert_id('{db_prefix}tp_comments', 'id');
	}

	protected function deleteComment($id, $type)
	{
		$this->dB->db_query(
			'',
			'
            DELETE FROM {db_prefix}tp_comments
            WHERE id = {int:id}
            AND item_type = {string:type}',
			[
				'id' => $id,
				'type' => $type
			]
		);
	}

	protected function getSQLData($columns, $where, $dBStructure, $table)
	{
		$values = null;

		if (empty($columns)) {
			return $values;
		}
		elseif (is_array($columns)) {
			foreach ($columns as $column) {
				if (!array_key_exists($column, $dBStructure)) {
					return $values;
				}
			}
			$columns = implode(',', $columns);
		}
		else {
			if (!array_key_exists($columns, $dBStructure)) {
				return $values;
			}
		}

		if (empty($where)) {
			$where = '1=1';
		}
		elseif (is_array($where)) {
			$where_data = [];
			foreach ($where as $key => $value) {
				if (array_key_exists($key, $dBStructure)) {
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
            FROM {db_prefix}' . $table . '
            WHERE {raw:where}',
			[
				'columns' => $columns,
				'where' => $where,
			]
		);

		if ($this->dB->db_num_rows($request) > 0) {
			while ($value = $this->dB->db_fetch_assoc($request)) {
				$values[] = $value;
			}
		}

		return $values;
	}

	protected function insertSQL(array $data, array $dBStructure, string $table)
	{
		$insert_data = [];

		foreach (array_keys($data) as $key) {
			$insert_data[$key] = $dBStructure[$key];
		}

		$this->dB->db_insert(
			'INSERT',
			'{db_prefix}' . $table,
			$insert_data,
			array_values($data),
			['id']
		);

		return $this->dB->db_insert_id('{db_prefix}' . $table, 'id');
	}

	protected function updateSQL(int $id, array $data, array $dBStructure, string $table, array $conditions = [])
	{
		$update_data = $data;
		array_walk(
			$update_data,
			function (&$update_data, $key) use ($dBStructure) {
				$update_data = $key . ' = {' . $dBStructure[$key] . ':' . $key . '}';
			}
		);
		$update_query = implode(', ', array_values($update_data));

		$data['id'] = (int)$id;
		$where = 'id = {int:id}';
		foreach ($conditions as $column => $value) {
			if (!isset($dBStructure[$column])) {
				throw new \InvalidArgumentException('Unknown update condition: ' . $column);
			}
			if ($value === null) {
				$where .= ' AND ' . $column . ' IS NULL';
				continue;
			}
			$parameter = 'expected_' . $column;
			$where .= ' AND ' . $column . ' = {' . $dBStructure[$column] . ':' . $parameter . '}';
			$data[$parameter] = $value;
		}
		return $this->dB->db_query(
			'',
			'
            UPDATE {db_prefix}' . $table . '
            SET ' . $update_query . '
            WHERE ' . $where,
			$data
		);
	}

	protected function deleteSQL(int $delete_id, string $table)
	{
		return $this->dB->db_query(
			'',
			'
            DELETE FROM {db_prefix}' . $table . '
            WHERE id = {int:id}',
			[
				'id' => $delete_id
			]
		);
	}
}
