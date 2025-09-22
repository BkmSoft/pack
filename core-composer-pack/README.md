# Laravel Auth Client

Offline **JWT doğrulama**, **Redis tabanlı TokenStore** (whitelist/revoke) ve **kurumsal seviye hashing/crypto** özelliklerini tüm mikroservislerde ortak kullanmak için tasarlanmış Laravel paketi. Ayrıca **izin kontrolü** için paket içi **authorization gateway + middleware** (LRU → Redis → PDP\[opsiyonel]) sağlar.

> **Amaç:** Auth servisini her istekte meşgul etmeden access/refresh token’ları **hızlı** ve **güvenli** doğrulamak, parola/PII verilerini korumak ve mikroservislerde **permission check**’i standart hale getirmek.

---

## İçindekiler

* [Özellikler](#özellikler)
* [Dizin Yapısı](#dizin-yapısı)
* [Kurulum](#kurulum)
* [Konfigürasyon](#konfigürasyon)
* [Kullanım](#kullanım)

    * [Route Middleware](#route-middleware)
    * [Controller Yardımcıları](#controller-yardımcıları)
    * [Logout / Revoke](#logout--revoke)
    * [Permission Check (AuthorizePermission)](#permission-check-authorizepermission)
* [Hash & Crypto](#hash--crypto)

    * [Parola Hash/Verify](#parola-hashverify)
    * [Deterministic HMAC Hash](#deterministic-hmac-hash)
    * [Simetrik Şifreleme](#simetrik-şifreleme)
* [Mimari ve DDD Uyum](#mimari-ve-ddd-uyum)
* [Güvenlik ve En İyi Uygulamalar](#güvenlik-ve-en-iyi-uygulamalar)
* [Performans](#performans)
* [Sürümleme ve Yol Haritası](#sürümleme-ve-yol-haritası)
* [Troubleshooting](#troubleshooting)
* [Hızlı Başlangıç (Özet)](#hızlı-başlangıç-özet)

---

## Özellikler

* ✅ **JWT doğrulama** (HS256) – `iss`, `aud`, `exp`, `nbf`, `typ`, `jti`, `sub`
* ✅ **Redis TokenStore** – access/refresh **whitelist** ve **revoke**
* ✅ **Access/Refresh tip ayrımı** – `authclient.jwt` (access) ve `authclient.jwt:refresh`
* ✅ **Permission check** – `authorize.permission:<name>[,guard]` middleware + programatik `AuthorizationGateway`
* ✅ **LRU → Redis → PDP (opsiyonel HTTP)** zinciri ile **hızlı** ve **tutarlı** izin kararı
* ✅ **Argon2id password hashing** – `needsRehash()` desteği
* ✅ **Deterministic HMAC** – e‑posta/telefon gibi alanları arama/indexleme için
* ✅ **Sodium XChaCha20-Poly1305** – PII için AEAD şifreleme
* ✅ **DDD dostu** – interface/sözleşme tabanlı, genişletilebilir

> Not: PDP (Authorization Service) endpoint’i **opsiyonel**dir. Tanımlı değilse paket sadece **Redis**’teki efektif izin listesini kullanır.

---

## Dizin Yapısı

```
packages/
└── laravel-auth-client/
    ├─ composer.json
    ├─ README.md
    ├─ config/
    │  ├─ authclient.php          # JWT + TokenStore + Authorization ayarları
    │  └─ security.php            # Hash/HMAC/Crypto ayarları
    ├─ src/
    │  ├─ Providers/
    │  │  └─ AuthClientServiceProvider.php
    │  ├─ Http/
    │  │  └─ Middleware/
    │  │     ├─ AuthenticateJwt.php          # JWT doğrulama middleware
    │  │     └─ AuthorizePermission.php      # Permission check middleware
    │  ├─ Support/
    │  │  ├─ helpers.php          # authclient_sub/jti/payload vb.
    │  │  └─ Exceptions.php       # TokenMissing/Invalid/Revoked/Type vb.
    │  ├─ Domain/
    │  │  └─ Contracts/
    │  │     ├─ JwtVerifierInterface.php
    │  │     ├─ TokenStoreInterface.php
    │  │     ├─ PasswordHasherInterface.php
    │  │     ├─ DataHasherInterface.php
    │  │     ├─ CryptoInterface.php
    │  │     └─ AuthorizationGatewayInterface.php
    │  ├─ Infrastructure/
    │  │  ├─ Jwt/
    │  │  │  └─ FirebaseJwtVerifier.php
    │  │  ├─ TokenStore/
    │  │  │  └─ RedisTokenStore.php
    │  │  ├─ Security/
    │  │  │  ├─ Argon2idPasswordHasher.php
    │  │  │  ├─ HmacDataHasher.php
    │  │  │  └─ SodiumCrypto.php
    │  │  └─ Authorization/
    │  │     ├─ RedisAuthorizationCache.php
    │  │     └─ HttpAuthorizationGateway.php
    │  └─ Facades/                 # (opsiyonel) AuthClient, Hashing vb.
    └─ tests/                      # Paket testleri (opsiyonel)
```

---

## Kurulum

### 1) Monorepo (Path Repository)

Root `composer.json`:

```json
{
  "repositories": [
    { "type": "path", "url": "packages/laravel-auth-client" }
  ],
  "require": {
    "voltrun/laravel-auth-client": "^1.0"
  }
}
```

Komutlar:

```bash
composer require voltrun/laravel-auth-client:^1.0 -W
php artisan vendor:publish --provider="VoltRun\\AuthClient\\Providers\\AuthClientServiceProvider" --tag=config
php artisan config:clear
```

### 2) Ayrı Repo (VCS)

Root `composer.json`:

```json
{
  "repositories": [
    { "type": "vcs", "url": "git@bitbucket.org:voltrun/laravel-auth-client.git" }
  ],
  "require": {
    "voltrun/laravel-auth-client": "^1.0"
  }
}
```

---

## Konfigürasyon

`.env` örneği:

```dotenv
# === JWT ===
JWT_SECRET=super-long-secret
JWT_ISS=http://auth-service.local
JWT_AUD=http://your-api.local
JWT_ALG=HS256
JWT_LEEWAY=30

# TokenStore (Redis)
AUTHCLIENT_TOKEN_PREFIX=authclient:token:
AUTHCLIENT_ACCESS_TTL=1800
AUTHCLIENT_REFRESH_TTL=86400

# Authorization (izin cache / opsiyonel PDP)
AUTHCLIENT_AUTHZ_BASE_URL=           # boş bırakılırsa PDP çağrısı yapılmaz
AUTHCLIENT_AUTHZ_REDIS_TTL=1800
AUTHCLIENT_AUTHZ_LRU_TTL=60
AUTHCLIENT_AUTHZ_PREFIX=authz:
AUTHCLIENT_AUTHZ_SVC_JWT_ENABLED=false
SERVICE_JWT_ISS=merchant-service
SERVICE_JWT_SECRET=change_me_supersecret

# Security
AUTHCLIENT_PWD_MEMORY=131072
AUTHCLIENT_PWD_TIME=4
AUTHCLIENT_PWD_THREADS=2

AUTHCLIENT_HMAC_ALGO=sha256
AUTHCLIENT_HMAC_SECRET=base64:xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx

AUTHCLIENT_CRYPTO_KEY=base64:yyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyyy
```

`config/authclient.php` (özet):

```php
return [
    'default_guard' => env('AUTHCLIENT_DEFAULT_GUARD','api'),

    'jwt' => [
        'alg'      => env('AUTHCLIENT_JWT_ALG','HS256'),
        'secret'   => env('AUTHCLIENT_JWT_SECRET', env('JWT_SECRET','')),
        'issuer'   => env('AUTHCLIENT_JWT_ISSUER', env('JWT_ISS')),
        'audience' => env('AUTHCLIENT_JWT_AUDIENCE', env('JWT_AUD')),
        'leeway'   => env('AUTHCLIENT_JWT_LEEWAY', env('JWT_LEEWAY',30)),
        // Opsiyonel: access token'a perm_ver sinyali eklemek için
        'include_perm_signals' => env('JWT_INCLUDE_PERM_SIGNALS', false),
    ],

    'request_attributes' => [
        'jwt_payload' => 'authclient.jwt_payload',
        'jwt_jti'     => 'authclient.jwt_jti',
        'jwt_sub'     => 'authclient.jwt_sub',
    ],

    'token_store' => [
        'prefix'      => env('AUTHCLIENT_TOKEN_PREFIX','authclient:token:'),
        'access_ttl'  => (int) env('AUTHCLIENT_ACCESS_TTL', 1800),
        'refresh_ttl' => (int) env('AUTHCLIENT_REFRESH_TTL', 86400),
    ],

    'authorization' => [
        'base_url'     => env('AUTHCLIENT_AUTHZ_BASE_URL'),
        'redis_ttl'    => (int) env('AUTHCLIENT_AUTHZ_REDIS_TTL', 1800),
        'lru_ttl'      => (int) env('AUTHCLIENT_AUTHZ_LRU_TTL', 60),
        'redis_prefix' => env('AUTHCLIENT_AUTHZ_PREFIX', 'authz:'),
        'service_jwt'  => [
            'enabled' => env('AUTHCLIENT_AUTHZ_SVC_JWT_ENABLED', false),
            'iss'     => env('SERVICE_JWT_ISS'),
            'aud'     => 'authz',
            'secret'  => env('SERVICE_JWT_SECRET'),
        ],
    ],
];
```

`config/security.php` (özet):

```php
return [
    'password' => [
        'algo'    => PASSWORD_ARGON2ID,
        'options' => [
            'memory_cost' => env('AUTHCLIENT_PWD_MEMORY', 1<<17),
            'time_cost'   => env('AUTHCLIENT_PWD_TIME', 4),
            'threads'     => env('AUTHCLIENT_PWD_THREADS', 2),
        ],
    ],
    'hmac' => [
        'algo'   => env('AUTHCLIENT_HMAC_ALGO', 'sha256'),
        'secret' => env('AUTHCLIENT_HMAC_SECRET',''),
        'encode' => 'base64',
    ],
    'crypto' => [
        'key'    => env('AUTHCLIENT_CRYPTO_KEY',''),
        'encode' => 'base64',
    ],
];
```

---

## Kullanım

### Route Middleware

```php
use Illuminate\Support\Facades\Route;

// Access token doğrulaması
Route::middleware(['authclient.jwt:access,api'])->group(function () {
    Route::get('/me', function (\Illuminate\Http\Request $req) {
        return response()->json([
            'sub'     => authclient_sub($req),
            'payload' => authclient_payload($req),
        ]);
    });
});
```

> `authclient.jwt:<expectedType>,<guard>` – `expectedType`: `access|refresh` (varsayılan `access`), `guard`: opsiyonel (varsayılan `api`).

### Controller Yardımcıları

```php
public function show(\Illuminate\Http\Request $request)
{
    $userId = authclient_sub($request);     // JWT 'sub'
    $jti    = authclient_jti($request);     // JWT 'jti'
    $claims = authclient_payload($request); // Tüm claim’ler
}
```

### Logout / Revoke

Auth servisinde `TokenStoreInterface::revoke($jtiOrToken)` ile token’ı iptal edebilirsiniz. Mikroservisler `authclient.jwt` doğrulaması sırasında revoke’u **otomatik** fark eder (Redis).

### Permission Check (AuthorizePermission)

**Senaryolar:** rol → izin, kullanıcıya **pozitif** direkt izin, kullanıcıya **negatif** (deny) izin; efektif izin: `(role ∪ direct) − negative`. Paket, etkin izin listesini **LRU → Redis → PDP\[opsiyonel]** ile okur.

**Route örneği:**

```php
use Illuminate\Support\Facades\Route;

Route::post('/refunds', [RefundController::class, 'store'])
  ->middleware([
      'authclient.jwt:access,api',
      'authorize.permission:refunds.create,api',
  ]);
```

**Programatik kullanım:**

```php
use VoltRun\AuthClient\Domain\Contracts\AuthorizationGatewayInterface;

public function store(\Illuminate\Http\Request $r, AuthorizationGatewayInterface $authz) {
    $userId  = (string) $r->user()->getAuthIdentifier();
    $tenant  = $r->user()->tenant_id ?? ($r->attributes->get('authclient.jwt_payload')['tenant_id'] ?? null);

    if (!$authz->can("user:$userId", 'refunds.create', 'api', $tenant)) {
        return response()->json(['message' => 'Forbidden'], 403);
    }

    // ... iş mantığı ...
}
```

> PDP base URL verilmemişse gateway sadece **Redis**’e bakar. Versiyon/sinyal (`perm_ver`) yoksa dahi çalışır.

---

## Hash & Crypto

### Parola Hash/Verify (Argon2id)

```php
use VoltRun\AuthClient\Domain\Contracts\PasswordHasherInterface;

public function store(PasswordHasherInterface $hasher)
{
    $hash = $hasher->hash('Plain#Pass1');
    $ok   = $hasher->verify('Plain#Pass1', $hash);

    if ($hasher->needsRehash($hash)) {
        $hash = $hasher->hash('Plain#Pass1');
    }
}
```

### Deterministic HMAC Hash

```php
use VoltRun\AuthClient\Domain\Contracts\DataHasherInterface;

public function index(DataHasherInterface $hmac)
{
    $emailIndex = $hmac->sign('User@Example.Com  '); // normalize etmen önerilir
}
```

### Simetrik Şifreleme (Sodium)

```php
use VoltRun\AuthClient\Domain\Contracts\CryptoInterface;

public function encryptCard(CryptoInterface $crypto)
{
    $cipher = $crypto->encrypt('PAN-4111 1111 1111 1111');
    $plain  = $crypto->decrypt($cipher);
}
```

---

## Mimari ve DDD Uyum

* **Domain/Contracts**: bağımlılıkları sabitler; test edilebilir.
* **Infrastructure/**: Firebase JWT, Redis, Sodium, Argon2id uygulamaları.
* **Http/Middleware**: cross‑cutting concerns.
* **Authorization/**: izin listesi cache + gateway (opsiyonel PDP entegrasyonu).

---

## Güvenlik ve En İyi Uygulamalar

* `JWT_SECRET`, `SERVICE_JWT_SECRET`, HMAC/CRYPTO anahtarlarını secret manager’dan yönetin.
* `JWT_LEEWAY`’i mantıklı tutun (default 30s).
* Kritik işlemlerde **fail‑closed** davranın (PDP/Redis unavailable → 403).
* Multi‑tenant senaryoda `tenant_id` claim/header’ını tutarlı gönderin.

---

## Performans

* JWT doğrulama: O(1) (tek imza kontrolü)
* TokenStore: O(1) (Redis GET)
* Permission check: çoğu durumda **isteksiz** (LRU/Redis), nadiren PDP çağrısı

---

## Sürümleme ve Yol Haritası

* **1.x**: HS256 + Redis TokenStore + Argon2id/HMAC/Sodium + Permission middleware
* Planlanan:

    * RS256/JWKS doğrulama
    * Policy/scopes util’leri
    * Telemetry/metrics hook’ları

---

## Troubleshooting

* **Target class does not exist** → `composer dump-autoload -o` + `php artisan config:clear`
* **Auth guard \[api] is not defined** → `config/auth.php` içinde `guards.api` tanımlı mı? Yoksa `AUTHCLIENT_DEFAULT_GUARD` ayarla.
* **Missing Bearer token** → Authorization header: `Bearer <JWT>`
* **Invalid token / revoked** → Token imzası/claim’leri, Redis whitelist ve TTL’leri kontrol edin.
* **ext-sodium missing** → PHP libsodium kurulu mu?

---

## Hızlı Başlangıç (Özet)

1. Paketi ekle, config’leri publish et.
2. `.env` anahtarlarını doldur.
3. `routes/api.php`’de `authclient.jwt` ve gerekiyorsa `authorize.permission` ekle.
4. Controller’da `authclient_sub/jti/payload` yardımcılarını kullan.
5. (Opsiyonel) PDP base URL ayarla; gateway otomatik kullanır.
