<?php
namespace App\Controllers\Admin;

use App\Models\NewsletterSubscriber;

class NewsletterController extends AdminController
{
    public function index()
    {
        $search = trim((string)($_GET['search'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));

        $subscribers = NewsletterSubscriber::all($search, $status);
        $metrics = NewsletterSubscriber::metrics();

        $this->render('admin.newsletter.index', [
            'page_title'         => 'Newsletter Subscribers',
            'current_admin_page' => 'newsletter',
            'subscribers'        => $subscribers,
            'metrics'            => $metrics,
            'filters'            => [
                'search' => $search,
                'status' => $status,
            ],
            'success' => get_flash('success'),
            'error'   => get_flash('error'),
        ]);
    }

    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token()) {
            set_flash('error', 'Security token expired or invalid request.');
            $this->redirect('admin/newsletter');
            return;
        }

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id > 0 && NewsletterSubscriber::delete($id)) {
            set_flash('success', 'Subscriber removed successfully.');
        } else {
            set_flash('error', 'Failed to remove subscriber.');
        }

        $this->redirect('admin/newsletter');
    }

    public function exportCsv()
    {
        $subscribers = NewsletterSubscriber::all();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="newsletter-subscribers-' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Email', 'Status', 'Welcome Email Sent', 'IP Address', 'Subscribed At']);
        foreach ($subscribers as $row) {
            fputcsv($out, [
                $row['id'] ?? '',
                $row['email'] ?? '',
                $row['status'] ?? 'active',
                !empty($row['welcome_email_sent']) ? 'Yes' : 'No',
                $row['ip_address'] ?? '',
                $row['created_at'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }
}
