
const CACHE_NAME = "chemeng-ard-v4";

self.addEventListener("install", event => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener("activate", event => {
    event.waitUntil(
        (async () => {
            const keys = await caches.keys();

            await Promise.all(
                keys
                    .filter(key =>
                        key.startsWith("chemeng-ard-") &&
                        key !== CACHE_NAME
                    )
                    .map(key => caches.delete(key))
            );

            await self.clients.claim();
        })()
    );
});

self.addEventListener("fetch", event => {
    const request = event.request;
    const url = new URL(request.url);

    // فقط درخواست‌های GET و هم‌دامنه
    if (
        request.method !== "GET" ||
        url.origin !== self.location.origin
    ) {
        return;
    }

    // فایل‌های PDF هرگز ذخیره نمی‌شوند
    if (/\.pdf$/i.test(url.pathname)) {
        return;
    }

    // فایل‌های صوتی و ویدئویی از کش خارج هستند
    if (
        request.headers.has("Range") ||
        request.destination === "audio" ||
        request.destination === "video" ||
        /\.(mp3|m4a|aac|ogg|wav|mp4|webm)$/i.test(url.pathname)
    ) {
        return;
    }

    // صفحات HTML: ابتدا اینترنت، سپس کش
    if (request.mode === "navigate") {
        event.respondWith(
            (async () => {
                const cache = await caches.open(CACHE_NAME);

                try {
                    const response = await fetch(request);

                    if (response.ok && response.status === 200) {
                        await cache.put(request, response.clone())
                            .catch(() => {});
                    }

                    return response;

                } catch (error) {
                    const cached = await cache.match(request);

                    if (cached) {
                        return cached;
                    }

                    return new Response(
                        `<!DOCTYPE html>
                        <html lang="fa" dir="rtl">
                        <head>
                            <meta charset="UTF-8">
                            <meta name="viewport"
                                  content="width=device-width, initial-scale=1">
                            <title>عدم اتصال به اینترنت</title>
                        </head>
                        <body style="font-family: sans-serif; text-align:center;
                                     padding:40px; direction:rtl;">
                            <h2>اتصال به اینترنت برقرار نیست</h2>
                            <p>این صفحه قبلاً ذخیره نشده است.</p>
                            <p>لطفاً پس از اتصال به اینترنت دوباره تلاش کنید.</p>
                        </body>
                        </html>`,
                        {
                            status: 503,
                            headers: {
                                "Content-Type": "text/html; charset=utf-8"
                            }
                        }
                    );
                }
            })()
        );

        return;
    }
    // JavaScript files: Network First
    if (/\.(js|mjs)$/i.test(url.pathname)) {

        event.respondWith(
            (async () => {

                const cache = await caches.open(CACHE_NAME);

                try {

                    const response = await fetch(request, {
                        cache: "no-store"
                    });

                    if (response.ok && response.status === 200) {
                        await cache.put(request, response.clone())
                            .catch(() => {});
                    }

                    return response;

                } catch (error) {

                    const cached = await cache.match(request);

                    if (cached) return cached;

                    return new Response(
                        "فایل موردنظر در دسترس نیست.",
                        { status: 503 }
                    );

                }

            })()
        );

        return;
    }
    // منابع ثابت سایت: CSS، JS، تصاویر و فونت‌ها
    const isStaticAsset =
        ["image", "style", "script", "font"].includes(request.destination) ||
        /\.(css|js|mjs|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|otf|eot)$/i
            .test(url.pathname);

    if (isStaticAsset) {
        const cachePromise = caches.open(CACHE_NAME);

        const networkPromise = fetch(request).then(async response => {
            if (
                response.ok &&
                response.type === "basic" &&
                response.status === 200
            ) {
                const cache = await cachePromise;

                await cache.put(request, response.clone())
                    .catch(() => {});
            }

            return response;
        });

        event.respondWith(
            (async () => {
                const cache = await cachePromise;
                const cached = await cache.match(request);

                if (cached) {
                    // نمایش سریع نسخه ذخیره‌شده و به‌روزرسانی در پس‌زمینه
                    event.waitUntil(networkPromise.catch(() => {}));
                    return cached;
                }

                try {
                    return await networkPromise;
                } catch (error) {
                    return new Response("", { status: 503 });
                }
            })()
        );

        return;
    }

    // سایر درخواست‌ها مستقیماً از اینترنت دریافت می‌شوند
});
