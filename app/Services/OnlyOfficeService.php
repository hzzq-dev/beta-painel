<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class OnlyOfficeService
{
    public function serverUrl(): string
    {
        return rtrim((string) config('onlyoffice.url', ''), '/');
    }

    public function jwtSecret(): string
    {
        return (string) config('onlyoffice.jwt_secret', '');
    }

    public function jwtHeader(): string
    {
        return (string) config('onlyoffice.jwt_header', 'Authorization');
    }

    public function isConfigured(): bool
    {
        return $this->serverUrl() !== '';
    }

    public function hasJwtSecret(): bool
    {
        return $this->jwtSecret() !== '';
    }

    public function encodeJwt(array $payload): string
    {
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = $this->base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $sig = $this->base64UrlEncode(hash_hmac('sha256', $header . '.' . $body, $this->jwtSecret(), true));

        return $header . '.' . $body . '.' . $sig;
    }

    public function decodeJwt(string $token): ?array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $body, $sig] = $parts;
        $expected = $this->base64UrlEncode(hash_hmac('sha256', $header . '.' . $body, $this->jwtSecret(), true));

        if (! hash_equals($expected, $sig)) {
            return null;
        }

        $decoded = json_decode($this->base64UrlDecode($body), true);
        if (! is_array($decoded)) {
            return null;
        }

        if (isset($decoded['exp']) && is_numeric($decoded['exp']) && (time() - 120) > (int) $decoded['exp']) {
            return null;
        }

        return $decoded;
    }

    public function extractHeaderToken(Request $request): ?string
    {
        $raw = $request->header($this->jwtHeader())
            ?? $request->server('HTTP_AUTHORIZATION')
            ?? $request->server('REDIRECT_HTTP_AUTHORIZATION');

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $raw = trim($raw);
        if (stripos($raw, 'Bearer ') === 0) {
            return trim(substr($raw, 7));
        }

        return $raw;
    }

    public function verifyCallbackJwt(Request $request, array $body): ?array
    {
        if (! $this->hasJwtSecret()) {
            return $body;
        }

        $token = null;
        if (isset($body['token']) && is_string($body['token']) && trim($body['token']) !== '') {
            $token = trim($body['token']);
        } else {
            $token = $this->extractHeaderToken($request);
        }

        if (! $token) {
            return null;
        }

        $decoded = $this->decodeJwt($token);
        if (! is_array($decoded)) {
            return null;
        }

        if (isset($decoded['payload']) && is_array($decoded['payload'])) {
            return $decoded['payload'];
        }

        return $decoded;
    }

    public function buildDocumentKey(string $scope, int $id, string $absPath): string
    {
        $mtime = @filemtime($absPath) ?: time();
        $size = @filesize($absPath) ?: 0;
        $hash = substr(sha1($scope . '|' . $id . '|' . $mtime . '|' . $size), 0, 20);

        return "{$scope}_{$id}_{$mtime}_{$hash}";
    }

    public function buildEditorConfig(
        string $documentKey,
        string $title,
        string $downloadUrl,
        string $callbackUrl,
        User $user
    ): array {
        $config = [
            'documentType' => 'slide',
            'type' => 'desktop',
            'width' => '100%',
            'height' => '100%',
            'document' => [
                'fileType' => 'pptx',
                'key' => $documentKey,
                'title' => $title,
                'url' => $downloadUrl,
                'permissions' => [
                    'comment' => true,
                    'copy' => true,
                    'download' => true,
                    'edit' => true,
                    'print' => true,
                    'review' => false,
                ],
            ],
            'editorConfig' => [
                'callbackUrl' => $callbackUrl,
                'lang' => 'pt',
                'mode' => 'edit',
                'user' => [
                    'id' => (string) $user->id,
                    'name' => (string) ($user->name ?: $user->email ?: ('Usuario ' . $user->id)),
                ],
                'customization' => [
                    'autosave' => true,
                    'forcesave' => true,
                    'compactHeader' => false,
                    'feedback' => false,
                    'help' => false,
                ],
            ],
        ];

        if ($this->hasJwtSecret()) {
            $config['token'] = $this->encodeJwt($config);
        }

        return $config;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
