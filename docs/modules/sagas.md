# Módulo Mundos & Sagas

O módulo **Mundos & Sagas** transforma franquias e coleções da TMDB em páginas de jornada com progresso real do usuário, classificação por patente/nível, curva pessoal de notas, trilha opcional sob demanda (exclusiva dos universos autorais) e atmosfera WebGL/GLSL leve.

## 1. Rotas e Navegação

- `GET /sagas` (`sagas.index` — `SagaController@index`): galeria principal com os 14 **Universos Autorais** (`harry-potter`, `duna`, `senhor-dos-aneis`, `cavaleiro-das-trevas`, `matrix`, `star-wars`, `jogos-vorazes`, `piratas-do-caribe`, `jurassic-park`, `john-wick`, `como-treinar-seu-dragao`, `divergente`, `missao-impossivel`, `james-bond-007`) e a curadoria de **Coleções Icônicas** da TMDB, com busca (`q`), filtros por categoria (`categoria`) e tipo (`tipo`), carregamento progressivo (`limite_autorais` / `limite_colecoes`) e imagens responsivas (`srcset` `w780`/`w1280`).
- `GET /sagas/{slug}` (`sagas.show` — `SagaController@show`): jornada autoral configurada em `config/sagas.php`.
- `GET /sagas/tmdb/{collection_id}` (`sagas.showTmdb` — `SagaController@showTmdb`): jornada automática para qualquer coleção TMDB com 2+ filmes (com redirecionamento transparente caso o `collection_id` pertença a uma saga autoral).
- **Entradas na UI**:
  - Sidebar (`resources/views/components/sidebar.blade.php`) e Header (`resources/views/components/header.blade.php`): item **Mundos & Sagas** no desktop e botão de acesso direto no topo mobile.
  - Dashboard (`resources/views/pages/dashboard.blade.php`): faixa compacta com rotação diária de 3 universos autorais + card para `/sagas`.
  - Descobrir (`resources/views/discover/index.blade.php`): faixa compacta `.discover-sagas-strip` com rotação diária/por seed de 3 universos autorais + atalho para `/sagas` (4 cards simétricos em desktop).
  - Detalhes de Filme (`filmes/show.blade.php` e `filmes/show_tmdb.blade.php`): componente automático `<x-saga-banner>` renderizado quando `tmdbData['belongs_to_collection']` pertence a uma coleção com 2+ partes.

## 2. Backend e Isolamento Multiusuário

- `config/sagas.php`: catálogo de `categories`, das 14 sagas autorais (`featured`), das 6 coleções em destaque (`curated`) e `default_ranks`. Cada item já traz metadados `kind` (atualmente `'saga'`, preparado para futuros mundos por diretor ou movimento) e `category`.
- `App\Services\TMDBService`:
  - `getMovie()` (`tmdb:movie:v4:{id}:{language}`) expõe `belongs_to_collection`.
  - `getCollection(int $collectionId)` (`tmdb:collection_details:v1:{id}:{language}`) ordena os capítulos cronologicamente por `release_date` com TTL escalonado por jitter (`1440 + ($id % 360)` min).
  - `getCollectionsBatch(array $collectionIds)` divide cache misses em chunks de 8 requisições paralelas (`Http::pool()`) reaproveitando o cache individual com o mesmo jitter.
- `App\Services\Sagas\SagaCatalogService`: resolve configurações autorais, categorias, curadoria, filtragem (`filterItems()`) e rotas alvo (`sagas.show` vs `sagas.showTmdb`).
- `App\Services\Sagas\SagaJourneyService`:
  - Todas as consultas filtram estritamente por `user_id = Auth::id()`.
  - `buildJourneyForUser()` calcula progresso, estados dos capítulos (`watched`, `next`, `locked`), patente atual, estatísticas de nota e dados da curva SVG (`buildRatingCurve()`, exibida com >= 2 capítulos avaliados).
  - `summarizeProgressForUser()` e `buildBannerData()` / `buildBannerForMovie()` alimentam a galeria `/sagas` e o `<x-saga-banner>`.
- `App\Services\Sagas\SagaAudioService`: consulta o iTunes Search API com cache de 24h (`itunes:preview:v1:...`), retornando `null` em caso de falha sem quebrar a página.

## 3. Frontend Modular (CSS, JS e GLSL)

- **CSS** (`resources/css/pages/sagas.css`):
  - `sagas/base.css`, `sagas/index.css`, `sagas/hero.css`, `sagas/journey.css`
  - Temas autorais: `sagas/themes/harry-potter.css`, `sagas/themes/duna.css`, `sagas/themes/senhor-dos-aneis.css`, `sagas/themes/cavaleiro-das-trevas.css`, `sagas/themes/matrix.css`, `sagas/themes/star-wars.css`, `sagas/themes/jogos-vorazes.css`, `sagas/themes/piratas-do-caribe.css`, `sagas/themes/jurassic-park.css`, `sagas/themes/john-wick.css`, `sagas/themes/como-treinar-seu-dragao.css`, `sagas/themes/divergente.css`, `sagas/themes/missao-impossivel.css`, `sagas/themes/james-bond-007.css`
  - Banner global em detalhes de filme: `resources/css/components/saga-banner.css` (importado em `resources/css/app.css`).
- **JS** (`resources/js/sagas.js`):
  - `sagas/hub-flip.js`: filtragem instantânea client-side com `Flip` (`gsap/Flip`) na galeria `/sagas` quando o catálogo completo está presente no DOM (`data-hub-complete="1"`), animando a transição dos cards por escopo (`Todos`, `Autorais`, `Coleções`), categoria e busca (com normalização de acentos e atualização de URL via `history.replaceState`), mantendo fallback transparente para navegação server-side em páginas paginadas.
  - `sagas/webgl-runner.js`: WebGL1 puro (sem Three.js), `dpr <= 1.5`, cap real de FPS (~30fps mobile / ~45fps desktop), pausa quando a aba perde foco, sai do viewport (`IntersectionObserver`) ou entra em `bfcache` (`pagehide`/`pageshow`), e respeita `prefers-reduced-motion: reduce` + preferência persistida em `localStorage` (`sagas:glslDisabled`).
  - `sagas/intro-orchestrator.js`: sistema reutilizável de abertura única (`intro` em `config/sagas.php`, parciais SVG em `resources/views/sagas/partials/intros/`, módulos GSAP em `resources/js/sagas/intros/` carregados sob demanda via dynamic `import()`). Todos os 14 Universos Autorais possuem abertura própria (`mockingjay-wings`, `imf-fuse-burn`, `bond-gunbarrel`, `night-fury-flight`, `lumos-spell`, `lightsaber-ignition`, `bat-signal`, `arrakis-eclipse`, `one-ring-fire`, `matrix-pills`, `sparrow-compass`, `nublar-amber`, `continental-coin`, `faction-glass-break`). Sete aberturas utilizam plugins dedicados do GSAP 3.15 em chunks isolados (`MotionPathPlugin`, `DrawSVGPlugin`, `MorphSVGPlugin` e `CustomEase` + `CustomWiggle`) para trajetórias curvas, pavios/feitiços vivos, metamorfose de vetores e tremores físicos. Durante a intro, o hero mantém `.is-intro-active` (texto/HUD ocultos) e revela os elementos somente após a conclusão, respeitando `prefers-reduced-motion: reduce` / toggle visual.
  - `sagas/scroll-choreography.js`: usa `gsap.matchMedia()` e `ScrollTrigger.batch()` para revelar capítulos da jornada sem thrashing, parallax exclusivo no desktop (`>= 1024px`), e revelação tipográfica no hero com `ScrambleTextPlugin` nas sagas tecnológicas/espionagem (`matrix`, `missao-impossivel`, `john-wick`, `james-bond-007`) e `SplitText` (com `mask: 'words'` e `revert()` ao concluir) nos títulos e epígrafes das demais sagas.
  - `sagas/ost-player.js`: player sob demanda exclusivo de sagas autorais (`is_featured`), nunca iniciando áudio automaticamente.
- **Shaders GLSL** (`resources/js/sagas/shaders/`):
  - `index.js`: carrega cada fragment shader sob demanda via dynamic `import()` (code splitting no Vite em chunks separados).
  - `common.glsl.js`: vértice fullscreen e utilitários simplex/FBM.
  - `lumos-mist.glsl.js` (Harry Potter: névoa + feixe Lumos), `spice-wind.glsl.js` (Duna: dunas + especiaria), `ember-ring.glsl.js` (O Senhor dos Anéis: anel + brasas), `gotham-rain.glsl.js` (O Cavaleiro das Trevas: chuva noir + holofote), `matrix-rain.glsl.js` (Matrix: chuva de código), `hyperspace-stars.glsl.js` (Star Wars: hiperespaço), `mockingjay-fire.glsl.js` (Jogos Vorazes: cúpula hexagonal + explosão única de fogo), `black-pearl-fog.glsl.js` (Piratas do Caribe: cáusticas oceânicas + bússola SDF), `isla-nublar-rain.glsl.js` (Jurassic Park: ondas sísmicas ritmadas na água), `continental-neon.glsl.js` (John Wick: lasers volumétricos + sala de espelhos + retícula tática), `berk-aurora.glsl.js` (Como Treinar o Seu Dragão: aurora boreal + plasma), `faction-shatter.glsl.js` (Divergente: vidro estilhaçado Voronoi + 5 facções), `imf-fuse.glsl.js` (Missão: Impossível: sensores ortogonais + cronômetro) e `bond-gunbarrel.glsl.js` (007: cano raiado helicoidal), além de `cinema-grain.glsl.js` (fallback automático).

## 4. Como Adicionar uma Nova Saga

- **Coleção Curada na Galeria `/sagas`**: adicionar um novo item em `curated` dentro de `config/sagas.php` com `tmdb_collection_id`, `title`, `tagline` e `unit_label`.
- **Novo Universo Autoral (com shader + trilha + tema próprio)**:
  1. Cadastrar a entrada em `featured` no `config/sagas.php` (slug, `kind`, `category`, `tmdb_collection_id`, cores RGB, `ost_query`, `ranks`).
  2. Criar o shader correspondente em `resources/js/sagas/shaders/<slug>.glsl.js` e registrá-lo em `SHADER_LOADERS` dentro de `resources/js/sagas/shaders/index.js`.
  3. Criar `resources/css/pages/sagas/themes/<slug>.css` e importar em `resources/css/pages/sagas.css`.
  4. Rodar `npm.cmd run build` e `php artisan test --filter=SagasServicesTest`.
