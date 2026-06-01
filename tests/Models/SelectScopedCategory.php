<?php

namespace Lunar\Nestedset\Tests\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Lunar\Nestedset\NodeTrait;

/**
 * Shares the `categories` table but applies a global scope that adds an extra
 * select column. This sets the query's columns, which used to break
 * QueryBuilder::getNodeData() positional destructuring (issue #513).
 */
class SelectScopedCategory extends Model
{
    use NodeTrait;

    protected $table = 'categories';

    public $timestamps = false;

    protected $fillable = ['name', 'parent_id'];

    protected static function booted(): void
    {
        static::addGlobalScope('with_extra_select', function (Builder $query) {
            // Mimic a scope that decorates rows with an extra attribute. This
            // sets the query's columns, which used to leak into
            // QueryBuilder::getNodeData() and corrupt the [$lft, $rgt] read.
            $query->addSelect('*')->selectRaw('1 as extra_attribute');
        });
    }

    public static function resetActionsPerformed(): void
    {
        static::$actionsPerformed = 0;
    }
}
