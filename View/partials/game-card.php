<?php
$cardGame = $gameCard;
$cardName = (string) ($cardGame['name'] ?? 'Jogo sem título');
$cardId = (string) ($cardGame['id'] ?? '');
$cardGenre = (string) ($cardGame['genre'] ?? '');
$cardYear = (string) ($cardGame['year'] ?? '');
$cardDeveloper = (string) ($cardGame['developer'] ?? '');
$cardStory = (string) ($cardGame['main_story_label'] ?? '');
$cardCompletion = (string) ($cardGame['completionist_label'] ?? '');
$cardPlatforms = (string) ($cardGame['platform'] ?? '');
$cardRating = $cardGame['catalog_rating'] ?? null;
$cardImage = (string) ($cardGame['cover_url'] ?? '');
$cardDetails = [
    'Gênero' => $cardGenre,
    'Ano' => $cardYear,
    'Desenvolvedora' => $cardDeveloper,
    'História' => $cardStory,
    'Conclusão' => $cardCompletion,
    'Plataformas' => $cardPlatforms,
];
$cardAttributes = [
    'data-game-id' => $cardId,
    'data-game-name' => $cardName,
    'data-game-genre' => $cardGenre,
    'data-game-year' => $cardYear,
    'data-game-developer' => $cardDeveloper,
    'data-game-story' => $cardStory,
    'data-game-completion' => $cardCompletion,
    'data-game-platforms' => $cardPlatforms,
    'data-game-rating' => $cardRating === null ? '' : (string) $cardRating,
    'data-game-image' => $cardImage,
];
?>
<article class="game-card" tabindex="0"<?= !empty($favoritesOnly) ? ' data-favorites-only="true" hidden' : '' ?>
    <?php foreach ($cardAttributes as $attribute => $value): ?>
        <?= $attribute ?>="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
    <?php endforeach; ?>>
    <div class="game-image-wrap">
        <?php if ($cardImage !== ''): ?>
            <img class="game-image" src="<?= htmlspecialchars($cardImage, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" referrerpolicy="no-referrer"
                onerror="this.remove(); this.parentElement.insertAdjacentHTML('afterbegin', '&lt;div class=&quot;image-fallback&quot; aria-hidden=&quot;true&quot;&gt;🎮&lt;/div&gt;');">
        <?php else: ?>
            <div class="image-fallback" aria-hidden="true">🎮</div>
        <?php endif; ?>
        <button class="preview-toggle" type="button" aria-expanded="false" aria-controls="game-preview-<?= htmlspecialchars($cardId, ENT_QUOTES, 'UTF-8') ?>" aria-label="Mostrar informações de <?= htmlspecialchars($cardName, ENT_QUOTES, 'UTF-8') ?>">i</button>
        <div class="game-preview" id="game-preview-<?= htmlspecialchars($cardId, ENT_QUOTES, 'UTF-8') ?>" aria-label="Informações do jogo" aria-hidden="true">
            <dl>
                <?php foreach ($cardDetails as $label => $value): ?>
                    <div>
                        <dt><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd><?= htmlspecialchars(trim($value) !== '' ? $value : 'Não informado', ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>
        <span class="rating-badge"><?= $cardRating !== null ? '★ ' . number_format((float) $cardRating, 1, ',', '.') : 'Sem nota' ?></span>
    </div>
    <div class="game-info">
        <div class="game-meta">
            <span><?= htmlspecialchars($cardYear !== '' ? $cardYear : 'Ano não informado', ENT_QUOTES, 'UTF-8') ?></span>
            <span class="critic-score"><?= htmlspecialchars($cardGenre !== '' ? $cardGenre : 'Gênero não informado', ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <h3><?= htmlspecialchars($cardName, ENT_QUOTES, 'UTF-8') ?></h3>
        <?php if (isset($gameCardPrice)): ?>
            <span class="game-action"><?= htmlspecialchars($gameCardPrice, ENT_QUOTES, 'UTF-8') ?></span>
        <?php elseif (isset($gameCardCatalogUrl)): ?>
            <a class="game-action" href="<?= htmlspecialchars($gameCardCatalogUrl . '?q=' . rawurlencode($cardName), ENT_QUOTES, 'UTF-8') ?>">Ver no catálogo →</a>
        <?php endif; ?>
        <div class="game-card-actions">
            <button class="card-tool favorite-toggle" type="button" aria-pressed="false">☆ Favoritar</button>
            <button class="card-tool compare-toggle" type="button" aria-pressed="false">＋ Comparar</button>
        </div>
    </div>
</article>
