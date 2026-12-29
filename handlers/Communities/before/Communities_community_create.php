<?php

/**
 * Charge the credits cost of creating a community BEFORE it is created, so the
 * gate is on the server and an underfunded caller never ends up with a free
 * community. Previously the charge ran in the after-handler, after the row was
 * already saved, so a failed charge left the community created anyway.
 *
 * Skips when access is overridden or the create is covered by a quota
 * allowance (mirrors the old after-handler), and when there is no logged-in
 * user (system/seed creation, not on anyone's behalf).
 */
function Communities_before_Communities_community_create($params)
{
	$skipAccess = Q::ifset($params, 'skipAccess', false);
	$quota = Q::ifset($params, 'quota', null);
	if ($skipAccess || $quota instanceof Users_Quota) {
		return;
	}
	$user = Users::loggedInUser();
	if (!$user) {
		return;
	}
	if (!class_exists('Assets_Credits')) {
		return;
	}
	// Throws Assets_Exception_NotEnoughCredits if the user is short, which
	// aborts creation before any row is written.
	Assets_Credits::payForAction('Communities/create', array(
		'userId' => $user->id,
		'reason' => Assets::CREATED_COMMUNITY
	));
}
