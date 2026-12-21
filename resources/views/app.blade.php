<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Service Queue</title>
    @viteReactRefresh
    @vite(['resources/js/app.jsx'])
</head>
<body>
    {{-- app.jsx picks the React page to render from data-page --}}
    <div id="root" data-page="{{ $page }}"></div>
</body>
</html>
