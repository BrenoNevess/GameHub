<?php
class ItadClient {
    private $apiKey;

    public function __construct($apiKey) {
        $this->apiKey = trim($apiKey);
    }

    public function isConfigured() {
        return $this->apiKey !== '';
    }

    public function lowestPrices(array $titles) {
        $gameIdsByTitle = $this->request('/lookup/id/title/v1', [], $titles);
        if (!is_array($gameIdsByTitle)) {
            throw new ApiException('A IsThereAnyDeal retornou uma resposta inválida.', 502);
        }

        $gameIds = array_values(array_unique(array_filter(
            $gameIdsByTitle,
            function ($gameId) {
                return is_string($gameId) && $gameId !== '';
            }
        )));
        $dealsByGameId = [];
        if ($gameIds !== []) {
            $prices = $this->request('/games/prices/v3', ['country' => 'BR'], $gameIds);
            if (!is_array($prices)) {
                throw new ApiException('A IsThereAnyDeal retornou preços em formato inválido.', 502);
            }
            foreach ($prices as $gamePrices) {
                if (!isset($gamePrices['id']) || !is_string($gamePrices['id'])
                    || !isset($gamePrices['deals']) || !is_array($gamePrices['deals'])) {
                    throw new ApiException('A IsThereAnyDeal retornou preços em formato inválido.', 502);
                }
                $offers = [];
                foreach ($gamePrices['deals'] as $deal) {
                    if (!isset($deal['price']['amount'], $deal['price']['currency'])
                        || !is_numeric($deal['price']['amount'])
                        || !is_string($deal['price']['currency'])
                        || preg_match('/^[A-Z]{3}$/', $deal['price']['currency']) !== 1) {
                        continue;
                    }
                    $offers[] = [
                        'amount' => $deal['price']['amount'],
                        'currency' => $deal['price']['currency'],
                        'store' => isset($deal['shop']['name']) ? $deal['shop']['name'] : '',
                        'url' => isset($deal['url']) ? $deal['url'] : '',
                    ];
                }
                usort($offers, function ($left, $right) {
                    return (float) $left['amount'] <=> (float) $right['amount'];
                });
                $dealsByGameId[$gamePrices['id']] = $offers;
            }
        }

        $results = [];
        foreach ($titles as $title) {
            $gameId = $gameIdsByTitle[$title] ?? null;
            $results[] = [
                'title' => $title,
                'matched' => is_string($gameId) && $gameId !== '',
                'price' => is_string($gameId) ? (($dealsByGameId[$gameId][0] ?? null)) : null,
                'offers' => is_string($gameId) ? ($dealsByGameId[$gameId] ?? []) : [],
                'source' => 'itad',
            ];
        }
        return $results;
    }

    private function request($path, array $parameters, array $body) {
        if (!function_exists('curl_init')) {
            throw new ApiException('A extensão cURL do PHP não está habilitada.', 500);
        }

        $url = 'https://api.isthereanydeal.com' . $path;
        if ($parameters !== []) {
            $url .= '?' . http_build_query($parameters);
        }
        $curl = curl_init($url);
        $jsonBody = json_encode($body);
        if ($jsonBody === false) {
            throw new ApiException('Não foi possível preparar a consulta de preços.', 500);
        }
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonBody,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'ITAD-API-Key: ' . $this->apiKey,
            ],
            CURLOPT_USERAGENT => 'GameHub/1.0 (+https://isthereanydeal.com)',
        ]);

        $responseBody = curl_exec($curl);
        $curlErrorNumber = curl_errno($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($responseBody === false) {
            error_log('IsThereAnyDeal request failed with cURL error ' . $curlErrorNumber);
            throw new ApiException('Não foi possível consultar os preços na IsThereAnyDeal.', 502);
        }
        if ($status < 200 || $status >= 300) {
            error_log('IsThereAnyDeal returned HTTP ' . $status);
            if ($status === 401) {
                throw new ApiException(
                    'A IsThereAnyDeal recusou a chave (HTTP 401). Confira ITAD_API_KEY na configuração do Apache.',
                    502
                );
            }
            if ($status === 403) {
                throw new ApiException(
                    'A IsThereAnyDeal negou o acesso (HTTP 403). Verifique as permissões do app, os termos de uso e a aprovação para estes endpoints.',
                    502
                );
            }
            throw new ApiException('A IsThereAnyDeal não conseguiu atender à consulta de preços.', 502);
        }

        $data = json_decode($responseBody, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException('A IsThereAnyDeal retornou uma resposta inválida.', 502);
        }
        return $data;
    }
}
