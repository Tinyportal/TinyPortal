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

class Mentions extends Base
{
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
	}

	public function addJS()
	{
		// Mentions
		if (!empty($this->modSettings['enable_mentions']) && allowedTo('mention')) {
			loadJavaScriptFile('jquery.atwho.min.js', ['defer' => true, 'minimize' => false], 'tp_atwho');
			loadJavaScriptFile('jquery.caret.min.js', ['defer' => true, 'minimize' => false], 'tp_caret');
			loadJavaScriptFile('tinyportal/tinyPortalMentions.js', ['defer' => true, 'minimize' => false], 'tp_mentions');
		}
	}

	public function getMention($mention_id)
	{
	}

	public function addMention($mention)
	{
		if (!empty($this->modSettings['enable_mentions'])) {
			if (TP_SMF21) {
				require_once SOURCEDIR . '/Subs-Post.php';
				require_once SOURCEDIR . '/Mentions.php';
				$mentionsClass = \Mentions::class;
			}
			else {
				$mentionsClass = \SMF\Mentions::class;
			}
			$mentions = $mentionsClass::getMentionedMembers($mention['content']);
			if (is_array($mentions)) {
				$mentionsClass::insertMentions($mention['type'], $mention['id'], $mentions, $mention['member_id']);
				$mention['content'] = $mentionsClass::getBody($mention['content'], $mentions);
				$insert_rows = [];
				$recipients = [];
				foreach ($mentions as $id => $member) {
					$recipient = (int) $member['id'];
					if ($recipient < 1 || isset($recipients[$recipient])) {
						continue;
					}
					$recipients[$recipient] = true;
					$insert_rows[] = [
						'alert_time' => time(),
						'id_member' => $member['id'],
						'id_member_started' => $mention['member_id'],
						'member_name' => $mention['username'],
						'content_type' => $mention['type'],
						'content_id' => $mention['id'],
						'content_action' => $mention['action'],
						'is_read' => 0,
						'extra' => Util::json_encode(
							[
								'text' => $mention['text'],
								'user_mention' => $mention['username'],
								'event_title' => $mention['event_title'],
							]
						),
					];

				}

				// Insert the accumulated alerts only once.
				if ($insert_rows) {
					$this->dB->db_insert(
						'insert',
						'{db_prefix}user_alerts',
						[
							'alert_time' => 'int',
							'id_member' => 'int',
							'id_member_started' => 'int',
							'member_name' => 'string',
							'content_type' => 'string',
							'content_id' => 'int',
							'content_action' => 'string',
							'is_read' => 'int',
							'extra' => 'string'
						],
						$insert_rows,
						['id_alert']
					);
					foreach (array_keys($recipients) as $recipient) {
						updateMemberData($recipient, ['alerts' => '+']);
					}
				}
			}
		}
	}

	public function removeMention($mention_id)
	{
	}
}
