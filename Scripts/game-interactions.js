(() => {
    const cards = Array.from(document.querySelectorAll('.game-card[data-game-id]'));
    const message = document.getElementById('interaction-status');
    const compareStoreKey = 'gamehub.compare.v1';
    const favoritesStoreKey = 'gamehub.favorites.v1';

    function showMessage(text) {
        if (message) {
            message.textContent = text;
            message.hidden = text === '';
        }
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
        return {
            id: card.dataset.gameId,
            name: card.dataset.gameName,
            genre: card.dataset.gameGenre,
            year: card.dataset.gameYear,
            developer: card.dataset.gameDeveloper,
            story: card.dataset.gameStory,
            completion: card.dataset.gameCompletion,
            platforms: card.dataset.gamePlatforms,
            rating: card.dataset.gameRating,
            image: card.dataset.gameImage,
        };
    }

    let favorites = readStore(favoritesStoreKey).map(String);
    let comparison = readStore(compareStoreKey).filter((game) => game && typeof game === 'object');

    function updateCards() {
        const comparisonIds = new Set(comparison.map((game) => String(game.id)));
        const favoriteIds = new Set(favorites);
        const searchQuery = document.getElementById('favorite-search')
            ? document.getElementById('favorite-search').value.trim().toLocaleLowerCase('pt-BR')
            : '';

        cards.forEach((card) => {
            const id = String(card.dataset.gameId);
            const favoriteButton = card.querySelector('.favorite-toggle');
            const compareButton = card.querySelector('.compare-toggle');
            const isFavorite = favoriteIds.has(id);
            const isCompared = comparisonIds.has(id);
            favoriteButton.setAttribute('aria-pressed', String(isFavorite));
            favoriteButton.textContent = isFavorite ? '★ Favoritado' : '☆ Favoritar';
            compareButton.setAttribute('aria-pressed', String(isCompared));
            compareButton.textContent = isCompared ? '✓ Comparando' : '＋ Comparar';

            if (card.hasAttribute('data-favorites-only')) {
                card.hidden = !isFavorite
                    || !card.dataset.gameName.toLocaleLowerCase('pt-BR').includes(searchQuery);
            }
        });

        const favoriteCount = document.getElementById('favorite-count');
        const matchingFavorites = cards.filter((card) =>
            card.hasAttribute('data-favorites-only') && favoriteIds.has(String(card.dataset.gameId))
        );
        if (favoriteCount) {
            favoriteCount.textContent = String(matchingFavorites.length);
        }
        const favoriteEmpty = document.getElementById('favorite-empty');
        if (favoriteEmpty) {
            favoriteEmpty.hidden = matchingFavorites.length > 0;
        }
        const favoriteNoMatches = document.getElementById('favorite-no-matches');
        if (favoriteNoMatches) {
            favoriteNoMatches.hidden = matchingFavorites.length === 0
                || matchingFavorites.some((card) => !card.hidden);
        }

        updateComparisonBar();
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

    function showComparison() {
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
            ['História principal', 'story'],
            ['Conclusão completa', 'completion'],
            ['Plataformas', 'platforms'],
            ['Avaliação', 'rating'],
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
        table.append(head, body);
        dialog.append(heading, table, close);
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
        dialog.addEventListener('close', () => dialog.remove(), { once: true });
        document.body.append(dialog);
        dialog.showModal();
    }

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }
        const previewButton = event.target.closest('.preview-toggle');
        if (previewButton) {
            const card = previewButton.closest('.game-card');
            const isOpen = card.classList.toggle('preview-open');
            previewButton.setAttribute('aria-expanded', String(isOpen));
            card.querySelector('.game-preview').setAttribute('aria-hidden', String(!isOpen));
            return;
        }

        const favoriteButton = event.target.closest('.favorite-toggle');
        if (favoriteButton) {
            const card = favoriteButton.closest('.game-card');
            const id = String(card.dataset.gameId);
            favorites = favorites.includes(id)
                ? favorites.filter((favoriteId) => favoriteId !== id)
                : [...favorites, id];
            if (writeStore(favoritesStoreKey, favorites)) {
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

    const favoriteSearch = document.getElementById('favorite-search');
    if (favoriteSearch) {
        favoriteSearch.addEventListener('input', () => {
            updateCards();
        });
    }

    updateCards();
})();
