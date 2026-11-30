<?php
require_once __DIR__ . '/conexao.php';

class ClassFavoritosDAO {
    public function listarIds($usuarioId) {
        $pdo = Conexao::getInstance();
        $stmt = $pdo->prepare('SELECT rawg_id FROM favoritos WHERE usuario_id = :usuario_id');
        $stmt->execute([':usuario_id' => $usuarioId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function listar($usuarioId, $page, $limit) {
        $pdo = Conexao::getInstance();
        $count = $pdo->prepare('SELECT COUNT(*) FROM favoritos WHERE usuario_id = :usuario_id');
        $count->execute([':usuario_id' => $usuarioId]);
        $total = (int) $count->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT rawg_id, name, slug, released, background_image, rating, metacritic,
                    developers, publishers, genres, platforms, added_at
             FROM favoritos
             WHERE usuario_id = :usuario_id
             ORDER BY added_at DESC, rawg_id DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();

        $games = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($games as &$game) {
            foreach (['developers', 'publishers', 'genres', 'platforms'] as $field) {
                $decoded = json_decode($game[$field] ?? '[]', true);
                $game[$field] = is_array($decoded) ? $decoded : [];
            }
            $game['rawg_id'] = (int) $game['rawg_id'];
        }
        unset($game);

        return ['data' => $games, 'total' => $total];
    }

    public function adicionar($usuarioId, array $game) {
        $gameId = filter_var($game['rawg_id'] ?? null, FILTER_VALIDATE_INT);
        $name = $game['name'] ?? null;
        if ($gameId === false || $gameId < 1 || !is_string($name)
            || trim($name) === '' || strlen($name) > 255) {
            throw new InvalidArgumentException('Dados do jogo inválidos.');
        }

        $released = $this->dateOrNull($game['released'] ?? null);
        $rating = is_numeric($game['rating'] ?? null)
            && (float) $game['rating'] >= 0
            && (float) $game['rating'] <= 5
            ? $game['rating']
            : null;
        $metacritic = filter_var($game['metacritic'] ?? null, FILTER_VALIDATE_INT);
        if ($metacritic === false || $metacritic < 0 || $metacritic > 100) {
            $metacritic = null;
        }

        $stmt = Conexao::getInstance()->prepare(
            'INSERT INTO favoritos
                (usuario_id, rawg_id, name, slug, released, background_image, rating,
                 metacritic, developers, publishers, genres, platforms)
             VALUES
                (:usuario_id, :rawg_id, :name, :slug, :released, :background_image, :rating,
                 :metacritic, :developers, :publishers, :genres, :platforms)
             ON DUPLICATE KEY UPDATE name = VALUES(name), slug = VALUES(slug),
                 released = VALUES(released), background_image = VALUES(background_image),
                 rating = VALUES(rating), metacritic = VALUES(metacritic),
                 developers = VALUES(developers), publishers = VALUES(publishers),
                 genres = VALUES(genres), platforms = VALUES(platforms)'
        );
        $stmt->execute([
            ':usuario_id' => $usuarioId,
            ':rawg_id' => $gameId,
            ':name' => trim($name),
            ':slug' => $this->stringOrNull($game['slug'] ?? null, 255),
            ':released' => $released,
            ':background_image' => $this->stringOrNull($game['background_image'] ?? null),
            ':rating' => $rating,
            ':metacritic' => $metacritic,
            ':developers' => $this->jsonList($game['developers'] ?? []),
            ':publishers' => $this->jsonList($game['publishers'] ?? []),
            ':genres' => $this->jsonList($game['genres'] ?? []),
            ':platforms' => $this->jsonList($game['platforms'] ?? []),
        ]);
    }

    public function remover($usuarioId, $gameId) {
        $stmt = Conexao::getInstance()->prepare(
            'DELETE FROM favoritos WHERE usuario_id = :usuario_id AND rawg_id = :rawg_id'
        );
        $stmt->execute([':usuario_id' => $usuarioId, ':rawg_id' => $gameId]);
        return $stmt->rowCount() > 0;
    }

    private function dateOrNull($value) {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function stringOrNull($value, $maximumLength = null) {
        if (!is_string($value) || $value === '') {
            return null;
        }
        return $maximumLength !== null ? substr($value, 0, $maximumLength) : $value;
    }

    private function jsonList($value) {
        if (!is_array($value)) {
            return '[]';
        }
        $items = array_values(array_filter($value, 'is_string'));
        $json = json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new InvalidArgumentException('Os dados do jogo contêm texto inválido.');
        }
        return $json;
    }
}
