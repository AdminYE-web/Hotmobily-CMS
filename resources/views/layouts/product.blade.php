<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    @yield('head')
</head>

<body id="top" @if($visualEditorPreview ?? false) data-visual-editor-preview @endif>
    <!-- :: header start :: -->
    @include('partials.header')
    <!-- :: header end :: -->

    <!-- globalNavi -->
    @include('partials.legacy-navigation')
    <!-- globalNavi End -->

    <!-- :: wrapper start :: -->
    <div id="wrapper">
        <!-- sidemenu-->
        @include('partials.legacy-sidebar')
        <!-- sidemenu End -->

        <!-- :: content_wrapper start :: -->
        <div id="content_wrapper" class="scrollingPanel">
            @if (!($visualEditorPreview ?? false) && !request()->routeIs('cart.*') && count(session('configured_cart.items', [])))
                <p style="text-align: right;"><a href="{{ route('cart.index') }}">カートを見る（{{ count(session('configured_cart.items')) }}）</a></p>
            @endif
            @yield('content')
        </div>
        <!-- :: content_wrapper end :: -->
    </div>
    <!-- :: wrapper end :: -->

    <!--フッター ここから-->
    @include('partials.footer')
    <!--フッター ここまで-->

    @stack('scripts')
    @if ($visualEditorPreview ?? false)
        <link rel="stylesheet" href="{{ asset('admin/css/product-content-visual-preview.css') }}">
        <script src="{{ asset('admin/js/product-content-visual-preview.js') }}"></script>
    @endif
</body>

</html>
