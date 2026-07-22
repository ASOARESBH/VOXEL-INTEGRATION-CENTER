<?php

namespace Voxel\IntegrationCenter\Core;

/**
 * QueryBuilder — Construtor de queries SQL simples
 * 
 * Fornece interface fluente para construir queries SELECT
 * com suporte a WHERE, ORDER BY, LIMIT, etc.
 */
class QueryBuilder
{
    private string $table;
    private array $wheres = [];
    private array $bindings = [];
    private array $selects = ['*'];
    private string $orderBy = '';
    private int $limit = 0;
    private int $offset = 0;

    /**
     * Construtor
     * 
     * @param string $table Nome da tabela
     */
    public function __construct(string $table)
    {
        $this->table = $table;
    }

    /**
     * Definir colunas a selecionar
     * 
     * @param array $columns Colunas
     * @return self
     */
    public function select(array $columns): self
    {
        $this->selects = $columns;

        return $this;
    }

    /**
     * Adicionar cláusula WHERE
     * 
     * @param string $column Coluna
     * @param string $operator Operador (=, !=, >, <, >=, <=, LIKE, IN, etc)
     * @param mixed $value Valor
     * @return self
     */
    public function where(string $column, string $operator = '=', $value = null): self
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->wheres[] = "{$column} {$operator} ?";
        $this->bindings[] = $value;

        return $this;
    }

    /**
     * Adicionar cláusula WHERE NULL
     * 
     * @param string $column Coluna
     * @return self
     */
    public function whereNull(string $column): self
    {
        $this->wheres[] = "{$column} IS NULL";

        return $this;
    }

    /**
     * Adicionar cláusula WHERE NOT NULL
     * 
     * @param string $column Coluna
     * @return self
     */
    public function whereNotNull(string $column): self
    {
        $this->wheres[] = "{$column} IS NOT NULL";

        return $this;
    }

    /**
     * Adicionar cláusula ORDER BY
     * 
     * @param string $column Coluna
     * @param string $direction Direção (ASC, DESC)
     * @return self
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderBy = "{$column} {$direction}";

        return $this;
    }

    /**
     * Adicionar cláusula LIMIT
     * 
     * @param int $limit Limite
     * @return self
     */
    public function limit(int $limit): self
    {
        $this->limit = $limit;

        return $this;
    }

    /**
     * Adicionar cláusula OFFSET
     * 
     * @param int $offset Offset
     * @return self
     */
    public function offset(int $offset): self
    {
        $this->offset = $offset;

        return $this;
    }

    /**
     * Executar query e retornar primeiro resultado
     * 
     * @return object|null
     */
    public function first(): ?object
    {
        $sql = $this->buildSelectSql();

        return \DB::selectOne($sql, $this->bindings);
    }

    /**
     * Executar query e retornar todos os resultados
     * 
     * @return array
     */
    public function get(): array
    {
        $sql = $this->buildSelectSql();

        return \DB::select($sql, $this->bindings);
    }

    /**
     * Contar registros
     * 
     * @return int
     */
    public function count(): int
    {
        $sql = sprintf('SELECT COUNT(*) as count FROM %s', $this->table);

        if (!empty($this->wheres)) {
            $sql .= ' WHERE ' . implode(' AND ', $this->wheres);
        }

        $result = \DB::selectOne($sql, $this->bindings);

        return $result->count ?? 0;
    }

    /**
     * Construir SQL SELECT
     * 
     * @return string
     */
    private function buildSelectSql(): string
    {
        $sql = sprintf(
            'SELECT %s FROM %s',
            implode(', ', $this->selects),
            $this->table
        );

        if (!empty($this->wheres)) {
            $sql .= ' WHERE ' . implode(' AND ', $this->wheres);
        }

        if (!empty($this->orderBy)) {
            $sql .= " ORDER BY {$this->orderBy}";
        }

        if ($this->limit > 0) {
            $sql .= " LIMIT {$this->limit}";
        }

        if ($this->offset > 0) {
            $sql .= " OFFSET {$this->offset}";
        }

        return $sql;
    }
}
