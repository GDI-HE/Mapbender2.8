<?php
# 
# Calculate digital terrain model
# Peter Lang
# Landesamt für Vermessung, Geoinformation und Landentwicklung
# 2020-02-03
#

require_once dirname(__FILE__)."/../../conf/altitudeProfile.conf";

# Use constants from configuration file
$imageFile = ALTITUDE_PROFILE_DTM_IMAGE_FILE;
$left = ALTITUDE_PROFILE_BBOX_MINX;
$right = ALTITUDE_PROFILE_BBOX_MAXX;
$bottom = ALTITUDE_PROFILE_BBOX_MINY;
$top = ALTITUDE_PROFILE_BBOX_MAXY;
$width_pix = ALTITUDE_PROFILE_DTM_IMAGE_FILE_WIDTH;
$height_pix = ALTITUDE_PROFILE_DTM_IMAGE_FILE_HEIGHT;

# Use frontend user input from POST
$json_unsafe = isset($_POST['xyz']) ? $_POST['xyz'] : '[]';
$array = json_decode($json_unsafe);
# Validate JSON payload and cap point count (max 20,000 points = 60,000 xyz values)
if (!is_array($array) || count($array) > 60000) {
    echo json_encode(array());
    exit;
}

$width_cor = $right - $left;
$height_cor = $top - $bottom;

# Prefer uncompressed .raw grid (built via tools/build_dtm_raw.php) for ~1ms fseek() lookups; fall back to PNG
$rawFile = preg_replace('/\.png$/i', '.raw', $imageFile);
$localRaw = dirname(__FILE__) . "/../img/hoehenprofil/" . basename($rawFile);
if (!is_readable($rawFile) && is_readable($localRaw)) {
    $rawFile = $localRaw;
}

$expectedSize = $width_pix * $height_pix;
$fp = (is_readable($rawFile) && filesize($rawFile) >= $expectedSize) ? fopen($rawFile, 'rb') : false;
$im = $fp ? null : imagecreatefrompng($imageFile);

function getrgb_x($cor)
{
    global $left, $width_cor, $width_pix;
    return ($cor - $left) * $width_pix / $width_cor;
}

function getrgb_Y($cor)
{
    global $top, $bottom, $height_cor, $height_pix;
    return $height_pix - ($cor - $bottom) * $height_pix / $height_cor;
}

function getrgb($cor_x, $cor_y)
{
    global $fp, $im, $width_pix, $height_pix;
    if (!is_numeric($cor_x) || !is_numeric($cor_y)) {
        return 0;
    }
    $x = (int) getrgb_x($cor_x);
    $y = (int) getrgb_y($cor_y);
    if ($x < 0 || $x >= $width_pix || $y < 0 || $y >= $height_pix) {
        return 0;
    }
    if ($fp) {
        # Fast path: seek directly to 1-byte pixel offset in uncompressed .raw grid
        fseek($fp, $y * $width_pix + $x);
        $byte = fread($fp, 1);
        return ($byte === false || $byte === '') ? 0 : (int) (4 * ord($byte));
    }
    # Fallback path: read from decoded PNG image
    $rgb = imagecolorat($im, $x, $y);
    return (int) (4 * $rgb);
}

$len = count($array);
for ($i = 0; $i + 1 < $len; $i = $i + 3) {
    $array[$i + 2] = getrgb($array[$i], $array[$i + 1]);
}
if ($fp) {
    fclose($fp);
}

echo json_encode($array);
?>
