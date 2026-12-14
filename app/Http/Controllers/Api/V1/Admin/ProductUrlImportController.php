<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Storefront\ProductController as StorefrontProductController;
use App\Models\ButtonGroupPreset;
use App\Models\HeadingPreset;
use App\Models\Product;
use App\Models\ProductLayout;
use App\Models\ProductPage;
use App\Support\LayoutComponentCatalog;
use App\Support\ProductImportContext;
use App\Support\ProductUrlImportParser;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

class ProductUrlImportController extends Controller
{
    private const IMAGE_EXTENSIONS = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_AVIF => 'avif',
    ];

    public function preview(Request $request, ProductUrlImportParser $parser, ProductPageController $pages, ProductLayoutController $layouts): JsonResponse
    {
        $data = $request->validate(['url' => ['required', 'string', 'max:2000']]);
        $source = $parser::source($data['url']);
        if ($source === null) {
            throw ValidationException::withMessages(['url' => 'Use an HTTPS product URL from hotmobily.jp/products/.']);
        }

        try {
            $client = Http::connectTimeout(4)->timeout(12)->withoutRedirecting()
                ->withOptions($this->transferLimit(4000000));
            $html = $client->get($source);
            if ($html->notFound() || $html->redirect()) {
                $source = str_ends_with(strtolower($source), '.php')
                    ? substr($source, 0, -4)
                    : (str_ends_with($source, '/') ? rtrim($source, '/') : $source.'/');
                $html = $client->get($source);
            }
            if (! $html->successful() || ! str_starts_with(strtolower($html->header('Content-Type') ?? ''), 'text/html')) {
                throw new RuntimeException('Unexpected source response.');
            }
            $body = $html->body();
            if ($body === '' || strlen($body) > 4000000) {
                throw new RuntimeException('Invalid page size.');
            }
        } catch (Throwable) {
            throw ValidationException::withMessages(['url' => 'The source page could not be read. Check the URL and try again.']);
        }

        $buttonPreset = ButtonGroupPreset::where('name', 'save1')->first()?->content_json;
        $headingPreset = HeadingPreset::where('name', 'simple')->first()?->content_json;
        $path = $parser::productPath($source);
        $omamoriPrices = $path === $parser::OMAMORI_PATH ? $this->omamoriPrices() : [];
        $dioramaPrices = $path === $parser::DIORAMA_PATH ? $this->dioramaPrices() : [];
        $draft = $parser->parse($body, $source, $buttonPreset, $headingPreset, $omamoriPrices, $dioramaPrices);
        $draft['source'] = $source;
        // Verify the same rules used by Create Draft before offering its preview.
        $this->validateDraft($draft, $pages, $layouts);
        $token = (string) Str::uuid();
        Cache::put(ProductImportContext::previewKey($request, $token), $draft, now()->addMinutes(30));
        $slug = $draft['slug'];
        if (Product::where('slug', $slug)->exists()) {
            $slug .= '-import-'.Str::lower(Str::random(6));
        }

        return response()->json([
            'token' => $token,
            'content_preview_url' => route('admin.products.import.content-preview', $token),
            'name' => $draft['name'],
            'slug' => $slug,
            'summary' => $draft['summary'],
            'component_labels' => array_map(static fn (array $entry) => $entry['label'], LayoutComponentCatalog::forMode()),
            'notes' => $draft['notes'],
            'image_count' => count($draft['images']),
        ]);
    }

    public function showContentPreview(Request $request, string $token, ProductPageController $pages, ProductLayoutController $layouts, StorefrontProductController $storefront): \Illuminate\Http\Response
    {
        $draft = Cache::get(ProductImportContext::previewKey($request, $token));
        abort_unless($draft, 404, 'This content preview has expired. Run Import Preview again.');

        [$layout, $blocks] = $this->validateDraft($draft, $pages, $layouts);
        $previewImages = [];
        $expiresAt = now()->addMinutes(30);
        foreach ($draft['images'] ?? [] as $image) {
            if (ProductImportContext::isSourceImage($image)) {
                $previewImages[$image] = URL::temporarySignedRoute('admin.products.import.preview-image', $expiresAt, ['source' => $image]);
            }
        }
        $blocks = $this->replaceImages($blocks, $previewImages);
        $product = new Product([
            'name' => $draft['name'],
            'slug' => $draft['slug'],
            'meta_robots' => 'noindex,nofollow',
        ]);
        $html = $storefront->renderProduct($product, true, $blocks, $layout, false)
            ->with('importContentPreview', true)->render();

        return response($html)->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Content-Security-Policy', "sandbox allow-scripts; form-action 'none'; base-uri 'none'");
    }

    public function showPreviewImage(Request $request): \Illuminate\Http\Response
    {
        $source = $request->query('source');
        abort_unless(ProductImportContext::isSourceImage($source), 404);

        try {
            $image = Http::connectTimeout(4)->timeout(8)->withoutRedirecting()
                ->withOptions($this->transferLimit(8000000))->get($source);
        } catch (Throwable) {
            abort(404);
        }

        abort_unless($image->successful(), 404);
        $bytes = $image->body();
        $info = strlen($bytes) <= 8000000 ? @getimagesizefromstring($bytes) : false;
        $type = $info[2] ?? 0;
        abort_unless(isset(self::IMAGE_EXTENSIONS[$type]), 404);

        return response($bytes)
            ->header('Content-Type', image_type_to_mime_type($type))
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'private, max-age=300');
    }

    public function store(Request $request, string $token, ProductPageController $pages, ProductLayoutController $layouts): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:255', 'regex:~^[a-z0-9][a-z0-9_-]*(/[a-z0-9][a-z0-9_-]*)*$~iD', 'unique:products,slug'],
        ]);
        $key = ProductImportContext::previewKey($request, $token);
        $result = Cache::lock($key.':lock', 90)->get(function () use ($key, $request, $data, $pages, $layouts) {
            $draft = Cache::get($key);
            if (! $draft) {
                throw ValidationException::withMessages(['url' => 'This preview has expired or was already imported. Run Import Preview again.']);
            }

            [$layout, $blocks] = $this->validateDraft($draft, $pages, $layouts);
            $folder = 'products/imports/'.Str::uuid();
            try {
                [$images, $warnings] = $this->downloadImages($draft['images'], $folder);
                $blocks = $this->replaceImages($blocks, $images);
                $product = DB::transaction(function () use ($draft, $data, $layout, $blocks) {
                    $productLayout = ProductLayout::create([
                        'name' => $draft['name'],
                        'slug' => 'import-'.Str::uuid(),
                        'description' => 'Imported from '.$draft['source'],
                        'status' => 'draft',
                        'draft_layout_json' => $layout,
                    ]);
                    $product = Product::create([
                        'name' => $draft['name'],
                        'slug' => $data['slug'],
                        'product_layout_id' => $productLayout->id,
                        'status' => 'draft',
                        'meta_title' => $draft['meta_title'],
                        'meta_description' => $draft['meta_description'],
                        'meta_keywords' => $draft['meta_keywords'],
                    ]);
                    ProductPage::create([
                        'product_id' => $product->id,
                        'draft_content_json' => ['version' => 1, 'blocks' => $blocks],
                    ]);

                    return $product;
                });
            } catch (Throwable $failure) {
                Storage::disk('public')->deleteDirectory($folder);
                throw $failure;
            }
            Cache::put(ProductImportContext::layoutKey($request, $product->product_layout_id), ProductImportContext::summary($draft), now()->addDay());
            Cache::forget($key);

            return [
                'content_url' => route('admin.products.content', $product),
                'layout_url' => route('admin.product-layouts.builder', $product->product_layout_id),
                'layout_id' => $product->product_layout_id,
                'warnings' => $warnings,
            ];
        });

        if ($result === false) {
            return response()->json(['message' => 'This import is already running.'], 409);
        }

        return response()->json($result, 201);
    }

    private function validateDraft(array $draft, ProductPageController $pages, ProductLayoutController $layouts): array
    {
        $layout = $layouts->validateLayoutSnapshot(Request::create('/', 'POST', $draft['layout']));
        if ($layout instanceof JsonResponse) {
            throw ValidationException::withMessages(['url' => 'The imported layout could not be validated.']);
        }

        return [$layout, $pages->sanitizePreviewContent($layout, $draft['blocks'])];
    }

    private function transferLimit(int $limit): array
    {
        return [
            'on_headers' => static function (ResponseInterface $response) use ($limit): void {
                if ((int) $response->getHeaderLine('Content-Length') > $limit) {
                    throw new RuntimeException('The download is too large.');
                }
            },
            'progress' => static function ($total, $downloaded) use ($limit): void {
                if ($downloaded > $limit) {
                    throw new RuntimeException('The download is too large.');
                }
            },
        ];
    }

    private function omamoriPrices(): array
    {
        $options = ProductUrlImportParser::OMAMORI_PRICE_OPTIONS;
        $combinations = [];
        foreach ($options['delivery'] as $delivery) {
            foreach ($options['screen'] as $screen) {
                $combinations['delivery-'.$delivery.'|screen-'.$screen] = ['delivery' => $delivery, 'screen' => $screen];
            }
        }

        return $this->sourcePriceRows('ajax_price_table_omamori.php', $combinations, ['size50']);
    }

    private function dioramaPrices(): array
    {
        return $this->sourcePriceRows('ajax_price_table_diorama.php', [
            'screen-1' => ['screen' => 1],
            'screen-2' => ['screen' => 2],
        ], ProductUrlImportParser::DIORAMA_PRICE_SIZES);
    }

    private function sourcePriceRows(string $endpoint, array $combinations, array $sizes): array
    {
        $transfer = $this->transferLimit(100000);
        try {
            $responses = Http::pool(static function (Pool $pool) use ($endpoint, $combinations, $transfer): array {
                $requests = [];
                foreach ($combinations as $key => $parameters) {
                    $requests[] = $pool->as($key)->asForm()->connectTimeout(3)->timeout(6)->withoutRedirecting()
                        ->withOptions($transfer)
                        ->post('https://hotmobily.jp/products/acrylic/'.$endpoint, $parameters);
                }

                return $requests;
            });
        } catch (Throwable) {
            return [];
        }

        $variants = [];
        foreach ($responses as $key => $response) {
            if (! $response instanceof Response || ! $response->successful() || $response->json('status') !== 200) {
                continue;
            }
            $data = $response->json('rows');
            if (! is_array($data) || count($data) > 100) {
                continue;
            }
            $rows = [];
            foreach ($data as $row) {
                $quantity = $row['qty'] ?? null;
                if (! is_int($quantity) || $quantity < 1 || $quantity > 1000000 || isset($rows[$quantity])) {
                    continue;
                }
                $prices = $pricesWithTax = [];
                foreach ($sizes as $size) {
                    $price = $row[$size] ?? null;
                    if (! is_int($price) || $price < 0 || $price > 900000000) {
                        continue;
                    }
                    $withTax = $row[$size.'_inc'] ?? intdiv($price * 110, 100);
                    if (is_int($withTax) && $withTax >= 0 && $withTax <= 999999999) {
                        $prices[$size] = (string) $price;
                        $pricesWithTax[$size] = (string) $withTax;
                    }
                }
                if ($prices === []) {
                    continue;
                }
                $rows[$quantity] = [
                    'quantity' => $quantity,
                    'prices' => $prices,
                    'prices_with_tax' => $pricesWithTax,
                ];
            }
            $variants[$key] = array_values($rows);
        }

        return $variants;
    }

    private function downloadImages(array $urls, string $folder): array
    {
        $disk = Storage::disk('public');
        $local = [];
        $pending = array_values(array_filter($urls, ProductImportContext::isSourceImage(...)));
        $end = microtime(true) + 14;
        $transfer = $this->transferLimit(8000000);
        foreach (array_chunk($pending, 8) as $batch) {
            if (microtime(true) >= $end) {
                break;
            }
            try {
                $responses = Http::pool(static fn (Pool $pool) => array_map(
                    static fn (string $url) => $pool->as($url)->timeout(5)->connectTimeout(3)
                        ->withoutRedirecting()->withOptions($transfer)->get($url),
                    $batch
                ));
            } catch (Throwable) {
                continue;
            }
            foreach ($responses as $url => $response) {
                if (! $response instanceof Response || ! $response->successful()) {
                    continue;
                }
                $bytes = $response->body();
                $info = strlen($bytes) <= 8000000 ? @getimagesizefromstring($bytes) : false;
                $extension = self::IMAGE_EXTENSIONS[$info[2] ?? 0] ?? null;
                if ($extension && $disk->put($path = $folder.'/'.Str::uuid().'.'.$extension, $bytes)) {
                    $local[$url] = $disk->url($path);
                }
            }
        }

        return [$local, array_values(array_diff($urls, array_keys($local)))];
    }

    private function replaceImages(array $blocks, array $images): array
    {
        $attributes = [];
        foreach ($images as $remote => $local) {
            $attributes['src="'.e($remote).'"'] = 'src="'.e($local).'"';
        }
        array_walk_recursive($blocks, static function (&$value) use ($images, $attributes): void {
            if (is_string($value)) {
                $value = $images[$value] ?? strtr($value, $attributes);
            }
        });

        return $blocks;
    }
}
