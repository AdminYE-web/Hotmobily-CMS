<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductPage;
use App\Services\ProductDuplicator;
use App\Support\ProductStructuredData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function duplicate(Product $product, ProductDuplicator $duplicator)
    {
        return response()->json([
            'success' => true,
            'data' => $duplicator->duplicate($product),
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Product List
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $products = Product::query()
            ->with([
                'layout:id,name,slug,status',
                'page:id,product_id,published_at',
            ])
            ->latest()
            ->get();


        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Create
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $request->validate([

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            /*
            |--------------------------------------------------------------------------
            | Slug / Product Path
            |--------------------------------------------------------------------------
            |
            | รองรับ:
            |
            | rubberstrap
            | acrylic/figure
            | acrylic/keyholder
            | printed/rubber/strap
            |
            | ไม่รองรับ:
            |
            | /acrylic/figure
            | acrylic//figure
            | acrylic/figure/
            | https://...
            |
            */

            'slug' => [
                'required',
                'string',
                'max:255',

                'regex:/^[a-zA-Z0-9][a-zA-Z0-9_-]*(\/[a-zA-Z0-9][a-zA-Z0-9_-]*)*$/',

                'unique:products,slug',
            ],

            'product_code' => [
                'nullable',
                'string',
                'max:100',
            ],

            'product_layout_id' => [
                'nullable',
                'integer',
                'exists:product_layouts,id',
            ],

            'meta_keywords' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'meta_title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'meta_description' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'meta_robots' => ['sometimes', 'required', 'string', Rule::in(Product::META_ROBOTS_OPTIONS)],
            'canonical_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            ...ProductStructuredData::rules(),

            'status' => [
                'required',

                Rule::in([
                    'draft',
                    'active',
                    'inactive',
                ]),
            ],

            'shipping_fee' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000000'],
            'unit_surcharge' => ['sometimes', 'required', 'integer', 'between:0,100000000'],
            'discount_percent' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'discount_starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'discount_ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'shipping_free_minimum' => ['nullable', 'integer', 'min:0', 'max:100000000'],

            'order_flow' => ['sometimes', 'required', 'in:direct,cart'],
            'price_display_type' => [
                'sometimes',
                'required',
                Rule::in([
                    'with_tax',
                    'without_tax',
                ]),
            ],

        ]);


        /*
        |--------------------------------------------------------------------------
        | Normalize Slug
        |--------------------------------------------------------------------------
        */

        $data['slug'] =
            $this->normalizeProductSlug(
                $data['slug']
            );


        $this->validateDiscountSchedule($data);
        $product = Product::create(
            $data
        );


        ProductPage::create([

            'product_id' =>
                $product->id,

            'draft_content_json' => [
                'version' => 1,
                'blocks' => [],
            ],

        ]);


        return response()->json([

            'success' => true,

            'data' =>
                $product->load('layout'),

        ], 201);
    }


    /*
    |--------------------------------------------------------------------------
    | Admin Product Detail
    |--------------------------------------------------------------------------
    */

    public function edit(Product $product)
    {
        return response()->json([

            'success' => true,

            'data' =>
                $product->load([
                    'layout',
                    'page',
                ]),

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Update
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Product $product
    ) {
        $data = $request->validate([

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [

                'required',
                'string',
                'max:255',

                'regex:/^[a-zA-Z0-9][a-zA-Z0-9_-]*(\/[a-zA-Z0-9][a-zA-Z0-9_-]*)*$/',

                Rule::unique(
                    'products',
                    'slug'
                )->ignore(
                    $product->id
                ),

            ],

            'product_code' => [
                'nullable',
                'string',
                'max:100',
            ],

            'product_layout_id' => [
                'nullable',
                'integer',
                'exists:product_layouts,id',
            ],

            'meta_keywords' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'meta_title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'meta_description' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'meta_robots' => ['sometimes', 'required', 'string', Rule::in(Product::META_ROBOTS_OPTIONS)],
            'canonical_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            ...ProductStructuredData::rules(),

            'status' => [
                'required',

                Rule::in([
                    'draft',
                    'active',
                    'inactive',
                ]),
            ],

            'shipping_fee' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000000'],
            'unit_surcharge' => ['sometimes', 'required', 'integer', 'between:0,100000000'],
            'discount_percent' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'discount_starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'discount_ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'shipping_free_minimum' => ['nullable', 'integer', 'min:0', 'max:100000000'],

            'order_flow' => ['sometimes', 'required', 'in:direct,cart'],
            'price_display_type' => [
                'sometimes',
                'required',
                Rule::in([
                    'with_tax',
                    'without_tax',
                ]),
            ],

        ]);


        /*
        |--------------------------------------------------------------------------
        | Normalize Slug
        |--------------------------------------------------------------------------
        */

        $data['slug'] =
            $this->normalizeProductSlug(
                $data['slug']
            );


        $this->validateDiscountSchedule($data, $product);
        $product->update(
            $data
        );


        $product->page()->firstOrCreate(
            [],
            [
                'draft_content_json' => [
                    'version' => 1,
                    'blocks' => [],
                ],
            ]
        );


        return response()->json([

            'success' => true,

            'data' =>
                $product
                    ->fresh()
                    ->load([
                        'layout',
                        'page',
                    ]),

        ]);
    }


    private function validateDiscountSchedule(array $data, ?Product $product = null): void
    {
        $schedule = array_replace([
            'discount_starts_at' => $product?->discount_starts_at?->format('Y-m-d\TH:i'),
            'discount_ends_at' => $product?->discount_ends_at?->format('Y-m-d\TH:i'),
        ], $data);

        if (filled($schedule['discount_starts_at']) && filled($schedule['discount_ends_at'])
            && $schedule['discount_ends_at'] <= $schedule['discount_starts_at']) {
            throw ValidationException::withMessages(['discount_ends_at' => 'The discount end time must be after its start time.']);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Delete
    |--------------------------------------------------------------------------
    */

    public function destroy(
        Product $product
    ) {
        $product->delete();


        return response()->json([
            'success' => true,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Public Product
    |--------------------------------------------------------------------------
    |
    | ตัวนี้ใช้ Product Path แทน Route Model Binding
    |
    | Example:
    |
    | /api/v1/products/rubberstrap
    | /api/v1/products/acrylic/figure
    |
    */

    public function show(
        string $productPath
    ) {
        $productPath =
            $this->normalizeProductSlug(
                $productPath
            );


        $product = Product::query()
            ->where(
                'slug',
                $productPath
            )
            ->where(
                'status',
                'active'
            )
            ->firstOrFail();


        return response()->json([

            'success' => true,

            'data' => [

                'id' =>
                    $product->id,

                'name' =>
                    $product->name,

                'slug' =>
                    $product->slug,

                'url' =>
                    url(
                        '/products/'
                        .
                        $product->slug
                    ),

                'product_code' =>
                    $product->product_code,

            ],

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Normalize Product Slug
    |--------------------------------------------------------------------------
    */

    private function normalizeProductSlug(
        string $slug
    ): string {

        $slug =
            trim(
                $slug
            );


        /*
         * เผื่อ Admin กรอก:
         *
         * /products/acrylic/figure
         * products/acrylic/figure
         *
         * จะเก็บจริงเป็น:
         *
         * acrylic/figure
         */

        $slug =
            trim(
                $slug,
                '/'
            );


        if (
            str_starts_with(
                $slug,
                'products/'
            )
        ) {

            $slug =
                substr(
                    $slug,
                    strlen(
                        'products/'
                    )
                );

        }


        return trim(
            $slug,
            '/'
        );
    }
}
