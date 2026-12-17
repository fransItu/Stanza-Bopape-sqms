<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Stanza Bopape CHC - Global Functions
|--------------------------------------------------------------------------
|
| Shared application helpers, navigation, page header and footer.
|
| IMPORTANT:
| current_user() remains in includes/auth.php.
| Do NOT define current_user() in this file.
|
|--------------------------------------------------------------------------
*/


/* =========================================================================
   BASIC HELPERS
   ========================================================================= */

function e(?string $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function app_url(string $path = ''): string
{
    $base = rtrim(
        $_ENV['APP_URL'] ?? '/stanza-bopape-sqms',
        '/'
    );

    if ($path === '') {
        return $base;
    }

    return $base . '/' . ltrim($path, '/');
}


function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}


/* =========================================================================
   FLASH MESSAGES
   ========================================================================= */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        $type,
        $message
    ];
}


function flashes(): string
{
    $out = '';

    foreach ($_SESSION['flash'] ?? [] as $item) {

        $type = e($item[0] ?? 'info');
        $message = e($item[1] ?? '');

        $out .= '
            <div class="alert alert-' . $type . '" role="alert">
                <span class="alert-message">' . $message . '</span>
            </div>
        ';
    }

    unset($_SESSION['flash']);

    return $out;
}


/* =========================================================================
   AUDIT LOGGING
   ========================================================================= */

function audit(
    string $action,
    ?string $entity = null,
    ?int $entityId = null
): void {

    try {

        $uid = $_SESSION['user']['id'] ?? null;
        $ip  = $_SERVER['REMOTE_ADDR'] ?? null;

        $stmt = db()->prepare(
            "INSERT INTO audit_logs
            (
                user_id,
                action,
                entity_type,
                entity_id,
                ip_address
            )
            VALUES (?, ?, ?, ?, ?)"
        );

        if ($stmt) {

            $stmt->bind_param(
                "issis",
                $uid,
                $action,
                $entity,
                $entityId,
                $ip
            );

            $stmt->execute();
            $stmt->close();
        }

    } catch (Throwable $e) {

        /*
        | Audit logging should never break the main application.
        */
    }
}


/* =========================================================================
   NAVIGATION HELPERS
   ========================================================================= */

function current_page(): string
{
    return basename($_SERVER['PHP_SELF'] ?? '');
}


function current_directory(): string
{
    return basename(
        dirname($_SERVER['PHP_SELF'] ?? '')
    );
}


function nav_is_active(
    string $directory = '',
    string $page = ''
): string {

    $currentDirectory = current_directory();
    $currentPage      = current_page();

    if ($directory !== '' && $page !== '') {

        return (
            $currentDirectory === $directory &&
            $currentPage === $page
        )
            ? 'active'
            : '';
    }

    if ($directory !== '') {

        return $currentDirectory === $directory
            ? 'active'
            : '';
    }

    if ($page !== '') {

        return $currentPage === $page
            ? 'active'
            : '';
    }

    return '';
}


function user_display_name(?array $user): string
{
    if (!$user) {
        return 'Guest';
    }

    $name =
        $user['full_name']
        ?? $user['name']
        ?? $user['username']
        ?? 'User';

    return trim((string) $name);
}


function user_initials(?array $user): string
{
    $name = user_display_name($user);

    if ($name === 'Guest' || $name === 'User') {
        return 'U';
    }

    $parts = preg_split('/\s+/', trim($name));

    if (!$parts) {
        return strtoupper(substr($name, 0, 1));
    }

    if (count($parts) === 1) {
        return strtoupper(
            substr($parts[0], 0, 2)
        );
    }

    return strtoupper(
        substr($parts[0], 0, 1) .
        substr($parts[count($parts) - 1], 0, 1)
    );
}


function role_display_name(?string $role): string
{
    return match ($role) {

        'admin' =>
            'System Administrator',

        'receptionist' =>
            'Reception',

        'staff' =>
            'Healthcare Staff',

        'facility_manager' =>
            'Facility Manager',

        'patient' =>
            'Patient',

        default =>
            ucwords(
                str_replace(
                    '_',
                    ' ',
                    (string) $role
                )
            )
    };
}


/* =========================================================================
   PAGE HEADER
   ========================================================================= */

function page_header(
    string $title = 'Stanza Bopape CHC'
): void {

    $u = $_SESSION['user'] ?? null;

    $role = $u['role'] ?? '';

    $displayName = user_display_name($u);

    $initials = user_initials($u);

    $roleName = role_display_name($role);

    $homeActive =
        current_page() === 'index.php'
        && current_directory() === 'stanza-bopape-sqms';

    ?>
<!doctype html>

<html lang="en">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="theme-color"
        content="#0b6b3a"
    >

    <meta
        name="description"
        content="Stanza Bopape Community Health Centre Smart Patient and Queue Management System"
    >

    <title>
        <?= e($title) ?> | Stanza Bopape CHC
    </title>

    <link
        rel="manifest"
        href="<?= e(app_url('manifest.json')) ?>"
    >

    <link
        rel="stylesheet"
        href="<?= e(app_url('assets/css/app.css')) ?>"
    >

    <style>

        /* ================================================================
           PROFESSIONAL HEALTHCARE NAVBAR
           ================================================================ */

        :root {

            --nav-primary: #0b6b3a;
            --nav-primary-dark: #07542d;
            --nav-accent: #1a8f55;

            --nav-text: #17211b;
            --nav-muted: #66736b;

            --nav-border: #e4e9e6;

            --nav-bg: rgba(255, 255, 255, .97);

            --nav-hover: #f1f7f3;

            --nav-active-bg: #e8f5ed;

            --nav-shadow:
                0 8px 30px rgba(16, 42, 28, .08);

            --nav-radius: 14px;
        }


        /* ---------------------------------------------------------------
           HEADER
           --------------------------------------------------------------- */

        .site-header {

            position: sticky;

            top: 0;

            z-index: 1000;

            background:
                var(--nav-bg);

            border-bottom:
                1px solid var(--nav-border);

            box-shadow:
                var(--nav-shadow);

            backdrop-filter:
                blur(14px);

            -webkit-backdrop-filter:
                blur(14px);
        }


        .header-inner {

            min-height: 78px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 24px;
        }


        /* ---------------------------------------------------------------
           BRAND
           --------------------------------------------------------------- */

        .brand {

            display: flex;

            align-items: center;

            gap: 13px;

            min-width: 0;

            text-decoration: none;

            color: inherit;

            flex-shrink: 0;
        }


        .brand-logo {

            width: 48px;

            height: 48px;

            object-fit: contain;

            flex-shrink: 0;
        }


        .brand-title {

            display: flex;

            flex-direction: column;

            gap: 3px;

            min-width: 0;
        }


        .brand-title strong {

            color: var(--nav-text);

            font-size: 14px;

            font-weight: 750;

            line-height: 1.25;

            letter-spacing: -.15px;
        }


        .brand-title small {

            color: var(--nav-muted);

            font-size: 11px;

            line-height: 1.3;
        }


        /* ---------------------------------------------------------------
           MAIN NAVIGATION
           --------------------------------------------------------------- */

        .main-nav {

            display: flex;

            align-items: center;

            justify-content: flex-end;

            gap: 5px;

            flex: 1;
        }


        .main-nav-link {

            position: relative;

            display: inline-flex;

            align-items: center;

            gap: 8px;

            min-height: 42px;

            padding: 0 13px;

            border-radius: 10px;

            color: var(--nav-muted);

            text-decoration: none;

            font-size: 13px;

            font-weight: 650;

            white-space: nowrap;

            transition:
                background .18s ease,
                color .18s ease,
                transform .18s ease;
        }


        .main-nav-link:hover {

            color: var(--nav-primary);

            background:
                var(--nav-hover);

            text-decoration: none;

            transform:
                translateY(-1px);
        }


        .main-nav-link.active {

            color:
                var(--nav-primary);

            background:
                var(--nav-active-bg);
        }


        .main-nav-link.active::after {

            content: '';

            position: absolute;

            left: 13px;

            right: 13px;

            bottom: 4px;

            height: 2px;

            border-radius: 99px;

            background:
                var(--nav-primary);
        }


        .nav-icon {

            width: 18px;

            height: 18px;

            display: inline-flex;

            align-items: center;

            justify-content: center;

            font-size: 16px;

            line-height: 1;
        }


        /* ---------------------------------------------------------------
           THEME TOGGLE
           --------------------------------------------------------------- */

        .theme-toggle {

            min-height: 40px;

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            padding: 0 12px;

            border:
                1px solid var(--nav-border);

            border-radius: 10px;

            background:
                transparent;

            color:
                var(--nav-muted);

            font-size: 12px;

            font-weight: 650;

            cursor: pointer;

            transition:
                background .18s ease,
                color .18s ease,
                border-color .18s ease;
        }


        .theme-toggle:hover {

            background:
                var(--nav-hover);

            color:
                var(--nav-primary);

            border-color:
                rgba(11, 107, 58, .25);
        }


        .theme-toggle-icon {

            font-size: 16px;

            line-height: 1;
        }


        /* ---------------------------------------------------------------
           USER PROFILE
           --------------------------------------------------------------- */

        .user-menu {

            position: relative;

            margin-left: 4px;
        }


        .user-menu-button {

            display: inline-flex;

            align-items: center;

            gap: 9px;

            min-height: 46px;

            padding: 4px 9px 4px 5px;

            border:
                1px solid var(--nav-border);

            border-radius: 12px;

            background:
                transparent;

            color:
                var(--nav-text);

            cursor: pointer;

            transition:
                background .18s ease,
                border-color .18s ease;
        }


        .user-menu-button:hover {

            background:
                var(--nav-hover);

            border-color:
                rgba(11, 107, 58, .25);
        }


        .user-avatar {

            width: 36px;

            height: 36px;

            border-radius: 10px;

            display: inline-flex;

            align-items: center;

            justify-content: center;

            background:
                linear-gradient(
                    135deg,
                    var(--nav-primary),
                    var(--nav-accent)
                );

            color: white;

            font-size: 12px;

            font-weight: 800;

            letter-spacing: .3px;
        }


        .user-info {

            display: flex;

            flex-direction: column;

            align-items: flex-start;

            min-width: 0;

            max-width: 150px;
        }


        .user-name {

            max-width: 150px;

            overflow: hidden;

            text-overflow: ellipsis;

            white-space: nowrap;

            color:
                var(--nav-text);

            font-size: 12px;

            font-weight: 750;
        }


        .user-role {

            margin-top: 2px;

            color:
                var(--nav-muted);

            font-size: 10px;

            font-weight: 550;
        }


        .user-chevron {

            color:
                var(--nav-muted);

            font-size: 11px;

            transition:
                transform .18s ease;
        }


        .user-menu.open
        .user-chevron {

            transform:
                rotate(180deg);
        }


        /* ---------------------------------------------------------------
           USER DROPDOWN
           --------------------------------------------------------------- */

        .user-dropdown {

            position: absolute;

            top: calc(100% + 10px);

            right: 0;

            width: 250px;

            padding: 8px;

            border:
                1px solid var(--nav-border);

            border-radius: 15px;

            background:
                var(--nav-bg);

            box-shadow:
                0 18px 45px rgba(16, 42, 28, .16);

            opacity: 0;

            visibility: hidden;

            transform:
                translateY(-6px);

            transition:
                opacity .16s ease,
                visibility .16s ease,
                transform .16s ease;

            z-index: 1100;
        }


        .user-menu.open
        .user-dropdown {

            opacity: 1;

            visibility: visible;

            transform:
                translateY(0);
        }


        .user-dropdown-header {

            display: flex;

            align-items: center;

            gap: 10px;

            padding: 10px;

            margin-bottom: 5px;

            border-radius: 11px;

            background:
                var(--nav-hover);
        }


        .user-dropdown-header
        .user-avatar {

            width: 42px;

            height: 42px;

            border-radius: 11px;
        }


        .user-dropdown-details {

            min-width: 0;

            display: flex;

            flex-direction: column;
        }


        .user-dropdown-details strong {

            color:
                var(--nav-text);

            font-size: 12px;

            overflow: hidden;

            text-overflow: ellipsis;

            white-space: nowrap;
        }


        .user-dropdown-details span {

            margin-top: 2px;

            color:
                var(--nav-muted);

            font-size: 10px;
        }


        .user-dropdown-divider {

            height: 1px;

            margin: 7px 3px;

            background:
                var(--nav-border);
        }


        .user-dropdown-item {

            width: 100%;

            min-height: 40px;

            display: flex;

            align-items: center;

            gap: 10px;

            padding: 0 10px;

            border-radius: 9px;

            color:
                var(--nav-text);

            text-decoration: none;

            font-size: 12px;

            font-weight: 600;

            transition:
                background .16s ease,
                color .16s ease;
        }


        .user-dropdown-item:hover {

            background:
                var(--nav-hover);

            color:
                var(--nav-primary);

            text-decoration: none;
        }


        .user-dropdown-item.logout {

            color:
                #b42318;
        }


        .user-dropdown-item.logout:hover {

            background:
                #fff1f0;

            color:
                #b42318;
        }


        .dropdown-icon {

            width: 18px;

            text-align: center;

            font-size: 15px;
        }


        /* ---------------------------------------------------------------
           MOBILE BUTTON
           --------------------------------------------------------------- */

        .mobile-nav-toggle {

            display: none;

            width: 42px;

            height: 42px;

            align-items: center;

            justify-content: center;

            border:
                1px solid var(--nav-border);

            border-radius: 10px;

            background:
                transparent;

            color:
                var(--nav-text);

            cursor: pointer;

            font-size: 20px;
        }


        /* ---------------------------------------------------------------
           MOBILE NAVIGATION
           --------------------------------------------------------------- */

        .mobile-nav-panel {

            display: none;
        }


        /* ---------------------------------------------------------------
           DARK MODE
           --------------------------------------------------------------- */

        html[data-theme="dark"] {

            --nav-text: #eef5f0;

            --nav-muted: #aab9b0;

            --nav-border: #2b3a32;

            --nav-bg: rgba(18, 27, 22, .97);

            --nav-hover: #1c2b23;

            --nav-active-bg: #173a28;

            --nav-shadow:
                0 10px 35px rgba(0, 0, 0, .3);
        }


        html[data-theme="dark"]
        .user-dropdown-item.logout:hover {

            background:
                rgba(180, 35, 24, .14);
        }


        /* ---------------------------------------------------------------
           RESPONSIVE
           --------------------------------------------------------------- */

        @media (max-width: 1180px) {

            .brand-title strong {

                font-size: 13px;
            }

            .brand-title small {

                display: none;
            }

            .main-nav-link {

                padding-left: 9px;

                padding-right: 9px;
            }

            .main-nav-link span.nav-label {

                display: none;
            }

            .theme-toggle-text {

                display: none;
            }

            .theme-toggle {

                width: 40px;

                padding: 0;
            }
        }


        @media (max-width: 900px) {

            .header-inner {

                min-height: 68px;
            }

            .main-nav {

                display: none;
            }

            .mobile-nav-toggle {

                display: inline-flex;
            }


            .mobile-nav-panel {

                position: absolute;

                top: 100%;

                left: 0;

                right: 0;

                display: none;

                padding: 12px 16px 16px;

                border-top:
                    1px solid var(--nav-border);

                background:
                    var(--nav-bg);

                box-shadow:
                    0 16px 30px rgba(16, 42, 28, .12);
            }


            .site-header.mobile-open
            .mobile-nav-panel {

                display: block;
            }


            .mobile-nav-links {

                display: flex;

                flex-direction: column;

                gap: 4px;
            }


            .mobile-nav-link {

                display: flex;

                align-items: center;

                gap: 10px;

                min-height: 46px;

                padding: 0 13px;

                border-radius: 10px;

                color:
                    var(--nav-muted);

                text-decoration: none;

                font-size: 13px;

                font-weight: 650;
            }


            .mobile-nav-link:hover,
            .mobile-nav-link.active {

                background:
                    var(--nav-active-bg);

                color:
                    var(--nav-primary);
            }


            .mobile-nav-footer {

                display: flex;

                align-items: center;

                justify-content: space-between;

                gap: 8px;

                margin-top: 10px;

                padding-top: 10px;

                border-top:
                    1px solid var(--nav-border);
            }


            .mobile-user {

                display: flex;

                align-items: center;

                gap: 9px;

                min-width: 0;
            }


            .mobile-user .user-avatar {

                width: 36px;

                height: 36px;
            }


            .mobile-user-info {

                display: flex;

                flex-direction: column;

                min-width: 0;
            }


            .mobile-user-info strong {

                color:
                    var(--nav-text);

                font-size: 12px;

                white-space: nowrap;

                overflow: hidden;

                text-overflow: ellipsis;
            }


            .mobile-user-info span {

                color:
                    var(--nav-muted);

                font-size: 10px;

                margin-top: 2px;
            }


            .mobile-actions {

                display: flex;

                gap: 6px;
            }


            .mobile-action {

                width: 38px;

                height: 38px;

                display: inline-flex;

                align-items: center;

                justify-content: center;

                border:
                    1px solid var(--nav-border);

                border-radius: 9px;

                background:
                    transparent;

                color:
                    var(--nav-text);

                text-decoration: none;

                cursor: pointer;
            }


            .mobile-action:hover {

                background:
                    var(--nav-hover);
            }


            .mobile-action.logout {

                color:
                    #b42318;
            }
        }


        @media (max-width: 600px) {

            .header-inner {

                padding-left: 14px;

                padding-right: 14px;
            }


            .brand-logo {

                width: 42px;

                height: 42px;
            }


            .brand-title strong {

                max-width: 210px;

                overflow: hidden;

                text-overflow: ellipsis;

                white-space: nowrap;

                font-size: 12px;
            }


            .mobile-nav-panel {

                padding-left: 12px;

                padding-right: 12px;
            }
        }


        @media (max-width: 400px) {

            .brand-title strong {

                max-width: 165px;
            }
        }

    </style>

    <script>

        /*
        |--------------------------------------------------------------------------
        | Navbar interactions
        |--------------------------------------------------------------------------
        */

        document.addEventListener('DOMContentLoaded', function () {

            const header =
                document.querySelector('.site-header');

            const mobileButton =
                document.querySelector('[data-mobile-nav-toggle]');

            const userMenu =
                document.querySelector('[data-user-menu]');

            const userButton =
                document.querySelector('[data-user-menu-button]');


            /*
            |--------------------------------------------------------------------------
            | Mobile menu
            |--------------------------------------------------------------------------
            */

            if (mobileButton && header) {

                mobileButton.addEventListener(
                    'click',
                    function () {

                        const isOpen =
                            header.classList.toggle(
                                'mobile-open'
                            );

                        mobileButton.setAttribute(
                            'aria-expanded',
                            isOpen ? 'true' : 'false'
                        );

                        mobileButton.innerHTML =
                            isOpen ? '✕' : '☰';
                    }
                );
            }


            /*
            |--------------------------------------------------------------------------
            | User dropdown
            |--------------------------------------------------------------------------
            */

            if (userMenu && userButton) {

                userButton.addEventListener(
                    'click',
                    function (event) {

                        event.stopPropagation();

                        const open =
                            userMenu.classList.toggle(
                                'open'
                            );

                        userButton.setAttribute(
                            'aria-expanded',
                            open ? 'true' : 'false'
                        );
                    }
                );


                document.addEventListener(
                    'click',
                    function () {

                        userMenu.classList.remove(
                            'open'
                        );

                        userButton.setAttribute(
                            'aria-expanded',
                            'false'
                        );
                    }
                );


                const dropdown =
                    userMenu.querySelector(
                        '.user-dropdown'
                    );

                if (dropdown) {

                    dropdown.addEventListener(
                        'click',
                        function (event) {

                            event.stopPropagation();
                        }
                    );
                }
            }

        });

    </script>

</head>

<body>

<header class="site-header">

    <div class="container header-inner">

        <!-- =============================================================
             BRAND
             ============================================================= -->

        <a
            href="<?= e(app_url()) ?>"
            class="brand"
            aria-label="Stanza Bopape Community Health Centre home"
        >

            <img
                class="brand-logo"
                src="<?= e(app_url('assets/images/gauteng-health-wordmark.svg')) ?>"
                alt="Gauteng Province Health"
            >

            <div class="brand-title">

                <strong>
                    Stanza Bopape Community Health Centre
                </strong>

                <small>
                    Smart Patient &amp; Queue Management System
                </small>

            </div>

        </a>


        <!-- =============================================================
             DESKTOP NAVIGATION
             ============================================================= -->

        <nav
            class="main-nav"
            aria-label="Main navigation"
        >

            <!-- HOME -->

            <a
                href="<?= e(app_url()) ?>"
                class="main-nav-link <?= $homeActive ? 'active' : '' ?>"
            >

                <span class="nav-icon">⌂</span>

                <span class="nav-label">
                    Home
                </span>

            </a>


            <?php if ($u): ?>


                <?php if ($role === 'admin'): ?>

                    <a
                        href="<?= e(app_url('admin/dashboard.php')) ?>"
                        class="main-nav-link <?= nav_is_active('admin', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">▦</span>

                        <span class="nav-label">
                            Dashboard
                        </span>

                    </a>

                <?php endif; ?>


                <?php if ($role === 'receptionist'): ?>

                    <a
                        href="<?= e(app_url('reception/dashboard.php')) ?>"
                        class="main-nav-link <?= nav_is_active('reception', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">▣</span>

                        <span class="nav-label">
                            Reception
                        </span>

                    </a>

                <?php endif; ?>


                <?php if ($role === 'staff'): ?>

                    <a
                        href="<?= e(app_url('staff/dashboard.php')) ?>"
                        class="main-nav-link <?= nav_is_active('staff', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">✚</span>

                        <span class="nav-label">
                            Staff
                        </span>

                    </a>

                <?php endif; ?>


                <?php if ($role === 'facility_manager'): ?>

                    <a
                        href="<?= e(app_url('admin/dashboard.php')) ?>"
                        class="main-nav-link <?= nav_is_active('admin', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">▦</span>

                        <span class="nav-label">
                            Dashboard
                        </span>

                    </a>

                <?php endif; ?>


                <?php if ($role === 'patient'): ?>

                    <a
                        href="<?= e(app_url('patient/dashboard.php')) ?>"
                        class="main-nav-link <?= nav_is_active('patient', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">⌁</span>

                        <span class="nav-label">
                            My Queue
                        </span>

                    </a>

                <?php endif; ?>


                <!-- THEME -->

                <button
                    type="button"
                    class="theme-toggle"
                    data-theme-toggle
                    aria-pressed="false"
                    aria-label="Toggle colour theme"
                    title="Toggle colour theme"
                >

                    <span
                        class="theme-toggle-icon"
                    >
                        🌙
                    </span>

                    <span
                        class="theme-toggle-text"
                    >
                        Dark mode
                    </span>

                </button>


                <!-- USER MENU -->

                <div
                    class="user-menu"
                    data-user-menu
                >

                    <button
                        type="button"
                        class="user-menu-button"
                        data-user-menu-button
                        aria-haspopup="true"
                        aria-expanded="false"
                    >

                        <span class="user-avatar">
                            <?= e($initials) ?>
                        </span>

                        <span class="user-info">

                            <span class="user-name">
                                <?= e($displayName) ?>
                            </span>

                            <span class="user-role">
                                <?= e($roleName) ?>
                            </span>

                        </span>

                        <span
                            class="user-chevron"
                            aria-hidden="true"
                        >
                            ▼
                        </span>

                    </button>


                    <div
                        class="user-dropdown"
                        role="menu"
                    >

                        <div class="user-dropdown-header">

                            <span class="user-avatar">
                                <?= e($initials) ?>
                            </span>

                            <div class="user-dropdown-details">

                                <strong>
                                    <?= e($displayName) ?>
                                </strong>

                                <span>
                                    <?= e($roleName) ?>
                                </span>

                            </div>

                        </div>


                        <?php if ($role === 'patient'): ?>

                            <a
                                href="<?= e(app_url('patient/dashboard.php')) ?>"
                                class="user-dropdown-item"
                                role="menuitem"
                            >

                                <span class="dropdown-icon">
                                    ⌂
                                </span>

                                My Dashboard

                            </a>

                        <?php elseif ($role === 'receptionist'): ?>

                            <a
                                href="<?= e(app_url('reception/dashboard.php')) ?>"
                                class="user-dropdown-item"
                                role="menuitem"
                            >

                                <span class="dropdown-icon">
                                    ▦
                                </span>

                                Reception Dashboard

                            </a>

                        <?php elseif ($role === 'staff'): ?>

                            <a
                                href="<?= e(app_url('staff/dashboard.php')) ?>"
                                class="user-dropdown-item"
                                role="menuitem"
                            >

                                <span class="dropdown-icon">
                                    ▦
                                </span>

                                Staff Dashboard

                            </a>

                        <?php else: ?>

                            <a
                                href="<?= e(app_url('admin/dashboard.php')) ?>"
                                class="user-dropdown-item"
                                role="menuitem"
                            >

                                <span class="dropdown-icon">
                                    ▦
                                </span>

                                Dashboard

                            </a>

                        <?php endif; ?>


                        <div class="user-dropdown-divider"></div>


                        <button
                            type="button"
                            class="user-dropdown-item"
                            data-theme-toggle
                            role="menuitem"
                        >

                            <span class="dropdown-icon">
                                🌙
                            </span>

                            Toggle dark mode

                        </button>


                        <div class="user-dropdown-divider"></div>


                        <a
                            href="<?= e(app_url('auth/logout.php')) ?>"
                            class="user-dropdown-item logout"
                            role="menuitem"
                        >

                            <span class="dropdown-icon">
                                ↪
                            </span>

                            Sign out

                        </a>

                    </div>

                </div>

            <?php else: ?>


                <!-- GUEST -->

                <a
                    href="<?= e(app_url('auth/login.php')) ?>"
                    class="main-nav-link <?= nav_is_active('auth', 'login.php') ?>"
                >

                    <span class="nav-icon">
                        ⇥
                    </span>

                    <span class="nav-label">
                        Login
                    </span>

                </a>


                <button
                    type="button"
                    class="theme-toggle"
                    data-theme-toggle
                    aria-pressed="false"
                    aria-label="Toggle colour theme"
                    title="Toggle colour theme"
                >

                    <span class="theme-toggle-icon">
                        🌙
                    </span>

                    <span class="theme-toggle-text">
                        Dark mode
                    </span>

                </button>


            <?php endif; ?>

        </nav>


        <!-- =============================================================
             MOBILE BUTTON
             ============================================================= -->

        <button
            type="button"
            class="mobile-nav-toggle"
            data-mobile-nav-toggle
            aria-label="Open navigation"
            aria-expanded="false"
        >
            ☰
        </button>

    </div>


    <!-- ================================================================
         MOBILE NAVIGATION
         ================================================================ -->

    <div class="mobile-nav-panel">

        <div class="mobile-nav-links">

            <a
                href="<?= e(app_url()) ?>"
                class="mobile-nav-link <?= $homeActive ? 'active' : '' ?>"
            >

                <span class="nav-icon">⌂</span>

                Home

            </a>


            <?php if ($u): ?>


                <?php if ($role === 'admin'): ?>

                    <a
                        href="<?= e(app_url('admin/dashboard.php')) ?>"
                        class="mobile-nav-link <?= nav_is_active('admin', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">▦</span>

                        Dashboard

                    </a>

                <?php endif; ?>


                <?php if ($role === 'receptionist'): ?>

                    <a
                        href="<?= e(app_url('reception/dashboard.php')) ?>"
                        class="mobile-nav-link <?= nav_is_active('reception', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">▣</span>

                        Reception

                    </a>

                <?php endif; ?>


                <?php if ($role === 'staff'): ?>

                    <a
                        href="<?= e(app_url('staff/dashboard.php')) ?>"
                        class="mobile-nav-link <?= nav_is_active('staff', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">✚</span>

                        Staff

                    </a>

                <?php endif; ?>


                <?php if ($role === 'facility_manager'): ?>

                    <a
                        href="<?= e(app_url('admin/dashboard.php')) ?>"
                        class="mobile-nav-link <?= nav_is_active('admin', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">▦</span>

                        Dashboard

                    </a>

                <?php endif; ?>


                <?php if ($role === 'patient'): ?>

                    <a
                        href="<?= e(app_url('patient/dashboard.php')) ?>"
                        class="mobile-nav-link <?= nav_is_active('patient', 'dashboard.php') ?>"
                    >

                        <span class="nav-icon">⌁</span>

                        My Queue

                    </a>

                <?php endif; ?>


            <?php else: ?>


                <a
                    href="<?= e(app_url('auth/login.php')) ?>"
                    class="mobile-nav-link <?= nav_is_active('auth', 'login.php') ?>"
                >

                    <span class="nav-icon">
                        ⇥
                    </span>

                    Login

                </a>


            <?php endif; ?>

        </div>


        <?php if ($u): ?>

            <div class="mobile-nav-footer">

                <div class="mobile-user">

                    <span class="user-avatar">
                        <?= e($initials) ?>
                    </span>

                    <div class="mobile-user-info">

                        <strong>
                            <?= e($displayName) ?>
                        </strong>

                        <span>
                            <?= e($roleName) ?>
                        </span>

                    </div>

                </div>


                <div class="mobile-actions">

                    <button
                        type="button"
                        class="mobile-action"
                        data-theme-toggle
                        aria-label="Toggle colour theme"
                        title="Toggle colour theme"
                    >
                        🌙
                    </button>


                    <a
                        href="<?= e(app_url('auth/logout.php')) ?>"
                        class="mobile-action logout"
                        aria-label="Sign out"
                        title="Sign out"
                    >
                        ↪
                    </a>

                </div>

            </div>

        <?php endif; ?>

    </div>

</header>


<main class="container page-content">

    <?= flashes() ?>

<?php
}


/* =========================================================================
   PAGE FOOTER
   ========================================================================= */

function page_footer(): void
{
    ?>

</main>


<footer class="site-footer">

    <div class="container footer-inner">

        <div>

            <img
                class="footer-logo"
                src="<?= e(app_url('assets/images/gauteng-health-wordmark.svg')) ?>"
                alt="Gauteng Province Health"
            >

        </div>


        <div class="footer-information">

            <strong>
                Stanza Bopape Community Health Centre
            </strong>

            <p>
                Smart Patient &amp; Queue Management System
            </p>

        </div>


        <div class="footer-description">

            <p>
                Digital patient check-in, appointments and queue management.
            </p>

        </div>

    </div>


    <div class="footer-bottom">

        <div class="container">

            <small>
                &copy;
                <?= date('Y') ?>
                Stanza Bopape Community Health Centre.
                All rights reserved.
            </small>

        </div>

    </div>

</footer>


<!-- ================================================================
     GLOBAL JAVASCRIPT
     ================================================================ -->

<script src="<?= e(app_url('assets/js/theme.js')) ?>"></script>

<script src="<?= e(app_url('assets/js/modal.js')) ?>"></script>

<script src="<?= e(app_url('assets/js/app.js')) ?>"></script>


</body>

</html>

<?php
}