<?php
/**
 * @package TinyPortal
 * @version 3.1.1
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

class Shout extends Base
{
	private $dBStructure = [];
	private static $_instance = null;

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
			'shoutbox_id' => 'int',
			'content' => 'text',
			'time' => 'text',
			'member_link' => 'text',
			'member_ip' => 'text',
			'member_id' => 'int',
			'type' => 'text',  // tinytext
			'sticky' => 'int',   // smallint
			'sticky_layout' => 'text',
			'edit' => 'text',
		];
	}

	public function getShouts($shoutbox_id = null)
	{
		$shouts = [];

		if (!is_null($shoutbox_id)) {
			$where = 'shoutbox_id = {int:shoutbox_id}';
			$where_array = ['shoutbox_id' => $shoutbox_id];
		}
		else {
			$where = '1=1';
			$where_array = [];
		}

		$request = $this->dB->db_query(
			'',
			'
            SELECT * FROM {db_prefix}tp_shoutbox
            WHERE ' . $where,
			$where_array
		);

		if ($this->dB->db_num_rows($request) > 0) {
			while ($shout = $this->dB->db_fetch_assoc($request)) {
				$shouts[] = $shout;
			}
		}

		$this->dB->db_free_result($request);

		return $shouts;
	}

	public function getShout($shout_id)
	{
		if (empty($shout_id)) {
			return;
		}

		$shout = [];

		$request = $this->dB->db_query(
			'',
			'
            SELECT * FROM {db_prefix}tp_shoutbox
            WHERE id = {int:shoutid} LIMIT 1',
			[
				'shoutid' => $shout_id
			]
		);

		if ($this->dB->db_num_rows($request) > 0) {
			$shout = $this->dB->db_fetch_assoc($request);
		}

		return $shout;
	}

	public function getShoutData($columns, $where)
	{
		return self::getSQLData($columns, $where, $this->dBStructure, 'tp_shoutbox');
	}

	public function insertShout($shout_data)
	{
		return self::insertSQL($shout_data, $this->dBStructure, 'tp_shoutbox');
	}

	public function updateShout($shout_id, $shout_data)
	{
		return self::updateSQL($shout_id, $shout_data, $this->dBStructure, 'tp_shoutbox');
	}

	public function deleteShout($shout_id)
	{
		return self::deleteSQL($shout_id, 'tp_shoutbox');
	}
}
