<?php

namespace App\Libraries;

/**
 * Which Personnel Management categories (the Drivers / Janitors / … tabs)
 * each role may see and manage. One definition, used by AuthFilter (route
 * access), PersonnelController (add/edit/archive/view checks) and the
 * sidebar, so the three never disagree.
 */
class PersonnelScope
{
    /** Category key => its personnel page. Same keyword grouping as PersonnelController's tabs. */
    public const CATEGORY_ROUTES = [
        'drivers'      => 'personnel/drivers',
        'janitors'     => 'personnel/janitors',
        'carpentries'  => 'personnel/carpentries',
        'maintenance'  => 'personnel/maintenance',
        'construction' => 'personnel/construction-workers',
        'security'     => 'personnel/security',
    ];

    /** Roles limited to some categories. Roles not listed here see every category (or none, per AuthFilter). */
    private const ROLE_CATEGORIES = [
        'janitorial'        => ['janitors'],
        'personnel & tools' => ['maintenance', 'carpentries', 'construction'],
        'security'          => ['drivers', 'security', 'maintenance'],
    ];

    /** Personnel actions a scoped role needs besides its category pages; each one checks the record's category. */
    public const SCOPED_ACTION_PREFIXES = ['personnel/sync-mis', 'personnel/edit', 'personnel/delete', 'personnel/view', 'personnel/detail', 'personnel/mis-lookup'];

    /** Labels for the Category dropdown on the Personnel page, in display order. */
    private const CATEGORY_LABELS = [
        'drivers'      => 'Drivers',
        'janitors'     => 'Janitors',
        'carpentries'  => 'Carpentries Shop',
        'maintenance'  => 'Maintenance',
        'construction' => 'Construction Workers',
        'security'     => 'Security',
    ];

    /** Groups (the old Drivers / Janitors / ... tabs) this role may filter by: key => label. */
    public static function groupLabels(string $role): array
    {
        $allowed = self::categoriesFor($role);

        return array_filter(
            self::CATEGORY_LABELS,
            static fn($label, $key) => $allowed === null || in_array($key, $allowed, true),
            ARRAY_FILTER_USE_BOTH
        );
    }

    /**
     * Pages offered in the Category dropdown for this role: path => ['label', 'sub'].
     * 'sub' marks the Maintenance trades listed under Maintenance.
     */
    public static function menuFor(string $role): array
    {
        $allowed = self::categoriesFor($role);
        $menu    = $allowed === null ? ['personnel' => ['label' => 'All Personnel', 'sub' => false]] : [];

        foreach (self::CATEGORY_LABELS as $category => $label) {
            if ($allowed !== null && !in_array($category, $allowed, true)) {
                continue;
            }
            $menu[self::CATEGORY_ROUTES[$category]] = ['label' => $label, 'sub' => false];
            if ($category === 'maintenance') {
                foreach (self::MAINTENANCE_TRADES as $slug => [$tradeLabel]) {
                    $menu[self::CATEGORY_ROUTES[$category] . '/' . $slug] = ['label' => $tradeLabel, 'sub' => true];
                }
            }
        }

        return $menu;
    }

    /** Category keys the role may use, or null when it isn't limited to specific categories. */
    public static function categoriesFor(string $role): ?array
    {
        return self::ROLE_CATEGORIES[strtolower($role)] ?? null;
    }

    /**
     * Keywords that put a position into a category (case-insensitive, "contains").
     * Order matters: the first category that matches wins, so a position never
     * lands in two tabs. Covers the wording used by the FU MIS (e.g. "Carpentry
     * Staff", "Electrician", "Mason", "Welder") as well as the older names.
     */
    public const CATEGORY_KEYWORDS = [
        'drivers'      => ['driver'],
        'janitors'     => ['janitor', 'cleaning'],
        'carpentries'  => ['carpenter', 'carpentry'],
        'maintenance'  => ['maintenance', 'physical plant', 'plumb', 'electric', 'weld', 'paint', 'mechanic', 'aircon', 'technician', 'repair'],
        'construction' => ['construction', 'mason', 'labor', 'helper'],
        'security'     => ['security', 'guard'],
    ];

    /** Sub-tabs under Maintenance: slug => [label, keywords]. First match wins; anything else is "other". */
    public const MAINTENANCE_TRADES = [
        'electrician' => ['Electrician', ['electric']],
        'plumber'     => ['Plumber',     ['plumb']],
        'welder'      => ['Welder',      ['weld']],
        'painter'     => ['Painter',     ['paint']],
        'mechanic'    => ['Mechanic',    ['mechanic']],
        'technician'  => ['Technician',  ['technician', 'aircon', 'repair']],
    ];

    /** Which Maintenance sub-tab a position belongs to ('other' when it is none of the trades). */
    public static function maintenanceTradeOf(?string $position): string
    {
        $p = strtolower((string) $position);
        foreach (self::MAINTENANCE_TRADES as $slug => [, $keywords]) {
            foreach ($keywords as $kw) {
                if (str_contains($p, $kw)) {
                    return $slug;
                }
            }
        }

        return 'other';
    }

    /** The category a position belongs to (first match wins, same order as the Personnel list), or null. */
    public static function categoryOf(?string $position): ?string
    {
        $p = strtolower((string) $position);
        // Laboratory staff are not facilities workers, although "labor" and "technician" appear in their titles
        // ("laborato" also catches titles the FU MIS cuts off mid-word).
        if ($p === '' || str_contains($p, 'laborato')) {
            return null;
        }
        foreach (self::CATEGORY_KEYWORDS as $category => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($p, $kw)) {
                    return $category;
                }
            }
        }

        return null;
    }

    /** Whether the role may see/manage a person with this position. */
    public static function allowsPosition(string $role, ?string $position): bool
    {
        $allowed = self::categoriesFor($role);

        return $allowed === null || in_array(self::categoryOf($position), $allowed, true);
    }

    /** Route prefixes a scoped role needs for its personnel categories; [] for unscoped roles. */
    public static function routePrefixesFor(string $role): array
    {
        $allowed = self::categoriesFor($role);
        if ($allowed === null) {
            return [];
        }

        return array_merge(array_map(static fn($c) => self::CATEGORY_ROUTES[$c], $allowed), self::SCOPED_ACTION_PREFIXES);
    }
}
