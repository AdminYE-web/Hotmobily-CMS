@extends('layouts.product')


@section('head')
    @php
        $isProductDataPage = $product instanceof \App\Models\ProductDataPage;
        $isStandaloneCustomPage = $product instanceof \App\Models\CustomPage;
        $isStandaloneGuidePage = $product instanceof \App\Models\GuidePage;
        $canonicalOverride = $product instanceof \App\Models\Product ? $product->canonical_url : null;
        $structuredData = $product instanceof \App\Models\Product
            ? \App\Support\ProductStructuredData::schema($product->structured_data)
            : null;
    @endphp
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">

    <title>{{ filled($product->meta_title ?? null) ? $product->meta_title : $product->name }}</title>

    @if (filled($product->meta_keywords))
        <meta name="keywords" content="{{ $product->meta_keywords }}">
    @endif

    @if (filled($product->meta_description))
        <meta name="description" content="{{ $product->meta_description }}">
    @endif

    <meta name="robots" content="{{ ($product instanceof \App\Models\Product ? $product->meta_robots : null) ?? \App\Models\Product::DEFAULT_META_ROBOTS }}">

    <link rel="canonical" href="{{ $canonicalOverride ?: ($isStandaloneCustomPage ? url('/' . $product->slug) : ($isStandaloneGuidePage ? url('/guide/' . $product->slug) : url('/products/' . $product->slug))) }}">

    @if ($structuredData)
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif

    {{--
    The storefront shell (header, navigation, sidebar and footer) is the
    legacy product shell. Load its base assets before the CMS block styles so
    the dynamic page has the same dimensions and responsive behaviour as the
    migrated product pages.
--}}
    @include('partials.legacy-head-products')

    <link rel="stylesheet" href="/reviews/css/reviews.css" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/shipping-summary.css') }}?v={{ filemtime(public_path('css/shipping-summary.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/price-matrix.css') }}?v={{ filemtime(public_path('css/price-matrix.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/attachment-gallery.css') }}?v={{ filemtime(public_path('css/attachment-gallery.css')) }}">
<link rel="stylesheet" href="{{ asset('css/custom-table.css') }}?v={{ filemtime(public_path('css/custom-table.css')) }}">
<link rel="stylesheet" href="{{ asset('css/image-detail-pair.css') }}?v={{ filemtime(public_path('css/image-detail-pair.css')) }}">
<link rel="stylesheet" href="{{ asset('css/image-swatches.css') }}?v={{ filemtime(public_path('css/image-swatches.css')) }}">
<link rel="stylesheet" href="{{ asset('css/custom-table-business-days.css') }}?v={{ filemtime(public_path('css/custom-table-business-days.css')) }}">
<script src="{{ asset('js/shipping-date-calculator.js') }}?v={{ filemtime(public_path('js/shipping-date-calculator.js')) }}"></script>
<script defer src="{{ asset('js/custom-table-business-days.js') }}?v={{ filemtime(public_path('js/custom-table-business-days.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('css/heading-editor.css') }}?v={{ filemtime(public_path('css/heading-editor.css')) }}">
<link rel="stylesheet" href="{{ asset('css/button-group.css') }}?v={{ filemtime(public_path('css/button-group.css')) }}">
<link rel="stylesheet" href="{{ asset('css/youtube-tags.css') }}?v={{ filemtime(public_path('css/youtube-tags.css')) }}">
<link rel="stylesheet" href="{{ asset('css/product-anatomy.css') }}?v={{ filemtime(public_path('css/product-anatomy.css')) }}">
<link rel="stylesheet" href="{{ asset('css/gallery-showcase.css') }}?v={{ filemtime(public_path('css/gallery-showcase.css')) }}">
<link rel="stylesheet" href="{{ asset('css/usage-examples.css') }}?v={{ filemtime(public_path('css/usage-examples.css')) }}">
<link rel="stylesheet" href="{{ asset('css/product-features.css') }}?v={{ filemtime(public_path('css/product-features.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/product-catalog.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom-faq.css') }}">
    <link rel="stylesheet" href="{{ asset('css/faq-accordion.css') }}?v={{ filemtime(public_path('css/faq-accordion.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/x-posts.css') }}?v={{ filemtime(public_path('css/x-posts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/product-details-price.css') }}?v={{ filemtime(public_path('css/product-details-price.css')) }}">


    @if ($product->slug === 'rubberstrap')
        <link rel="preload" type="text/css" href="/css/homepage_hotstrap.css" as="style"
            onload="this.onload=null;this.rel='stylesheet'">

        <link rel="stylesheet" href="/products/css/product_group.css?v=1.14" type="text/css">

        <link rel="stylesheet" href="/products/acrylic/css/renew_products.css?v=1.163" type="text/css">

        <link rel="stylesheet" href="/products/css/box.css" type="text/css">

        <link rel="stylesheet" href="/css/modal.css?v=1.01" type="text/css">

        <link rel="stylesheet" href="/products/css/calendar.css?v=2" type="text/css">

        <link rel="stylesheet" href="/products/css/scroll.css" type="text/css">

        <link rel="stylesheet" href="/css/rubber.css?v=1.06" type="text/css">
    @endif


    <style>
        /* ============================================================
           Product CMS
        ============================================================ */
        .store-gallery {
            margin-bottom: 15px;
        }

        .product-cms-page {
            width: 100%;

            color: #281600;

            font-size: 13.6px;
            letter-spacing: .05em;
        }


        .product-layout-container {
            width: 100%;
            max-width: 1200px;

            margin: 0 auto;
        }


        .product-layout-container-after-order {
            margin-top: 25px;
        }


        .product-layout-row {
            display: flex !important;
            flex-wrap: nowrap !important;
            align-items: flex-start;

            width: 100%;

            /* margin: 0 -8px 15px; */
        }


        .product-layout-row:last-child {
            margin-bottom: 0;
        }


        .product-layout-column {
            box-sizing: border-box !important;

            flex:
                0 0 var(--product-column-width) !important;

            width:
                var(--product-column-width) !important;

            max-width:
                var(--product-column-width) !important;

            min-width: 0;

            padding-left: 8px;
            padding-right: 8px;
        }


        .product-layout-column-inner {
            box-sizing: border-box;

            width: 100%;
            min-width: 0;
        }


        .product-layout-column-inner>* {
            max-width: 100%;
        }


        /* ============================================================
           Block
        ============================================================ */

        html {
            scroll-behavior: smooth;
        }


        .store-product-block {
            width: 100%;
            scroll-margin-top: 80px;
        }


        /* .store-product-block + .store-product-block {
            margin-top: 15px;
        } */


        .store-product-position {
            display: flex;

            width: 100%;
        }


        .store-product-inner {
            max-width: 100%;
        }


        /* ============================================================
           Product Header
        ============================================================ */

        .store-product-header {
            margin-bottom: 15px;
        }


        .store-product-title {
            margin:
                0 0 6px;

            color: #000;

            font-size: 22px;
            line-height: 1.4;

            text-align: left;
        }

        .store-product-title.store-product-title--compact-bar {
            padding: 3px 3px 3px 10px;
            margin: 0;
            font-family: Arial, "Hiragino Sans", "Noto Sans JP", "Hiragino Kaku Gothic ProN", Meiryo, sans-serif;
            font-size: 20px;
            font-weight: 500;
            line-height: normal;
        }


        .store-product-meta {
            display: flex;
            align-items: center;
            flex-direction: row;
            justify-content: flex-end;

            gap: 5px;

            margin-top: 10px;
            margin-bottom: 20px;

            font-size: 13px;
        }


        .store-product-meta p {
            margin: 0;
        }


        .store-product-meta a,
        .store-product-meta img {
            display: block;
        }

        .store-product-meta .store-product-email-share {
            color: inherit;
        }

        .store-product-meta .store-product-email-share:hover,
        .store-product-meta .store-product-email-share:focus-visible {
            text-decoration: underline;
        }

        .store-product-meta img {
            width: 20px;
            height: 20px;
        }


        /* ============================================================
           Product Gallery
        ============================================================ */

        .store-gallery {
            width: 100%;
        }


        .store-gallery-main {
            position: relative;

            width: 100%;

            overflow: hidden;

            background: #fafafa;

            border-radius: 8px;

            cursor: zoom-in;
        }


        .store-gallery-main img {
            display: block;

            width: 100%;
            height: auto;

            object-fit: contain;
        }


        .store-gallery-thumbnails {
            display: grid;

            grid-template-columns:
                repeat(var(--gallery-columns, 2),
                    minmax(0, 1fr));

            gap: 8px;

            margin-top: 10px;
        }


        .store-gallery-thumb {
            width: 100%;

            padding: 0;

            overflow: hidden;

            background: #fff;

            border: 2px solid #eee;
            border-radius: 6px;

            cursor: pointer;

            opacity: .65;

            transition: .2s;
        }

        .product-layout-row.product-layout-row--full-gallery-thumbnails {
            flex-wrap: wrap !important;
        }

        .store-gallery-thumbnails--full-width {
            box-sizing: border-box;
            flex: 0 0 100%;
            min-width: 0;
            padding-inline: 8px;
        }


        .store-gallery-thumb img {
            display: block;

            width: 100%;

            aspect-ratio: 1 / 1;

            object-fit: cover;
        }


        .store-gallery-thumb.is-active {
            border-color: #e67e22;

            opacity: 1;
        }


        /* ============================================================
           Gallery Modal
        ============================================================ */

        .store-gallery-modal {
            position: fixed;

            inset: 0;

            z-index: 99999;

            display: none;
            justify-content: center;
            align-items: center;

            padding: 30px;

            background:
                rgba(0,
                    0,
                    0,
                    .88);
        }


        .store-gallery-modal.is-open {
            display: flex;
        }


        .store-gallery-modal img {
            display: block;

            max-width: 90vw;
            max-height: 90vh;

            object-fit: contain;
        }


        .store-gallery-modal-close {
            position: absolute;

            top: 15px;
            right: 20px;

            color: #fff;

            font-size: 40px;
            line-height: 1;

            cursor: pointer;
        }


        /* ============================================================
           Product Details
        ============================================================ */

        .store-product-details {
            width: 100%;
        }


        .store-price-box {
            margin-bottom: 3px;

            padding: 5px;

            background: #efefef;
        }


        .store-price-box p {
            margin: 0;

            font-size: 20px;
        }


        .store-price-label {
            font-weight: 700;
        }


        .store-product-note {
            margin-top: 8px;

            font-size: 12px;
            line-height: 1.6;
        }


        .store-highlight-title {
            margin:
                18px 0 15px;

            color: #f59420;

            font-size: 19px;
            line-height: 1.5;
        }


        /* ============================================================
           Heading / Text
        ============================================================ */

        .store-heading {
            margin:
                15px 0 10px;

            color: #eb8018;

            font-size: 19px;
        }

        .product-cms-page .store-heading--section-bar {
            letter-spacing: -0.78px;
        }

        @media (min-width: 769px) {
            .product-cms-page .store-heading--section-bar {
                letter-spacing: -0.816px;
            }

            .product-cms-page .product-layout-column:only-child:has(
                > .product-layout-column-inner > .store-product-block-heading:only-child .store-heading--section-bar
            ) {
                padding-inline: 0;
            }
        }


        .store-heading-data {
            margin:
                15px 0 10px;
        }


        .store-heading--data {
            margin: 0;
            padding: 6px 10px;

            color: #ffffff;

            font-size: 20px;
            font-weight: 700;
            line-height: 1.2;
        }


        .store-heading-date {
            padding: 4px 8px 0;

            color: #111111;

            font-size: 12px;
            line-height: 1.3;
            text-align: right;
        }


        .store-head-section {
            margin:
                15px 0 10px;

            padding: 12px 10px 10px;

            background: #f2f2f2;

            border-bottom: 3px solid #f58214;

            color: #111111;

            font-size: 20px;
            font-weight: 700;
            line-height: 1.35;
            text-align: center;
        }


        .store-head-sub-section {
            margin:
                15px 0 10px;

            padding: 7px 14px 6px;

            background: #cccccc;

            border-radius: 5px;

            color: #111111;

            font-size: 16px;
            font-weight: 700;
            line-height: 1.35;
            text-align: left;
        }


        .store-rich-text {
            font-size: 16px;
            line-height: 1.7;

            white-space: normal;
        }

        .store-rich-text--thought-bubble {
            position: relative;
            isolation: isolate;
            margin: 16px 18px 28px;
            padding: 20px;
            border-radius: 30px;
            background-color: var(--thought-bubble-color);
            text-align: center;
            overflow-wrap: anywhere;
        }

        .store-rich-text--thought-bubble::before,
        .store-rich-text--thought-bubble::after {
            position: absolute;
            z-index: -1;
            border-radius: 50%;
            background-color: var(--thought-bubble-color);
            content: "";
        }

        .store-rich-text--thought-bubble::before {
            top: -11px;
            left: 28px;
            width: 44px;
            height: 44px;
            box-shadow: -49px 30px 0 -12px var(--thought-bubble-color);
        }

        .store-rich-text--thought-bubble::after {
            right: 26px;
            bottom: -10px;
            width: 30px;
            height: 30px;
            box-shadow: 40px -34px 0 0 var(--thought-bubble-color),
                -24px 17px 0 -6px var(--thought-bubble-color),
                -5px 25px 0 -10px var(--thought-bubble-color);
        }

        .store-rich-text--thought-bubble > :first-child { margin-top: 0; }
        .store-rich-text--thought-bubble > :last-child { margin-bottom: 0; }


        .store-rich-text img,
        .store-step-information-text img {
            max-width: 100%;
            height: auto;
        }

        .store-rich-text table.rich-text-image-row {
            width: 100%;
            margin: 8px 0;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .store-rich-text table.rich-text-image-row th,
        .store-rich-text table.rich-text-image-row td {
            padding: 4px;
            border: 0;
            text-align: center;
            vertical-align: top;
        }

        .store-rich-text table.rich-text-image-row th {
            padding-bottom: 12px;
            font-weight: 700;
        }

        .store-rich-text table.rich-text-image-row td p {
            margin: 0;
        }

        .store-rich-text table.rich-text-image-row td img {
            display: block;
            width: 100%;
            max-width: 100%;
            height: auto;
            margin: 0 auto;
        }

        .store-rich-text-small {
            font-size: 12px;
            line-height: 1.4;
        }


        .store-rich-text .rich-text-file-link {
            color: #06c !important;
            cursor: pointer;
            text-decoration: underline !important;
        }


        /* ============================================================
           Guide Step Information
        ============================================================ */

        .store-step-information {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            margin-top: 20px;
            border-top: 2px solid #ccc;
        }


        .store-step-information-image {
            flex: 0 0 20%;
            width: 20%;
        }


        .store-step-information-image img {
            display: block;
            width: 100%;
            height: auto;
        }


        .store-step-information-text {
            flex: 1 1 0;
            width: 77%;
            min-width: 0;
            padding: 0 0 0 10px;
            color: #281600;
            font-size: 16px;
            letter-spacing: .05em;
            line-height: 1.5;
        }


        .store-step-information-text-full {
            width: 100%;
            padding-left: 0;
        }


        .store-step-information-text-small {
            font-size: 12px;
            line-height: 1.4;
        }


        .store-step-information-text h1,
        .store-step-information-text h2,
        .store-step-information-text h3,
        .store-step-information-text h4,
        .store-step-information-text h5,
        .store-step-information-text h6 {
            margin: 15px 0 10px;
        }


        .store-step-information-text p,
        .store-step-information-text ul,
        .store-step-information-text ol {
            margin-top: 0;
            margin-bottom: 8px;
            margin-left: 15px;
            padding-top: 5px;
            padding-bottom: 5px;
        }


        @media (max-width: 768px) {
            .store-step-information-image,
            .store-step-information-text {
                flex-basis: 100%;
                width: 100%;
            }

            .store-step-information-text {
                padding-left: 0;
            }
        }


        /* ============================================================
           Guide Main Component
        ============================================================ */

        .store-guide-main {
            width: 100%;
            color: #000;
        }


        .store-guide-main-heading {
            margin: 0 0 12px;
            color: #111;
            font-size: 24px;
            text-align: center;
        }


        .store-guide-main-description {
            margin-bottom: 12px;
        }


        .store-guide-main-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
        }


        .store-guide-main-card {
            display: block;
            width: 32%;
            margin-top: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background: linear-gradient(to bottom left, #e6e6e6 10%, #ebefee 35%, #fefefe 100%);
            color: #000;
            text-align: center;
            text-decoration: none !important;
        }


        .store-guide-main-card:hover {
            opacity: .7;
        }


        .store-guide-main-card-inner {
            margin: 5px;
            padding: 10px 5px;
            color: #000;
            font-weight: 700;
            line-height: 20px;
        }


        .store-guide-main-card-inner img {
            display: block;
            width: 63%;
            max-width: 100%;
            height: auto;
            margin: 0 auto;
        }


        .store-guide-main-card-title {
            margin: 10px 0;
            font-size: 16px;
        }


        .store-guide-main-card-description {
            font-size: 14px;
            font-weight: 400;
            line-height: 1.5;
        }


        .store-guide-main-card-description p {
            margin: 0;
            padding: 0;
        }


        .store-guide-main-other {
            margin-top: 10px;
            padding: 10px;
            background-color: #d6edf7;
            text-align: center;
        }


        .store-guide-main-other a {
            color: #0000aa;
        }


        @media (max-width: 768px) {
            .store-guide-main-card-title {
                padding: 10px;
            }
        }


        @media (max-width: 576px) {
            .store-guide-main-card {
                width: 49%;
            }

            .store-guide-main-card-inner {
                padding: 10px 0;
                font-size: 12px;
            }

            .store-guide-main-card-title {
                padding: 0;
                font-size: 14px;
            }

            .store-guide-main-card-description {
                font-size: 12px;
            }
        }


        @media (max-width: 320px) {
            .store-guide-main-card {
                width: 90%;
                margin-right: auto;
                margin-left: auto;
                margin-bottom: 10px;
            }

            .store-guide-main-card-inner {
                padding: 10px 5px;
                font-size: 14px;
            }

            .store-guide-main-card-title {
                font-size: 16px;
            }
        }


        /* ============================================================
           Image
        ============================================================ */

        .store-image {
            width: 100%;
            text-align: center;
        }


        .store-image img {
            display: block;

            max-width: 100%;
            height: auto;
            margin-right: auto;
            margin-left: auto;
        }


        .store-multi-photo {
            width: 100%;
            margin: 15px 0;
            text-align: center;
        }


        .store-multi-photo-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            justify-content: center;
            gap: 4px;
            width: 100%;
        }


        .store-multi-photo-item {
            flex: 0 0 auto;
            width: auto;
            min-width: 0;
            max-width: 100%;
            padding: 0;
            border: 0;
            background: transparent;
        }


        .store-multi-photo-item img {
            display: block;
            width: auto;
            max-width: 100%;
            height: auto;
            margin: 0 auto;
        }


        .store-multi-photo-caption {
            margin-top: 8px;
            color: #333;
            font-size: 13px;
            line-height: 1.5;
            text-align: center;
        }


        .store-multi-photo-item.store-image-modal-trigger {
            width: auto;
        }

        .store-multi-photo-carousel {
            position: relative;
            aspect-ratio: 1;
            touch-action: pan-y pinch-zoom;
        }

        .store-multi-photo-carousel [hidden] { display: none; }

        .store-multi-photo-carousel .store-multi-photo-item {
            width: 100%;
            height: 100%;
        }

        .store-multi-photo-carousel .store-multi-photo-item img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        @media (prefers-reduced-motion: no-preference) {
            .store-multi-photo-carousel .store-multi-photo-item:not([hidden]) {
                animation: multi-photo-slide-in 160ms ease-out;
            }
        }

        @keyframes multi-photo-slide-in {
            from { opacity: .55; }
            to { opacity: 1; }
        }

        .multi-photo-carousel-controls {
            position: absolute;
            inset: 0;
            pointer-events: none;
        }

        .multi-photo-carousel-controls button { pointer-events: auto; }

        .multi-photo-carousel-arrow {
            position: absolute;
            top: 50%;
            left: 0;
            transform: translateY(-50%);
            display: grid;
            place-items: center;
            width: 38px;
            height: 44px;
            padding: 0;
            border: 0;
            border-radius: 4px;
            color: #ef8500;
            background-color: rgb(255 255 255 / .72);
            cursor: pointer;
        }

        .multi-photo-carousel-arrow.is-next { right: 0; left: auto; }

        .multi-photo-carousel-arrow::before {
            width: 16px;
            height: 16px;
            border: solid currentColor;
            border-width: 0 0 2px 2px;
            transform: rotate(45deg);
            content: "";
        }

        .multi-photo-carousel-arrow.is-next::before { transform: rotate(225deg); }

        .multi-photo-carousel-dots {
            position: absolute;
            inset: auto 8px 5px;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
        }

        .multi-photo-carousel-dots button {
            width: 28px;
            height: 28px;
            display: grid;
            place-items: center;
            border: 0;
            border-radius: 50%;
            padding: 0;
            background: transparent;
            cursor: pointer;
        }

        .multi-photo-carousel-dots button::before {
            width: 20px;
            height: 20px;
            box-sizing: border-box;
            border-radius: 50%;
            border: 1px solid #fff;
            background: #bcbcbc;
            content: "";
        }

        .multi-photo-carousel-dots [aria-current]::before { background: #ef8500; }


        @media (max-width: 768px) {
            .store-multi-photo-item {
                flex: 0 1 100%;
                width: 100%;
            }

            .store-multi-photo-item.store-image-modal-trigger {
                width: 100%;
            }
        }


        .store-image-modal-trigger {
            display: block;
            width: 100%;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: zoom-in;
            text-align: inherit;
        }


        .store-image-modal-trigger:focus-visible {
            outline: 2px solid #e67e22;
            outline-offset: 3px;
        }


        .store-image-modal {
            position: fixed;
            inset: 0;
            z-index: 100000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: rgba(0, 0, 0, .82);
        }


        .store-image-modal.is-open {
            display: flex;
        }


        .store-image-modal-dialog {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            width: fit-content;
            max-width: 94vw;
            max-height: 92vh;
            padding: 22px 0 46px;
            background: #fff;
            border-radius: 4px;
        }


        .store-image-modal-dialog img {
            display: block;
            max-width: min(90vw, 820px);
            max-height: calc(92vh - 88px);
            object-fit: contain;
        }


        .store-image-modal-close {
            position: absolute;
            z-index: 2;
            top: 4px;
            right: 10px;
            width: 36px;
            height: 36px;
            padding: 0;
            border: 0;
            background: transparent;
            color: #222;
            font-size: 32px;
            line-height: 1;
            cursor: pointer;
        }


        .store-image-modal-nav {
            position: absolute;
            top: 50%;
            min-width: 46px;
            height: 48px;
            padding: 0 8px;
            transform: translateY(-50%);
            border: 0;
            border-radius: 2px;
            background: #fff;
            color: #222;
            font-size: 18px;
            line-height: 48px;
            cursor: pointer;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .15);
        }


        .store-image-modal-nav:disabled {
            display: none;
        }


        .store-image-modal-prev {
            left: 0;
        }


        .store-image-modal-next {
            right: 0;
        }


        .store-image-modal-counter {
            position: absolute;
            right: 0;
            bottom: 14px;
            left: 0;
            color: #333;
            font-size: 13px;
            text-align: center;
        }


        /* ============================================================
           Button
        ============================================================ */

        .store-button {
            box-sizing: border-box;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;

            width: 100%;
            min-height: 55px;

            padding: 0 24px;

            background: #ff9900;

            color: #fff !important;

            border-radius: 4px;

            font-size: 16px;
            font-weight: 700;

            text-decoration: none !important;
        }


        .store-button-icon {
            flex: 0 0 auto;

            width: 24px;
            height: 24px;

            fill: currentColor;
        }


        /* ============================================================
           Text Link
        ============================================================ */

        .store-text-link {
            color: #111 !important;

            text-decoration: underline !important;
        }


        /* ============================================================
           Info Card
        ============================================================ */

        .store-info-card {
            margin-bottom: 15px;
        }


        .store-info-card-title {
            margin:
                0 0 10px;

            padding-left: 10px;

            font-size: 16px;
        }


        .store-info-card-image {
            display: block;

            margin-bottom: 10px;
        }


        .store-info-card-image img {
            display: block;

            width: 100%;
            height: auto;

            border-radius: 4px;
        }


        .store-info-card-description {
            margin-bottom: 8px;

            font-size: 16px;
            line-height: 1.6;
        }


        .store-info-card-link {
            text-align: right;
        }


        .store-info-card-link a {
            color: #000 !important;

            text-decoration: underline !important;
        }


        /* ============================================================
           Product FAQ
        ============================================================ */

        .store-product-faq {
            width: 100%;

            color: #281600;

            font-size: 16px;
            line-height: 1.5;
        }


        .store-product-faq-item {
            margin-bottom: 15px;
        }


        .store-product-faq-item p {
            margin: 0;
        }


        .store-product-faq-question-label {
            color: #f00000;
        }


        .store-product-faq-answer-label {

            color: #0000ff;
        }


        .store-product-faq-last-item {
            position: relative;

            overflow: hidden;
        }


        .store-product-faq-last-item::after {
            position: absolute;

            right: 0;
            bottom: 0;
            left: 0;

            height: 100%;

            background:
                linear-gradient(
                    to bottom,
                    rgba(255, 255, 255, .6) 50%,
                    rgba(255, 255, 255, 1) 100%
                );

            content: '';

            pointer-events: none;
        }


        .store-product-faq-link {
            margin-top: 15px;

            text-align: right;
        }


        .store-product-faq-link a {
            color: #1a0dab !important;

            text-decoration: none !important;
        }


        /* ============================================================
           Product Reviews
        ============================================================ */

        .store-product-review-component {
            width: 100%;

            margin-top: 15px;
        }


        .store-product-review-component .reviews_area {
            display: grid;
            grid-template-columns: 30px minmax(0, 1fr);
            gap: 20px;
            align-items: start;

            margin: 0 0 10px;
        }


        .store-product-review-component .reviews_box {
            min-width: 0;
        }


        .store-product-review-component .rev-last-item {
            position: relative;
            overflow: hidden;
        }


        .store-product-review-component .rev-last-item::after {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;

            height: 100%;

            background: linear-gradient(
                to bottom,
                rgba(255, 255, 255, 0) 30%,
                rgba(255, 255, 255, 1) 100%
            );

            content: '';
            pointer-events: none;
            transition: opacity .5s ease-in-out;
        }


        .store-product-review-component .rev-last-item .rev-question {
            opacity: .6;
        }


        .store-product-review-component .rev-last-item .rev-answer {
            opacity: .3;
        }


        .store-product-review-link {
            margin-top: 10px;

            text-align: right;
        }


        .store-product-review-link a {
            color: #000 !important;

            text-decoration: underline !important;
        }


        @media (max-width: 768px) {

            .store-product-review-component .reviews_area {
                grid-template-columns: 24px minmax(0, 1fr);
                gap: 11px;
            }

        }


        @media (max-width: 768px) {

            .store-product-faq {
                font-size: 15px;
            }

        }


        /* ============================================================
           Accordion
        ============================================================ */

        .store-accordion {
            width: 100%;

            margin-bottom: 15px;

            background: #fff;

            border-bottom: 1px solid #e5e5e5;
        }


        .store-accordion-input {
            display: none;
        }


        .store-accordion-summary {
            position: relative;

            display: flex;
            justify-content: flex-start;
            align-items: center;

            padding: 15px;

            cursor: pointer;

            font-size: 19px;
            font-weight: 700;
        }


        .store-accordion-arrow {
            position: absolute;
            right: 20px;

            flex-shrink: 0;

            width: 10px;
            height: 10px;

            border-right: 2px solid #333;
            border-bottom: 2px solid #333;

            transform:
                rotate(45deg);

            transition:
                transform .3s;
        }


        .store-accordion-input:checked~.store-accordion-summary .store-accordion-arrow {
            transform:
                rotate(-135deg);
        }


        .store-accordion-content {
            display: grid;
            grid-template-rows: 0fr;
            grid-template-columns: minmax(0, 1fr);
            padding: 0 10px;
            visibility: hidden;
            transition: grid-template-rows .3s, padding .3s, visibility .3s;
        }

        .store-accordion-body {
            min-height: 0;
            overflow: hidden;
        }


        .store-accordion-input:checked~.store-accordion-content {
            grid-template-rows: 1fr;
            padding: 20px 10px 10px;
            visibility: visible;
        }


        /* ============================================================
           YouTube
        ============================================================ */
        .store-youtube--direct {
            margin: 15px 0;
        }


        .store-youtube-direct-content {
            padding: 0;
        }


        .store-youtube-title {
            margin-bottom: 8px;

            color: #281600;

            font-size: 18px;
            font-weight: 700;
        }


        .store-youtube-player {
            position: relative;

            width: 100%;
            aspect-ratio: 771 / 434;

            overflow: hidden;

            background: #111;
        }


        .store-youtube-play {
            position: relative;

            display: block;

            width: 100%;
            aspect-ratio: 771 / 434;

            padding: 0;

            background: #111;

            border: 0;

            cursor: pointer;
        }


        .store-youtube-play img,
        .store-youtube-player iframe {
            display: block;

            width: 100%;
            height: 100%;

            border: 0;

            object-fit: cover;
        }


        .store-youtube-player iframe {
            position: absolute;
            inset: 0;
        }


        .store-youtube-play-icon {
            position: absolute;
            top: 50%;
            left: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            width: 68px;
            height: 48px;

            padding-left: 4px;

            color: #fff;

            background: #e62117;

            border-radius: 11px;

            font-size: 23px;

            transform: translate(-50%, -50%);

            transition: transform .2s ease;
        }


        .store-youtube-play:hover .store-youtube-play-icon {
            transform: translate(-50%, -50%) scale(1.1);
        }


        .store-youtube-link {
            margin-top: 12px;

            text-align: right;
        }


        .store-youtube-link a {
            color: #000 !important;

            text-decoration: underline !important;
        }


        /* ============================================================
           Related Blogs
        ============================================================ */
        .store-related-blog-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .store-related-blog-item + .store-related-blog-item {
            margin-top: 24px;
        }


        .store-related-blog-image {
            flex: 0 0 30%;
            min-width: 0;
        }


        .store-related-blog-image img {
            display: block;

            width: 100%;
            height: auto;
        }


        .store-related-blog-body {
            flex: 1;
            min-width: 0;
        }


        .store-related-blog-body a {
            color: #000 !important;
        }


        .store-related-blog-body a:hover {
            text-decoration: underline !important;
        }


        /* ============================================================
           Shipping Schedule
        ============================================================ */

        .store-shipping-schedule {
            width: 100%;
        }


        .store-shipping-title {
            margin-bottom: 10px;
        }


        .store-shipping-intro {
            margin-bottom: 12px;

            line-height: 1.6;
        }


        .store-shipping-heading {
            display: flex;
            align-items: center;
            width: 100%;
            margin: 0;
        }


        .store-shipping-delivery {
            display: inline-block;
            width: auto;
            min-width: 0;
            padding: 0 5px 5px 0;
            text-align: left;
            font-size: 22px;
        }


        .store-shipping-delivery:first-child {
            flex: 0 0 220px;
            box-sizing: border-box;
        }


        .store-shipping-delivery:last-child {
            flex: 1 1 auto;
            text-align: left;
        }


        .store-shipping-badge {
            display: inline-block;
            padding: 5px;
            border-radius: 7px;
            font-weight: 700;
            text-align: center;
        }


        .store-shipping-delivery .store-shipping-badge {
            display: grid;
            width: 100%;
            box-sizing: border-box;
            padding: 8px 10px;
            font-size: 18px;
            line-height: 1.25;
        }


        .store-shipping-days {
            display: block;
            padding: 2px 5px;
            font-size: 22px;
            line-height: 1.3;
            text-align: left;
        }


        .store-theme-blue {
            background: #a9e2f6;
            color: #000;
        }


        .store-theme-pink {
            background: #ff93ff;
            color: #a428a5;
        }


        .store-theme-cyan {
            background: #66fffe;
            color: #000;
        }


        .store-theme-orange {
            background: #ffd3a3;

            color: #a85000;
        }


        .store-theme-gray {
            background: #e5e5e5;

            color: #444;
        }


        .store-shipping-table {
            width: 100%;
            margin-top: 10px;
            margin-bottom: 0;
            border-collapse: collapse;
            border: 1px solid #333;
            font-weight: 700;
        }


        .store-shipping-table td,
        .store-shipping-table th {
            padding: 2px 5px;

            border: 1px solid #333;

            text-align: center;
        }


        .store-shipping-table th {
            background: #d1e3f0;
        }


        .store-shipping-message-row td {
            background: #fff;
        }


        .store-shipping-label-row th,
        .store-shipping-date-row td {
            width: 50%;
            border-top: 1px solid #333;
            border-right: 0;
            border-bottom: 1px solid #333;
            border-left: 0;
        }


        .store-shipping-label-row th:first-child,
        .store-shipping-date-row td:first-child {
            border-right: 1px dotted #333;
        }


        .store-shipping-label-row th:first-child,
        .store-shipping-date-row td:first-child {
            background: #b5deff;
            color: #000;
        }


        .store-shipping-label-row th:nth-child(2),
        .store-shipping-date-row td:nth-child(2) {
            background: #ffcccc;
            color: #000;
        }


        .store-shipping-date-row td {
            padding-top: 4px;
            padding-bottom: 4px;
            font-size: 22px;
            letter-spacing: -1px;
        }


        .store-shipping-item-pink .store-shipping-days {
            color: #e60012;
        }


        .store-shipping-item-blue .store-shipping-days {
            color: #006ab1;
        }


        .store-shipping-item-cyan .store-shipping-days {
            color: #004140;
        }


        .store-shipping-item-orange .store-shipping-days {
            color: #a85000;
        }


        .store-shipping-item + .store-shipping-item {
            margin-top: 13px;
        }


        .store-shipping-footer {
            margin-top: 10px;
            font-size: 12px;
            line-height: 1.6;
            text-align: right;
            white-space: pre-line;
        }


        .store-shipping-group-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
        }


        @media (max-width: 576px) {
            .store-shipping-delivery {
                width: 50%;
                padding: 0;
                box-sizing: border-box;
            }


            .store-shipping-delivery:first-child,
            .store-shipping-delivery:last-child {
                flex: 0 0 50%;
            }


            .store-shipping-delivery .store-shipping-badge {
                padding: 4px 10px 1px;
                font-size: 5vw;
            }


            .store-shipping-days {
                font-size: 5vw;
            }


            .store-shipping-table td,
            .store-shipping-table th {
                padding: 2px 5px;
            }


            .store-shipping-date-row td {
                padding-top: 4px;
                padding-bottom: 4px;
                font-size: 5vw;
            }
        }


        /* ============================================================
           Template Button
        ============================================================ */

        .store-template-button {
            display: block;

            width: 80%;

            margin:
                15px auto;

            padding: 10px 20px;

            background: #f79647;

            color: #000 !important;

            border-radius: 6px;

            font-weight: 700;

            text-align: center;

            text-decoration: underline !important;
        }


        .store-template-button--data {
            box-sizing: border-box;

            display: inline-flex;
            align-items: center;
            justify-content: center;

            width: 100%;
            min-height: 55px;

            padding: 0 24px;

            font-size: 16px;
        }


        /* ============================================================
           Divider / Spacer
        ============================================================ */

        .store-divider {
            margin:
                20px 0;

            border: 0;
            border-top: 1px solid #ddd;
        }


        /* ============================================================
           Mobile
        ============================================================ */

        @media (max-width: 768px) {

            /* Keep the legacy product shell and CMS rows inside the mobile viewport. */
            body#top {
                overflow-x: hidden;
            }


            #wrapper,
            #content_wrapper,
            .product-layout-container {
                width: 100%;
                max-width: 100%;
                box-sizing: border-box;
            }


            .product-layout-row {
                flex-wrap: wrap !important;
                width: 100%;
                margin-left: 0;
                margin-right: 0;
            }


            .product-layout-column {
                flex:
                    0 0 100% !important;

                width:
                    100% !important;

                max-width:
                    100% !important;
            }


            .product-data-cms-page .product-layout-container {
                display: flex;
                flex-wrap: wrap;
            }


            .product-data-cms-page
            .product-layout-container
            > .product-layout-row {
                flex: 0 0 100%;
                width: 100%;
            }


            .product-data-cms-page
            .product-layout-container
            > .product-layout-row--single-template-button {
                flex: 0 0 50%;
                width: 50%;
            }


            .product-data-cms-page
            .product-layout-row:has(.store-template-button--data) {
                flex-wrap: nowrap !important;
            }


            .product-data-cms-page
            .product-layout-row:has(.store-template-button--data)
            .product-layout-column {
                flex:
                    0 0 var(--product-column-width) !important;

                width:
                    var(--product-column-width) !important;

                max-width:
                    var(--product-column-width) !important;
            }


            .store-product-inner {
                width:
                    100% !important;
            }


            .store-gallery-thumbnails {
                grid-template-columns:
                    repeat(var(--gallery-columns, 2),
                        minmax(0,
                            1fr));
            }

            [data-gallery-full-width] .store-gallery-thumbnails {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 4px;
                margin-top: 2px;
            }


            .store-product-title {
                font-size: 19px;
            }


            .product-cms-page {
                font-size: 3.47vw;
                line-height: 1.53;
            }


            .store-template-button {
                width: 100%;
            }


            .product-data-cms-page .store-template-button--data {
                min-height: 36px;
                margin-top: 6px;
                margin-bottom: 6px;
                padding: 7px 4px;
                font-size: 14px;
                white-space: nowrap;
            }

            @media (max-width: 768px) {
                .store-template-button {
                    width: 85%;
                }
            }

        }

        /* ============================================================
           OptionCardGrid / Plan Section
        ============================================================ */
        .store-option-card-grid {
            margin-bottom: 30px;
        }

        .product-d_feature_title {
            font-size: 16px;
            display: block;
            width: 100%;
            border-bottom: 1px solid #d2d2d2;
            padding: 0 0 15px !important;
            margin: 20px 0 20px !important;
            color: #f58904;
            font-weight: 700;
        }

        .tab-container {
            width: 100%;
            max-width: 1200px;
            margin: auto;
        }

        .tab-menu {
            display: flex;
            border-bottom: 1px solid #ddd;
        }

        .store-option-card-grid .tab-link {
            flex: 1;
            padding: 15px 20px;
            border: none;
            background: #faf7f5;
            cursor: pointer;
            font-weight: 700;
            color: #e67e22;
            white-space: nowrap;
            border-right: 1px solid #ddd;
            border-top: 4px solid transparent;
            border-bottom: 1px solid transparent;
            font-size: 13px;
            transition: all .2s;
            text-align: center;
        }

        .store-option-card-grid .tab-link:focus:not(:focus-visible) {
            outline: none;
        }

        .store-option-card-grid .tab-link.active {
            background: #fff;
            border-top: 4px solid #e67e22;
            border-left: 1px solid #e67e22;
            border-right: 1px solid #e67e22;
            color: #e67e22;
            border-bottom: 1px solid #fff;
            margin-bottom: -1px;
        }

        .tab-content {
            display: none;
            padding: 10px 0 0 !important;
            background: #fff !important;
        }

        .tab-content.active {
            display: block;
        }

        .grid-layout {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .itemz {
            flex: 1 1 calc(50% - 20px);
            min-width: 250px;
        }

        .itemz img {
            width: 100%;
            height: auto;
            border-radius: 4px;
            display: block;
        }

        .option-parts-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            row-gap: 8px;
        }

        .option-part-card {
            min-width: 0;
            text-align: center;
            line-height: 1.3;
        }

        .option-part-image {
            display: block;
            aspect-ratio: 1;
            overflow: hidden;
            border: 1px solid #d2d2d2;
            border-radius: 4px;
            background: #fff;
            box-shadow: 0 2px 5px #0002;
            margin-bottom: 4px;
        }

        .option-part-image img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .option-part-card .part-price,
        .option-part-card .part-price-with-tax {
            font-size: 14px;
        }

        .option-part-card .part-price { color: #222; }
        .option-part-card .part-price-with-tax { color: #737373; }

        .option-part-card .part-zoom {
            font-size: 10px;
            color: #222 !important;
            display: inline-block;
            text-decoration: underline;
        }

        .store-image-modal-description {
            box-sizing: border-box;
            width: 0;
            min-width: 100%;
            max-height: 20vh;
            overflow-y: auto;
            padding: 0 12px;
            margin: 4px 0;
            font-size: 12px;
            color: #333;
            white-space: pre-line;
            overflow-wrap: anywhere;
            text-align: left;
        }

        .store-image-modal.has-description .store-image-modal-dialog img {
            max-height: calc(72vh - 100px);
        }

        .store-image-modal-picture {
            position: relative;
        }

        .store-image-modal.has-description .store-image-modal-dialog {
            padding: 0 0 26px;
            background: transparent;
        }

        .store-image-modal.has-description .store-image-modal-picture {
            background: #fff;
            border-radius: 4px;
            overflow: hidden;
        }

        .store-image-modal.has-description .store-image-modal-description {
            padding: 0 44px 0 4px;
            color: #ddd;
            font-weight: 700;
            line-height: 1.2;
        }

        .store-image-modal.has-description .store-image-modal-counter {
            bottom: 8px;
            padding-left: 4px;
            color: #ccc;
            text-align: left;
        }

        .store-image-modal.has-description .store-image-modal-close {
            top: auto;
            bottom: 18px;
            right: 0;
            color: #ccc;
            font-size: 42px;
        }

        .part_link {
            width: 100%;
            margin-top: 20px;
            padding: 0 10px;
            text-align: center;
        }

        .part_link img {
            max-width: 570px;
            width: 100%;
            height: auto;
            border-radius: 6px;
        }

        .store-option-card-grid .new-text {
            font-size: 16px;
            line-height: 1.5;
            letter-spacing: .05em;
        }

        .store-option-card-grid .itemz > p {
            margin: 0;
        }

        .store-option-card-grid .option-card-title {
            font-weight: 700;
        }

        .store-option-card-grid .option-more-link {
            font-weight: 400;
            color: #000;
            text-decoration: underline;
        }

        .store-option-card-grid .option-more-link:hover {
            color: #e67e22;
        }

        @media (max-width: 768px) {
            .option-parts-row {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .store-option-card-grid .tab-link {
                padding: 10px 8px;
                font-size: 12px;
            }

            .itemz {
                flex: 1 1 100%;
            }
        }

        #content_wrapper > .store-cart-shortcut {
            position: fixed;
            z-index: 999;
            inset-inline-end: env(safe-area-inset-right, 0px);
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-sizing: border-box;
            width: 40px;
            min-height: 146px;
            padding: 10px 4px;
            background: #ffc107;
            color: #fff;
            font-size: 14px;
            line-height: 1;
            text-decoration: none;
        }

        #content_wrapper > .store-cart-shortcut:hover,
        #content_wrapper > .store-cart-shortcut:focus-visible {
            background: #d78c00;
            color: #fff;
            text-decoration: none;
        }

        #content_wrapper > .store-cart-shortcut:focus-visible {
            outline: 2px solid #563700;
            outline-offset: -4px;
        }

        #content_wrapper > .store-cart-shortcut .store-cart-shortcut-label {
            color: #fff;
            writing-mode: vertical-rl;
            text-orientation: upright;
            letter-spacing: 0.25em;
        }

        #content_wrapper:has(> .store-cart-shortcut) .store-rich-text > ul:only-child:has(> a:only-child[href="https://hotmobily.jp/order/cart.php"] > li) {
            display: none;
        }

        [data-product-slug="acrylic/connectable-acrylic-keyholder"] {
            --acrylic-copy-font: IwaUDGoDspPro-Th, sans-serif;
            --acrylic-table-spacing: -0.816px;
        }

        [data-product-slug="acrylic/connectable-acrylic-keyholder"] .store-product-title {
            padding: 0;
            font-size: 22px;
            font-weight: 500;
            line-height: normal;
            letter-spacing: var(--acrylic-table-spacing);
        }

        [data-product-slug="acrylic/connectable-acrylic-keyholder"] .store-rich-text:not(.store-rich-text-small),
        [data-product-slug="acrylic/connectable-acrylic-keyholder"] .price-matrix-description {
            font-family: var(--acrylic-copy-font);
            font-size: 16px;
            line-height: 1.5;
            letter-spacing: 0.8px;
        }

        [data-product-slug="acrylic/connectable-acrylic-keyholder"] .price-matrix table {
            font-family: var(--acrylic-copy-font);
            font-size: 13.6px;
            letter-spacing: var(--acrylic-table-spacing);
        }

        [data-product-slug="acrylic/connectable-acrylic-keyholder"] .price-matrix h4 {
            font-size: 17.6px;
            font-weight: 500;
            letter-spacing: var(--acrylic-table-spacing);
        }

        @media (max-width: 767px) {
            [data-product-slug="acrylic/connectable-acrylic-keyholder"] {
                --acrylic-table-spacing: -0.78px;
            }

            [data-product-slug="acrylic/connectable-acrylic-keyholder"] .store-product-title {
                line-height: 1.53;
            }

            [data-product-slug="acrylic/connectable-acrylic-keyholder"] .price-matrix table {
                font-size: 12.8px;
            }
        }
    </style>
@endsection


@section('content')
    <div class="product-cms-page{{ $isProductDataPage ? ' product-data-cms-page' : '' }}" data-product-slug="{{ $product->slug }}">
        @if ($importContentPreview ?? false)
            <p role="status" style="background:#fff5d8;padding:12px;margin:0 0 16px">
                Import preview. Return to the Products tab to create the draft.
            </p>
        @endif

        @php
            $layoutRows = is_array($layout['rows'] ?? null) ? $layout['rows'] : [];

            $beforeOrderRows = array_values(array_filter(
                $layoutRows,
                fn($row) => ($row['region'] ?? 'before_order') !== 'after_order'
            ));

            $afterOrderRows = array_values(array_filter(
                $layoutRows,
                fn($row) => ($row['region'] ?? 'before_order') === 'after_order'
            ));
        @endphp

        <div class="product-layout-container">
            @include('products.partials.layout-rows', [
                'rows' => $beforeOrderRows,
                'guideMain' => $guideMain ?? null,
                'guideItems' => $guideItems ?? collect(),
                'faqData' => $faqData ?? [],
                'reviewData' => $reviewData ?? [],
            ])

        </div>

        @if (!empty($orderSteps))
            @include('products.partials.admin-order-form', ['orderSteps' => $orderSteps, 'orderPricing' => $orderPricing ?? [], 'orderDependencies' => $orderDependencies ?? [], 'pdfSummaryCustomRows' => $pdfSummaryCustomRows ?? [], 'confirmSummaryCustomRows' => $confirmSummaryCustomRows ?? [], 'completeSummaryCustomRows' => $completeSummaryCustomRows ?? []])
        @elseif ($product->slug === 'rubberstrap' && empty($importContentPreview))
            @include('products.partials.order-form')
        @endif

        @if (count($afterOrderRows))
            <div class="product-layout-container product-layout-container-after-order">
                @include('products.partials.layout-rows', [
                    'rows' => $afterOrderRows,
                    'guideMain' => $guideMain ?? null,
                    'guideItems' => $guideItems ?? collect(),
                    'faqData' => $faqData ?? [],
                    'reviewData' => $reviewData ?? [],
                ])
            </div>
        @endif

    </div>

    @if ($product instanceof \App\Models\Product && $product->order_flow === 'cart' && empty($visualEditorPreview) && empty($importContentPreview))
        <a class="store-cart-shortcut" href="{{ route('cart.index') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M6.29977 5H21L19 12H7.37671M20 16H8L6 3H3M9 20C9 20.5523 8.55228 21 8 21C7.44772 21 7 20.5523 7 20C7 19.4477 7.44772 19 8 19C8.55228 19 9 19.4477 9 20ZM20 20C20 20.5523 19.5523 21 19 21C18.4477 21 18 20.5523 18 20C18 19.4477 18.4477 19 19 19C19.5523 19 20 19.4477 20 20Z"/>
            </svg>
            <span class="store-cart-shortcut-label" lang="ja">カート情報</span>
        </a>
    @endif

    <div
        class="store-image-modal"
        data-store-image-modal
        aria-hidden="true"
    >
        <div
            class="store-image-modal-dialog"
            role="dialog"
            aria-modal="true"
            aria-label="Image preview"
        >
            <button
                type="button"
                class="store-image-modal-close"
                data-store-image-modal-close
                aria-label="Close image preview"
            >
                ×
            </button>

            <div class="store-image-modal-picture">
            <button
                type="button"
                class="store-image-modal-nav store-image-modal-prev"
                data-store-image-modal-prev
                aria-label="Previous image"
            >
                戻る
            </button>

            <img
                src=""
                alt=""
                data-store-image-modal-image
            >

            <button
                type="button"
                class="store-image-modal-nav store-image-modal-next"
                data-store-image-modal-next
                aria-label="Next image"
            >
                次へ
            </button>
            </div>

            <div
                class="store-image-modal-description"
                data-store-image-modal-description
                hidden
            ></div>

            <div
                class="store-image-modal-counter"
                data-store-image-modal-counter
                aria-live="polite"
            ></div>
        </div>
    </div>
@endsection


@push('scripts')
    <script src="{{ asset('js/price-matrix.js') }}?v={{ filemtime(public_path('js/price-matrix.js')) }}"></script>
    <script src="{{ asset('js/attachment-gallery.js') }}?v={{ filemtime(public_path('js/attachment-gallery.js')) }}"></script>
    <script src="{{ asset('js/multi-photo-carousel.js') }}?v={{ filemtime(public_path('js/multi-photo-carousel.js')) }}"></script>
    <script src="{{ asset('js/product-catalog.js') }}"></script>
    <script src="{{ asset('js/x-posts.js') }}?v={{ filemtime(public_path('js/x-posts.js')) }}"></script>
    @if ($product->slug === 'rubberstrap' && empty($orderSteps) && empty($importContentPreview))
        <script type="text/javascript" src="/js/_setToInput_2026.js?v=1.01"></script>
        <script type="text/javascript" src="/js/validation_new.js?v=1.11"></script>
        <script type="text/javascript" src="/products/js/calendar_n2.js?v=3.17"></script>
        <script type="text/javascript" src="/products/js/date.js"></script>
        <script type="text/javascript" src="/js/pdf_rubber-campaign.js"></script>
        <script type="text/javascript" src="/js/common.js?v=1.02"></script>

        <script>
            /* The dynamic URL does not end in /rubberstrap/, so keep the
             * legacy attachment lookup on its Laravel endpoint. */
            window.getPartData = function(value) {
                if (!window.jQuery) return;

                window.jQuery.get(
                    @json(route('products.rubberstrap.part')),
                    { c: 'passed' },
                    function(data) {
                        var parts = typeof data === 'string' ? JSON.parse(data) : data;

                        window.parts_obj = (parts || []).find(function(part) {
                            return part.part_name === value;
                        });

                        if (window.parts_obj && typeof window.setToInput === 'function') {
                            window.setToInput();
                        }
                    }
                );
            };
        </script>
    @endif

    <script>
        document.addEventListener(
            'DOMContentLoaded',
            function() {

                /*
                |--------------------------------------------------------------------------
                | YouTube
                |--------------------------------------------------------------------------
                */
                document
                    .querySelectorAll(
                        '.store-youtube-play'
                    )
                    .forEach(
                        function(button) {

                            button.addEventListener(
                                'click',
                                function() {

                                    const youtubeId =
                                        String(
                                            button.dataset.youtubeId
                                            ?? ''
                                        );


                                    if (!/^[A-Za-z0-9_-]{11}$/.test(youtubeId)) {

                                        return;

                                    }


                                    const iframe =
                                        document.createElement(
                                            'iframe'
                                        );


                                    iframe.src =
                                        'https://www.youtube-nocookie.com/embed/'
                                        + youtubeId
                                        + '?autoplay=1&rel=0';

                                    iframe.title =
                                        button.getAttribute(
                                            'aria-label'
                                        )
                                        ?? 'YouTube video';

                                    iframe.allow =
                                        'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';

                                    iframe.allowFullscreen =
                                        true;


                                    button.replaceWith(
                                        iframe
                                    );

                                },
                                {
                                    once: true,
                                }
                            );

                        }
                    );

                /*
                |--------------------------------------------------------------------------
                | Product Gallery
                |--------------------------------------------------------------------------
                */

                document
                    .querySelectorAll(
                        '[data-store-gallery]'
                    )
                    .forEach(
                        function(gallery) {

                            const main =
                                gallery.querySelector(
                                    '[data-gallery-main]'
                                );


                            const modal =
                                gallery.querySelector(
                                    '[data-gallery-modal]'
                                );


                            const modalImage =
                                gallery.querySelector(
                                    '[data-gallery-modal-image]'
                                );


                            const close =
                                gallery.querySelector(
                                    '[data-gallery-modal-close]'
                                );


                            const thumbs =
                                Array.from(
                                    gallery.querySelectorAll(
                                        '[data-gallery-thumb]'
                                    )
                                );

                            if (gallery.hasAttribute('data-gallery-full-width')) {
                                const row = gallery.closest('.product-layout-row');
                                const strip = gallery.querySelector('.store-gallery-thumbnails');
                                if (row && strip && main && !gallery.closest('.store-accordion-content')) {
                                    const mobile = window.matchMedia('(max-width: 768px)');
                                    row.classList.add('product-layout-row--full-gallery-thumbnails');
                                    const placeThumbnails = function () {
                                        strip.classList.toggle('store-gallery-thumbnails--full-width', !mobile.matches);
                                        if (mobile.matches) {
                                            main.parentElement.after(strip);
                                        } else {
                                            row.append(strip);
                                        }
                                    };
                                    mobile.addEventListener('change', placeThumbnails);
                                    placeThumbnails();
                                }
                            }


                            let currentIndex = 0;
                            let autoTimer = null;


                            function activateThumb(index) {

                                if (!thumbs.length || !main) return;

                                currentIndex = index;

                                const src = thumbs[index].dataset.gallerySrc;

                                if (src) main.src = src;

                                const alt = thumbs[index].dataset.galleryAlt;

                                if (alt !== undefined) {
                                    main.alt = alt;
                                    if (modalImage) modalImage.alt = alt;
                                }

                                thumbs.forEach(function(item) {
                                    item.classList.remove('is-active');
                                });

                                thumbs[index].classList.add('is-active');

                            }


                            function startAutoSlide() {

                                if (thumbs.length <= 1) return;

                                autoTimer = setInterval(function() {

                                    activateThumb(
                                        (currentIndex + 1) % thumbs.length
                                    );

                                }, 4000);

                            }


                            function stopAutoSlide() {

                                clearInterval(autoTimer);
                                autoTimer = null;

                            }


                            function restartAutoSlide() {

                                stopAutoSlide();
                                startAutoSlide();

                            }


                            thumbs.forEach(
                                function(thumb, index) {

                                    thumb.addEventListener(
                                        'click',
                                        function() {

                                            activateThumb(index);
                                            restartAutoSlide();

                                        }
                                    );

                                }
                            );


                            main
                                ?.addEventListener(
                                    'click',
                                    function() {

                                        if (
                                            !modal ||
                                            !modalImage
                                        ) {

                                            return;

                                        }


                                        modalImage.src =
                                            main.src;


                                        modalImage.alt =
                                            main.alt;


                                        modal
                                            .classList
                                            .add(
                                                'is-open'
                                            );


                                        document
                                            .body
                                            .style
                                            .overflow =
                                            'hidden';


                                        stopAutoSlide();

                                    }
                                );


                            function closeModal() {
                                modal
                                    ?.classList
                                    .remove(
                                        'is-open'
                                    );


                                document
                                    .body
                                    .style
                                    .overflow =
                                    '';


                                restartAutoSlide();
                            }


                            close
                                ?.addEventListener(
                                    'click',
                                    closeModal
                                );


                            modal
                                ?.addEventListener(
                                    'click',
                                    function(event) {

                                        if (
                                            event.target ===
                                            modal
                                        ) {

                                            closeModal();

                                        }

                                    }
                                );


                            // Start auto-slideshow
                            startAutoSlide();

                        }
                    );


                document
                    .addEventListener(
                        'keydown',
                        function(event) {

                            if (
                                event.key !==
                                'Escape'
                            ) {

                                return;

                            }


                            document
                                .querySelectorAll(
                                    '.store-gallery-modal.is-open'
                                )
                                .forEach(
                                    function(modal) {

                                        modal
                                            .classList
                                            .remove(
                                                'is-open'
                                            );

                                    }
                                );


                            document
                                .body
                                .style
                                .overflow =
                                '';

                        }
                    );


                /*
                |--------------------------------------------------------------------------
                | Optional Image Modal Gallery
                |--------------------------------------------------------------------------
                */
                const allImageModalTriggers = Array.from(
                    document.querySelectorAll(
                        '[data-store-image-modal-trigger]'
                    )
                );

                let imageModalTriggers = allImageModalTriggers;

                const imageModal = document.querySelector(
                    '[data-store-image-modal]'
                );

                const imageModalImage = imageModal?.querySelector(
                    '[data-store-image-modal-image]'
                );

                const imageModalClose = imageModal?.querySelector(
                    '[data-store-image-modal-close]'
                );

                const imageModalPrevious = imageModal?.querySelector(
                    '[data-store-image-modal-prev]'
                );

                const imageModalNext = imageModal?.querySelector(
                    '[data-store-image-modal-next]'
                );

                const imageModalCounter = imageModal?.querySelector(
                    '[data-store-image-modal-counter]'
                );

                let imageModalIndex = 0;
                let imageModalReturnFocus = null;
                let imageModalPreviousOverflow = '';

                const imageModalDescription = imageModal?.querySelector('[data-store-image-modal-description]');

                function updateImageModal(index) {
                    if (!imageModalImage || !imageModalTriggers.length) {
                        return;
                    }

                    imageModalIndex = (
                        index + imageModalTriggers.length
                    ) % imageModalTriggers.length;

                    const trigger = imageModalTriggers[imageModalIndex];

                    imageModalImage.src =
                        trigger.dataset.imageModalSrc || '';
                    imageModalImage.alt =
                        trigger.dataset.imageModalAlt || '';

                    if (imageModalDescription) {
                        const description = trigger.dataset.imageModalDescription || '';
                        imageModalDescription.textContent = description;
                        imageModalDescription.hidden = !description.trim();
                        imageModal.classList.toggle('has-description', Boolean(description.trim()));
                    }

                    if (imageModalCounter) {
                        imageModalCounter.textContent =
                            `Image ${imageModalIndex + 1} of ${imageModalTriggers.length}`;
                    }

                    const hasMultipleImages = imageModalTriggers.length > 1;

                    if (imageModalPrevious) {
                        imageModalPrevious.disabled = !hasMultipleImages;
                    }

                    if (imageModalNext) {
                        imageModalNext.disabled = !hasMultipleImages;
                    }
                }

                function closeImageModal() {
                    if (!imageModal?.classList.contains('is-open')) return;
                    imageModal?.classList.remove('is-open');
                    imageModal?.setAttribute('aria-hidden', 'true');
                    imageModalTriggers = allImageModalTriggers;
                    document.body.style.overflow = imageModalPreviousOverflow;
                    if (imageModalReturnFocus?.isConnected) imageModalReturnFocus.focus({preventScroll: true});
                }

                allImageModalTriggers.forEach(function(trigger) {
                    trigger.addEventListener('click', function(event) {
                        event.preventDefault();
                        const group = trigger.dataset.imageModalGroup || '';

                        imageModalTriggers = group
                            ? allImageModalTriggers.filter(function(item) {
                                return item.dataset.imageModalGroup === group;
                            })
                            : allImageModalTriggers;

                        const index = Math.max(
                            0,
                            imageModalTriggers.indexOf(trigger)
                        );

                        updateImageModal(index);
                        imageModalReturnFocus = document.activeElement;
                        imageModalPreviousOverflow = document.body.style.overflow;
                        imageModal?.classList.add('is-open');
                        imageModal?.setAttribute('aria-hidden', 'false');
                        document.body.style.overflow = 'hidden';
                        imageModalClose?.focus({preventScroll: true});
                    });
                });

                document.querySelectorAll('.option-parts-row .part-zoom').forEach(function (link) {
                    link.addEventListener('click', function (event) {
                        const trigger = link.closest('.option-part-card')?.querySelector('[data-store-image-modal-trigger]');
                        if (trigger) {
                            event.preventDefault();
                            trigger.click();
                        }
                    });
                });

                imageModalClose?.addEventListener(
                    'click',
                    closeImageModal
                );

                imageModalPrevious?.addEventListener('click', function() {
                    updateImageModal(imageModalIndex - 1);
                });

                imageModalNext?.addEventListener('click', function() {
                    updateImageModal(imageModalIndex + 1);
                });

                imageModal?.addEventListener('click', function(event) {
                    if (event.target === imageModal) {
                        closeImageModal();
                    }
                });

                document.addEventListener('keydown', function(event) {
                    if (!imageModal?.classList.contains('is-open')) {
                        return;
                    }

                    if (event.key === 'Escape') {
                        closeImageModal();
                    } else if (event.key === 'Tab') {
                        const controls = Array.from(imageModal.querySelectorAll('button:not([disabled])')).filter(el => el.getClientRects().length);
                        const first = controls[0], last = controls[controls.length - 1];
                        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
                        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
                    } else if (event.key === 'ArrowLeft') {
                        updateImageModal(imageModalIndex - 1);
                    } else if (event.key === 'ArrowRight') {
                        updateImageModal(imageModalIndex + 1);
                    }
                });


                /*
                |--------------------------------------------------------------------------
                | Shipping Calendar
                |--------------------------------------------------------------------------
                */

                const shippingTargets =
                    document.querySelectorAll(
                        '[data-shipping-date-days]'
                    );


                const shippingStartTargets =
                    document.querySelectorAll(
                        '[data-shipping-start-time]'
                    );


                if (
                    shippingTargets.length ||
                    shippingStartTargets.length
                ) {

                    loadShippingCalendar();

                }


                async function loadShippingCalendar() {
                    try {

                        const today =
                            getTokyoDateKey();


                        const calculator = window.ShippingDateCalculator;
                        const maxTableDays = Array.from(shippingTargets)
                            .filter(element => element.hasAttribute('data-shipping-short-date'))
                            .reduce((max, element) => Math.max(max, Number(element.dataset.shippingDateDays)), 0);
                        const calendarDays = calculator.calendarDaysFor(maxTableDays);
                        const to =
                            addDays(
                                today,
                                calendarDays
                            );


                        const response =
                            await fetch(
                                `/api/v1/holidays?from=${
                            encodeURIComponent(
                                today
                            )
                        }&to=${
                            encodeURIComponent(
                                to
                            )
                        }&calendar_type=normal`, {
                                    headers: {
                                        'Accept': 'application/json',
                                    },
                                }
                            );


                        const result =
                            await response.json();


                        if (
                            !response.ok
                        ) {

                            throw result;

                        }


                        const holidays =
                            extractHolidays(
                                result
                            );


                        // Keep the legacy holiday type because the original
                        // calculator treats type2 (sales holiday) differently
                        // from type3 (factory holiday).
                        const holidayMap =
                            new Map();


                        holidays.forEach(
                            function(holiday) {

                                const type =
                                    String(
                                        holiday.holiday_type ??
                                        holiday.type ??
                                        ''
                                    );


                                const date =
                                    String(
                                        holiday.holiday_date ??
                                        holiday.date ??
                                        ''
                                    )
                                    .slice(
                                        0,
                                        10
                                    );


                                if (
                                    date && [
                                        'type1',
                                        'type2',
                                        'type3',
                                    ]
                                    .includes(
                                        type
                                    )
                                ) {

                                    if (!holidayMap.has(date)) {
                                        holidayMap.set(date, new Set());
                                    }

                                    holidayMap.get(date).add(type);

                                }

                            }
                        );


                        shippingTargets
                            .forEach(
                                function(element) {

                                    const days =
                                        Number(
                                            element.dataset
                                            .shippingDateDays ??
                                            0
                                        );


                                    if (element.hasAttribute('data-shipping-short-date')) {
                                        const date = calculator.calculate(today, days, holidayMap, getTokyoHour() >= 12, calendarDays);
                                        if (date) element.textContent = calculator.formatShort(date);
                                        return;
                                    }

                                    const date =
                                        calculateShippingDate(

                                            today,

                                            days,

                                            holidayMap

                                        );


                                    element.textContent =
                                        formatJapaneseDate(
                                            date
                                        );

                                }
                            );


                        const startDateText =
                            formatJapaneseDateTime();


                        shippingStartTargets
                            .forEach(
                                function(element) {

                                    element.textContent =
                                        startDateText;

                                }
                            );

                    } catch (error) {

                        console.error(
                            'Shipping calendar error:',
                            error
                        );


                        shippingTargets
                            .forEach(
                                function(element) {

                                    if (!element.hasAttribute('data-shipping-short-date')) {
                                        element.textContent = '-';
                                    }

                                }
                            );

                    }
                }


                function extractHolidays(
                    result
                ) {
                    if (
                        Array.isArray(
                            result
                        )
                    ) {

                        return result;

                    }


                    if (
                        Array.isArray(
                            result?.data
                        )
                    ) {

                        return result.data;

                    }


                    if (
                        Array.isArray(
                            result
                            ?.data
                            ?.holidays
                        )
                    ) {

                        return result
                            .data
                            .holidays;

                    }


                    if (
                        Array.isArray(
                            result
                            ?.holidays
                        )
                    ) {

                        return result.holidays;

                    }


                    return [];
                }


                function calculateShippingDate(
                    startDate,
                    days,
                    holidayMap
                ) {
                    let date =
                        startDate;


                    let count =
                        0;


                    days =
                        Math.max(
                            0,
                            Math.floor(
                                Number(
                                    days
                                ) ||
                                0
                            )
                        );


                    if (days <= 0) {
                        return date;
                    }


                    // The legacy site accepts manuscripts until 12:00 JST.
                    // After that cutoff production starts on the next date.
                    if (getTokyoHour() >= 12) {
                        date = addDays(date, 1);
                    }


                    let safety = 0;


                    while (count < days) {
                        const weekday =
                            getTokyoWeekday(date);

                        const holidayTypes =
                            holidayMap.get(date) ||
                            new Set();

                        // Match original check_holiday.php: Sundays and
                        // factory holidays do not count as production days;
                        // sales holidays still count toward production.
                        if (
                            weekday !== 0 &&
                            !holidayTypes.has('type3')
                        ) {
                            count++;
                        }


                        if (count >= days) {
                            // A shipment cannot leave on Saturday, Sunday,
                            // a sales holiday, or a factory holiday. Keep
                            // advancing without counting more production days.
                            while (isShippingBlocked(date, holidayMap)) {
                                date = addDays(date, 1);

                                if (++safety > 1500) {
                                    throw new Error(
                                        'Shipping calculation exceeded safety limit.'
                                    );
                                }
                            }

                            return date;
                        }


                        if (++safety > 1500) {
                            throw new Error(
                                'Shipping calculation exceeded safety limit.'
                            );
                        }


                        date = addDays(date, 1);
                    }


                    return date;
                }


                function getTokyoHour() {
                    const hour =
                        new Intl.DateTimeFormat(
                            'en-US', {
                                timeZone: 'Asia/Tokyo',
                                hour: '2-digit',
                                hour12: false,
                            }
                        ).format(
                            new Date()
                        );


                    return Number(hour) % 24;
                }


                function getTokyoWeekday(dateKey) {
                    const [year, month, day] =
                        dateKey.split('-').map(Number);


                    return new Date(
                        Date.UTC(year, month - 1, day, 12)
                    ).getUTCDay();
                }


                function isShippingBlocked(dateKey, holidayMap) {
                    const weekday =
                        getTokyoWeekday(dateKey);

                    const holidayTypes =
                        holidayMap.get(dateKey) ||
                        new Set();


                    return (
                        weekday === 0 ||
                        weekday === 6 ||
                        holidayTypes.has('type2') ||
                        holidayTypes.has('type3')
                    );
                }


                function getTokyoDateKey() {
                    const parts =
                        new Intl
                        .DateTimeFormat(
                            'en-CA', {
                                timeZone: 'Asia/Tokyo',

                                year: 'numeric',

                                month: '2-digit',

                                day: '2-digit',
                            }
                        )
                        .formatToParts(
                            new Date()
                        );


                    const values = {};


                    parts.forEach(
                        function(part) {

                            values[
                                    part.type
                                ] =
                                part.value;

                        }
                    );


                    return (

                        values.year

                        +

                        '-'

                        +

                        values.month

                        +

                        '-'

                        +

                        values.day

                    );
                }


                function addDays(
                    dateKey,
                    amount
                ) {
                    const [
                        year,
                        month,
                        day
                    ] =
                    dateKey
                        .split('-')
                        .map(
                            Number
                        );


                    const date =
                        new Date(
                            Date.UTC(
                                year,
                                month - 1,
                                day
                            )
                        );


                    date.setUTCDate(
                        date.getUTCDate() +
                        Number(
                            amount
                        )
                    );


                    return (

                        date.getUTCFullYear()

                        +

                        '-'

                        +

                        String(
                            date.getUTCMonth() +
                            1
                        )
                        .padStart(
                            2,
                            '0'
                        )

                        +

                        '-'

                        +

                        String(
                            date.getUTCDate()
                        )
                        .padStart(
                            2,
                            '0'
                        )

                    );
                }


                function formatJapaneseDate(
                    dateKey
                ) {
                    const [
                        year,
                        month,
                        day
                    ] =
                    dateKey
                        .split('-')
                        .map(
                            Number
                        );


                    const date =
                        new Date(
                            Date.UTC(
                                year,
                                month - 1,
                                day,
                                12
                            )
                        );


                    const parts =
                        new Intl
                        .DateTimeFormat(
                            'ja-JP', {
                                timeZone: 'Asia/Tokyo',

                                month: '2-digit',

                                day: '2-digit',

                                weekday: 'short',
                            }
                        )
                        .formatToParts(
                            date
                        );


                    const values = {};


                    parts.forEach(
                        function(part) {

                            values[
                                part.type
                            ] = part.value;

                        }
                    );


                    return `${values.month}月${values.day}日(${values.weekday})`;
                }


                function formatJapaneseDateTime() {
                    const parts =
                        new Intl
                        .DateTimeFormat(
                            'ja-JP', {
                                timeZone: 'Asia/Tokyo',
                                month: '2-digit',
                                day: '2-digit',
                                weekday: 'short',
                                hour: '2-digit',
                                minute: '2-digit',
                                hour12: false,
                            }
                        )
                        .formatToParts(
                            new Date()
                        );


                    const values = {};


                    parts.forEach(
                        function(part) {

                            values[
                                part.type
                            ] = part.value;

                        }
                    );


                    return `${values.month}月${values.day}日(${values.weekday}) ${values.hour}:${values.minute}`;
                }


                /*
                |--------------------------------------------------------------------------
                | Smooth Scroll to Block & Accordion Auto-Open
                |--------------------------------------------------------------------------
                */

                function navigateToBlock(targetId) {
                    if (!targetId) return;

                    const cleanId =
                        targetId.replace(/^#/, '').trim();

                    const targetEl =
                        document.getElementById(cleanId);

                    if (!targetEl) return;

                    // If target or ancestor is an accordion, ensure it is open
                    const accordion =
                        targetEl.closest('.store-accordion') ||
                        targetEl.querySelector('.store-accordion');

                    if (accordion) {
                        const input =
                            accordion.querySelector('.store-accordion-input');
                        if (input) {
                            input.checked = true;
                        }
                    }

                    const headerOffset = 80;
                    const elementPosition =
                        targetEl.getBoundingClientRect().top;
                    const offsetPosition =
                        elementPosition + window.pageYOffset - headerOffset;

                    window.scrollTo({
                        top: Math.max(0, offsetPosition),
                        behavior: 'smooth'
                    });
                }

                document.addEventListener('click', function(event) {
                    const link =
                        event.target.closest('a[href*="#"]');

                    if (!link) return;

                    const href =
                        link.getAttribute('href');

                    if (!href) return;

                    const hashIndex =
                        href.indexOf('#');

                    if (hashIndex === -1) return;

                    const path =
                        href.substring(0, hashIndex);
                    const hash =
                        href.substring(hashIndex + 1);

                    if (!hash) return;

                    // Check if current page
                    if (
                        path === '' ||
                        path === window.location.pathname ||
                        href.startsWith(window.location.origin + window.location.pathname + '#')
                    ) {
                        const targetEl =
                            document.getElementById(hash);

                        if (targetEl) {
                            event.preventDefault();
                            navigateToBlock(hash);
                            try {
                                history.pushState(null, '', '#' + hash);
                            } catch (e) {}
                        }
                    }
                });

                if (window.location.hash) {
                    setTimeout(function() {
                        navigateToBlock(window.location.hash);
                    }, 350);
                }

                /*
                |--------------------------------------------------------------------------
                | OptionCardGrid Tabs
                |--------------------------------------------------------------------------
                */
                document.addEventListener('click', function(e) {
                    const tabBtn =
                        e.target.closest('.tab-link[data-tab-target]');
                    if (!tabBtn) return;

                    const container =
                        tabBtn.closest('.store-option-card-grid');
                    if (!container) return;

                    const targetTabId =
                        tabBtn.getAttribute('data-tab-target');
                    if (!targetTabId) return;

                    container.querySelectorAll('.tab-link').forEach(function(b) {
                        b.classList.remove('active');
                    });
                    container.querySelectorAll('.tab-content').forEach(function(p) {
                        p.classList.remove('active');
                        p.style.display = 'none';
                    });

                    tabBtn.classList.add('active');
                    const targetPane =
                        container.querySelector('#' + targetTabId);
                    if (targetPane) {
                        targetPane.classList.add('active');
                        targetPane.style.display = 'block';
                    }
                });

            }
        );
    </script>
@endpush
