
const CACHE_NAME = "chemeng-ard-v2";

self.addEventListener("install", event => {
    self.skipWaiting();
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

    // فایل‌های صوتی و ویدئویی مستقیماً از سرور دریافت شوند
    if (
        request.headers.has("Range") ||
        request.destination === "audio" ||
        request.destination === "video" ||
        /\.(mp3|m4a|aac|ogg|wav|mp4|webm)$/i.test(url.pathname)
    ) {
        return;
    }

    const cachePromise = caches.open(CACHE_NAME);

    // مدیریت تصاویر: نمایش سریع از کش و به‌روزرسانی در پس‌زمینه
    if (request.destination === "image") {

        const cachedPromise = cachePromise.then(cache =>
            cache.match(request)
        );

        const networkPromise = fetch(request);

        const responsePromise = cachedPromise.then(cached =>
            cached || networkPromise
        );

        const updatePromise = networkPromise.then(response => {
            if (
                response.ok &&
                response.type === "basic" &&
                response.status === 200
            ) {
                return cachePromise.then(cache =>
                    cache.put(request, response.clone())
                );
            }
        });

        event.waitUntil(updatePromise.catch(() => {}));

        event.respondWith(
            responsePromise.catch(async () => {
                const cache = await cachePromise;
                return await cache.match(request) ||
                    new Response("", { status: 503 });
            })
        );

        return;
    }

    // سایر درخواست‌ها: ابتدا اینترنت، سپس کش
    const networkPromise = fetch(request);

    const updatePromise = networkPromise.then(response => {
        if (
            response.ok &&
            response.type === "basic" &&
            response.status === 200
        ) {
            return cachePromise.then(cache =>
                cache.put(request, response.clone())
            );
        }
    });

    event.waitUntil(updatePromise.catch(() => {}));

    event.respondWith(
        networkPromise.catch(async () => {

            const cache = await cachePromise;
            const cached = await cache.match(request);

            if (cached) {
                return cached;
            }

            if (request.mode === "navigate") {
                return new Response(
                    "در حال حاضر اتصال اینترنت برقرار نیست.",
                    {
                        status: 503,
                        headers: {
                            "Content-Type":
                                "text/plain; charset=utf-8"
                        }
                    }
                );
            }

            return new Response("", { status: 503 });
        })
    );

});


    // درخواست‌های غیر GET و خارج از دامنه را مدیریت نکن
    if (
        request.method !== "GET" ||
        url.origin !== self.location.origin
    ) {
        return;
    }

    // فایل‌های صوتی و ویدئویی مستقیماً از سرور دریافت شوند
    if (
        request.headers.has("Range") ||
        request.destination === "audio" ||
        request.destination === "video" ||
        /\.(mp3|m4a|aac|ogg|wav|mp4|webm)$/i.test(url.pathname)
    ) {
        return;
    }

