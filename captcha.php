<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
    error_log('FoodGuard CAPTCHA unavailable because PHP GD is not loaded.');
    http_response_code(503);
    exit;
}

$answer = issue_registration_captcha();
$image = imagecreatetruecolor(260, 76);
if ($image === false) {
    error_log('FoodGuard could not allocate a CAPTCHA image.');
    http_response_code(503);
    exit;
}

$background = imagecolorallocate($image, 246, 251, 247);
$lineColor = imagecolorallocate($image, 165, 205, 176);
$dotColor = imagecolorallocate($image, 197, 220, 202);
$textColor = imagecolorallocate($image, 7, 92, 44);
imagefill($image, 0, 0, $background);

for ($i = 0; $i < 9; $i++) {
    imageline(
        $image,
        random_int(0, 259),
        random_int(0, 75),
        random_int(0, 259),
        random_int(0, 75),
        $lineColor
    );
}

for ($i = 0; $i < 36; $i++) {
    imagesetpixel($image, random_int(0, 259), random_int(0, 75), $dotColor);
}

for ($i = 0; $i < strlen($answer); $i++) {
    imagestring($image, 5, 24 + ($i * 34), random_int(24, 40), $answer[$i], $textColor);
}

ob_start();
$rendered = imagepng($image);
$png = ob_get_clean();
imagedestroy($image);

if (!$rendered || !is_string($png)) {
    error_log('FoodGuard failed to render a CAPTCHA image.');
    http_response_code(503);
    exit;
}

header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
echo $png;
