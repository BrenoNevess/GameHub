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
