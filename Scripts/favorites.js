(() => {
    const gamesEndpoint = document.body.dataset.gamesEndpoint;
    const libraryEndpoint = gamesEndpoint.replace(/\/games\/?$/, '/library');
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

    function showMessage(text) {
        if (status) {
            status.textContent = text;
            status.hidden = text === '';
        }
    }

    function accessToken() {
        try {
            return localStorage.getItem('gamehub_access_token');
        } catch (error) {
            console.error('Não foi possível acessar o token de autenticação:', error);
            throw new Error('Não foi possível verificar seu login neste navegador.');
        }
    }

    async function request(path, options = {}) {
        const token = accessToken();
        if (!token) {
            throw new Error('Para favoritar jogos, entre na sua conta primeiro.');
        }

        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');
        headers.set('Authorization', `Bearer ${token}`);
        if (options.body) {
            headers.set('Content-Type', 'application/json');
        }

        const response = await fetch(`${libraryEndpoint}${path}`, {
            ...options,
            headers,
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
        card.dataset.gameGenre = (game.genres || []).join(', ');
        card.dataset.gameYear = game.released ? game.released.slice(0, 4) : '';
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
            count.textContent = String(favorites.length);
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
            return;
        }
        if (reset) {
            favorites = [];
            favoriteIds = new Set();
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
                status: 'wishlist',
                limit: String(pageSize),
                page: String(nextPage),
            });
            const payload = await request(`?${parameters}`);
            if (!Array.isArray(payload.data)) {
                throw new Error('A resposta da API não contém a lista de favoritos esperada.');
            }
            favorites = [...favorites, ...payload.data];
            payload.data.forEach((game) => favoriteIds.add(String(game.rawg_id)));
            hasMore = payload.data.length === pageSize;
            nextPage += 1;
            loaded = true;
            showMessage('');
            renderFavorites();
        } catch (error) {
            if (error instanceof TypeError) {
                console.error('Falha ao conectar à API de favoritos:', error);
            }
            showMessage(error instanceof TypeError
                ? 'Não foi possível conectar à API para carregar os favoritos.'
                : error.message);
        } finally {
            loading = false;
            renderFavorites();
        }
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
                await request(`/${encodeURIComponent(gameId)}`, { method: 'DELETE' });
                favoriteIds.delete(gameId);
                favorites = favorites.filter((game) => String(game.rawg_id) !== gameId);
                if (grid && card.parentElement === grid) {
                    card.remove();
                }
                showMessage('Jogo removido dos favoritos.');
            } else {
                await request('', {
                    method: 'POST',
                    body: JSON.stringify({
                        rawg_id: Number(gameId),
                        status: 'wishlist',
                    }),
                });
                favoriteIds.add(gameId);
                showMessage('Jogo adicionado aos favoritos.');
            }
            updateFavoriteButtons();
            if (grid) {
                renderFavorites();
            }
        } catch (error) {
            if (error instanceof TypeError) {
                console.error('Falha ao conectar à API de favoritos:', error);
            }
            showMessage(error instanceof TypeError
                ? 'Não foi possível conectar à API para atualizar os favoritos.'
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

(() => {
    const favoriteStoreKey = 'gamehub.favorites.v1';
    const grid = document.getElementById('favorite-games');
    const count = document.getElementById('favorite-count');
    const empty = document.getElementById('favorite-empty');
    const search = document.getElementById('favorite-search');
    const isAuthenticated = document.body.dataset.authenticated === 'true';
    const gamesEndpoint = document.body.dataset.gamesEndpoint;

    function readFavorites() {
        try {
            const value = JSON.parse(localStorage.getItem(favoriteStoreKey) || '[]');
            return Array.isArray(value) ? value.filter((game) => game && game.id) : [];
        } catch (error) {
            console.error('Não foi possível ler os favoritos:', error);
            return [];
        }
    }

    function createCard(game) {
        const card = document.createElement('article');
        card.className = 'game-card';
        card.dataset.gameId = String(game.id);
        card.dataset.gameName = game.name || '';
        card.dataset.gameGenre = game.genre || '';
        card.dataset.gameYear = game.year || '';
        card.dataset.gameDeveloper = game.developer || '';
        card.dataset.gamePublisher = game.publisher || '';
        card.dataset.gamePlatforms = game.platforms || '';
        card.dataset.gameRating = game.rating || '';
        card.dataset.gameMetacritic = game.metacritic || '';
        card.dataset.gameImage = game.image || '';

        const open = document.createElement('button');
        open.className = 'game-open';
        open.type = 'button';
        open.setAttribute('aria-label', `Ver detalhes de ${game.name || 'jogo'}`);

        const imageWrap = document.createElement('span');
        imageWrap.className = 'game-image-wrap';
        if (game.image) {
            const image = document.createElement('img');
            image.className = 'game-image';
            image.src = game.image;
            image.alt = '';
            image.loading = 'lazy';
            imageWrap.append(image);
        } else {
            const fallback = document.createElement('span');
            fallback.className = 'image-fallback';
            fallback.textContent = '🎮';
            imageWrap.append(fallback);
        }

        const rating = document.createElement('span');
        rating.className = 'rating-badge';
        rating.textContent = game.rating ? `★ ${game.rating}` : 'Sem nota';
        imageWrap.append(rating);

        const info = document.createElement('span');
        info.className = 'game-info';
        const meta = document.createElement('span');
        meta.className = 'game-meta';
        meta.textContent = game.year || 'Data não informada';
        const title = document.createElement('h3');
        title.textContent = game.name || 'Jogo sem título';
        const action = document.createElement('span');
        action.className = 'game-action';
        action.textContent = 'Ver detalhes →';
        info.append(meta, title, action);
        open.append(imageWrap, info);

        const actions = document.createElement('div');
        actions.className = 'game-card-actions';
        actions.innerHTML = '<button class="card-tool favorite-toggle" type="button" aria-pressed="true">★ Favoritado</button><button class="card-tool compare-toggle" type="button" aria-pressed="false">＋ Comparar</button>';
        card.append(open, actions);
        return card;
    }

    function render() {
        const query = (search?.value || '').trim().toLowerCase();
        const favorites = readFavorites();
        const filtered = favorites.filter((game) =>
            String(game.name || '').toLowerCase().includes(query)
        );

        count.textContent = String(favorites.length);
        empty.hidden = favorites.length !== 0 || !isAuthenticated;
        grid.replaceChildren(...filtered.map(createCard));
        document.dispatchEvent(new Event('gamehub:catalog-updated'));
    }

    async function loadFavoritesFromAccount() {
        if (!isAuthenticated) {
            count.textContent = '0';
            empty.hidden = true;
            return;
        }
        const token = localStorage.getItem('gamehub_access_token');
        try {
            const response = await fetch(`${gamesEndpoint.replace(/\/games$/, '')}/library?limit=50`, {
                headers: {
                    Accept: 'application/json',
                    Authorization: `Bearer ${token || ''}`,
                },
            });
            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.error || 'Não foi possível carregar seus favoritos.');
            }
            const favorites = (payload.data || []).map((game) => ({
                id: String(game.rawg_id),
                name: game.name || '',
                genre: (game.genres || []).join(', '),
                year: game.released ? String(game.released).slice(0, 4) : '',
                developer: '',
                publisher: (game.publishers || []).join(', '),
                platforms: (game.platforms || []).join(', '),
                rating: game.rating ?? '',
                metacritic: game.metacritic ?? '',
                image: game.background_image || '',
            }));
            localStorage.setItem(favoriteStoreKey, JSON.stringify(favorites));
            render();
        } catch (error) {
            console.error('Falha ao carregar favoritos:', error);
        }
    }

    search?.addEventListener('input', render);
    document.addEventListener('gamehub:favorites-updated', render);
    render();
    loadFavoritesFromAccount();
})();
