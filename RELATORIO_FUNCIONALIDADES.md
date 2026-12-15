# RELATÓRIO DE FUNCIONALIDADES

## Escopo e Critério

Auditoria da revisão `f966e29` em 14/12/2026, com inspeção estática, 190 testes PHPUnit, 161 testes Playwright e verificações manuais no navegador. Uma rota ou tela existente não foi suficiente para classificar uma funcionalidade como funcionando.

**Legenda:**
- **IMPLEMENTADA E FUNCIONANDO:** comportamento principal comprovado por teste automatizado ou execução manual.
- **IMPLEMENTADA PARCIALMENTE:** apenas parte do recorte identificado foi implementada/verificada.
- **IMPLEMENTADA, MAS COM DEFEITO:** existe comportamento incorreto reproduzido ou falha concreta no fluxo de código.
- **NÃO IMPLEMENTADA:** o recurso não existe; ausência não é contada como bug.
- **NÃO FOI POSSÍVEL VERIFICAR:** há implementação, mas faltou evidência de execução real suficiente.

## Inventário Funcional

| # | Funcionalidade | Classificação | Evidência e limites |
|---|----------------|---------------|---------------------|
| 1 | Autenticação (cadastro, login, logout, recuperação) | **IMPLEMENTADA E FUNCIONANDO** | Suítes Feature de autenticação aprovadas; login/logout e bloqueio também testados no navegador. Entrega real de e-mail não testada. |
| 2 | Usuários, papéis e bloqueio | **IMPLEMENTADA E FUNCIONANDO** | `admin`, `organizer`, `participant`; bloqueio/desbloqueio e exclusão/restauração aprovados no E2E admin. |
| 3 | Administração global | **IMPLEMENTADA E FUNCIONANDO** | Dashboard, usuários, jogos e lixeira: 12/12 testes E2E. Exclusão permanente não executada por segurança. |
| 4 | Organizadores | **IMPLEMENTADA, MAS COM DEFEITO** | Criação/gestão funcionam, mas BUG-001 permite alterar participação de outro organizador. |
| 5 | Participantes | **IMPLEMENTADA, MAS COM DEFEITO** | Cadastro e listagem existem; cartelas geradas pela participação online violam as colunas do bingo (BUG-002). |
| 6 | Jogos | **IMPLEMENTADA E FUNCIONANDO** | Criação presencial/online, edição e configuração cobertas; exclusão/restauração por admin aprovada. |
| 7 | Partidas e estados | **IMPLEMENTADA E FUNCIONANDO** | `setup`, `in_progress`, `paused`, `finished`; transições cobertas por PHPUnit e fluxos de interface. |
| 8 | Cartelas físicas, lotes e blocos | **IMPLEMENTADA E FUNCIONANDO** | Geração em lote, grade 75 válida, bloco persistido, listagem e impressão verificados. Numeração inicia em C-0000 (BUG-009). |
| 9 | Sorteio presencial | **IMPLEMENTADA E FUNCIONANDO** | Registro manual aprovado; pedra 2 registrada no jogo QA 182 e refletida no estado. Regras de duplicidade/intervalo no serviço com lock. |
| 10 | Sorteio online | **IMPLEMENTADA, MAS COM DEFEITO** | Sorteio automático e telas foram executados, porém as cartelas de participação são inválidas; sincronização com vários clientes não foi testada. |
| 11 | Pedras e histórico da rodada | **IMPLEMENTADA E FUNCIONANDO** | Inserção manual e automática, sequência, letra e histórico presentes; undo coberto por testes de serviço/Feature, não pelo E2E que abortou no setup. |
| 12 | Regras de vitória | **IMPLEMENTADA E FUNCIONANDO** | Oito regras no `WinRuleValidator`, casa livre e cálculo de números faltantes cobertos por testes; padrão personalizado validado em runtime. |
| 13 | Padrões personalizados | **IMPLEMENTADA E FUNCIONANDO** | Marcar, desmarcar, salvar, reabrir, persistir e reconhecer vitória comprovados no jogo 182/prêmio 91. Células mobile têm 40 px (melhoria). |
| 14 | Premiações | **IMPLEMENTADA E FUNCIONANDO** | Cadastro, edição, regra, ordem e snapshot para cartelas normais. Upload de imagem não testado em runtime. |
| 15 | Produtos | **NÃO IMPLEMENTADA** | Não há módulo de produtos/estoque separado; prêmios possuem nome, descrição, valor e imagem. |
| 16 | Compartilhamento de jogos | **IMPLEMENTADA E FUNCIONANDO** | Convite pendente, aceite, visualização e revogação aprovados em 8 testes multiusuário. |
| 17 | Permissões e isolamento | **IMPLEMENTADA, MAS COM DEFEITO** | Policies protegem a maioria das rotas, mas BUG-001 é uma quebra crítica de isolamento em `participants.destroy`. |
| 18 | Participação online | **IMPLEMENTADA, MAS COM DEFEITO** | Fluxos de entrada existem, porém grade inválida e ausência de blocos/snapshot (BUG-002/007). |
| 19 | Bingo Rápido | **IMPLEMENTADA, MAS COM DEFEITO** | Nome e geração sem cadastro aprovados, mas a cartela exibida no jogo 183 está fora das faixas B–I–N–G–O. |
| 20 | Participação com cadastro | **IMPLEMENTADA, MAS COM DEFEITO** | Autenticação e “Meus Bingos” verificados; compartilha o gerador de cartelas defeituoso da participação online. |
| 21 | Portal público de bingos | **NÃO IMPLEMENTADA** | Não há vitrine com pesquisa, filtros, ordenação, paginação pública ou publicação/visibilidade. Telas públicas individuais não constituem portal. |
| 22 | Inscrições e aprovações | **NÃO IMPLEMENTADA** | Existe participação, mas não fluxo de solicitação pendente, aprovação, rejeição ou notificação de resultado. |
| 23 | Soft Delete e lixeira | **IMPLEMENTADA E FUNCIONANDO** | Exclusão/restauração de usuários e jogos aprovada; demais entidades cobertas por PHPUnit. `forceDelete` da lixeira não executado. |
| 24 | Relatórios e exportações | **IMPLEMENTADA E FUNCIONANDO** | Histórico da partida e exportação JSON inspecionados/cobertos; PDF possui Feature tests. Processamento de lote grande não testado no worker real. |
| 25 | Notificações na interface | **IMPLEMENTADA, MAS COM DEFEITO** | SweetAlert2 e confirmações funcionam, mas mensagens flash são bloqueadas pela CSP no layout (BUG-003). |
| 26 | Histórico e auditoria | **IMPLEMENTADA E FUNCIONANDO** | `GameEvent` e `AdminAuditLog`; eventos do padrão QA registrados e relatórios disponíveis. |
| 27 | Configurações | **IMPLEMENTADA E FUNCIONANDO** | Tema, palavra, canhoto, formato, ordem de prêmios e limite “na boa”; persistência do limite aprovada no Playwright. |
| 28 | Arte/modelos personalizados e uploads | **NÃO FOI POSSÍVEL VERIFICAR** | Rotas, requests e telas existem, mas uploads SVG/PNG/PDF, duplicação e aplicação de modelo não foram executados. |
| 29 | PWA | **IMPLEMENTADA PARCIALMENTE** | Manifest, service worker e página offline aprovados; operação offline completa não verificada. |
| 30 | Filas para grandes lotes | **NÃO FOI POSSÍVEL VERIFICAR** | Worker ativo e jobs implementados; não se gerou lote >50 nem exportação grande para observar o processamento real. |
| 31 | WebSockets/broadcasting em tempo real | **NÃO IMPLEMENTADA** | Driver `log`; atualização utiliza polling. Polling funcionou nos fluxos testados, sem prova de reconexão/multicliente. |
| 32 | Tarefas agendadas/cron | **NÃO IMPLEMENTADA** | `php artisan schedule:list`: nenhuma tarefa definida. |
| 33 | API REST versionada | **NÃO IMPLEMENTADA** | Não há `routes/api.php`; existem respostas JSON em rotas web autenticadas/públicas. |
| 34 | Telas pública e cartela via QR/código | **IMPLEMENTADA E FUNCIONANDO** | `/games/182/screen` e `/games/182/card/C-0000` acessíveis sem sessão e com dados corretos. Exposição por identificadores previsíveis exige decisão de privacidade. |
| 35 | Testes de carga, reconexão e concorrência real | **NÃO FOI POSSÍVEL VERIFICAR** | Locks e transações foram inspecionados, mas não houve teste simultâneo de geração, sorteio ou dezenas/centenas de participantes. |

## Funcionalidades Realmente Prontas

- Administração de usuários/jogos e lixeira, exceto exclusão permanente não verificada.
- Criação e configuração de partidas.
- Geração de cartelas físicas por `CardGenerator`, com faixas de coluna válidas e blocos persistidos.
- Sorteio presencial e atualização do estado.
- Oito regras de vitória; padrão personalizado comprovado ponta a ponta.
- Compartilhamento com aceite/revogação nas rotas testadas.
- Layout responsivo nos oito viewports avaliados, com a ressalva das células de 40 px do editor de padrão.

## Funcionalidades com Defeitos que Bloqueiam Uso

1. **Isolamento de participantes:** BUG-001, crítico.
2. **Cartelas de participação online:** BUG-002, crítico; BUG-007 agrava perda de snapshot/blocos.
3. **Feedback flash:** BUG-003 impede mensagens de sucesso/erro e causou dez reprovações no setup Playwright.
4. **Bingo online como fluxo completo:** não está pronto, apesar de o sorteio automático isolado funcionar.

## Funcionalidades Ausentes (não classificadas como bugs)

- Portal público/vitrine e visibilidade publicada/privada/aprovação.
- Aprovação/rejeição de inscrições.
- Produtos/estoque separado de prêmios.
- WebSockets e API REST versionada.
- Tarefas agendadas.

## Itens que Exigem Validação Adicional

- Uploads e modelos de arte.
- Envio real de e-mail e expiração de sessão.
- Geração concorrente, grandes lotes e worker sob carga.
- Sincronização entre múltiplos participantes, queda/reconexão e Firefox/WebKit.
- Toque em dispositivo físico e fluxo offline efetivo.
- Exclusão permanente pela lixeira, somente em ambiente descartável.

## Parecer por Área de Uso

| Pergunta | Parecer |
|----------|---------|
| O sistema está funcionando? | Os principais fluxos presenciais funcionam, mas a plataforma contém duas falhas críticas. |
| As regras de vitória são confiáveis? | Para cartelas geradas pelo `CardGenerator`, há evidências unitárias e E2E, inclusive padrão personalizado. Cartelas online precisam ser corrigidas antes de aplicar essa conclusão a elas. |
| O bingo presencial está pronto? | **Apto para testes controlados**, não para evento real sem corrigir feedback e revisar segurança pública. |
| O bingo online está pronto? | **Não**, devido às cartelas inválidas e à ausência de validação multicliente/carga. |
| A participação dos usuários está funcionando? | Entrada e listagem funcionam, mas a cartela produzida é inválida para 75 bolas. |
| Suporta múltiplos organizadores com segurança? | **Não nesta revisão**, pois BUG-001 permite escrita cross-tenant. |
| Pode ser usado em evento real? | **NÃO APTO** até corrigir os bloqueadores, adicionar testes de regressão e repetir a auditoria. |