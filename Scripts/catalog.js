(() => {
    const form = document.getElementById('catalog-filters');
    const grid = document.getElementById('catalogo-games');
    const count = document.getElementById('catalog-count');
    const loadMore = document.getElementById('catalog-load-more');
    const endpoint = document.body.dataset.gamesEndpoint;
    let page = 0;
    let total = 0;
    let hasMore = true;
    let loading = false;

    function currentFilters() {
        return new FormData(form);
    }

    function updateUrl(filters) {
        const url = new URL(window.location.href);
        url.search = '';
        for (const [key, value] of filters) {
            if (value) {
                url.searchParams.set(key, value);
            }
        }
        window.history.pushState({}, '', url);
    }

    function createGameCard(game) {
        const card = document.createElement('article');
        card.className = 'game-card';
        card.dataset.gameId = String(game.rawg_id);
        card.dataset.gameName = game.name || '';
        card.dataset.gameSlug = game.slug || '';
        card.dataset.gameGenre = (game.genres || []).join(', ');
        card.dataset.gameYear = game.released ? game.released.slice(0, 4) : '';
        card.dataset.gameReleased = game.released || '';
        card.dataset.gameDeveloper = (game.developers || []).join(', ');
        card.dataset.gamePublisher = (game.publishers || []).join(', ');
        card.dataset.gamePlatforms = (game.platforms || []).join(', ');
        card.dataset.gameRating = game.rating ?? '';
        card.dataset.gameMetacritic = game.metacritic ?? '';
        card.dataset.gameImage = game.background_image || '';

        const open = document.createElement('button');
        open.className = 'game-open';
        open.type = 'button';
        open.setAttribute('aria-label', `Ver detalhes de ${game.name || 'jogo'}`);

        const imageWrap = document.createElement('span');
        imageWrap.className = 'game-image-wrap';
        if (game.background_image) {
            const image = document.createElement('img');
            image.className = 'game-image';
            image.src = game.background_image;
            image.alt = '';
            image.loading = 'lazy';
            image.referrerPolicy = 'no-referrer';
            image.addEventListener('error', () => {
                image.remove();
                imageWrap.prepend(createFallback());
            }, { once: true });
            imageWrap.append(image);
        } else {
            imageWrap.append(createFallback());
        }

        const rating = document.createElement('span');
        rating.className = 'rating-badge';
        rating.textContent = game.rating
            ? `★ ${Number(game.rating).toLocaleString('pt-BR', { maximumFractionDigits: 1 })}`
            : 'Sem nota';
        imageWrap.append(rating);

        const info = document.createElement('span');
        info.className = 'game-info';
        const meta = document.createElement('span');
        meta.className = 'game-meta';
        const release = document.createElement('span');
        release.textContent = card.dataset.gameYear || 'Data não informada';
        meta.append(release);
        if (game.metacritic) {
            const score = document.createElement('span');
            score.className = 'critic-score';
            score.textContent = `Metacritic ${game.metacritic}`;
            meta.append(score);
        }

        const title = document.createElement('h3');
        title.textContent = game.name || 'Jogo sem título';
        const action = document.createElement('span');
        action.className = 'game-action';
        action.textContent = 'Ver detalhes →';
        info.append(meta, title, action);
        open.append(imageWrap, info);

        const actions = document.createElement('div');
        actions.className = 'game-card-actions';
        actions.innerHTML = '<button class="card-tool favorite-toggle" type="button" aria-pressed="false">☆ Favoritar</button><button class="card-tool compare-toggle" type="button" aria-pressed="false">＋ Comparar</button>';
        card.append(open, actions);
        return card;
    }

    function createFallback() {
        const fallback = document.createElement('span');
        fallback.className = 'image-fallback';
        fallback.setAttribute('aria-hidden', 'true');
        fallback.textContent = '🎮';
        return fallback;
    }

    function showError(text) {
        count.textContent = text;
        if (grid.childElementCount === 0) {
            const status = document.createElement('div');
            status.className = 'section-status error';
            status.textContent = text;
            grid.replaceChildren(status);
        }
    }

    async function loadGames(reset = false) {
        if (loading || !hasMore && !reset) {
            return;
        }
        const filters = currentFilters();
        const search = String(filters.get('q') || '').trim();
        if (search !== '' && search.length < 2) {
            showError('Digite pelo menos 2 caracteres para pesquisar.');
            return;
        }
        if (reset) {
            page = 0;
            total = 0;
            hasMore = true;
            grid.replaceChildren();
        }

        loading = true;
        loadMore.disabled = true;
        loadMore.textContent = 'Carregando…';
        count.textContent = 'Carregando jogos…';
        const parameters = new URLSearchParams({ page: String(page + 1) });
        if (search) parameters.set('search', search);
        if (filters.get('genres')) parameters.set('genres', filters.get('genres'));
        if (filters.get('parent_platforms')) {
            parameters.set('parent_platforms', filters.get('parent_platforms'));
        }

        try {
            const response = await fetch(`${endpoint}?${parameters}`, {
                headers: { Accept: 'application/json' },
            });
            let payload;
            try {
                payload = await response.json();
            } catch {
                throw new Error(`O servidor respondeu em formato inválido (HTTP ${response.status}).`);
            }
            if (!response.ok) {
                throw new Error(payload.error || `A consulta falhou (HTTP ${response.status}).`);
            }
            if (!Array.isArray(payload.data) || !payload.pagination) {
                throw new Error('A resposta da API não contém os dados esperados.');
            }

            page = payload.pagination.page;
            total = payload.pagination.count;
            hasMore = payload.pagination.has_more;
            grid.append(...payload.data.map(createGameCard));
            document.dispatchEvent(new Event('gamehub:catalog-updated'));
            count.textContent = total
                ? `Mostrando ${grid.querySelectorAll('.game-card').length} de ${total.toLocaleString('pt-BR')} jogos`
                : 'Nenhum jogo encontrado. Tente outra busca ou filtro.';
            loadMore.hidden = !hasMore;
        } catch (error) {
            console.error('Falha ao carregar o catálogo:', error);
            showError(error instanceof TypeError
                ? 'Não foi possível conectar à API. Tente novamente.'
                : error.message);
            loadMore.hidden = true;
        } finally {
            loading = false;
            loadMore.disabled = false;
            loadMore.textContent = 'Carregar mais jogos';
        }
    }

    function syncFiltersFromUrl() {
        const parameters = new URLSearchParams(window.location.search);
        for (const name of ['q', 'genres', 'parent_platforms']) {
            form.elements[name].value = parameters.get(name) || '';
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        updateUrl(currentFilters());
        loadGames(true);
    });
    loadMore.addEventListener('click', () => loadGames());
    window.addEventListener('popstate', () => {
        syncFiltersFromUrl();
        loadGames(true);
    });

    syncFiltersFromUrl();
    loadGames(true);
})();
