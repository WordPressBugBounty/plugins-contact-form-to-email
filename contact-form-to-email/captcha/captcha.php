<?php
/*
PHP Captcha by Codepeople.net
http://www.codepeople.net
*/

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if (!ini_get("zlib.output_compression")) ob_clean();

header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");    

$ps_raw     = ( isset($_GET["ps"]) && is_string($_GET["ps"]) ) ? sanitize_key( wp_unslash($_GET["ps"]) ) : '';
$bcolor_raw = ( isset($_GET["bcolor"]) && is_string($_GET["bcolor"]) && $_GET["bcolor"] !== '' ) ? $_GET["bcolor"] : "FFFFFF";
$border_raw = ( isset($_GET["border"]) && is_string($_GET["border"]) && $_GET["border"] !== '' ) ? $_GET["border"] : "000000";

// Configuration with enforced lower and upper bounds
$raw_width        = ( isset($_GET["width"]) && is_numeric($_GET["width"]) ) ? intval($_GET["width"]) : 180;
$raw_height       = ( isset($_GET["height"]) && is_numeric($_GET["height"]) ) ? intval($_GET["height"]) : 60;
$raw_letter_count = ( isset($_GET["letter_count"]) && is_numeric($_GET["letter_count"]) ) ? intval($_GET["letter_count"]) : 5;
$raw_min_size     = ( isset($_GET["min_size"]) && is_numeric($_GET["min_size"]) ) ? intval($_GET["min_size"]) : 35;
$raw_max_size     = ( isset($_GET["max_size"]) && is_numeric($_GET["max_size"]) ) ? intval($_GET["max_size"]) : 45;
$raw_noise        = ( isset($_GET["noise"]) && is_numeric($_GET["noise"]) ) ? intval($_GET["noise"]) : 200;
$raw_noiselength  = ( isset($_GET["noiselength"]) && is_numeric($_GET["noiselength"]) ) ? intval($_GET["noiselength"]) : 5;

$imgX         = max( 60, min( $raw_width > 0 ? $raw_width : 180, 800 ) );
$imgY         = max( 30, min( $raw_height > 0 ? $raw_height : 60, 600 ) );
$letter_count = max( 4, min( $raw_letter_count > 0 ? $raw_letter_count : 5, 20 ) );
$min_size     = max( 10, min( $raw_min_size > 0 ? $raw_min_size : 35, 200 ) );
$max_size     = max( $min_size, min( $raw_max_size > 0 ? $raw_max_size : 45, 200 ) );
$noise        = max( 50, min( $raw_noise, 5000 ) );
$noiselength  = max( 1, min( $raw_noiselength > 0 ? $raw_noiselength : 5, 50 ) );

$bcolor = cpcff_decodeColor($bcolor_raw);
$border = cpcff_decodeColor($border_raw);

function cpcff_decodeColor($hexcolor)
{
   $color = hexdec( preg_replace( '/[^0-9a-fA-F]/', '', (string) $hexcolor ) );
   $c["b"] = $color % 256;
   $color = (int) floor( $color / 256 );
   $c["g"] = $color % 256;
   $color = (int) floor( $color / 256 );
   $c["r"] = $color % 256;
   return $c;
}

function cpcff_similarColors($c1, $c2)
{
   return sqrt( pow($c1["r"]-$c2["r"],2) + pow($c1["g"]-$c2["g"],2) + pow($c1["b"]-$c2["b"],2)) < 125;
}

if (function_exists('session_start')) @session_start();

$str = "";
for ($i = 0; $i < $letter_count; $i++) {
	 $str .= chr(wp_rand(97, 122))." ";
}
$captcha_code = str_replace(" ", "", $str);
$_SESSION['rand_code'.$ps_raw] = $captcha_code;

$uidt = function_exists('wp_generate_password')
    ? strtolower( wp_generate_password( 16, false, false ) )
    : bin2hex( random_bytes( 8 ) );
$cookie_name = 'rand_code' . $ps_raw;
$cookie_ttl  = 1800; // Match the 30-minute transient lifetime
set_transient( "cpeople-captcha-" . $uidt, $captcha_code, $cookie_ttl );

$is_secure = function_exists('is_ssl') ? is_ssl() : false;
if ( defined('PHP_VERSION_ID') && PHP_VERSION_ID >= 70300 ) {
    setcookie( $cookie_name, $uidt, array(
        'expires'  => time() + $cookie_ttl,
        'path'     => '/',
        'secure'   => $is_secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ) );
} else {
    setcookie( $cookie_name, $uidt, time() + $cookie_ttl, '/; samesite=Lax', '', $is_secure, true );
}

if (!function_exists('imagecreatetruecolor'))
{
    header("Content-type: image/png");
    readfile( dirname( __FILE__ ) . "/no-gd-library.png");
    exit;
}

$font_param = ( isset($_GET["font"]) && is_string($_GET["font"]) ) ? $_GET["font"] : '';
switch ($font_param) {
    case "font-2.ttf":
    case "font2":
        $selected_font = "font-2.ttf";
        break;
    case "font-3.ttf":
    case "font3":
        $selected_font = "font-3.ttf";
        break;
    case "font-4.ttf":
    case "font4":
        $selected_font = "font-4.ttf";
        break;               
    default:
        $selected_font = "font-1.ttf";    
}

$font = dirname( __FILE__ ) . "/". $selected_font;

// 1. Create Image and Colors
$image = imagecreatetruecolor($imgX, $imgY);
imagealphablending($image, true);
imagesavealpha($image, true);

$bgColor = imagecolorallocate($image, $bcolor['r'], $bcolor['g'], $bcolor['b']);
$borderColor = imagecolorallocate($image, $border['r'], $border['g'], $border['b']);
imagefill($image, 0, 0, $bgColor);

// 1. Setup Margins
$leftPadding = 15;  // Explicit safe zone for the first character
$rightPadding = 15; // Safe zone for the last character
$availableWidth = $imgX - ($leftPadding + $rightPadding);

$charArray = str_split($str);
$totalChars = count($charArray);
$cellWidth = $availableWidth / $totalChars;

// 2. Decorative Background Noise
for ($i = 0; $i < 6; $i++) {
    $shapeAlpha = imagecolorallocatealpha($image, wp_rand(220, 245), wp_rand(220, 245), wp_rand(220, 245), 90);
    imagefilledellipse($image, wp_rand(0, $imgX), wp_rand(0, $imgY), wp_rand(20, $imgX), wp_rand(20, $imgY), $shapeAlpha);
}

// 3. Render Characters with Safe Positioning
foreach ($charArray as $i => $char) {
    $fontSize = wp_rand($min_size, $max_size);
    $angle = wp_rand(-10, 10);
    
    $bbox = imagettfbbox($fontSize, $angle, $font, $char);
    
    // Calculate dimensions from bounding box
    $charWidth = abs($bbox[4] - $bbox[0]);
    $charHeight = abs($bbox[5] - $bbox[1]);

    // X = Base padding + (index * cell width) + centering within that cell
    $x = $leftPadding + ($i * $cellWidth) + ($cellWidth - $charWidth) / 2;
    
    // Y = Centered vertically with a slight random jitter for modern feel
    $y = ($imgY / 2) + ($charHeight / 2) - wp_rand(-2, 2);

    $textColor = imagecolorallocatealpha($image, wp_rand(40, 70), wp_rand(40, 70), wp_rand(80, 110), 0);
    
    imagettftext($image, $fontSize, $angle, (int) round($x), (int) round($y), $textColor, $font, $char);
}

// 4. Fine Grain Noise
for ($i = 0; $i < $noise; $i++) {
    $noiseColor = imagecolorallocatealpha($image, 80, 80, 80, wp_rand(90, 110));
    $x1 = wp_rand(0, $imgX);
    $y1 = wp_rand(0, $imgY);
    // Using noiselength to define the sprawl of the noise dots/lines
    imageline($image, $x1, $y1, $x1 + wp_rand(1, $noiselength), $y1 + wp_rand(1, $noiselength), $noiseColor);
}

// 5. Border and Output
imagerectangle($image, 0, 0, $imgX - 1, $imgY - 1, $borderColor);

header('Content-Type: image/png');
imagepng($image);
imagedestroy($image);
exit;
?>
