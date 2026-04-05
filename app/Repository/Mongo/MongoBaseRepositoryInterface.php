<?php

declare(strict_types=1);


namespace App\Repository\Mongo;

/**
 * Interface MongoBaseRepositoryInterface.
 */
interface MongoBaseRepositoryInterface
{
    public function create(array $attributes): mixed;

    public function all(): mixed;

    public function updateOrCreate(array $searchAttributes, array $changeAttributes);

    public function insertOrIgnore(array $attributes): mixed;

    public function insert(array $attributes): mixed;

    public function insertGetId(array $attributes): mixed;

    public function find(int $id): mixed;

    public function findTrashed(int $id): mixed;

    public function delete(int $id): mixed;

    public function first(): mixed;

    public function firstWhere(array $params): mixed;

    public function last(): mixed;

    public function findWhere(array $conditions);

    public function findWhereWith(array $conditions, array $relations): mixed;

    public function updateById(int $id, array $attributes);

    public function updateWhere(array $params, array $data);

    public function getTableName();

    public function firstWhereWith(array $params, array $relations);

    /**
     * @param array $params Contains variable query arguments
     * @return bool
     */
    public function whereExists(array $params): bool;

    public function forcedDelete(int $id): int;
}
