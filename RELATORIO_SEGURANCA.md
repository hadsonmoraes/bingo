# RELATÓRIO DE SEGURANÇA

## Resumo Executivo

A auditoria de segurança identificou **2 falhas críticas** reproduzidas e outros riscos médios/baixos detalhados em `RELATORIO_BUGS.md`. O isolamento multiusuário foi aprovado nas rotas cobertas pelos 8 testes Playwright, mas uma rota não coberta permitiu manipulação cross-tenant. A CSP bloqueia o script inline do layout, impedindo feedback flash. O endpoint público de marcação aceita códigos previsíveis e não possui rate limit; a geração rápida e a marcação estão excluídas da validação CSRF.

---

## 1. Autenticação

| Item | Status | Evidência |
|------|--------|-----------|
| Login com credenciais válidas | ✅ | Testes PHPUnit + Playwright aprovados |
| Limitação após tentativas falhas | ✅ Código | `LoginRequest::ensureIsNotRateLimited` bloqueia após 5 tentativas, com chave de e-mail + IP; comportamento de lockout não medido em tempo real |
| Bloqueio de usuário admin | ✅ | `BlockedUserMiddleware` faz logout e invalida sessão |
| Exclusão de usuário impede login | ✅ | Consulta `withTrashed` + mensagem "Sua conta foi excluída" |
| Recuperação de senha | ⚠️ | Rotas existem, driver `log` — envio real não testado |
| Verificação de e-mail | ⚠️ | Rotas existem, `MustVerifyEmail` não implementado no User |
| Expiração de sessão | ❓ | Não testado (requer avanço de tempo) |
| Remember me | ✅ | Coluna `remember_token` presente |

**Recomendação:** Implementar `MustVerifyEmail` se verificação obrigatória for requisito; testar expiração de sessão em ambiente de staging.

---

## 2. Autorização

| Item | Status | Evidência |
|------|--------|-----------|
| Admin global isolado | ✅ | `AdminMiddleware` + 3 testes Playwright (403 para organizador/participante) |
| Proprietário gerencia próprio jogo | ✅ | `GamePolicy::canUserManage` + testes |
| Convidado com share ativo acessa | ✅ | `GameShare::STATUS_ACTIVE` + 2 testes |
| Convidado pendente não acessa | ✅ | 403 até aceitar |
| Revogação imediata | ✅ | Teste Playwright confirma 403 pós-revogação |
| Manipulação de ID na URL | ✅ | 403 em `/games/{id}`, `/cards`, `/report` |
| **IDOR em `participants.destroy`** | ❌ **CRÍTICO** | BUG-001: organizador A remove participação do organizador B |
| Operador/Viewer não edita | ✅ | `GameRole::canManage`/`canOperate` |
| Admin força exclusão | ❓ | Rota existe, não testada (evita perda de dados) |

**Matriz derivada de `GameRole`/`GamePolicy`:** owner, viewer e estranho tiveram cenários E2E; os resultados para shares admin/operator são estáticos e precisam de E2E adicional antes de serem considerados totalmente comprovados.

| Ação | Owner | Admin (share) | Operator (share) | Viewer (share) | Estranho |
|------|-------|---------------|------------------|----------------|----------|
| Ver jogo | ✅ | ✅ | ✅ | ✅ | 403 |
| Editar jogo | ✅ | ✅ | 403 | 403 | 403 |
| Iniciar/pausar/encerrar | ✅ | ✅ | ✅ | 403 | 403 |
| Gerenciar prêmios | ✅ | ✅ | 403 | 403 | 403 |
| Gerenciar cartelas | ✅ | ✅ | 403 | 403 | 403 |
| Gerenciar participantes | ✅ | ✅ | 403 | 403 | 403 |
| Compartilhar jogo | ✅ | ✅ (se `can_invite`) | 403 | 403 | 403 |

---

## 3. Isolamento Multiusuário

| Vetor | Status | Evidência |
|-------|--------|-----------|
| Listagem de jogos | ✅ | `Game::scopeAccessibleTo` + 2 testes |
| Acesso a cartelas | ✅ | `CardPolicy::view` usa `canUserAccess` |
| Acesso a prêmios | ✅ | `PrizePolicy::view` |
| Acesso a ganhadores | ✅ | `WinnerPolicy::view` |
| Acesso a participantes | ✅ | `GameParticipationController::index` autoriza `manageParticipants` |
| **Remoção de participante cross-tenant** | ❌ **CRÍTICO** | BUG-001 |
| Compartilhamento pendente não vaza | ✅ | Teste Playwright |
| Revogação remove acesso imediato | ✅ | Teste Playwright |

---

## 4. APIs e Endpoints Públicos

| Endpoint | Autenticação | CSRF | Rate Limit | Observação |
|----------|--------------|------|------------|------------|
| `/games/{game}/state` | ✅ (auth) | ✅ | `throttle:60,1` | Polling tela do operador |
| `/games/{game}/card/{code}/state` | ❌ (público) | ✅ | `throttle:60,1` | Polling cartela pública |
| `/games/{game}/card/{code}/mark` | ❌ (público) | ❌ **excluído** | ❌ | BUG-004 |
| `/bingo-rapido/{game}/{token}/generate` | ❌ (público) | ❌ **excluído** | ❌ | Gera cartela sem auth |
| `/games/{game}/screen` | ❌ (público) | ✅ | — | Tela pública intencional |
| `/games/{game}/card/{code}` | ❌ (público) | ✅ | `throttle:60,1` | Cartela via QR |

**Risco:** Códigos sequenciais (`C-0000`...) + ausência de CSRF/rate limit em endpoints de escrita permitem enumeração e modificação não autorizada de marcações digitais.

---

## 5. Sessões e Tokens

| Item | Configuração | Observação |
|------|--------------|------------|
| Driver de sessão | `database` | Persistente, compartilhada entre containers |
| `public_token` (jogo) | 48 chars aleatórios | Gerado no model e usado no link de participação rápida |
| `participation_token` | 64 chars aleatórios | Único global, identifica a participação após sua criação |
| `access_token` (cartela) | 64 chars aleatórios | Alternativa ao código sequencial no acesso público da cartela |
| Bloqueio de usuário invalida sessão | ✅ | `BlockedUserMiddleware` faz `logout()` + `invalidate()` |
| Expiração por inatividade | Configuração de sessão da aplicação | Tempo real de expiração não testado |
| Regeneração de token CSRF | ✅ | `regenerateToken()` no bloqueio |

---

## 6. WebSockets e Broadcasting

| Item | Configuração | Observação |
|------|--------------|------------|
| Driver | `log` | **Sem WebSockets reais** |
| Polling estado do jogo | 5s (cache) | `GameStateService::all` com TTL 5s |
| Polling cartela pública | 3s | `card-digital-v3.js` |
| Polling tela pública | 5s | `screen.js` |
| Reconexão automática | ❌ | Não implementado (sem WebSocket) |
| Eventos server-sent | ❌ | Não implementado |

**Impacto:** Para eventos com muitos participantes simultâneos, o polling pode gerar carga elevada. Recomenda-se Soketi/Pusher se necessário.

---

## 7. Proteção de Dados e Exposição

| Vetor | Status | Detalhe |
|-------|--------|---------|
| SQL Injection | ✅ Protegido | Eloquent/Query Builder com bindings |
| XSS em Blade | ✅ Nos fluxos revisados | `{{ }}` escapa por padrão; não é garantia para todo HTML/JS dinâmico |
| Mass Assignment | ✅ Nos models revisados | `$fillable`/atributos de preenchimento restritos |
| Upload de arquivos | ⚠️ Parcial | Validação `image|max:2048` em prêmios; templates SVG/PNG/PDF com validação de conteúdo (scripts rejeitados) — não testado runtime |
| Dados pessoais em logs | ❓ Não auditado exhaustivamente | Foram lidas apenas entradas recentes/antigas pertinentes; payloads completos não foram revisados |
| Dados pessoais em tela pública | ⚠️ Parcial | `winner_name` exposto em `/screen` e `/card/{code}/state` — por design (ganhador público) |
| Enumeração de IDs | ⚠️ Risco | `/games/{id}/screen` e `/games/{id}/card/C-0000` previsíveis |

---

## 8. CSP e Headers de Segurança

| Header | Valor | Status |
|--------|-------|--------|
| `Content-Security-Policy` | `default-src 'self'; script-src 'self' 'nonce-{nonce}'; style-src 'self' 'unsafe-inline'; ...` | **Bloqueia script inline do layout** (BUG-003) |
| `X-Content-Type-Options` | `nosniff` | ✅ |
| `X-Frame-Options` | `SAMEORIGIN` | ✅ |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | ✅ |
| `Permissions-Policy` | Não definido | — |

**Problema:** Script inline em `layouts/app.blade.php:51` não recebe `nonce="{{ Vite::cspNonce() }}"`. Notificações flash não funcionam.

---

## 9. Validação e Sanitização

| Entrada | Validação | Observação |
|---------|-----------|------------|
| Criação de jogo | `StoreGameRequest` | Intervalos, formatos, logo 2MB |
| Prêmios | `StorePrizeRequest` | Nome, regra válida, padrão JSON, imagem 2MB |
| Cartelas | `GenerateCardsRequest` | Quantidade, blocos |
| Sorteio manual | `StoreDrawRequest` | Número no intervalo, não duplicado |
| Validação ganhador | `ValidateWinnerRequest` | Código normalizado, prêmio do jogo |
| Padrão personalizado | `PrizeController::parsePattern` | JSON 5×5, casa livre automática, exige célula não-livre |
| Template personalizado | `StoreCardTemplateRequest` | SVG/PNG/PDF ≤4MB, rejeita scripts em SVG |

---

## 10. Vulnerabilidades Identificadas (Resumo)

| ID | Severidade | Título | Status |
|----|------------|--------|--------|
| BUG-001 | **CRÍTICO** | IDOR em `participants.destroy` | Reproduzido |
| BUG-002 | **CRÍTICO** | Cartelas online fora das faixas B–I–N–G–O | Reproduzido |
| BUG-003 | **MÉDIO** | CSP bloqueia notificações flash | Reproduzido |
| BUG-004 | **MÉDIO** | `toggleMark` público sem CSRF/rate limit | Código |
| BUG-005 | **MÉDIO** | Participação sem validação de estado do jogo | Código |
| BUG-008 | **MÉDIO** | Acesso público por ID previsível | Design/Verificado |

---

## 11. Recomendações Prioritárias

| Prioridade | Ação | Esforço |
|------------|------|---------|
| **Imediata** | Corrigir BUG-001 (validação `participation->game_id === game->id` em `destroy`) | Baixo |
| **Imediata** | Usar `CardGenerator` na participação online (BUG-002) | Médio |
| **Imediata** | Adicionar nonce ao script inline do layout (BUG-003) | Baixo |
| **Alta** | Adicionar CSRF + rate limit em `toggleMark` e `generateQuickCard` | Baixo |
| **Alta** | Validar estado do jogo antes de gerar cartela de participação | Baixo |
| **Média** | Mover rotas de participantes para `scopeBindings` + policy `destroy` | Baixo |
| **Média** | Adicionar `throttle` nas rotas públicas de escrita | Baixo |
| **Média** | Implementar visibilidade de jogo (público/privado/aprovação) | Médio |
| **Baixa** | Adicionar `Permissions-Policy` header | Baixo |
| **Baixa** | Testar expiração de sessão e envio real de e-mail | Médio |

---

## Ferramentas e Skills Utilizadas na Auditoria

| Ferramenta/Skill | Finalidade | Onde foi usada | Resultado |
|------------------|------------|----------------|-----------|
| **Laravel Boost MCP** | Inspeção de app, schema, rotas, logs, docs | `application-info`, `database-schema`, `database-query`, `search-docs`, `get-absolute-url`, `read-log-entries`, `browser-logs` | Base de todo o inventário e queries |
| **Laravel Best Practices Skill** | Regras de arquitetura, Eloquent, segurança, validação, testes | Skill ativada e índice de regras carregado | Orientou a inspeção de código e a classificação dos achados |
| **Testing Best Practices Skill** | Design de testes, isolamento, asserções, dados | Skill ativada e índice de regras carregado | Orientou execução e interpretação de PHPUnit/Playwright |
| **Context7 (MCP)** | Documentação Laravel 13.x atualizada | `resolve-library-id` + `query-docs` para auth, policies, rate limiting, queues, broadcasting | Confirmou APIs da versão instalada |
| **Playwright MCP (integrado)** | Testes E2E visuais, inspeção manual, screenshots | `openBrowserPage`, `navigatePage`, `clickElement`, `typeInPage`, `runPlaywrightCode`, `screenshotPage` | 161 testes automatizados + 5 fluxos manuais + screenshots |
| **GitHub MCP** | Operações de repositório, issues e PRs | Disponível no ambiente, mas não utilizado | Não havia necessidade de consultar ou alterar recursos remotos nesta auditoria local |
| **Subagentes (explore)** | Inspeção paralela de testes e regras de bingo | `task` com agent_type=explore | **Falhou** (modelo indisponível) — inspeção feita diretamente |
| **Bash/Docker** | Execução de testes, queries, comandos Artisan | `docker compose exec app php artisan test`, `npx playwright test` | 190 PHPUnit + 161 Playwright executados |

> **Limitação:** Subagentes `explore` falharam por modelo indisponível; inspeção de código e testes feita diretamente pelo agente principal.