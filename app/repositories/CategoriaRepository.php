<?php

namespace app\repositories;

use app\database\ConnectionFactory;
use app\models\Categoria;
use PDO;

class CategoriaRepository
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    /**
     * Listar todas as categorias cadastradas
     */
    public function listarTodas(): array
    {
        $stmt = $this->conn->query("SELECT * FROM categoria ORDER BY id_categoria");

        return array_map(
            fn(array $linha) => $this->mapear($linha),
            $stmt->fetchAll()
        );
    }

    /**
     * Buscar categoria por ID
     */
    public function buscarPorId(int $id): ?Categoria
    {
        $sql = "SELECT * FROM categoria WHERE id_categoria = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $resultado = $stmt->fetch();
        return $resultado ? $this->mapear($resultado) : null;
    }

    /**
     * Monta o objeto Categoria a partir de uma linha da tabela.
     */
    private function mapear(array $linha): Categoria
    {
        return new Categoria((int)$linha['id_categoria'], $linha['nome']);
    }
}
