# FlyVio Production DDoS & Server Hardening Guide

Apply these server-level configurations on the production Linux server (`flyvio.net`) alongside the Laravel application hardening.

---

## 1. Nginx Layer-7 Rate Limiting & Connection Limits

Add the following zones inside the `http { ... }` block of `/etc/nginx/nginx.conf`:

```nginx
# Use real client IP when behind Cloudflare
set_real_ip_from 173.245.48.0/20;
set_real_ip_from 103.21.244.0/22;
set_real_ip_from 103.22.200.0/22;
set_real_ip_from 103.31.4.0/22;
set_real_ip_from 141.101.64.0/18;
set_real_ip_from 108.162.192.0/18;
set_real_ip_from 190.93.240.0/20;
set_real_ip_from 188.114.96.0/20;
set_real_ip_from 197.234.240.0/22;
set_real_ip_from 198.41.128.0/17;
set_real_ip_from 162.158.0.0/15;
set_real_ip_from 104.16.0.0/13;
set_real_ip_from 104.24.0.0/14;
set_real_ip_from 172.64.0.0/13;
set_real_ip_from 131.0.72.0/22;
real_ip_header CF-Connecting-IP;

# Rate limit zones
limit_req_zone  $binary_remote_addr zone=flyvio_general:10m  rate=10r/s;
limit_req_zone  $binary_remote_addr zone=flyvio_search:10m   rate=1r/s;
limit_req_zone  $binary_remote_addr zone=flyvio_auth:10m     rate=10r/m;
limit_conn_zone $binary_remote_addr zone=flyvio_conn:10m;
```

Add the following rules inside your FlyVio `server { ... }` block (`/etc/nginx/sites-available/flyvio.net`):

```nginx
# Limit concurrent connections & payload sizes
limit_conn flyvio_conn 25;
client_max_body_size 10M;
client_body_timeout 15s;
client_header_timeout 15s;
send_timeout 30s;
server_tokens off;

# Block direct public access to any legacy sensitive folders in /storage/
location ~* ^/storage/(passports|invoices|bank_transfers|tickets/attachments|bookings/tickets)/ {
    deny all;
    return 403;
}

# Block hidden files (.env, .git, etc.)
location ~ /\.(?!well-known).* {
    deny all;
    return 404;
}

# Strict rate limit on OTP & login endpoints
location ~* ^/(api/)?(login|register|forgot-password|reset-password|verify-otp|resend-otp|phone/|web/phone/|login/phone/|register/phone/) {
    limit_req zone=flyvio_auth burst=5 nodelay;
    limit_req_status 429;
    try_files $uri $uri/ /index.php?$query_string;
}

# Strict rate limit on expensive Travelopro supplier search / OCR endpoints
location ~* ^/(api/)?(flights/(results|search|revalidate|validate-fare)|hotels/(results|search|room-rates|check-rates|revalidate)|ocr/passport) {
    limit_req zone=flyvio_search burst=5 nodelay;
    limit_req_status 429;
    try_files $uri $uri/ /index.php?$query_string;
}

# General burst protection
location / {
    limit_req zone=flyvio_general burst=25 nodelay;
    limit_req_status 429;
    try_files $uri $uri/ /index.php?$query_string;
}
```

Test & reload Nginx:
```bash
sudo nginx -t && sudo systemctl reload nginx
```

---

## 2. Cloudflare Edge WAF & DDoS Protection (Recommended)

1. **Proxy DNS (Orange Cloud)** for `flyvio.net` and `www.flyvio.net` so your origin VPS IP is hidden.
2. **Firewall Origin VPS**: Allow ports `80`/`443` ONLY from Cloudflare IP ranges (via `ufw` or cloud security group) so attackers cannot bypass Cloudflare by hitting the VPS IP directly.
3. **Cloudflare WAF Rate-Limiting Rule**:
   - Rule 1 (OTP Protection): Path contains `otp` OR `forgot-password` -> max 5 requests per 1 minute per IP -> **Block / Managed Challenge**.
   - Rule 2 (Search Protection): Path contains `/flights/results`, `/hotels/results`, `/api/flights/search`, `/api/hotels/search` -> max 20 requests per 1 minute per IP -> **Managed Challenge**.
4. **Bot Fight Mode**: Enable Cloudflare Bot Fight Mode & Browser Integrity Check.

---

## 3. Production `.env` & Storage Migration Checklist

Ensure these values are set in production `/var/www/My-Trip/.env`:
```env
APP_ENV=production
APP_DEBUG=false
PAYMENT_SIMULATION=false
CORS_ALLOWED_ORIGINS=https://flyvio.net,https://www.flyvio.net
SANCTUM_EXPIRATION=43200
L5_SWAGGER_PUBLIC=false
TRUSTED_PROXIES=*
```

Migrate existing historical sensitive files from `storage/app/public/` to private `storage/app/` (the app's `PrivateFileController` and `InvoiceService::resolveAbsolutePath()` support both seamlessly):
```bash
cd /var/www/My-Trip
for dir in passports invoices bank_transfers tickets/attachments bookings/tickets; do
    if [ -d "storage/app/public/$dir" ]; then
        mkdir -p "storage/app/$dir"
        mv storage/app/public/$dir/* "storage/app/$dir/" 2>/dev/null || true
    fi
done
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan queue:restart
```
