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
	public const IMAGE_PARENT_UNAVAILABLE = 2;
	public const IMAGE_RESTORE_CONFLICT = 3;
	public const IMAGE_DIRECTORY_INVALID_NAME = 4;

	private $dBStructure = [];
	private $tpSettings = [];

	private static function validateImageDirectoryNames(string $root, string $path): void
	{
		// The hosting provider controls the forum path. Only check folders below it.
		if (strpos($path, $root) === 0 && preg_match('~[^A-Za-z0-9_./-]~', substr($path, strlen($root)))) {
			throw new \RuntimeException('Unsupported image directory name', self::IMAGE_DIRECTORY_INVALID_NAME);
		}
	}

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

		$normalize = static function (string $path): string {
			$path = str_replace('\\', '/', $path);
			return DIRECTORY_SEPARATOR === '\\' ? strtolower($path) : $path;
		};
		$requested = $normalize($destination);
		if ($requested !== rtrim($normalize($source), '/')) {
			self::validateImageDirectoryNames(rtrim($normalize($boardDir), '/') . '/', $requested);
		}

		$source = $source === '' || preg_match('/[\x00-\x1f\x7f]/', $source) ? false : @realpath($source);
		$parent = realpath(dirname($destination));
		if ($parent === false || !is_dir($parent)) {
			throw new \RuntimeException('Image directory parent is unavailable', self::IMAGE_PARENT_UNAVAILABLE);
		}

		$target = $parent . DIRECTORY_SEPARATOR . basename($destination);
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

		self::validateImageDirectoryNames($boardPath, $targetPath);

		// Only the forum's default folder may be reused, whether selected explicitly or by clearing the field.
		$restore = $targetPath === $boardPath . 'tp-images/' && is_dir($target);
		if (!$restore && is_dir($target)) {
			throw new \RuntimeException('Image directory already exists', self::IMAGE_DIRECTORY_EXISTS);
		}

		if ((!$restore && file_exists($target)) || strpos($targetPath, $sourcePath) === 0 || strpos($sourcePath, $targetPath) === 0) {
			throw new \RuntimeException('Image directory already exists or overlaps the source');
		}

		if ($restore && !self::isResolvedPath($target, $normalize)) {
			throw new \RuntimeException('Invalid default image directory');
		}
		$stage = $restore ? $target : $parent . DIRECTORY_SEPARATOR . '.tp-images-' . bin2hex(random_bytes(12));
		if (!$restore && !@mkdir($stage, 0755)) {
			if (!is_writable($parent)) {
				throw new \RuntimeException('Image directory parent is not writable', self::IMAGE_PARENT_UNAVAILABLE);
			}
			throw new \RuntimeException('Could not create image directory');
		}
		$copied = $restore ? [] : [$stage => true];
		$pending = [];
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
				$isDirectory = $item->isDir();
				if (!$isDirectory && !$item->isFile()) {
					throw new \RuntimeException('Image directory contains a special file');
				}
				if (!$restore) {
					self::copyImageEntry($from, $to, $isDirectory, $copied);
					continue;
				}

				// Check the complete source tree before adding anything to an existing folder.
				if (is_link($to)) {
					throw new \RuntimeException($relative, self::IMAGE_RESTORE_CONFLICT);
				}
				if (!file_exists($to)) {
					$pending[$relative] = $isDirectory;
					continue;
				}
				if (!self::isResolvedPath($to, $normalize) || ($isDirectory ? !is_dir($to) : !is_file($to))) {
					throw new \RuntimeException($relative, self::IMAGE_RESTORE_CONFLICT);
				}
				if (!$isDirectory) {
					$hash = @hash_file('sha256', $from);
					if ($hash === false || $hash !== @hash_file('sha256', $to)) {
						throw new \RuntimeException($relative, self::IMAGE_RESTORE_CONFLICT);
					}
				}
			}

			foreach ($pending as $relative => $isDirectory) {
				$from = $source . DIRECTORY_SEPARATOR . $relative;
				$to = $target . DIRECTORY_SEPARATOR . $relative;
				clearstatcache(true);
				if (!self::isResolvedPath($from, $normalize) || !self::isResolvedPath(dirname($to), $normalize)) {
					throw new \RuntimeException('Image directory changed during restore');
				}
				self::copyImageEntry($from, $to, $isDirectory, $copied);
			}

			if (!$restore && (file_exists($target) || is_link($target) || !@rename($stage, $target))) {
				throw new \RuntimeException('Could not publish the copied image directory');
			}
		}
		catch (\Throwable $e) {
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

	private static function isResolvedPath(string $path, callable $normalize): bool
	{
		$resolved = realpath($path);
		return $resolved !== false && $normalize($resolved) === $normalize($path);
	}

	private static function copyImageEntry(string $from, string $to, bool $isDirectory, array &$copied): void
	{
		if ($isDirectory) {
			if (!@mkdir($to, 0755)) {
				throw new \RuntimeException('Could not create image subdirectory');
			}
			$copied[$to] = true;
			return;
		}

		// Exclusive creation also protects files added after the initial comparison.
		$input = @fopen($from, 'rb');
		if ($input === false) {
			throw new \RuntimeException('Could not read image');
		}
		try {
			$output = @fopen($to, 'xb');
			if ($output === false) {
				throw new \RuntimeException('Could not create image');
			}
			$copied[$to] = false;
			try {
				if (@stream_copy_to_stream($input, $output) === false) {
					throw new \RuntimeException('Could not copy image');
				}
			}
			finally {
				fclose($output);
			}
		}
		finally {
			fclose($input);
		}
		$hash = @hash_file('sha256', $from);
		if ($hash === false || $hash !== @hash_file('sha256', $to)) {
			throw new \RuntimeException('Could not verify image copy');
		}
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
