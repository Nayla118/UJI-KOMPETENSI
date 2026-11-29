<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AvailabilityController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\ChangeRequestController;
use App\Http\Controllers\Admin\DestinationController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\ManagerController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\PromoCodeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\TourPackageController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VisitorDocumentController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\Staff\StaffScannerController;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\TourPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    try {
        $destinations = Destination::query()
            ->whereNotNull('image')
            ->withMin('tourPackages as packages_min_price', 'price')
            ->orderByDesc('is_popular')
            ->orderByDesc('rating')
            ->limit(6)
            ->get();

        $stats = [
            'destinations' => Destination::count(),
            'packages' => TourPackage::count(),
            'bookings' => Booking::count(),
        ];
    } catch (Throwable $e) {
        // A fresh install may not have migrated/seeded yet; the landing page
        // must still render instead of throwing a 500.
        report($e);

        $destinations = collect();
        $stats = ['destinations' => 0, 'packages' => 0, 'bookings' => 0];
    }

    return view('landing', compact('destinations', 'stats'));
})->name('landing');

Route::get('/sitemap.xml', function () {
    $urls = [url('/'), route('legal.terms'), route('legal.privacy'), route('login')];

    try {
        foreach (Destination::query()->orderBy('id')->get(['id', 'updated_at']) as $destination) {
            $urls[] = url('/?destination='.$destination->id);
        }
    } catch (Throwable $e) {
        report($e);
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'.'
'
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.'
';

    foreach ($urls as $url) {
        $xml .= '  <url><loc>'.e($url).'</loc></url>'.'
';
    }

    $xml .= '</urlset>'.'
';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

/*
|--------------------------------------------------------------------------
| Public legal pages (no login required)
|--------------------------------------------------------------------------
| Linked from the Android sign-up consent, the admin login footer, and every
| transactional email. `?lang=id|en` switches the language for the visit.
*/
Route::get('/terms', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');

/*
|--------------------------------------------------------------------------
| Midtrans Snap callback landings (/booking/success|pending|error)
|--------------------------------------------------------------------------
*/
Route::get('/booking/{result}', function (string $result, Request $request) {
    $bookingId = $request->query('booking_id');
    $copy = match ($result) {
        'success' => [
            'title' => __('travelo.callback.success.title'),
            'body' => __('travelo.callback.success.body'),
            'tone' => '#4F7D66',
        ],
        'pending' => [
            'title' => __('travelo.callback.pending.title'),
            'body' => __('travelo.callback.pending.body'),
            'tone' => '#8F5F36',
        ],
        default => [
            'title' => __('travelo.callback.error.title'),
            'body' => __('travelo.callback.error.body'),
            'tone' => '#B03A4E',
        ],
    };

    return response()->view('booking-callback', [
        'title' => $copy['title'],
        'body' => $copy['body'],
        'tone' => $copy['tone'],
        'bookingId' => $bookingId,
        'result' => $result,
    ]);
})->where('result', 'success|pending|error');

// Named login route for auth redirect
Route::get('/login', function () {
    return redirect('/admin/login');
})->name('login');

// Guest routes (login)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

// Self-service password change for every signed-in portal account (admin,
// manager, owner, gate staff), so a forgotten password never needs another
// person's help.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active'])->group(function () {
    Route::get('/profile/password', [ProfileController::class, 'edit'])
        ->name('profile.password.edit');
    Route::put('/profile/password', [ProfileController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('profile.password.update');
});

/*
|--------------------------------------------------------------------------
| /admin panel — shared by admin and manager
|--------------------------------------------------------------------------
| General management routes require `portal.access` (admin + manager both
| hold it). Admin-only routes (user management, activity logs, review
| moderation) additionally require `isAdmin()` and are grouped separately.
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'permission:portal.access'])->group(function () {
    // Dashboard (revenue summary; gate_staff must not see company finances)
    Route::get('/', [AdminController::class, 'index'])
        ->middleware('permission:reports.revenue')
        ->name('dashboard');

    // Analytics reports
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.revenue')
        ->name('reports.index');
    Route::get('/reports/data', [ReportController::class, 'data'])
        ->middleware('permission:reports.revenue')
        ->name('reports.data');
    Route::get('/reports/export', [ReportController::class, 'export'])
        ->middleware('permission:reports.revenue')
        ->name('reports.export');

    // Destinations (admin + manager, all destinations)
    Route::match(['delete', 'post'], 'destinations/destroy-all', [DestinationController::class, 'bulkDestroy'])
        ->middleware('permission:destinations.delete')
        ->name('destinations.destroy-all');
    Route::resource('destinations', DestinationController::class)
        ->middleware('permission:destinations.view');

    // Tour Packages (admin + manager, all packages)
    Route::match(['delete', 'post'], 'tour-packages/destroy-all', [TourPackageController::class, 'bulkDestroy'])
        ->middleware('permission:packages.delete')
        ->name('tour-packages.destroy-all');
    Route::resource('tour-packages', TourPackageController::class)
        ->middleware('permission:packages.view')
        ->names('tour-packages');
    Route::get('/tour-packages/{tourPackage}/availability', [AvailabilityController::class, 'index'])
        ->middleware('permission:availability.manage')
        ->name('tour-packages.availability');
    Route::post('/tour-packages/{tourPackage}/availability', [AvailabilityController::class, 'store'])
        ->middleware('permission:availability.manage')
        ->name('tour-packages.availability.store');
    Route::delete('/tour-packages/{tourPackage}/availability/{availability}', [AvailabilityController::class, 'destroy'])
        ->middleware('permission:availability.manage')
        ->name('tour-packages.availability.destroy');

    // Promo codes / vouchers
    Route::patch('/promos/{promo}/toggle', [PromoCodeController::class, 'toggle'])
        ->middleware('permission:promos.manage')
        ->name('promos.toggle');
    Route::resource('promos', PromoCodeController::class)
        ->middleware('permission:promos.manage')
        ->parameters(['promos' => 'promo']);

    // Bookings (admin + manager, all bookings)
    Route::get('/bookings', [BookingController::class, 'index'])
        ->middleware('permission:bookings.view')
        ->name('bookings.index');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])
        ->middleware('permission:bookings.view')
        ->name('bookings.show');
    Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])
        ->middleware('permission:bookings.view')
        ->name('bookings.updateStatus');
    Route::patch('/bookings/{booking}/payment', [BookingController::class, 'updatePaymentStatus'])
        ->middleware('permission:bookings.view')
        ->name('bookings.updatePaymentStatus');

    // Cancellation approvals
    Route::get('/change-requests', [ChangeRequestController::class, 'index'])
        ->middleware('permission:change_requests.decide')
        ->name('change-requests.index');
    Route::patch('/change-requests/{changeRequest}/approve', [ChangeRequestController::class, 'approve'])
        ->middleware('permission:change_requests.decide')
        ->name('change-requests.approve');
    Route::patch('/change-requests/{changeRequest}/reject', [ChangeRequestController::class, 'reject'])
        ->middleware('permission:change_requests.decide')
        ->name('change-requests.reject');
    Route::patch('/change-requests/{changeRequest}/refund', [ChangeRequestController::class, 'markRefunded'])
        ->middleware('permission:refunds.manage')
        ->name('change-requests.refund');
    Route::patch('/change-requests/{changeRequest}/refund/override', [ChangeRequestController::class, 'overrideRefund'])
        ->middleware('permission:refunds.manage')
        ->name('change-requests.refund-override');
    Route::patch('/change-requests/{changeRequest}/refund/retry', [ChangeRequestController::class, 'retryRefund'])
        ->middleware('permission:refunds.manage')
        ->name('change-requests.refund-retry');

    // Payments (admin + manager, all payments)
    Route::get('/payments', [PaymentController::class, 'index'])
        ->middleware('permission:payments.view')
        ->name('payments.index');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])
        ->middleware('permission:payments.view')
        ->name('payments.show');

    // Staff management (admin + manager, gate_staff only)
    Route::get('/staff', [StaffController::class, 'index'])
        ->middleware('permission:staff.manage')
        ->name('staff.index');
    Route::get('/staff/create', [StaffController::class, 'create'])
        ->middleware('permission:staff.manage')
        ->name('staff.create');
    Route::post('/staff', [StaffController::class, 'store'])
        ->middleware('permission:staff.manage')
        ->name('staff.store');
    Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])
        ->middleware('permission:staff.manage')
        ->name('staff.edit');
    Route::patch('/staff/{staff}', [StaffController::class, 'update'])
        ->middleware('permission:staff.manage')
        ->name('staff.update');
    Route::patch('/staff/{staff}/toggle-active', [StaffController::class, 'toggleActive'])
        ->middleware('permission:staff.manage')
        ->name('staff.toggle-active');
    Route::patch('/staff/{staff}/reset-password', [StaffController::class, 'resetPassword'])
        ->middleware('permission:staff.manage')
        ->name('staff.reset-password');

    // Export Routes (admin only)
    Route::get('/export/bookings', [ExportController::class, 'exportBookings'])
        ->middleware('permission:bookings.view')
        ->name('export.bookings');
    Route::get('/export/users', [ExportController::class, 'exportUsers'])
        ->middleware('permission:admin.manage')
        ->name('export.users');
    Route::get('/export/destinations', [ExportController::class, 'exportDestinations'])
        ->middleware('permission:admin.manage')
        ->name('export.destinations');
    Route::get('/export/tour-packages', [ExportController::class, 'exportTourPackages'])
        ->middleware('permission:admin.manage')
        ->name('export.tour-packages');

    // Activity Logs (admin = *, manager = activity.view)
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->middleware('permission:activity.view')
        ->name('activity-logs.index');

    // Import Routes (admin only)
    Route::get('/import', [ImportController::class, 'index'])
        ->middleware('permission:admin.manage')
        ->name('import.index');
    Route::get('/import/destinations', [ImportController::class, 'destinations'])
        ->middleware('permission:admin.manage')
        ->name('import.destinations');
    Route::match(['get', 'post'], '/import/preview-destinations', [ImportController::class, 'previewDestinations'])
        ->middleware('permission:admin.manage')
        ->name('import.preview-destinations');
    Route::post('/import/destinations', [ImportController::class, 'importDestinations'])
        ->middleware('permission:admin.manage')
        ->name('import.destinations.process');
    Route::get('/import/tour-packages', [ImportController::class, 'tourPackages'])
        ->middleware('permission:admin.manage')
        ->name('import.tour-packages');
    Route::match(['get', 'post'], '/import/preview-tour-packages', [ImportController::class, 'previewTourPackages'])
        ->middleware('permission:admin.manage')
        ->name('import.preview-tour-packages');
    Route::post('/import/tour-packages', [ImportController::class, 'importTourPackages'])
        ->middleware('permission:admin.manage')
        ->name('import.tour-packages.process');
    Route::get('/import/download-template/{type}', [ImportController::class, 'downloadTemplate'])
        ->middleware('permission:admin.manage')
        ->name('import.download-template');
});

/*
|--------------------------------------------------------------------------
| /admin — admin-only routes (isAdmin() check in controllers)
|--------------------------------------------------------------------------
| Managing admin/manager accounts and review moderation is restricted to the
| admin role. Activity logs live in the portal group because managers hold
| `activity.view`. Manager may not create or modify admin or manager accounts.
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'permission:admin.manage'])->group(function () {
    // Users (admin/manager accounts only)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Activity Logs are registered in the portal group so managers with
    // activity.view can reach them; the log itself is read-only.

    // Verified-visit reviews (admin only; moderation)
    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/moderate', [ReviewController::class, 'moderate'])->name('reviews.moderate');
});

/*
|--------------------------------------------------------------------------
| /admin/scanner — admin only (manager does not hold tickets.redeem)
| Ticket reissue + visitor document review are manager-safe routes: they
| are scoped by permission, not by the scanner permission.
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'permission:portal.access'])->group(function () {
    Route::middleware('permission:tickets.redeem')->group(function () {
        Route::get('/scanner', [TicketController::class, 'scanner'])->name('scanner');
        Route::post('/tickets/redeem', [TicketController::class, 'redeem'])->name('tickets.redeem');
    });

    Route::post('/bookings/{booking}/ticket/reissue', [TicketController::class, 'reissue'])
        ->name('tickets.reissue')->middleware('permission:tickets.reissue');

    Route::middleware('permission:visitor_documents.view')->group(function () {
        Route::get('/visitors', [VisitorDocumentController::class, 'index'])->name('visitors.index');
        Route::patch('/visitors/{visitor}/document-review', [TicketController::class, 'reviewDocument'])->name('visitors.document-review');
        Route::get('/visitors/{visitor}/document', [TicketController::class, 'downloadDocument'])->name('visitors.document');
    });

    // Global redemption log. Gate staff have their own scoped history at
    // /staff/scanner/history; this page answers "who scanned what, and when"
    // for the whole portal.
    Route::get('/scanner/history', [TicketController::class, 'history'])
        ->middleware('permission:scanner.history.all')
        ->name('scanner.history');
});

/*
|--------------------------------------------------------------------------
| /staff — gate_staff only (scanner + riwayat scan, region-scoped)
|--------------------------------------------------------------------------
*/
Route::prefix('staff')->name('staff.')->middleware(['auth', 'active', 'permission:portal.access'])->group(function () {
    Route::get('/scanner', [StaffScannerController::class, 'scanner'])
        ->middleware('permission:tickets.redeem')
        ->name('scanner');
    Route::post('/tickets/redeem', [StaffScannerController::class, 'redeem'])
        ->middleware('permission:tickets.redeem')
        ->name('tickets.redeem');
    Route::get('/scanner/history', [StaffScannerController::class, 'history'])
        ->middleware('permission:scanner.history')
        ->name('scanner.history');
});

/*
|--------------------------------------------------------------------------
| /owner — legacy portal, redirected by role
|--------------------------------------------------------------------------
*/
Route::prefix('owner')->name('owner.')->middleware(['auth', 'active'])->group(function () {
    Route::get('/', [AdminController::class, 'redirectOwner'])->name('dashboard');
    Route::get('/{any}', [AdminController::class, 'redirectOwner'])->where('any', '.*');
});

/*
|--------------------------------------------------------------------------
| Admin-only management (managers, etc.)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active'])->group(function () {
    // Manager accounts (admin only; replaces legacy owner management)
    Route::middleware('permission:admin.manage')->group(function () {
        Route::get('/managers', [ManagerController::class, 'index'])->name('managers.index');
        Route::get('/managers/create', [ManagerController::class, 'create'])->name('managers.create');
        Route::post('/managers', [ManagerController::class, 'store'])->name('managers.store');
        Route::get('/managers/{manager}/edit', [ManagerController::class, 'edit'])->name('managers.edit');
        Route::patch('/managers/{manager}', [ManagerController::class, 'update'])->name('managers.update');
        Route::patch('/managers/{manager}/toggle-active', [ManagerController::class, 'toggleActive'])->name('managers.toggle-active');
        Route::patch('/managers/{manager}/reset-password', [ManagerController::class, 'resetPassword'])->name('managers.reset-password');
        Route::delete('/managers/{manager}', [ManagerController::class, 'destroy'])->name('managers.destroy');
    });
});

// Fallback route for serving public storage files directly (for symlink issues).
Route::get('/storage/{path}', function ($path) {
    $publicRoot = realpath(storage_path('app/public'));
    $filePath = realpath(storage_path('app/public/'.$path));

    abort_unless($publicRoot !== false && $filePath !== false, 404);

    $prefix = rtrim($publicRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

    abort_unless(str_starts_with($filePath, $prefix), 404);
    abort_unless(is_file($filePath), 404);

    return response()->file($filePath, [
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('path', '.*')->name('storage.serve');
