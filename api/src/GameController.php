<?php
class GameController {
    private $rawg;
    private $itad;
    private $steam;

    public function __construct($rawg, $itad = null, $steam = null) {
        $this->rawg = $rawg;
        $this->itad = $itad;
        $this->steam = $steam;
    }

    public function search(array $query) {
        $filters = [];
        if (isset($query['search'])) {
            if (!is_string($query['search']) || strlen(trim($query['search'])) < 2
                || strlen($query['search']) > 100) {
                throw new ApiException('A busca deve ter entre 2 e 100 caracteres.', 422);
            }
            $filters['search'] = trim($query['search']);
        }

        $page = $this->positiveInteger($query['page'] ?? 1, 'page', 10000);
        $pageSize = $this->positiveInteger($query['page_size'] ?? 20, 'page_size', 20);
        $filters['page'] = $page;
        $filters['page_size'] = $pageSize;

        foreach (['genres', 'parent_platforms', 'ordering'] as $key) {
            if (isset($query[$key])) {
                if (!is_string($query[$key]) || strlen($query[$key]) > 100) {
                    throw new ApiException('Filtro inválido: ' . $key . '.', 422);
                }
                $filters[$key] = $query[$key];
            }
        }

        $response = $this->rawg->search($filters);
        $results = [];
        foreach (($response['results'] ?? []) as $game) {
            $results[] = $this->formatGame($game);
        }
        JsonResponse::send([
            'data' => $results,
            'pagination' => [
                'count' => (int) ($response['count'] ?? count($results)),
                'page' => $page,
                'page_size' => $pageSize,
                'has_more' => !empty($response['next']),
            ],
        ]);
    }

    public function show($gameId) {
        JsonResponse::send(['data' => $this->formatGame($this->rawg->game($gameId))]);
    }

    public function prices(array $input) {
        $games = $input['games'] ?? null;
        if ($games === null && isset($input['titles']) && is_array($input['titles'])) {
            $games = array_map(function ($title) {
                return ['title' => $title];
            }, $input['titles']);
        }
        if (!is_array($games) || $games === [] || count($games) > 200) {
            throw new ApiException('Informe entre 1 e 200 jogos para consultar os preços.', 422);
        }

        $games = array_values($games);
        foreach ($games as $index => $game) {
            if (!is_array($game) || !isset($game['title']) || !is_string($game['title'])
                || trim($game['title']) === '' || strlen($game['title']) > 100) {
                throw new ApiException('Cada jogo precisa de um título entre 1 e 100 caracteres.', 422);
            }
            $games[$index]['title'] = trim($game['title']);
            if (isset($game['steam_app_id'])) {
                $steamAppId = filter_var($game['steam_app_id'], FILTER_VALIDATE_INT);
                if ($steamAppId === false || $steamAppId < 1) {
                    throw new ApiException('steam_app_id deve ser um inteiro positivo.', 422);
                }
                $games[$index]['steam_app_id'] = $steamAppId;
            }
        }

        $titles = array_column($games, 'title');
        $prices = $this->itad !== null && $this->itad->isConfigured()
            ? $this->itad->lowestPrices($titles)
            : $this->steam->prices($games);
        JsonResponse::send(['data' => $prices]);
    }

    private function positiveInteger($value, $field, $maximum) {
        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if ($integer === false || $integer < 1 || $integer > $maximum) {
            throw new ApiException($field . ' deve ser um inteiro positivo dentro do limite.', 422);
        }
        return $integer;
    }

    private function formatGame(array $game) {
        $developers = [];
        foreach (($game['developers'] ?? []) as $developer) {
            if (isset($developer['name'])) {
                $developers[] = $developer['name'];
            }
        }
        $publishers = [];
        foreach (($game['publishers'] ?? []) as $publisher) {
            if (isset($publisher['name'])) {
                $publishers[] = $publisher['name'];
            }
        }
        $genres = [];
        foreach (($game['genres'] ?? []) as $genre) {
            if (isset($genre['name'])) {
                $genres[] = $genre['name'];
            }
        }
        $platforms = [];
        foreach (($game['platforms'] ?? []) as $item) {
            if (isset($item['platform']['name'])) {
                $platforms[] = $item['platform']['name'];
            }
        }
        $steamAppId = null;
        foreach (($game['stores'] ?? []) as $storeLink) {
            if (($storeLink['store']['slug'] ?? null) !== 'steam'
                || !isset($storeLink['url']) || !is_string($storeLink['url'])) {
                continue;
            }
            $storePath = parse_url($storeLink['url'], PHP_URL_PATH);
            if (is_string($storePath) && preg_match('#/app/([0-9]+)(?:/|$)#', $storePath, $matches)) {
                $steamAppId = (int) $matches[1];
                break;
            }
        }

        return [
            'rawg_id' => isset($game['id']) ? (int) $game['id'] : null,
            'name' => $game['name'] ?? null,
            'slug' => $game['slug'] ?? null,
            'released' => $game['released'] ?? null,
            'background_image' => $game['background_image'] ?? null,
            'rating' => $game['rating'] ?? null,
            'metacritic' => $game['metacritic'] ?? null,
            'developers' => $developers,
            'publishers' => $publishers,
            'genres' => $genres,
            'platforms' => $platforms,
            'description' => $game['description_raw'] ?? null,
            'steam_app_id' => $steamAppId,
        ];
    }
}
