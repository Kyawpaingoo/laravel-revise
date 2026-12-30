# Deploying to Laravel Cloud

## 1. Resources

Add these to the environment. Cloud then sets the connection variables itself.

| Resource               | Why                                                        |
| ---------------------- | ---------------------------------------------------------- |
| PostgreSQL             | The app's data                                             |
| Valkey (Redis)         | Cache, sessions and queue                                  |
| Worker on `queue:work` | Sends every email. Without it, no email goes out           |
| Object storage bucket  | Product images, see step 5                                 |
| Scheduler (turn on)    | Runs `orders:expire-unpaid`, which gives unpaid stock back |

Worker command:

```
php artisan queue:work redis --tries=3 --timeout=60
```

Keep the timeout below 90 seconds (`REDIS_QUEUE_RETRY_AFTER`), or a slow job can run twice.

## 2. Commands

Build:

```
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan optimize
```

Deploy:

```
php artisan migrate --force
```

Do not run `cache:clear` or `optimize:clear` on deploy. They empty the cache, and can also remove sessions and queued emails if these share its Redis database.

## 3. Environment variables

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain

CACHE_STORE=redis
SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=redis

PRODUCT_IMAGES_DISK=images

MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=

TWOC2P_MERCHANT_ID=
TWOC2P_SECRET_KEY=
TWOC2P_BASE_URL=https://sandbox-pgw.2c2p.com/payment/4.3
```

- Do not copy `.env.example`: its local values, such as `LOG_CHANNEL=stack`, are wrong for production.
- Leave `LOG_CHANNEL` as Cloud sets it. The app log and the orders log both go to Cloud's log stream.
- Shop settings (`SHIPPING_CENTS`, `LOW_STOCK_THRESHOLD` and so on) are described in `config/shop.php`.

## 4. Other services

- **Google**: add `https://your-domain/auth/google/callback` as an authorized redirect URI.
- **2C2P**: its servers must be able to reach the site, so the domain cannot be behind a password. The app sends the return and webhook addresses with each payment, based on `APP_URL`.

## 5. Product images

Files saved on the server are deleted on every deploy, so product images go in a Laravel Cloud Object Storage bucket (Cloudflare R2):

1. Create a bucket with **public** visibility. The visibility covers the whole bucket, so keep private files out of it.
2. Attach it to the environment and give the disk a name, for example `images`. Cloud sets up the disk and its keys.
3. Set `PRODUCT_IMAGES_DISK=images`, using that disk name. Without it, images still go to the server's own disk.
4. Redeploy, so the changes take effect.
5. Upload an image, then redeploy and check that it is still there.

Images uploaded before this step are not in the bucket. Delete and upload them again.

Do not set a visibility on single files in the code: R2 supports it only for the whole bucket.

## 6. First deploy

1. Create the first admin from the environment's console: `php artisan admin:create`.
2. Optional: add 20 demo products with SKUs and photos from the console: `php artisan db:seed --class=DemoProductSeeder --force`. Set `PRODUCT_IMAGES_DISK` first, so the photos go to the bucket. Running it again skips products that exist.
3. Open `/up`. It must answer with status 200.
4. Register a customer. The verification email must arrive, which shows that the worker and mailer work.
5. Place an order in the 2C2P sandbox and pay. It must turn to "Paid".
6. Place another order without paying. It must expire after 30 minutes, which shows that the scheduler works.

## Logs

Every log entry has a `request_id`. Emails queued during a request log the same ID, so search for it to follow one checkout from start to end.
