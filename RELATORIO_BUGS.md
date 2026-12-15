# RELATÓRIO DE BUGS — Evidências Detalhadas

Este relatório documenta cada problema encontrado com identificador, evidência, passos de reprodução e correção recomendada. Apenas bugs com evidência concreta (código, log, teste ou verificação manual) são listados.

---

## BUG-001 — Organizador remove participação e cancela cartela de outro organizador (CRÍTICO)

**Módulo:** Participação / Isolamento multiusuário  
**Arquivos envolvidos:**
- `app/Http/Controllers/GameParticipationController.php:30` (`destroy`)
- `routes/web.php:160` (rota fora de `scopeBindings`)

**Pré-condições:**
- Dois organizadores: `owner@test.com` (jogo 182) e `test@example.com` (jogo 183).
- Jogo 183 tem participação ativa ID 13 com cartela C-0001 (ID 461).

**Passos para reproduzir:**
1. Login como `owner@test.com` (dono do jogo 182).
2. Enviar `POST /games/182/participants/13` com `_method=DELETE` e CSRF token válido.
3. Verificar `game_participations` ID 13 e `cards` ID 461.

**Resultado esperado:** 403 Forbidden (participação não pertence ao jogo 182).

**Resultado obtido:** Status 200, participação 13 mudou para `removed`, cartela 461 mudou para `cancelled`.

**Causa raiz:** Rota `games/{game}/participants/{participation}` está fora do grupo `scopeBindings`; o model binding de `GameParticipation` não valida `participation->game_id === game->id`. O `authorize('manageParticipants', $game)` autoriza apenas pelo jogo da URL.

**Correção recomendada:**
```php
// Em GameParticipationController::destroy
public function destroy(Game $game, GameParticipation $participation)
{
    if ($participation->game_id !== $game->id) {
        abort(404);
    }
    $this->authorize('manageParticipants', $game);
    // ...
}
```
Ou mover a rota para dentro de `scopeBindings` e adicionar policy `destroy` em `GameParticipationPolicy` que verifique `$participation->game_id === $game->id`.

---

## BUG-002 — Cartelas de participação online não seguem as faixas B–I–N–G–O (CRÍTICO)

**Módulo:** Cartelas / Geração de participação  
**Arquivos envolvidos:**
- `app/Http/Controllers/GameParticipationController.php:184` (`generateCardGrid`)

**Pré-condições:**
- Jogo online com formato 75 bolas (`number_min=1`, `number_max=75`).
- Participação criada via Bingo Rápido.

**Passos para reproduzir:**
1. Criar jogo online 75 bolas.
2. Acessar link Bingo Rápido, informar nome, gerar cartela.
2. Consultar `cards.grid` da cartela gerada.

**Resultado esperado:** Coluna B (índice 0) com números 1–15, coluna I (1) 16–30, N (2) 31–45, G (3) 46–60, O (4) 61–75; casa livre no centro [2][2].

**Resultado obtido (cartela C-0001, jogo 183):**
```json
[[64,24,25,4,28],
 [6,2,17,10,68],
 [44,49,null,67,8],
 [65,34,11,48,50],
 [18,71,60,38,30]]
```
- Coluna B: 64, 6, 44, 65, 18 (deveria ser 1–15)
- Coluna I: 24, 2, 49, 34, 71 (deveria ser 16–30)
- Coluna N: 25, 17, ★, 11, 60 (deveria ser 31–45)
- Coluna G: 4, 10, 67, 48, 38 (deveria ser 46–60)
- Coluna O: 28, 68, 8, 50, 30 (deveria ser 61–75)

Outras cinco cartelas de participação consultadas (`ids 7-11`) apresentaram o mesmo padrão inválido.

**Causa raiz:** `generateCardGrid` embaralha todo o intervalo 1–75 e fatia 25 números, ignorando a distribuição por colunas. `CardGenerator::generate75` implementa a regra corretamente, mas não é usado.

**Correção recomendada:** Substituir `generateCardGrid` por chamada a `CardGenerator::generate75($game)` (ou `generateCustom` conforme formato) e criar `CardBlock` + `prize_snapshot` como faz `CardGenerator::createCard`.

---

## BUG-003 — CSP bloqueia script inline do layout em todas as páginas (MÉDIO)

**Módulo:** Segurança / Frontend  
**Arquivos envolvidos:**
- `bootstrap/app.php:22` (CSP com nonce)
- `resources/views/layouts/app.blade.php:51` (script inline sem nonce)

**Evidência:** Em todas as páginas, console mostra:
```
Executing inline script violates the following Content Security Policy directive
'script-src 'self' 'nonce-...''
```
O script `document.addEventListener('DOMContentLoaded', () => { @if(session('success')) window.notifySuccess(...) })` não executa. Notificações flash de sucesso/erro não aparecem.

**Causa raiz:** CSP usa `script-src 'self' 'nonce-{nonce}'` mas o script inline do layout não recebe o atributo `nonce="{{ Vite::cspNonce() }}"`.

**Correção recomendada:** Adicionar `nonce="{{ Vite::cspNonce() }}"` ao script inline em `app.blade.php:51`, ou mover o código para `resources/js/app.js` (já carregado via Vite com nonce).

---

## BUG-004 — Endpoint público toggleMark sem CSRF, sem rate limit, códigos previsíveis (MÉDIO)

**Módulo:** Segurança / Cartela pública  
**Arquivos envolvidos:**
- `bootstrap/app.php:22` (exceção CSRF)
- `app/Http/Controllers/CardPublicController.php:78` (`toggleMark`)
- `routes/web.php` (rota `games.cards.toggleMark`)

**Evidência:**
- Rota `games/*/card/*/mark` listada em `validateCsrfTokens(except: [...])`.
- Sem middleware `throttle`.
- Códigos de cartela sequenciais: `C-0000`, `C-0001`... previsíveis por jogo.
- Uma origem que conheça jogo/código pode enviar POST para `/games/{id}/card/{code}/mark` com `block_position` e `number`. A rota e a ausência das proteções foram inspecionadas; um ataque cross-site completo não foi executado.

**Correção recomendada:**
1. Remover exceção CSRF e implementar proteção (token no meta tag + header `X-CSRF-TOKEN` no fetch do `card-digital-v3.js`).
2. Adicionar `throttle:60,1` na rota.
3. Considerar exigir `access_token` (token longo aleatório) em vez de código sequencial para operações de escrita.

---

## BUG-005 — Participação online não valida estado do jogo antes de gerar cartela (MÉDIO)

**Módulo:** Participação  
**Arquivos envolvidos:**
- `app/Http/Controllers/GameParticipationController.php:48` (`participate`)
- `app/Http/Controllers/GameParticipationController.php:112` (`generateQuickCard`)

**Evidência (inspeção de código):** Nenhum dos métodos verifica `$game->status !== Game::STATUS_FINISHED`. Um usuário pode acessar link Bingo Rápido ou rota de participação autenticada de um jogo já encerrado e gerar cartela.

**Correção recomendada:** Adicionar validação no início de ambos os métodos:
```php
if ($game->status === Game::STATUS_FINISHED) {
    return back()->with('error', 'Este jogo já foi encerrado.');
}
```

---

## BUG-006 — Suíte Playwright bingo.spec.js frágil e com asserções desatualizadas (MÉDIO)

**Módulo:** Qualidade de testes  
**Arquivos envolvidos:**
- `tests/playwright/bingo.spec.js`

**Evidência:**
- 1 teste falha na asserção do título (`/Partidas/` vs `Bingo — Bingo`).
- 10 testes falham esperando `text=cartela(s) gerada(s)` — mensagem de sucesso não aparece (CSP, BUG-003).
- Os testes compartilham contas e o mesmo banco local; por isso esta auditoria usou `--workers=1`. A criação repetida de jogos com os mesmos nomes também torna alguns seletores dependentes de `.first()`.

**Correção recomendada:**
1. Atualizar asserções para seletores estáveis (ex.: verificar presença da tabela de cartelas).
2. Usar `test.use({storageState: ...})` ou fixtures para isolar sessões.
3. Corrigir título da home page ou asserção do teste.

---

## BUG-007 — Cartelas de participação não criam CardBlock nem prize_snapshot (MÉDIO)

**Módulo:** Cartelas / Integridade histórica  
**Arquivos envolvidos:**
- `app/Http/Controllers/GameParticipationController.php:167` (`generateCardForParticipation`)
- `app/Http/Controllers/GameParticipationController.php:184` (`generateCardGrid`)

**Evidência:** `generateCardForParticipation` cria `Card` direto, sem `CardBlock`. `block_count` das cartelas de participação é 0. `effectiveBlocks()` usa fallback legado (primeiro prêmio). `prize_snapshot` não é salvo — alterações posteriores nos prêmios afetam retroativamente essas cartelas.

**Correção recomendada:** Usar `CardGenerator::createCard` (ou `generateBatch`) que já cria blocos, snapshot e associa prêmios.

---

## BUG-008 — Acesso público a telas por ID previsível sem token (MÉDIO)

**Módulo:** Segurança / Privacidade  
**Arquivos envolvidos:**
- `routes/web.php` (rotas `games.screen`, `games.cards.public`)
- `app/Http/Controllers/GameController.php:300` (`screen`)
- `app/Http/Controllers/CardPublicController.php:26` (`show`)

**Evidência (verificação manual):**
- `GET /games/182/screen` → 200, expõe nome do jogo, prêmios, ganhadores.
- `GET /games/182/card/C-0000` → 200, expõe grade completa, números sorteados, ganhadores.
- IDs de jogo sequenciais; códigos `C-0000`... previsíveis.
- Por design (tela pública/QR), mas sem controle de visibilidade (público/privado/aprovação).

**Correção recomendada:** Se o requisito incluir jogos privados, implementar campo `visibility` (público/privado/aprovação) e validar nas rotas públicas. Caso contrário, documentar que toda tela pública é acessível por enumeração.

---

## BUG-009 — Códigos de cartela começam em C-0000 e saltam para IDs globais (BAIXO)

**Módulo:** Cartelas / UX  
**Arquivos envolvidos:**
- `app/Services/CardGenerator.php:47` (`generateBatchWithProgress`)

**Evidência:** `$nextId = (int) ($game->cards()->orderByDesc('id')->value('id') ?? 0);` → primeiro lote usa 0 → `C-0000`. Lotes seguintes usam ID global do banco, gerando saltos (ex.: `C-0404`). Placeholder UI e README mostram `C-0001`.

**Correção recomendada:** Iniciar `$nextId` em 1 ou usar contador por jogo (`$game->cards()->max('batch')` + sequência por lote).

---

## BUG-010 — Células do editor de padrão personalizado com 40×40 px no mobile (BAIXO)

**Módulo:** UI / Usabilidade  
**Arquivos envolvidos:**
- `resources/js/pattern.js:12` (`h-10 w-10` = 40px)

**Evidência (verificação manual):** Em viewport 375×667, `page.locator('[data-pattern-grid] button').first().boundingBox()` retorna `{width: 40, height: 40}`. Recomendação mínima 44×44 px para toque.

**Correção recomendada:** Alterar `h-10 w-10` para `h-11 w-11` (44px) ou usar `min-h-[44px] min-w-[44px]`.

---

## BUG-011 — Card::generateUniqueCode usa exists() em loop sem lock (BAIXO)

**Módulo:** Cartelas / Concorrência  
**Arquivos envolvidos:**
- `app/Models/Card.php:130` (`generateUniqueCode`)

**Evidência (inspeção de código):** Loop de 10 tentativas com `$game->cards()->where('code', $code)->exists()`. Em alta concorrência, duas requisições podem obter o mesmo código antes de qualquer uma persistir. Fila usa `nextId` sequencial; geração síncrona (<50) aceitável.

**Correção recomendada:** Usar constraint único no banco (já existe `cards_game_id_code_unique`) e capturar `QueryException` para retry, ou usar lock advisory.

---

## BUG-012 — Game::retrieved salva public_token a cada leitura se vazio (BAIXO)

**Módulo:** Performance / Escrita em leitura  
**Arquivos envolvidos:**
- `app/Models/Game.php:115` (evento `retrieved`)

**Evidência (inspeção de código):** Evento `retrieved` executa `saveQuietly()` em jogos legados sem token. Em listagens com muitos jogos, gera N+1 writes.

**Correção recomendada:** Preencher `public_token` na migration para jogos existentes, ou usar `creating` apenas (remover `retrieved`).

---

## BUG-013 — GameParticipationController rotas fora de scopeBindings (BAIXO)

**Módulo:** Arquitetura / Isolamento  
**Arquivos envolvidos:**
- `routes/web.php:159-160`
- `app/Http/Controllers/GameParticipationController.php:30` (`destroy`)

**Evidência:** Rotas `games/{game}/participants` e `destroy` estão fora do grupo `scopeBindings()`. Model binding de `GameParticipation` não valida `game_id`. Permitiu BUG-001.

**Correção recomendada:** Mover rotas para dentro de `scopeBindings()->group(...)` e adicionar policy `destroy` em `GameParticipationPolicy` que verifique `$participation->game_id === $game->id`.