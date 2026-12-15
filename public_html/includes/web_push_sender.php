<?php
/**
 * Minimal Web Push sender (RFC 8291 aes128gcm + VAPID ES256).
 * Requires PHP openssl + curl extensions.
 */

function web_push_base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function web_push_base64url_decode($data) {
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

function web_push_pad32($bytes) {
    return str_pad($bytes, 32, "\x00", STR_PAD_LEFT);
}

function web_push_uncompressed_public_key($x, $y) {
    return "\x04" . web_push_pad32($x) . web_push_pad32($y);
}

function web_push_normalize_public_key_bytes($bytes) {
    if (strlen($bytes) === 64) {
        $bytes = "\x04" . $bytes;
    }
    if (strlen($bytes) < 65 || $bytes[0] !== "\x04") {
        throw new RuntimeException('Invalid public key length: ' . strlen($bytes));
    }
    $rest = substr($bytes, 1);
    if (strlen($rest) !== 64) {
        $rest = str_pad($rest, 64, "\x00", STR_PAD_LEFT);
    }
    return "\x04" . $rest;
}

function web_push_hkdf($salt, $ikm, $info, $length) {
    $prk = hash_hmac('sha256', $ikm, $salt, true);
    return substr(hash_hmac('sha256', $info . chr(1), $prk, true), 0, $length);
}

function web_push_der_to_raw_signature($der) {
    $pos = 0;
    if (ord($der[$pos++]) !== 0x30) {
        throw new RuntimeException('Invalid DER signature');
    }
    $len = ord($der[$pos++]);
    if ($len & 0x80) {
        $pos += ($len & 0x7f);
    }
    if (ord($der[$pos++]) !== 0x02) {
        throw new RuntimeException('Invalid DER signature (R)');
    }
    $rLen = ord($der[$pos++]);
    $r = substr($der, $pos, $rLen);
    $pos += $rLen;
    if (ord($der[$pos++]) !== 0x02) {
        throw new RuntimeException('Invalid DER signature (S)');
    }
    $sLen = ord($der[$pos++]);
    $s = substr($der, $pos, $sLen);
    return web_push_pad32(ltrim($r, "\x00")) . web_push_pad32(ltrim($s, "\x00"));
}

function web_push_der_length($length) {
    if ($length < 128) {
        return chr($length);
    }
    $bytes = ltrim(pack('N', $length), "\x00");
    return chr(0x80 | strlen($bytes)) . $bytes;
}

function web_push_private_key_to_pem($privateKeyRaw, $publicKeyRaw = null) {
    $privateKeyRaw = web_push_pad32(substr($privateKeyRaw, 0, 32));

    if ($publicKeyRaw !== null) {
        $publicKeyRaw = web_push_normalize_public_key_bytes($publicKeyRaw);
        $inner = "\x02\x01\x01"
            . "\x04\x20" . $privateKeyRaw
            . "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07"
            . "\xa1\x44\x03\x42\x00" . $publicKeyRaw;
        $der = "\x30" . web_push_der_length(strlen($inner)) . $inner;
    } else {
        $der = "\x30\x41\x02\x01\x00\x04\x20" . $privateKeyRaw
            . "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";
    }

    return "-----BEGIN EC PRIVATE KEY-----\n"
        . chunk_split(base64_encode($der), 64, "\n")
        . "-----END EC PRIVATE KEY-----\n";
}

function web_push_public_key_to_pem($publicKeyRaw) {
    $publicKeyRaw = web_push_normalize_public_key_bytes($publicKeyRaw);
    $der = "\x30\x59\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07\x03\x42\x00"
        . $publicKeyRaw;
    return "-----BEGIN PUBLIC KEY-----\n"
        . chunk_split(base64_encode($der), 64, "\n")
        . "-----END PUBLIC KEY-----\n";
}

function web_push_create_vapid_jwt($audience, $subject, $publicKeyB64, $privateKeyB64, $expiration) {
    $header = ['typ' => 'JWT', 'alg' => 'ES256'];
    $claims = ['aud' => $audience, 'exp' => $expiration, 'sub' => $subject];
    $segments = web_push_base64url_encode(json_encode($header, JSON_UNESCAPED_SLASHES))
        . '.' . web_push_base64url_encode(json_encode($claims, JSON_UNESCAPED_SLASHES));

    $privateRaw = web_push_base64url_decode($privateKeyB64);
    $publicRaw = web_push_base64url_decode($publicKeyB64);
    $pem = web_push_private_key_to_pem($privateRaw, $publicRaw);
    $key = openssl_pkey_get_private($pem);
    if (!$key) {
        throw new RuntimeException('Invalid VAPID private key');
    }

    $derSig = '';
    if (!openssl_sign($segments, $derSig, $key, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Failed to sign VAPID JWT');
    }

    return $segments . '.' . web_push_base64url_encode(web_push_der_to_raw_signature($derSig));
}

function web_push_encrypt_payload($payload, $userPublicKeyB64, $userAuthB64) {
    $userPublic = web_push_normalize_public_key_bytes(web_push_base64url_decode($userPublicKeyB64));
    $userAuth = web_push_base64url_decode($userAuthB64);

    $localKey = openssl_pkey_new([
        'curve_name'       => 'prime256v1',
        'private_key_type' => OPENSSL_KEYTYPE_EC,
    ]);
    if (!$localKey) {
        throw new RuntimeException('Failed to generate local ECDH key');
    }

    $localDetails = openssl_pkey_get_details($localKey);
    $localPublic = web_push_uncompressed_public_key($localDetails['ec']['x'], $localDetails['ec']['y']);

    $userPem = web_push_public_key_to_pem($userPublic);
    $userKey = openssl_pkey_get_public($userPem);
    if (!$userKey) {
        throw new RuntimeException('Invalid subscription public key');
    }

    if (!function_exists('openssl_pkey_derive')) {
        throw new RuntimeException('openssl_pkey_derive is required for Web Push encryption');
    }

    $sharedSecret = openssl_pkey_derive($userKey, $localKey);
    if ($sharedSecret === false) {
        throw new RuntimeException('ECDH key agreement failed');
    }
    $sharedSecret = web_push_pad32($sharedSecret);

    $salt = random_bytes(16);
    $keyInfo = "WebPush: info\x00" . $userPublic . $localPublic;
    $ikm = web_push_hkdf($userAuth, $sharedSecret, $keyInfo, 32);
    $cek = web_push_hkdf($salt, $ikm, "Content-Encoding: aes128gcm\x00", 16);
    $nonce = web_push_hkdf($salt, $ikm, "Content-Encoding: nonce\x00", 12);

    $padded = $payload . chr(2);
    $tag = '';
    $ciphertext = openssl_encrypt($padded, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($ciphertext === false) {
        throw new RuntimeException('Payload encryption failed');
    }

    return $salt . pack('N', 4096) . chr(strlen($localPublic)) . $localPublic . $ciphertext . $tag;
}

/**
 * @param array{endpoint:string,p256dh:string,auth:string,content_encoding?:string} $subscription
 * @param array{vapid_public_key:string,vapid_private_key:string,vapid_subject:string} $vapid
 * @return array{ok:bool,status:int,body:string,expired:bool,error?:string}
 */
function web_push_send_notification(array $subscription, $payload, array $vapid) {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('curl extension is required for Web Push');
    }

    $endpoint = $subscription['endpoint'] ?? '';
    $p256dh = $subscription['p256dh'] ?? '';
    $auth = $subscription['auth'] ?? '';
    if ($endpoint === '' || $p256dh === '' || $auth === '') {
        throw new InvalidArgumentException('Incomplete push subscription');
    }

    $audience = parse_url($endpoint, PHP_URL_SCHEME) . '://' . parse_url($endpoint, PHP_URL_HOST);
    $exp = time() + 43200;
    $publicKeyB64 = trim($vapid['vapid_public_key']);
    $jwt = web_push_create_vapid_jwt(
        $audience,
        $vapid['vapid_subject'],
        $publicKeyB64,
        $vapid['vapid_private_key'],
        $exp
    );

    $encrypted = web_push_encrypt_payload($payload, $p256dh, $auth);
    $encoding = $subscription['content_encoding'] ?? 'aes128gcm';
    if ($encoding === 'aesgcm') {
        $encoding = 'aes128gcm';
    }

    $headers = [
        'TTL: 86400',
        'Urgency: high',
        'Content-Type: application/octet-stream',
        'Content-Encoding: ' . $encoding,
        'Authorization: vapid t=' . $jwt . ', k=' . $publicKeyB64,
        'Content-Length: ' . strlen($encrypted),
    ];

    $versions = [CURL_HTTP_VERSION_2_0, CURL_HTTP_VERSION_1_1];
    $lastError = '';
    $lastStatus = 0;
    $lastBody = '';

    foreach ($versions as $version) {
        if ($version === CURL_HTTP_VERSION_2_0 && !defined('CURL_HTTP_VERSION_2_0')) {
            continue;
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $encrypted,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => false,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTP_VERSION   => $version,
        ]);

        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $lastError = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            continue;
        }

        $lastStatus = $status;
        $lastBody = (string)$body;

        if ($status >= 200 && $status < 300) {
            return [
                'ok'      => true,
                'status'  => $status,
                'body'    => $lastBody,
                'expired' => false,
            ];
        }

        if ($status > 0) {
            break;
        }
    }

    if ($lastStatus === 0 && $lastError !== '') {
        throw new RuntimeException('Push request failed: ' . $lastError);
    }

    return [
        'ok'      => false,
        'status'  => $lastStatus,
        'body'    => $lastBody,
        'expired' => in_array($lastStatus, [404, 410], true),
        'error'   => $lastBody !== '' ? $lastBody : $lastError,
    ];
}

/**
 * @return array{publicKey:string,privateKey:string}|null
 */
function web_push_generate_vapid_keys() {
    $key = openssl_pkey_new([
        'curve_name'       => 'prime256v1',
        'private_key_type' => OPENSSL_KEYTYPE_EC,
    ]);
    if (!$key) {
        return null;
    }

    $details = openssl_pkey_get_details($key);
    if (!$details || empty($details['ec'])) {
        return null;
    }

    $private = web_push_pad32($details['ec']['d']);
    $public = web_push_uncompressed_public_key($details['ec']['x'], $details['ec']['y']);

    return [
        'publicKey'  => web_push_base64url_encode($public),
        'privateKey' => web_push_base64url_encode($private),
    ];
}

function web_push_vapid_keys_match($publicKeyB64, $privateKeyB64) {
    try {
        $publicRaw = web_push_base64url_decode($publicKeyB64);
        $privateRaw = web_push_base64url_decode($privateKeyB64);

        $privPem = web_push_private_key_to_pem($privateRaw, $publicRaw);
        $pubPem = web_push_public_key_to_pem($publicRaw);

        $priv = openssl_pkey_get_private($privPem);
        $pub = openssl_pkey_get_public($pubPem);
        if (!$priv || !$pub) {
            return false;
        }

        $data = 'catchjj-vapid-key-check';
        $signature = '';
        if (!openssl_sign($data, $signature, $priv, OPENSSL_ALGO_SHA256)) {
            return false;
        }

        return openssl_verify($data, $signature, $pub, OPENSSL_ALGO_SHA256) === 1;
    } catch (Exception $e) {
        return false;
    }
}
