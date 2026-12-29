<?php

namespace App\Support;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;

/**
 * The admin sidebar. To add a page, add one line: label, route name, who sees it, and optionally
 * query parameters. A group with nothing to show is left out.
 */
class AdminMenu
{
    /** @return array<string, array<int, array{0: string, 1: string, 2: Permission|Role|array<int, Permission>, 3?: array<string, string>}>> */
    private static function items(): array
    {
        return [
            'Requests' => [
                ['Design requests', 'admin.requests.index', Permission::Requests],
                ['Enquiries', 'admin.enquiries.index', Permission::Enquiries],
            ],
            'Designers' => [
                ['My profile', 'admin.designers.index', Role::Designer],
                ['Profiles', 'admin.designers.index', Permission::Designs],
                ['My jobs', 'admin.requests.index', Role::Designer],
                ['My designs', 'admin.designs.index', Role::Designer],
                ['Designs', 'admin.designs.index', Permission::Designs],
            ],
            'Products' => [
                ['Catalogue', 'admin.catalogues.index', Permission::Catalogues],
                ['Digital catalogues', 'admin.digital-titles.index', Permission::Catalogues],
                ['Boxes', 'admin.boxes.index', Permission::Boxes],
                ['Categories', 'admin.categories.index', [Permission::Boxes, Permission::Designs, Permission::Catalogues]],
                ['Design types', 'admin.design-types.index', Permission::Catalogues],
            ],
            'Sales' => [
                ['Orders', 'admin.orders.index', Permission::Sales],
                ['Access', 'admin.access.index', Permission::Sales],
                ['Plans', 'admin.plans.index', Permission::Sales],
            ],
            'Website' => [
                ['Trending', 'admin.trending.index', Permission::Website],
                ['Reviews', 'admin.reviews.index', Permission::Website],
            ],
            'People' => [
                ['Customers', 'admin.users.index', Permission::People, ['group' => 'customers']],
                ['Designers', 'admin.users.index', Permission::People, ['group' => 'designers']],
                ['Team', 'admin.users.index', Role::Admin, ['group' => 'team']],
            ],
            'Settings' => [
                ['Features', 'admin.features.edit', Role::Admin],
                ['Payments', 'admin.payment-settings.edit', Role::Admin],
                ['Quote defaults', 'admin.quote-defaults.edit', Role::Admin],
                ['Outbox', 'admin.outbox.index', Role::Admin],
                ['Activity log', 'admin.activity', Role::Admin],
            ],
        ];
    }

    /** @return array<string, array<int, array{label: string, url: string, active: bool}>> */
    public static function for(User $user): array
    {
        $groups = array_map(fn (array $items) => array_values(array_map(
            fn (array $item) => [
                'label' => $item[0],
                'url' => route($item[1], $item[3] ?? []),
                'active' => self::isActive($item[1], $item[3] ?? []),
            ],
            array_filter($items, fn (array $item) => self::allows($user, $item[2])),
        )), self::items());

        return array_filter($groups);
    }

    private static function allows(User $user, Permission|Role|array $access): bool
    {
        return $access instanceof Role ? $user->hasRole($access) : $user->hasPermission(...(array_filter(is_array($access) ? $access : [$access])));
    }

    /** Also active on the pages below it, e.g. admin.boxes.edit for admin.boxes.index. */
    private static function isActive(string $route, array $parameters): bool
    {
        $section = preg_replace('/\.(index|edit)$/', '', $route);

        if (! request()->routeIs($section, "{$section}.*")) {
            return false;
        }

        // Account pages have no group in their address, so take it from the account or the role being added.
        $group = (request()->route('user')?->role ?? request()->enum('role', Role::class))?->group() ?? request()->query('group', 'customers');

        return ! isset($parameters['group']) || $parameters['group'] === $group;
    }
}
