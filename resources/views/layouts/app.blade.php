<!DOCTYPE html>
<html lang="en">
<head>
    @stack('styles')
    <meta charset="UTF-8">
    <title>CryptoDash</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        body {
            margin: 0;
            font-family: sans-serif;
            background: #121212;
            color: #eee;
            display: flex;
            height: 100vh;
        }
        .main {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
        }
        .sidebar {
            width: 250px;
            background: #1e1e1e;
            padding: 2rem 1rem;
            border-left: 1px solid #333;
            box-shadow: -2px 0 10px #000;
        }
        .sidebar h3 {
            margin-top: 0;
            font-size: 1.2rem;
            border-bottom: 1px solid #444;
            padding-bottom: 0.5rem;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
        }
        .sidebar li {
            margin: 1rem 0;
        }
        .sidebar a {
            color: #eee;
            text-decoration: none;
            font-weight: bold;
        }
        .sidebar a:hover {
            color: #00ffcc;
        }
    </style>
</head>
@stack('scripts')
<body>
    <div class="main">
        @yield('content')
    </div>
    <div class="sidebar">
        <h3>Navigation</h3>
        <ul>
            <li><a href="{{ route('market') }}">Markets</a></li>
            <li><a href="{{ route('airdrops') }}">Airdrops</a></li>
        </ul>
    </div>
</body>
</html>
