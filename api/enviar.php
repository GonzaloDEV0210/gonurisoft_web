<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Falta el archivo de configuración del correo.']);
    exit;
}

$config = require $configPath;

if (empty($config['smtp_pass']) || $config['smtp_pass'] === 'TU_CONTRASENA_DE_HOSTINGER') {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'El servidor aún no tiene configurada la contraseña SMTP en api/config.php.'
    ]);
    exit;
}

// Leer cuerpo JSON o POST tradicional
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (!is_array($data)) {
    $data = $_POST;
}

$name    = trim((string)($data['name'] ?? ''));
$company = trim((string)($data['company'] ?? ''));
$email   = trim((string)($data['email'] ?? ''));
$service = trim((string)($data['service'] ?? ''));
$message = trim((string)($data['message'] ?? ''));
$honeypot = trim((string)($data['website'] ?? ''));

// Bloqueo silencioso si un bot llenó el campo oculto
if ($honeypot !== '') {
    echo json_encode(['ok' => true, 'message' => 'Solicitud recibida.']);
    exit;
}

// Límite básico de envíos por IP (máximo 5 cada 10 minutos)
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateFile = sys_get_temp_dir() . '/gonuri_rate_' . md5($ip) . '.json';
$now = time();
$window = 600;
$maxRequests = 5;
$timestamps = [];
if (file_exists($rateFile)) {
    $stored = json_decode((string)file_get_contents($rateFile), true);
    if (is_array($stored)) {
        $timestamps = array_values(array_filter($stored, static fn($t) => is_int($t) && ($now - $t) < $window));
    }
}
if (count($timestamps) >= $maxRequests) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'message' => 'Ha realizado demasiados envíos seguidos. Por favor intente nuevamente en unos minutos.']);
    exit;
}
$timestamps[] = $now;
@file_put_contents($rateFile, json_encode($timestamps), LOCK_EX);

if ($name === '' || $email === '' || $service === '' || $message === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Por favor, complete todos los campos obligatorios.']);
    exit;
}

if (mb_strlen($name) > 120 || mb_strlen($company) > 120 || mb_strlen($email) > 160 || mb_strlen($message) > 3000) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Uno o más campos exceden la longitud permitida.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'El correo electrónico ingresado no es válido.']);
    exit;
}

// Prevenir inyección de cabeceras
$cleanHeader = static fn(string $val): string => str_replace(["\r", "\n"], '', $val);
$safeName    = $cleanHeader($name);
$safeCompany = $cleanHeader($company !== '' ? $company : 'No especificada');
$safeEmail   = $cleanHeader($email);

$serviceLabels = [
    'medida'   => 'Software a la Medida',
    'saas'     => 'Alquiler de Software (SaaS)',
    'web'      => 'Desarrollo de Página Web',
    'integral' => 'Otro proyecto de Software',
];
$serviceLabel = $serviceLabels[$service] ?? $cleanHeader($service);

$subject = "Nueva solicitud web: {$serviceLabel} - {$safeName}";

$htmlBody = '
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; color: #0a111e; background: #f8fafc; padding: 24px;">
  <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px;">
    <h2 style="margin-top: 0; color: #0a111e;">Nueva solicitud desde Gonuri Soft</h2>
    <p style="color: #64748b; font-size: 14px;">Has recibido un nuevo mensaje desde el formulario de contacto:</p>
    <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
      <tr><td style="padding: 8px 0; color: #64748b; width: 150px;"><strong>Nombre:</strong></td><td style="padding: 8px 0;">' . htmlspecialchars($safeName, ENT_QUOTES, 'UTF-8') . '</td></tr>
      <tr><td style="padding: 8px 0; color: #64748b;"><strong>Empresa:</strong></td><td style="padding: 8px 0;">' . htmlspecialchars($safeCompany, ENT_QUOTES, 'UTF-8') . '</td></tr>
      <tr><td style="padding: 8px 0; color: #64748b;"><strong>Correo:</strong></td><td style="padding: 8px 0;"><a href="mailto:' . htmlspecialchars($safeEmail, ENT_QUOTES, 'UTF-8') . '" style="color: #2563eb;">' . htmlspecialchars($safeEmail, ENT_QUOTES, 'UTF-8') . '</a></td></tr>
      <tr><td style="padding: 8px 0; color: #64748b;"><strong>Servicio:</strong></td><td style="padding: 8px 0;">' . htmlspecialchars($serviceLabel, ENT_QUOTES, 'UTF-8') . '</td></tr>
    </table>
    <div style="background: #f1f5f9; border-radius: 8px; padding: 16px;">
      <strong style="display: block; margin-bottom: 8px; color: #0a111e;">Mensaje:</strong>
      <p style="margin: 0; white-space: pre-line; line-height: 1.5;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>
    </div>
  </div>
</body>
</html>';

$clientSubject = "Hemos recibido su solicitud | Gonuri Soft";
$escapedName    = htmlspecialchars($safeName, ENT_QUOTES, 'UTF-8');
$escapedCompany = htmlspecialchars($safeCompany, ENT_QUOTES, 'UTF-8');
$escapedService = htmlspecialchars($serviceLabel, ENT_QUOTES, 'UTF-8');
$escapedMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
$year           = date('Y');

$clientHtmlBody = '
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
</head>
<body style="margin:0; padding:0; background-color:#e2e8f0; font-family: Arial, Helvetica, sans-serif; color:#0a111e;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#e2e8f0; padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px; width:100%; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 12px 32px rgba(10,17,30,0.12);">
          <!-- Barra superior azul eléctrico -->
          <tr>
            <td style="height:5px; background-color:#2563eb; font-size:0; line-height:0;">&nbsp;</td>
          </tr>

          <!-- Encabezado tecnológico oscuro -->
          <tr>
            <td style="background-color:#0a111e; padding:34px 36px 28px 36px;">
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                  <td>
                    <span style="display:inline-block; font-size:22px; font-weight:700; letter-spacing:2px; color:#ffffff;">
                      GO<span style="color:#2563eb;">N</span>URI
                    </span>
                    <span style="display:block; font-size:10px; letter-spacing:6px; color:#e2e8f0; margin-top:2px;">
                      SOFT
                    </span>
                  </td>
                  <td align="right" valign="middle">
                    <span style="display:inline-block; padding:6px 12px; border-radius:999px; background-color:rgba(37,99,235,0.18); border:1px solid rgba(37,99,235,0.45); color:#e2e8f0; font-size:11px; font-weight:700; letter-spacing:0.6px;">
                      &#9679; SOLICITUD RECIBIDA
                    </span>
                  </td>
                </tr>
              </table>

              <h1 style="margin:24px 0 8px 0; font-size:24px; line-height:1.3; color:#ffffff; font-weight:700;">
                ¡Gracias por contactarnos, ' . $escapedName . '!
              </h1>
              <p style="margin:0; font-size:14px; line-height:1.6; color:#e2e8f0;">
                Hemos recibido correctamente su mensaje. Nuestro equipo de ingeniería y consultoría ya está revisando su requerimiento.
              </p>
            </td>
          </tr>

          <!-- Cuerpo principal -->
          <tr>
            <td style="padding:32px 36px;">
              <!-- Resumen de solicitud -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; margin-bottom:26px;">
                <tr>
                  <td style="padding:20px 22px;">
                    <p style="margin:0 0 12px 0; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px; color:#2563eb;">
                      Resumen de su consulta
                    </p>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:14px;">
                      <tr>
                        <td style="padding:6px 0; color:#64748b; width:140px;">Servicio:</td>
                        <td style="padding:6px 0; color:#0a111e; font-weight:700;">' . $escapedService . '</td>
                      </tr>
                      <tr>
                        <td style="padding:6px 0; color:#64748b;">Empresa:</td>
                        <td style="padding:6px 0; color:#0a111e; font-weight:700;">' . $escapedCompany . '</td>
                      </tr>
                      <tr>
                        <td style="padding:6px 0; color:#64748b;">Estado actual:</td>
                        <td style="padding:6px 0; color:#2563eb; font-weight:700;">En análisis técnico</td>
                      </tr>
                    </table>
                    <div style="margin-top:14px; padding-top:14px; border-top:1px solid #e2e8f0;">
                      <span style="display:block; font-size:12px; color:#64748b; margin-bottom:6px;">Mensaje enviado:</span>
                      <p style="margin:0; font-size:13px; line-height:1.6; color:#0a111e; white-space:pre-line;">' . $escapedMessage . '</p>
                    </div>
                  </td>
                </tr>
              </table>

              <!-- Próximos pasos -->
              <p style="margin:0 0 14px 0; font-size:15px; font-weight:700; color:#0a111e;">
                ¿Qué sucede ahora?
              </p>
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:26px;">
                <tr>
                  <td valign="top" style="padding:8px 0; width:34px;">
                    <span style="display:inline-block; width:24px; height:24px; line-height:24px; text-align:center; border-radius:6px; background-color:#2563eb; color:#ffffff; font-size:11px; font-weight:700;">01</span>
                  </td>
                  <td style="padding:8px 0; font-size:13px; line-height:1.5; color:#64748b;">
                    <strong style="color:#0a111e;">Evaluación de requerimientos:</strong> Analizamos su necesidad para definir la mejor solución técnica.
                  </td>
                </tr>
                <tr>
                  <td valign="top" style="padding:8px 0; width:34px;">
                    <span style="display:inline-block; width:24px; height:24px; line-height:24px; text-align:center; border-radius:6px; background-color:#0a111e; color:#ffffff; font-size:11px; font-weight:700;">02</span>
                  </td>
                  <td style="padding:8px 0; font-size:13px; line-height:1.5; color:#64748b;">
                    <strong style="color:#0a111e;">Contacto directo:</strong> Nos comunicaremos con usted a la brevedad para resolver dudas o coordinar una reunión.
                  </td>
                </tr>
                <tr>
                  <td valign="top" style="padding:8px 0; width:34px;">
                    <span style="display:inline-block; width:24px; height:24px; line-height:24px; text-align:center; border-radius:6px; background-color:#0a111e; color:#ffffff; font-size:11px; font-weight:700;">03</span>
                  </td>
                  <td style="padding:8px 0; font-size:13px; line-height:1.5; color:#64748b;">
                    <strong style="color:#0a111e;">Propuesta formal:</strong> Le presentaremos un plan claro de alcance, tiempos e inversión.
                  </td>
                </tr>
              </table>

              <p style="margin:0; font-size:13px; line-height:1.6; color:#64748b;">
                Si desea agregar algún detalle adicional, puede responder directamente a este correo o escribirnos a
                <a href="mailto:contacto@gonurisoft.com" style="color:#2563eb; font-weight:700; text-decoration:none;">contacto@gonurisoft.com</a>.
              </p>
            </td>
          </tr>

          <!-- Pie de página -->
          <tr>
            <td style="background-color:#0a111e; padding:22px 36px; text-align:center;">
              <p style="margin:0 0 4px 0; font-size:13px; font-weight:700; color:#ffffff;">
                Gonuri Soft
              </p>
              <p style="margin:0 0 10px 0; font-size:12px; color:#e2e8f0;">
                Tecnología que impulsa tu negocio
              </p>
              <p style="margin:0; font-size:11px; color:#64748b;">
                &copy; ' . $year . ' Gonuri Soft · Todos los derechos reservados
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';

/**
 * Envío SMTP directo por SSL (puerto 465) sin dependencias externas.
 */
function sendSmtpMail(array $cfg, string $toEmail, string $replyTo, string $replyName, string $subject, string $htmlBody): void
{
    $host = $cfg['smtp_host'];
    $port = (int)$cfg['smtp_port'];
    $user = $cfg['smtp_user'];
    $pass = $cfg['smtp_pass'];
    $to   = $toEmail;
    $fromName = $cfg['from_name'];

    $socket = @stream_socket_client(
        "ssl://{$host}:{$port}",
        $errno,
        $errstr,
        15,
        STREAM_CLIENT_CONNECT
    );

    if (!$socket) {
        throw new RuntimeException("No se pudo conectar al servidor SMTP ({$errno}: {$errstr}).");
    }

    stream_set_timeout($socket, 15);

    $read = static function () use ($socket): string {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    };

    $expect = static function (string $resp, array $codes) {
        $code = (int)substr($resp, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new RuntimeException("Error SMTP ({$code}): " . trim($resp));
        }
    };

    $sendCmd = static function (string $cmd, array $codes) use ($socket, $read, $expect) {
        fwrite($socket, $cmd . "\r\n");
        $expect($read(), $codes);
    };

    try {
        $expect($read(), [220]);
        $serverName = $_SERVER['SERVER_NAME'] ?? 'gonurisoft.com';
        $sendCmd("EHLO {$serverName}", [250]);
        $sendCmd('AUTH LOGIN', [334]);
        $sendCmd(base64_encode($user), [334]);
        $sendCmd(base64_encode($pass), [235]);
        $sendCmd("MAIL FROM:<{$user}>", [250]);
        $sendCmd("RCPT TO:<{$to}>", [250, 251]);
        $sendCmd('DATA', [354]);

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFrom    = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $encodedReply   = '=?UTF-8?B?' . base64_encode($replyName) . '?=';

        $headers = [
            "Date: " . date('r'),
            "From: {$encodedFrom} <{$user}>",
            "To: <{$to}>",
            "Reply-To: {$encodedReply} <{$replyTo}>",
            "Subject: {$encodedSubject}",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64",
        ];

        $payload = implode("\r\n", $headers)
            . "\r\n\r\n"
            . chunk_split(base64_encode($htmlBody))
            . "\r\n.";

        fwrite($socket, $payload . "\r\n");
        $expect($read(), [250]);
        $sendCmd('QUIT', [221]);
    } finally {
        fclose($socket);
    }
}

try {
    // 1. Notificación interna para Gonuri Soft
    sendSmtpMail($config, $config['to_email'], $safeEmail, $safeName, $subject, $htmlBody);

    // 2. Correo de confirmación automático para el cliente
    try {
        sendSmtpMail($config, $safeEmail, $config['to_email'], 'Gonuri Soft', $clientSubject, $clientHtmlBody);
    } catch (Throwable $autoReplyError) {
        // No interrumpir la confirmación principal si falla el envío de cortesía
    }

    echo json_encode([
        'ok'      => true,
        'message' => "Gracias, {$safeName}. Hemos recibido su solicitud y enviamos una confirmación a {$safeEmail}."
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'No se pudo enviar el mensaje en este momento. Por favor escriba directamente a contacto@gonurisoft.com.'
    ]);
}
