<?php
require_once __DIR__ . '/../Model/DAO/ClassUsuarioDAO.php';
require_once __DIR__ . '/../Model/ClassUsuario.php';

class ControlUsuario {
    public function cadastrarUsuario($nome, $email, $password) {
        $nome = is_string($nome) ? trim($nome) : '';
        $email = is_string($email) ? strtolower(trim($email)) : '';
        if ($nome === '' || strlen($nome) > 120 || strlen($email) > 254
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            throw new InvalidArgumentException('Confira nome, e-mail e senha (8 a 72 caracteres).');
        }

        $usuario = new ClassUsuario();
        $usuario->setNome($nome);
        $usuario->setEmail($email);

        $usuarioDAO = new ClassUsuarioDAO();
        return $usuarioDAO->cadastrar($usuario, password_hash($password, PASSWORD_DEFAULT));
    }

    public function autenticarUsuario($email, $password) {
        $email = is_string($email) ? strtolower(trim($email)) : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password)) {
            return null;
        }

        $usuarioDAO = new ClassUsuarioDAO();
        $usuario = $usuarioDAO->buscarCredenciais($email);
        if (!$usuario || !is_string($usuario['password_hash'])
            || !password_verify($password, $usuario['password_hash'])) {
            return null;
        }
        return $usuario;
    }

    public function buscarUsuario($id) {
        $usuarioDAO = new ClassUsuarioDAO();
        return $usuarioDAO->buscarUsuario($id);
    }

    public function listarUsuarios($termo = '', $limit = 50, $offset = 0) {
        $usuarioDAO = new ClassUsuarioDAO();
        return $usuarioDAO->listarUsuarios($termo, $limit, $offset);
    }

    public function contarUsuarios($termo = '') {
        $usuarioDAO = new ClassUsuarioDAO();
        return $usuarioDAO->contarUsuarios($termo);
    }

    public function editarUsuario($id, $nome, $email) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        $nome = is_string($nome) ? trim($nome) : '';
        $email = is_string($email) ? strtolower(trim($email)) : '';
        if ($id === false || $id < 1 || $nome === '' || strlen($nome) > 120
            || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Confira o nome e o e-mail do usuário.');
        }

        $usuario = new ClassUsuario();
        $usuario->setId($id);
        $usuario->setNome($nome);
        $usuario->setEmail($email);

        $usuarioDAO = new ClassUsuarioDAO();
        return $usuarioDAO->editarUsuario($usuario);
    }

    public function excluirUsuario($id) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id < 2) {
            throw new InvalidArgumentException('A conta administrativa não pode ser excluída.');
        }

        $usuarioDAO = new ClassUsuarioDAO();
        return $usuarioDAO->deletarUsuario($id);
    }
}