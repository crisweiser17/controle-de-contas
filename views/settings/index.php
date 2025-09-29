<?php
/**
 * Página de Configurações
 */

$pageTitle = 'Configurações - ' . APP_NAME;
?>

<div class="max-w-7xl mx-auto">
    <!-- Header da página -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Configurações</h1>
        <p class="mt-2 text-gray-600">Gerencie as configurações do sistema</p>
    </div>

    <!-- Grid de opções de configuração -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        
        <!-- Categorias -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow duration-200">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-tags text-blue-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900">Categorias</h3>
                        <p class="text-sm text-gray-600">Gerencie as categorias das contas</p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="?page=settings&action=categories" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200">
                        <i class="fas fa-cog mr-2"></i>
                        Configurar
                    </a>
                </div>
            </div>
        </div>

        <!-- Configurações Gerais -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow duration-200">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-cogs text-green-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900">Configurações Gerais</h3>
                        <p class="text-sm text-gray-600">Configurações básicas do sistema</p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="?page=settings&action=general" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors duration-200">
                        <i class="fas fa-cog mr-2"></i>
                        Configurar
                    </a>
                </div>
            </div>
        </div>

        <!-- Backup e Restauração -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow duration-200">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-database text-purple-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900">Backup e Restauração</h3>
                        <p class="text-sm text-gray-600">Faça backup dos seus dados</p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="?page=settings&action=backup" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-purple-600 hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 transition-colors duration-200">
                        <i class="fas fa-cog mr-2"></i>
                        Configurar
                    </a>
                </div>
            </div>
        </div>

        <!-- Notificações -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow duration-200">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-bell text-yellow-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900">Notificações</h3>
                        <p class="text-sm text-gray-600">Configure alertas e lembretes</p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="?page=settings&action=notifications" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-yellow-600 hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500 transition-colors duration-200">
                        <i class="fas fa-cog mr-2"></i>
                        Configurar
                    </a>
                </div>
            </div>
        </div>

        <!-- Usuários -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow duration-200">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-users text-red-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900">Usuários</h3>
                        <p class="text-sm text-gray-600">Gerencie usuários do sistema</p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="?page=settings&action=users" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors duration-200">
                        <i class="fas fa-cog mr-2"></i>
                        Configurar
                    </a>
                </div>
            </div>
        </div>

        <!-- Sobre o Sistema -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow duration-200">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-info-circle text-gray-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900">Sobre o Sistema</h3>
                        <p class="text-sm text-gray-600">Informações sobre a aplicação</p>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="?page=settings&action=about" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-gray-600 hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 transition-colors duration-200">
                        <i class="fas fa-info mr-2"></i>
                        Ver Informações
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>