<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Base class for module seeders. Permissions and default role grants are declared in
 * config/permissions.php (applied here through `permissions:sync`); a module seeder adds
 * its menu rows. Register it in DatabaseSeeder.
 *
 * Menu node: ['title' => string, 'permission' => ?string, 'path' => ?string,
 *             'icon' => ?string, 'sort' => ?int, 'children' => list<node>]
 * A node without 'permission' is a group.
 */
abstract class ModuleSeeder extends Seeder
{
    public const GUARD = PermissionCatalog::GUARD;

    /** @return list<array<string, mixed>> */
    abstract protected function menus(): array;

    public function run(): void
    {
        PermissionCatalog::sync();

        $this->seedMenus($this->menus(), null);
    }

    /** @param  list<array<string, mixed>>  $nodes */
    private function seedMenus(array $nodes, ?int $parentId): void
    {
        foreach ($nodes as $i => $node) {
            $permission = $node['permission'] ?? null;

            // Title, place, order and icon are the client's once the row exists; path and permission stay the code's.
            $menu = Menu::query()->firstOrNew(['key' => $permission ?? 'group:'.Str::slug($node['title'])]);

            if (! $menu->exists) {
                $menu->fill([
                    'parent_id' => $parentId,
                    'title' => $node['title'],
                    'icon' => $node['icon'] ?? null,
                    'sort' => $node['sort'] ?? ($i + 1) * 10,
                ]);
            }

            $menu->fill(['permission_name' => $permission, 'path' => $node['path'] ?? null])->save();

            $this->seedMenus($node['children'] ?? [], $menu->id);
        }
    }
}
