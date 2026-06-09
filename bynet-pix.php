<?php
/**
 * bynet-pix.php — Adaptador BR Pix Solutions (PIX) para recarga TIM
 *
 * Gateway: https://api.brpixsolutions.com
 * Autenticacao: HMAC-SHA256 assinado (X-API-Key / X-Timestamp / X-Nonce / X-Signature)
 *
 * Rotas (via .htaccess / router.php):
 *   POST /api/public/create-pix-payment       (action=create) -> cria cobranca PIX
 *   POST /api/public/check-pix-payment-status (action=status) -> consulta status
 *
 * Contrato do FRONT (NAO mexer — o front ja consome este shape):
 *   create  envia  {amount, phone, customerName, customerEmail, customerDocument}
 *           espera {pixCode, qrCodeBase64, transactionId, status}
 *   status  envia  {transactionId}
 *           espera {status: "PAID" | "PENDING"}
 */

require_once __DIR__ . '/config-secrets.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metodo nao permitido.']);
    exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode(['error' => 'JSON invalido.']);
    exit;
}

define('BRPIX_API_URL', 'https://api.brpixsolutions.com');

/**
 * Gera um UUID v4 em minusculas (usado como Nonce).
 */
function brpix_uuid_v4(): string {
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return strtolower(vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4)));
}

/**
 * Faz uma requisicao assinada (HMAC-SHA256) para a BR Pix Solutions.
 *
 * @param string $method  GET ou POST
 * @param string $path    caminho exato usado na assinatura (ex.: /pix/cash-in)
 * @param string $body    corpo cru (string JSON) — vazio em GET
 * @return array{code:int, body:?array, error:?string, raw:string}
 */
function brpix_request(string $method, string $path, string $body = ''): array {
    $timestamp = (string) time();
    $nonce     = brpix_uuid_v4();

    // Assinatura: METHOD|PATH|TIMESTAMP|NONCE|BODY
    $payload   = $method . '|' . $path . '|' . $timestamp . '|' . $nonce . '|' . $body;
    $signature = hash_hmac('sha256', $payload, BRPIX_SECRET_KEY);

    $headers = [
        'X-API-Key: '   . BRPIX_PUBLIC_KEY,
        'X-Timestamp: ' . $timestamp,
        'X-Nonce: '     . $nonce,
        'X-Signature: ' . $signature,
        'Content-Type: application/json',
        'Accept: application/json',
    ];

    $ch = curl_init(BRPIX_API_URL . $path);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST]       = true;
        $opts[CURLOPT_POSTFIELDS] = $body;
    } else {
        $opts[CURLOPT_CUSTOMREQUEST] = 'GET';
    }
    curl_setopt_array($ch, $opts);

    $response  = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    return [
        'code'  => $httpCode,
        'body'  => $response !== false ? json_decode($response, true) : null,
        'error' => $curlError ?: null,
        'raw'   => is_string($response) ? $response : '',
    ];
}

$action = $_GET['action'] ?? 'create';

// ================================================================
//  ACTION: create  —  Gera cobranca PIX
// ================================================================
if ($action === 'create') {
    $amount = $data['amount'] ?? null;
    $phone  = preg_replace('/\D/', '', $data['phone'] ?? '');
    $name   = trim($data['customerName'] ?? '') ?: 'Cliente TIM';

    if (!$amount) {
        http_response_code(422);
        echo json_encode(['error' => 'O campo amount e obrigatorio.']);
        exit;
    }
    $amountCents = intval(round(floatval($amount) * 100)); // reais -> centavos
    if ($amountCents < 600) {
        http_response_code(422);
        echo json_encode(['error' => 'Valor minimo do pagamento e R$ 6,00.']);
        exit;
    }

    $externalId  = 'tim_' . bin2hex(random_bytes(8));
    $description = 'Recarga TIM' . ($phone !== '' ? ' ' . $phone : '');

    // IMPORTANTE: o corpo assinado deve ser EXATAMENTE o corpo enviado.
    $body = json_encode([
        'amount'      => $amountCents,
        'description' => $description,
        'external_id' => $externalId,
        'expires_in'  => 1800,
    ]);

    $res = brpix_request('POST', '/pix/cash-in', $body);

    if ($res['error']) {
        http_response_code(502);
        echo json_encode(['error' => 'Falha na comunicacao com a API.', 'detail' => $res['error']]);
        exit;
    }

    $b = $res['body'] ?? [];
    // A BR Pix Solutions aceita a cobranca de forma ASSINCRONA -> retorna 202.
    if (!in_array($res['code'], [200, 201, 202], true)) {
        @file_put_contents(__DIR__ . '/pix_debug.log',
            date('c') . " CREATE FAIL http={$res['code']}\n  PAYLOAD: $body\n  BRPIX: {$res['raw']}\n\n",
            FILE_APPEND | LOCK_EX);
        http_response_code(($res['code'] >= 400 && $res['code'] < 600) ? $res['code'] : 502);
        echo json_encode([
            'error'  => $b['error']['message'] ?? $b['message'] ?? $b['error'] ?? 'Erro ao gerar pagamento.',
            'detail' => $b['error']['detail'] ?? $b['detail'] ?? null,
        ]);
        exit;
    }

    // a resposta pode vir no topo ou aninhada em "data" — tratamos ambos
    $node = $b['data'] ?? $b;
    $pix  = $node['pix'] ?? [];

    // codigo copia-e-cola: a API real devolve "pix_copia_e_cola" no topo
    $pixCode = $node['pix_copia_e_cola']
        ?? $pix['qr_code']
        ?? $pix['code']
        ?? null;

    // imagem do QR (data:image/png;base64,...): "qr_code_image" no topo
    $qrImage = $node['qr_code_image']
        ?? $pix['qr_code_image']
        ?? $pix['qrcode_base64']
        ?? null;

    // id da cobranca usado depois no polling (GET /pix/charge/{id})
    $txid = $node['id'] ?? $node['txid'] ?? null;

    if ($pixCode === null || $txid === null) {
        http_response_code(502);
        echo json_encode(['error' => 'Pagamento criado, mas o codigo PIX nao foi encontrado.']);
        exit;
    }

    // resposta no shape que o front espera
    echo json_encode([
        'pixCode'       => $pixCode,
        'qrCodeBase64'  => $qrImage,
        'transactionId' => $txid,
        'status'        => 'PENDING',
    ]);
    exit;
}

// ================================================================
//  ACTION: status  —  Consulta status do pagamento
// ================================================================
if ($action === 'status') {
    $transactionId = $data['transactionId'] ?? null;
    if (!$transactionId) {
        http_response_code(422);
        echo json_encode(['error' => 'O campo transactionId e obrigatorio.']);
        exit;
    }

    $path = '/pix/charge/' . rawurlencode($transactionId);
    $res  = brpix_request('GET', $path, ''); // corpo vazio em GET

    if ($res['error']) { echo json_encode(['status' => 'PENDING']); exit; } // resiliente no polling

    $b    = $res['body'] ?? [];
    $node = $b['data'] ?? $b;

    // A API real NAO tem campo "status": a confirmacao vem por "paid_at"
    // (data de pagamento) e/ou "end_to_end_id" (E2E do PIX liquidado).
    $st     = strtoupper((string) ($node['status'] ?? ''));
    $paidAt = $node['paid_at'] ?? null;
    $e2e    = $node['end_to_end_id'] ?? null;

    $isPaid = (!empty($paidAt))
        || (!empty($e2e))
        || in_array($st, ['PAID', 'APPROVED', 'COMPLETED', 'CONFIRMED', 'SUCCESS'], true);

    echo json_encode(['status' => $isPaid ? 'PAID' : 'PENDING']);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Acao desconhecida.']);
