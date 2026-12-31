<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
       <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="google" content="notranslate">
        <meta name="description" content="Gestion Militaire : suivi des effectifs, des carrières et des situations de prise d’armes de la DTTIA.">

        <title inertia>{{ config('app.name', 'Suivi personnel') }}</title>

         <!-- Favicon DTTIA -->
        <link rel="icon" type="image/png" href="{{ asset('images/logo-dttia.png') }}">
        <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo-dttia.png') }}">
        
        <!-- Pour les appareils Apple -->
        <link rel="apple-touch-icon" href="{{ asset('images/logo-dttia.png') }}">
        
        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>