<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\FaqDetail;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class FaqController extends Controller
{
    public function productIndex()
    {
        $groups = $this->productGroups()->filter(fn (Faq $group) => filled($group->product_key));

        return view('faq.product', compact('groups'));
    }

    public function categoryShow(string $category)
    {
        $category = Str::lower(trim($category));
        $categoryRow = FaqCategory::where('url', $category.'.php')->firstOrFail();
        $faqs = FaqDetail::visible()->ordered()
            ->whereHas('faq', fn ($query) => $query->where('category_id', $categoryRow->id)->where('is_active', true))
            ->get();

        return view('faq.category-show', [
            'category' => $category,
            'pageTitle' => $categoryRow->category_name,
            'faqs' => $faqs,
        ]);
    }

    public function productShow(Product $product)
    {
        $productFaq = $this->matchingGroup($this->productGroups(), $product);
        $faqs = $productFaq?->details()->visible()->ordered()->get() ?? collect();

        return view('faq.product-show', compact('product', 'faqs', 'productFaq'));
    }

    public function productTopic(Request $request)
    {
        $key = (string) $request->string('code');
        $productFaq = Faq::forCategory('product')->where('is_active', true)
            ->where('product_key', $key)->ordered()->firstOrFail();
        $productKey = $key === 'rubber' ? 'rubberstrap' : $key;
        $product = Product::where('slug', $productKey)->orWhere('product_code', $key)->first();
        $faqs = $productFaq->details()->visible()->ordered()->get();

        return view('faq.product-show', compact('product', 'faqs', 'productFaq'));
    }

    private function productGroups(): Collection
    {
        return Faq::forCategory('product')->where('is_active', true)->ordered()->get();
    }

    private function matchingGroup(Collection $groups, Product $product): ?Faq
    {
        $keys = collect([$product->product_code, $product->slug, $product->name])
            ->map(fn ($value) => Str::lower(trim((string) $value)))->filter()->all();

        // The original records use "rubber" for the rubberstrap product.
        return $groups->first(fn (Faq $group) => in_array(Str::lower(trim((string) $group->product_key)), $keys, true))
            ?? (in_array('rubberstrap', $keys, true) ? $groups->firstWhere('product_key', 'rubber') : null);
    }
}
