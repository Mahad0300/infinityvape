<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\NewsletterSubscriber;

class NewsletterController extends Controller
{
    public function subscribe()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->json(['success' => false, 'message' => 'Invalid request method.'], 405);
        }

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $payload = $_POST ?? [];
        }

        $token = $payload['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!verify_csrf_token($token)) {
            return $this->json(['success' => false, 'message' => 'Session expired. Please refresh the page and try again.'], 403);
        }

        $email = trim((string)($payload['email'] ?? ''));
        $ip = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? null);

        $res = NewsletterSubscriber::subscribe($email, $ip);
        if (!empty($res['ok']) && !empty($res['should_send_welcome']) && !empty($res['subscriber_id'])) {
            if (\App\Core\Mailer::sendWelcomeNewsletter($email)) {
                NewsletterSubscriber::markWelcomeEmailSent((int)$res['subscriber_id']);
            }
        }
        $statusCode = !empty($res['ok']) ? 200 : 422;

        return $this->json([
            'success' => !empty($res['ok']),
            'already' => !empty($res['already']),
            'message' => $res['message'] ?? ''
        ], $statusCode);
    }
}
