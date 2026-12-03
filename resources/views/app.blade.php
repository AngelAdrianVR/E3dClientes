<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f172a">

        <title inertia>{{ config('app.name', 'Emblems 3D') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|manrope:400,500,600,700,800&display=swap" rel="stylesheet" />

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

        <style>
            #app-splash {
                position: fixed;
                inset: 0;
                z-index: 9999;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 1.25rem;
                background: radial-gradient(circle at 20% 20%, #1e293b 0%, #0f172a 45%, #020617 100%);
                transition: opacity .4s ease, visibility .4s ease;
            }
            #app-splash.is-hidden {
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
            }
            #app-splash img {
                width: 150px;
                filter: drop-shadow(0 18px 30px rgba(0,0,0,.45));
                animation: splash-pop .7s cubic-bezier(.2,.9,.3,1.2) both;
            }
            #app-splash .spinner {
                width: 42px;
                height: 42px;
                border-radius: 9999px;
                border: 3px solid rgba(255,255,255,.15);
                border-top-color: #d90537;
                animation: splash-spin .8s linear infinite;
            }
            #app-splash p {
                margin: 0;
                color: rgba(255,255,255,.65);
                font-family: 'Manrope', system-ui, sans-serif;
                font-size: 12px;
                letter-spacing: .3em;
                text-transform: uppercase;
            }
            @keyframes splash-spin { to { transform: rotate(360deg); } }
            @keyframes splash-pop {
                from { opacity: 0; transform: scale(.9) translateY(10px); }
                to { opacity: 1; transform: scale(1) translateY(0); }
            }
        </style>

        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        <div id="app-splash">
            <img src="/images/isoLogoEmblems.png" alt="Emblems 3D">
            <div class="spinner"></div>
            <p>Portal de clientes</p>
        </div>

        @inertia
    </body>
</html>