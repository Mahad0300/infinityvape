<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;
use App\Models\Brand;
use App\Models\Collection;
use App\Models\BlogPost;
use App\Models\ThemeSection;

class HomeController extends Controller
{
    public function index()
    {
        // Set $showCountdown = true when you want to show the Coming Soon countdown on root homepage
        $showCountdown = true;
        $launchTimestamp = strtotime('2026-12-16 00:00:00');
        if ($showCountdown && time() < $launchTimestamp) {
            $this->render('front.home.countdown', [
                'launch_timestamp' => $launchTimestamp
            ]);
            return;
        }

        $brands = Brand::active();
        $categories = Collection::getMainCategories(4);
        $newArrivals = Product::newArrivals(10);
        $bestSellers = Product::bestSellers(10);
        $disposableVapes = Product::disposables(18);
        $vapeJuices = Product::vapeJuices(18);
        $nicotinePouches = Product::nicotinePouches(18);
        $latestBlogs = BlogPost::latest(4);
        $seoContent = ThemeSection::getSeoContent();
        $heroSlides = ThemeSection::getHeroSlides();

        $this->render('front.home.index', [
            'page_title' => 'Online Vape Store | Every Flavor. In Stock.',
            'meta_description' => 'Shop top disposable vapes, premium e-liquids, nicotine pouches, and hardware devices at Infinity Vape Shop. Guaranteed authentic with same-day fast shipping.',
            'canonical_url' => rtrim(url(), '/') . '/',
            'page_js' => 'home',
            'brands' => $brands,
            'categories' => $categories,
            'newArrivals' => $newArrivals,
            'bestSellers' => $bestSellers,
            'disposableVapes' => $disposableVapes,
            'vapeJuices' => $vapeJuices,
            'nicotinePouches' => $nicotinePouches,
            'latestBlogs' => $latestBlogs,
            'seoContent' => $seoContent,
            'heroSlides' => $heroSlides
        ]);
    }
}
