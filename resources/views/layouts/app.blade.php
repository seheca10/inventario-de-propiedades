<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title') | Cartagena Norte Inmobiliaria</title>

    {{-- Fuentes --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Font Awesome 6 --}}
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          crossorigin="anonymous"
          referrerpolicy="no-referrer">

    {{-- Toastr --}}
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    @livewireStyles
    @stack('styles')

    <style>
        :root {
            --app-bg: #f8fafc;
            --nav-bg: #fff;
            --border-color: #e2e8f0;
            --text-dark: #0f172a;
            --text-primary: #1e293b;
            --text-muted: #64748b;
            --text-light: #94a3b8;
            --cn-primary: #302c91;
            --cn-primary-dark: #252274;
            --cn-blue: #00a9df;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            min-height: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--app-bg);
            color: var(--text-dark);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        a {
            text-decoration: none;
        }

        button,
        input,
        select,
        textarea {
            font-family: inherit;
        }

        /* Navbar */
        .app-navbar {
            width: 100%;
            height: 76px;
            background: rgba(255, 255, 255, .96);
            border-bottom: 1px solid var(--border-color);
            box-shadow: 0 2px 12px rgba(15, 23, 42, .055);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .navbar-container {
            width: 100%;
            max-width: 1440px;
            height: 100%;
            margin: 0 auto;
            padding: 0 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Logo */
        .navbar-brand {
            height: 100%;
            display: flex;
            align-items: center;
            flex-shrink: 0;
            text-decoration: none !important;
        }

        .navbar-logo {
            width: 255px;
            height: auto;
            max-height: 58px;
            object-fit: contain;
            display: block;
            transition: opacity .2s ease, transform .2s ease;
        }

        .navbar-brand:hover .navbar-logo {
            opacity: .9;
            transform: translateY(-1px);
        }

        /* Acciones */
        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: 20px;
        }

        /* Panel */
        .admin-context {
            display: flex;
            align-items: center;
            padding: 7px 11px;
            border-radius: 10px;
            color: inherit;
            transition: background-color .2s ease;
        }

        .admin-context:hover {
            background: #f8fafc;
            text-decoration: none;
        }

        .admin-context-icon {
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 9px;
            border-radius: 9px;
            background: rgba(48, 44, 145, .09);
            color: var(--cn-primary);
            font-size: 13px;
        }

        .admin-context-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .admin-context-text small {
            color: var(--text-light);
            font-size: 10px;
            font-weight: 500;
            margin-bottom: 3px;
        }

        .admin-context-text strong {
            color: #334155;
            font-size: 12px;
            font-weight: 600;
        }

        /* Separador */
        .navbar-divider {
            width: 1px;
            height: 30px;
            background: var(--border-color);
            margin: 0 6px;
        }

        /* Salir */
        .logout-form {
            margin: 0;
            padding: 0;
        }

        .logout-btn {
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 0 14px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: #fff;
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all .2s ease;
        }

        .logout-btn:hover {
            background: #fff5f5;
            border-color: #fecaca;
            color: #dc2626;
        }

        .logout-btn i {
            font-size: 12px;
        }

        /* Contenido */
        .app-main-content {
            width: 100%;
            max-width: 1440px;
            min-height: calc(100vh - 76px);
            margin: 0 auto;
            padding: 30px 28px 50px;
        }

        /* Toastr */
        #toast-container > div {
            border-radius: 10px !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, .1),
                        0 4px 6px -2px rgba(0, 0, 0, .05) !important;
            opacity: 1 !important;
            font-family: inherit !important;
            font-size: .9rem !important;
        }

        /* Tablet */
        @media (max-width: 992px) {
            .navbar-container,
            .app-main-content {
                padding-left: 20px;
                padding-right: 20px;
            }

            .navbar-logo {
                width: 220px;
            }

            .admin-context-text {
                display: none;
            }

            .admin-context-icon {
                margin-right: 0;
            }
        }

        /* Móvil */
        @media (max-width: 768px) {
            .app-navbar {
                height: 68px;
            }

            .navbar-container {
                padding: 0 16px;
            }

            .app-main-content {
                min-height: calc(100vh - 68px);
                padding: 22px 16px 40px;
            }

            .navbar-logo {
                width: 195px;
                max-height: 50px;
            }

            .navbar-actions {
                gap: 4px;
                margin-left: 10px;
            }

            .navbar-divider {
                display: none;
            }

            .admin-context {
                padding: 6px;
            }
        }

        /* Móvil pequeño */
        @media (max-width: 480px) {
            .navbar-logo {
                width: 165px;
            }

            .logout-btn {
                width: 36px;
                height: 36px;
                padding: 0;
            }
        }
    </style>
</head>

<body>
    {{-- Navbar --}}
    <header class="app-navbar">
        <div class="navbar-container">
            <a href="{{ url('/') }}"
               class="navbar-brand"
               aria-label="Cartagena Norte Inmobiliaria">
                <img src="https://cartagenanorte.com/wp-content/uploads/2021/07/LOGO-3D-PAGINA-CARTAGENA-NORTE.png"
                     alt="Cartagena Norte Inmobiliaria"
                     class="navbar-logo">
            </a>

            <div class="navbar-actions">
                {{-- Panel de administración --}}
                <a href="{{ route('inventarios.index') }}"
                   class="admin-context"
                   title="Panel de administración">
                    <span class="admin-context-icon">
                        <i class="fa-solid fa-gauge-high"></i>
                    </span>
                    <span class="admin-context-text">
                        <small>Ir al</small>
                        <strong>Panel de administración</strong>
                    </span>
                </a>

                <div class="navbar-divider"></div>

                {{-- Cerrar sesión --}}
                <form method="POST"
                      action="{{ route('logout') }}"
                      class="logout-form">
                    @csrf
                    <button type="submit"
                            class="logout-btn"
                            title="Cerrar sesión">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span class="d-none d-sm-inline">Salir</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- Contenido --}}
    <main class="app-main-content">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    {{-- jQuery --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
            integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
            crossorigin="anonymous"></script>

    {{-- Toastr --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    {{-- Livewire --}}
    @livewireScripts

    @stack('scripts')
</body>
</html>