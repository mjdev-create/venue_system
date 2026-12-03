<?php
/**
 * php/includes/captcha.php
 * -------------------------------------------------------------
 * Own CAPTCHA using PHP's GD image library — no external API,
 * no third-party keys, nothing to explain away as "someone else's
 * black box" during the demo.
 *
 * Used on: Registration, Login, Forgot Password (handout requires
 * CAPTCHA on these 3 forms).
 *
 * generateCaptcha() creates a random string, stores its value in
 * the session, and returns a PNG image (data URI) of that string
 * drawn with noise lines/dots so it resists simple OCR.
 *
 * verifyCaptcha() compares the submitted answer (case-insensitive)
 * against the session value, then immediately clears it so the
 * same CAPTCHA image can never be reused for a second attempt.
 * -------------------------------------------------------------
 */

declare(strict_types=1);

/**
 * Generates a CAPTCHA, stores the answer in $_SESSION[$sessionKey],
 * and returns a base64 PNG data URI ready to drop into an <img src="">.
 */
function generateCaptcha(string $sessionKey = 'captcha_code'): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I to avoid confusion
    $code = '';
    for ($i = 0; $i < CAPTCHA_LENGTH; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }

    $_SESSION[$sessionKey] = $code;

    $width  = 160;
    $height = 56;
    $image  = imagecreatetruecolor($width, $height);

    $bg     = imagecolorallocate($image, 245, 247, 250);
    $textC1 = imagecolorallocate($image, 40, 48, 70);
    $textC2 = imagecolorallocate($image, 90, 100, 140);
    $noiseC = imagecolorallocate($image, 200, 205, 220);

    imagefilledrectangle($image, 0, 0, $width, $height, $bg);

    // Noise lines
    for ($i = 0; $i < 6; $i++) {
        imageline(
            $image,
            random_int(0, $width), random_int(0, $height),
            random_int(0, $width), random_int(0, $height),
            $noiseC
        );
    }

    // Noise dots
    for ($i = 0; $i < 80; $i++) {
        imagesetpixel($image, random_int(0, $width - 1), random_int(0, $height - 1), $noiseC);
    }

    // Draw each character with slight rotation/offset
    $fontSize = 6;
    $x = 14;
    foreach (str_split($code) as $i => $char) {
        $color = $i % 2 === 0 ? $textC1 : $textC2;
        $y = random_int(14, 24);
        imagestring($image, $fontSize, $x, $y, $char, $color);
        $x += 22;
    }

    ob_start();
    imagepng($image);
    $imageData = ob_get_clean();
    imagedestroy($image);

    return 'data:image/png;base64,' . base64_encode($imageData);
}

/**
 * Verifies the user's typed CAPTCHA answer against the session value.
 * Always clears the session value afterward — a CAPTCHA can only be
 * attempted once, win or lose, which blocks automated retry loops.
 */
function verifyCaptcha(string $submitted, string $sessionKey = 'captcha_code'): bool
{
    $expected = $_SESSION[$sessionKey] ?? null;
    unset($_SESSION[$sessionKey]);

    if ($expected === null) {
        return false;
    }

    return hash_equals(strtoupper($expected), strtoupper(trim($submitted)));
}
