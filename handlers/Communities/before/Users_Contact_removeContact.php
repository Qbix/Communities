<?php

/**
 * Removing a contact from a community's list revokes a role, so it follows
 * the Users/roles table (canRevoke) of the person doing it. Users_Contact
 * treats $result === false as final, so every case that is not a person
 * changing a community's roles must set $result = true explicitly.
 */
function Communities_before_Users_Contact_removeContact($params, &$result)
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

	// skipAccess, because this read *computes* the authorization decision --
	// it is not a read on the caller's behalf.
	$contacts = Users_Contact::fetch($userId, null, array(
		'contactUserId' => $asUserId,
		'skipAccess' => true
	));
	foreach ($contacts as $contact) {
		if (Users_Label::canRevokeLabel($contact->label, $label, false)) {
			$result = true;
			return;
		}
	}
}
