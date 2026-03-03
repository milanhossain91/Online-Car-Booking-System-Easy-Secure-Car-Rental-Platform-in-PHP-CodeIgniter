<?php

// use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\MrrController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\VatRateController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CashBalanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\GenericController;
use App\Http\Controllers\StrengthController;
use App\Http\Controllers\EcomPackNameController;
use App\Http\Controllers\Api\RolesController;
use App\Http\Controllers\Api\SalesController;
use App\Http\Controllers\Api\SaleReturnController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ExpenseHeadController;
use App\Http\Controllers\SubcategoryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\InvoiceReturnController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\Api\PermissionsController;
use App\Http\Controllers\EmpSalIncrementController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\TransferBalanceController;
use App\Http\Controllers\ExpenseAttachmentController;
use App\Http\Controllers\ManufacturerController;
use App\Http\Controllers\WhatsAppController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\AdditionalCashesController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\HostController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyLocationController;
use App\Http\Controllers\PropertyReviewController;
use App\Http\Controllers\PropertyBookingController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\Api\Admin\HostController as AdminHostController;
use App\Http\Controllers\Api\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Api\Admin\ReserveController as AdminReserveController;
use App\Http\Controllers\Api\Admin\HomePageController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\Api\Auth\GoogleLoginController;
use App\Http\Controllers\Api\Auth\FacebookLoginController;
use App\Http\Controllers\Api\Admin\ContactPageController;
use App\Http\Controllers\Api\Admin\FaqController;
use App\Http\Controllers\Api\Admin\AboutPageController;
use App\Http\Controllers\Api\Admin\AboutSectionController;
use App\Http\Controllers\Api\Admin\BlogTagController as AdminBlogTagController;
use App\Http\Controllers\Api\Admin\BlogCategoryController as AdminBlogCategoryController;
use App\Http\Controllers\Api\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Api\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Api\Admin\BlogPageController as AdminBlogPageController;
use App\Http\Controllers\Api\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Api\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Api\Admin\PageController as AdminPageController;
use App\Http\Controllers\Api\Admin\SeoController;
use App\Http\Controllers\Api\Admin\SubscriberController as AdminSubscriberController;
use App\Http\Controllers\Api\HostDashboardController;
use App\Http\Controllers\Api\Admin\CurrencyController as AdminCurrencyController;
use App\Http\Controllers\Api\Admin\LanguageController;
use App\Http\Controllers\PropertyRoomTypeController;
use App\Http\Controllers\AmenityAndFacilityController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\Admin\BookingController As AdminBookingController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
// Public Routes

Route::get('/auth/google', [GoogleLoginController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [GoogleLoginController::class, 'handleGoogleCallback']);

Route::get('/auth/facebook', [FacebookLoginController::class, 'redirectToFacebook']);
Route::get('/auth/facebook/callback', [FacebookLoginController::class, 'handleFacebookCallback']);



Route::post('/register', [UserController::class, 'register']);
Route::post('/user_register', [UserController::class, 'user_register']);
Route::post('/host_register', [UserController::class, 'host_register']);

Route::post('/login', [UserController::class, 'login']);
Route::post('/user_login', [UserController::class, 'user_login']);

Route::get('/dashboard_without_auth', [DashboardController::class, 'index']);
// Private Routes
Route::middleware(['auth:sanctum'])->group(function () {
  Route::get('/auth/check', function () {
    return response()->json([
      'message' => 'authenticated',
      'status' => 'success',
    ]);
  });


  Route::post('/logout', [UserController::class, 'logout']);
  Route::get('/loggeduser', [UserController::class, 'logged_user']);
//   Route::post('/changepassword', [UserController::class, 'change_password']);
//   Route::post('/password-change/{id}', [UserController::class, 'passwordChange']);


// Logged-in user
Route::post('/change-password', [UserController::class, 'changePassword']);

// Admin reset
//Route::post('/users/{id}/change-password', [UserController::class, 'adminChangePassword']);
//shantana
Route::prefix('admin')->group(function () {
    Route::delete('/host_delete/{id}', [AdminHostController::class,'destroy']);
    Route::post('/host_varified/{id}', [AdminHostController::class,'hostVarified']);
    Route::get('/host_all', [AdminPropertyController::class,'allHost']);
    Route::get('/property_list', [AdminPropertyController::class,'index']);
    Route::get('/property_list/{id}', [AdminPropertyController::class,'show']);
    Route::post('/change_property_status/{id}', [AdminPropertyController::class,'statusChange']);
    Route::post('/change_property_approval/{id}', [AdminPropertyController::class,'propertyApproval']);
    Route::delete('/delete_property/{id}', [AdminPropertyController::class,'destroy']);
    Route::post('/updateProperty/{id}', [AdminPropertyController::class,'propertyUpdate']);
    Route::get('/get_reserved_property_all', [AdminReserveController::class,'get_reserved_property_all']);
    Route::apiResource('home_page', HomePageController::class);
    Route::apiResource('currencies', AdminCurrencyController::class);
    Route::post('currencies/{id}/restore', [AdminCurrencyController::class, 'restore']);
	
	  Route::apiResource('amenities-and-facilities', AmenityAndFacilityController::class);
	  Route::get('/amenityandfacilitytype', [AmenityAndFacilityController::class,'amenityAndFacilityType']);

    //contact

    Route::post('/contact_page/{contactPageId}/faq', [ContactPageController::class, 'storeFAQ']);
    Route::put('/contact_page/{contactPageId}/faq', [ContactPageController::class, 'updateFAQ']);
    Route::post('/contact_page', [ContactPageController::class, 'store']);
    Route::put('/contact_page/{id}', [ContactPageController::class, 'update']);
    // Route::get('/contact_page/{id}', [ContactPageController::class, 'show']);
    
    //FAQs
   Route::prefix('faqs')->group(function () {
        Route::get('/{id}', [FaqController::class, 'index']);
        Route::post('/', [FaqController::class, 'store']);
        Route::put('/{id}', [FaqController::class, 'update']);
        Route::post('/detail', [FaqController::class, 'storeDetail']);
        Route::put('/detail/{id}', [FaqController::class, 'updateDetail']);
        Route::delete('/detail/{id}', [FaqController::class, 'destroyDetail']);

    });
    Route::get('/faq_category',[FaqController::class,'ShowFaqCategory']);
    Route::post('/faq_category',[FaqController::class,'storeFaqCategory']);
    Route::put('/faq_category/{id}',[FaqController::class,'updateFaqCategory']);
    Route::delete('/faq_category/{id}',[FaqController::class,'deleteFaqCategory']);
        
    Route::get('/about', [AboutPageController::class, 'index']);
    Route::get('/about/{id}', [AboutPageController::class, 'show']);
    Route::post('/about', [AboutPageController::class, 'store']);
    Route::put('/about/{id}', [AboutPageController::class, 'update']);
    Route::delete('/about/{id}', [AboutPageController::class, 'destroy']);

    Route::get('/about/{id}/sections/all', [AboutSectionController::class, 'getSection']);
    Route::get('/about/{id}/sections', [AboutSectionController::class, 'index']);
    Route::post('/about/sections', [AboutSectionController::class, 'storeMultiple']);
    Route::put('/about/sections/{id}', [AboutSectionController::class, 'update']);
    Route::delete('/about/sections/{id}', [AboutSectionController::class, 'destroy']);

    Route::get('about_page',           [AboutPageController::class, 'index']);
    Route::get('about_page/{id}',      [AboutPageController::class, 'show']);
    Route::post('about_page',          [AboutPageController::class, 'store']);
    Route::post('about_page/update',     [AboutPageController::class, 'update']);
    Route::delete('about_page/{id}',   [AboutPageController::class, 'destroy']);
    Route::delete('about_page/sections/{id}', [AboutPageController::class, 'destroySection']);

    
    Route::apiResource('blog_categories', AdminBlogCategoryController::class);
    Route::apiResource('blog_tags', AdminBlogTagController::class);
    Route::apiResource('blogs',  AdminBlogController::class);
    Route::apiResource('comments',AdminCommentController::class);
    Route::apiResource('blog_page', AdminBlogPageController::class);
    Route::post('/seo', [SeoController::class, 'store']);
    Route::put('/seo', [SeoController::class, 'update']);
    Route::apiResource('menus', AdminMenuController::class);
    Route::apiResource('settings', AdminSettingsController::class);
    Route::apiResource('pages', AdminPageController::class);
    Route::apiResource('subscribers', AdminSubscriberController::class);
    Route::apiResource('languages', LanguageController::class);

    // Route::get('bookings',                       [AdminBookingController::class, 'index']);
    // Route::get('bookings/{id}',                  [AdminBookingController::class, 'show']);
    // Route::patch('bookings/{id}/confirm',        [AdminBookingController::class, 'confirm']);
    // Route::patch('bookings/{id}/reject',         [AdminBookingController::class, 'reject']);
    // Route::patch('bookings/{id}/complete',       [AdminBookingController::class, 'complete']);
    // Route::patch('bookings/{id}/cancel',         [AdminBookingController::class, 'cancel']);
    // Route::patch('bookings/{id}/payment',        [AdminBookingController::class, 'updatePayment']);
    // Route::delete('bookings/{id}',               [AdminBookingController::class, 'destroy']);


});
    Route::get('bookings',                       [AdminBookingController::class, 'index']);
    Route::get('bookings/{id}',                  [AdminBookingController::class, 'show']);
    Route::patch('bookings/{id}/confirm',        [AdminBookingController::class, 'confirm']);
    Route::patch('bookings/{id}/reject',         [AdminBookingController::class, 'reject']);
    Route::patch('bookings/{id}/complete',       [AdminBookingController::class, 'complete']);
    Route::patch('bookings/{id}/cancel',         [AdminBookingController::class, 'cancel']);
    Route::patch('bookings/{id}/payment',        [AdminBookingController::class, 'updatePayment']);
    Route::delete('bookings/{id}',               [AdminBookingController::class, 'destroy']);

  Route::get('properties/{id}/availability',   [BookingController::class, 'availability']);
  Route::get('properties/{id}/price-estimate', [BookingController::class, 'priceEstimate']);
  Route::get('bookings',              [BookingController::class, 'index']);
  Route::post('bookings',             [BookingController::class, 'store']);
  Route::get('bookings/{id}',         [BookingController::class, 'show']);
  Route::post('bookings/{id}/cancel', [BookingController::class, 'cancel']);

  Route::get('/host_dashboard_overview', [HostDashboardController::class, 'overview']);
  Route::get('/host_payout_history', [HostDashboardController::class, 'payout_history']);
  Route::get('/host_payout_method', [HostDashboardController::class, 'payout_method']);
  Route::get('/host_dashboard', [HostDashboardController::class, 'dashboard']);
  Route::get('/host_calender', [HostDashboardController::class, 'calender']);
  // Dashboard
  Route::get('/dashboard', [DashboardController::class, 'index']);

  // Customer
  Route::get('/all-customers-paginated', [CustomerController::class, 'allCustomersPaginated']);
  Route::resource('customers', CustomerController::class);
  Route::get('customer-transaction/{id}', [CustomerController::class, 'customerTransaction']);
  Route::get('customer-last-day-transaction/{id}', [CustomerController::class, 'customerLastDayTransaction']);
  Route::post('customer-update/{id}', [CustomerController::class, 'update']);
  Route::post('customer-received/{id}', [CustomerController::class, 'received']);
  Route::delete('customer-destroy/{id}', [CustomerController::class, 'destroy']);
  Route::get('/customer_all', [CustomerController::class, 'customer_all']);
  Route::get('/customer/search', [CustomerController::class, 'search']);

  // Product
  Route::get('/all-products-paginated', [ProductController::class, 'allProductsPaginated']);


  //List
  Route::get('/role_list', [UserController::class, 'role_list']);
  Route::get('/permission_list', [UserController::class, 'permission_list']);
  Route::get('/user_list', [UserController::class, 'user_list']);
  Route::get('/all_user_list', [UserController::class, 'all_user_list']);

  Route::get('/user_show/{id}', [UserController::class, 'show']);

  //User Update
  Route::get('/user_edit/{id}', [UserController::class, 'user_edit']);
  Route::put('/user_update/{id}', [UserController::class, 'user_update']);

  Route::get('/role_wise_user', [UserController::class, 'role_wise_user']);

  //User Update
  // Route::put('/user_update/{id}', [UserController::class, 'user_update']);

  //User Delete
  Route::delete('/user_delete/{id}', [UserController::class, 'user_delete']);

  //Assign Permission
  Route::put('/assign_permission/{id}', [UserController::class, 'assign_permission']);
  Route::get('/user/search', [UserController::class, 'search']);

  //role & permission
  Route::resource('roles', RolesController::class);
  Route::resource('permissions', PermissionsController::class);


  Route::resource('assets', AssetController::class);
  Route::resource('banks', BankController::class);
  Route::resource('categories', CategoryController::class);  // Checked
  Route::get('/category_all', [CategoryController::class, 'category_all']);
  Route::resource('subcategories', SubcategoryController::class);
  Route::get('/subcategory_all', [SubcategoryController::class, 'subcategory_all']);


  // Supplier
  Route::resource('suppliers', SupplierController::class);
  Route::post('supplier-update/{id}', [SupplierController::class, 'update']);
  Route::post('supplier-paid/{id}', [SupplierController::class, 'paid']);
  Route::get('/suppliers/purchases/{slug}', [SupplierController::class, 'supplierPurchases']);
  Route::get('/supplier/ledger/{slug}', [SupplierController::class, 'specificSupplierLedger']);
  Route::get('/supplier/search', [SupplierController::class, 'search']);
  Route::get('/all-suppliers-paginated', [SupplierController::class, 'allSuppliersPaginated']);
  Route::get('supplier-transaction/{id}', [SupplierController::class, 'supplierTransaction']);

  // Expense
  Route::resource('expense_heads', ExpenseHeadController::class);
  Route::get('/expense_head_all', [ExpenseHeadController::class, 'expense_head_all']);
  Route::resource('expenses', ExpenseController::class);
  Route::get('/expense_all', [ExpenseController::class, 'expense_all']);
  Route::get('/all-expenses-paginated', [ExpenseController::class, 'allExpensesPaginated']);
  Route::resource('expense_attachments', ExpenseAttachmentController::class);
  Route::post('expense-update/{id}', [ExpenseController::class, 'update']);

  Route::resource('sales', SalesController::class);
  Route::get('/get-sales-payment-method-wise-due', [SalesController::class, 'paymentMethodWiseDue']);
  Route::get('/get_sale', [SalesController::class, 'get_sale']);
  Route::get('/all-sales-paginated', [SalesController::class, 'allSalesPaginated']);
  Route::get('sales/products/search', [SalesController::class, 'search']);
  Route::get('sales/products_with_generic/{generic_id}/{branch_id}', [SalesController::class, 'productsWithGeneric']);
  Route::get('verify-sales-list', [SalesController::class, 'verifySalesList']);
  Route::post('/sale/verified/{id}', [SalesController::class, 'verified']);
  Route::get('/sale/suspended/{id}', [SalesController::class, 'suspended']);
  Route::post('/sale/request-to-suspend/{id}', [SalesController::class, 'requestToSuspend']);


  // Additional Cashes

  Route::resource('additional_cashes', AdditionalCashesController::class);
  Route::get('/all-additional-cash-paginated', [AdditionalCashesController::class, 'allAdditionalCashPaginated']);
  Route::post('additional-cash-update/{id}', [AdditionalCashesController::class, 'update']);

  // Asset Excel
  Route::post('/asset-upload', [AssetController::class, 'upload']);
  Route::get('/asset-export', [AssetController::class, 'export']);

  //Supplier Excel
  // Route::post('/supplier-upload', [SupplierController::class, 'upload']);
  // Route::get('/supplier-export', [SupplierController::class, 'export']);


  //Bank Excel
  Route::post('/bank-upload', [BankController::class, 'upload']);
  Route::get('/bank-export', [BankController::class, 'export']);

  //Expense Head
  Route::post('/expense-head-upload', [ExpenseHeadController::class, 'upload']);
  Route::get('/expense-head-export', [ExpenseHeadController::class, 'export']);

  //Sub Category
  Route::post('/subcategory-upload', [SubcategoryController::class, 'upload']);
  Route::get('/subcategory-export', [SubcategoryController::class, 'export']);

  //Product

  Route::get('/products/search', [ProductController::class, 'search']);
  Route::get('/only-products/search', [ProductController::class, 'onlySearch']);
  Route::get('/product/get-product', [ProductController::class, 'getProduct']);
  Route::get('/products/search-from-pos', [ProductController::class, 'searchFromPos']);
  Route::get('/all-products', [ProductController::class, 'allProducts']);

  Route::get('/all-products-for-select', [ProductController::class, 'allProductsForSelect']);
  Route::get('/generate-itemcode', [ProductController::class, 'generateItemCode']);
  Route::get('/products-by-sub-categories/{catSlug}/{subCatSlug}', [ProductController::class, 'productsBySubCategory']);
  Route::get('/all-products-by-sub-categories/{catSlug}/{subCatSlug}', [ProductController::class, 'allProductsBySubCategory']);
  Route::apiResource('products', ProductController::class);
  Route::post('/product-import', [ProductController::class, 'import']);
  Route::get('/product-import-template', [ProductController::class, 'importTemplate']);
  Route::post('/product-upload', [ProductController::class, 'upload']);
  Route::post('/product-store', [ProductController::class, 'store']);
  Route::get('/product-edit/{id}', [ProductController::class, 'edit']);
  Route::post('/product-update/{id}', [ProductController::class, 'update']);
  Route::post('/product-price-editable/{id}', [ProductController::class, 'productPriceEditable']);
  Route::delete('/product-delete/{id}', [ProductController::class, 'product_delete']);
  Route::get('/product-export', [ProductController::class, 'export']);

  //Expense Attachment
  Route::post('/expense-attachment-upload', [ExpenseAttachmentController::class, 'upload']);
  Route::get('/expense-attachment-export', [ExpenseAttachmentController::class, 'export']);

  //Expense
  Route::post('/expense-upload', [ExpenseController::class, 'upload']);
  Route::get('/expense-export', [ExpenseController::class, 'export']);

  // Currency routes
  Route::get('/currencies/search', [CurrencyController::class, 'search']);
  Route::get('/all-currencies', [CurrencyController::class, 'allCurrencies']);
  Route::apiResource('currencies', CurrencyController::class);

  // Unit routes
  Route::get('/units/search', [UnitController::class, 'search']);
  Route::get('/all-units', [UnitController::class, 'allUnits']);
  Route::apiResource('units', UnitController::class);

  // VAT-RATE routes
  Route::get('/vat-rates/search', [VatRateController::class, 'search']);
  Route::get('/all-vat-rates', [VatRateController::class, 'allVatRates']);
  Route::apiResource('vat-rates', VatRateController::class);

  // Brand routes
  Route::get('/brands/search', [BrandController::class, 'search']);
  Route::get('/all-brands', [BrandController::class, 'allBrands']);
  Route::apiResource('brands', BrandController::class);

  // Payment method routes
  Route::get('/payment-methods/search', [PaymentMethodController::class, 'search']);
  Route::get('/all-payment-methods', [PaymentMethodController::class, 'allMethods']);
  Route::apiResource('payment-methods', PaymentMethodController::class);

  // Departments routes
  Route::get('/all-departments', [DepartmentController::class, 'allDepartments']);
  Route::apiResource('departments', DepartmentController::class);

  // Employee routes
  Route::get('/all-employees', [EmployeeController::class, 'allEmployees']);
  Route::apiResource('employees', EmployeeController::class);

  // Specific employee payroll
  Route::get('/employee-payroll/{slug}', [EmployeeController::class, 'employeePayroll']);

  // Specific employee salary increments
  Route::get('/employee-increments/{slug}', [EmployeeController::class, 'employeeIncrements']);

  // Employee salary increment routes
  Route::get('/all-increments', [EmpSalIncrementController::class, 'allIncrements']);
  Route::apiResource('increments', EmpSalIncrementController::class);


  // Purchase routes
  Route::get('/purchases/search', [PurchaseController::class, 'search']);
  Route::post('/purchase/verified/{id}', [PurchaseController::class, 'verified']);
  Route::get('/purchase/suspended/{id}', [PurchaseController::class, 'suspended']);
  Route::post('/purchase/request-to-suspend/{id}', [PurchaseController::class, 'requestToSuspend']);

  Route::apiResource('purchases', PurchaseController::class);
  Route::get('/all-purchases-paginated', [PurchaseController::class, 'allPurchasesPaginated']);
  Route::get('/all-verify-purchases-paginated', [PurchaseController::class, 'allVerifyPurchasesPaginated']);

  Route::get('/purchases-edit', [PurchaseController::class, 'purchasesEdit']);
  Route::post('/purchase-update/{id}', [PurchaseController::class, 'update']);
  Route::get('/purchase/products/search', [PurchaseController::class, 'productSearch']);




  // Invoice routes

  Route::apiResource('invoices', InvoiceController::class);

  Route::apiResource('invoice-returns', InvoiceReturnController::class);

  // Account routes
  // Route::get('/accounts/search', [AccountController::class, 'search']);
  Route::get('/all-accounts', [AccountController::class, 'allAccounts']);
  Route::get('/accounts/transactions/{slug}', [AccountController::class, 'accountTransactions']);
  // Route::get('/accounts/transactions/{slug}/search', [AccountController::class, 'searchTransactions']);
  Route::apiResource('accounts', AccountController::class);

  // Balance routes
  Route::get('/balances/search', [BalanceController::class, 'search']);
  Route::get('/all-balances', [BalanceController::class, 'allBalances']);
  Route::apiResource('balances', BalanceController::class);

  // Transfer balance routes
  Route::get('/balance-transfers/search', [TransferBalanceController::class, 'search']);
  Route::get('/all-balance-transfers', [TransferBalanceController::class, 'allBalances']);
  Route::apiResource('balance-transfers', TransferBalanceController::class);

  // Balance transfers routes
  Route::get('/transactions/search', [TransactionController::class, 'searchTransactions']);
  Route::get('/transactions', [TransactionController::class, 'allTransactions']);

  // Mrr
  Route::get('/mrr/search', [MrrController::class, 'search']); //checked
  Route::get('/all-mrr-paginated', [MrrController::class, 'allMrrPaginated']);
  Route::resource('mrr', MrrController::class);
  Route::get('mrr-transaction/{id}', [MrrController::class, 'mrrTransaction']);
  Route::get('mrr-last-day-transaction/{id}', [MrrController::class, 'mrrLastDayTransaction']);
  Route::post('mrr-received/{id}', [MrrController::class, 'received']);
  Route::post('mrr-update/{id}', [MrrController::class, 'update']);
  Route::get('mrr-edit/{id}', [MrrController::class, 'edit']);
  Route::delete('mrr-delete/{id}', [MrrController::class, 'delete']);

  // Category
  Route::post('/categoriesupload-excel', [CategoryController::class, 'upload']);
  Route::get('/export-categories', [CategoryController::class, 'export']);
  Route::get('/category/search', [CategoryController::class, 'search']);
  Route::get('/all-category-paginated', [CategoryController::class, 'allCategoryPaginated']);
  Route::resource('category', CategoryController::class);

  // Branch
  Route::resource('branch', BranchController::class);
  Route::get('/all-branch-paginated', [BranchController::class, 'allBranchPaginated']);
  Route::get('/all-branch', [BranchController::class, 'allBranch']);



  // expense category
  Route::get('/all-expense-category', [ExpenseCategoryController::class, 'allExpenseCategory']);
  Route::get('/all-expense-category-paginated', [ExpenseCategoryController::class, 'allExpenseCategoryPaginated']);
  Route::resource('expense-category', ExpenseCategoryController::class);



  // generic
  Route::get('/generic/search', [GenericController::class, 'search']);
  // Route::post('/generic/store', [GenericController::class, 'store']);
  Route::get('/all-generic-paginated', [GenericController::class, 'allGenericPaginated']);
  Route::resource('/generics', GenericController::class);

  // Strength
  Route::resource('strength', StrengthController::class);
  Route::get('/all-strength-paginated', [StrengthController::class, 'allStrengthPaginated']);
  Route::get('/all-strength', [StrengthController::class, 'allStrength']);
  Route::get('/strengths/search', [StrengthController::class, 'search']);

  // E-Commerce pack name
  Route::get('/ecom-pack-name/search', [EcomPackNameController::class, 'search']);


  //manufacturer
  Route::get('/manufacturer/search', [ManufacturerController::class, 'search']);
  Route::get('/all-manufacturer-paginated', [ManufacturerController::class, 'allManufacturerPaginated']);
  Route::resource('/manufacturers', ManufacturerController::class);

  // Sale Return
  Route::resource('sale-return', SaleReturnController::class);
  Route::get('/all-sale-return-paginated', [SaleReturnController::class, 'allSaleReturnsPaginated']);
  Route::get('verify-sale-return-list', [SaleReturnController::class, 'verifySaleReturnList']);
  Route::post('/sale-return/verified/{id}', [SaleReturnController::class, 'verified']);
  Route::get('/sale-return/suspended/{id}', [SaleReturnController::class, 'suspended']);
  Route::post('/sale-return/request-to-suspend/{id}', [SaleReturnController::class, 'requestToSuspend']);

  // Purchase Return
  Route::apiResource('purchase-return', PurchaseReturnController::class);
  Route::get('/all-purchase-returns-paginated', [PurchaseReturnController::class, 'allPurchaseReturnsPaginated']);
  Route::post('/purchase-return/verified/{id}', [PurchaseReturnController::class, 'verified']);
  Route::get('/purchase-return/suspended/{id}', [PurchaseReturnController::class, 'suspended']);
  Route::get('verify-purchase-return-list', [PurchaseReturnController::class, 'verifyPurchaseReturnList']);
  Route::post('/purchase-return/request-to-suspend/{id}', [PurchaseReturnController::class, 'requestToSuspend']);





  Route::resource('/cash_balances', CashBalanceController::class);
  Route::get('/previous_cash_balance', [CashBalanceController::class, 'previous_cash_balance']);
  Route::get('/today_cash_balance', [CashBalanceController::class, 'today_cash_balance']);

  // Reconciliation
  Route::get('/all-reconciliation-products-paginated', [ReconciliationController::class, 'allProductsPaginated']);
  Route::get('/reconciliation/products/search', [ReconciliationController::class, 'productSearch']);
  Route::apiResource('reconciliation', ReconciliationController::class);
  Route::post('reconciliation-store', [ReconciliationController::class, 'reconciliationStore']);
  Route::get('/reconciliation-edit', [ReconciliationController::class, 'reconciliationEdit']);
  Route::get('/all-reconciliation-paginated', [ReconciliationController::class, 'allReconciliationPaginated']);
  Route::post('/reconciliation/verified/{id}', [ReconciliationController::class, 'verified']);
  Route::get('/reconciliation/suspended/{id}', [ReconciliationController::class, 'suspended']);
  Route::post('/reconciliation/request-to-suspend/{id}', [ReconciliationController::class, 'requestToSuspend']);
  Route::get('/all-verify-reconciliation-paginated', [ReconciliationController::class, 'allVerifyReconciliationPaginated']);

  // SMS
  Route::post('/send-whatsapp-message', [WhatsAppController::class, 'sendWhatsAppMessage']);
  Route::post('/send-sms-message', [SmsController::class, 'sendSms']);

  // Country
  Route::get('/country/search', [CountryController::class, 'search']);
  
  Route::prefix('countries')->group(function () {
    Route::post('/', [CountryController::class, 'store']);
    Route::get('/', [CountryController::class, 'index']);
    Route::get('/all', [CountryController::class, 'all']);
    Route::get('{id}', [CountryController::class, 'show']);
    Route::put('{id}', [CountryController::class, 'update']);
    Route::delete('{id}', [CountryController::class, 'destroy']);
  });

  // city
  Route::get('/city/search', [CityController::class, 'search']);
  Route::prefix('cities')->group(function () {
    Route::post('/', [CityController::class, 'store']);  // Create a city
    Route::get('/', [CityController::class, 'index']);   // List all cities
    Route::get('{id}', [CityController::class, 'show']);  // Get a single city
    Route::put('{id}', [CityController::class, 'update']); // Update a city
    Route::delete('{id}', [CityController::class, 'destroy']); // Delete a city
  });

  // hosts
  Route::get('/host/verified/{id}', [HostController::class, 'verified']);
  Route::prefix('hosts')->group(function () {
    Route::get('/', [HostController::class, 'index']);   // List all hosts
    Route::get('{id}', [HostController::class, 'show']);  // Get a single hosts
  });
  
  Route::get('/profile/{id}', [HostController::class, 'profileGet']);
  

  // properties
  Route::post('/property/comma-separator', [PropertyController::class, 'commaSeparator']);
  Route::post('/property/draft-store', [PropertyController::class, 'draftStore']);  // Create a Property Draft
  Route::post('/property/create-store', [PropertyController::class, 'createStore']);  // Create a Property
  Route::post('/property-draft/{id}', [PropertyController::class, 'draftUpdate']);  // Update a Property Draft
  Route::get('/property/list', [PropertyController::class, 'list']);  // List a Property
  Route::post('/property/statusChange/{id}', [PropertyController::class, 'statusChange']);  // Change Property Status

  Route::get   ('/property/{id}/rooms',           [PropertyRoomTypeController::class, 'index']);
  Route::post  ('/property/{id}/rooms',           [PropertyRoomTypeController::class, 'store']);
  Route::post  ('/property/{id}/rooms/{roomId}',  [PropertyRoomTypeController::class, 'update']);
  Route::delete('/property/{id}/rooms/{roomId}',  [PropertyRoomTypeController::class, 'destroy']);
  Route::post('property/{id}/toggle-room-pricing', [PropertyRoomTypeController::class, 'toggleRoomPricing']);

  Route::get('/draft_photo_delete/{id}', [PropertyController::class, 'draftPhotoDelete']);  // List a Draft photo delete
  Route::get('/property/property_photo_delete/{id}', [PropertyController::class, 'propertyPhotoDelete']);  // List a Property photo delete
  Route::get('/property-draft/{userId}/last', [PropertyController::class, 'getLastDraft']);
  Route::get('/property/draft-list/{userId}', [PropertyController::class, 'draftList']);  // List Property Drafts for a user
  Route::get('/property/listshow/{id}', [PropertyController::class, 'propertyShow']);  // List a Property details

  Route::get('/properties/reviews/list', [PropertyReviewController::class, 'allReviews']); // List all Property Reviews

  Route::get('/bookings/upcoming', [PropertyBookingController::class, 'upcomingBookings']);

  Route::patch('/bookings/{id}/status', [PropertyBookingController::class, 'updateStatus']);
  Route::get('/contact-list', [ContactMessageController::class, 'contactList']);
  Route::post('/host/update-profile', [UserController::class, 'updateHostProfile']);
  
  Route::prefix('offers')->group(function () {
    Route::get('/', [OfferController::class, 'index']);
    Route::post('/', [OfferController::class, 'store']);
    Route::get('{id}', [OfferController::class, 'show']);
    Route::put('{id}', [OfferController::class, 'update']);
    Route::delete('{id}', [OfferController::class, 'destroy']);
});




    Route::get('/property/bookings', [PropertyBookingController::class, 'index']);
    Route::get('/property/user_bookings', [PropertyBookingController::class, 'userBookings']);
    Route::post('/property/bookings', [PropertyBookingController::class, 'store']);
    Route::put('/property/bookings/{id}', [PropertyBookingController::class, 'update']);
    Route::delete('/property/bookings/{id}', [PropertyBookingController::class, 'destroy']);

  Route::post('/property/update', [PropertyController::class, 'propertyUpdate']);  // Update a Property
  Route::prefix('properties')->group(function () {
    Route::post('/', [PropertyController::class, 'store']);  // Create a Property



  });
});

  Route::prefix('properties')->group(function () {
    Route::get('/create', [PropertyController::class, 'create']);   // Get data for creating a property

  });

Route::get('/all-currencies', [CurrencyController::class, 'allCurrencies']);

Route::get('/property/toplist', [PropertyController::class, 'topList']);  // List a Property
Route::get('/properties/{id}', [PropertyController::class, 'showDetails']);
Route::get('/propertiesDetails/{id}', [PropertyController::class, 'showproPertiesDetails']);
Route::get('/property/offers', [PropertyController::class, 'propertyOffers']);  // List a Property Offers
Route::get('/property/trending_destinations', [PropertyController::class, 'trendingDestinations']);  // List a Property Trending Destinations
Route::get('/property/late-escape-deals', [PropertyController::class, 'lateEscapeDeals']); // List a Property late escape-deals
Route::get('/property/vacation-rentals', [PropertyController::class, 'vacationRentals']); // List a Property vacation-rentals
Route::get('/property/offerdetails', [PropertyController::class, 'offerDetails']); // List a Property late escape-deals
Route::get('/property/offerdetails/{id}', [PropertyController::class, 'propertyOffersFilter']); // List a Property late escape-deals
Route::get('/property/best-deals', [PropertyController::class, 'bestDeals']); // List a Property bestDeals
Route::get('/property/popular-with-travelers', [PropertyController::class, 'popularWithTravelers']); // List a Property popularWithTravelers
Route::get('/property/filter', [PropertyController::class, 'propertyFilter']);  // Filter Properties

Route::apiResource('property-locations', PropertyLocationController::class);

Route::get('/properties/{property}/reviews', [PropertyReviewController::class, 'index']);
Route::post('/property/reviews', [PropertyReviewController::class, 'store'])->middleware('auth:sanctum');
Route::put('/property/reviews/{id}', [PropertyReviewController::class, 'update'])->middleware('auth:sanctum');
Route::delete('/property/reviews/{id}', [PropertyReviewController::class, 'destroy'])->middleware('auth:sanctum');
Route::get('/explore/popular-cities', [PropertyController::class, 'popularCities']);

Route::get('/property-statistics', [PropertyController::class, 'propertyStatistics']);
Route::get('/contact-us', [PropertyController::class, 'contactUs']);
Route::get('/faqs', [PropertyController::class, 'faqs']);
Route::get('/terms-conditions', [PropertyController::class, 'termsConditions']);
Route::get('/privacy-policy', [PropertyController::class, 'privacyPolicy']);
Route::post('/contact', [ContactMessageController::class, 'sendContactMessage']);
Route::get('/contact-list', [ContactMessageController::class, 'contactList']);
Route::get('/continent-wise-country', [CountryController::class, 'continentsWiseCountry']);

// Route::get('/convert-and-update', function () {
//     return response()->json([
//         'locale' => app()->getLocale(),
//         'message' => __('messages.welcome'),
//     ]);
// });

Route::get('/convert-and-update', [PropertyController::class, 'convertAndUpdate']);


Route::get('/test-lang', function () {
    return response()->json([
        'locale' => app()->getLocale(),
        'message' => __('messages.welcome'),
    ]);
});
Route::get('/translations', function () {
    // return 'kook';
    return response()->json(__('messages'));
});
//  Route::get('properties/create', [PropertyController::class, 'create']);

Route::get('/contact_page/{id}', [ContactPageController::class, 'show']);
Route::get('faqs_all/{id}', [FaqController::class, 'showFaqs']);

Route::get('/continents', [CountryController::class, 'continents']);
Route::get('/about/{id}', [AboutPageController::class, 'show']);
Route::get('/about/{id}/sections/all', [AboutSectionController::class, 'getSection']);
//8 jan 2025
Route::get('blogs', [AdminBlogController::class, 'indexPublic']);
Route::get('/blogs/category/{slug}', [AdminBlogController::class, 'blogsByCategorySlug']);
Route::get('/blogs/tag/{slug}', [AdminBlogController::class, 'blogsByTagSlug']);
Route::get('/blogs/popularall', [AdminBlogController::class, 'popularPosts']);
Route::get('/blogs/{postId}/related', [AdminBlogController::class, 'relatedArticles']);

Route::get('blog_categories', [AdminBlogCategoryController::class, 'indexPublic']);
Route::get('blog_tags', [AdminBlogTagController::class, 'indexPublic']);
Route::get('blogs/{id}', [AdminBlogController::class, 'showPublic']);
//Route::get('/blogs/popular', [AdminBlogController::class, 'popularPosts']);
Route::get('/seo/{page}', [SeoController::class, 'show']);
Route::get('/settings', [AdminSettingsController::class, 'indexPublic']);

Route::get('/pages', [AdminPageController::class, 'indexPublic']);
Route::get('/home_page/{id}', [HomePageController::class, 'showPublic']);
Route::get('/pages/{slug}', [AdminPageController::class, 'showPublic']);
//subscriber 
Route::get('/subscribers', [AdminSubscriberController::class, 'indexPublic']);
Route::post('/subscribe', [AdminSubscriberController::class, 'store']);
Route::post('/unsubscribe/{token}', [AdminSubscriberController::class, 'unsubscribe']);


Route::get('languages/all', [LanguageController::class, 'all']);
Route::get('blog_page/{id}', [AdminBlogPageController::class, 'showPublic']);
Route::get('about_page', [AboutPageController::class, 'showPublic']);
Route::get('currencies_public', [CurrencyController::class, 'indexPublic']);