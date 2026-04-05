<?php

declare(strict_types=1);

namespace App\Repository\Mongo\Eloquent;

use App\Repository\Mongo\MongoBaseRepositoryInterface;

abstract class MongoBaseRepository implements MongoBaseRepositoryInterface
{
    public mixed $model;

    /** BaseRepository constructor. */
    public function __construct(mixed $model)
    {
        $this->model = $model;
    }

    public function create(array $attributes): mixed
    {
        return $this->model->create($attributes);
    }

    public function updateOrCreate(array $searchAttributes, array $changeAttributes): mixed
    {
        return $this->model->updateOrCreate($searchAttributes, $changeAttributes);
    }

    public function insertOrIgnore(array $attributes): mixed
    {
        return $this->model->insertOrIgnore($attributes);
    }

    public function insert(array $attributes): mixed
    {
        return $this->model->insert($attributes);
    }

    public function insertGetId(array $attributes): mixed
    {
        return $this->model->insertGetId($attributes);
    }

    public function find(int $id): mixed
    {
        return $this->model->find($id);
    }

    public function findTrashed(int $id): mixed
    {
        return $this->model->onlyTrashed()->find($id);
    }

    public function all(): mixed
    {
        return $this->model->all();
    }

    public function delete(int $id): mixed
    {
        return $this->model->findOrFail($id)->delete();
    }

    /**
     * @param array $params Contains variable query arguments
     * @return mixed
     */
    public function deleteWhere(array $params): mixed
    {
        return $this->model->where($params)->delete();
    }

    public function updateById(int $id, array $attributes): mixed
    {
        return $this->model->findOrFail($id)->update($attributes);
    }

    public function updateWhere(array $params, array $data): void
    {
        $this->model->where($params)->update($data);
    }

    public function first(): mixed
    {
        return $this->model->first();
    }

    public function firstWhere(array $params): mixed
    {
        return $this->model->where($params)->first();
    }

    public function last(): mixed
    {
        return $this->model->orderByDesc('id')->first();
    }

    public function findWhere(array $conditions): mixed
    {
        return $this->model->where($conditions)->get();
    }

    public function findWhereWith(array $conditions, array $relations): mixed
    {
        return $this->model->where($conditions)->with($relations)->get();
    }

    public function getTableName()
    {
        return $this->model->getTable();
    }

    public function filter(?array $relations = null, ?string $orderByField = null)
    {
        $query = $this->model->query();

        if ($relations) {
            $query->with($relations);
        }
        if ($orderByField) {
            $query->orderBy($orderByField);
        }

        return $query->get();
    }

    public function firstWhereWith(array $params, array $relations)
    {
        return $this->model->where($params)->with($relations)->first();
    }

    /**
     * @param array $params Contains variable query arguments
     * @return bool
     */
    public function whereExists(array $params): bool
    {
        return $this->model->where($params)->exists();
    }

    public function forcedDelete(int $id): int
    {
        return $this->model->find($id)->forceDelete();
    }
}
