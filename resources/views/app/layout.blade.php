<!DOCTYPE html>
<html lang="fr">

<head>
    @include('app._head')
</head>

<body class="antialiased">
    <div class="page">
        @livewire('tabler.navbar')
        <div class="page-wrapper">
            <div class="page-body">
                <div class="container-xl">
                    @yield('content')
                </div>
            </div>
            <footer class="footer footer-transparent d-print-none">
                <div class="container-xl text-secondary small">
                    {{ config('app.name') }} · v{{ config('app.version') }}
                </div>
            </footer>
        </div>
    </div>

    @include('app._scripts')
</body>

</html>
