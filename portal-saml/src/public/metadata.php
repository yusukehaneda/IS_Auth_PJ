<?php
/** SP メタデータ（このポータルの SAML 設定を XML で公開する） */
declare(strict_types=1);
require_once __DIR__ . '/../lib/saml.php';

$settings = saml_auth()->getSettings();
$metadata = $settings->getSPMetadata();
$errors   = $settings->validateMetadata($metadata);

if ($errors) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Invalid SP metadata: " . implode(', ', $errors);
    exit;
}
header('Content-Type: application/xml; charset=UTF-8');
echo $metadata;
