<?php
require_once __DIR__ . '/../Model/DAO/ClassFavoritosDAO.php';

class ControlFavoritos {
    private $dao;

    public function __construct() {
        $this->dao = new ClassFavoritosDAO();
    }

    public function listarIds($usuarioId) {
        return $this->dao->listarIds($usuarioId);
    }

    public function listar($usuarioId, $page, $limit) {
        return $this->dao->listar($usuarioId, $page, $limit);
    }

    public function adicionar($usuarioId, array $game) {
        $this->dao->adicionar($usuarioId, $game);
    }

    public function remover($usuarioId, $gameId) {
        return $this->dao->remover($usuarioId, $gameId);
    }
}
