# Controle de Contas

Sistema de controle financeiro pessoal desenvolvido em PHP com MySQL.

## Funcionalidades

- ✅ Gestão de contas a pagar e receber
- ✅ Categorização de despesas e receitas
- ✅ Contas recorrentes (mensais, anuais, etc.)
- ✅ Dashboard com visão geral financeira
- ✅ Calendário de vencimentos
- ✅ Relatórios e gráficos
- ✅ Importação/Exportação de dados
- ✅ Sistema de notificações
- ✅ Anexos para comprovantes

## Tecnologias

- **Backend**: PHP 8.0+
- **Banco de Dados**: MySQL 8.0+
- **Frontend**: HTML5, CSS3, JavaScript
- **Frameworks CSS**: Tailwind CSS, Preline UI
- **Bibliotecas**: FullCalendar, Chart.js

## Instalação

### Pré-requisitos

- PHP 8.0 ou superior
- MySQL 8.0 ou superior
- Servidor web (Apache/Nginx) ou PHP built-in server

### Passos

1. Clone o repositório:
```bash
git clone https://github.com/crisweiser17/controle-de-contas.git
cd controle-de-contas
```

2. Configure o banco de dados:
```bash
# Crie o banco de dados
mysql -u root -p -e "CREATE DATABASE controle_contas;"

# Importe o schema
mysql -u root -p controle_contas < database/schema.sql

# Ou restaure o backup completo
mysql -u root -p controle_contas < database/controle_contas_backup.sql
```

3. Configure a conexão com o banco:
```bash
cp config/database.php.example config/database.php
# Edite o arquivo config/database.php com suas credenciais
```

4. Inicie o servidor:
```bash
php -S localhost:8080
```

5. Acesse: http://localhost:8080

## Estrutura do Projeto

```
controle_contas/
├── assets/              # CSS, JS, imagens
├── classes/             # Classes auxiliares
├── config/              # Configurações
├── controllers/         # Controladores MVC
├── database/            # Scripts SQL
├── includes/            # Funções auxiliares
├── models/              # Modelos de dados
├── uploads/             # Arquivos enviados
└── views/               # Templates e views
```

## Funcionalidades Especiais

### Contas Recorrentes

O sistema suporta contas recorrentes com as seguintes características:

- **Propagação automática**: Alterações na conta pai são propagadas para todas as instâncias
- **Proteção de edição**: Instâncias não podem ser editadas diretamente
- **Exclusão inteligente**: Opções para excluir apenas a instância ou toda a série
- **Tipos de recorrência**: Mensal, bimestral, trimestral, semestral, anual

### Dashboard Inteligente

- Visão geral das finanças
- Gráficos de receitas vs despesas
- Alertas de vencimentos próximos
- Resumo por categorias

## Contribuição

1. Faça um fork do projeto
2. Crie uma branch para sua feature (`git checkout -b feature/AmazingFeature`)
3. Commit suas mudanças (`git commit -m 'Add some AmazingFeature'`)
4. Push para a branch (`git push origin feature/AmazingFeature`)
5. Abra um Pull Request

## Licença

Este projeto está sob a licença MIT. Veja o arquivo `LICENSE` para mais detalhes.

## Autor

**Cristian Weiser** - [GitHub](https://github.com/crisweiser17)

## Changelog

### v1.0.0 (2024-09-28)
- Implementação inicial do sistema
- Funcionalidades básicas de CRUD
- Sistema de contas recorrentes
- Dashboard e relatórios
- Interface responsiva