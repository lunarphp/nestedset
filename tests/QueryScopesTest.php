<?php

namespace Lunar\Nestedset\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Lunar\Nestedset\NestedSet;
use Lunar\Nestedset\Tests\Models\Category;

/**
 * Covers public query scopes and node predicates that the main NodeTest suite
 * exercises only indirectly (or not at all).
 *
 * Seeded tree (id [lft, rgt]):
 *
 *   store (1) [1, 20]
 *     notebooks (2) [2, 7]
 *       apple (3) [3, 4]
 *       lenovo (4) [5, 6]
 *     mobile (5) [8, 19]
 *       nokia (6) [9, 10]
 *       samsung (7) [11, 14]
 *         galaxy (8) [12, 13]
 *       sony (9) [15, 16]
 *       lenovo (10) [17, 18]
 *   store_2 (11) [21, 22]
 */
class QueryScopesTest extends TestCase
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

        DB::table('categories')->insert(include __DIR__.'/data/categories.php');

        $this->resetAutoIncrement('categories');

        Category::resetActionsPerformed();
    }

    protected function findCategory(string $name): Category
    {
        return Category::whereName($name)->first();
    }

    protected function assertTreeNotBroken(): void
    {
        $this->assertFalse(Category::isBroken());
    }

    // ---- Leaf scopes ----------------------------------------------------

    public function test_where_is_leaf_returns_only_leaves(): void
    {
        $names = Category::whereIsLeaf()->pluck('name')->all();

        sort($names);

        $this->assertSame(
            ['apple', 'galaxy', 'lenovo', 'lenovo', 'nokia', 'sony', 'store_2'],
            $names
        );
    }

    public function test_leaves_returns_leaf_collection(): void
    {
        $this->assertCount(7, Category::leaves());
    }

    // ---- Parent / children scopes --------------------------------------

    public function test_has_parent_excludes_root_nodes(): void
    {
        // Every node except the two roots (store, store_2) has a parent.
        $this->assertEquals(9, Category::hasParent()->count());
    }

    public function test_has_children_returns_only_branch_nodes(): void
    {
        // store, notebooks, mobile and samsung have children.
        $this->assertEquals(4, Category::hasChildren()->count());
    }

    // ---- Next / prev across subtree boundaries -------------------------

    public function test_get_next_node_crosses_subtree_boundary(): void
    {
        // galaxy has no next sibling, so the next node is its uncle "sony".
        $next = $this->findCategory('galaxy')->getNextNode();

        $this->assertEquals('sony', $next->name);
    }

    public function test_get_prev_node_crosses_subtree_boundary(): void
    {
        // The node immediately before galaxy is its parent "samsung".
        $prev = $this->findCategory('galaxy')->getPrevNode();

        $this->assertEquals('samsung', $prev->name);
    }

    // ---- Inclusive descendant / ancestor queries -----------------------

    public function test_descendants_of_excludes_self(): void
    {
        $this->assertCount(5, Category::descendantsOf($this->findCategory('mobile')->id));
    }

    public function test_descendants_and_self_includes_node(): void
    {
        $this->assertCount(6, Category::descendantsAndSelf($this->findCategory('mobile')->id));
    }

    public function test_ancestors_and_self_includes_node(): void
    {
        // galaxy's ancestors are store > mobile > samsung, plus galaxy itself.
        $this->assertCount(4, Category::ancestorsAndSelf($this->findCategory('galaxy')->id));
    }

    public function test_where_not_descendant_of_excludes_subtree(): void
    {
        // 11 nodes minus mobile's 5 descendants (mobile itself is not a
        // descendant, so it stays).
        $this->assertEquals(6, Category::whereNotDescendantOf($this->findCategory('mobile')->id)->count());
    }

    public function test_or_where_descendant_of_unions_subtrees(): void
    {
        $count = Category::whereDescendantOf($this->findCategory('notebooks')->id)
            ->orWhereDescendantOf($this->findCategory('mobile')->id)
            ->count();

        // notebooks has 2 descendants, mobile has 5.
        $this->assertEquals(7, $count);
    }

    // ---- Inclusive predicates ------------------------------------------

    public function test_is_self_or_descendant_of(): void
    {
        $mobile = $this->findCategory('mobile');
        $galaxy = $this->findCategory('galaxy');

        $this->assertTrue($galaxy->isSelfOrDescendantOf($mobile));
        $this->assertTrue($galaxy->isSelfOrDescendantOf($galaxy));
        $this->assertFalse($mobile->isSelfOrDescendantOf($galaxy));
    }

    public function test_is_self_or_ancestor_of(): void
    {
        $mobile = $this->findCategory('mobile');
        $galaxy = $this->findCategory('galaxy');

        $this->assertTrue($mobile->isSelfOrAncestorOf($galaxy));
        $this->assertTrue($mobile->isSelfOrAncestorOf($mobile));
        $this->assertFalse($galaxy->isSelfOrAncestorOf($mobile));
    }

    // ---- Misc helpers ---------------------------------------------------

    public function test_get_bounds_returns_lft_and_rgt(): void
    {
        $this->assertEquals([3, 4], $this->findCategory('apple')->getBounds());
    }

    public function test_prepend_to_node_inserts_as_first_child(): void
    {
        $mobile = $this->findCategory('mobile');

        $node = new Category(['name' => 'huawei']);
        $node->prependToNode($mobile)->save();

        $this->assertTrue($node->isChildOf($mobile));
        $this->assertEquals($mobile->getLft() + 1, $node->getLft());
        $this->assertTreeNotBroken();
    }
}
