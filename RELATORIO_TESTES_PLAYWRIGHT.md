# RELATÓRIO DE TESTES PLAYWRIGHT

## Resumo da Execução

| Suite | Testes | Aprovados | Reprovados | Bloqueados | Duração |
|-------|--------|-----------|------------|------------|---------|
| `admin.spec.js` | 12 | 12 | 0 | 0 | 2.9 min (conjunto das três primeiras) |
| `multiuser.spec.js` | 8 | 8 | 0 | 0 | — |
| `participation.spec.js` | 5 | 5 | 0 | 0 | — |
| `bingo.spec.js` | 24 | 13 | 11 | 0 | 5.4 min |
| `responsive.spec.js` | 112 | 112 | 0 | 0 | 11.9 min |
| **Total** | **161** | **150** | **11** | **0** | **~20 min** |

> **Nota:** O teste diagnóstico `debug.spec.js` não foi executado e não entra nos totais. As suítes foram executadas sequencialmente (`--workers=1`) porque compartilham contas e o mesmo banco local.

---

## Navegadores Utilizados

| Navegador | Versão | Como executado |
|-----------|--------|----------------|
| Chromium via Playwright | Runner `@playwright/test` 1.65.2; build do navegador não registrada | `npx playwright test` no host |
| Chromium do navegador integrado VS Code/Copilot | Build não registrada | Inspeção manual com as ferramentas Playwright |

> O projeto não configura múltiplos projetos no `playwright.config.js`; apenas Chromium padrão foi executado. Firefox e WebKit não foram testados.

---

## Fluxos Testados

### 1. Painel Administrativo (`admin.spec.js`) — 12 testes
| Teste | Status | Observação |
|-------|--------|------------|
| Administrador acessa dashboard | ✅ | |
| Organizador não acessa painel admin | ✅ | 403 |
| Participante não acessa painel admin | ✅ | 403 |
| Admin bloqueia usuário | ✅ | SweetAlert confirmação |
| Usuário bloqueado não entra | ✅ | Mensagem "Sua conta está bloqueada" |
| Admin desbloqueia usuário | ✅ | |
| Admin exclui usuário (soft delete) | ✅ | Badge "Excluído" |
| Usuário excluído não entra | ✅ | Mensagem "Sua conta foi excluída" |
| Admin restaura usuário | ✅ | |
| Admin consulta jogos de diferentes organizadores | ✅ | |
| Admin exclui e restaura jogo | ✅ | |
| Admin consulta lixeira | ✅ | |

### 2. Sistema Multiusuário (`multiuser.spec.js`) — 8 testes
| Teste | Status | Observação |
|-------|--------|------------|
| Proprietário cria jogo e é identificado como owner | ✅ | |
| Convidado e estranho não visualizam jogo alheio (403) | ✅ | |
| Compartilhamento pendente não concede acesso; após aceite concede | ✅ | |
| Convidado não consegue editar jogo do proprietário | ✅ | 403 |
| Manipulação de ID na URL e API direta retornam 403 | ✅ | |
| Proprietário revoga acesso e convidado perde autorização imediata | ✅ | |
| Jogos permanecem isolados na listagem | ✅ | |
| Jogo compartilhado aceito aparece na listagem do convidado | ✅ | |

### 3. Participação Online (`participation.spec.js`) — 5 testes
| Teste | Status | Observação |
|-------|--------|------------|
| Bingo Rápido exige nome e gera uma cartela | ✅ | |
| Bingo Rápido não gera duplicado ao repetir o link | ✅ | Mesmo token na sessão |
| Bingo com cadastro exige autenticação | ✅ | Redireciona login |
| Participante autenticado visualiza meus bingos | ✅ | |
| Organizador visualiza participantes do próprio jogo | ✅ | |

> **Limitação:** Testes não validam se a grade da cartela gerada segue as faixas B–I–N–G–O (BUG-002 detectado fora da suíte).

### 4. Fluxos de Bingo (`bingo.spec.js`) — 24 testes
| # | Teste | Status | Observação |
|---|-------|--------|------------|
| 1 | Home page loads and shows games list | ❌ | Asserção `toHaveTitle(/Partidas/)` falhou — título real `Bingo — Bingo` |
| 2 | Create in-person game flow | ✅ | |
| 3 | Create online game flow | ✅ | |
| 4 | Add prizes to game | ✅ | |
| 5 | Generate cards for game | ✅ | Verifica tabela, não mensagem flash |
| 6 | In-person draw page - manual number entry | ✅ | |
| 7 | Online draw page - automatic draw | ✅ | |
| 8 | Screen view shows drawn numbers | ✅ | |
| 9 | Card public view via QR code path | ✅ | |
| 10 | Undo draw functionality | ❌ | Espera `text=cartela(s) gerada(s)` — mensagem não aparece (CSP) |
| 11 | Pause and resume game | ❌ | Mesmo motivo (setup falha na mensagem) |
| 12 | Finish game with reason | ❌ | Mesmo motivo |
| 13 | PDF export of cards | ❌ | Mesmo motivo |
| 14 | Print preview of cards | ❌ | Mesmo motivo |
| 15 | Threshold "na boa" persistence | ✅ | |
| 16 | Custom pattern prize | ❌ | Mesmo motivo (setup) |
| 17 | Multiple games isolation | ❌ | Mesmo motivo (setup) |
| 18 | Accessibility - keyboard navigation | ✅ | |
| 19 | Responsive design - mobile viewport | ✅ | |
| 20 | PWA manifest and service worker | ✅ | |
| 21 | Offline page accessible | ✅ | |
| 22 | Card digital marking | ❌ | Mesmo motivo (setup) |
| 23 | Winner undo functionality | ❌ | Mesmo motivo (setup) |
| 24 | Advance prize functionality | ❌ | Mesmo motivo (setup) |

**Causa raiz dos 10 testes falhos (exceto #1):** O helper `setupCompleteGame` espera a mensagem flash `cartela(s) gerada(s)` após gerar cartelas. A mensagem é enviada via `session('success')` mas o script inline do layout (`app.blade.php`) é bloqueado pela CSP (BUG-003), então a notificação SweetAlert não dispara e o texto não aparece no DOM. Os testes não são falhas funcionais do fluxo de geração (as cartelas existem na tabela), mas sim falha de feedback visual.

**Teste #1:** A asserção esperava `/Partidas/`, mas registrou `Bingo — Bingo` durante a transição de login/registro. Em navegação manual posterior, a listagem autenticada exibiu `Partidas — Bingo`. Como o estado exato da página no momento da asserção não foi preservado além do erro, este item fica como **falha de teste a investigar**, não como defeito comprovado da aplicação.

---

### 5. Design Responsivo (`responsive.spec.js`) — 112 testes
| Viewport | Testes | Status |
|----------|--------|--------|
| mobile-small (320×568) | 14 | ✅ |
| mobile (375×667) | 14 | ✅ |
| mobile-large (414×896) | 14 | ✅ |
| tablet-portrait (768×1024) | 14 | ✅ |
| tablet-landscape (1024×768) | 14 | ✅ |
| desktop-small (1280×720) | 14 | ✅ |
| desktop (1440×900) | 14 | ✅ |
| desktop-large (1920×1080) | 14 | ✅ |

Cada viewport executa 14 cenários: Home, Create Game, Game Show, Prizes, Cards, Draw (presencial), Draw (online), Screen, Card Public, Navbar, Forms (sem scroll horizontal), Modals, Tables, Touch targets (≥44px).

**Achado:** Células do editor de padrão personalizado medem 40×40 px no mobile (abaixo da recomendação 44×44). Ver BUG-010.

---

## Testes Manuais Complementares (Playwright Integrado)

Estes testes foram executados fora das suítes automatizadas, usando o navegador integrado do Copilot, para validar fluxos não cobertos ou reproduzir bugs.

| Fluxo | Evidência | Resultado |
|-------|-----------|-----------|
| **Padrão personalizado ponta a ponta** | `test-results/qa-manual/custom-pattern-*.png` (4 screenshots) | ✅ Cria, edita, reabre, persiste; sorteio com número 2 completa padrão de 1 célula + casa livre; validação exibe "TEMOS UM GANHADOR". |
| **Acesso público sem sessão** | `test-results/qa-manual/public-card-unauthenticated.png` | ✅ `/games/182/screen` e `/games/182/card/C-0000` retornam 200 sem autenticação. Cartela mostra grade, "BINGO!", ganhadores. |
| **IDOR cross-tenant** | Consulta SQL pós-teste | ✅ `owner@test.com` removeu participação 13 do jogo 183 via DELETE em `/games/182/participants/13`. Status mudou para `removed`, cartela 461 → `cancelled`. |
| **Cartela de participação online** | Consulta SQL `cards.grid` | ❌ Grade inválida (BUG-002). |
| **Validação padrão customizado** | Screenshot `custom-pattern-winner.png` | ✅ Padrão de 1 célula + casa livre reconhecido; "TEMOS UM GANHADOR" exibido. |

---

## Screenshots Disponíveis

| Arquivo | Descrição |
|---------|-----------|
| `test-results/qa-manual/custom-pattern-before-save.png` | Editor com célula [0][0] selecionada |
| `test-results/qa-manual/custom-pattern-reopened.png` | Reabertura mostra persistência |
| `test-results/qa-manual/custom-pattern-mobile.png` | Viewport 375×667, sem overflow |
| `test-results/qa-manual/custom-pattern-winner.png` | Tela de sorteio após validação, com vencedor persistido na lista; o alerta "TEMOS UM GANHADOR" foi observado antes da captura |
| `test-results/qa-manual/public-card-unauthenticated.png` | Cartela pública sem sessão, "BINGO!" visível |

---

## Erros de Console Observados

| Erro | Frequência | Contexto |
|------|------------|----------|
| `Executing inline script violates CSP...` | **Todas as páginas** | Script inline do layout sem nonce (BUG-003) |
| `ReferenceError: toggleMark is not defined` | Logs antigos (01/12) | Função esperada no `onclick` da cartela pública — não reproduzido na auditoria atual (cartela usa `card-digital-v3.js` com delegação de eventos) |
| `ReferenceError: p3000 is not defined` | Logs antigos (01/12) | Bundle `card-digital-v3` — não reproduzido na auditoria atual |
| `Uncaught SyntaxError: Unexpected token 'J'... JSON.parse` | Logs antigos (03/12) | Página `/games/{id}/online` — polling recebe HTML em vez de JSON (sessão expirada/erro 419) |
| `Failed to load resource: 401 (Unauthorized)` | Observado uma vez (14/12) | Polling `/state` da cartela pública retornou 401 logo após logout; não reproduzido após recarregar a página |

> Os erros de `toggleMark`, `p3000` e `JSON.parse` são de logs antigos (01–03/12) e **não foram reproduzidos** na execução atual. O bloqueio CSP foi reproduzido de forma consistente. A sequência de respostas 401 ocorreu uma única vez após logout e não voltou após reload, portanto permanece sem causa conclusiva.

---

## Problemas de Responsividade

| Item | Viewport | Detalhe |
|------|----------|---------|
| Células do padrão personalizado | 375×667 | 40×40 px (recomendado ≥44×44) — BUG-010 |
| Scroll horizontal | Todas | Nenhum detectado nos 112 testes |
| Botões/inputs touch-friendly | Todas | ✅ ≥44 px (exceto editor de padrão) |

---

## Limitações Encontradas

| Limitação | Impacto |
|-----------|---------|
| Apenas Chromium testado | Firefox/WebKit não validados |
| Touch real não testado | Apenas viewport mobile; eventos `touchstart`/`touchend` não disparados |
| Reconexão WebSocket/polling | Não testado (polling 3s na cartela pública, 5s no estado do jogo) |
| Expiração de sessão | Não testado (requer avanço de tempo) |
| Carga simultânea | Não testado (100+ participantes, polling massivo) |
| Dispositivo físico real | Testes em navegador integrado (Electron) — DPI/escala pode diferir |
| Upload de arquivos | Não testado (imagens de prêmio, logotipo, templates SVG/PNG/PDF) |
| Entrega de e-mail | Driver `log` — não testado envio real |
| Testes de penetração | Não realizados (apenas inspeção estática e IDOR manual) |

---

## Operações que Modificaram Dados (Rastreabilidade)

| Operação | Usuário | Dados Afetados | Reversão |
|----------|---------|----------------|----------|
| Suítes Playwright admin/multiuser/participation | `owner@test.com`, `guest@test.com`, `unauthorized@test.com`, `admin@test.com` | Criação de jogos, prêmios, cartelas, sorteios, ganhadores, bloqueio/desbloqueio/exclusão/restauração de usuários | Usuários `guest` e `unauthorized` restaurados ao estado ativo |
| Suíte `bingo.spec.js` | `test@example.com` (auto-registrado) | Jogos 95, 110, 124, etc. com prêmios, cartelas, sorteios | Não revertidos (dados de QA identificáveis) |
| Teste manual jogo 182 | `owner@test.com` | Prêmio 91 (custom), cartela 460, sorteio pedra 2, vencedor | Não revertido |
| Teste manual jogo 183 | `test@example.com` | Participação 13, cartela 461 | **Alterado intencionalmente**: participação 13 → `removed`, cartela 461 → `cancelled` (evidência BUG-001) |

> Nenhuma exclusão definitiva (`forceDelete`), migração destrutiva ou alteração de dados de produção foi realizada. Todos os dados de QA são identificáveis por prefixo "QA", "Test", "CrossTenant" ou usuários de teste conhecidos.