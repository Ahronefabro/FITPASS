{{-- The front page: no sidebar, no menus, just the camera and the member
     card, so it can stay open on the gate tablet. Open without signing in;
     each scan is posted to scan.record. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scanner · FitPass</title>
    @include('partials.app-icons')
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&display=block">
    <link rel="stylesheet" href="{{ asset('css/fitpass.css') }}?v={{ filemtime(public_path('css/fitpass.css')) }}">
</head>
<body class="scanner-page">
<header class="topbar scanner-bar">
    <a class="brand" href="{{ $backUrl }}">
        <img src="{{ asset('images/logo.png') }}" alt="" onerror="this.remove()">
        <span><b>FIT<em>PASS</em></b><small>GYM</small></span>
    </a>
    <span class="today">{{ now()->format('l, F j') }}</span>
    @auth
        <span class="user">
            <span class="avatar"><span class="material-symbols-outlined">person</span></span>
            <span><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->role }}</small></span>
        </span>
        <a class="btn" href="{{ $backUrl }}">
            <span class="material-symbols-outlined">{{ $backIcon }}</span>{{ $backLabel }}
        </a>
    @else
        {{-- Just a profile icon for visitors: staff and the owner know it is the way in. --}}
        <a class="profile-btn" href="{{ route('login') }}" title="Staff / Owner login" aria-label="Staff / Owner login">
            <span class="material-symbols-outlined">person</span>
        </a>
    @endauth
</header>

<main class="content">
    <h1>QR Check-in Scanner</h1>

    <div class="grid g-2">
        <section class="panel">
            <div class="panel-head">
                <h2>Camera</h2>
                <span id="scan-status" class="badge green">Ready to scan</span>
            </div>

            <div class="scanner">
                <div id="reader"></div>
                <div id="frame" class="frame">
                    <b>SCAN MEMBER QR CODE</b>
                    <small>Place the QR code inside the frame</small>
                </div>
                <div id="scanned" class="scanned" hidden>
                    <span id="scanned-icon" class="material-symbols-outlined">qr_code_scanner</span>
                    <b id="scanned-title">QR CODE SCANNED</b>
                    <small id="scanned-code"></small>
                </div>
            </div>

            <form id="code-form" class="toolbar" style="margin: 16px 0 0">
                <input id="code" class="code-input" placeholder="...or type the member code" autocomplete="off">
                <button class="btn primary">Record</button>
            </form>
        </section>

        <section class="panel">
            <h2>Member Details</h2>

            <div class="who member-head">
                <span id="member-avatar" class="avatar"><span class="material-symbols-outlined">person</span></span>
                <div>
                    <b id="member-name">&mdash;</b>
                    <small id="member-meta">Scan a member QR code to see their details.</small>
                </div>
            </div>

            <div class="info-grid">
                <div><small>TIME</small><b id="member-time">&mdash;</b></div>
                <div><small>METHOD</small><b id="member-method" class="green">QR CODE</b></div>
                <div><small>MEMBERSHIP</small><b id="member-membership" class="green">&mdash;</b></div>
                <div><small>VISITS THIS MONTH</small><b id="member-visits">&mdash;</b></div>
            </div>

            <div id="member-result" class="scan-result" hidden></div>
            <p class="grey" style="margin: 12px 0 0; font-size: 12px">First scan checks a member in, the next scan checks them out.</p>
        </section>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
    const record = @json(route('scan.record'));
    const token = @json(csrf_token());

    const el = id => document.getElementById(id);
    const status = el('scan-status');
    const result = el('member-result');

    // How long the result stays up before the camera takes the next person,
    // and the cooldown: how long the same code is ignored after a scan, kept
    // in step with the server's. Without it, a member still holding their code
    // to the camera would be checked out the moment the camera came back.
    const SHOW_FOR = 3000;
    const IGNORE_SAME_CODE_FOR = @json(\App\Http\Controllers\ScannerController::COOLDOWN_SECONDS * 1000);

    // While busy the camera keeps running but nothing is read from it.
    let busy = false;
    let last = {code: null, at: 0};
    let timer = null;

    const say = (text, ok = true) => {
        status.textContent = text;
        status.className = 'badge ' + (ok ? 'green' : 'red');
    };

    const post = (url, body) => fetch(url, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token},
        body: JSON.stringify(body),
    }).then(async response => {
        // The page's session ran out while it sat open on the gate overnight.
        // A reload gets a fresh one; the scan has to be made again.
        if (response.status === 419) {
            location.reload();
            throw new Error('Page expired. Reloading, please scan again.');
        }
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || 'Could not reach the server.');
        return data;
    });

    // Camera frame back and live, ready for the next person. The member card
    // keeps showing who was scanned last until someone new is.
    function ready() {
        busy = false;
        el('frame').hidden = false;
        el('scanned').hidden = true;
        say('Ready to scan');
    }

    function fill(member) {
        const out = member.action === 'Check Out';

        el('member-name').textContent = member.name;
        el('member-meta').textContent = member.meta;
        el('member-time').textContent = member.time;
        el('member-method').textContent = member.method;
        el('member-membership').textContent = member.membership;
        el('member-visits').textContent = member.visits;
        el('member-avatar').classList.add('found');

        // The member's own picture when they set one in the app, else the icon.
        const avatar = el('member-avatar');
        avatar.replaceChildren();
        if (member.photo) {
            const img = document.createElement('img');
            img.src = member.photo;
            img.alt = '';
            avatar.append(img);
        } else {
            const icon = document.createElement('span');
            icon.className = 'material-symbols-outlined';
            icon.textContent = 'person';
            avatar.append(icon);
        }

        result.textContent = out ? 'CHECKED OUT' : 'CHECKED IN';
        result.className = 'scan-result ' + (out ? 'out' : 'in');
        result.hidden = false;

        el('scanned-icon').textContent = out ? 'logout' : 'login';
        el('scanned-title').textContent = out ? 'CHECKED OUT' : 'CHECKED IN';
    }

    const ignored = value => busy || (value === last.code && Date.now() - last.at < IGNORE_SAME_CODE_FOR);

    // The same code held up during its cooldown: say so, instead of a silent
    // camera that looks stuck. Back to "Ready" once the code is put away.
    let waiting = false;
    function holdOff(value) {
        if (busy) return;
        if (value === last.code) {
            const left = Math.ceil((IGNORE_SAME_CODE_FOR - (Date.now() - last.at)) / 1000);
            say(`Already scanned. Wait ${left}s before scanning again.`, false);
            waiting = true;
        } else if (waiting) {
            waiting = false;
            say('Ready to scan');
        }
    }

    // Each scan records at once: in if they are out, out if they are in.
    function scan(value) {
        if (ignored(value)) return;

        busy = true;
        waiting = false;
        // The cooldown starts with the scan, whatever the answer: a refused
        // code held up is not sent again and again either.
        last = {code: value, at: Date.now()};
        clearTimeout(timer);
        say('Recording...');
        el('frame').hidden = true;
        el('scanned').hidden = false;
        el('scanned-icon').textContent = 'qr_code_scanner';
        el('scanned-title').textContent = 'QR CODE SCANNED';
        el('scanned-code').textContent = value;

        post(record, {code: value})
            .then(member => {
                fill(member);
                say(member.message);
            })
            .catch(error => {
                result.hidden = true;
                say(error.message, false);
            })
            .finally(() => timer = setTimeout(ready, SHOW_FOR));
    }

    el('code-form').addEventListener('submit', event => {
        event.preventDefault();
        const value = el('code').value.trim();
        if (!value || busy) return;
        el('code').value = '';
        // A typed code is deliberate, so it always goes to the server, which
        // answers with how long to wait if it was just scanned.
        last = {code: null, at: 0};
        scan(value);
    });

    const noCamera = text => {
        el('frame').hidden = true;
        el('reader').innerHTML = `<p class="center grey" style="padding: 24px">${text} Type the member code below instead.</p>`;
        say('Camera off', false);
    };

    // Each frame is read at the camera's full resolution, not at the size it is
    // shown on screen: shrunk to the panel, a code held at arm's length is too
    // blurry to read. The green frame is only a guide for where to hold it.
    function watch(video) {
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', {willReadFrequently: true});

        const read = () => {
            if (!busy && video.readyState >= video.HAVE_CURRENT_DATA && video.videoWidth) {
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                context.drawImage(video, 0, 0);
                const image = context.getImageData(0, 0, canvas.width, canvas.height);
                const text = jsQR(image.data, image.width, image.height, {inversionAttempts: 'attemptBoth'})?.data.trim();
                // A code still held up during its cooldown is not sent again.
                if (text && !ignored(text)) scan(text);
                else holdOff(text);
            }
            setTimeout(read, 100);
        };
        read();
    }

    // The camera is a convenience: if it is missing or blocked, the code field still works.
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
        // Browsers only hand the camera to https:// pages and localhost.
        noCamera('The camera only works over https:// or on localhost.');
    } else if (typeof jsQR === 'undefined') {
        noCamera('Scanner library did not load.');
    } else {
        navigator.mediaDevices.getUserMedia({
            video: {facingMode: 'environment', width: {ideal: 1280}, height: {ideal: 720}},
        }).then(stream => {
            const video = document.createElement('video');
            video.muted = true;
            video.playsInline = true;
            video.srcObject = stream;
            el('reader').append(video);
            return video.play().then(() => watch(video));
        }).catch(() => noCamera('Camera unavailable or permission denied.'));
    }
</script>
</body>
</html>
