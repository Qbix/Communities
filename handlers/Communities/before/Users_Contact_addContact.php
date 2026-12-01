<?php

/**
 * Adding a contact to a community's list grants a role, so it follows the
 * Users/roles table (canGrant) of the person doing it. Users_Contact treats
 * $result === false as final, so every case that is not a person changing a
 * community's roles must set $result = true explicitly.
 */
function Communities_before_Users_Contact_addContact($params, &$result)
{
	$userId = $params['userId'];
	$asUserId = Q::ifset($params, 'asUserId', null);
	$label = $params['label'];
	$skipAccess = Q::ifset($params, 'skipAccess', false);

	// The app itself (skipAccess, or asUserId === false), a person's own
	// contacts, or a community acting on its own list.
	if ($skipAccess
	or $asUserId === false
	or !Users::isCommunityId($userId)
	or $asUserId === $userId) {
		$result = true;
		return;
	}

	$result = false;
	$asUserId = $asUserId ?: Users::loggedInUser(true)->id;
	if ($asUserId === $userId) {
		$result = true;
		return;
	}

	$contacts = Users_Contact::fetch($userId, null, array(
		'contactUserId' => $asUserId,
		'skipAccess' => true
	));
	foreach ($contacts as $contact) {
		if (Users_Label::canGrantLabel($contact->label, $label, false)) {
			$result = true;
			return;
		}
	}
}
