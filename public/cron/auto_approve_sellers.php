<?php
// Security: this worker is CLI-only; do not expose it as a web endpoint.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Forbidden\n"); }
require dirname(__DIR__,2).'/config/bootstrap.php';
$count = panipathub_auto_approve_sellers();
echo date('Y-m-d H:i:s')." - auto-approved {$count} seller account(s)\n";
