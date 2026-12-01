<?php

/**
 * Invites a user (or a future user) to a stream, on behalf of a community.
 * The invite is made AS THE COMMUNITY, so everything it carries -- labels and
 * access levels -- is checked here against the person asking, whose roles in
 * the community (Users/roles canGrant) and own access to the stream bound
 * what they can hand out.
 * @param {array} $_REQUEST
 * @param {string} [$_REQUEST.communityId] defaults to Users::communityId()
 * @param {string} $_REQUEST.publisherId The id of the stream publisher
 * @param {string} $_REQUEST.streamName The name of the stream the user will be invited to
 * @param {array} $_POST
 *  @param {string|array} [$_POST.userId] user id or an array of user ids
 *  @param {string} [$_POST.platform] platform for which xids are passed
 *  @param {string|array} [$_POST.xid] platform xid or array of platform xids
 *  @param {string} {$_POST.label} label or an array of labels, or tab-delimited string
 *  @param {string} [$_POST.identifier] identifier or an array of identifiers
 *  @param {string|array} [$_POST.addLabel] label, list of labels or tab-delimited string
 *    for adding to the publisher's contacts (the publisher must be the community)
 *  @param {string|array} [$_POST.addMyLabel] label, list of labels or tab-delimited string
 *    for adding to the community's contacts
 *  @param {string} [$_POST.readLevel] the read level to grant those who are invited
 *  @param {string} [$_POST.writeLevel] the write level to grant those who are invited
 *  @param {string} [$_POST.adminLevel] the admin level to grant those who are invited
 *	@param {string} [$_POST.displayName] the name of inviting user
 * @see Users::addLink()
 */
function Communities_invite_post()
{
	$user = Users::loggedInUser(true);
	$communityId = Q::ifset($_REQUEST, 'communityId', Users::communityId());
	$community = Users_User::fetch($communityId);
	if (!$community) {
		throw new Q_Exception("No community found with id $communityId");
	}
	$allowed = Q_Config::expect('Communities', 'community', 'canInvite');
	if (!Users::roles($communityId, $allowed)) {
		throw new Users_Exception_NotAuthorized();
	}
	$publisherId = Streams::requestedPublisherId(true);
	$streamName = Streams::requestedName(true);

	// Only options a client may choose. Never skipAccess, asUserId, html,
	// assign or newFutureUsers: those are for server-side callers.
	$r = Q::take($_POST, array(
		'readLevel', 'writeLevel', 'adminLevel', 'permissions', 'expires',
		'addLabel', 'addMyLabel', 'displayName', 'appUrl', 'alwaysSend',
		'templateName', 'dontAutoLogin', 'dontAutoAccept',
		'userId', 'xid', 'platform', 'appId', 'label', 'identifier', 'token'
	));

	if ($user->id !== $communityId) {
		$held = array_keys(Users::roles($communityId, null, array(), $user->id));
		// addMyLabel is added to the community's own contacts
		if (isset($r['addMyLabel'])) {
			$r['addMyLabel'] = Communities_invite_post_labels($r['addMyLabel']);
			Communities_invite_post_canGrant($held, $r['addMyLabel']);
		}
		// addLabel is added to the publisher's contacts, as the community
		if (isset($r['addLabel'])) {
			$r['addLabel'] = Communities_invite_post_labels($r['addLabel']);
			if ($r['addLabel'] and $publisherId !== $communityId) {
				throw new Users_Exception_NotAuthorized();
			}
			Communities_invite_post_canGrant($held, $r['addLabel']);
		}
		// Levels and permissions: no more than the person asking has
		$stream = Streams_Stream::fetch($user->id, $publisherId, $streamName, true);
		if (isset($r['readLevel']) and $r['readLevel'] !== ''
		and !$stream->testReadLevel(Streams_Stream::numericReadLevel($r['readLevel']))) {
			throw new Users_Exception_NotAuthorized();
		}
		if (isset($r['writeLevel']) and $r['writeLevel'] !== ''
		and !$stream->testWriteLevel(Streams_Stream::numericWriteLevel($r['writeLevel']))) {
			throw new Users_Exception_NotAuthorized();
		}
		if (isset($r['adminLevel']) and $r['adminLevel'] !== ''
		and !$stream->testAdminLevel(Streams_Stream::numericAdminLevel($r['adminLevel']) + 1)) {
			throw new Users_Exception_NotAuthorized();
		}
		if (!empty($r['permissions'])) {
			$have = $stream->get('permissions', array());
			foreach ((array)$r['permissions'] as $permission) {
				if (!in_array($permission, $have, true)) {
					throw new Users_Exception_NotAuthorized();
				}
			}
		}
	}

	$options = array_merge($r, array(
		'asUserId' => $communityId
	));
	Streams::$cache['invited'] = Streams::invite(
		$publisherId,
		$streamName,
		$r,
		$options
	);
}

/**
 * Labels as the plain list that both Streams::invite() and
 * Streams_Invite::accept() read the same way: a string (tab-delimited
 * allowed) or a list of non-empty strings. Maps and nested arrays are refused.
 * @return {array}
 */
function Communities_invite_post_labels($labels)
{
	if ($labels === '' or $labels === array()) {
		return array();
	}
	if (is_string($labels)) {
		$labels = explode("\t", $labels);
	}
	if (!is_array($labels) or Q::isAssociative($labels)) {
		throw new Q_Exception_WrongType(array(
			'field' => 'label',
			'type' => 'string or list of strings'
		));
	}
	$labels = array_values($labels);
	foreach ($labels as $label) {
		if (!is_string($label) or $label === '') {
			throw new Q_Exception_WrongType(array(
				'field' => 'label',
				'type' => 'string or list of strings'
			));
		}
	}
	return $labels;
}

/**
 * Throws unless one of the roles the person holds can grant every label.
 */
function Communities_invite_post_canGrant($held, $labels)
{
	if (!$labels) {
		return;
	}
	foreach ($held as $role) {
		if (Users_Label::canGrantLabel($role, $labels, false)) {
			return;
		}
	}
	throw new Users_Exception_NotAuthorized();
}
