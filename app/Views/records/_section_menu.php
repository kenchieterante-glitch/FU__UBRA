<?php
// Report Center pages, offered by role exactly as the old sidebar submenu did.
$role = strtolower((string) session()->get('role'));
$full = !in_array($role, ['guard', 'security', 'tools', 'facilities', 'janitorial', 'assets', 'sports', 'personnel & tools'], true);
$is   = static fn(string ...$roles) => $full || in_array($role, $roles, true);

$sections = ['reports' => 'All Records'];
if ($is('facilities', 'security', 'assets', 'sports', 'tools')) $sections['reports?view=archived'] = 'Archived';
if ($is('facilities'))           $sections['reports?view=disposal']              = 'Disposal';
if ($is('facilities'))           $sections['maintenance-forms/facility']         = 'Facility Checklist';
if ($is('facilities', 'assets')) $sections['maintenance-forms/equipment-log']    = 'Equipment Log';
if ($is('facilities'))           $sections['maintenance-forms/aircon-log']       = 'Aircon Inspection Log';
if ($is('assets'))               $sections['maintenance-forms/vehicle-checklist'] = 'Vehicle Checklist';
if ($is('facilities'))           $sections['maintenance-forms/restroom']         = 'Restroom Checklist';

$current = trim(uri_string(), '/');
if ($current === 'reports' || $current === 'records') {
    $view    = (string) service('request')->getGet('view');
    $current = isset($sections['reports?view=' . $view]) ? 'reports?view=' . $view : 'reports';
}
echo view('layouts/_section_icon', ['id' => 'reportSection', 'sections' => $sections, 'current' => $current, 'title' => $title ?? null]);
