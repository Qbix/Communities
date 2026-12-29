<?php

/**
 * The picture link previews show for a profile: the person's icon (usually a
 * cutout) on their own gradient, as in the profile column, made small enough
 * that WhatsApp and others show it beside the text.
 * @module Communities
 */

/**
 * @class HTTP Communities shareImage
 * Set Communities/profile/previewColor to something like "#1e1e1e" to have the
 * gradient fade into that color. Without it, it fades into white.
 * @method get
 * @param {string} $_REQUEST.userId
 */
function Communities_shareImage_response()
{
	Q_Request::requireFields(array('userId'), true);
	$user = Users_User::fetch($_REQUEST['userId'], true);

	// each app that builds a preview asks for this, so it shows where links are shared
	$userAgent = Q::ifset($_SERVER, 'HTTP_USER_AGENT', '');
	$platform = Communities_shareImage_platform($userAgent);
	$userId = $user->id;
	// hooks only: to count these, add an "after" handler for this event
	Q::event('Communities/shareImage/fetched', @compact('userId', 'platform', 'userAgent'), 'after');
	if ($platform) {
		Q::log("$userId $platform", 'shareImage');
	}

	$size = (int)Q_Config::get('Communities', 'profile', 'previewImageSize', 200);
	$size = max(50, min(1000, $size ? $size : 200));
	$relative = strstr($user->icon, 'Q/uploads/');
	$source = null;
	if ($relative and strpos($relative, '..') === false) {
		$dir = APP_WEB_DIR . DS . str_replace('/', DS, strtok($relative, '?'));
		foreach (array('1000.png', '400.png', '200.png') as $file) {
			if (file_exists($dir . DS . $file)) {
				$source = @imagecreatefrompng($dir . DS . $file);
				break;
			}
		}
	}
	if (!$source) {
		// the icon isn't stored here, so send them to wherever it is
		header('Location: ' . Q_Uri::interpolateUrl($user->icon . "/$size.png"));
		return false;
	}

	$image = imagecreatetruecolor($size, $size);
	// the image is opaque, since previews show transparent parts as white or black
	$base = Communities_shareImage_color(
		Q_Config::get('Communities', 'profile', 'previewColor', null)
	);
	imagefill($image, 0, 0, imagecolorallocate($image, $base[0], $base[1], $base[2]));
	Communities_shareImage_background($image, $size, $user->id, $base);
	imagealphablending($image, true);
	imagecopyresampled($image, $source, 0, 0, 0, 0,
		$size, $size, imagesx($source), imagesy($source));

	header('Content-Type: image/png');
	header('Cache-Control: public, max-age=86400');
	imagepng($image);
	return false;
}

/**
 * Paints the same gradient the profile column computes in columns/profile.js
 */
function Communities_shareImage_background($image, $size, $userId, $base)
{
	$params = Q_Config::get('Communities', 'profile', 'background', array());
	// an app can change the colors, or set $params to null for a plain color
	Q::event('Communities/shareImage/background', @compact('userId'), 'before', false, $params);
	if ($params === null) {
		return;
	}
	$params = array_merge(array(
		'angle' => 90, 'saturation' => 85, 'lightness' => 60,
		'shifts' => array(0, 50, 110), 'opacity' => 0.5, 'fadeTo' => 0.65
	), (array)$params);
	$colors = array();
	foreach ((array)Q::ifset($params, 'colors', array()) as $color) {
		if (preg_match('/^#([0-9a-f]{6})$/i', $color, $m)) {
			$colors[] = array_map('hexdec', str_split($m[1], 2));
		} else if (preg_match('/^hsl\(\s*([\d.]+)\s*,\s*([\d.]+)%\s*,\s*([\d.]+)%\s*\)$/i', $color, $m)) {
			$colors[] = Communities_shareImage_rgb($m[1], $m[2], $m[3]);
		}
	}
	if (!$colors) {
		$hue = Communities_shareImage_hash($userId) % 360;
		foreach ($params['shifts'] as $shift) {
			$colors[] = Communities_shareImage_rgb(
				(($hue + $shift) % 360 + 360) % 360,
				$params['saturation'], $params['lightness']
			);
		}
	}
	if (count($colors) < 2) {
		$colors[] = $colors[0];
	}
	$angle = deg2rad($params['angle']);
	$dx = sin($angle);
	$dy = -cos($angle);
	$length = $size * (abs($dx) + abs($dy));
	$last = count($colors) - 1;
	for ($y = 0; $y < $size; ++$y) {
		// fades out toward the bottom, like the mask in columns/profile.css
		$alpha = $params['opacity'] * max(0, 1 - $y / ($size * $params['fadeTo']));
		if ($alpha <= 0) {
			break;
		}
		for ($x = 0; $x < $size; ++$x) {
			$t = (($x + 0.5 - $size / 2) * $dx + ($y + 0.5 - $size / 2) * $dy) / $length + 0.5;
			$t = max(0, min(1, $t)) * $last;
			$i = min($last - 1, (int)$t);
			$f = $t - $i;
			$rgb = array();
			for ($c = 0; $c < 3; ++$c) {
				$v = $colors[$i][$c] * (1 - $f) + $colors[$i + 1][$c] * $f;
				$rgb[$c] = (int)round($base[$c] + ($v - $base[$c]) * $alpha);
			}
			imagesetpixel($image, $x, $y, ($rgb[0] << 16) | ($rgb[1] << 8) | $rgb[2]);
		}
	}
}

/**
 * Parses "#rgb" or "#rrggbb", and returns white for anything else
 */
function Communities_shareImage_color($color)
{
	if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', (string)$color, $m)) {
		$color = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
	}
	if (preg_match('/^#([0-9a-f]{6})$/i', (string)$color, $m)) {
		return array_map('hexdec', str_split($m[1], 2));
	}
	return array(255, 255, 255);
}

/**
 * The same number as String.prototype.hashCode in Q.js, for ASCII strings
 */
function Communities_shareImage_hash($string)
{
	$hash = 5381;
	for ($i = 0, $l = strlen($string); $i < $l; ++$i) {
		$c = ord($string[$i]);
		$hash = $hash % 16777216;
		$hash = (($hash << 5) - $hash) * $c + $c;
		$hash = $hash & 0xffffffff;
		if ($hash >= 0x80000000) {
			$hash -= 0x100000000;
		}
	}
	return abs($hash);
}

function Communities_shareImage_rgb($h, $s, $l)
{
	$s /= 100;
	$l /= 100;
	$a = $s * min($l, 1 - $l);
	$rgb = array();
	foreach (array(0, 8, 4) as $n) {
		$k = fmod($n + $h / 30, 12);
		$rgb[] = 255 * ($l - $a * max(-1, min($k - 3, 9 - $k, 1)));
	}
	return $rgb;
}

/**
 * Which app is building a preview, or "" if it looks like a person
 */
function Communities_shareImage_platform($userAgent)
{
	// iMessage claims to be both the Facebook and the Twitter crawler
	if (stripos($userAgent, 'facebookexternalhit') !== false
	and stripos($userAgent, 'Twitterbot') !== false) {
		return 'imessage';
	}
	$signs = array(
		'WhatsApp' => 'whatsapp', 'facebookexternalhit' => 'facebook', 'Facebot' => 'facebook',
		'Twitterbot' => 'twitter', 'LinkedInBot' => 'linkedin', 'TelegramBot' => 'telegram',
		'Slackbot' => 'slack', 'Discordbot' => 'discord', 'SkypeUriPreview' => 'skype',
		'GoogleImageProxy' => 'gmail'
	);
	foreach ($signs as $sign => $platform) {
		if (stripos($userAgent, $sign) !== false) {
			return $platform;
		}
	}
	return '';
}
