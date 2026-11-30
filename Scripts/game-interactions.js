(() => {
    const message = document.getElementById('interaction-status');
    const favoriteLoginNotice = document.getElementById('favorite-login-notice');
    const compareStoreKey = 'gamehub.compare.v1';
    const favoritesEndpoint = document.body.dataset.favoritesEndpoint;
    const csrfToken = document.body.dataset.csrfToken;
    const isAuthenticated = document.body.dataset.authenticated === 'true';
    let favoriteNoticeDismissTimer;
    let favoriteNoticeFadeTimer;

    function showMessage(text) {
        if (message) {
            message.textContent = text;
            message.hidden = text === '';
        }
    }

    function showFavoriteLoginNotice() {
        if (!favoriteLoginNotice) {
            return;
        }

        window.clearTimeout(favoriteNoticeDismissTimer);
        window.clearTimeout(favoriteNoticeFadeTimer);
        favoriteLoginNotice.style.removeProperty('transition');
        favoriteLoginNotice.style.removeProperty('opacity');
        favoriteLoginNotice.classList.remove('is-visible');
        favoriteLoginNotice.hidden = false;
        void favoriteLoginNotice.offsetHeight;
        favoriteLoginNotice.classList.add('is-visible');

        favoriteNoticeDismissTimer = window.setTimeout(() => {
            favoriteLoginNotice.classList.remove('is-visible');
            void favoriteLoginNotice.offsetHeight;
            favoriteLoginNotice.style.transition = 'opacity 0.5s ease';
            favoriteLoginNotice.style.opacity = '0';
            favoriteNoticeFadeTimer = window.setTimeout(() => {
                favoriteLoginNotice.hidden = true;
                favoriteLoginNotice.style.removeProperty('transition');
                favoriteLoginNotice.style.removeProperty('opacity');
            }, 500);
        }, 3000);
    }

    function readStore(key) {
        try {
            const value = localStorage.getItem(key);
            const parsed = value === null ? [] : JSON.parse(value);
            if (!Array.isArray(parsed)) {
                throw new TypeError('O formato salvo não é uma lista.');
            }
            return parsed;
        } catch (error) {
            console.error(`Não foi possível ler ${key}:`, error);
            showMessage('Não foi possível acessar os dados salvos neste navegador.');
            return [];
        }
    }

    function writeStore(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            showMessage('');
            return true;
        } catch (error) {
            console.error(`Não foi possível salvar ${key}:`, error);
            showMessage('Não foi possível salvar sua alteração neste navegador.');
            return false;
        }
    }

    function cardData(card) {
        const list = (value) => value.split(',').map((item) => item.trim()).filter(Boolean);
        return {
            id: card.dataset.gameId,
            rawg_id: card.dataset.gameId,
            name: card.dataset.gameName,
            slug: card.dataset.gameSlug,
            released: card.dataset.gameReleased,
            genre: card.dataset.gameGenre,
            year: card.dataset.gameYear,
            developer: card.dataset.gameDeveloper,
            publisher: card.dataset.gamePublisher,
            image: card.dataset.gameImage,
            developers: list(card.dataset.gameDeveloper || ''),
            publishers: list(card.dataset.gamePublisher || ''),
            genres: list(card.dataset.gameGenre || ''),
            platforms: list(card.dataset.gamePlatforms || ''),
            rating: card.dataset.gameRating,
            metacritic: card.dataset.gameMetacritic,
            background_image: card.dataset.gameImage,
        };
    }

    function getCards() {
        return Array.from(document.querySelectorAll('.game-card[data-game-id]'));
    }

    let comparison = readStore(compareStoreKey).filter((game) => game && typeof game === 'object');
    let favoriteIds = new Set();

    function updateCards() {
        const cards = getCards();
        const comparisonIds = new Set(comparison.map((game) => String(game.id)));

        cards.forEach((card) => {
            const id = String(card.dataset.gameId);
            const compareButton = card.querySelector('.compare-toggle');
            const favoriteButton = card.querySelector('.favorite-toggle');
            const isCompared = comparisonIds.has(id);
            compareButton.setAttribute('aria-pressed', String(isCompared));
            compareButton.textContent = isCompared ? '✓ Comparando' : '＋ Comparar';
            if (favoriteButton) {
                const isFavorite = favoriteIds.has(id);
                favoriteButton.setAttribute('aria-pressed', String(isFavorite));
                favoriteButton.textContent = isFavorite ? '★ Favoritado' : '☆ Favoritar';
            }
        });

        updateComparisonBar();
    }

    async function loadFavoriteIds() {
        if (!isAuthenticated) {
            favoriteIds = new Set();
            updateCards();
            return;
        }

        try {
            const response = await fetch(`${favoritesEndpoint}?ids=1`, {
                headers: { Accept: 'application/json' },
            });
            let payload;
            try {
                payload = await response.json();
            } catch {
                throw new Error(`O servidor respondeu em formato inválido (HTTP ${response.status}).`);
            }
            if (!response.ok || !Array.isArray(payload.data)) {
                throw new Error(payload.error || 'Não foi possível carregar seus favoritos.');
            }
            favoriteIds = new Set(payload.data.map(String));
            updateCards();
        } catch (error) {
            console.error('Falha ao carregar os favoritos:', error);
            showMessage(error instanceof TypeError
                ? 'Não foi possível conectar ao servidor para carregar seus favoritos.'
                : error.message);
        }
    }

    function updateComparisonBar() {
        let bar = document.getElementById('comparison-bar');
        if (!bar && comparison.length > 0) {
            bar = document.createElement('div');
            bar.id = 'comparison-bar';
            bar.className = 'comparison-bar';
            bar.setAttribute('role', 'region');
            bar.setAttribute('aria-label', 'Jogos selecionados para comparação');
            bar.innerHTML = '<span class="comparison-count"></span><button class="search-button comparison-open" type="button">Ver comparação</button><button class="comparison-clear" type="button">Limpar seleção</button>';
            document.body.append(bar);
            bar.querySelector('.comparison-open').addEventListener('click', showComparison);
            bar.querySelector('.comparison-clear').addEventListener('click', () => {
                comparison = [];
                if (writeStore(compareStoreKey, comparison)) {
                    updateCards();
                }
            });
        }
        if (!bar) {
            return;
        }
        bar.hidden = comparison.length === 0;
        bar.querySelector('.comparison-count').textContent =
            `${comparison.length} ${comparison.length === 1 ? 'jogo selecionado' : 'jogos selecionados'}`;
        bar.querySelector('.comparison-open').disabled = comparison.length < 2;
        bar.querySelector('.comparison-open').title =
            comparison.length < 2 ? 'Selecione pelo menos dois jogos para comparar.' : '';
    }

    async function loadGamePrices(games) {
        const endpoint = document.body.dataset.gamesEndpoint;
        const response = await fetch(`${endpoint}/prices`, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ games }),
        });
        let payload;
        try {
            payload = await response.json();
        } catch {
            throw new Error(`O servidor respondeu em formato inválido (HTTP ${response.status}).`);
        }
        if (!response.ok || !Array.isArray(payload?.data) || payload.data.length !== games.length) {
            throw new Error(payload?.error || 'Não foi possível carregar os preços atuais.');
        }
        return payload.data;
    }

    function formatPrice(price) {
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: price.currency,
        }).format(price.amount);
    }

    function createOfferLink(offer) {
        const label = `${formatPrice(offer)} — ${offer.store || 'Loja'}`;
        const link = document.createElement('a');
        link.textContent = label;
        try {
            const url = new URL(offer.url);
            if (url.protocol === 'https:' || url.protocol === 'http:') {
                link.href = url.href;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                return link;
            }
        } catch {
            // Show the offer text without a link if the provider URL is invalid.
        }
        const text = document.createElement('span');
        text.textContent = label;
        return text;
    }

    async function showComparison() {
        const endpoint = document.body.dataset.gamesEndpoint;
        showMessage('');
        let priceLookupAvailable = true;
        try {
            comparison = await Promise.all(comparison.map(async (selectedGame) => {
                const response = await fetch(`${endpoint}/${encodeURIComponent(selectedGame.id)}`, {
                    headers: { Accept: 'application/json' },
                });
                let payload;
                try {
                    payload = await response.json();
                } catch {
                    throw new Error(`O servidor respondeu em formato inválido (HTTP ${response.status}).`);
                }
                if (!response.ok || !payload?.data) {
                    throw new Error(payload?.error || `Não foi possível carregar ${selectedGame.name || 'um jogo'} (HTTP ${response.status}).`);
                }
                const game = payload.data;
                return {
                    ...selectedGame,
                    developer: (game.developers || []).join(', '),
                    publisher: (game.publishers || []).join(', '),
                    steam_app_id: game.steam_app_id || null,
                    genre: (game.genres || []).join(', '),
                    platforms: (game.platforms || []).join(', '),
                    year: game.released ? game.released.slice(0, 4) : selectedGame.year,
                    rating: game.rating ?? selectedGame.rating,
                    metacritic: game.metacritic ?? selectedGame.metacritic,
                };
            }));
        } catch (error) {
            console.error('Falha ao carregar dados para comparação:', error);
            showMessage(error instanceof TypeError
                ? 'Não foi possível conectar à API para carregar a comparação.'
                : error.message);
            return;
        }

        let priceResults = [];
        try {
            priceResults = await loadGamePrices(comparison.map((game) => ({
                title: game.name,
                steam_app_id: game.steam_app_id,
            })));
        } catch (error) {
            console.error('Falha ao carregar preços para comparação:', error);
            priceLookupAvailable = false;
            showMessage(error instanceof TypeError
                ? 'Não foi possível conectar à API para carregar os preços.'
                : error.message);
        }
        comparison = comparison.map((game, index) => ({
            ...game,
            lowestPrice: priceResults[index]?.price || null,
            priceMatched: Boolean(priceResults[index]?.matched),
            priceSource: priceResults[index]?.source || null,
        }));
        writeStore(compareStoreKey, comparison);

        const dialog = document.createElement('dialog');
        dialog.className = 'comparison-dialog';
        const heading = document.createElement('h2');
        heading.textContent = 'Comparação de jogos';
        const close = document.createElement('button');
        close.className = 'comparison-close';
        close.type = 'button';
        close.textContent = 'Fechar';
        close.addEventListener('click', () => dialog.close());
        const table = document.createElement('table');
        const fields = [
            ['Gênero', 'genre'],
            ['Ano', 'year'],
            ['Desenvolvedora', 'developer'],
            ['Publicadora', 'publisher'],
            ['Plataformas', 'platforms'],
            ['Avaliação', 'rating'],
            ['Metacritic', 'metacritic'],
        ];
        const head = document.createElement('thead');
        const headerRow = document.createElement('tr');
        headerRow.append(document.createElement('th'));
        comparison.forEach((game) => {
            const cell = document.createElement('th');
            cell.textContent = game.name || 'Jogo sem título';
            headerRow.append(cell);
        });
        head.append(headerRow);
        const body = document.createElement('tbody');
        fields.forEach(([label, key]) => {
            const row = document.createElement('tr');
            const title = document.createElement('th');
            title.scope = 'row';
            title.textContent = label;
            row.append(title);
            comparison.forEach((game) => {
                const cell = document.createElement('td');
                const value = game[key];
                cell.textContent = value ? (key === 'rating' ? `★ ${value}` : value) : 'Não informado';
                row.append(cell);
            });
            body.append(row);
        });

        // Adicionar linha para exibir o menor preço
        const priceRow = document.createElement('tr');
        const priceTitle = document.createElement('th');
        priceTitle.scope = 'row';
        priceTitle.textContent = 'Menor preço atual (Brasil)';
        priceRow.append(priceTitle);
        comparison.forEach((game) => {
            const cell = document.createElement('td');
            if (!priceLookupAvailable) {
                cell.textContent = 'Preço indisponível';
            } else if (!game.priceMatched) {
                cell.textContent = 'Jogo não encontrado na fonte de preços';
            } else if (!game.lowestPrice) {
                cell.textContent = 'Sem preço atual encontrado';
            } else {
                cell.append(createOfferLink(game.lowestPrice));
            }
            priceRow.append(cell);
        });
        // Adicionar a linha de menor preço ao corpo da tabela
        body.append(priceRow);
        table.append(head, body);
        const attribution = document.createElement('p');
        attribution.className = 'comparison-source';
        const source = document.createElement('a');
        const steamOnly = comparison.every((game) => game.priceSource === 'steam');
        source.href = steamOnly ? 'https://store.steampowered.com/' : 'https://isthereanydeal.com/';
        source.target = '_blank';
        source.rel = 'noopener noreferrer';
        source.textContent = steamOnly
            ? 'Preço da Steam no Brasil. Configure ITAD_API_KEY para comparar várias lojas.'
            : 'Preços fornecidos pela IsThereAnyDeal';
        attribution.append(source);
        dialog.append(heading, table, attribution, close);
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
        dialog.addEventListener('close', () => dialog.remove(), { once: true });
        document.body.append(dialog);
        dialog.showModal();
    }

    function summarizeDescription(description) {
        const text = String(description || '')
            .replace(/<[^>]*>/g, ' ')
            .replace(/&nbsp;/gi, ' ')
            .replace(/&amp;/gi, '&')
            .replace(/\s+/g, ' ')
            .trim();
        if (!text) {
            return 'Descrição não disponível.';
        }

        const sentences = text.match(/[^.!?]+[.!?]+|[^.!?]+$/g) || [text];
        const premiseSentences = sentences.filter((sentence) => (
            !/(?:developed|published) by|released (?:on|in|for)|published in (?:digital|physical) form/i.test(sentence)
        ));
        const sourceSentences = premiseSentences.length > 0 ? premiseSentences : sentences;
        const summary = sourceSentences.slice(0, 2).join(' ').trim();
        if (summary.length <= 280) {
            return summary;
        }
        const shortened = summary.slice(0, 277);
        const lastSpace = shortened.lastIndexOf(' ');
        return `${shortened.slice(0, lastSpace > 200 ? lastSpace : 277).trimEnd()}…`;
    }

    function appendGamePriceSection(container, game) {
        const section = document.createElement('section');
        section.className = 'game-market-prices';
        const heading = document.createElement('h3');
        heading.textContent = 'Melhores preços';
        const button = document.createElement('button');
        button.className = 'search-button game-market-prices-button';
        button.type = 'button';
        button.textContent = 'Melhores preços ↓';
        const status = document.createElement('p');
        status.className = 'game-market-prices-status';
        status.setAttribute('role', 'status');
        const offers = document.createElement('ul');
        offers.className = 'game-market-offers';
        button.addEventListener('click', async () => {
            button.disabled = true;
            button.textContent = 'Buscando preços…';
            status.textContent = '';
            offers.replaceChildren();
            try {
                const [result] = await loadGamePrices([{
                    title: game.name,
                    steam_app_id: game.steam_app_id,
                }]);
                if (!result.matched) {
                    status.textContent = 'Jogo não encontrado nas lojas consultadas.';
                    return;
                }
                const currentOffers = Array.isArray(result.offers)
                    ? result.offers
                    : result.price ? [result.price] : [];
                if (currentOffers.length === 0) {
                    status.textContent = 'Nenhum preço atual encontrado.';
                    return;
                }
                const bestOffers = currentOffers.slice(0, 3);
                bestOffers.forEach((offer) => {
                    const item = document.createElement('li');
                    item.append(createOfferLink(offer));
                    offers.append(item);
                });
                if (result.source === 'steam') {
                    status.textContent = 'Preço da Steam no Brasil. Configure ITAD_API_KEY no servidor para consultar até 3 lojas.';
                } else {
                    const source = document.createElement('a');
                    source.href = 'https://isthereanydeal.com/';
                    source.target = '_blank';
                    source.rel = 'noopener noreferrer';
                    source.textContent = bestOffers.length === 1
                        ? 'Uma oferta atual consultada pela IsThereAnyDeal.'
                        : `Exibindo as ${bestOffers.length} ofertas atuais de menor preço pela IsThereAnyDeal.`;
                    status.append(source);
                }
            } catch (error) {
                console.error('Falha ao carregar preços do jogo:', error);
                status.textContent = error instanceof TypeError
                    ? 'Não foi possível conectar à API para consultar os preços.'
                    : error.message;
            } finally {
                button.disabled = false;
                button.textContent = 'Atualizar preços';
            }
        });
        section.append(heading, button, status, offers);
        container.append(section);
    }

    function appendGameDetail(details, label, value) {
        const row = document.createElement('div');
        const term = document.createElement('dt');
        const description = document.createElement('dd');
        term.textContent = label;
        description.textContent = value || 'Não informado';
        row.append(term, description);
        details.append(row);
    }

    function appendTagGroup(container, label, values) {
        if (!values || values.length === 0) {
            return;
        }
        const group = document.createElement('section');
        group.className = 'game-details-group';
        const heading = document.createElement('h3');
        heading.textContent = label;
        const tags = document.createElement('ul');
        tags.className = 'game-details-tags';
        values.forEach((value) => {
            const tag = document.createElement('li');
            tag.textContent = value;
            tags.append(tag);
        });
        group.append(heading, tags);
        container.append(group);
    }

    function showGameDetails(game) {
        const dialog = document.createElement('dialog');
        dialog.className = 'game-details-dialog';
        dialog.setAttribute('aria-labelledby', 'game-details-title');

        const header = document.createElement('div');
        header.className = 'game-details-header';
        const title = document.createElement('h2');
        title.id = 'game-details-title';
        title.textContent = game.name || 'Detalhes do jogo';
        const close = document.createElement('button');
        close.className = 'game-details-close';
        close.type = 'button';
        close.textContent = 'Fechar';
        close.addEventListener('click', () => dialog.close());
        header.append(title, close);

        const imageUrl = game.image || game.background_image;
        const layout = document.createElement('div');
        layout.className = imageUrl
            ? 'game-details-layout'
            : 'game-details-layout game-details-layout-no-image';
        if (imageUrl) {
            const image = document.createElement('img');
            image.className = 'game-details-image';
            image.src = imageUrl;
            image.alt = `Capa de ${game.name}`;
            image.referrerPolicy = 'no-referrer';
            image.addEventListener('error', () => {
                image.remove();
                layout.classList.add('game-details-layout-no-image');
            }, { once: true });
            layout.append(image);
        }

        const content = document.createElement('div');
        content.className = 'game-details-content';
        const description = document.createElement('p');
        description.className = 'game-details-description';
        description.textContent = summarizeDescription(game.description);
        const summaryHeading = document.createElement('h3');
        summaryHeading.className = 'game-details-summary-title';
        summaryHeading.textContent = 'Sobre o jogo';

        const highlights = document.createElement('div');
        highlights.className = 'game-details-highlights';
        if (game.rating) {
            const rating = document.createElement('span');
            rating.textContent = `★ ${Number(game.rating).toLocaleString('pt-BR', { maximumFractionDigits: 2 })} / 5`;
            highlights.append(rating);
        }
        if (game.metacritic) {
            const metacritic = document.createElement('span');
            metacritic.textContent = `Metacritic ${game.metacritic}`;
            highlights.append(metacritic);
        }
        if (game.released) {
            const release = document.createElement('span');
            const releaseDate = new Date(`${game.released}T00:00:00Z`);
            const releaseLabel = Number.isNaN(releaseDate.getTime())
                ? game.released
                : releaseDate.toLocaleDateString('pt-BR', {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                    timeZone: 'UTC',
                });
            release.textContent = `Lançado ${releaseLabel}`;
            highlights.append(release);
        }

        const details = document.createElement('dl');
        details.className = 'game-details-list';
        appendGameDetail(details, 'Desenvolvedora', (game.developers || []).join(', '));
        appendGameDetail(details, 'Publicadora', (game.publishers || []).join(', '));
        content.append(summaryHeading, description);
        if (highlights.childElementCount > 0) {
            content.append(highlights);
        }
        content.append(details);
        appendTagGroup(content, 'Gêneros', game.genres);
        appendTagGroup(content, 'Plataformas', game.platforms);
        appendGamePriceSection(content, game);
        layout.append(content);

        dialog.append(header, layout);
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
        dialog.addEventListener('close', () => dialog.remove(), { once: true });
        document.body.append(dialog);
        dialog.showModal();
    }

    async function openGameDetails(card) {
        const endpoint = document.body.dataset.gamesEndpoint;
        const gameId = card.dataset.gameId;
        showMessage('Carregando informações do jogo…');
        try {
            const response = await fetch(`${endpoint}/${encodeURIComponent(gameId)}`, {
                headers: { Accept: 'application/json' },
            });
            let payload;
            try {
                payload = await response.json();
            } catch {
                throw new Error(`O servidor respondeu em formato inválido (HTTP ${response.status}).`);
            }
            if (!response.ok || !payload.data) {
                throw new Error(payload.error || `Não foi possível carregar o jogo (HTTP ${response.status}).`);
            }
            showMessage('');
            showGameDetails(payload.data);
        } catch (error) {
            console.error('Falha ao carregar detalhes do jogo:', error);
            showMessage(error instanceof TypeError
                ? 'Não foi possível conectar à API. Tente novamente.'
                : error.message);
        }
    }

    document.addEventListener('click', async (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }
        const gameOpenButton = event.target.closest('.game-open');
        if (gameOpenButton) {
            await openGameDetails(gameOpenButton.closest('.game-card'));
            return;
        }

        const favoriteButton = event.target.closest('.favorite-toggle');
        if (favoriteButton) {
            if (document.getElementById('favorite-games')) {
                return;
            }
            if (!isAuthenticated) {
                showFavoriteLoginNotice();
                return;
            }
            const game = cardData(favoriteButton.closest('.game-card'));
            const gameId = String(game.rawg_id);
            const exists = favoriteIds.has(gameId);
            favoriteButton.disabled = true;
            try {
                const response = await fetch(
                    exists ? `${favoritesEndpoint}?rawg_id=${encodeURIComponent(gameId)}` : favoritesEndpoint,
                    {
                        method: exists ? 'DELETE' : 'POST',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-Token': csrfToken,
                            ...(exists ? {} : { 'Content-Type': 'application/json' }),
                        },
                        body: exists ? undefined : JSON.stringify({ game }),
                    }
                );
                let payload = null;
                try {
                    payload = await response.json();
                } catch {
                    payload = null;
                }
                if (!response.ok) {
                    throw new Error(payload?.error || 'Não foi possível atualizar os favoritos.');
                }
                if (exists) {
                    favoriteIds.delete(gameId);
                } else {
                    favoriteIds.add(gameId);
                }
                showMessage(exists ? 'Jogo removido dos favoritos.' : 'Jogo adicionado aos favoritos.');
                updateCards();
                document.dispatchEvent(new Event('gamehub:favorites-updated'));
            } catch (error) {
                console.error('Falha ao atualizar favorito:', error);
                showMessage(error instanceof TypeError
                    ? 'Não foi possível conectar ao servidor.'
                    : error.message);
            } finally {
                favoriteButton.disabled = false;
                updateCards();
            }
            return;
        }

        const compareButton = event.target.closest('.compare-toggle');
        if (compareButton) {
            const game = cardData(compareButton.closest('.game-card'));
            const exists = comparison.some((item) => String(item.id) === String(game.id));
            comparison = exists
                ? comparison.filter((item) => String(item.id) !== String(game.id))
                : [...comparison, game];
            if (writeStore(compareStoreKey, comparison)) {
                updateCards();
            }
        }
    });

    document.addEventListener('gamehub:catalog-updated', updateCards);
    document.addEventListener('gamehub:favorites-updated', loadFavoriteIds);
    updateCards();
    try {
        localStorage.removeItem('gamehub_access_token');
        localStorage.removeItem('gamehub_user');
        localStorage.removeItem('gamehub.favorites.v1');
    } catch (error) {
        console.error('Não foi possível limpar as credenciais antigas do navegador:', error);
    }
    void loadFavoriteIds();
})();
