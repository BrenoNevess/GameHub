<?php
class Request {
    public static function json() {
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            throw new ApiException('Envie um corpo JSON válido.', 400);
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException('O corpo da requisição deve ser um objeto JSON válido.', 400);
        }
        return $data;
    }
}
