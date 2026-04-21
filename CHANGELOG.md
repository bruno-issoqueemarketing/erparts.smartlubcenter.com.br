# Changelog — ERParts

Todas as mudanças notáveis deste projeto são documentadas aqui.  
Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/).  
Versionamento segue [Semantic Versioning](https://semver.org/lang/pt-BR/) — `MAJOR.MINOR.PATCH`.

---

## [Não lançado]
> Mudanças que estão em desenvolvimento e ainda não foram tagueadas.

---

## [1.2.0] — 2026-04-17

### Adicionado
- Botão "Nova Conta" na tela de Contas a Pagar para lançamento manual
- Campos: fornecedor, cliente, plano de contas, conta bancária, valor, vencimento, nº nota/recibo, forma de pagamento, parcelas (1–48), observações
- Opção de **conta recorrente mensal**: o sistema gera automaticamente a próxima entrada todo mês com o mesmo dia de vencimento
- Badge "↻ Recorrente" na listagem para identificar contas de recorrência automática
- Comando Artisan `financeiro:recorrentes` para geração manual/agendada das contas recorrentes
- Agendamento automático do comando no dia 1º de cada mês às 06h

---

## [1.1.0] — 2026-04-17

### Adicionado
- Página "Movimentações" na seção Operacional do sidebar
- Listagem completa de entradas e saídas de estoque (Compras/NF-e, PDV, OS e ajustes manuais)
- Filtros por tipo (entrada/saída), produto/referência/pessoa e período de datas
- Totalizadores: total de movimentações, unidades entradas e unidades saídas
- Modal "Nova Movimentação" para ajustes manuais de estoque (entrada ou saída)
- Campo de busca de produto com autocomplete (código interno, fabricante, título, EAN)
- Coluna `numero_referencia` na tabela `movimentacao_estoque` para NF/pedido/OS em ajustes manuais
- Inclusão de contas a pagar manual

---

## [1.0.0] — 2026-04-17

### Adicionado
- Versão inicial do ERParts
- Módulos: Dashboard, PDV/Balcão, Ordens de Serviço, Orçamentos, Agendamentos
- Módulos: Clientes, Veículos, Produtos, Serviços, Fornecedores, Técnicos
- Módulos: Financeiro (Contas a Pagar/Receber), Compras, Fiscal, Almoxarifado
- Módulos: Relatórios, Marketing, Configurações
- Integração com WhatsApp e SMTP
- Controle de acesso por permissões por usuário/empresa
- Sidebar responsivo com versão dinâmica

---

<!--
## [X.Y.Z] — AAAA-MM-DD

### Adicionado
- Nova funcionalidade X

### Alterado
- Comportamento Y agora faz Z

### Corrigido
- Bug W que causava problema em V

### Removido
- Funcionalidade descontinuada Q
-->
