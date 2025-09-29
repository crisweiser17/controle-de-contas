<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? APP_NAME ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Preline UI -->
    <link rel="stylesheet" href="https://preline.co/assets/css/main.min.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- FullCalendar CSS -->
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css' rel='stylesheet' />
    
    <!-- Custom CSS -->
    <style>
        .sidebar-transition {
            transition: transform 0.3s ease-in-out;
        }
        
        .status-badge {
            @apply inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium;
        }
        
        .status-pending {
            @apply bg-yellow-100 text-yellow-800;
        }
        
        .status-paid {
            @apply bg-green-100 text-green-800;
        }
        
        .status-overdue {
            @apply bg-red-100 text-red-800;
        }
        
        .status-cancelled {
            @apply bg-gray-100 text-gray-800;
        }
        
        .card-hover {
            transition: all 0.2s ease-in-out;
        }
        
        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white border-b border-gray-200 fixed w-full top-0 z-50">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <!-- Mobile menu button -->
                    <button type="button" class="md:hidden inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500" id="mobile-menu-button">
                        <span class="sr-only">Abrir menu principal</span>
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                    
                    <!-- Logo -->
                    <div class="flex-shrink-0 flex items-center ml-4 md:ml-0">
                        <i class="fas fa-wallet text-blue-600 text-2xl mr-3"></i>
                        <h1 class="text-xl font-bold text-gray-900"><?= APP_NAME ?></h1>
                    </div>
                </div>
                
                <!-- Right side -->
                <div class="flex items-center space-x-4">
                    <!-- Notifications -->
                    <div class="relative">
                        <button type="button" class="p-2 text-gray-400 hover:text-gray-500 hover:bg-gray-100 rounded-full focus:outline-none focus:ring-2 focus:ring-blue-500" id="notifications-button">
                            <span class="sr-only">Ver notificações</span>
                            <i class="fas fa-bell text-lg"></i>
                            <span class="absolute top-0 right-0 block h-2 w-2 rounded-full bg-red-400 ring-2 ring-white"></span>
                        </button>
                    </div>
                    
                    <!-- Quick actions -->
                    <div class="hidden sm:flex items-center space-x-2">
                        <a href="?page=accounts&action=create" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            <i class="fas fa-plus mr-2"></i>
                            Nova Conta
                        </a>
                    </div>
                    
                    <!-- User menu -->
                    <div class="relative">
                        <button type="button" class="flex items-center p-2 text-sm rounded-full text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500" id="user-menu-button">
                            <span class="sr-only">Abrir menu do usuário</span>
                            <i class="fas fa-user-circle text-2xl"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Sidebar -->
    <aside class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-gray-200 pt-16 sidebar-transition transform -translate-x-full md:translate-x-0" id="sidebar">
        <div class="flex flex-col h-full">
            <!-- Navigation -->
            <nav class="flex-1 px-4 py-6 space-y-2">
                <a href="?page=dashboard" class="<?= ($page ?? '') === 'dashboard' ? 'bg-blue-50 border-blue-500 text-blue-700' : 'border-transparent text-gray-600 hover:bg-gray-50 hover:text-gray-900' ?> group flex items-center px-3 py-2 text-sm font-medium border-l-4 rounded-r-md">
                    <i class="fas fa-chart-line mr-3 text-lg"></i>
                    Dashboard
                </a>
                
                <a href="?page=accounts" class="<?= ($page ?? '') === 'accounts' ? 'bg-blue-50 border-blue-500 text-blue-700' : 'border-transparent text-gray-600 hover:bg-gray-50 hover:text-gray-900' ?> group flex items-center px-3 py-2 text-sm font-medium border-l-4 rounded-r-md">
                    <i class="fas fa-file-invoice-dollar mr-3 text-lg"></i>
                    Contas
                </a>
                
                <a href="?page=calendar" class="<?= ($page ?? '') === 'calendar' ? 'bg-blue-50 border-blue-500 text-blue-700' : 'border-transparent text-gray-600 hover:bg-gray-50 hover:text-gray-900' ?> group flex items-center px-3 py-2 text-sm font-medium border-l-4 rounded-r-md">
                    <i class="fas fa-calendar-alt mr-3 text-lg"></i>
                    Calendário
                </a>
                
                <a href="?page=reports" class="<?= ($page ?? '') === 'reports' ? 'bg-blue-50 border-blue-500 text-blue-700' : 'border-transparent text-gray-600 hover:bg-gray-50 hover:text-gray-900' ?> group flex items-center px-3 py-2 text-sm font-medium border-l-4 rounded-r-md">
                    <i class="fas fa-chart-bar mr-3 text-lg"></i>
                    Relatórios
                </a>
                
                <div class="pt-4 border-t border-gray-200">
                    <a href="?page=settings" class="<?= ($page ?? '') === 'settings' ? 'bg-blue-50 border-blue-500 text-blue-700' : 'border-transparent text-gray-600 hover:bg-gray-50 hover:text-gray-900' ?> group flex items-center px-3 py-2 text-sm font-medium border-l-4 rounded-r-md">
                        <i class="fas fa-cog mr-3 text-lg"></i>
                        Configurações
                    </a>
                </div>
            </nav>
            
            <!-- Footer -->
            <div class="p-4 border-t border-gray-200">
                <div class="text-xs text-gray-500 text-center">
                    <?= APP_NAME ?> v<?= APP_VERSION ?>
                </div>
            </div>
        </div>
    </aside>

    <!-- Mobile sidebar overlay -->
    <div class="fixed inset-0 z-30 bg-gray-600 bg-opacity-50 md:hidden hidden" id="sidebar-overlay"></div>

    <!-- Main content -->
    <main class="md:pl-64 pt-16">
        <div class="px-4 sm:px-6 lg:px-8 py-6">
            <?php
            // Exibir mensagens de sucesso/erro se existirem
            if (isset($_SESSION['success_message'])) {
                echo '<div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md">';
                echo '<div class="flex items-center">';
                echo '<i class="fas fa-check-circle mr-2"></i>';
                echo htmlspecialchars($_SESSION['success_message']);
                echo '</div>';
                echo '</div>';
                unset($_SESSION['success_message']);
            }
            
            if (isset($_SESSION['error_message'])) {
                echo '<div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md">';
                echo '<div class="flex items-center">';
                echo '<i class="fas fa-exclamation-circle mr-2"></i>';
                echo htmlspecialchars($_SESSION['error_message']);
                echo '</div>';
                echo '</div>';
                unset($_SESSION['error_message']);
            }
            ?>