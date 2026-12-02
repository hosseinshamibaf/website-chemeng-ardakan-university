const CACHE_NAME = "chemeng-ard-v1";

self.addEventListener("install", event => {
    self.skipWaiting();
});

self.addEventListener("activate", event => {
    event.waitUntil(
        (async () => {
            const keys = await caches.keys();

            await Promise.all(
                keys
                    .filter(key => key.startsWith("chemeng-ard-") &&
                                   key !== CACHE_NAME)
                    .map(key => caches.delete(key))
            );

            await self.clients.claim();
        })()
    );
});

self.addEventListener("fetch", event => {

    const request = event.request;

    if (
        request.method !== "GET" ||
        new URL(request.url).origin !== self.location.origin
    ) {
        return;
    }

    event.respondWith(
        (async () => {
            const cache = await caches.open(CACHE_NAME);

            try {
                const response = await fetch(request);

                if (response.ok && response.type === "basic") {
                    await cache.put(request, response.clone());
                }

                return response;

            } catch (error) {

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
                                "Content-Type": "text/plain; charset=utf-8"
                            }
                        }
                    );
                }

                return new Response("", { status: 503 });
            }
        })()
    );
});