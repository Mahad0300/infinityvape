<?php
namespace App\Controllers\Admin;

use App\Models\ThemeSection;

class ThemeSectionController extends AdminController
{
    /**
     * Display UI / Theme Sections management page
     */
    public function index()
    {
        $announcements = ThemeSection::getAnnouncementBars();
        $heroSlides = ThemeSection::getHeroSlides();
        $twinBanners = ThemeSection::getTwinBanners();
        $seoContent = ThemeSection::getSeoContent();

        $activeTab = $_GET['tab'] ?? 'hero';

        $this->render('admin.theme_sections.index', [
            'page_title'         => 'Theme Sections | Storefront UI Manager',
            'current_admin_page' => 'theme-sections',
            'page_script'        => 'theme-sections.js',
            'announcements'      => $announcements,
            'heroSlides'         => $heroSlides,
            'twinBanners'        => $twinBanners,
            'seoContent'         => $seoContent,
            'activeTab'          => $activeTab,
            'success'            => $_GET['success'] ?? null,
            'error'              => $_GET['error'] ?? null
        ]);
    }

    /**
     * Save Announcement & Warning bars
     */
    public function saveAnnouncements()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'fda_warning_active' => isset($_POST['fda_warning_active']) ? 1 : 0,
                'fda_warning_text'   => $_POST['fda_warning_text'] ?? '',
                'promo_bar_active'   => isset($_POST['promo_bar_active']) ? 1 : 0,
                'promo_bar_text'     => $_POST['promo_bar_text'] ?? '',
                'promo_bar_link'     => $_POST['promo_bar_link'] ?? ''
            ];

            if (ThemeSection::saveAnnouncementBars($data)) {
                $this->redirect('admin/theme-sections?tab=announcements&success=' . urlencode('Announcement and warning bars updated successfully'));
                return;
            }
        }

        $this->redirect('admin/theme-sections?tab=announcements&error=' . urlencode('Failed to update announcements'));
    }

    /**
     * Save Hero Banner Slides
     */
    public function saveHero()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $slides = $_POST['slides'] ?? [];
            if (!is_array($slides)) $slides = [];

            if (ThemeSection::saveHeroSlides($slides)) {
                $this->redirect('admin/theme-sections?tab=hero&success=' . urlencode('Hero slider banners updated successfully'));
                return;
            }
        }

        $this->redirect('admin/theme-sections?tab=hero&error=' . urlencode('Failed to save hero slider'));
    }

    /**
     * Asynchronously upload a Hero Banner image and return path + filename-based alt text
     */
    public function uploadHeroImage()
    {
        header('Content-Type: application/json');

        if (!empty($_FILES['hero_image']['name']) && $_FILES['hero_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['hero_image']['tmp_name'];
            $ext = strtolower(pathinfo($_FILES['hero_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (!in_array($ext, $allowed, true)) {
                echo json_encode(['success' => false, 'message' => 'Invalid image format. Allowed: JPG, PNG, WEBP, GIF.']);
                exit;
            }

            $targetDir = ROOT_PATH . '/public/assets/images/banners/';
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }

            $base = pathinfo((string)$_FILES['hero_image']['name'], PATHINFO_FILENAME);
            $base = preg_replace('/[^\p{L}\p{N}\-_ ]+/u', '', $base);
            $base = trim((string)preg_replace('/\s+/', '-', $base), '-_. ');
            if ($base === '') {
                $base = 'banner-' . time();
            }
            $fileName = mb_substr($base, 0, 80) . '.' . $ext;
            if (move_uploaded_file($fileTmp, $targetDir . $fileName)) {
                $relativePath = 'assets/images/banners/' . $fileName;
                $altText = function_exists('image_alt_from_path') ? image_alt_from_path($relativePath) : pathinfo($fileName, PATHINFO_FILENAME);
                echo json_encode([
                    'success'       => true,
                    'url'           => asset($relativePath),
                    'relative_path' => $relativePath,
                    'alt_text'      => $altText
                ]);
                exit;
            }
        }

        echo json_encode(['success' => false, 'message' => 'Failed to upload image.']);
        exit;
    }

    /**
     * Save Twin Promo Banners
     */
    public function saveTwinBanners()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $banners = $_POST['banners'] ?? [];
            if (!is_array($banners)) $banners = [];

            if (ThemeSection::saveTwinBanners($banners)) {
                $this->redirect('admin/theme-sections?tab=twin&success=' . urlencode('Promo banner cards updated successfully'));
                return;
            }
        }

        $this->redirect('admin/theme-sections?tab=twin&error=' . urlencode('Failed to save promo banner cards'));
    }

    /**
     * Save SEO / Trusted Store Content Section
     */
    public function saveSeoContent()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                'title'     => $_POST['title'] ?? '',
                'content'   => $_POST['content'] ?? ''
            ];

            if (ThemeSection::saveSeoContent($data)) {
                $this->redirect('admin/theme-sections?tab=trusted_store&success=' . urlencode('Trusted Store & SEO Content updated successfully'));
                return;
            }
        }

        $this->redirect('admin/theme-sections?tab=trusted_store&error=' . urlencode('Failed to save SEO content section'));
    }
}
