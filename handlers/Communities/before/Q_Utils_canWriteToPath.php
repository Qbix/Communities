<?php

/**
 * Lets community managers upload a new photo for a member.
 * Runs after the Users and Streams handlers, and only ever adds permission.
 */
function Communities_before_Q_Utils_canWriteToPath($params, &$result)
{
	if ($result) {
		return;
	}
	$user = Users::loggedInUser();
	if (!$user) {
		return;
	}
	$path = str_replace(DS, '/', $params['path']);
	$prefix = str_replace(DS, '/', APP_DIR) . '/files/' . Q::app() . '/uploads/Users/';
	if (strpos($path, '..') !== false or !Q::startsWith($path, $prefix)) {
		return;
	}
	// only the split user id, followed directly by the icon folder
	if (!preg_match('#^((?:[^/]{1,3}/)+?)icon(/|$)#', substr($path, strlen($prefix)), $matches)) {
		return;
	}
	$userId = str_replace('/', '', $matches[1]);
	if ($userId === $user->id or !Communities::canEditProfile($user->id, $userId)) {
		return;
	}
	if (!empty($params['mkdirIfMissing']) and !file_exists($params['path'])) {
		$mask = umask(Q_Config::get('Q', 'internal', 'umask', 0000));
		@mkdir($params['path'], 0777, true);
		umask($mask);
	}
	Users::$cache['user'] = $userId; // whose icon gets set after saving
	$result = true;
}
