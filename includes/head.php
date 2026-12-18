<?php
declare(strict_types=1);
/**
 * Shared <head> partial — Exact Google Stitch Design System Tokens
 * Expects $pageTitle (string)
 */
$pageTitle = $pageTitle ?? (APP_NAME . ' — ' . APP_SUBTITLE);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'emerald-melayu': '#0F5132',
        'songket-amber': '#B45309',
        'success': '#15803D',
        'on-success': '#FFFFFF',
        'success-container': '#E6F4EC',
        'on-success-container': '#0F5132',
        'warning': '#B45309',
        'on-warning': '#FFFFFF',
        'warning-container': '#FEF3C7',
        'on-warning-container': '#78350F',
        'info': '#0369A1',
        'on-info': '#FFFFFF',
        'info-container': '#E0F2FE',
        'on-info-container': '#0C4A6E',
        'light-primary': '#0F5132',
        'light-on-primary': '#FFFFFF',
        'light-primary-container': '#E6F4EC',
        'light-on-primary-container': '#003820',
        'light-secondary': '#9B4500',
        'light-on-secondary': '#FFFFFF',
        'light-secondary-container': '#FEF3C7',
        'light-on-secondary-container': '#682C00',
        'light-tertiary': '#551E22',
        'light-on-tertiary': '#FFFFFF',
        'light-tertiary-container': '#FFDAD9',
        'light-on-tertiary-container': '#3A090F',
        'light-error': '#BA1A1A',
        'light-on-error': '#FFFFFF',
        'light-error-container': '#FFDAD6',
        'light-on-error-container': '#93000A',
        'light-background': '#FAF8F5',
        'light-on-background': '#1C1917',
        'light-surface': '#FAF8F5',
        'light-surface-dim': '#E5E0D8',
        'light-surface-bright': '#FFFFFF',
        'light-surface-container-lowest': '#FFFFFF',
        'light-surface-container-low': '#F5F2EC',
        'light-surface-container': '#EFECE4',
        'light-surface-container-high': '#E7E3D9',
        'light-surface-container-highest': '#DFDBD0',
        'light-on-surface': '#1C1917',
        'light-surface-variant': '#DCE5DB',
        'light-on-surface-variant': '#57534E',
        'light-outline': '#78716C',
        'light-outline-variant': '#E5E0D8',
        'light-inverse-surface': '#2E312E',
        'light-inverse-on-surface': '#EFF1EC',
        'light-inverse-primary': '#95D4AC',
        'dark-primary': '#95D4AC',
        'dark-on-primary': '#003920',
        'dark-primary-container': '#0F5132',
        'dark-on-primary-container': '#C1FFD5',
        'dark-secondary': '#FFB68E',
        'dark-on-secondary': '#532200',
        'dark-secondary-container': '#763300',
        'dark-on-secondary-container': '#FFDBCA',
        'dark-tertiary': '#FFB3B4',
        'dark-on-tertiary': '#551E22',
        'dark-tertiary-container': '#713437',
        'dark-on-tertiary-container': '#FFDAD9',
        'dark-error': '#FFB4AB',
        'dark-on-error': '#690005',
        'dark-error-container': '#93000A',
        'dark-on-error-container': '#FFDAD6',
        'dark-background': '#111411',
        'dark-on-background': '#E1E3DE',
        'dark-surface': '#111411',
        'dark-surface-dim': '#111411',
        'dark-surface-bright': '#373A37',
        'dark-surface-container-lowest': '#0C0F0C',
        'dark-surface-container-low': '#191C1A',
        'dark-surface-container': '#1D201D',
        'dark-surface-container-high': '#272B28',
        'dark-surface-container-highest': '#323632',
        'dark-on-surface': '#E1E3DE',
        'dark-surface-variant': '#404942',
        'dark-on-surface-variant': '#C0C9C0',
        'dark-outline': '#8A938B',
        'dark-outline-variant': '#404942',
        'dark-inverse-surface': '#E1E3DE',
        'dark-inverse-on-surface': '#2E312E',
        'dark-inverse-primary': '#2D6A48',
      },
      borderRadius: {
        'sm': '6px',
        'DEFAULT': '10px',
        'md': '12px',
        'lg': '14px',
        'xl': '18px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section': '48px',
        'page-margin': '24px',
      },
      fontFamily: {
        'display': ['"Plus Jakarta Sans"', 'sans-serif'],
        'headline': ['"Plus Jakarta Sans"', 'sans-serif'],
        'title': ['"Plus Jakarta Sans"', 'sans-serif'],
        'body': ['"Inter"', 'sans-serif'],
        'label': ['"Inter"', 'sans-serif'],
        'mono': ['"JetBrains Mono"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['44px', { lineHeight: '52px', letterSpacing: '-0.5px', fontWeight: '700' }],
        'display-lg-mobile': ['30px', { lineHeight: '36px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-lg': ['28px', { lineHeight: '36px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-md': ['20px', { lineHeight: '28px', fontWeight: '700' }],
        'title-md': ['16px', { lineHeight: '24px', fontWeight: '600' }],
        'body-lg': ['16px', { lineHeight: '24px', fontWeight: '400' }],
        'body-md': ['14px', { lineHeight: '20px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '20px', fontWeight: '600' }],
        'label-sm': ['12px', { lineHeight: '16px', fontWeight: '500' }],
        'mono-md': ['13px', { lineHeight: '18px', fontWeight: '600' }],
      },
      transitionDuration: {
        'state-change': '100ms',
        'surface-enter': '220ms',
        'surface-exit': '150ms',
      },
      transitionTimingFunction: {
        'state-change': 'ease-out',
        'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
        'surface-exit': 'cubic-bezier(0.3, 0, 1, 1)',
      },
    },
  },
};
</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
  <script>
    window.IPRY_CONFIG = {
      baseUrl: <?= json_encode(BASE_URL, JSON_UNESCAPED_SLASHES) ?>,
      csrfToken: <?= json_encode(csrf_token(), JSON_UNESCAPED_SLASHES) ?>
    };
  </script>
</head>
<body class="bg-light-background text-light-on-background font-body antialiased min-h-screen">
  <div class="min-h-screen flex flex-col">
