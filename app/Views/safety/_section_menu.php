<?php
// Safety & Security pages. The head of the department and the administrator open different versions of some pages.
$role = strtolower((string) session()->get('role'));
$sections = $role === 'security'
    ? [
        'security-dept/status'      => 'Overview',
        'security-dept/fire-safety' => 'Fire Safety',
        'security-dept/buildings'   => 'Building Information',
        'security-dept/inspection'  => 'Safety Inspection',
        'security-dept/guard'       => 'Guard Monitoring',
        'security-dept/keys'        => 'List of Keys',
    ]
    : [
        'safety'                    => 'Fire Safety',
        'security-dept/fire-safety' => 'Replacements',
        'security-dept/buildings'   => 'Building Information',
        'security-dept/inspection'  => 'Safety Inspection',
        'safety/guard-dashboard'    => 'Guard Monitoring',
        'security-dept/keys'        => 'List of Keys',
    ];
$current = trim(uri_string(), '/');
if ($current === 'safety/floor-plans') {
    $current = $role === 'security' ? 'security-dept/fire-safety' : 'safety';
}
echo view('layouts/_section_icon', ['id' => 'safetySection', 'sections' => $sections, 'current' => $current, 'title' => $title ?? null]);
