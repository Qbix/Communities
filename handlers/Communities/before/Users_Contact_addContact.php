<?php

function Communities_before_Users_Contact_addContact($params, &$result)
{
	$userId = $params['userId'];
	$asUserId = $params['asUserId'];
	$label = $params['label'];
	$skipAccess = Q::ifset($params, 'skipAccess', false);

	if ($skipAccess) {
		$result = true;
		return;
	}

	$result = false;
	if ($asUserId === false) {
		$result = true; // the server itself, not on anyone's behalf
		return;
	}
	$asUserId = $asUserId ?: Users::loggedInUser(true)->id;

	// isCommunityId() is false for a community named after a plugin, so the
	// main community is asked for by name as well.
	if (!Users::isCommunityId($userId) && $userId !== Users::communityId()) {
		// A person's own address book is theirs to change. Anyone else's is
		// left to Users::canManageContacts(), which runs when $result is false.
		$result = ($asUserId === $userId);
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