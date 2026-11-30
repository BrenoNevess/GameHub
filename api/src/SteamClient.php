<?php
class SteamClient {
    public function prices(array $games) {
        $results = [];
        foreach ($games as $game) {
            $title = $game['title'];
            $appId = isset($game['steam_app_id']) ? (int) $game['steam_app_id'] : null;
            $storeGame = $appId === null
                ? $this->findMatch($this->search($title), $title)
                : $this->appDetails($appId);
            $matched = $storeGame !== null;
            $price = $storeGame['price_overview'] ?? $storeGame['price'] ?? null;
            $offer = null;
            if ($matched && is_array($price) && isset($price['final'], $price['currency'])
                && is_numeric($price['final']) && $price['currency'] === 'BRL') {
                $storeAppId = $appId ?? (int) ($storeGame['id'] ?? 0);
                if ($storeAppId > 0) {
                    $offer = [
                        'amount' => (int) $price['final'] / 100,
                        'currency' => 'BRL',
                        'store' => 'Steam',
                        'url' => 'https://store.steampowered.com/app/' . $storeAppId . '/?cc=br&l=brazilian',
                    ];
                }
            }

            $offers = $offer === null ? [] : [$offer];
            $results[] = [
                'title' => $title,
                'matched' => $matched,
                'price' => $offer,
                'offers' => $offers,
                'source' => 'steam',
            ];
        }
        return $results;
    }

    private function findMatch(array $items, $title) {
        foreach ($items as $item) {
            if (isset($item['name']) && is_string($item['name'])
                && strcasecmp(trim($item['name']), trim($title)) === 0) {
                return $item;
            }
        }
        foreach ($items as $item) {
            if (!isset($item['name']) || !is_string($item['name'])
                || preg_match('/\b(soundtrack|sound track|ost|dlc|expansion|artbook|comic|guide)\b/i', $item['name'])) {
                continue;
            }
            if (stripos($item['name'], $title) !== 0) {
                continue;
            }
            $suffix = substr($item['name'], strlen($title));
            if ($suffix === '' || preg_match('/^[\s:—–-]/u', $suffix)) {
                return $item;
            }
        }
        return null;
    }

    private function search($title) {
        $query = http_build_query([
            'term' => $title,
            'l' => 'brazilian',
            'cc' => 'br',
        ]);
        $data = $this->request('https://store.steampowered.com/api/storesearch/?' . $query);
        if (!isset($data['items']) || !is_array($data['items'])) {
            throw new ApiException('A Steam retornou uma resposta de preços inválida.', 502);
        }
        return $data['items'];
    }

    private function appDetails($appId) {
        $query = http_build_query([
            'appids' => $appId,
            'cc' => 'br',
            'l' => 'brazilian',
        ]);
        $data = $this->request('https://store.steampowered.com/api/appdetails/?' . $query);
        $game = $data[(string) $appId] ?? null;
        if (!is_array($game) || empty($game['success']) || !isset($game['data']) || !is_array($game['data'])) {
            return null;
        }
        return $game['data'];
    }

    private function request($url) {
        if (!function_exists('curl_init')) {
            throw new ApiException('A extensão cURL do PHP não está habilitada.', 500);
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'GameHub/1.0',
        ]);

        $body = curl_exec($curl);
        $curlErrorNumber = curl_errno($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($body === false) {
            error_log('Steam Store request failed with cURL error ' . $curlErrorNumber);
            throw new ApiException('Não foi possível consultar os preços da Steam.', 502);
        }
        if ($status < 200 || $status >= 300) {
            error_log('Steam Store returned HTTP ' . $status);
            throw new ApiException('A Steam não conseguiu atender à consulta de preços.', 502);
        }

        $data = json_decode($body, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException('A Steam retornou uma resposta de preços inválida.', 502);
        }
        return $data;
    }
}
