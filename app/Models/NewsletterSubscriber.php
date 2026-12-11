<?php
namespace App\Models;

use App\Core\Model;
use PDO;

class NewsletterSubscriber extends Model
{
    public static function ensureTable(PDO $db): bool
    {
        static $verified = false;
        if ($verified) return true;

        try {
            $chk = $db->query("SHOW TABLES LIKE 'newsletter_subscribers'");
            if ($chk && $chk->fetchColumn()) {
                $verified = true;
                return true;
            }

            $db->exec("CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `email` VARCHAR(255) NOT NULL,
                `status` ENUM('active', 'unsubscribed') NOT NULL DEFAULT 'active',
                `welcome_email_sent` TINYINT(1) NOT NULL DEFAULT 0,
                `ip_address` VARCHAR(45) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_newsletter_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $verified = true;
            return true;
        } catch (\Exception $e) {
            error_log("NewsletterSubscriber::ensureTable error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Subscribe an email address
     */
    public static function subscribe(string $email, ?string $ip = null): array
    {
        $email = trim(strtolower($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'already' => false, 'message' => 'Please enter a valid email address.'];
        }

        $db = self::getDB();
        if (!$db) {
            return ['ok' => false, 'already' => false, 'message' => 'Unable to process request right now.'];
        }

        try {
            self::ensureTable($db);

            $stmt = $db->prepare("SELECT id, status, welcome_email_sent FROM newsletter_subscribers WHERE LOWER(email) = ? LIMIT 1");
            $stmt->execute([$email]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $existingId = (int)$existing['id'];
                if (($existing['status'] ?? 'active') === 'unsubscribed') {
                    $upd = $db->prepare("UPDATE newsletter_subscribers SET status = 'active', ip_address = COALESCE(?, ip_address) WHERE id = ?");
                    $upd->execute([$ip, $existingId]);
                    return [
                        'ok'                  => true,
                        'already'             => false,
                        'subscriber_id'       => $existingId,
                        'should_send_welcome' => empty($existing['welcome_email_sent']),
                        'message'             => 'Thank you for subscribing!'
                    ];
                }
                return [
                    'ok'                  => true,
                    'already'             => true,
                    'subscriber_id'       => $existingId,
                    'should_send_welcome' => false,
                    'message'             => 'You are already subscribed to our newsletter.'
                ];
            }

            $ins = $db->prepare("INSERT INTO newsletter_subscribers (email, status, welcome_email_sent, ip_address) VALUES (?, 'active', 0, ?)");
            $ins->execute([$email, $ip]);
            $newId = (int)$db->lastInsertId();

            return [
                'ok'                  => true,
                'already'             => false,
                'subscriber_id'       => $newId,
                'should_send_welcome' => true,
                'message'             => 'Thank you for subscribing!'
            ];
        } catch (\Exception $e) {
            error_log("NewsletterSubscriber::subscribe error: " . $e->getMessage());
            return ['ok' => false, 'already' => false, 'message' => 'Failed to subscribe. Please try again.'];
        }
    }

    /**
     * Mark welcome_email_sent = 1 after SMTP delivery succeeds
     */
    public static function markWelcomeEmailSent(int $id): bool
    {
        $db = self::getDB();
        if (!$db || $id <= 0) return false;

        try {
            $stmt = $db->prepare("UPDATE newsletter_subscribers SET welcome_email_sent = 1 WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (\Exception $e) {
            error_log("NewsletterSubscriber::markWelcomeEmailSent error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all subscribers with optional search & status filter
     */
    public static function all(string $search = '', string $status = ''): array
    {
        $db = self::getDB();
        if (!$db) return [];

        try {
            self::ensureTable($db);
            $sql = "SELECT * FROM newsletter_subscribers WHERE 1=1";
            $params = [];

            if ($search !== '') {
                $sql .= " AND LOWER(email) LIKE ?";
                $params[] = '%' . strtolower(trim($search)) . '%';
            }
            if ($status !== '' && in_array($status, ['active', 'unsubscribed'], true)) {
                $sql .= " AND status = ?";
                $params[] = $status;
            }

            $sql .= " ORDER BY id DESC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("NewsletterSubscriber::all error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Summary metrics for Admin Newsletter page
     */
    public static function metrics(): array
    {
        $db = self::getDB();
        if (!$db) {
            return ['total' => 0, 'active' => 0, 'welcome_sent' => 0, 'this_month' => 0];
        }

        try {
            self::ensureTable($db);
            $stmt = $db->query("
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active,
                    SUM(CASE WHEN welcome_email_sent = 1 THEN 1 ELSE 0 END) AS welcome_sent,
                    SUM(CASE WHEN DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m') THEN 1 ELSE 0 END) AS this_month
                FROM newsletter_subscribers
            ");
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            return [
                'total'        => (int)($row['total'] ?? 0),
                'active'       => (int)($row['active'] ?? 0),
                'welcome_sent' => (int)($row['welcome_sent'] ?? 0),
                'this_month'   => (int)($row['this_month'] ?? 0),
            ];
        } catch (\Exception $e) {
            return ['total' => 0, 'active' => 0, 'welcome_sent' => 0, 'this_month' => 0];
        }
    }

    /**
     * Delete a subscriber by ID
     */
    public static function delete(int $id): bool
    {
        $db = self::getDB();
        if (!$db || $id <= 0) return false;

        try {
            $stmt = $db->prepare("DELETE FROM newsletter_subscribers WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (\Exception $e) {
            error_log("NewsletterSubscriber::delete error: " . $e->getMessage());
            return false;
        }
    }
}
