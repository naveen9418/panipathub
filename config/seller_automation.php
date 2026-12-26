<?php
/**
 * Run the two-minute seller auto-approval rule.
 * Seller products remain independently subject to manual admin approval.
 */
function panipathub_auto_approve_sellers(): int {
    if (!db()) return 0;
    try {
        $stmt = db()->prepare("UPDATE sellers SET status='approved', admin_note='Automatically approved 2 minutes after registration.' WHERE status='pending' AND created_at <= DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
        $stmt->execute();
        return $stmt->rowCount();
    } catch (Throwable $e) {
        error_log('PanipatHub auto-approval error: '.$e->getMessage());
        return 0;
    }
}
