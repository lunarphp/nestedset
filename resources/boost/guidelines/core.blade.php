## Nested Set (lunarphp/nestedset)

Store and query hierarchical data (menus, categories, org charts) in a relational
table using the Nested Set Model. Reads (ancestors, descendants, subtrees) are very
fast; writes renumber the tree and are comparatively expensive — best for trees that
change rarely. Use a transaction-capable engine (InnoDB / PostgreSQL).

### Critical rules

- Structural changes are **deferred until `save()`**. Wrap any move/insert in a DB
  transaction yourself — one is **not** started automatically.
- **Never** delete nodes with a query builder (`Model::where(...)->delete()`) — it
  corrupts the tree. Always delete the model instance: `$node->delete()` (descendants
  cascade).
- With scoped trees, custom/static queries **must** go through `Model::scoped([...])`,
  or you will read/write nodes from other scopes.

### Schema & model

Add the columns in a migration, then add the trait to the model.

@verbatim
<code-snippet name="Migration columns" lang="php">
Schema::create('categories', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->nestedSet(); // adds _lft, _rgt, parent_id
});

// To drop them:
Schema::table('categories', fn (Blueprint $table) => $table->dropNestedSet());
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Model" lang="php">
use Illuminate\Database\Eloquent\Model;
use Lunar\Nestedset\NodeTrait;

class Category extends Model
{
    use NodeTrait;
}
</code-snippet>
@endverbatim

The trait adds the `parent`, `children`, `ancestors`, and `descendants` relations
(all eager-loadable).

### Inserting & moving nodes

@verbatim
<code-snippet name="Create and move nodes (wrap in a transaction)" lang="php">
DB::transaction(function () use ($parent, $neighbor) {
    // Root (no parent) — appended to the end of the tree
    Category::create(['name' => 'Root']);

    // Child of $parent
    Category::create(['name' => 'Child'], $parent);     // static helper
    $node->appendToNode($parent)->save();               // deferred, last child
    $node->prependToNode($parent)->save();              // deferred, first child
    $parent->appendNode($node);                          // implicit save

    // As a sibling of $neighbor
    $node->afterNode($neighbor)->save();
    $node->beforeNode($neighbor)->save();
    $node->insertAfterNode($neighbor);                   // implicit save

    // As a root
    $node->saveAsRoot();

    // A successful save() does not guarantee the node moved:
    if ($node->save()) {
        $moved = $node->hasMoved();
    }
});
</code-snippet>
@endverbatim

Build or restructure whole trees from arrays with `Category::create([... 'children' => [...]])`,
`Category::rebuildTree($data, $delete)`, or `Category::rebuildSubtree($root, $data)`.

### Retrieving nodes

@verbatim
<code-snippet name="Querying the tree" lang="php">
// Ancestors / descendants of a key (use defaultOrder() for hierarchical order)
Category::defaultOrder()->ancestorsOf($id);     // also ancestorsAndSelf($id)
Category::descendantsOf($id);                    // also descendantsAndSelf($id)

// Depth and ordering
Category::withDepth()->find($id)->depth;         // root = 0
Category::defaultOrder()->get();                 // hierarchical order (reversed() to flip)
$node->up(); $node->down(2);                      // shift among siblings

// Constraints
Category::whereDescendantOf($node)->get();       // also whereAncestorOf, whereIsRoot, whereIsLeaf
Category::whereDescendantOrSelf($node)->get();

// Siblings
$node->getSiblings();
$node->getNextSibling();
$node->getPrevSiblings();

// Build an in-memory tree (fills parent/children on each node)
$tree = Category::get()->toTree();               // or ->toFlatTree()
$subtree = Category::descendantsAndSelf($rootId)->toTree()->first();
</code-snippet>
@endverbatim

### Deleting

@verbatim
<code-snippet name="Delete a node (and its descendants)" lang="php">
$node->delete();                       // descendants are deleted too
// Category::where('id', $id)->delete(); // DON'T — corrupts the tree
</code-snippet>
@endverbatim

`SoftDeletes` is supported.

### Scoping (multiple trees in one table)

When one table holds several independent trees (e.g. `MenuItem` keyed by `menu_id`),
declare the scope attributes and always query through `scoped()`.

@verbatim
<code-snippet name="Scoped trees" lang="php">
class MenuItem extends Model
{
    use NodeTrait;

    protected function getScopeAttributes(): array
    {
        return ['menu_id'];
    }
}

MenuItem::scoped(['menu_id' => 5])->withDepth()->get();   // OK
MenuItem::scoped(['menu_id' => 5])->fixTree();            // OK
MenuItem::descendantsOf($id)->get();                      // WRONG — leaks other scopes

// Queries from a loaded instance are scoped automatically:
MenuItem::findOrFail($id)->siblings()->get();             // OK
</code-snippet>
@endverbatim

### Checking & fixing consistency

@verbatim
<code-snippet name="Consistency" lang="php">
Category::isBroken();        // bool
Category::countErrors();     // ['oddness', 'duplicates', 'wrong_parent', 'missing_parent']
Category::fixTree();         // rebuild _lft/_rgt from parent_id (fixSubtree($root) to constrain)
</code-snippet>
@endverbatim
