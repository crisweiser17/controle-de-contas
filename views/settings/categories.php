<?php
require_once 'models/Category.php';

$pageTitle = 'Configurações - Categorias - ' . APP_NAME;

// Instanciar modelo
$categoryModel = new Category();

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $name = trim($_POST['name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $color = trim($_POST['color'] ?? '#3B82F6');
                
                if (empty($name)) {
                    $error = 'Nome da categoria é obrigatório';
                } elseif ($categoryModel->isDuplicateName($name)) {
                    $error = 'Já existe uma categoria com este nome';
                } else {
                    try {
                        $categoryModel->create([
                            'name' => $name,
                            'description' => $description,
                            'color' => $color
                        ]);
                        $success = 'Categoria criada com sucesso!';
                    } catch (Exception $e) {
                        $error = 'Erro ao criar categoria: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'update':
                $id = (int)($_POST['id'] ?? 0);
                $name = trim($_POST['name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $color = trim($_POST['color'] ?? '#3B82F6');
                
                if (empty($name)) {
                    $error = 'Nome da categoria é obrigatório';
                } elseif ($categoryModel->isDuplicateName($name, $id)) {
                    $error = 'Já existe uma categoria com este nome';
                } else {
                    try {
                        $categoryModel->update($id, [
                            'name' => $name,
                            'description' => $description,
                            'color' => $color
                        ]);
                        $success = 'Categoria atualizada com sucesso!';
                    } catch (Exception $e) {
                        $error = 'Erro ao atualizar categoria: ' . $e->getMessage();
                    }
                }
                break;
                
            case 'delete':
                $id = (int)($_POST['id'] ?? 0);
                try {
                    $categoryModel->delete($id);
                    $success = 'Categoria excluída com sucesso!';
                } catch (Exception $e) {
                    $error = 'Erro ao excluir categoria: ' . $e->getMessage();
                }
                break;
        }
    }
}

// Buscar categorias
$search = $_GET['search'] ?? '';
$categories = $categoryModel->getAll($search);
?>

<div class="max-w-7xl mx-auto">
    <!-- Breadcrumb -->
    <nav class="flex mb-6" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 md:space-x-3">
            <li class="inline-flex items-center">
                <a href="?page=settings" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white">
                    <i class="fas fa-cog mr-2"></i>
                    Configurações
                </a>
            </li>
            <li>
                <div class="flex items-center">
                    <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Categorias</span>
                </div>
            </li>
        </ol>
    </nav>

    <!-- Cabeçalho -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Categorias
            </h1>
            <p class="text-gray-600 dark:text-gray-400">
                Gerencie as categorias das suas contas
            </p>
        </div>
        <button type="button" 
                onclick="openCategoryModal()"
                class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:pointer-events-none">
            <i class="fas fa-plus"></i>
            Nova Categoria
        </button>
    </div>

    <!-- Filtros -->
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 mb-6 dark:bg-slate-900 dark:border-gray-700">
        <form method="GET" class="flex items-center gap-4">
            <input type="hidden" name="page" value="settings">
            <input type="hidden" name="action" value="categories">
            <div class="flex-1">
                <input type="text" 
                       name="search" 
                       value="<?= htmlspecialchars($search) ?>"
                       placeholder="Buscar categorias..."
                       class="py-2 px-3 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400 dark:focus:ring-gray-600">
            </div>
            <button type="submit" 
                    class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                <i class="fas fa-search"></i>
                Buscar
            </button>
            <?php if ($search): ?>
            <a href="?page=settings&action=categories" 
               class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                <i class="fas fa-times"></i>
                Limpar
            </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Lista de Categorias -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($categories as $category): ?>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6 dark:bg-slate-900 dark:border-gray-700">
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-4 h-4 rounded-full" style="background-color: <?= htmlspecialchars($category['color']) ?>"></div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        <?= htmlspecialchars($category['name']) ?>
                    </h3>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" 
                            onclick="editCategory(<?= htmlspecialchars(json_encode($category)) ?>)"
                            class="text-gray-400 hover:text-blue-600 dark:hover:text-blue-400">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" 
                            onclick="deleteCategory(<?= $category['id'] ?>, '<?= htmlspecialchars($category['name']) ?>')"
                            class="text-gray-400 hover:text-red-600 dark:hover:text-red-400">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            
            <?php if ($category['description']): ?>
            <p class="text-gray-600 dark:text-gray-400 text-sm mb-4">
                <?= htmlspecialchars($category['description']) ?>
            </p>
            <?php endif; ?>
            
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">
                        <?= $category['account_count'] ?>
                    </div>
                    <div class="text-gray-600 dark:text-gray-400">
                        Contas
                    </div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">
                        <?= formatCurrency($category['pending_amount']) ?>
                    </div>
                    <div class="text-gray-600 dark:text-gray-400">
                        Pendente
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if (empty($categories)): ?>
        <div class="col-span-full text-center py-12">
            <i class="fas fa-folder-open text-6xl text-gray-300 dark:text-gray-600 mb-4"></i>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
                Nenhuma categoria encontrada
            </h3>
            <p class="text-gray-600 dark:text-gray-400 mb-4">
                <?= $search ? 'Tente ajustar os filtros de busca' : 'Comece criando sua primeira categoria' ?>
            </p>
            <?php if (!$search): ?>
            <button type="button" 
                    onclick="openCategoryModal()"
                    class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700">
                <i class="fas fa-plus"></i>
                Criar Categoria
            </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal de Categoria -->
<div id="categoryModal" class="hs-overlay hidden w-full h-full fixed top-0 start-0 z-[80] overflow-x-hidden overflow-y-auto">
    <div class="hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-500 mt-0 opacity-0 ease-out transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-gray-800 dark:border-gray-700">
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 id="modalTitle" class="font-bold text-gray-800 dark:text-white">
                    Nova Categoria
                </h3>
                <button type="button" onclick="closeCategoryModal()" class="flex justify-center items-center size-7 text-sm font-semibold rounded-full border border-transparent text-gray-800 hover:bg-gray-100 disabled:opacity-50 disabled:pointer-events-none dark:text-white dark:hover:bg-gray-700">
                    <span class="sr-only">Fechar</span>
                    <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m18 6-12 12"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="p-4 sm:p-7">

                <div class="mt-5">
                    <form id="categoryForm" method="POST">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="id" id="categoryId" value="">
                        
                        <div class="grid gap-y-4">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Nome *
                                </label>
                                <input type="text" 
                                       id="name" 
                                       name="name" 
                                       required
                                       class="py-3 px-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400 dark:focus:ring-gray-600">
                            </div>
                            
                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Descrição
                                </label>
                                <textarea id="description" 
                                          name="description" 
                                          rows="3"
                                          class="py-3 px-4 block w-full border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-gray-400 dark:focus:ring-gray-600"></textarea>
                            </div>
                            
                            <div>
                                <label for="color" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Cor
                                </label>
                                <div class="flex items-center gap-3">
                                    <input type="color" 
                                           id="color" 
                                           name="color" 
                                           value="#3B82F6"
                                           class="w-12 h-10 border border-gray-200 rounded-lg cursor-pointer disabled:opacity-50 disabled:pointer-events-none dark:border-gray-700">
                                    <span id="colorValue" class="text-sm text-gray-600 dark:text-gray-400">#3B82F6</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end gap-3">
                            <button type="button" 
                                    onclick="closeCategoryModal()"
                                    class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none dark:bg-slate-900 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                                Cancelar
                            </button>
                            <button type="submit" 
                                    class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-semibold rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:pointer-events-none">
                                <span id="submitText">Criar Categoria</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function openCategoryModal() {
    document.getElementById('modalTitle').textContent = 'Nova Categoria';
    document.getElementById('formAction').value = 'create';
    document.getElementById('categoryId').value = '';
    document.getElementById('submitText').textContent = 'Criar Categoria';
    document.getElementById('categoryForm').reset();
    document.getElementById('color').value = '#3B82F6';
    document.getElementById('colorValue').textContent = '#3B82F6';
    
    showModal('categoryModal');
}

function editCategory(category) {
    document.getElementById('modalTitle').textContent = 'Editar Categoria';
    document.getElementById('formAction').value = 'update';
    document.getElementById('categoryId').value = category.id;
    document.getElementById('submitText').textContent = 'Atualizar Categoria';
    document.getElementById('name').value = category.name;
    document.getElementById('description').value = category.description || '';
    document.getElementById('color').value = category.color;
    document.getElementById('colorValue').textContent = category.color;
    
    showModal('categoryModal');
}

function closeCategoryModal() {
    hideModal('categoryModal');
}

function deleteCategory(id, name) {
    if (confirm(`Tem certeza que deseja excluir a categoria "${name}"?\n\nEsta ação não pode ser desfeita.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Implementação nativa de modal
function showModal(modalId) {
    const modal = document.getElementById(modalId);
    const modalContent = modal.querySelector('.hs-overlay-open\\:mt-7');
    
    if (!modal) {
        return;
    }
    
    modal.classList.remove('hidden');
    
    // Animação de entrada
    setTimeout(() => {
        modalContent.classList.remove('opacity-0', 'mt-0');
        modalContent.classList.add('opacity-100', 'mt-7');
    }, 10);
    
    // Fechar modal ao clicar no overlay
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            hideModal(modalId);
        }
    });
    
    // Fechar modal com ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideModal(modalId);
        }
    });
}

function hideModal(modalId) {
    const modal = document.getElementById(modalId);
    const modalContent = modal.querySelector('.hs-overlay-open\\:mt-7');
    
    // Animação de saída
    modalContent.classList.remove('opacity-100', 'mt-7');
    modalContent.classList.add('opacity-0', 'mt-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}

// Atualizar valor da cor
document.getElementById('color').addEventListener('input', function() {
    document.getElementById('colorValue').textContent = this.value;
});
</script>