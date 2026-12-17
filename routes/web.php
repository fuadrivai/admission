<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AdmissionDocumentController;
use App\Http\Controllers\AdmissionMonitoringController;
use App\Http\Controllers\AdmissionStatementController;
use App\Http\Controllers\AdmissionStatementDocumentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\BankChargerController;
use App\Http\Controllers\RegistrationPlaceController;
use App\Http\Controllers\EnrolmentDiscountRuleController;
use App\Http\Controllers\BlastMessageController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\EnrolmentController;
use App\Http\Controllers\EnrolmentMergeController;
use App\Http\Controllers\EnrolmentDpController;
use App\Http\Controllers\EnrolmentDpPublicController;
use App\Http\Controllers\EnrolmentPriceController;
use App\Http\Controllers\EnrolmentTargetController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventEmailTemplateController;
use App\Http\Controllers\EventFormController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\FinancialDocumentController;
use App\Http\Controllers\GoogleSheetMasterController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LevelController;
use App\Http\Controllers\ObservationController;
use App\Http\Controllers\ObservationDateController;
use App\Http\Controllers\ParentsStudentController;
use App\Http\Controllers\ProspectController;
use App\Http\Controllers\SchoolVisitController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SiswaEreportController;
use App\Http\Controllers\StudentTrackingController;
use App\Http\Controllers\UniformController;
use App\Http\Controllers\MerchandiseController;
use App\Http\Controllers\MerchandiseEmailTemplateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


Route::group(['middleware' => 'prevent-back-history'], function () {
    Route::view('/api/docs/merchandise', 'api.merchandise-docs')->name('api.merchandise-docs');
    Route::get('auth', [AuthController::class, 'index'])->middleware('guest')->name('login');
    Route::post('auth', [AuthController::class, 'authenticate']);

    Route::get('/events/{event:slug}', [EventRegistrationController::class, 'show'])->name('events.show');
    Route::post('/events/{event:slug}/register', [EventRegistrationController::class, 'store'])->name('events.register');
    Route::get('/events/{event:slug}/success/{registration_code}', [EventRegistrationController::class, 'success'])->name('events.success');

    Route::get('schoolvisit-form', [SchoolVisitController::class, 'form'])->name('schoolvisit-form');
    Route::get('schoolvisit-success', [SchoolVisitController::class, 'success'])->name('success');
    Route::post('/school-visit-post', [SchoolVisitController::class, 'post']);
    Route::get('/school-visit/capacity/check', [SchoolVisitController::class, 'checkCapacity']);
    Route::get('/schoolvisit/student/{code}', [SchoolVisitController::class, 'code'])->name('schoolvisit.code');
    Route::get('/schoolvisit/cron/status', [SchoolVisitController::class, 'changeStatusViaCron'])->name('schoolvisit.cron');
    

    Route::get('observation-form', [ObservationController::class, 'form'])->name('observation-form');
    Route::get('observation-success', [ObservationController::class, 'success'])->name('success');
    Route::get('/level/get', [LevelController::class, 'get']);
    Route::get('/observation/get/date/division/{date}/{divisionId}', [ObservationDateController::class, 'dateAndDivision']);
    Route::post('/observation-post', [ObservationController::class, 'post']);
    
    Route::get('enrolment/form', [EnrolmentController::class, 'form'])->name('enrolment.form');
    Route::get('enrolment/student/{code}', [EnrolmentController::class, 'showByCode'])->name('enrolment.studentShowByCode');
    Route::post('enrolment/post', [EnrolmentController::class, 'post'])->name('enrolment.postForm');

    Route::prefix('enrolment/dp-form')->name('enrolment.dp-public.')->middleware('throttle:60,1')->group(function () {
        Route::get('/', [EnrolmentDpPublicController::class, 'index'])->name('index');
        Route::post('/', [EnrolmentDpPublicController::class, 'store'])->name('store');
        Route::get('search', [EnrolmentDpPublicController::class, 'search'])->name('search');
        Route::get('discount', [EnrolmentDpPublicController::class, 'discount'])->name('discount');
        Route::get('grades/{levelId}', [EnrolmentDpPublicController::class, 'grades'])->name('grades');
    });
    
    Route::get('uniform/list', [UniformController::class, 'open'])->name('uniform.open');
    Route::get('uniform/form', [UniformController::class, 'form'])->name('uniform.form');
    Route::post('uniform/post', [UniformController::class, 'storeOrder'])->name('uniform.postForm');
    Route::post('uniform/{uniform}/pickup', [UniformController::class, 'confirmPickup'])->name('uniform.confirm');
    Route::get('uniform/leaderboard', [UniformController::class, 'leaderboard'])->name('uniform.leaderboard');
    Route::get('merchandise-store', [MerchandiseController::class, 'publicStore'])
        ->middleware('throttle:120,1')
        ->name('merchandise.public-store');
    Route::prefix('merchandise-store')->name('merchandise.public-')->middleware('throttle:120,1')->group(function () {
        Route::get('products/{productId}', [MerchandiseController::class, 'publicProduct'])->name('product');
        Route::get('cart', [MerchandiseController::class, 'cart'])->name('cart');
        Route::post('products/{productId}/cart', [MerchandiseController::class, 'addToCart'])->name('cart.add');
        Route::put('cart', [MerchandiseController::class, 'updateCart'])->name('cart.update');
        Route::delete('cart/items/{itemId}', [MerchandiseController::class, 'removeCartItem'])->name('cart.remove');
        Route::get('checkout', [MerchandiseController::class, 'checkout'])->name('checkout');
        Route::post('checkout/promotion', [MerchandiseController::class, 'applyPromotion'])->name('checkout.promotion');
        Route::post('checkout', [MerchandiseController::class, 'createPayment'])->name('checkout.submit');
    });

    Route::get('document/student', [AdmissionController::class, 'studentForm'])->name('admission.studentForm');
    Route::post('document/applicant', [AdmissionController::class, 'postApplicant'])->name('admission.postApplicant');
    Route::get('document/applicant/{id}', [AdmissionController::class, 'getApplicant'])->name('admission.getApplicant');
    Route::get('document/code/{code}', [AdmissionController::class, 'showByCode'])->name('admission.showByCode');
    Route::get('document/check/{code}', [AdmissionController::class, 'checkStatus'])->name('admission.checkStatus');
    Route::get('document/parent/{child_id}/{role}', [AdmissionController::class, 'getParent'])->name('admission.getParent');
    Route::post('document/parent', [AdmissionController::class, 'postParent'])->name('admission.postParent');
    Route::post('document/health', [AdmissionController::class, 'postHealth'])->name('admission.postHealth');

    Route::get('document/file/{code}', [AdmissionDocumentController::class, 'code'])->name('admissionDocument.code');
    Route::get('document/file/id/{id}', [AdmissionDocumentController::class, 'byAdmissionId'])->name('admissionDocument.byAdmissionId');
    Route::post('document/file', [AdmissionDocumentController::class, 'store'])->name('admissionDocument.store');

    Route::get('document/statement/{code}', [AdmissionStatementController::class, 'index'])->name('admission.index');
    Route::post('document/statement', [AdmissionStatementController::class, 'store'])->name('admission.store');
    Route::post('document/statement/financial', [AdmissionStatementController::class, 'storeFinancial'])->name('admission.storeFinancial');
    Route::get('document/statement/financial/{id}', [AdmissionStatementController::class, 'getFinancial'])->name('admission.getFinancial');
    Route::post('document/statement/signature', [AdmissionStatementController::class, 'storeSignature'])->name('admission.storeSignature');
    Route::post('document/statement/agreement', [AdmissionStatementController::class, 'postAgreement'])->name('admission.postAgreement');
    Route::post('document/statement/parent-agreement', [AdmissionStatementController::class, 'saveParentAgreement'])->name('admission.saveParentAgreement');
    Route::get('document/statement/parent-agreement/{id}', [AdmissionStatementController::class, 'getParentAgreementIds'])->name('admission.getParentAgreementIds');
    Route::get('document/statement/{id}/agreement/{role}', [AdmissionStatementController::class, 'getAgreement'])->name('admission.getAgreement');
    
    Route::get('document/success/{code}', [AdmissionController::class, 'success'])->name('admission.success');
    Route::get('/document/path/{path}', [AdmissionController::class, 'path'])->where('path', '.*');

    Route::get('/level/branch/{id}', [LevelController::class, 'getByBranch'])->name('getByBranch');
    Route::get('/holiday/check/{date}', [HolidayController::class, 'isHoliday']);
    Route::get('/prospect/code/{code}', [ProspectController::class, 'getByCode']);

    Route::get('/bank/single', [BankChargerController::class, 'getSingle']);

    Route::get('/mhis/portal/parent', [ParentsStudentController::class, 'getParentStudent']);
    Route::get('/ereport/siswa', [SiswaEreportController::class, 'getSiswaByNis']);

    Route::get('/academic-year/active',[AcademicYearController::class,'getActive']);
    


    Route::get('/price/branch/level/{branchId}/{levelId}', [EnrolmentPriceController::class, 'getRegistrationPrice']);
    Route::get('/uniform/products/branch/level', [UniformController::class, 'getProductsByBranchAndLevel']);
    
    Route::get('/csrf-token', function () {
        return response()->json(['token' => csrf_token()]);
    });

    Route::group(['middleware' => 'auth'], function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::get('/student-tracking/{prospect}', [StudentTrackingController::class, 'show'])
            ->name('student-tracking.show');
        Route::get('/admission-monitoring', [AdmissionMonitoringController::class, 'index'])
            ->name('admission-monitoring.index');

        Route::post('/logout', [AuthController::class, 'logout']);

        Route::prefix('observation')->name('observation.')->group(function () {
            Route::get('datatables', [ObservationController::class, 'datatables'])->name('user-datatables');
            Route::get('setting', [ObservationDateController::class, 'datatables'])->name('datatables');
            Route::post('setting/active/{id}', [ObservationDateController::class, 'active'])->name('active');
            Route::get('get/date/{date}', [ObservationDateController::class, 'date'])->name('byDate');
            Route::resource('/', ObservationController::class)->parameters(['' => 'observation']);
            Route::resource('/date', ObservationDateController::class)->parameters(['' => 'observationDate']);
        });

        Route::prefix('schoolvisit')->name('schoolvisit.')->group(function () {
            Route::get('datatables', [SchoolVisitController::class, 'datatables'])->name('list-schoolvisit');
            Route::get('setting', [SchoolVisitController::class, 'setting'])->name('schoolvisit-setting');
            Route::post('max-capacity', [SchoolVisitController::class, 'postMax'])->name('post-max');
            Route::post('google-sheet/sync', [SchoolVisitController::class, 'syncGoogleSheet'])->name('google-sheet.sync');
            // history/timeline endpoint for AJAX modal
            Route::get('{schoolvisit}/history', [SchoolVisitController::class, 'history'])->name('history');
            Route::get('handle/olddata', [SchoolVisitController::class, 'handleOldData'])->name('handleOldData');
            Route::get('export', [SchoolVisitController::class, 'export'])->name('export');
            Route::post('delete/many', [SchoolVisitController::class, 'deleteMany'])->name('schoolvisit.deleteMany');
            Route::resource('/', SchoolVisitController::class)->parameters(['' => 'schoolvisit']);
        });

        Route::prefix('enrolment')->name('enrolment.')->group(function () {
            Route::get('merge', [EnrolmentMergeController::class, 'index'])->name('merge');
            Route::post('merge', [EnrolmentMergeController::class, 'store'])->name('merge.store');
            Route::get('report', [EnrolmentController::class, 'report'])->name('report');
            Route::get('target/create', [EnrolmentTargetController::class, 'create'])->name('target.create');
            Route::get('target/{enrolmentTarget}/edit', [EnrolmentTargetController::class, 'edit'])->name('target.edit');
            Route::post('target', [EnrolmentTargetController::class, 'store'])->name('target.store');
            Route::put('target/{enrolmentTarget}', [EnrolmentTargetController::class, 'update'])->name('target.update');
            Route::delete('target/{enrolmentTarget}', [EnrolmentTargetController::class, 'destroy'])->name('target.destroy');
            Route::get('target', [EnrolmentTargetController::class, 'index'])->name('target.index');
            Route::get('dp/discount', [EnrolmentDpController::class, 'discount'])->name('dp.discount');
            Route::get('dp/search', [EnrolmentDpController::class, 'search'])->name('dp.search');
            Route::get('dp', [EnrolmentDpController::class, 'index'])->name('dp.index');
            Route::post('dp', [EnrolmentDpController::class, 'store'])->name('dp.store');
            Route::get('datatables', [EnrolmentController::class, 'datatables'])->name('list-enrolment');
            Route::get('setting', [EnrolmentController::class, 'setting'])->name('enrolment-setting');
            Route::post('max-capacity', [EnrolmentController::class, 'postMax'])->name('post-max');
            Route::get('export', [EnrolmentController::class, 'export'])->name('export');
            Route::post('google-sheet', [EnrolmentController::class, 'syncGoogleSheet'])->name('google-sheet');
            Route::get('{enrolment}/history', [EnrolmentController::class, 'history'])->name('history');
            Route::get('{enrolment}/edit-data', [EnrolmentController::class, 'editData'])->name('edit-data');
            Route::patch('{enrolment}/source-data', [EnrolmentController::class, 'updateSourceData'])->name('source-data.update');
            Route::patch('{enrolment}/cancel', [EnrolmentController::class, 'cancel'])->name('cancel');
            Route::resource('/', EnrolmentController::class)->parameters(['' => 'enrolment']);
        });
        Route::prefix('uniform')->name('uniform.')->group(function () {
            Route::get('setting', [UniformController::class, 'setting'])->name('uniform-setting');
            Route::get('export', [UniformController::class, 'export'])->name('export');
            Route::get('leaderboard', [UniformController::class, 'leaderboard'])->name('leaderboard');
            Route::post('google-sheet', [UniformController::class, 'syncOrdersToGoogleSheet'])
                ->name('google-sheet');
        
            // Master Product Routes
            Route::get('products/datatables', [UniformController::class, 'productDatatables'])->name('products.datatables');
            Route::post('products', [UniformController::class, 'storeProduct'])->name('products.store');
            Route::get('products/{id}', [UniformController::class, 'showProduct'])->name('products.show');
            Route::put('products/{id}', [UniformController::class, 'updateProduct'])->name('products.update');
            Route::delete('products/{id}', [UniformController::class, 'destroyProduct'])->name('products.destroy');

            // Product Price Routes
            Route::get('prices/datatables', [UniformController::class, 'priceDatatables'])->name('prices.datatables');
            Route::post('prices', [UniformController::class, 'storePrice'])->name('prices.store');
            Route::get('prices/{id}', [UniformController::class, 'showPrice'])->name('prices.show');
            Route::put('prices/{id}', [UniformController::class, 'updatePrice'])->name('prices.update');
            Route::delete('prices/{id}', [UniformController::class, 'destroyPrice'])->name('prices.destroy');
            Route::put('prices/{id}/toggle-active', [UniformController::class, 'togglePriceActive'])->name('prices.toggle-active');

            // Helper Options Routes
            Route::get('get-levels/{branchId}', [UniformController::class, 'getLevelsByBranch'])->name('get-levels');
            Route::get('get-grades/{levelId}', [UniformController::class, 'getGradesByLevel'])->name('get-grades');

            Route::get('uom', [UniformController::class, 'getUom'])->name('uniform.uom');
            Route::post('uom', [UniformController::class, 'postUom'])->name('uniform.uom.post');
            Route::get('size', [UniformController::class, 'getSizes'])->name('uniform.sizes');
            Route::post('size', [UniformController::class, 'postSizes'])->name('uniform.sizes.post');
            Route::get('category', [UniformController::class, 'getCategories'])->name('uniform.categories');
            Route::post('category', [UniformController::class, 'postCategories'])->name('uniform.categories.post');
            Route::get('product', [UniformController::class, 'getProducts'])->name('uniform.products');
            Route::resource('/', UniformController::class)->parameters(['' => 'uniform']);
        });

        Route::prefix('merchandise')->name('merchandise.')->group(function () {
            Route::get('/', [MerchandiseController::class, 'dashboard'])->name('dashboard');
            Route::get('email-templates', [MerchandiseEmailTemplateController::class, 'index'])->name('email-templates');
            Route::get('email-templates/{key}/edit', [MerchandiseEmailTemplateController::class, 'edit'])
                ->where('key', 'invoice|receipt')
                ->name('email-templates.edit');
            Route::put('email-templates/{key}', [MerchandiseEmailTemplateController::class, 'update'])
                ->where('key', 'invoice|receipt')
                ->name('email-templates.update');
            Route::get('store-settings', [MerchandiseController::class, 'storeSettings'])->name('store-settings');
            Route::put('store-settings', [MerchandiseController::class, 'updateStoreSettings'])->name('store-settings.update');
            Route::get('catalog', [MerchandiseController::class, 'catalog'])->name('catalog');
            Route::put('catalog/{productId}', [MerchandiseController::class, 'updateCatalogProduct'])->name('catalog.update');

            Route::get('categories', [MerchandiseController::class, 'categories'])->name('categories');
            Route::post('categories', [MerchandiseController::class, 'storeCategory'])->name('categories.store');
            Route::put('categories/{id}', [MerchandiseController::class, 'updateCategory'])->name('categories.update');
            Route::delete('categories/{id}', [MerchandiseController::class, 'destroyCategory'])->name('categories.destroy');

            Route::get('products', [MerchandiseController::class, 'products'])->name('products');
            Route::get('products/create', [MerchandiseController::class, 'createProduct'])->name('products.create');
            Route::post('products', [MerchandiseController::class, 'storeProduct'])->name('products.store');
            Route::get('products/{id}/edit', [MerchandiseController::class, 'editProduct'])->name('products.edit');
            Route::put('products/{id}', [MerchandiseController::class, 'updateProduct'])->name('products.update');
            Route::delete('products/{id}', [MerchandiseController::class, 'destroyProduct'])->name('products.destroy');

            Route::get('inventory', [MerchandiseController::class, 'inventory'])->name('inventory');
            Route::get('selling-prices', [MerchandiseController::class, 'sellingPrices'])->name('selling-prices');
            Route::post('selling-prices/{variantId}', [MerchandiseController::class, 'updateSellingPrice'])->name('selling-prices.update');
            Route::get('selling-prices/{variantId}/history', [MerchandiseController::class, 'sellingPriceHistory'])->name('selling-prices.history');
            Route::get('stock-in', [MerchandiseController::class, 'stockIns'])->name('stock-ins');
            Route::get('stock-in/create', [MerchandiseController::class, 'createStockIn'])->name('stock-ins.create');
            Route::post('stock-in', [MerchandiseController::class, 'storeStockIn'])->name('stock-ins.store');
            Route::post('stock-in/items/{itemId}/cost', [MerchandiseController::class, 'correctStockInCost'])->name('stock-ins.correct-cost');
            Route::get('stock-opname', [MerchandiseController::class, 'stockOpnames'])->name('stock-opnames');
            Route::get('stock-opname/create', [MerchandiseController::class, 'createStockOpname'])->name('stock-opnames.create');
            Route::post('stock-opname', [MerchandiseController::class, 'storeStockOpname'])->name('stock-opnames.store');
            Route::get('stock-opname/{id}', [MerchandiseController::class, 'showStockOpname'])->name('stock-opnames.show');
            Route::get('reports', [MerchandiseController::class, 'reports'])->name('reports');

            Route::get('promotions', [MerchandiseController::class, 'promotions'])->name('promotions');
            Route::get('promotions/create', [MerchandiseController::class, 'createPromotion'])->name('promotions.create');
            Route::post('promotions', [MerchandiseController::class, 'storePromotion'])->name('promotions.store');
            Route::get('promotions/{id}/edit', [MerchandiseController::class, 'editPromotion'])->name('promotions.edit');
            Route::put('promotions/{id}', [MerchandiseController::class, 'updatePromotion'])->name('promotions.update');
            Route::delete('promotions/{id}', [MerchandiseController::class, 'destroyPromotion'])->name('promotions.destroy');

            Route::get('orders', [MerchandiseController::class, 'orders'])->name('orders');
            Route::get('orders/export', [MerchandiseController::class, 'exportOrders'])->name('orders.export');
            Route::post('orders/google-sheet', [MerchandiseController::class, 'syncOrdersToGoogleSheet'])
                ->name('orders.google-sheet');
            Route::delete('orders/{id}', [MerchandiseController::class, 'destroyExpiredOrder'])
                ->name('orders.destroy-expired');
            Route::get('orders/{id}', [MerchandiseController::class, 'showOrder'])->name('orders.show');
            Route::get('preorders', [MerchandiseController::class, 'preorders'])->name('preorders');
            Route::post('preorders/{id}/fulfill', [MerchandiseController::class, 'fulfillPreorder'])
                ->name('preorders.fulfill');
        });

        Route::prefix('price')->name('price.')->group(function () {
            Route::resource('', EnrolmentPriceController::class)->parameters(['' => 'enrolment-price']);
        });

        Route::prefix('level')->name('level.')->group(function () {
            Route::get('datatables', [LevelController::class, 'datatables'])->name('datatables');
            Route::resource('', LevelController::class)->parameters(['' => 'level']);
        });
        Route::prefix('branch')->name('branch.')->group(function () {
            Route::get('get', [BranchController::class, 'get'])->name('get');
            Route::resource('', BranchController::class)->parameters(['' => 'branch']);
        });
        Route::prefix('division')->name('division.')->group(function () {
            Route::get('datatables', [DivisionController::class, 'datatables'])->name('datatables');
            Route::get('get', [DivisionController::class, 'get'])->name('get');
            Route::resource('', DivisionController::class)->parameters(['' => 'division']);
        });
        Route::prefix('event')->name('event.')->group(function () {
            Route::get('datatables', [EventController::class, 'datatables'])->name('datatables');
            Route::get('get', [EventController::class, 'get'])->name('get');
            Route::post('{event}/copy', [EventController::class, 'copy'])->name('copy');

            Route::prefix('{event}/forms')->name('forms.')->group(function () {
                Route::get('/', [EventFormController::class, 'index'])->name('index');
                Route::get('create', [EventFormController::class, 'create'])->name('create');
                Route::post('/', [EventFormController::class, 'store'])->name('store');
                Route::post('reorder', [EventFormController::class, 'reorder'])->name('reorder');
                Route::get('{eventForm}/edit', [EventFormController::class, 'edit'])->name('edit');
                Route::put('{eventForm}', [EventFormController::class, 'update'])->name('update');
                Route::delete('{eventForm}', [EventFormController::class, 'destroy'])->name('destroy');
                Route::get('datatables', [EventFormController::class, 'datatables'])->name('datatables');
                Route::get('{eventForm}/share', [EventFormController::class, 'share'])->name('share');
                Route::get('{eventForm}/public', [EventFormController::class, 'public'])->name('public');
            });

            Route::prefix('{event}/email-templates')->name('email-templates.')->group(function () {
                Route::get('/', [EventEmailTemplateController::class, 'index'])->name('index');
                Route::get('create', [EventEmailTemplateController::class, 'create'])->name('create');
                Route::post('/', [EventEmailTemplateController::class, 'store'])->name('store');
                Route::get('{eventFormEmailTemplate}/edit', [EventEmailTemplateController::class, 'edit'])->name('edit');
                Route::put('{eventFormEmailTemplate}', [EventEmailTemplateController::class, 'update'])->name('update');
                Route::delete('{eventFormEmailTemplate}', [EventEmailTemplateController::class, 'destroy'])->name('destroy');
            });

            Route::get('{event}/preview', [EventController::class, 'preview'])->name('preview');

            Route::prefix('{event}/registrations')->name('registrations.')->group(function () {
                Route::get('/', [EventController::class, 'registrations'])->name('index');
                Route::get('datatables', [EventController::class, 'registrationsDatatables'])->name('datatables');
                Route::get('export', [EventController::class, 'exportRegistrations'])->name('export');
                Route::post('google-sheet', [EventController::class, 'syncRegistrationsToGoogleSheet'])->name('google-sheet');
            });

            Route::get('{event}/registration/{registration}', [EventController::class, 'showRegistration'])->name('registration.show');
            Route::get('{event}/registration/{registration}/attachment', [EventController::class, 'attachment'])->name('registration.attachment');
            Route::delete('{event}/registration/{registration}', [EventController::class, 'deleteRegistration'])->name('registration.delete');
            Route::post('delete/many', [EventController::class, 'deleteMany'])->name('deleteMany');

            Route::resource('', EventController::class)->parameters(['' => 'event']);
        });
        Route::prefix('email-campaigns')->name('email-campaigns.')->group(function () {
            Route::get('/', [BlastMessageController::class, 'index'])->name('index');
            Route::get('/datatables', [BlastMessageController::class, 'datatables'])->name('datatables');
            Route::get('/create', [BlastMessageController::class, 'create'])->name('create');
            Route::get('/{campaign}/recipients', [BlastMessageController::class, 'recipients'])->name('recipients');
            Route::get('/{campaign}/recipients/datatables', [BlastMessageController::class, 'recipientDatatables'])->name('recipients.datatables');
            Route::get('/{campaign}/recipients/{recipient}/message', [BlastMessageController::class, 'recipientMessage'])->name('recipients.message');
            Route::post('/{campaign}/recipients/{recipient}/resend', [BlastMessageController::class, 'resendRecipient'])->name('recipients.resend');
            Route::put('/{campaign}/message', [BlastMessageController::class, 'updateMessage'])->name('message.update');
            Route::get('/{campaign}/attachments/{attachment}', [BlastMessageController::class, 'attachment'])->name('attachments.show');
            Route::get('/{campaign}', [BlastMessageController::class, 'show'])->name('show');
            Route::get('/{campaign}/edit', [BlastMessageController::class, 'edit'])->name('edit');
            Route::post('/', [BlastMessageController::class, 'store'])->name('store');
            Route::put('/{campaign}', [BlastMessageController::class, 'update'])->name('update');
            Route::post('/{campaign}/send', [BlastMessageController::class, 'send'])->name('send');
            Route::delete('/{campaign}', [BlastMessageController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('blast')->name('blast.')->group(function () {
            Route::get('email', [BlastMessageController::class, 'email'])->name('email');
            Route::get('email/form', [BlastMessageController::class, 'emailForm'])->name('email.form');
            Route::get('whatsapp', [BlastMessageController::class, 'whatsapp'])->name('whatsapp');
        });
        Route::prefix('setting')->name('setting.')->group(function () {
            Route::get('/gSheet-master', [GoogleSheetMasterController::class, 'index'])->name('google-sheet-master.index');
            Route::put('/gSheet-master/{integrationKey}', [GoogleSheetMasterController::class, 'update'])->name('google-sheet-master.update');
            Route::post('/gSheet-master/school-visit/sync', [GoogleSheetMasterController::class, 'syncSchoolVisit'])->name('google-sheet-master.school-visit.sync');
            Route::get('/password/change', [AuthController::class, 'edit']);
            Route::post('/password/change', [AuthController::class, 'update']);

            Route::get('/form', [SettingController::class, 'index']);
            Route::post('/form/wa', [SettingController::class, 'postWA']);
            Route::put('/form/wa', [SettingController::class, 'putWA']);

            Route::get('/form/email', [SettingController::class, 'emailCreateForm']);
            Route::get('/form/email/{id}', [SettingController::class, 'emailEditForm']);
            Route::put('/form/email', [SettingController::class, 'putEmail']);
            Route::post('/form/email', [SettingController::class, 'postEmail']);

            Route::prefix('year')->name('year.')->group(function () {
                Route::get('datatables', [AcademicYearController::class, 'datatables'])->name('datatables');
                Route::get('get', [AcademicYearController::class, 'get'])->name('get');
                Route::resource('', AcademicYearController::class)->parameters(['' => 'year']);
            });

            Route::prefix('statement')->name('statement.')->group(function () {
                Route::get('/', [AdmissionStatementDocumentController::class, 'index'])->name('index');
                Route::get('/create', [AdmissionStatementDocumentController::class, 'create'])->name('create');
                Route::post('/', [AdmissionStatementDocumentController::class, 'store'])->name('store');
                Route::get('/{document}/edit', [AdmissionStatementDocumentController::class, 'edit'])->name('edit');
                Route::put('/{document}', [AdmissionStatementDocumentController::class, 'update'])->name('update');
                Route::get('/{document}/preview', [AdmissionStatementDocumentController::class, 'preview'])->name('preview');
                Route::post('/{document}/duplicate', [AdmissionStatementDocumentController::class, 'duplicate'])->name('duplicate');
                Route::post('/{document}/publish', [AdmissionStatementDocumentController::class, 'publish'])->name('publish');
                Route::post('/{document}/archive', [AdmissionStatementDocumentController::class, 'archive'])->name('archive');
                Route::delete('/{document}', [AdmissionStatementDocumentController::class, 'destroy'])->name('destroy');
            });
            Route::prefix('financial-document')->name('financial-document.')->group(function () {
                Route::get('/', [FinancialDocumentController::class, 'index'])->name('index');
                Route::get('/create', [FinancialDocumentController::class, 'create'])->name('create');
                Route::post('/', [FinancialDocumentController::class, 'store'])->name('store');
                Route::get('/{document}/edit', [FinancialDocumentController::class, 'edit'])->name('edit');
                Route::put('/{document}', [FinancialDocumentController::class, 'update'])->name('update');
                Route::get('/{document}/preview', [FinancialDocumentController::class, 'preview'])->name('preview');
                Route::post('/{document}/duplicate', [FinancialDocumentController::class, 'duplicate'])->name('duplicate');
                Route::post('/{document}/publish', [FinancialDocumentController::class, 'publish'])->name('publish');
                Route::post('/{document}/archive', [FinancialDocumentController::class, 'archive'])->name('archive');
                Route::delete('/{document}', [FinancialDocumentController::class, 'destroy'])->name('destroy');
            });
            Route::get('discount-rule/datatables', [EnrolmentDiscountRuleController::class, 'datatables'])->name('discount-rule.datatables');
            Route::resource('discount-rule', EnrolmentDiscountRuleController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::get('registration-place/datatables', [RegistrationPlaceController::class, 'datatables'])->name('registration-place.datatables');
            Route::resource('registration-place', RegistrationPlaceController::class)->only(['index', 'store', 'update', 'destroy']);
            // Route::resource('', DivisionController::class)->parameters(['' => 'division']);
        });
        Route::resource('holiday', HolidayController::class)->parameters(['' => 'holiday']);

        Route::prefix('applicant')->name('applicant.')->group(function () {
            Route::get('enrolment/{id}/all', [AdmissionController::class, 'downloadAllDocuments'])->name('downloadAllDocuments');
            Route::get('enrolment/{id}/{type?}', [AdmissionController::class, 'viewEnrolment'])->name('viewEnrolment');
            Route::resource('', AdmissionController::class)->parameters(['' => 'applicant']);
        });
    });
});
