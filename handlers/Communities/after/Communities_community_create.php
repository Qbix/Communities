<?php

function Communities_after_Communities_community_create($params)
{
	$userId = Users::loggedInUser();
    $userId = Q::ifset($userId, "id", null);
    if (!$userId) {
        return;
    }

	// The credits charge for creating a community now runs in the BEFORE hook
	// (Communities/before/Communities_community_create), so an underfunded
	// caller is stopped before the community is created rather than being
	// charged after it already exists. Nothing to do here.
}