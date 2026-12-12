self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET' || event.request.mode !== 'navigate') return;
    event.respondWith(fetch(event.request).catch(() => new Response(
        '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>اتصال به اُرسان</title><main style="font:16px/2 Tahoma,sans-serif;max-width:32em;margin:12vh auto;padding:1em"><h1>اتصال به اُرسان برقرار نیست</h1><p>اتصال شبکه و دسترسی به سرور را بررسی کنید.</p><a href="">تلاش دوباره</a></main></html>',
        {status: 503, headers: {'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store'}}
    )));
});
