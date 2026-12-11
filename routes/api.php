<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Controllers
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\V1\AdminAuthController;
use App\Http\Controllers\Api\V1\HolidayController;

use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\Admin\ProductDataLayoutController;
use App\Http\Controllers\Api\V1\Admin\ProductDataPageController;
use App\Http\Controllers\Api\V1\Admin\CustomPageLayoutController;
use App\Http\Controllers\Api\V1\Admin\CustomPageController;
use App\Http\Controllers\Api\V1\Admin\GuideLayoutController;
use App\Http\Controllers\Api\V1\Admin\GuideMainController;
use App\Http\Controllers\Api\V1\Admin\GuidePageController;
use App\Http\Controllers\Api\V1\Admin\ProductPageController;
use App\Http\Controllers\Api\V1\Admin\ProductLayoutController;
use App\Http\Controllers\Admin\ProductContentRevisionController;
use App\Http\Controllers\Api\V1\Admin\FaqController;
use App\Http\Controllers\Api\V1\Admin\FaqImageController;
use App\Http\Controllers\Api\V1\Admin\OptionGroupImageController;


/*
|--------------------------------------------------------------------------
| API Version 1
|--------------------------------------------------------------------------
|
| Base URL:
|
| /api/v1/...
|
*/

Route::prefix('v1')->group(function () {


    /*
    |--------------------------------------------------------------------------
    | Public API
    |--------------------------------------------------------------------------
    |
    | API กลุ่มนี้ไม่ต้อง Login
    |
    */


    /*
    |--------------------------------------------------------------------------
    | Public Product
    |--------------------------------------------------------------------------
    |
    | GET /api/v1/products/rubberstrap
    |
    | คืนข้อมูล Product
    |
    */

    Route::get(
        '/products/{productPath}',
        [
            ProductController::class,
            'show'
        ]
    )
        ->where(
            'productPath',
            '.+'
        );


    /*
    |--------------------------------------------------------------------------
    | Public Product Page
    |--------------------------------------------------------------------------
    |
    | GET /api/v1/products/rubberstrap/page
    |
    | คืน:
    |
    | - Product
    | - Product Layout ที่ Publish แล้ว
    | - Product Content ที่ Publish แล้ว
    |
    */

    Route::get(
        '/products/{product:slug}/page',
        [
            ProductPageController::class,
            'show'
        ]
    );


    /*
    |--------------------------------------------------------------------------
    | Public Holiday
    |--------------------------------------------------------------------------
    |
    | GET /api/v1/holidays
    |
    | ตัวอย่าง:
    |
    | /api/v1/holidays
    |
    | /api/v1/holidays
    | ?from=2026-09-01
    | &to=2026-10-31
    | &calendar_type=normal
    |
    */

    Route::get(
        '/holidays',
        [
            HolidayController::class,
            'index'
        ]
    );


    /*
    |--------------------------------------------------------------------------
    | Admin Login
    |--------------------------------------------------------------------------
    |
    | POST /api/v1/admin/login
    |
    | ใช้ได้สำหรับ Mobile App ในอนาคต
    |
    */

    Route::post(
        '/admin/login',
        [
            AdminAuthController::class,
            'login'
        ]
    );


    /*
    |--------------------------------------------------------------------------
    | Protected API
    |--------------------------------------------------------------------------
    |
    | ต้อง Login ผ่าน Sanctum
    |
    | Web Admin:
    |   Session / Cookie
    |
    | Mobile App:
    |   Bearer Token
    |
    */

    Route::get('/admin/products/import/preview-image', [\App\Http\Controllers\Api\V1\Admin\ProductUrlImportController::class, 'showPreviewImage'])
        ->middleware(['signed', 'throttle:240,1'])
        ->name('admin.products.import.preview-image');

    Route::middleware('auth:sanctum')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Admin Logout
            |--------------------------------------------------------------------------
            */

            Route::post(
                '/admin/logout',
                [
                    AdminAuthController::class,
                    'logout'
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | Holiday Management
            |--------------------------------------------------------------------------
            |
            | เราคง URL เดิมไว้
            | เพราะหน้า Holiday Admin ใช้อยู่แล้ว
            |
            */


            /*
             * Create Holiday
             *
             * POST /api/v1/holidays
             */
            Route::post(
                '/holidays',
                [
                    HolidayController::class,
                    'store'
                ]
            );


            /*
             * Holiday Detail
             *
             * GET /api/v1/holidays/1
             */
            Route::get(
                '/holidays/{holiday}',
                [
                    HolidayController::class,
                    'show'
                ]
            );


            /*
             * Update Holiday
             *
             * PUT /api/v1/holidays/1
             */
            Route::put(
                '/holidays/{holiday}',
                [
                    HolidayController::class,
                    'update'
                ]
            );


            /*
             * Delete Holiday
             *
             * DELETE /api/v1/holidays/1
             */
            Route::delete(
                '/holidays/{holiday}',
                [
                    HolidayController::class,
                    'destroy'
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | Admin API
            |--------------------------------------------------------------------------
            |
            | ทุกอย่างด้านล่างจะขึ้นต้นด้วย
            |
            | /api/v1/admin/...
            |
            */

            Route::prefix('admin')
                ->group(function () {

                    Route::get('gallery-showcase/pages', [\App\Http\Controllers\Api\V1\Admin\GalleryShowcaseController::class, 'index']);
                    Route::get('gallery-showcase/pages/{id}', [\App\Http\Controllers\Api\V1\Admin\GalleryShowcaseController::class, 'show'])->whereNumber('id');

                    Route::apiResource('attachment-gallery-presets', \App\Http\Controllers\Api\V1\Admin\AttachmentGalleryPresetController::class)
                        ->parameters(['attachment-gallery-presets' => 'attachmentGalleryPreset']);
                    Route::apiResource('usage-examples-presets', \App\Http\Controllers\Api\V1\Admin\UsageExamplesPresetController::class)
                        ->parameters(['usage-examples-presets' => 'usageExamplesPreset']);
                    Route::apiResource('button-group-presets', \App\Http\Controllers\Api\V1\Admin\ButtonGroupPresetController::class)
                        ->parameters(['button-group-presets' => 'buttonGroupPreset']);
                    Route::apiResource('custom-table-presets', \App\Http\Controllers\Api\V1\Admin\CustomTablePresetController::class)
                        ->parameters(['custom-table-presets' => 'customTablePreset']);
                    Route::apiResource('heading-presets', \App\Http\Controllers\Api\V1\Admin\HeadingPresetController::class)
                        ->parameters(['heading-presets' => 'headingPreset']);
                    Route::apiResource('option-card-grid-presets', \App\Http\Controllers\Api\V1\Admin\OptionCardGridPresetController::class)
                        ->parameters(['option-card-grid-presets' => 'optionCardGridPreset']);
                    Route::apiResource('related-blogs-presets', \App\Http\Controllers\Api\V1\Admin\RelatedBlogsPresetController::class)
                        ->parameters(['related-blogs-presets' => 'relatedBlogsPreset']);
                    Route::apiResource('option-group-presets', \App\Http\Controllers\Api\V1\Admin\OptionGroupPresetController::class)
                        ->parameters(['option-group-presets' => 'optionGroupPreset']);

                /*
|--------------------------------------------------------------------------
| FAQ Management
|--------------------------------------------------------------------------
|
| GET     /api/v1/admin/faqs
| POST    /api/v1/admin/faqs
| GET     /api/v1/admin/faqs/1
| PUT     /api/v1/admin/faqs/1
| DELETE  /api/v1/admin/faqs/1
|
*/


/*
 * FAQ List
 *
 * GET /api/v1/admin/faqs
 */
Route::get(
    '/faqs',
    [
        FaqController::class,
        'index'
    ]
);


/*
 * Create FAQ
 *
 * POST /api/v1/admin/faqs
 */
Route::post(
    '/faqs',
    [
        FaqController::class,
        'store'
    ]
);


/*
 * Upload FAQ Image
 *
 * POST /api/v1/admin/faqs/upload-image
 */
Route::post(
    '/faqs/upload-image',
    [
        FaqImageController::class,
        'store'
    ]
);


/*
 * Upload Option Group Help Text Image
 *
 * POST /api/v1/admin/option-groups/upload-image
 */
Route::post(
    '/option-groups/upload-image',
    [
        OptionGroupImageController::class,
        'store'
    ]
);


/*
 * FAQ Detail
 *
 * GET /api/v1/admin/faqs/1
 */
Route::get(
    '/faqs/{faq}',
    [
        FaqController::class,
        'show'
    ]
);


/*
 * Update FAQ
 *
 * PUT /api/v1/admin/faqs/1
 */
Route::put(
    '/faqs/{faq}',
    [
        FaqController::class,
        'update'
    ]
);


/*
 * Delete FAQ
 *
 * DELETE /api/v1/admin/faqs/1
 */
Route::delete(
    '/faqs/{faq}',
    [
        FaqController::class,
        'destroy'
    ]
);
                    /*
             |--------------------------------------------------------------------------
             | Product Image Upload
              |--------------------------------------------------------------------------
              |
               | POST /api/v1/admin/products/1/images
                 |
                */

                    Route::post(
                        '/products/{product}/images',
                        [
                            ProductPageController::class,
                            'uploadImage'
                        ]
                    );


                    Route::post(
                        '/products/{product}/files',
                        [
                            ProductPageController::class,
                            'uploadFile'
                        ]
                    );


                    Route::post(
                        '/products/{product}/templates',
                        [
                            ProductPageController::class,
                            'uploadTemplate'
                        ]
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Product Layout Management
                    |--------------------------------------------------------------------------
                    |
                    | Layout = โครงสร้างหน้า
                    |
                    | ตัวอย่าง:
                    |
                    | Product Default
                    | ├── Product Header
                    | ├── Gallery 50%
                    | ├── Product Detail 50%
                    | ├── Info Card
                    | ├── Shipping
                    | └── Production
                    |
                    */


                    /*
                     * Layout List
                     *
                     * GET /api/v1/admin/product-layouts
                     */
                    Route::get(
                        '/product-layouts',
                        [
                            ProductLayoutController::class,
                            'index'
                        ]
                    );


                    /*
                     * Create Layout
                     *
                     * POST /api/v1/admin/product-layouts
                     */
                    Route::post(
                        '/product-layouts',
                        [
                            ProductLayoutController::class,
                            'store'
                        ]
                    );


                    /*
                     * Get Layout
                     *
                     * GET /api/v1/admin/product-layouts/1
                     */
                    Route::post(
                        '/product-layouts/{productLayout}/duplicate',
                        [ProductLayoutController::class, 'duplicate']
                    );

                    Route::get(
                        '/product-layouts/{productLayout}',
                        [
                            ProductLayoutController::class,
                            'show'
                        ]
                    );


                    /*
                     * Update Layout Information
                     *
                     * เช่น:
                     *
                     * name
                     * slug
                     * description
                     *
                     * PUT /api/v1/admin/product-layouts/1
                     */
                    Route::put(
                        '/product-layouts/{productLayout}',
                        [
                            ProductLayoutController::class,
                            'update'
                        ]
                    );


                    /*
                     * Delete Layout
                     *
                     * DELETE /api/v1/admin/product-layouts/1
                     */
                    Route::delete(
                        '/product-layouts/{productLayout}',
                        [
                            ProductLayoutController::class,
                            'destroy'
                        ]
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Product Layout Builder
                    |--------------------------------------------------------------------------
                    */


                    /*
                     * Save Layout Draft
                     *
                     * PUT
                     * /api/v1/admin/product-layouts/1/layout
                     *
                     * Body:
                     *
                     * {
                     *     "blocks": [...]
                     * }
                     */
                    Route::put(
                        '/product-layouts/{productLayout}/layout',
                        [
                            ProductLayoutController::class,
                            'saveLayout'
                        ]
                    );


                    /*
                     * Publish Layout
                     *
                     * POST
                     * /api/v1/admin/product-layouts/1/publish
                     */
                    Route::post(
                        '/product-layouts/{productLayout}/publish',
                        [
                            ProductLayoutController::class,
                            'publish'
                        ]
                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Product Data Layout Management
                    |--------------------------------------------------------------------------
                    */

                    Route::get('/product-data-layouts', [ProductDataLayoutController::class, 'index']);
                    Route::post('/product-data-layouts', [ProductDataLayoutController::class, 'store']);
                    Route::get('/product-data-layouts/{productDataLayout}', [ProductDataLayoutController::class, 'show']);
                    Route::put('/product-data-layouts/{productDataLayout}', [ProductDataLayoutController::class, 'update']);
                    Route::delete('/product-data-layouts/{productDataLayout}', [ProductDataLayoutController::class, 'destroy']);
                    Route::put('/product-data-layouts/{productDataLayout}/layout', [ProductDataLayoutController::class, 'saveLayout']);
                    Route::post('/product-data-layouts/{productDataLayout}/publish', [ProductDataLayoutController::class, 'publish']);

                    Route::get('/product-data', [ProductDataPageController::class, 'index']);
                    Route::post('/product-data', [ProductDataPageController::class, 'store']);
                    Route::get('/product-data/{productDataPage}', [ProductDataPageController::class, 'show']);
                    Route::put('/product-data/{productDataPage}', [ProductDataPageController::class, 'update']);
                    Route::delete('/product-data/{productDataPage}', [ProductDataPageController::class, 'destroy']);
                    Route::get('/product-data/{productDataPage}/content', [ProductDataPageController::class, 'editContent']);
                    Route::put('/product-data/{productDataPage}/content', [ProductDataPageController::class, 'updateContent']);
                    Route::post('/product-data/{productDataPage}/content/publish', [ProductDataPageController::class, 'publishContent']);
                    Route::post('/product-data/{productDataPage}/images', [ProductDataPageController::class, 'uploadImage']);
                    Route::post('/product-data/{productDataPage}/files', [ProductDataPageController::class, 'uploadFile']);
                    Route::post('/product-data/{productDataPage}/templates', [ProductDataPageController::class, 'uploadTemplate']);

                    Route::get('/custom-page-layouts', [CustomPageLayoutController::class, 'index']);
                    Route::post('/custom-page-layouts', [CustomPageLayoutController::class, 'store']);
                    Route::get('/custom-page-layouts/{customPageLayout}', [CustomPageLayoutController::class, 'show']);
                    Route::put('/custom-page-layouts/{customPageLayout}', [CustomPageLayoutController::class, 'update']);
                    Route::delete('/custom-page-layouts/{customPageLayout}', [CustomPageLayoutController::class, 'destroy']);
                    Route::put('/custom-page-layouts/{customPageLayout}/layout', [CustomPageLayoutController::class, 'saveLayout']);
                    Route::post('/custom-page-layouts/{customPageLayout}/publish', [CustomPageLayoutController::class, 'publish']);

                    Route::get('/custom-pages', [CustomPageController::class, 'index']);
                    Route::post('/custom-pages', [CustomPageController::class, 'store']);
                    Route::get('/custom-pages/{customPage}', [CustomPageController::class, 'show']);
                    Route::put('/custom-pages/{customPage}', [CustomPageController::class, 'update']);
                    Route::delete('/custom-pages/{customPage}', [CustomPageController::class, 'destroy']);
                    Route::get('/custom-pages/{customPage}/content', [CustomPageController::class, 'editContent']);
                    Route::put('/custom-pages/{customPage}/content', [CustomPageController::class, 'updateContent']);
                    Route::post('/custom-pages/{customPage}/content/publish', [CustomPageController::class, 'publishContent']);
                    Route::post('/custom-pages/{customPage}/images', [CustomPageController::class, 'uploadImage']);
                    Route::post('/custom-pages/{customPage}/files', [CustomPageController::class, 'uploadFile']);
                    Route::post('/custom-pages/{customPage}/templates', [CustomPageController::class, 'uploadTemplate']);

                    Route::get('/guide-main', [GuideMainController::class, 'show']);
                    Route::put('/guide-main', [GuideMainController::class, 'update']);
                    Route::post('/guide-main/images', [GuideMainController::class, 'uploadImage']);

                    Route::get('/guide-layouts', [GuideLayoutController::class, 'index']);
                    Route::post('/guide-layouts', [GuideLayoutController::class, 'store']);
                    Route::get('/guide-layouts/{guideLayout}', [GuideLayoutController::class, 'show']);
                    Route::put('/guide-layouts/{guideLayout}', [GuideLayoutController::class, 'update']);
                    Route::delete('/guide-layouts/{guideLayout}', [GuideLayoutController::class, 'destroy']);
                    Route::put('/guide-layouts/{guideLayout}/layout', [GuideLayoutController::class, 'saveLayout']);
                    Route::post('/guide-layouts/{guideLayout}/publish', [GuideLayoutController::class, 'publish']);

                    Route::get('/guides', [GuidePageController::class, 'index']);
                    Route::post('/guides', [GuidePageController::class, 'store']);
                    Route::get('/guides/{guidePage}', [GuidePageController::class, 'show']);
                    Route::put('/guides/{guidePage}', [GuidePageController::class, 'update']);
                    Route::delete('/guides/{guidePage}', [GuidePageController::class, 'destroy']);
                    Route::get('/guides/{guidePage}/content', [GuidePageController::class, 'editContent']);
                    Route::put('/guides/{guidePage}/content', [GuidePageController::class, 'updateContent']);
                    Route::post('/guides/{guidePage}/content/publish', [GuidePageController::class, 'publishContent']);
                    Route::post('/guides/{guidePage}/images', [GuidePageController::class, 'uploadImage']);
                    Route::post('/guides/{guidePage}/files', [GuidePageController::class, 'uploadFile']);
                    Route::post('/guides/{guidePage}/templates', [GuidePageController::class, 'uploadTemplate']);


                    /*
                    |--------------------------------------------------------------------------
                    | Product Management
                    |--------------------------------------------------------------------------
                    |
                    | Product จะเลือก Product Layout
                    |
                    | products.product_layout_id
                    |
                    */


                    /*
                     * Product List
                     *
                     * GET /api/v1/admin/products
                     */
                    Route::get(
                        '/products',
                        [
                            ProductController::class,
                            'index'
                        ]
                    );


                    /*
                     * Create Product
                     *
                     * POST /api/v1/admin/products
                     */
                    Route::post(
                        '/products',
                        [
                            ProductController::class,
                            'store'
                        ]
                    );

                    Route::post('/products/import/preview', [\App\Http\Controllers\Api\V1\Admin\ProductUrlImportController::class, 'preview'])
                        ->middleware('throttle:12,1');
                    Route::post('/layout-assistant', \App\Http\Controllers\Api\V1\Admin\LayoutAssistantController::class)
                        ->middleware('throttle:12,1');
                    Route::post('/products/import/{token}', [\App\Http\Controllers\Api\V1\Admin\ProductUrlImportController::class, 'store'])
                        ->whereUuid('token')
                        ->middleware('throttle:12,1');


                    /*
                     * Product Detail
                     *
                     * GET /api/v1/admin/products/1
                     */
                    Route::get(
                        '/products/{product}',
                        [
                            ProductController::class,
                            'edit'
                        ]
                    );

                    Route::post(
                        '/products/{product}/duplicate',
                        [ProductController::class, 'duplicate']
                    );


                    /*
                     * Update Product
                     *
                     * PUT /api/v1/admin/products/1
                     */
                    Route::put(
                        '/products/{product}',
                        [
                            ProductController::class,
                            'update'
                        ]
                    );


                    /*
                     * Delete Product
                     *
                     * DELETE /api/v1/admin/products/1
                     */
                    Route::delete(
                        '/products/{product}',
                        [
                            ProductController::class,
                            'destroy'
                        ]
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Product Page Content
                    |--------------------------------------------------------------------------
                    |
                    | ตรงนี้ไม่ได้เก็บ Layout
                    |
                    | Layout อยู่ใน:
                    |
                    | product_layouts
                    |
                    | ตรงนี้เก็บข้อมูลของ Product เช่น:
                    |
                    | - Title
                    | - Gallery
                    | - Description
                    | - Banner
                    | - Link
                    | - Text
                    |
                    */


                    /*
                     * Load Product Content
                     *
                     * GET
                     * /api/v1/admin/products/1/page
                     */
                    Route::get('/products/{product}/revisions', [ProductContentRevisionController::class, 'index']);
                    Route::post('/products/{product}/revisions/{revision}/restore', [ProductContentRevisionController::class, 'restore']);

                    Route::get(
                        '/products/{product}/page',
                        [
                            ProductPageController::class,
                            'edit'
                        ]
                    );


                    /*
                     * Save Product Content Draft
                     *
                     * PUT
                     * /api/v1/admin/products/1/page
                     */
                    Route::put(
                        '/products/{product}/page',
                        [
                            ProductPageController::class,
                            'update'
                        ]
                    );


                    /*
                     * Publish Product Content
                     *
                     * POST
                     * /api/v1/admin/products/1/page/publish
                     */
                    Route::post(
                        '/products/{product}/page/publish',
                        [
                            ProductPageController::class,
                            'publish'
                        ]
                    );
                });
        });
});
