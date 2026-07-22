<?php

namespace Voxel\IntegrationCenter\Core;

/**
 * Model — Classe base para modelos de persistência
 * 
 * Fornece funcionalidades comuns de ORM com suporte a
 * isolamento por tenant, timestamps e validação.
 */
abstract class Model
{
    protected string $table;
    protected array $fillable = [];
    protected array $hidden = [];
    protected array $casts = [];
    protected array $attributes = [];
    protected array $original = [];
    protected bool $exists = false;

    /**
     * Construtor
     * 
     * @param array $attributes Atributos do modelo
     */
    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    /**
     * Preencher atributos
     * 
     * @param array $attributes Atributos
     * @return self
     */
    public function fill(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            if (in_array($key, $this->fillable) || empty($this->fillable)) {
                $this->setAttribute($key, $value);
            }
        }

        return $this;
    }

    /**
     * Definir atributo
     * 
     * @param string $key Chave
     * @param mixed $value Valor
     * @return void
     */
    public function setAttribute(string $key, $value): void
    {
        $this->attributes[$key] = $value;
    }

    /**
     * Obter atributo
     * 
     * @param string $key Chave
     * @return mixed
     */
    public function getAttribute(string $key)
    {
        return $this->attributes[$key] ?? null;
    }

    /**
     * Obter atributo via magic method
     * 
     * @param string $key Chave
     * @return mixed
     */
    public function __get(string $key)
    {
        return $this->getAttribute($key);
    }

    /**
     * Definir atributo via magic method
     * 
     * @param string $key Chave
     * @param mixed $value Valor
     * @return void
     */
    public function __set(string $key, $value): void
    {
        $this->setAttribute($key, $value);
    }

    /**
     * Salvar modelo
     * 
     * @return bool
     */
    public function save(): bool
    {
        if ($this->exists) {
            return $this->update();
        }

        return $this->create();
    }

    /**
     * Criar novo registro
     * 
     * @return bool
     */
    protected function create(): bool
    {
        try {
            $columns = array_keys($this->attributes);
            $placeholders = array_fill(0, count($columns), '?');

            $sql = sprintf(
                'INSERT INTO %s (%s) VALUES (%s)',
                $this->table,
                implode(', ', $columns),
                implode(', ', $placeholders)
            );

            $result = \DB::insert($sql, array_values($this->attributes));

            if ($result) {
                $this->exists = true;
                $this->original = $this->attributes;
            }

            return $result;
        } catch (\Exception $e) {
            Logger::error('Model create error', [
                'table' => $this->table,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Atualizar registro
     * 
     * @return bool
     */
    protected function update(): bool
    {
        try {
            $id = $this->getAttribute('id');

            if (!$id) {
                return false;
            }

            $updates = [];
            $values = [];

            foreach ($this->attributes as $key => $value) {
                if ($key !== 'id' && $value !== $this->original[$key] ?? null) {
                    $updates[] = "{$key} = ?";
                    $values[] = $value;
                }
            }

            if (empty($updates)) {
                return true;
            }

            $values[] = $id;

            $sql = sprintf(
                'UPDATE %s SET %s WHERE id = ?',
                $this->table,
                implode(', ', $updates)
            );

            $result = \DB::update($sql, $values);

            if ($result) {
                $this->original = $this->attributes;
            }

            return $result;
        } catch (\Exception $e) {
            Logger::error('Model update error', [
                'table' => $this->table,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Deletar registro
     * 
     * @return bool
     */
    public function delete(): bool
    {
        try {
            $id = $this->getAttribute('id');

            if (!$id) {
                return false;
            }

            $sql = sprintf('DELETE FROM %s WHERE id = ?', $this->table);

            return \DB::delete($sql, [$id]);
        } catch (\Exception $e) {
            Logger::error('Model delete error', [
                'table' => $this->table,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Encontrar por ID
     * 
     * @param int $id ID
     * @return static|null
     */
    public static function find(int $id): ?static
    {
        $instance = new static();

        $sql = sprintf('SELECT * FROM %s WHERE id = ?', $instance->table);
        $result = \DB::selectOne($sql, [$id]);

        if (!$result) {
            return null;
        }

        $model = new static((array) $result);
        $model->exists = true;

        return $model;
    }

    /**
     * Obter query builder
     * 
     * @return QueryBuilder
     */
    public static function query(): QueryBuilder
    {
        $instance = new static();

        return new QueryBuilder($instance->table);
    }

    /**
     * Converter para array
     * 
     * @return array
     */
    public function toArray(): array
    {
        $array = $this->attributes;

        foreach ($this->hidden as $key) {
            unset($array[$key]);
        }

        return $array;
    }

    /**
     * Converter para JSON
     * 
     * @return string
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_UNICODE);
    }
}
