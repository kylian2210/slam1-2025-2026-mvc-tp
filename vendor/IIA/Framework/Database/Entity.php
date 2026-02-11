<?php

namespace IIA\Framework\Database;

class Entity
{
    protected Database $database;
    protected string $table;
    protected int $id;

    public function __construct(Database $database)
    {
        $this->database = $database;

        // Définir le nom de la table par défaut si non défini
        if (!isset($this->table)) {
            $this->table = $this->getDefaultTableName();
        }
    }

    /**
     * Génère un    nom de table par défaut à partir du nom de la classe
     * Ex: Post -> post, PostComment -> post_comment
     */

    private function getDefaultTableName(): string
    {
        $className = (new \ReflectionClass($this))->getShortName();

        // Convertir PascalCase en snake_case
        $tableName = preg_replace('/([a-z])([A-Z])/', '$1_$2', $className);

        return strtolower($tableName);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    /**
     * Récupère un objet par son id
     */

    public function getOne(int $id): ?self
    {
        $query = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->database->getPDO()->prepare($query);
        $stmt->execute(['id' => $id]);
        $stmt->setFetchMode(\PDO::FETCH_CLASS, static::class, [$this->database]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function getAll(array $conditions = [], array $orderBy = [], ?int $limit = null): array
    {
        $query = "SELECT * FROM {$this->table}";
        $params = [];

        // Construction de la clause WHERE
        if (!empty($conditions)) {
            $whereClauses = [];
            foreach ($conditions as $field => $value) {
                if (is_array($value)) {
                    // Support des opérateurs: ['field' => ['>', 100]]
                    $operator = $value[0];
                    $val = $value[1];
                    $whereClauses[] = "$field $operator :$field";
                    $params[$field] = $val;
                } else {

                    $whereClauses[] = "$field = :$field";
                    $params[$field] = $value;
                }
            }
            $query .= " WHERE " . implode(" AND ", $whereClauses);
        }

        // Construction de la clause ORDER BY
        if (!empty($orderBy)) {
            $orderClauses = [];
            foreach ($orderBy as $field => $direction) {
                $direction = strtoupper($direction);
                if (in_array($direction, ['ASC', 'DESC'])) {
                    $orderClauses[] = "$field $direction";
                }
            }
            if (!empty($orderClauses)) {
                $query .= " ORDER BY " . implode(", ", $orderClauses);
            }
        }

        // Ajout de la limite
        if ($limit !== null) {
            $query .= " LIMIT :limit";
        }

        $stmt = $this->database->getPDO()->prepare($query);


        foreach ($params as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }

        if ($limit !== null) {
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        }

        $stmt->execute();
        $stmt->setFetchMode(\PDO::FETCH_CLASS, static::class, [$this->database]);

        return $stmt->fetchAll() ?: [];
    }


    public function delete(): bool
    {
        if ($this->id === null) {
            throw new \Exception("Impossible de supprimer un objet sans identifiant");
        }

        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->database->getPDO()->prepare($query);

        return $stmt->execute(['id' => $this->id]);
    }

    /**
     * inserer l'objet dans la bdd
     */
    private function insert(): bool
    {
        $properties = $this->getProperties();
        $fields = array_keys($properties);
        $placeholders = array_map(fn($field) => ":$field", $fields);

        $query = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ")
                  VALUES (" . implode(', ', $placeholders) . ")";

        $stmt = $this->database->getPDO()->prepare($query);
        $result = $stmt->execute($properties);

        if ($result) {
            $this->id = (int)$this->database->getPDO()->lastInsertId();
        }

        return $result;
    }
    /**
     * mettre a jour l'ojet dans la bdd
     */

    private function update(): bool

    {
        $properties = $this->getProperties();
        $setClauses = array_map(fn($field) => "$field = :$field", array_keys($properties));

        $query = "UPDATE {$this->table} SET " . implode(', ', $setClauses) . " WHERE id = :id";

        $stmt = $this->database->getPDO()->prepare($query);
        $properties['id'] = $this->id;

        return $stmt->execute($properties);
    }

    public function __get(string $key)
    {
        $method = 'get' . ucfirst($key);
        return $this->$method();
    }
}