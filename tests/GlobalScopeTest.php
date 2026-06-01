<?php

namespace Lunar\Nestedset\Tests;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Lunar\Nestedset\NestedSet;
use Lunar\Nestedset\QueryBuilder;
use Lunar\Nestedset\Tests\Models\Category;
use Lunar\Nestedset\Tests\Models\FilteredCategory;
use Lunar\Nestedset\Tests\Models\SelectScopedCategory;
use ReflectionMethod;

class GlobalScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('categories');

        Schema::create('categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->softDeletes();
            NestedSet::columns($table);
        });

        $data = include __DIR__.'/data/categories.php';

        DB::table('categories')->insert($data);

        $this->resetAutoIncrement('categories');

        Category::resetActionsPerformed();
        SelectScopedCategory::resetActionsPerformed();
        FilteredCategory::resetActionsPerformed();
    }

    protected function assertTreeNotBroken(string $table = 'categories'): void
    {
        $this->assertFalse(Category::isBroken(), "The tree structure of $table is broken!");
    }

    // ---------------------------------------------------------------------
    // #595 — columnPatch must render a zero offset as "+0", not concatenate it.
    // ---------------------------------------------------------------------

    public function test_column_patch_renders_zero_height_as_addition(): void
    {
        $sql = $this->invokeColumnPatch('"_lft"', ['height' => 0, 'cut' => 5]);

        $this->assertStringContainsString('+0', $sql);
        $this->assertStringNotContainsString('"_lft"0', $sql);
    }

    public function test_column_patch_renders_zero_distance_as_addition(): void
    {
        $sql = $this->invokeColumnPatch('"_lft"', [
            'distance' => 0,
            'height' => 0,
            'lft' => 1,
            'rgt' => 2,
            'from' => 1,
            'to' => 2,
        ]);

        $this->assertStringContainsString('+0', $sql);
        $this->assertStringNotContainsString('"_lft"0', $sql);
    }

    private function invokeColumnPatch(string $col, array $params): string
    {
        $builder = Category::query();

        $method = new ReflectionMethod(QueryBuilder::class, 'columnPatch');
        $method->setAccessible(true);

        $expression = $method->invoke($builder, $col, $params);

        return (string) $expression->getValue($builder->getQuery()->getGrammar());
    }

    // ---------------------------------------------------------------------
    // #513 — moving a node must not break when a global scope adds columns.
    // ---------------------------------------------------------------------

    public function test_node_data_is_robust_against_select_adding_global_scope(): void
    {
        // getNodeData must return only lft/rgt, in order, regardless of the
        // extra column the global scope selects.
        $data = (new SelectScopedCategory)
            ->newNestedSetQuery()
            ->getNodeData(3);

        $this->assertSame(['_lft', '_rgt'], array_keys($data));
        $this->assertEquals([3, 4], array_values($data));
    }

    public function test_moving_node_with_select_adding_global_scope(): void
    {
        // "apple" (3) has a next sibling "lenovo" (4); moving it down used to
        // throw a TypeError from "$rgt - $lft" because getNodeData returned the
        // scope's extra column in the lft/rgt positions.
        $node = SelectScopedCategory::query()->findOrFail(3);

        $this->assertTrue($node->down());

        $this->assertTreeNotBroken();
        $this->assertEquals(5, $node->fresh()->getLft());
    }

    // ---------------------------------------------------------------------
    // #536 — tree checks/fixes accept a callback to customise the query.
    // ---------------------------------------------------------------------

    public function test_is_broken_is_disrupted_by_an_interfering_global_scope(): void
    {
        // The integrity checks self-join the table, so an unqualified column in
        // a global scope becomes ambiguous and the check cannot run at all.
        $this->expectException(QueryException::class);

        FilteredCategory::isBroken();
    }

    public function test_is_broken_callback_can_drop_global_scope(): void
    {
        $this->assertFalse(FilteredCategory::isBroken(function ($query) {
            $query->withoutGlobalScopes();
        }));
    }

    public function test_count_errors_callback_can_drop_global_scope(): void
    {
        $errors = FilteredCategory::countErrors(function ($query) {
            $query->withoutGlobalScopes();
        });

        $this->assertSame(0, array_sum($errors));
    }

    public function test_get_total_errors_callback_can_drop_global_scope(): void
    {
        $total = FilteredCategory::getTotalErrors(function ($query) {
            $query->withoutGlobalScopes();
        });

        $this->assertSame(0, $total);
    }

    public function test_fix_subtree_callback_can_drop_global_scope(): void
    {
        $root = FilteredCategory::withoutGlobalScopes()->findOrFail(1);

        $changed = FilteredCategory::fixSubtree($root, function ($query) {
            $query->withoutGlobalScopes();
        });

        $this->assertSame(0, $changed);
        $this->assertTreeNotBroken();
    }

    public function test_fix_tree_callback_can_drop_global_scope(): void
    {
        // With the scope active, fixTree only sees a partial tree and would
        // "repair" perfectly valid nodes. Dropping the scope leaves it intact.
        $changed = FilteredCategory::fixTree(null, function ($query) {
            $query->withoutGlobalScopes();
        });

        $this->assertSame(0, $changed);
        $this->assertTreeNotBroken();
    }

    // ---------------------------------------------------------------------
    // #300 — withDepth honours global scopes removed from the outer query.
    // ---------------------------------------------------------------------

    public function test_with_depth_uses_global_scope_by_default(): void
    {
        // "galaxy" (8) sits under store > mobile > samsung. With "mobile"
        // hidden, the depth subquery counts one fewer ancestor.
        $node = FilteredCategory::withDepth()->findOrFail(8);

        $this->assertEquals(2, $node->depth);
    }

    public function test_with_depth_respects_removed_global_scopes(): void
    {
        // Removing the scope on the outer query must also remove it from the
        // depth subquery, so the hidden ancestor is counted again.
        $node = FilteredCategory::withoutGlobalScopes()
            ->withDepth()
            ->findOrFail(8);

        $this->assertEquals(3, $node->depth);
    }
}
