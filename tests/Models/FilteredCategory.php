<?php

namespace Lunar\Nestedset\Tests\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Lunar\Nestedset\NodeTrait;

/**
 * Shares the `categories` table but applies a global scope that hides the
 * "mobile" node. Its children then appear orphaned to the integrity checks,
 * and it goes missing from depth calculations — unless the scope is removed.
 */
class FilteredCategory extends Model
{
    use NodeTrait;

    protected $table = 'categories';

    public $timestamps = false;

    protected $fillable = ['name', 'parent_id'];

    protected static function booted(): void
    {
        static::addGlobalScope('hide_mobile', function (Builder $query) {
            $query->where('name', '!=', 'mobile');
        });
    }

    public static function resetActionsPerformed(): void
    {
        static::$actionsPerformed = 0;
    }
}
