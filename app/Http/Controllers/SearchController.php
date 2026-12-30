<?php

namespace App\Http\Controllers;

use App\Services\ViewDataService;
use App\Support\HtmlCompactor;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(protected ViewDataService $data) {}

    public function index(Request $request)
    {
        $raw = $request->query('q', '');
        $q = is_string($raw) ? mb_substr(trim($raw), 0, 120) : '';

        page_seo()->noindex();

        $results = $q === ''
            ? ['tours' => [], 'destinations' => [], 'articles' => [], 'cruises' => []]
            : $this->data->search($q);

        $html = view('pages.search', [
            'q' => $q,
            'results' => $results,
            'total' => count($results['tours'])
                + count($results['destinations'])
                + count($results['articles'])
                + count($results['cruises']),
            'destinations' => hub_enabled('tours_hub') ? $this->data->countries() : [],
            'keywords' => array_slice($this->data->popularKeywords(), 0, 8),
        ])->render();

        return response(config('html_cache.compact', true) ? HtmlCompactor::compact($html) : $html)
            ->header('X-Robots-Tag', 'noindex, follow');
    }
}
