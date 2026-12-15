<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Tumbuh UMKM membantu pemerintah desa mendata, memahami, dan membina UMKM. Dari data, menjadi aksi untuk UMKM desa.">
        <meta name="theme-color" content="#0F766E">
        <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

        <title>Tumbuh UMKM · Dari Data, Menjadi Aksi untuk UMKM Desa</title>

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    </head>
    <body>
        <div id="app" data-page="landing"></div>
    </body>
</html>
