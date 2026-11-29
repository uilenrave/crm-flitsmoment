<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Live — {{ $booking->customer_name }}</title>
    <style>
        html, body { margin: 0; height: 100%; background: #000; overflow: hidden; font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; color: #fff; }
        .slide { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 1s ease; }
        .slide.on { opacity: 1; }
        .slide img, .slide video { max-width: 96vw; max-height: 96vh; border-radius: 10px; background: #fff; box-shadow: 0 20px 80px rgba(0, 0, 0, .7); }
        #empty { position: fixed; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; }
        #empty h1 { font-size: 3rem; margin: 0; }
        #empty p { color: #94a3b8; font-size: 1.3rem; margin: 0; }
        #name { position: fixed; left: 1.5rem; bottom: 1.2rem; font-size: 1.1rem; color: rgba(255, 255, 255, .7); }
    </style>
</head>
<body>
<div id="empty"><h1>{{ $booking->customer_name }}</h1><p>De eerste foto's verschijnen hier vanzelf.</p></div>
<div class="slide" id="a"></div>
<div class="slide" id="b"></div>
<div id="name">{{ $booking->customer_name }}</div>
<script>
    // Haalt elke 10 seconden de lijst op en laat de beelden om de 6 seconden doorlopen.
    // Een nieuwe opname komt als eerstvolgende in beeld.
    const dataUrl = @json(route('gallery.live-data', $token));
    let items = [], known = new Set(), queue = [], index = 0, front = 'a';

    async function refresh() {
        try {
            const data = await (await fetch(dataUrl, { cache: 'no-store' })).json();
            for (const item of data.items) {
                if (!known.has(item.id)) { known.add(item.id); if (items.length) queue.push(item); }
            }
            items = data.items;
        } catch (e) { /* geen verbinding: blijven tonen wat er is */ }
    }

    function show(item) {
        const next = front === 'a' ? 'b' : 'a';
        const el = document.getElementById(next);
        const media = document.createElement(item.kind === 'video' ? 'video' : 'img');
        if (item.kind === 'video') Object.assign(media, { autoplay: true, loop: true, muted: true, playsInline: true });
        media.src = item.url;
        el.replaceChildren(media);
        el.classList.add('on');
        document.getElementById(front).classList.remove('on');
        front = next;
        document.getElementById('empty').style.display = 'none';
    }

    function tick() {
        if (!items.length) return;
        const item = queue.shift() || items[index++ % items.length];
        show(item);
    }

    refresh().then(tick);
    setInterval(refresh, 10000);
    setInterval(tick, 6000);
</script>
</body>
</html>
