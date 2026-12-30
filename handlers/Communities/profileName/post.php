<?php

/**
 * Change someone's name. People can change their own,
 * and community managers can change members' names.
 * @method post
 * @param {array} $_REQUEST
 * @param {string} $_REQUEST.userId Whose name to change
 * @param {string} $_REQUEST.fullName Split into first and last name as during registration
 */
function Communities_profileName_post()
{
	Q_Valid::nonce(true);
	$user = Users::loggedInUser(true);
	Q_Valid::requireFields(array('userId', 'fullName'), $_REQUEST, true);
	$userId = $_REQUEST['userId'];
	if (!is_string($userId) or !Communities::canEditProfile($user->id, $userId)) {
		throw new Users_Exception_NotAuthorized();
	}
	$fullName = is_string($_REQUEST['fullName']) ? trim($_REQUEST['fullName']) : '';
	if ($fullName === '' or mb_strlen($fullName) > 100) {
		throw new Q_Exception_WrongValue(array(
			'field' => 'fullName', 'range' => 'from 1 to 100 characters'
		));
	}
	$name = Streams::splitFullName($fullName);
	Streams_Internal::updateBasicStreams($userId, array(
		'firstName' => (string)$name['first'],
		'lastName' => (string)$name['last']
	), true);
	if ($userId !== $user->id) {
		Communities::syncProfileAccess($userId); // in case streams were just created
	}
	Q_Response::setSlot('name', array(
		'displayName' => Users_User::fetch($userId, true)->displayName(),
		'fullName' => trim($name['first'] . ' ' . $name['last'])
	));
}
