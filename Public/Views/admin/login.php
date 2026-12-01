<?php

use Yaxun\Core\Auth\Authenticator;
use Yaxun\Core\Auth\AuthRepository;
use Yaxun\Core\Http\RequestManager;
use Yaxun\Core\Util\NetworkUtils;
use Yaxun\Domain\Security\BlocklistService;

// Branding (logo, video de fondo y textos configurables desde Ajustes -> Branding).
$rLoginVideo      = \Yaxun\Domain\Branding\BrandingService::sanitizeAssetUrl((string) \Yaxun\Domain\Branding\BrandingService::get('login_video', ''));
$rLoginVideoWebm  = \Yaxun\Domain\Branding\BrandingService::sanitizeAssetUrl((string) \Yaxun\Domain\Branding\BrandingService::get('login_video_webm', ''));
$rLoginImage      = \Yaxun\Domain\Branding\BrandingService::sanitizeAssetUrl((string) \Yaxun\Domain\Branding\BrandingService::get('login_image', ''));

include 'functions.php';

if (file_exists(TMP_PATH . '.migration.first')) {
    header('Location: setup');
}

if (!isset($_SESSION['hash'])) {
    \Yaxun\Core\Security\RequestSecurity::startSecureSession();

    // Bypass reCAPTCHA on rescue/setup access codes so admins can always get in.
    if (($rBypassRecaptcha = in_array(AuthRepository::getCurrentCode(), array('setup', 'rescue')))) {
        $rSettings['recaptcha_enable'] = false;
    }

    $rIP = NetworkUtils::getUserIP();

    if (0 < intval($rSettings['login_flood'])) {
        $db->query("SELECT COUNT(`id`) AS `count` FROM `login_logs` WHERE `status` = 'INVALID_LOGIN' AND `login_ip` = ? AND `date` >= (UNIX_TIMESTAMP() - 86400);", $rIP);

        if ($db->num_rows() == 1 && intval($db->get_row()['count']) >= intval($rSettings['login_flood'])) {
            BlocklistService::blockIP(array('ip' => $rIP, 'notes' => 'LOGIN FLOOD ATTACK'));

            exit();
        }
    }

    if (isset(RequestManager::getAll()['login'])) {
        $rReturn = Authenticator::login(RequestManager::getAll(), $rBypassRecaptcha);
        $_STATUS = $rReturn['status'];

        if ($_STATUS == STATUS_SUCCESS) {
            \Yaxun\Core\Security\RequestSecurity::regenerateSession();

            if (AuthRepository::getCurrentCode() == 'setup') {
                header('Location: codes');

                exit();
            }

            $rRawRef = RequestManager::getAll()['referrer'] ?? '';
            if (strlen((string) $rRawRef) > 0) {
                $rReferer = \Yaxun\Core\Security\RequestSecurity::sanitizePageSlug((string) $rRawRef, 'dashboard');
                if (substr($rReferer, 0, 6) == 'logout') {
                    $rReferer = 'dashboard';
                }

                header('Location: ' . $rReferer);

                exit();
            }

            header('Location: dashboard');

            exit();
        }
    }
?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="utf-8">
        <title data-id="login"><?= htmlspecialchars(\Yaxun\Domain\Branding\BrandingService::panelName(), ENT_QUOTES); ?> | <?= $language::get('login') ?></title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="shortcut icon" href="<?= htmlspecialchars(\Yaxun\Domain\Branding\BrandingService::asset('favicon', 'admin'), ENT_QUOTES); ?>">
        <link href="assets/css/icons.css" rel="stylesheet">
        <?php if (isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1): ?>
            <link href="assets/css/bootstrap.dark.css" rel="stylesheet">
            <link href="assets/css/app.dark.css" rel="stylesheet">
        <?php else: ?>
            <link href="assets/css/bootstrap.css" rel="stylesheet">
            <link href="assets/css/app.css" rel="stylesheet">
        <?php endif; ?>

        <link href="assets/css/extra.css" rel="stylesheet">

        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body,
            html {
                height: 100%;
                overflow: hidden;
            }

            .login-container {
                display: flex;
                height: 100vh;
                width: 100vw;
            }

            .video-section {
                width: 63%;
                height: 100%;
                position: relative;
                overflow: hidden;
            }

            .background-video {
                position: absolute;
                top: 45%;
                left: 50%;
                min-width: 100%;
                min-height: 100%;
                width: auto;
                height: auto;
                z-index: 1;
                transform: translateX(-50%) translateY(-50%);
                background-size: cover;
            }

            .video-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: linear-gradient(135deg, rgba(0, 0, 0, 0.3) 0%, rgba(0, 0, 0, 0.6) 100%);
                z-index: 0;
            }

            .login-section {
                width: 37%;
                height: 100%;
                display: flex;
                flex-direction: column;
                position: relative;
            }

            .login-content {
                flex: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 40px;
                background: <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#1a1d29' : '#ffffff' ?>;
            }

            .login-form-wrapper {
                width: 100%;
                max-width: 565px;
            }

            .logo-section {
                text-align: center;
                margin-bottom: 40px;
            }

            .logo-section img {
                height: 80px;
                margin-bottom: 20px;
            }

            .login-title {
                font-size: 28px;
                font-weight: 600;
                margin-bottom: 10px;
                color: <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#ffffff' : '#2c3e50' ?>;
            }

            .login-subtitle {
                color: <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#8b93a7' : '#7c8db0' ?>;
                margin-bottom: 30px;
            }

            .login-form .card {
                border: none;
                box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
                border-radius: 15px;
                overflow: hidden;
            }

            .login-form .card-body {
                padding: 40px;
                background: <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#252a3d' : '#ffffff' ?>;
            }

            .login-form .form-control {
                border-radius: 10px;
                padding: 15px 20px;
                font-size: 14px;
                border: 2px solid <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#3a4157' : '#e8ecf4' ?>;
                background: <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#1e2139' : '#f8f9fa' ?>;
                transition: all 0.3s ease;
            }

            .login-form .form-control:focus {
                border-color: <?= isset($_COOKIE['hue']) && !empty($_COOKIE['hue']) && isset($rHues[$_COOKIE['hue']]) ? $rHues[$_COOKIE['hue']] : '#4fc3f7' ?>;
                box-shadow: 0 0 0 0.2rem <?= isset($_COOKIE['hue']) && !empty($_COOKIE['hue']) && isset($rHues[$_COOKIE['hue']]) ? $rHues[$_COOKIE['hue']] . '40' : '#4fc3f740' ?>;
            }

            .login-form label {
                font-weight: 600;
                margin-bottom: 8px;
                color: <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#ffffff' : '#2c3e50' ?>;
            }

            .login-btn {
                border-radius: 10px;
                padding: 15px;
                font-size: 16px;
                font-weight: 600;
                border: none;
                width: 100%;
                transition: all 0.3s ease;
                background: linear-gradient(135deg, <?= isset($_COOKIE['hue']) && !empty($_COOKIE['hue']) && isset($rHues[$_COOKIE['hue']]) ? $rHues[$_COOKIE['hue']] . ', ' . $rHues[$_COOKIE['hue']] . 'cc' : '#4fc3f7, #4fc3f7cc' ?>);
            }

            .login-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            }

            .alert {
                border-radius: 10px;
                border: none;
                padding: 15px 20px;
                margin-bottom: 25px;
            }

            .g-recaptcha {
                display: flex;
                justify-content: center;
                margin: 20px 0;
            }

            .login-footer {
                background: <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#252a3d' : '#f8f9fa' ?>;
                padding: 20px 40px;
                border-top: 1px solid <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#3a4157' : '#e8ecf4' ?>;
                text-align: center;
                color: <?= isset($_COOKIE['theme']) && $_COOKIE['theme'] == 1 ? '#8b93a7' : '#7c8db0' ?>;
                font-size: 14px;
            }

            @media (max-width: 992px) {
                .login-container {
                    flex-direction: column;
                }

                .video-section {
                    display: none;
                }

                .login-section {
                    width: 100%;
                }

                .login-content {
                    padding: 20px;
                }

                .login-form .card-body {
                    padding: 30px;
                }
            }

            @media (max-width: 576px) {
                .login-content {
                    padding: 15px;
                }

                .login-form .card-body {
                    padding: 20px;
                }

                .login-footer {
                    padding: 15px 20px;
                }
            }
        </style>
    </head>

    <body>
        <div class="login-container">
            <div class="video-section">
                <?php if ($rLoginVideo !== '') :
                    $rLoginVideoMime = preg_match('/\.webm(?:[?#].*)?$/i', $rLoginVideo) ? 'video/webm' : 'video/mp4';
                ?>
                    <video class="background-video" autoplay muted loop>
                        <source src="<?= htmlspecialchars($rLoginVideo, ENT_QUOTES); ?>" type="<?= $rLoginVideoMime; ?>">
<?php if ($rLoginVideoWebm !== '') : ?>
                        <source src="<?= htmlspecialchars($rLoginVideoWebm, ENT_QUOTES); ?>" type="video/webm">
<?php endif; ?>
                    </video>
<?php elseif ($rLoginImage !== '') : ?>
                    <img class="background-video" src="<?= htmlspecialchars($rLoginImage, ENT_QUOTES); ?>" alt="">
<?php endif; ?>
                <div class="video-overlay"></div>
            </div>
            <div class="login-section">
                <div class="login-content">
                    <div class="login-form-wrapper">
                        <div class="logo-section">
                            <img src="<?= htmlspecialchars(\Yaxun\Domain\Branding\BrandingService::asset('logo_login'), ENT_QUOTES); ?>" alt="<?= htmlspecialchars(\Yaxun\Domain\Branding\BrandingService::panelName(), ENT_QUOTES); ?> Logo">
                            <div class="login-title"><?= htmlspecialchars(\Yaxun\Domain\Branding\BrandingService::loginTitle(), ENT_QUOTES); ?></div>
                            <div class="login-subtitle"><?= htmlspecialchars(\Yaxun\Domain\Branding\BrandingService::loginSubtitle(), ENT_QUOTES); ?></div>
                        </div>
                        <?php if (isset($_STATUS)): ?>
                            <?php switch ($_STATUS):
                                case STATUS_FAILURE: ?>
                                    <div class="alert alert-danger alert-dismissible bg-danger text-white border-0 fade show" role="alert">
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                        <?= $language::get('login_message_1') ?>
                                    </div>
                                    <?php break; ?>
                                <?php
                                case STATUS_INVALID_CODE: ?>
                                    <div class="alert alert-danger alert-dismissible bg-danger text-white border-0 fade show" role="alert">
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                        <?= $language::get('login_message_2') ?>
                                    </div>
                                    <?php break; ?>
                                <?php
                                case STATUS_NOT_ADMIN: ?>
                                    <div class="alert alert-danger alert-dismissible bg-danger text-white border-0 fade show" role="alert">
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                        <?= $language::get('login_message_3') ?>
                                    </div>
                                    <?php break; ?>
                                <?php
                                case STATUS_DISABLED: ?>
                                    <div class="alert alert-danger alert-dismissible bg-danger text-white border-0 fade show" role="alert">
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                        <?= $language::get('login_message_4') ?>
                                    </div>
                                    <?php break; ?>
                                <?php
                                case STATUS_INVALID_CAPTCHA: ?>
                                    <div class="alert alert-danger alert-dismissible bg-danger text-white border-0 fade show" role="alert">
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                        <?= $language::get('login_message_5') ?>
                                    </div>
                            <?php endswitch; ?>
                        <?php endif; ?>
                        <form action="./login" method="POST" data-parsley-validate class="login-form">
                            <div class="card">
                                <div class="card-body">
                                    <input type="hidden" name="referrer" value="<?= htmlspecialchars(RequestManager::getAll()['referrer'] ?? '') ?>">

                                    <div class="form-group mb-3" id="username_group">
                                        <label for="username"><?= $language::get('username') ?></label>
                                        <input class="form-control" autocomplete="off" type="text" id="username" name="username" required
                                            data-parsley-trigger="change" placeholder="<?= $language::get('enter_your_username') ?>">
                                    </div>

                                    <div class="form-group mb-3">
                                        <label for="password"><?= $language::get('password') ?></label>
                                        <input class="form-control" autocomplete="off" type="password" required
                                            data-parsley-trigger="change" id="password" name="password"
                                            placeholder="<?= $language::get('enter_your_password') ?>">
                                    </div>

                                    <?php if ($rSettings['recaptcha_enable'] ?? false): ?>
                                        <div class="text-center">
                                            <div class="g-recaptcha" data-callback="recaptchaCallback"
                                                data-expired-callback="recaptchaExpired"
                                                id="verification" data-sitekey="<?= $rSettings['recaptcha_v2_site_key'] ?>"></div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="form-group mb-0 mt-4">
                                        <button class="login-btn" type="submit" id="login_button" name="login"
                                            <?= ($rSettings['recaptcha_enable'] ?? false) ? 'disabled' : '' ?>>
                                            <?= $language::get('login') ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="login-footer">
                    <div><?php $rFooter = trim((string) \Yaxun\Domain\Branding\BrandingService::get('footer_text', '')); echo $rFooter !== '' ? htmlspecialchars($rFooter, ENT_QUOTES) : '&copy; ' . date('Y') . ' ' . htmlspecialchars(\Yaxun\Domain\Branding\BrandingService::panelName(), ENT_QUOTES) . ' Admin Panel. All rights reserved.'; ?></div>
                </div>
            </div>
        </div>
        <script src="assets/js/vendor.min.js"></script>
        <script src="assets/libs/parsleyjs/parsley.min.js"></script>
        <script src="assets/js/app.min.js"></script>

        <?php if ($rSettings['recaptcha_enable'] ?? false): ?>
            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
            <script>
                function recaptchaCallback() {
                    var b = document.getElementById('login_button');
                    if (b) b.disabled = false;
                }
                function recaptchaExpired() {
                    var b = document.getElementById('login_button');
                    if (b) b.disabled = true;
                }
            </script>
        <?php endif; ?>
    </body>

    </html>
<?php
} else {
    header('Location: dashboard');

    exit();
}
?>