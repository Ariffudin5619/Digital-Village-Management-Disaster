<?php
// Centralized role definitions and helpers for DVMD
if (session_status() === PHP_SESSION_NONE) session_start();

$DVMD_ROLES = [
    'admin' => 'Administrator',
    'village_head' => 'Ketua Kampung',
    'penghulu' => 'Penghulu',
    'district_officer' => 'Pejabat Daerah',
    'villager' => 'Villager',
    'KPLB_HQ' => 'KPLB HQ'
];

function get_roles()
{
    global $DVMD_ROLES;
    return $DVMD_ROLES;
}

function has_role($roleOrArray)
{
    $r = $_SESSION['role'] ?? null;
    if (is_array($roleOrArray)) return in_array($r, $roleOrArray, true);
    return $r === $roleOrArray;
}

function is_admin()
{
    return has_role('admin');
}

function role_display_name($role)
{
    $roles = get_roles();
    return $roles[$role] ?? $role;
}

// Simple permission mapping and check helper
function can($action, $resource, $target_village_id = null, $target_user_id = null)
{
    $role = $_SESSION['role'] ?? 'villager';
    $user_village = $_SESSION['village_id'] ?? null;

    // admin can do everything
    if ($role === 'admin') return true;

    // Villager: can create reports/complaints and read their own
    if ($role === 'villager') {
        if ($action === 'create' && in_array($resource, ['complaints','emergency_reports'])) return true;
        if ($action === 'read' && in_array($resource, ['complaints','emergency_reports'])) {
            // can read only own records
            if ($target_user_id) return $target_user_id == ($_SESSION['user_id'] ?? 0);
            return false;
        }
        if ($action === 'read' && $resource === 'notifications') return true;
        return false;
    }

    // Village head: can read/update within their village, create announcements and generate reports
    if ($role === 'village_head') {
        if (in_array($action, ['read','update']) && in_array($resource, ['complaints','emergency_reports','welfare_cases','households'])) {
            if ($target_village_id) return $target_village_id == $user_village;
            return true; // general listing for their village
        }
        if ($action === 'create' && in_array($resource, ['announcements','welfare_cases','notices'])) return true;
        if ($action === 'generate' && in_array($resource, ['village_report'])) return true;
        return false;
    }

    // Penghulu: read across assigned villages (assume assignment stored elsewhere); allow escalate/create escalations
    if ($role === 'penghulu') {
        if ($action === 'read' && in_array($resource, ['complaints','emergency_reports','welfare_cases'])) return true;
        if ($action === 'create' && $resource === 'escalations') return true;
        // allow penghulu to create notices as well
        if ($action === 'create' && $resource === 'notices') return true;
        if (in_array($action, ['generate','read']) && $resource === 'subdistrict_report') return true;
        return false;
    }

    // District officer: broad read and manage district users, export reports
    if ($role === 'district_officer') {
        if (in_array($action, ['read','generate','export']) && in_array($resource, ['complaints','emergency_reports','reports_analytics','welfare_distribution'])) return true;
        // allow district officers to create notices as well
        if ($action === 'create' && $resource === 'notices') return true;
        // district_officer no longer allowed to manage users here
        return false;
    }

    // KPLB HQ: read-only analytics across districts
    if ($role === 'KPLB_HQ') {
        if (in_array($action, ['read','generate']) && in_array($resource, ['reports_analytics','districts','dashboards'])) return true;
        return false;
    }

    return false;
}

?>
