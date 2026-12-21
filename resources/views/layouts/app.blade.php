<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Service Queue</title>
    <style>
        :root { --ink:#1d2330; --muted:#5d6678; --line:#d9dde5; --bg:#f6f7f9; --accent:#1f5fbf; --bad:#b3261e; --ok:#1b7a43; }
        * { box-sizing: border-box; }
        body { margin:0; font:16px/1.5 system-ui, sans-serif; color:var(--ink); background:var(--bg); }
        main { max-width:1100px; margin:0 auto; padding:24px 16px 48px; }
        h1 { font-size:1.5rem; margin:0 0 16px; }
        h2 { font-size:1rem; margin:0 0 8px; }
        .card { background:#fff; border:1px solid var(--line); border-radius:6px; padding:16px; }
        label { display:block; font-weight:600; margin-bottom:4px; }
        input { width:100%; padding:10px; font:inherit; border:1px solid var(--line); border-radius:4px; }
        input:focus-visible, button:focus-visible { outline:3px solid var(--accent); outline-offset:1px; }
        button { font:inherit; padding:9px 16px; border:1px solid var(--accent); background:var(--accent); color:#fff; border-radius:4px; cursor:pointer; }
        button.secondary { background:#fff; color:var(--accent); }
        button.danger { background:#fff; color:var(--bad); border-color:var(--bad); }
        button:disabled { opacity:.5; cursor:not-allowed; }
        .error { color:var(--bad); margin:8px 0 0; min-height:1.5em; }
        .muted { color:var(--muted); }
        .topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; }
        .topbar h1 { margin:0; }
        [hidden] { display:none !important; }
    </style>
</head>
<body>
<main>@yield('content')</main>
@stack('scripts')
</body>
</html>
