@php
    $siteName = $siteSettings['site_name'] ?? "Shivam's";
    $defaultMetaTitle = !empty($siteSettings['seo_meta_title'])
        ? $siteSettings['seo_meta_title']
        : ($siteName . ' — Mobile Accessories Wholesale & Retail Ordering');

    $yieldText = static fn (string $section): string => html_entity_decode(trim($__env->yieldContent($section)), ENT_QUOTES, 'UTF-8');

    $pageTitleRaw = $yieldText('title');
    $resolvedTitle = $pageTitleRaw !== '' ? $pageTitleRaw : $defaultMetaTitle;

    $defaultDescription = !empty($siteSettings['seo_meta_description'])
        ? $siteSettings['seo_meta_description']
        : ($siteSettings['footer_about'] ?? ($siteName . ' is a trusted Indian mobile accessories brand offering chargers, cables, earphones, neckbands, earbuds, and wholesale ordering nationwide.'));
    $resolvedDescription = $yieldText('meta_description') ?: $defaultDescription;

    $resolvedKeywords = $yieldText('meta_keywords') ?: ($siteSettings['seo_meta_keywords'] ?? '');
    $resolvedAuthor = $siteSettings['seo_author'] ?? $siteName;
    $robotsDirective = ($siteSettings['seo_robots_index'] ?? 'index') === 'noindex'
        ? 'noindex, nofollow'
        : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

    $canonicalEnabled = ($siteSettings['seo_canonical_enabled'] ?? '1') === '1';
    $canonicalHref = $yieldText('canonical_url') ?: url()->current();

    $fallbackLogo = !empty($siteSettings['site_logo']) ? asset(ltrim((string) $siteSettings['site_logo'], '/')) : '';
    $defaultOgImage = !empty($siteSettings['og_image'])
        ? asset(ltrim((string) $siteSettings['og_image'], '/'))
        : $fallbackLogo;
    $resolvedOgType = $yieldText('og_type') ?: ($siteSettings['og_type'] ?? 'website');
    $resolvedOgTitle = $yieldText('og_title') ?: (!empty($siteSettings['og_title']) ? $siteSettings['og_title'] : $resolvedTitle);
    $resolvedOgDesc = $yieldText('og_description') ?: (!empty($siteSettings['og_description']) ? $siteSettings['og_description'] : $resolvedDescription);
    $resolvedOgImage = $yieldText('og_image') ?: $defaultOgImage;
    $ogLocale = $siteSettings['og_locale'] ?? 'en_IN';

    $twCard = $siteSettings['twitter_card_type'] ?? 'summary_large_image';
    $twSite = trim((string) ($siteSettings['twitter_site'] ?? ''));
    $twCreator = trim((string) ($siteSettings['twitter_creator'] ?? ''));
    $twTitle = $yieldText('twitter_title') ?: ($yieldText('og_title') ?: (!empty($siteSettings['twitter_title']) ? $siteSettings['twitter_title'] : $resolvedOgTitle));
    $twDesc = $yieldText('twitter_description') ?: ($yieldText('og_description') ?: (!empty($siteSettings['twitter_description']) ? $siteSettings['twitter_description'] : $resolvedOgDesc));
    $twImage = $yieldText('twitter_image') ?: ($yieldText('og_image') ?: (!empty($siteSettings['twitter_image']) ? asset(ltrim((string) $siteSettings['twitter_image'], '/')) : $resolvedOgImage));

    $faviconUrl = !empty($siteSettings['site_favicon']) ? asset(ltrim((string) $siteSettings['site_favicon'], '/')) : '';
    $appleIconUrl = !empty($siteSettings['site_apple_icon']) ? asset(ltrim((string) $siteSettings['site_apple_icon'], '/')) : '';
    $themeColor = $siteSettings['seo_theme_color'] ?? '#D91E2A';

    $googleVerify = trim((string) ($siteSettings['seo_google_verification'] ?? ''));
    $bingVerify = trim((string) ($siteSettings['seo_bing_verification'] ?? ''));
    $fbVerify = trim((string) ($siteSettings['seo_facebook_verification'] ?? ''));
    $ga4Id = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) ($siteSettings['seo_ga4_id'] ?? ''));
    $metaPixelId = preg_replace('/[^0-9]/', '', (string) ($siteSettings['seo_meta_pixel_id'] ?? ''));
@endphp
    <title>{{ $resolvedTitle }}</title>
    <meta name="description" content="{{ $resolvedDescription }}">
@if($resolvedKeywords !== '')
    <meta name="keywords" content="{{ $resolvedKeywords }}">
@endif
@if(!empty($resolvedAuthor))
    <meta name="author" content="{{ $resolvedAuthor }}">
@endif
    <meta name="robots" content="{{ $robotsDirective }}">
@if(!empty($themeColor))
    <meta name="theme-color" content="{{ $themeColor }}">
@endif
@if($canonicalEnabled)
    <link rel="canonical" href="{{ $canonicalHref }}">
@endif
@if($faviconUrl !== '')
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" href="{{ $faviconUrl }}">
@endif
@if($appleIconUrl !== '')
    <link rel="apple-touch-icon" href="{{ $appleIconUrl }}">
@endif

    <!-- Search Engine Verification -->
@if($googleVerify !== '')
    <meta name="google-site-verification" content="{{ $googleVerify }}">
@endif
@if($bingVerify !== '')
    <meta name="msvalidate.01" content="{{ $bingVerify }}">
@endif
@if($fbVerify !== '')
    <meta name="facebook-domain-verification" content="{{ $fbVerify }}">
@endif

    <!-- Open Graph (WhatsApp, Facebook, LinkedIn, Telegram) -->
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $resolvedOgType }}">
    <meta property="og:locale" content="{{ $ogLocale }}">
    <meta property="og:url" content="{{ $canonicalHref }}">
    <meta property="og:title" content="{{ $resolvedOgTitle }}">
    <meta property="og:description" content="{{ $resolvedOgDesc }}">
@if($resolvedOgImage !== '')
    <meta property="og:image" content="{{ $resolvedOgImage }}">
    <meta property="og:image:alt" content="{{ $resolvedOgTitle }}">
@endif

    <!-- X (Twitter) Card -->
    <meta name="twitter:card" content="{{ $twCard }}">
    <meta name="twitter:title" content="{{ $twTitle }}">
    <meta name="twitter:description" content="{{ $twDesc }}">
@if($twImage !== '')
    <meta name="twitter:image" content="{{ $twImage }}">
@endif
@if($twSite !== '')
    <meta name="twitter:site" content="{{ $twSite }}">
@endif
@if($twCreator !== '')
    <meta name="twitter:creator" content="{{ $twCreator }}">
@endif

@if(($siteSettings['seo_schema_enabled'] ?? '1') === '1')
    @stack('schema_json')
@endif

@if($ga4Id !== '')
    <!-- Google Analytics 4 -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json($ga4Id));
    </script>
@endif

@if($metaPixelId !== '')
    <!-- Meta Pixel -->
    <script>
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
        n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}
        (window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', @json($metaPixelId));
        fbq('track', 'PageView');
    </script>
@endif
