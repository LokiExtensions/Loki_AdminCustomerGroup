<?php

declare(strict_types=1);

use Magento\Framework\App\Bootstrap;
use Magento\Framework\Encryption\EncryptorInterface;

if (getenv('LOKI_CUSTOMER_GROUP_DISPOSABLE') !== '1') {
    fwrite(STDERR, "This fixture requires an explicitly opted-in disposable Hersir shop.\n");
    exit(2);
}

$arguments = array_slice($_SERVER['argv'] ?? [], 1);
$formKey = array_shift($arguments);
if (!is_string($formKey) || !preg_match('/^[A-Za-z0-9]{16}$/D', $formKey) || $arguments === []) {
    fwrite(STDERR, "Usage: php secret-key.php FORM_KEY route/controller/action...\n");
    exit(2);
}

require getcwd() . '/app/bootstrap.php';
$encryptor = Bootstrap::create(getcwd(), $_SERVER)->getObjectManager()->get(EncryptorInterface::class);
foreach ($arguments as $path) {
    if (!preg_match('#^[a-z0-9_]+/[a-z0-9_]+/[A-Za-z0-9_]+$#D', $path)) {
        fwrite(STDERR, "Invalid route: $path\n");
        exit(2);
    }
    [$route, $controller, $action] = explode('/', $path);
    echo $path, "\t", $encryptor->getHash($route . $controller . $action . $formKey), "\n";
}
