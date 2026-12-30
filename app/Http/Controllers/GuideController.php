<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersWithHtmlCache;
use App\Services\ViewDataService;

class GuideController extends Controller
{
    use RendersWithHtmlCache;

    public function __construct(protected ViewDataService $data) {}

    public function index()
    {
        return $this->cachedHtmlResponse(fn () => view('pages.guide.index', [
            'country' => null,
            'category' => null,
            'articles' => $this->data->articles(),
            'categories' => $this->data->blogCategories(),
            'contentTags' => $this->data->contentTags(),
            'keywords' => $this->data->popularKeywords(),
            'faqs' => $this->data->listingFaqs(),
        ])->render());
    }

    public function country(string $country)
    {
        return $this->cachedHtmlResponse(function () use ($country) {
            $category = $this->data->blogCategoryBySlug($country);
            if ($category) {
                return view('pages.guide.index', [
                    'country' => null,
                    'category' => $category,
                    'articles' => $this->data->articlesByCategorySlug($country),
                    'categories' => $this->data->blogCategories(),
                    'contentTags' => $this->data->contentTags(),
                    'keywords' => $this->data->popularKeywords(),
                    'faqs' => $this->data->listingFaqs(),
                ])->render();
            }

            $countryData = $this->data->country($country) ?? abort(404);

            return view('pages.guide.index', [
                'country' => $countryData,
                'category' => null,
                'articles' => $this->data->articlesByCountry($country),
                'categories' => $this->data->blogCategories(),
                'contentTags' => $this->data->contentTags(),
                'keywords' => $this->data->popularKeywords(),
                'faqs' => $this->data->listingFaqs(),
            ])->render();
        });
    }

    public function show(string $country, string $slug)
    {
        return $this->cachedHtmlResponse(function () use ($slug) {
            $article = $this->data->article($slug) ?? abort(404);

            page_seo()->image($article['imageDetail'] ?? $article['image'] ?? null);
            page_seo()->type('article');

            $comments = filled($article['id'] ?? null)
                ? \App\Models\Comment::query()->approved()->where('article_id', $article['id'])->latest()->limit(20)->get()
                : collect();

            return view('pages.guide.show', [
                'article' => $article,
                'related' => $this->data->relatedArticles($article, 2),
                'comments' => $comments,
                'categories' => $this->data->blogCategories(),
                'keywords' => $this->data->popularKeywords(),
            ])->render();
        });
    }
}
