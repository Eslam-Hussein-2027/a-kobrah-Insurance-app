<?php

use App\Enums\UserDocumentType;
use App\Enums\UserRole;
use App\Http\Controllers\Api\V1\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\EuroAssistController;
use App\Http\Controllers\Api\V1\Admin\InsuranceRequestController as AdminInsuranceRequestController;
use App\Http\Controllers\Api\V1\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\V1\Admin\PolicyController as AdminPolicyController;
use App\Http\Controllers\Api\V1\Admin\PolicyPaymentController;
use App\Http\Controllers\Api\V1\Admin\PricingController;
use App\Http\Controllers\Api\V1\Admin\RegulatorController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CoverageTypeController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\InsuranceRequestController;
use App\Http\Controllers\Api\V1\InsuredPersonController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PaymentWebhookController;
use App\Http\Controllers\Api\V1\PolicyController;
use App\Http\Controllers\Api\V1\PolicyVerificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\QuoteController;
use App\Http\Controllers\Api\V1\TravelController;
use App\Http\Controllers\Api\V1\VehicleController;
use App\Http\Middleware\LogAdminActions;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1  (prefix: /api/v1, name: api.v1.*)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->name('api.v1.')->group(function () {

    // ------------------------------------------------------------ Public

    Route::prefix('auth')->name('auth.')->group(function () {
        // Customer app: phone + password. SMS codes confirm the phone at sign-up and for a forgotten password.
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:auth')->name('register');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
        Route::post('password/forgot', [AuthController::class, 'forgotPassword'])->middleware('throttle:auth')->name('password.forgot');
        Route::post('password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:auth')->name('password.reset');
        // Dashboard login (admin / surveyor / workshop).
        Route::post('staff/login', [AuthController::class, 'staffLogin'])->middleware('throttle:login')->name('staff.login');
        Route::post('staff/login/verify', [AuthController::class, 'staffVerify'])->middleware('throttle:auth')->name('staff.login.verify');
    });

    Route::middleware('throttle:public')->group(function () {
        Route::get('coverage-types', [CoverageTypeController::class, 'index'])->name('coverage-types.index');
        Route::get('products', [CatalogController::class, 'products'])->name('products.index');
        Route::get('product-groups', [CatalogController::class, 'groups'])->name('products.groups');
        Route::get('company', [CatalogController::class, 'company'])->name('company.show');
    });

    Route::get('policies/verify', PolicyVerificationController::class)
        ->middleware('throttle:policy-verification')
        ->name('policies.verify');

    // Server-to-server notifications from payment providers.
    Route::post('payments/webhook/{gateway}', PaymentWebhookController::class)
        ->middleware('throttle:webhooks')
        ->name('payments.webhook');

    // Private files: access is granted by the temporary URL signature.
    Route::get('files/users/{user}/{type}', [FileController::class, 'userDocument'])
        ->whereIn('type', UserDocumentType::values())
        ->middleware(['signed', 'throttle:public'])
        ->name('files.user-document');
    Route::get('files/requests/{document}', [FileController::class, 'requestDocument'])
        ->middleware(['signed', 'throttle:public'])
        ->name('files.request-document');

    // ------------------------------------------------------------ Authenticated

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('auth/password/change', [AuthController::class, 'changePassword'])->middleware('throttle:auth')->name('auth.password.change');

        // Customer app
        Route::middleware('role:'.UserRole::Customer->value)->group(function () {
            Route::patch('me', [ProfileController::class, 'update'])->name('me.update');
            Route::post('me/documents', [ProfileController::class, 'uploadDocuments'])->name('me.documents');

            Route::get('vehicles/options', [VehicleController::class, 'options'])->name('vehicles.options');
            Route::get('vehicles/regulator-classes/{typeId}', [VehicleController::class, 'regulatorClasses'])
                ->where('typeId', '[A-Za-z0-9\-]{1,50}')
                ->name('vehicles.regulator-classes');
            Route::apiResource('vehicles', VehicleController::class);

            Route::post('quotes', [QuoteController::class, 'store'])->name('quotes.store');
            Route::post('quotes/estimate', [QuoteController::class, 'estimate'])->name('quotes.estimate');

            // Travel insurance and the people it covers (switched off unless offered).
            Route::middleware('offered:travel')->group(function () {
                Route::get('persons/options', [InsuredPersonController::class, 'options'])->name('persons.options');
                Route::apiResource('persons', InsuredPersonController::class)->parameters(['persons' => 'person']);
                Route::get('travel/options', [TravelController::class, 'options'])->name('travel.options');
                Route::post('quotes/travel', [TravelController::class, 'quote'])->name('quotes.travel');
                // May create a draft at Euro Assist: limited per customer.
                Route::post('travel/estimate', [TravelController::class, 'estimate'])->middleware('throttle:travel-price')->name('travel.estimate');
                Route::post('travel/price', [TravelController::class, 'price'])->middleware('throttle:travel-price')->name('travel.price');
                Route::post('policies/travel', [TravelController::class, 'store'])->middleware('throttle:travel-price')->name('policies.travel.store');
            });

            Route::get('requests', [InsuranceRequestController::class, 'index'])->name('requests.index');
            Route::post('requests', [InsuranceRequestController::class, 'store'])->name('requests.store');
            Route::get('requests/{insuranceRequest}', [InsuranceRequestController::class, 'show'])->whereNumber('insuranceRequest')->name('requests.show');
            Route::post('requests/{insuranceRequest}/cancel', [InsuranceRequestController::class, 'cancel'])->whereNumber('insuranceRequest')->name('requests.cancel');

            Route::get('policies', [PolicyController::class, 'index'])->name('policies.index');
            Route::post('policies', [PolicyController::class, 'store'])->name('policies.store');
            Route::get('policies/{policy}', [PolicyController::class, 'show'])->whereNumber('policy')->name('policies.show');
            Route::post('policies/{policy}/cancel', [PolicyController::class, 'cancel'])->whereNumber('policy')->name('policies.cancel');
            Route::get('policies/{policy}/pdf', [PolicyController::class, 'downloadPdf'])->whereNumber('policy')->name('policies.pdf');

            Route::post('policies/{policy}/pay-online', [PaymentController::class, 'payOnline'])->whereNumber('policy')->name('policies.pay-online');
            Route::get('payments/options', [PaymentController::class, 'options'])->name('payments.options');
            Route::get('payments/{payment}', [PaymentController::class, 'show'])->whereNumber('payment')->name('payments.show');
            Route::post('payments/{payment}/confirm', [PaymentController::class, 'confirm'])
                ->whereNumber('payment')
                ->middleware('throttle:payment-otp')
                ->name('payments.confirm');
        });

        // Admin dashboard
        Route::prefix('admin')->name('admin.')->middleware(['role:'.UserRole::Admin->value, LogAdminActions::class])->group(function () {
            Route::get('stats', DashboardController::class)->name('stats');

            Route::get('policies', [AdminPolicyController::class, 'index'])->name('policies.index');
            Route::get('policies/{policy}', [AdminPolicyController::class, 'show'])->whereNumber('policy')->name('policies.show');
            Route::post('policies/{policy}/cancel', [AdminPolicyController::class, 'cancel'])->whereNumber('policy')->name('policies.cancel');
            Route::get('policies/{policy}/pdf', [AdminPolicyController::class, 'pdf'])->whereNumber('policy')->name('policies.pdf');
            Route::post('policies/{policy}/confirm-office-payment', [PolicyPaymentController::class, 'confirmOffice'])
                ->whereNumber('policy')
                ->name('policies.confirm-office-payment');

            // Insurance Supervisory Authority (LISA): state, pool, and paid policies it has not issued.
            Route::get('regulator', [RegulatorController::class, 'show'])->name('regulator.show');
            Route::post('policies/{policy}/regulator/retry', [RegulatorController::class, 'retry'])->whereNumber('policy')->name('policies.regulator.retry');
            Route::post('policies/{policy}/regulator/refund', [RegulatorController::class, 'refund'])->whereNumber('policy')->name('policies.regulator.refund');
            Route::post('policies/{policy}/regulator/cancel', [RegulatorController::class, 'cancel'])->whereNumber('policy')->name('policies.regulator.cancel');
            Route::post('policies/{policy}/euroassist/retry', [EuroAssistController::class, 'retry'])->whereNumber('policy')->name('policies.euroassist.retry');
            Route::post('policies/{policy}/euroassist/refund', [EuroAssistController::class, 'refund'])->whereNumber('policy')->name('policies.euroassist.refund');

            Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');

            Route::get('requests', [AdminInsuranceRequestController::class, 'index'])->name('requests.index');
            Route::get('requests/{insuranceRequest}', [AdminInsuranceRequestController::class, 'show'])->whereNumber('insuranceRequest')->name('requests.show');
            Route::post('requests/{insuranceRequest}/respond', [AdminInsuranceRequestController::class, 'respond'])
                ->whereNumber('insuranceRequest')
                ->name('requests.respond');

            Route::get('customers', [AdminCustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/{customer}', [AdminCustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
            Route::patch('customers/{customer}', [AdminCustomerController::class, 'update'])->whereNumber('customer')->name('customers.update');

            Route::get('pricing', [PricingController::class, 'index'])->name('pricing.index');
            Route::patch('coverage-types/{coverageType}', [PricingController::class, 'updateCoverageType'])->name('coverage-types.update');
            Route::post('pricing-factors', [PricingController::class, 'storeFactor'])->name('pricing-factors.store');
            Route::put('pricing-factors/{pricingFactor}', [PricingController::class, 'updateFactor'])->name('pricing-factors.update');
            Route::delete('pricing-factors/{pricingFactor}', [PricingController::class, 'destroyFactor'])->name('pricing-factors.destroy');
            Route::middleware('offered:travel')->group(function () {
                Route::post('travel-rates', [PricingController::class, 'storeTravelRate'])->name('travel-rates.store');
                Route::patch('travel-rates/{travelRate}', [PricingController::class, 'updateTravelRate'])->name('travel-rates.update');
            });
        });
    });
});
