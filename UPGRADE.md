### Upgrading to the Lunar fork

This fork renames the root namespace from `Kalnoy\Nestedset` to `Lunar\Nestedset`.
Update your imports accordingly, for example:

```php
// Before
use Kalnoy\Nestedset\NodeTrait;

// After
use Lunar\Nestedset\NodeTrait;
```

Replace the dependency `kalnoy/nestedset` with `lunarphp/nestedset` in your
`composer.json`. This fork requires Laravel 12 or 13 and PHP 8.3+.
