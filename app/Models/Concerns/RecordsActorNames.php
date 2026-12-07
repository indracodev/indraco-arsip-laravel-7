<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * History rows keep the actor's name as it was when they acted (owner 2026-12-07): renaming a
 * shared account after a staff change must not rewrite who did the earlier work. The using model
 * declares `ACTOR_NAMES` (id column => name column); the name is copied from the account whenever
 * that id is set or changed, and never touched afterwards.
 */
trait RecordsActorNames
{
    protected static function bootRecordsActorNames(): void
    {
        static::saving(function (Model $model): void {
            foreach (static::ACTOR_NAMES as $idColumn => $nameColumn) {
                $id = $model->getAttribute($idColumn);
                if ($id !== null && ($model->isDirty($idColumn) || $model->getAttribute($nameColumn) === null)) {
                    $model->setAttribute($nameColumn, User::query()->whereKey($id)->value('name'));
                }
            }
        });
    }
}
