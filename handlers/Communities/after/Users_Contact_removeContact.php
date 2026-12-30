<?php

/**
 * Someone who becomes or stops being a manager changes who may edit their profile
 */
function Communities_after_Users_Contact_removeContact($params)
{
	if ($params['userId'] !== Users::communityId()) {
		return;
	}
	$labels = Q_Config::get('Communities', 'community', 'admins', array('Users/owners', 'Users/admins'));
	if (array_intersect((array)$params['label'], $labels)) {
		foreach ((array)$params['contactUserId'] as $userId) {
			Communities::syncProfileAccess($userId);
		}
	}
}
