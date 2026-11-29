<?php

/**
 * Role -> permission map for the Travelo web portal.
 *
 * Roles answer WHAT a user may do; regions answer WHERE gate_staff may scan.
 * Admin and manager cover every destination; gate_staff covers only the
 * destinations whose region is in their user_regions rows.
 *
 * `*` is reserved for the global admin. Route middleware uses the `permission:`
 * alias and controllers/Gate checks use the same names, so a permission is
 * never enforced only in the menu.
 */
return [

    'roles' => [

        'admin' => ['*'],

        'manager' => [
            // Manager gets every management permission EXCEPT:
            //   - tickets.redeem        (no scanner/redeem)
            //   - admin.manage          (cannot create admin/manager accounts)
            //   - admin.owners.manage   (legacy name, kept for clarity)
            'portal.access',
            'destinations.view',
            'destinations.create',
            'destinations.update',
            'destinations.delete',
            'packages.view',
            'packages.create',
            'packages.update',
            'packages.delete',
            'availability.manage',
            'promos.manage',
            'bookings.view',
            'change_requests.decide',
            'refunds.manage',
            'payments.view',
            'reports.revenue',
            'reports.checkin',
            'visitor_documents.view',
            'scanner.history.all',
            'staff.manage',
            'activity.view',
            'tickets.reissue',
        ],

        'gate_staff' => [
            'portal.access',
            'tickets.redeem',
            'scanner.history',
            // Deliberately absent: every management permission and every
            // sensitive financial/visitor-document permission.
        ],

        'traveller' => [
            // No web portal access. The Android API has its own auth.
        ],
    ],

    'labels' => [
        'portal.access' => 'Portal access',
        'tickets.redeem' => 'Scan/redeem tickets',
        'scanner.history' => 'Own scan history',
        'scanner.history.all' => 'All scan history',
        'destinations.view' => 'View destinations',
        'destinations.create' => 'Create destinations',
        'destinations.update' => 'Edit destinations',
        'destinations.delete' => 'Delete destinations',
        'packages.view' => 'View tour packages',
        'packages.create' => 'Create tour packages',
        'packages.update' => 'Edit tour packages',
        'packages.delete' => 'Delete tour packages',
        'availability.manage' => 'Manage quota and closed dates',
        'promos.manage' => 'Manage promo codes',
        'bookings.view' => 'View bookings',
        'change_requests.decide' => 'Approve/reject cancellations',
        'refunds.manage' => 'Manage refunds',
        'payments.view' => 'View payments',
        'reports.revenue' => 'Revenue reports',
        'reports.checkin' => 'Check-in reports',
        'visitor_documents.view' => 'View visitor identity documents',
        'staff.manage' => 'Manage staff',
        'activity.view' => 'View activity log',
        'admin.manage' => 'Global admin management',
        'tickets.reissue' => 'Reissue tickets',
    ],

];
