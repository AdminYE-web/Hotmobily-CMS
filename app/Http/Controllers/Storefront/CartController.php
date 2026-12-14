<?php

namespace App\Http\Controllers\Storefront;

use App\Models\OrderSubmission;
use App\Models\Product;
use App\Support\OrderSummaryFields;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartController extends ProductController
{
    public function add(Request $request, string $productPath)
    {
        $product = Product::query()->where('slug', $productPath)->where('status', 'active')->where('order_flow', 'cart')->firstOrFail();
        $data = $request->validate([
            'item_id' => ['required', 'uuid'],
            'editing' => ['nullable', 'boolean'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'selected_option_ids' => ['nullable', 'array', 'max:100'],
            'selected_option_ids.*' => ['integer', 'distinct', 'min:1'],
            'option_quantities' => ['nullable', 'array', 'max:100'],
            'option_quantities.*' => ['required', 'integer', 'min:0', 'max:10000'],
            'previous_order_number' => ['nullable', 'string', 'max:255'],
        ]);

        $cart = $this->cart($request);
        $id = $data['item_id'];
        $existing = $cart['items'][$id] ?? null;
        if (($data['editing'] ?? false)) {
            abort_unless($existing && $existing['product_id'] === $product->id, 404);
        } elseif ($existing) {
            return redirect()->route('cart.index');
        } elseif (count($cart['items']) >= 10) {
            return redirect()->route('cart.index')->with('error', 'カートに入れられるご注文の上限は、10点です。');
        }

        $item = [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => (int) $data['quantity'],
            'selected_option_ids' => array_map('intval', $data['selected_option_ids'] ?? []),
            'option_quantities' => $data['option_quantities'] ?? [],
            'previous_order_number' => $data['previous_order_number'] ?? '',
            'files' => $existing['files'] ?? [],
        ];
        try {
            $item['option_quantities'] = $this->quoteItem($product, $item)['optionQuantities'];
        } catch (ValidationException $exception) {
            return redirect()->to(route('products.show', ['productPath' => $product->slug]
                + ($existing ? ['cart_item' => $id] : []), true).'#order-form')
                ->withErrors($exception->errors())->withInput();
        }

        $cart['items'][$id] = $item;
        $this->saveCart($request, $cart);

        return redirect()->route('cart.index');
    }

    public function remove(Request $request, string $item)
    {
        $cart = $this->cart($request);
        abort_unless(isset($cart['items'][$item]), 404);
        Storage::delete(array_column($cart['items'][$item]['files'], 'path'));
        unset($cart['items'][$item]);
        $this->saveCart($request, $cart);

        return redirect()->route('cart.index');
    }

    public function index(Request $request)
    {
        return view('products.cart', ['items' => $this->quoteCart($this->cart($request))]);
    }

    public function customer(Request $request)
    {
        $cart = $this->cart($request);
        $items = $this->quoteCart($cart);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        return view('products.customer-details', [
            'product' => $items->firstWhere('product')?->product ?? new Product(['name' => 'カート']),
            'orderPayload' => ['customer' => $cart['customer']],
            'cartItems' => $items,
        ]);
    }

    public function checkout(Request $request)
    {
        $cart = $this->cart($request);
        $items = $this->quoteCart($cart);
        if ($items->isEmpty() || $items->contains(fn ($item) => $item->error !== null)) {
            return redirect()->route('cart.index')->with('error', 'ご注文内容をご確認ください。');
        }

        $data = $request->validate([
            'cart_files' => ['nullable', 'array:'.implode(',', $items->keys()->all())],
            'cart_files.*' => ['array', 'max:10'],
            'cart_files.*.*' => $this->customerRules()['customer_files.*'],
        ]);
        foreach ($data['cart_files'] ?? [] as $id => $files) {
            if (count($cart['items'][$id]['files']) + count($files) > 10) {
                return back()->withInput()->withErrors(['cart_files' => '入稿ファイルは1商品につき10点までです。']);
            }
        }

        $storedPaths = [];
        try {
            foreach ($data['cart_files'] ?? [] as $id => $files) {
                foreach ($files as $file) {
                    /** @var UploadedFile $file */
                    $path = $file->store('customer-files/cart/'.$id);
                    if ($path === false) {
                        throw new \RuntimeException('Unable to store cart artwork.');
                    }
                    $storedPaths[] = $path;
                    $cart['items'][$id]['files'][] = [
                        'name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'size' => (int) $file->getSize(),
                    ];
                }
            }
        } catch (\Throwable $exception) {
            Storage::delete($storedPaths);
            report($exception);

            return back()->withInput()->withErrors(['cart_files' => 'ファイルをアップロードできませんでした。']);
        }

        $this->saveCart($request, $cart);

        return redirect()->route('cart.customer');
    }

    public function saveCustomer(Request $request)
    {
        $cart = $this->cart($request);
        $items = $this->quoteCart($cart);
        if ($items->isEmpty() || $items->contains(fn ($item) => $item->error !== null)) {
            return redirect()->route('cart.index')->with('error', 'ご注文内容をご確認ください。')->withInput();
        }

        $rules = $this->customerRules();
        unset($rules['customer_files'], $rules['customer_files.*']);
        $cart['customer'] = $request->validate($rules)['customer'];
        $this->saveCart($request, $cart);

        return redirect()->route('cart.confirm');
    }

    public function confirm(Request $request)
    {
        $cart = $this->cart($request);
        $items = $this->quoteCart($cart);
        if (empty($cart['customer']) || $items->isEmpty() || $items->contains(fn ($item) => $item->error !== null)) {
            return redirect()->route('cart.customer');
        }

        $token = (string) Str::uuid();
        $request->session()->put('configured_cart_review', ['token' => $token, 'hash' => $this->reviewHash($cart, $items)]);

        return view('products.order-confirm', [
            'cartItems' => $items,
            'orderPayload' => ['customer' => $cart['customer']],
            'reviewToken' => $token,
        ]);
    }

    public function submit(Request $request)
    {
        $cart = $this->cart($request);
        $review = $request->session()->get('configured_cart_review');
        if (empty($cart['customer']) || empty($cart['items'])) {
            return redirect()->route('cart.customer');
        }
        $items = $this->quoteCart($cart);
        if ($items->contains(fn ($item) => $item->error !== null)) {
            return redirect()->route('cart.customer')->with('error', 'ご注文内容をご確認ください。');
        }
        if (! $review || $review['token'] !== $request->input('review_token') || $review['hash'] !== $this->reviewHash($cart, $items)) {
            return redirect()->route('cart.confirm')->with('error', 'ご注文内容が更新されました。もう一度ご確認ください。');
        }

        if (! $request->boolean('terms_accepted')) {
            return redirect()->route('cart.confirm')->with('error', '反社会勢力排除条項への同意が必要です。');
        }

        $customer = $cart['customer'];
        $reference = 'ODR_HM_'.strtoupper(str_replace('-', '', $cart['id']));
        $emailHtml = view('products.cart-email', compact('items', 'customer', 'reference'))->render();
        try {
            $termsAcceptedAt = now()->toIso8601String();
            $submissions = DB::transaction(function () use ($items, $customer, $reference, $emailHtml, $termsAcceptedAt) {
                if (OrderSubmission::query()->where('order_number', $reference.'-1')->exists()) {
                    return collect();
                }

                return $items->values()->map(function ($item, int $index) use ($customer, $reference, $emailHtml, $termsAcceptedAt) {
                    $number = $reference.'-'.($index + 1);
                    $legacyKey = strtolower(substr(hash('sha256', $number), 0, 15));
                    $legacyCustomerId = 'cus_'.substr(strtolower(hash('sha256', $reference)), 0, 15);
                    $legacyProductId = 'prd_'.$legacyKey;
                    $product = $item->product;
                    $payment = $customer['payment'] ?? '';
                    $orderValues = $item->previous_order_number !== ''
                        ? [['name' => 'previous_order_number', 'value' => $item->previous_order_number]]
                        : [];

                    $submission = OrderSubmission::query()->create([
                        'order_number' => $number, 'cart_reference' => $reference, 'product_id' => $product->id,
                        'product_name' => $product->name, 'product_slug' => $product->slug,
                        'customer_email' => $customer['email'], 'customer_data' => $customer,
                        'legacy_customer_id' => $legacyCustomerId, 'legacy_product_detail_id' => $legacyProductId,
                        'quantity' => $item->quantity, 'total_amount' => $item->quote['total'],
                        'subtotal_amount' => $item->quote['subtotal'], 'shipping_amount' => $item->quote['shipping'],
                        'discount_amount' => $item->quote['discount'],
                        'payment_method' => $payment ?: null, 'status' => 'pending',
                        'order_values' => $orderValues, 'customer_files' => $item->files,
                        'summary_rows' => $item->summary, 'price_rows' => $item->priceRows,
                        'payload' => [
                            'cart_reference' => $reference,
                            'selected_option_ids' => $item->selected_option_ids,
                            'option_quantities' => $item->option_quantities ?? [],
                            'tax_amount' => $item->quote['tax'],
                            'terms_accepted_at' => $termsAcceptedAt,
                        ],
                        'email_html' => $emailHtml,
                    ]);

                    $this->persistLegacyOrder(
                        $number, $legacyCustomerId, $legacyProductId, $product, $item->quantity,
                        $item->quote['total'], $item->quote['subtotal'], $item->quote['discount'], $item->quote['shipping'],
                        $item->quote['product'], $payment, implode(',', array_column($item->files, 'path')),
                        $item->previous_order_number, $item->quote['tax']
                    );

                    return $submission;
                });
            });
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('cart.confirm')->with('error', '注文情報を保存できませんでした。時間をおいて再度お試しください。');
        }

        $request->session()->forget(['configured_cart', 'configured_cart_review']);
        $request->session()->put('configured_cart_receipt', $reference);
        if ($submissions->isNotEmpty()) {
            $status = ['status' => 'completed', 'completed_at' => now()];
            try {
                Mail::html($emailHtml, fn ($message) => $message->to($customer['email'])
                    ->bcc('pooh250841@hotmail.com')->subject('ご注文ありがとうございます【'.$reference.'】'));
                $status['email_sent_at'] = now();
            } catch (\Throwable $exception) {
                report($exception);
                $status['status'] = 'email_failed';
                $status['email_error'] = Str::limit($exception->getMessage(), 2000, '');
            }
            OrderSubmission::query()->whereKey($submissions->pluck('id')->all())->update($status);
        }

        return redirect()->route('cart.receipt');
    }

    public function receipt(Request $request)
    {
        $reference = $request->session()->get('configured_cart_receipt');
        abort_unless(is_string($reference), 404);

        return view('products.order-complete', [
            'orderNumber' => $reference,
            'emailSent' => OrderSubmission::query()->where('order_number', $reference.'-1')->whereNotNull('email_sent_at')->exists(),
        ]);
    }

    private function cart(Request $request): array
    {
        return $request->session()->get('configured_cart') ?? [
            'id' => (string) Str::uuid(), 'items' => [], 'customer' => [],
        ];
    }

    private function saveCart(Request $request, array $cart): void
    {
        $request->session()->put('configured_cart', $cart);
        $request->session()->forget('configured_cart_review');
    }

    private function quoteCart(array $cart): \Illuminate\Support\Collection
    {
        $products = Product::query()->whereIn('id', array_column($cart['items'], 'product_id'))
            ->where('status', 'active')->where('order_flow', 'cart')->get()->keyBy('id');

        return collect($cart['items'])->map(function (array $item) use ($products) {
            $product = $products->get($item['product_id']);
            try {
                if ($product === null) {
                    throw ValidationException::withMessages(['product' => 'この商品は現在ご注文いただけません。']);
                }

                return (object) ($item + $this->quoteItem($product, $item) + ['product' => $product, 'error' => null]);
            } catch (ValidationException $exception) {
                return (object) ($item + ['product' => $product, 'error' => $exception->validator->errors()->first()]);
            }
        });
    }

    private function reviewHash(array $cart, \Illuminate\Support\Collection $items): string
    {
        return hash('sha256', json_encode([
            $cart, $items->map(fn ($item) => [$item->quote, $item->confirmSummary, $item->confirmCharges]),
        ], JSON_THROW_ON_ERROR));
    }
}
