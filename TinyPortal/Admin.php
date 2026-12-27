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

class Admin extends Base
{
	public const IMAGE_DIRECTORY_EXISTS = 1;

	private $dBStructure = [];
	private $tpSettings = [];

	public static function copyImageDirectory(string $boardDir, string $source, string $destination): string
	{
		$reset = $destination === '';
		if ($reset) {
			$destination = $boardDir . '/tp-images/';
		}

		$board = realpath($boardDir);
		$destination = rtrim(str_replace('\\', '/', $destination), '/');
		if ($board === false || preg_match('/[\x00-\x1f\x7f]/', $destination)
			|| !preg_match('~^(?:[A-Za-z]:)?/[^:]+$~D', $destination)
			|| preg_match('~(?:^|/)(?:\.{1,2}|[^/]*[. ])(?:/|$)~', $destination)) {
			throw new \RuntimeException('Invalid image directory');
		}

		$source = $source === '' || preg_match('/[\x00-\x1f\x7f]/', $source) ? false : @realpath($source);
		$parent = realpath(dirname($destination));
		if ($parent === false || !is_dir($parent)) {
			throw new \RuntimeException('Image directory parent is unavailable');
		}

		$target = $parent . DIRECTORY_SEPARATOR . basename($destination);
		$normalize = static function (string $path): string {
			$path = str_replace('\\', '/', $path);
			return DIRECTORY_SEPARATOR === '\\' ? strtolower($path) : $path;
		};
		$boardPath = rtrim($normalize($board), '/') . '/';
		$sourcePath = $source === false ? '' : $normalize($source) . '/';
		$targetPath = $normalize($target) . '/';
		if (strpos($targetPath, $boardPath) !== 0 || $targetPath === $boardPath || is_link($target)) {
			throw new \RuntimeException('Image directory must be inside the forum directory');
		}

		if (strpos($sourcePath, $boardPath) !== 0 || $sourcePath === $boardPath || !is_dir($source)) {
			// A moved forum can still point to the old installation. Never copy from it.
			if ($reset && is_dir($target) && ($resolved = realpath($target)) !== false
				&& $normalize($resolved) . '/' === $targetPath) {
				return str_replace('\\', '/', $destination) . '/';
			}
			throw new \RuntimeException('Invalid source image directory');
		}

		if ($sourcePath === $targetPath) {
			return str_replace('\\', '/', $source) . '/';
		}

		if (is_dir($target)) {
			throw new \RuntimeException('Image directory already exists', self::IMAGE_DIRECTORY_EXISTS);
		}

		if (file_exists($target) || strpos($targetPath, $sourcePath) === 0 || strpos($sourcePath, $targetPath) === 0) {
			throw new \RuntimeException('Image directory already exists or overlaps the source');
		}

		$stage = $parent . DIRECTORY_SEPARATOR . '.tp-images-' . bin2hex(random_bytes(12));
		if (!@mkdir($stage, 0755)) {
			throw new \RuntimeException('Could not create image directory');
		}
		$copied = [$stage => true];
		try {
			$items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
				\RecursiveIteratorIterator::SELF_FIRST);
			foreach ($items as $item) {
				$relative = $items->getSubIterator()->getSubPathname();
				$from = $item->getPathname();
				$resolved = $item->getRealPath();
				$to = $stage . DIRECTORY_SEPARATOR . $relative;
				if ($item->isLink() || $resolved === false || $normalize($resolved) !== $normalize($from)) {
					throw new \RuntimeException('Image directory contains a symbolic link');
				}
				if ($item->isDir()) {
					if (!@mkdir($to, 0755)) {
						throw new \RuntimeException('Could not create image subdirectory');
					}
					$copied[$to] = true;
				}
				else {
					if (!$item->isFile()) {
						throw new \RuntimeException('Image directory contains a special file');
					}
					$copied[$to] = false;
					$hash = @hash_file('sha256', $from);
					if ($hash === false || !@copy($from, $to) || $hash !== @hash_file('sha256', $to)) {
						throw new \RuntimeException('Could not verify image copy');
					}
				}
			}

			if (file_exists($target) || is_link($target) || !@rename($stage, $target)) {
				throw new \RuntimeException('Could not publish the copied image directory');
			}
		}
		catch (\RuntimeException $e) {
			foreach (array_reverse($copied, true) as $path => $directory) {
				if ($directory) {
					@rmdir($path);
				}
				else {
					@unlink($path);
				}
			}
			throw $e;
		}

		return str_replace('\\', '/', $target) . '/';
	}

	public function __construct()
	{
		parent::__construct();

		$this->dBStructure = [
			'id' => 'int',
			'name' => 'text',
			'value' => 'text',
		];

		$this->tpSettings = $this->getSetting();
	}

	public function getSetting($setting_name = null, $refresh = false)
	{
		if ($refresh == false && !is_null($setting_name) && array_key_exists($setting_name, $this->tpSettings)) {
			return $this->tpSettings[$setting_name];
		}

		$settings = [];

		if (empty($setting_name)) {
			$request = $this->dB->db_query(
				'',
				'
                SELECT name, value
                FROM {db_prefix}tp_settings
                WHERE 1=1'
			);

			if ($this->dB->db_num_rows($request) > 0) {
				while ($row = $this->dB->db_fetch_assoc($request)) {
					$settings[$row['name']] = $row['value'];
				}
			}
		}
		else {
			$request = $this->dB->db_query(
				'',
				'
                SELECT value FROM {db_prefix}tp_settings
                WHERE name = {string:setting_name} LIMIT 1',
				[
					'setting_name' => $setting_name
				]
			);

			if ($this->dB->db_num_rows($request) > 0) {
				$row = $this->dB->db_fetch_assoc($request);
				$settings[$setting_name] = $row['value'];
				return $row['value'];
			}
		}

		return $settings;
	}

	public function insertSetting($settings_data)
	{
		return self::insertSQL($settings_data, $this->dBStructure, 'tp_settings');
	}

	public function updateSetting($settings_id, $settings_data)
	{
		return self::updateSQL($settings_id, $settings_data, $this->dBStructure, 'tp_settings');
	}

	public function deleteSetting($settings_id)
	{
		return self::deleteSQL($settings_id, 'tp_settings');
	}
}
