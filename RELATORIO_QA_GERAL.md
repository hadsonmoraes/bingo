# RELATÓRIO QA GERAL — Auditoria Completa da Plataforma de Bingo

## Resumo Executivo

Este relatório consolida os resultados da auditoria completa e testes funcionais da plataforma de bingo (Laravel 13.37.0, PHP 8.4.28, MySQL 8.4 em Docker). Foram executados **190 testes PHPUnit** (1.136 asserções) e **161 testes Playwright**: 12 de administração, 8 multiusuário, 5 de participação, 24 de fluxos de bingo e 112 de responsividade. O resultado foi **190/190 aprovações no PHPUnit** e **150/161 no Playwright** (11 reprovações: 1 asserção de título e 10 setups interrompidos pela ausência da notificação bloqueada pela CSP).

**Classificação geral: NÃO APTO** para eventos reais nesta revisão. Os principais fluxos presenciais funcionam e as regras de vitória foram validadas, mas existem **2 falhas CRÍTICAS** reproduzidas (isolamento cross-tenant e cartelas online inválidas) que precisam ser corrigidas antes do uso real. O recorte presencial, isolado das participações online, pode avançar para **TESTES CONTROLADOS** após correção do feedback bloqueado pela CSP.

---

## Inventário do Sistema

| Componente | Versão/Detalhe |
|------------|----------------|
| Laravel | 13.37.0 |
| PHP | 8.4.28 |
| Banco | MySQL 8.4 (Docker, porta 3307 no host) |
| Frontend | Blade + Tailwind CSS 4 + Vite + Vanilla JS |
| Autenticação | Laravel Breeze (session-based) |
| Filas | Database (worker dedicado) |
| Cache | Database |
| Broadcasting | Log driver (sem WebSockets reais) |
| Testes | PHPUnit 12.5.40 + Playwright 1.65.2 |
| PDF | Dompdf 3.1 |
| QR Code | chillerlan/php-qrcode 6.0 |
| Notificações | SweetAlert2 11.26 (centralizado via `window.notify*`) |

### Pacotes Principais
- `laravel/framework` 13.37.0
- `laravel/breeze` 2.4 (auth scaffolding)
- `laravel/boost` 2.10.3 (MCP)
- `dompdf/dompdf` 3.1.6
- `chillerlan/php-qrcode` 6.0.1
- `@playwright/test` 1.65.2
- `tailwindcss` 4.0.0
- `sweetalert2` 11.26.26
- `laravel/boost` 2.10.3 (MCP)
- `dompdf/dompdf` 3.1.6
- `chillerlan/php-qrcode` 6.0.1
- `@playwright/test` 1.65.2
- `tailwindcss` 4.0.0
- `sweetalert2` 11.26.26

---

## Módulos Encontrados e Classificação

| Módulo | Status | Observações |
|--------|--------|-------------|
| **Autenticação** (login, registro, logout, reset senha, verificação email) | ✅ Implementado e funcionando | Testes PHPUnit + Playwright aprovados |
| **Usuários** (roles: admin, organizer, participant; bloqueio, soft delete) | ✅ Implementado e funcionando | AdminMiddleware + BlockedUserMiddleware |
| **Administração global** (dashboard, usuários, jogos, lixeira, auditoria) | ✅ Implementado e funcionando | 12 testes Playwright admin aprovados |
| **Organizadores** (criar/editar jogos, prêmios, cartelas, compartilhamento) | ⚠️ Implementado, mas com defeito | Fluxos principais aprovados; BUG-001 quebra o isolamento na remoção de participantes |
| **Participantes** (Bingo Rápido sem cadastro, Bingo com Cadastro autenticado) | ⚠️ Implementado, mas com defeito | Fluxo de cadastro autenticado funciona; BUG-002/007 tornam cartelas online inválidas |
| **Jogos** (ciclo vida: setup → in_progress → paused → finished) | ✅ Implementado e funcionando | CRUD, start/pause/resume/finish, compartilhamento; exclusão apenas admin |
| **Partidas/Sorteio Presencial** (registro manual, teclado numérico, desfazer) | ✅ Implementado e funcionando | DrawService com lockForUpdate, validação duplicados |
| **Sorteio Online** (automático, polling estado) | ⚠️ Parcialmente implementado | Polling local (sem WebSockets), erros JS de JSON.parse em logs |
| **Cartelas** (geração lote, códigos únicos, blocos por prêmio, PDF, impressão) | ⚠️ Implementado, mas com defeito | Cartelas físicas/lotes/PDF OK; cartelas de participação online fora das faixas B–I–N–G–O (BUG-002) |
| **Blocos numéricos** (um bloco por prêmio ou compartilhados) | ✅ Implementado | CardBlock com prizes pivot, status active/winner |
| **Regras de vitória** (8 regras, incluindo padrão personalizado) | ✅ Implementado e funcionando | WinRuleValidator, testes unitários e padrão personalizado validado ponta a ponta |
| **Padrão personalizado** (editor visual 5×5, persistência JSON) | ✅ Implementado e funcionando | Testado manualmente: cria, edita, reabre, persiste |
| **Premiações** (cadastro, ordem disputa, avanço manual, snapshot na cartela) | ✅ Implementado e funcionando no fluxo físico | Prize::RULES com 8 opções; snapshot ausente nas cartelas de participação (BUG-007) |
| **Compartilhamento de jogos** (convites pendentes/ativos, revogação imediata) | ✅ Implementado e funcionando | 8 testes Playwright multiusuário aprovados |
| **Permissões/Policies** (GamePolicy, CardPolicy, WinnerPolicy, etc.) | ✅ Implementado | Autorização no backend, não apenas UI |
| **Participação online** (Bingo Rápido token, Bingo Cadastro user_id) | ⚠️ Implementado, mas com defeito | Entrada/listagem aprovadas; cartela inválida (BUG-002), sem blocos/snapshot (BUG-007) |
| **Portal público de bingos** | ❌ Não implementado | Não há vitrine pública, listagem aberta ou inscrições públicas |
| **Inscrições e aprovações** | ⚠️ Parcial | Bingo Rápido não tem aprovação; Bingo Cadastro exige auth mas não aprovação |
| **Soft Delete** (users, games, cards, prizes, blocks, participations, shares, templates, exports, winners, events, draws) | ✅ Implementado e funcionando nos recortes testados | Lixeira/restauração E2E; exclusão permanente não executada |
| **Relatórios/Histórico** (eventos, export JSON, PDF export queue) | ✅ Implementado | GameEvent loga tudo, PdfExport em fila |
| **Notificações** (SweetAlert2 centralizado, flash messages) | ⚠️ Implementado, mas com defeito | Confirmações funcionam; flash de sucesso/erro é bloqueado pela CSP (BUG-003) |
| **Histórico/Auditoria** (AdminAuditLog, GameEvent) | ✅ Implementado | Rastreabilidade completa de ações admin e jogo |
| **Configurações** (tema, palavra painel, código canhoto, ordem prêmios, limite "na boa") | ✅ Implementado | Game model com casts e accessors |

---

## Quantidade de Testes Realizados

| Suite | Testes | Aprovados | Reprovados | Bloqueados | Não Implementado |
|-------|--------|-----------|------------|------------|------------------|
| PHPUnit (Unit + Feature) | 190 | 190 | 0 | 0 | — |
| Playwright Admin | 12 | 12 | 0 | 0 | — |
| Playwright Multiusuário | 8 | 8 | 0 | 0 | — |
| Playwright Participação | 5 | 5 | 0 | 0 | — |
| Playwright Bingo Flow | 24 | 13 | 11 | 0 | — |
| Playwright Responsivo | 112 | 112 | 0 | 0 | — |
| **Total Playwright** | **161** | **150** | **11** | **0** | — |

> **Leitura das falhas:** um teste falhou na asserção do título da página; os outros dez pararam ao procurar a mensagem `cartela(s) gerada(s)`. As capturas de erro mostram que as cinco cartelas foram criadas, mas a notificação não apareceu porque a CSP bloqueou o script inline do layout. Assim, há tanto um problema de feedback da aplicação quanto fragilidade das asserções. Nenhum desses testes foi contado como aprovação funcional dos fluxos que não alcançou.
>
> **Verificações manuais adicionais:** padrão personalizado ponta a ponta, leitura do schema/dados de QA, acesso público sem sessão e ataque de IDOR entre dois organizadores. Elas não inflam os totais das suítes automatizadas.

---

## Problemas Críticos (2)

| ID | Título | Módulo | Evidência resumida |
|----|--------|--------|--------------------|
| **BUG-001** | Organizador pode remover participante e cancelar cartela de outro organizador | Participação / isolamento | `owner@test.com`, autorizado apenas no jogo 182, enviou DELETE para `/games/182/participants/13`; a participação 13 pertencia ao jogo 183 de `test@example.com` e mudou para `removed`, enquanto a cartela 461 mudou para `cancelled`. |
| **BUG-002** | Cartelas de participação online não seguem as faixas B–I–N–G–O | Cartelas online | A cartela QA `C-0001` do jogo 183 contém 64, 6, 44, 65 e 18 na coluna B (esperado 1–15), entre outras violações. Outras cinco cartelas de participação consultadas apresentaram o mesmo padrão inválido. |

Detalhes, pré-condições, passos e correções recomendadas estão em `RELATORIO_BUGS.md` e `RELATORIO_SEGURANCA.md`.

---

## Problemas Altos (0 adicionais)

Nenhum problema adicional foi classificado como alto sem evidência suficiente. As duas falhas acima já representam os bloqueadores mais graves encontrados.

---

## Problemas Médios (6)

| ID | Título | Módulo | Evidência / Causa |
|----|--------|--------|-------------------|
| **BUG-003** | CSP bloqueia script inline do layout em todas as páginas | Segurança/Frontend | `Content-Security-Policy: script-src 'self' 'nonce-...'` bloqueia o `document.addEventListener('DOMContentLoaded'...)` em `layouts/app.blade.php:51`. Sem nonce, notificações flash não disparam — explica 10 falhas do Playwright. |
| **BUG-004** | Endpoint público `toggleMark` sem CSRF, sem rate limit, códigos previsíveis | Segurança | Rota `games/*/card/*/mark` excluída de CSRF; aceita POST sem autenticação; código da cartela sequencial (`C-0000`...). Qualquer site pode marcar/desmarcar números de qualquer cartela. |
| **BUG-005** | Participação online não valida estado do jogo antes de gerar cartela | Participação | `generateQuickCard` e `participate` não verificam se o jogo está `finished`. Usuário pode gerar cartela em jogo encerrado. (Inspecionado no código — não testado em runtime por limitação de tempo.) |
| **BUG-006** | Suíte Playwright `bingo.spec.js` compartilha estado e usa asserções desatualizadas | Qualidade de testes | 10 testes falham por asserção de mensagem de sucesso ausente (CSP) e 1 por título da home. Testes não isolam usuários/jogos entre si, gerando interferência em execução paralela. |
| **BUG-007** | Cartelas de participação não criam `CardBlock` nem `prize_snapshot` | Cartelas / Integridade | `GameParticipationController::generateCardForParticipation` cria `Card` direto, sem `CardBlock`. `effectiveBlocks()` usa fallback legado (primeiro prêmio). Histórico de prêmios e blocos perdidos para essas cartelas. |
| **BUG-008** | Acesso público a telas por ID previsível sem token | Segurança/Privacidade | `/games/{id}/screen` e `/games/{id}/card/{code}` respondem 200 sem autenticação. IDs sequenciais e códigos `C-0000`... permitem enumeração. Por design (tela pública/QR), mas sem controle de visibilidade. |

---

## Problemas Baixos (5)

| ID | Título | Módulo | Evidência / Causa |
|----|--------|--------|-------------------|
| **BUG-009** | Códigos de cartela começam em `C-0000` e saltam para IDs globais | Cartelas | `CardGenerator::generateBatchWithProgress` usa `$nextId++` (valor 0 → `C-0000`). Lotes seguintes usam ID global do banco, gerando saltos (`C-0404`, etc.). Placeholder UI e README mostram `C-0001`. |
| **BUG-010** | Células do editor de padrão personalizado com 40×40 px no mobile | UI/Usabilidade | Em 375×667, botões do grid medem 40×40 px — abaixo da recomendação mínima de 44 px para toque. |
| **BUG-011** | `Card::generateUniqueCode` usa `exists()` em loop sem lock | Cartelas / Concorrência | Race condition teórica entre checagem e criação. Fila usa `nextId` sequencial; geração síncrona (<50) aceitável. |
| **BUG-012** | `Game::retrieved` salva `public_token` a cada leitura se vazio | Performance / Escrita em leitura | Evento `retrieved` executa `saveQuietly()` em jogos legados sem token. N+1 writes em listagens. |
| **BUG-013** | `GameParticipationController` rotas fora de `scopeBindings` | Arquitetura / Isolamento | Rotas `games/{game}/participants` e `destroy` não estão no grupo `scopeBindings`; model binding de `GameParticipation` não verifica `game_id`. |

---

## Melhorias Recomendadas (10)

| ID | Melhoria | Área | Prioridade |
|----|----------|------|------------|
| **MELHORIA-001** | Implementar portal público com vitrine, busca, filtros, inscrições | Portal Público | Alta |
| **MELHORIA-002** | Adicionar aprovação manual opcional para Bingo Rápido/Cadastro | Participação | Média |
| **MELHORIA-003** | Fechamento de inscrições independente do status do jogo | Jogos | Média |
| **MELHORIA-004** | Transferir propriedade dos jogos ao excluir organizador | Admin | Média |
| **MELHORIA-005** | Substituir `forceDelete` por soft delete em Draw/Winner para auditoria completa | Histórico | Baixa |
| **MELHORIA-006** | Corrigir CSP: mover inline scripts para arquivo JS ou adicionar nonce/hash | Segurança/Frontend | Alta |
| **MELHORIA-007** | Adicionar rate limiting nas APIs de marcação digital e estado da cartela | Segurança | Média |
| **MELHORIA-008** | Índice composto `(game_id, participation_token)` em `game_participations` | DB | Baixa |
| **MELHORIA-009** | Ajustar células do padrão personalizado para ≥44 px no mobile | UI/Usabilidade | Média |
| **MELHORIA-010** | Testes de carga e performance (cartelas, polling, filas) | Performance | Média |

---

## Parecer Geral sobre a Qualidade do Sistema

O sistema está **bem arquitetado** com:
- **Separação de responsabilidades**: Controllers finos, Services com lógica de domínio, Policies para autorização, FormRequests para validação.
- **Regras de bingo robustas**: WinRuleValidator implementa 8 regras (incluindo vertical, diagonal, any_line, custom_pattern) com casa livre automática, `bestMissing` para "na boa", validação só com números da rodada atual.
- **Concorrência tratada**: `lockForUpdate` em DrawService, WinnerService, CardGenerator; transações DB; cache de estado com TTL 5s.
- **Soft Delete consistente**: Todas as entidades core usam `SoftDeletes`; lixeira admin funcional; `withTrashed` onde necessário (login de user excluído).
- **Testes automatizados abrangentes**: 190 PHPUnit + 150 Playwright passando cobrem auth, admin, multiusuário, participação, bingo flow, responsivo (8 viewports × 14 cenários).
- **Acessibilidade básica**: skip-link, aria-pressed, labels, focus visible, touch targets ≥44px (testado em responsivo, exceto editor de padrão).

**Pontos críticos que impedem uso em evento real:**
1. **BUG-001 (CRÍTICO)** — Organizador A remove participação e cancela cartela do Organizador B. Isolamento multiusuário quebrado na rota `participants.destroy`.
2. **BUG-002 (CRÍTICO)** — Cartelas de participação online fora das faixas B–I–N–G–O. Inutilizáveis em evento real de 75 bolas.
3. **BUG-003 (MÉDIO)** — CSP bloqueia notificações flash; usuário não vê feedback de sucesso/erro.
4. **BUG-007 (MÉDIO)** — Cartelas de participação sem `CardBlock`/`prize_snapshot`: histórico de prêmios e blocos perdido.

**Pontos de atenção adicionais:**
- Sorteio online depende de polling (sem WebSockets); avaliar Soketi se houver muitos participantes simultâneos.
- Portal público não existe — se precisar de inscrições abertas na web, implementar.
- Cartela digital tem erros JS antigos (`toggleMark`, `p3000`) em logs; testar em dispositivo real antes do evento.

---

## Classificação de Prontidão

**NÃO APTO** para eventos reais nesta revisão. Existem duas falhas críticas reproduzidas (BUG-001 e BUG-002) que quebram isolamento de organizadores e validade das cartelas online. O fluxo presencial isolado está próximo de **APTO PARA TESTES CONTROLADOS**, mas a plataforma como um todo não deve ser usada em evento real até corrigir os bloqueadores e repetir os testes.