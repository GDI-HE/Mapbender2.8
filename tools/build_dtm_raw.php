<?php
// CLI-only helper: converts the 8-bit DTM PNG into an uncompressed .raw grid for fast fseek() lookups in dtm.php.
// Skips if .raw is already up to date (pass --force to rebuild); writes via .tmp + atomic rename().
if (php_sapi_name() !== "cli") { http_response_code(403); exit("CLI only\n"); }
require_once dirname(__FILE__) . "/../conf/altitudeProfile.conf";

$localPng = dirname(__FILE__) . "/../http/img/hoehenprofil/" . basename(ALTITUDE_PROFILE_DTM_IMAGE_FILE);
$png = is_readable($localPng) ? $localPng : ALTITUDE_PROFILE_DTM_IMAGE_FILE;
$raw = preg_replace('/\.png$/i', '.raw', $png);
$w = (int) ALTITUDE_PROFILE_DTM_IMAGE_FILE_WIDTH;
$h = (int) ALTITUDE_PROFILE_DTM_IMAGE_FILE_HEIGHT;

if (!in_array("--force", $argv, true) && is_readable($raw) && filesize($raw) >= $w * $h) {
    exit("Already up to date: $raw\n");
}

@ini_set("memory_limit", "1024M");
$im = @imagecreatefrompng($png) ?: exit("Failed to read PNG: $png\n");
$tmp = $raw . ".tmp." . getmypid();
$fp = @fopen($tmp, "wb") ?: exit("Cannot write: $tmp\n");

for ($y = 0; $y < $h; $y++) {
    $row = "";
    for ($x = 0; $x < $w; $x++) $row .= chr(imagecolorat($im, $x, $y) & 0xFF);
    fwrite($fp, $row);
}
fclose($fp);
imagedestroy($im);
rename($tmp, $raw);
echo "Created $raw (" . filesize($raw) . " bytes)\n";
