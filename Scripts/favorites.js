(() => {
    const favoritesEndpoint = document.body.dataset.favoritesEndpoint;
    const csrfToken = document.body.dataset.csrfToken;
    const grid = document.getElementById('favorite-games');
    const count = document.getElementById('favorite-count');
    const search = document.getElementById('favorite-search');
    const empty = document.getElementById('favorite-empty');
    const loadMore = document.getElementById('favorites-load-more');
    const status = document.getElementById('interaction-status');
    const pageSize = 50;
    let favorites = [];
    let favoriteIds = new Set();
    let nextPage = 1;
    let hasMore = true;
    let loading = false;
    let loaded = false;
    let totalFavorites = 0;

    function showMessage(text) {
        if (status) {
            status.textContent = text;
            status.hidden = text === '';
        }
    }

    async function request(path, options = {}) {
        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');
        if (options.method === 'POST' || options.method === 'DELETE') {
            headers.set('X-CSRF-Token', csrfToken);
        }
        if (options.body) {
            headers.set('Content-Type', 'application/json');
        }

        const response = await fetch(`${favoritesEndpoint}${path}`, {
            ...options,
            headers,
            credentials: 'same-origin',
        });
        if (response.status === 204) {
            return null;
        }

        let payload;
        try {
            payload = await response.json();
        } catch {
            throw new Error(`O servidor respondeu em formato inválido (HTTP ${response.status}).`);
        }
        if (!response.ok) {
            throw new Error(payload.error || `A solicitação falhou (HTTP ${response.status}).`);
        }
        return payload;
    }

    function setFavoriteButton(button, isFavorite) {
        button.setAttribute('aria-pressed', String(isFavorite));
        button.textContent = isFavorite ? '★ Favoritado' : '☆ Favoritar';
    }

    function updateFavoriteButtons() {
        document.querySelectorAll('.favorite-toggle').forEach((button) => {
            const card = button.closest('.game-card[data-game-id]');
            if (card) {
                setFavoriteButton(button, favoriteIds.has(String(card.dataset.gameId)));
            }
        });
    }

    function gameCard(game) {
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
                imageWrap.prepend(createImageFallback());
            }, { once: true });
            imageWrap.append(image);
        } else {
            imageWrap.append(createImageFallback());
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
        const favoriteButton = document.createElement('button');
        favoriteButton.className = 'card-tool favorite-toggle';
        favoriteButton.type = 'button';
        setFavoriteButton(favoriteButton, true);
        const compareButton = document.createElement('button');
        compareButton.className = 'card-tool compare-toggle';
        compareButton.type = 'button';
        compareButton.setAttribute('aria-pressed', 'false');
        compareButton.textContent = '＋ Comparar';
        actions.append(favoriteButton, compareButton);
        card.append(open, actions);
        return card;
    }

    function createImageFallback() {
        const fallback = document.createElement('span');
        fallback.className = 'image-fallback';
        fallback.setAttribute('aria-hidden', 'true');
        fallback.textContent = '🎮';
        return fallback;
    }

    function renderFavorites() {
        updateFavoriteButtons();
        if (!grid) {
            return;
        }
        const query = search ? search.value.trim().toLocaleLowerCase('pt-BR') : '';
        const visibleGames = favorites.filter((game) => (
            !query || String(game.name || '').toLocaleLowerCase('pt-BR').includes(query)
        ));
        grid.replaceChildren(...visibleGames.map(gameCard));
        if (count) {
            count.textContent = String(totalFavorites);
        }
        if (empty) {
            empty.textContent = query
                ? 'Nenhum favorito corresponde à sua busca.'
                : 'Você ainda não adicionou jogos aos favoritos.';
            empty.hidden = visibleGames.length > 0 || loading || !loaded;
        }
        if (loadMore) {
            loadMore.hidden = !hasMore;
            loadMore.disabled = loading;
        }
        document.dispatchEvent(new Event('gamehub:catalog-updated'));
    }

    async function loadFavorites(reset = false) {
        if (loading || !hasMore && !reset) {
            return false;
        }
        if (reset) {
            favorites = [];
            favoriteIds = new Set();
            totalFavorites = 0;
            nextPage = 1;
            hasMore = true;
            loaded = false;
        }

        loading = true;
        showMessage('');
        if (grid && grid.childElementCount === 0) {
            showMessage('Carregando favoritos…');
        }
        try {
            const parameters = new URLSearchParams({
                limit: String(pageSize),
                page: String(nextPage),
            });
            const payload = await request(`?${parameters}`);
            if (!Array.isArray(payload.data) || !payload.pagination
                || !Number.isInteger(payload.pagination.count)
                || typeof payload.pagination.has_more !== 'boolean') {
                throw new Error('A resposta do servidor não contém a lista de favoritos esperada.');
            }
            favorites = [...favorites, ...payload.data];
            payload.data.forEach((game) => favoriteIds.add(String(game.rawg_id)));
            totalFavorites = payload.pagination.count;
            hasMore = payload.pagination.has_more;
            nextPage += 1;
            loaded = true;
            showMessage('');
            renderFavorites();
            return true;
        } catch (error) {
            if (error instanceof TypeError) {
                console.error('Falha ao conectar ao servidor de favoritos:', error);
            }
            showMessage(error instanceof TypeError
                ? 'Não foi possível conectar ao servidor para carregar os favoritos.'
                : error.message);
            return false;
        } finally {
            loading = false;
            renderFavorites();
        }
    }

    async function reloadLoadedPages(pageCount) {
        if (!await loadFavorites(true)) {
            return false;
        }
        for (let page = 1; page < pageCount && hasMore; page += 1) {
            if (!await loadFavorites()) {
                return false;
            }
        }
        return true;
    }

    async function toggleFavorite(button) {
        const card = button.closest('.game-card[data-game-id]');
        if (!card || button.disabled) {
            return;
        }
        const gameId = String(card.dataset.gameId);
        const isFavorite = favoriteIds.has(gameId);
        button.disabled = true;
        showMessage('');
        try {
            if (isFavorite) {
                await request(`?rawg_id=${encodeURIComponent(gameId)}`, { method: 'DELETE' });
                const loadedPages = Math.max(1, nextPage - 1);
                if (await reloadLoadedPages(loadedPages)) {
                    showMessage('Jogo removido dos favoritos.');
                }
            }
            document.dispatchEvent(new Event('gamehub:favorites-updated'));
        } catch (error) {
            if (error instanceof TypeError) {
                console.error('Falha ao conectar ao servidor de favoritos:', error);
            }
            showMessage(error instanceof TypeError
                ? 'Não foi possível conectar ao servidor para atualizar os favoritos.'
                : error.message);
        } finally {
            button.disabled = false;
        }
    }

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }
        const button = event.target.closest('.favorite-toggle');
        if (button) {
            event.preventDefault();
            void toggleFavorite(button);
        }
    });
    document.addEventListener('gamehub:catalog-updated', updateFavoriteButtons);

    if (search) {
        search.addEventListener('input', renderFavorites);
    }
    if (loadMore) {
        loadMore.addEventListener('click', () => loadFavorites());
    }

    if (document.body.dataset.authenticated === 'true') {
        loadFavorites(true);
    } else {
        hasMore = false;
    }
})();
