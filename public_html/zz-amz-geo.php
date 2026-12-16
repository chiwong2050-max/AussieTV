<?php
/**
 * amazon-geo-20261118: uncached country hint for the Amazon geo-switch block.
 * Used only if /cdn-cgi/trace is unavailable. No secrets.
 * Undo: /root/bk/amazon-geo-20261118/UNDO.sh
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('CDN-Cache-Control: no-store');
header('Cloudflare-CDN-Cache-Control: no-store');
header('Pragma: no-cache');

$cc = strtoupper((string) ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''));
if (!preg_match('/^[A-Z]{2}$/', $cc) || $cc === 'XX' || $cc === 'T1') {
	$cc = '';
	$ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
	if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
		if (function_exists('geoip_country_code_by_name')) {
			$g = @geoip_country_code_by_name($ip);
			if (is_string($g) && preg_match('/^[A-Z]{2}$/', strtoupper($g))) {
				$cc = strtoupper($g);
			}
		}
	}
}

echo json_encode(array('c' => $cc), JSON_UNESCAPED_SLASHES);
