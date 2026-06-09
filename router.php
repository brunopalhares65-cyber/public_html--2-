<?php
/**
 * router.php — Roteador para o servidor embutido do PHP (dev local)
 *
 * Uso:  php -S localhost:8000 router.php
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// API: criar pagamento PIX
if ($uri === '/api/public/create-pix-payment') {
    $_GET['action'] = 'create';
    require __DIR__ . '/bynet-pix.php';
    return true;
}

// API: checar status do pagamento
if ($uri === '/api/public/check-pix-payment-status') {
    $_GET['action'] = 'status';
    require __DIR__ . '/bynet-pix.php';
    return true;
}

// Arquivo estatico em dist/
$distFile = __DIR__ . '/dist' . $uri;
if ($uri !== '/' && is_file($distFile)) {
    $ext = pathinfo($distFile, PATHINFO_EXTENSION);
    $mimeTypes = [
        'html' => 'text/html',
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'svg'  => 'image/svg+xml',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'ico'  => 'image/x-icon',
        'woff2'=> 'font/woff2',
    ];
    if (isset($mimeTypes[$ext])) {
        header('Content-Type: ' . $mimeTypes[$ext]);
    }
    readfile($distFile);
    return true;
}

// Se for asset estatico que nao existe, retorna 404 (evita erro de MIME)
$ext = pathinfo($uri, PATHINFO_EXTENSION);
if (in_array(strtolower($ext), ['js', 'css', 'png', 'jpg', 'jpeg', 'svg', 'webp', 'gif', 'ico', 'woff2', 'woff', 'map'], true)) {
    http_response_code(404);
    echo '404 Not Found';
    return true;
}

// Fallback SPA -> dist/index.html
$index = __DIR__ . '/dist/index.html';
if (is_file($index)) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($index);
    return true;
}

http_response_code(404);
echo '404 Not Found';
return true;
