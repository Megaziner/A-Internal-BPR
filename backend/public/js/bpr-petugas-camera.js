(() => {
    'use strict';

    const zone = 'Asia/Makassar';
    const dateFormat = new Intl.DateTimeFormat('id-ID', {timeZone: zone, day: 'numeric', month: 'short', year: 'numeric'});
    const timeFormat = new Intl.DateTimeFormat('en-GB', {
        timeZone: zone, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    });
    const labelTime = date => dateFormat.format(date) + ' · ' + timeFormat.format(date) + ' WITA';
    const icon = (name, size) => `<span class="ico glyph-${name}" style="--i:${size}px" aria-hidden="true"></span>`;
    const jpg = (canvas, quality) => new Promise((resolve, reject) => {
        canvas.toBlob(blob => blob?.type === 'image/jpeg'
            ? resolve(blob)
            : reject(new Error('Foto tidak dapat disiapkan sebagai JPEG.')), 'image/jpeg', quality);
    });
    const coords = p => `${p.coords.latitude.toFixed(5)}, ${p.coords.longitude.toFixed(5)} · ±${Math.round(p.coords.accuracy)} m`;
    const fresh = p => p && Math.abs(Date.now() - p.timestamp) <= 25000 && p.coords.accuracy > 0;

    function timestamp(date) {
        return dateFormat.format(date) + ' ' + timeFormat.format(date).replaceAll(':', '.') + ' WITA';
    }

    function dms(value, positive, negative) {
        const millis = Math.round(Math.abs(value) * 3600000);
        const degrees = Math.floor(millis / 3600000);
        const minutes = String(Math.floor(millis / 60000) % 60).padStart(2, '0');
        const seconds = ((millis % 60000) / 1000).toFixed(3).padStart(6, '0').replace('.', ',');
        return `${degrees}°${minutes}′${seconds}″${value < 0 ? negative : positive}`;
    }

    async function reverseAddress(position) {
        const endpoint = document.querySelector('#phone')?.dataset.cameraAddress;
        if (!position || !endpoint) return {lines: []};
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 2800);
        try {
            const {latitude, longitude} = position.coords;
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                redirect: 'error',
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf},
                body: JSON.stringify({lat: latitude, lon: longitude}),
                signal: controller.signal,
            });
            if (!response.ok) return {lines: []};
            const data = await response.json();
            const lines = Array.isArray(data?.lines)
                ? data.lines.filter(line => typeof line === 'string').slice(0, 4)
                : [];
            const geoapify = lines.length > 0 && data.provider === 'geoapify';
            const attribution = geoapify && typeof data.attribution === 'string' && !/openstreetmap/i.test(data.attribution)
                ? data.attribution : '';
            return {lines, geoapify, attribution};
        } catch (_) {
            return {lines: []};
        } finally {
            clearTimeout(timer);
        }
    }

    function stampPhoto(ctx, canvas, lines) {
        const shorterSide = Math.min(canvas.width, canvas.height);
        const padding = Math.max(6, Math.min(24, shorterSide * .022));
        const fontSize = Math.max(10, Math.min(38, shorterSide * .030));
        const lineHeight = fontSize * 1.18;
        const maxWidth = canvas.width - padding * 2;
        const right = canvas.width - padding;
        const wrapped = [];

        ctx.font = `${fontSize}px Inter, sans-serif`;
        for (const line of lines) {
            let row = '';
            for (const word of line.split(' ')) {
                const next = row ? row + ' ' + word : word;
                if (row && ctx.measureText(next).width > maxWidth) {
                    wrapped.push(row);
                    row = word;
                } else row = next;
            }
            if (row) wrapped.push(row);
        }

        const visible = wrapped.length > 12
            ? [...wrapped.slice(0, 10), ...wrapped.slice(-2)]
            : wrapped;
        ctx.textAlign = 'right';
        ctx.textBaseline = 'bottom';
        ctx.fillStyle = '#fff';
        ctx.shadowColor = 'rgba(0, 0, 0, .87)';
        ctx.shadowBlur = 3;
        ctx.shadowOffsetX = 1;
        ctx.shadowOffsetY = 1;
        visible.forEach((line, index) => {
            const y = canvas.height - padding - lineHeight * (visible.length - index - 1);
            ctx.fillText(line, right, y, maxWidth);
        });
    }

    function measurement(value, unit) {
        return Number.isFinite(value) ? value.toFixed(1).replace('.', ',') + ' ' + unit : '—';
    }

    async function attendanceJpeg(canvas) {
        let blob = await jpg(canvas, .78);
        for (const quality of [.66, .55]) {
            if (blob.size <= 200 * 1024) break;
            blob = await jpg(canvas, quality);
        }
        return blob;
    }

    async function captureFrame(video, position, offset, faceRequired, attendance) {
        const now = new Date();
        const date = new Date(+now + (offset ?? 0));
        let canvas = document.createElement('canvas');
        const aspect = video.clientWidth / video.clientHeight;
        const cropWidth = Math.min(video.videoWidth, video.videoHeight * aspect);
        const cropHeight = cropWidth / aspect;
        const maxSide = attendance && !faceRequired ? 1024 : 1280;
        const scale = Math.min(1, maxSide / Math.max(cropWidth, cropHeight));
        canvas.width = Math.round(cropWidth * scale);
        canvas.height = Math.round(cropHeight * scale);
        let ctx = canvas.getContext('2d');
        ctx.drawImage(video, (video.videoWidth - cropWidth) / 2, (video.videoHeight - cropHeight) / 2,
            cropWidth, cropHeight, 0, 0, canvas.width, canvas.height);
        const [face, address] = await Promise.all([
            faceRequired ? jpg(canvas, .86) : null,
            reverseAddress(position),
        ]);
        if (attendance && Math.max(canvas.width, canvas.height) > 1024) {
            const smaller = document.createElement('canvas');
            const resize = 1024 / Math.max(canvas.width, canvas.height);
            smaller.width = Math.round(canvas.width * resize);
            smaller.height = Math.round(canvas.height * resize);
            ctx = smaller.getContext('2d');
            ctx.drawImage(canvas, 0, 0, smaller.width, smaller.height);
            canvas = smaller;
        }
        const fix = position?.coords;
        const elevation = fix?.altitude;
        const speed = Number.isFinite(fix?.speed) && fix.speed >= 0 ? fix.speed * 3.6 : null;
        stampPhoto(ctx, canvas, [
            'Network: ' + (offset === null ? 'Belum tersinkron' : timestamp(date)),
            'Local: ' + timestamp(now),
            fix ? dms(fix.latitude, 'N', 'S') + ' ' + dms(fix.longitude, 'E', 'W') : 'Lokasi belum tersedia',
            ...address.lines,
            'Altitude: ' + measurement(elevation, 'm'),
            'Speed: ' + measurement(speed, 'km/jam'),
        ]);
        if (address.geoapify) {
            const inset = Math.max(8, canvas.width * .022);
            const size = Math.max(10, Math.min(24, canvas.width * .022));
            ctx.font = `${size}px Inter, sans-serif`;
            ctx.textBaseline = 'top';
            const maxWidth = canvas.width - inset * 2;
            const top = inset + size * 3;
            ctx.fillText('Geoapify · © OpenStreetMap contributors', canvas.width - inset, top, maxWidth);
            if (address.attribution) {
                ctx.fillText(address.attribution, canvas.width - inset, top + size * 1.2, maxWidth);
            }
        }
        let blob = attendance ? await attendanceJpeg(canvas) : await jpg(canvas, .85);
        if (!attendance && blob.size > 1500 * 1024) blob = await jpg(canvas, .65);
        if (blob.size > 1500 * 1024) throw new Error('Ukuran foto terlalu besar. Ambil foto ulang.');
        const meta = {source: 'camera', captured_at: date.toISOString()};
        if (position) Object.assign(meta, {
            lat: position.coords.latitude, lon: position.coords.longitude,
            accuracy: position.coords.accuracy, fix_at: new Date(position.timestamp + (offset ?? 0)).toISOString(),
        });
        return {blob, face, meta, address};
    }

    let back;

    function open({label, attendance = false, faceRequired = false, clock, usePhoto}) {
        return new Promise(resolve => {
            const phone = document.querySelector('#phone');
            const app = document.querySelector('#app');
            const previousFocus = document.activeElement;
            const theme = document.querySelector('meta[name="theme-color"]');
            const previousTheme = theme.content;
            const screen = document.createElement('section');
            screen.className = 'camera-overlay';
            screen.setAttribute('role', 'dialog');
            screen.setAttribute('aria-modal', 'true');
            screen.setAttribute('aria-labelledby', 'camera-title');
            screen.innerHTML = `
                <header class="appbar inner-bar camera-bar">
                    <button class="icon-btn" type="button" aria-label="Kembali" data-close>${icon('arrow-left', 20)}</button>
                    <div class="inner-label"><strong id="camera-title"></strong><small data-caption></small></div>
                </header>
                <div class="camera-page">
                    <div class="viewfinder">
                        <video autoplay muted playsinline aria-label="Pratinjau kamera"></video>
                        <img alt="Foto bukti" hidden>
                        <div class="viewfinder-top"><span class="badge good">${icon('map-pin', 14)}<span data-gps></span></span></div>
                        <div data-guides aria-hidden="true"><span class="corner top-l"></span><span class="corner top-r"></span>
                            <span class="corner bottom-l"></span><span class="corner bottom-r"></span></div>
                        <div class="viewfinder-meta" data-live>
                            <b>${icon('clock-3', 15)}<span data-time></span></b><p class="coords" data-coords></p>
                        </div>
                    </div>
                    <div class="camera-controls">
                        <p class="camera-help" data-help role="status"></p>
                        <p class="camera-help" data-address-credit hidden>
                            Alamat oleh <a style="color: inherit" href="https://www.geoapify.com/" target="_blank" rel="noopener noreferrer">Geoapify</a>
                            · <a style="color: inherit" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">© OpenStreetMap contributors</a>
                            <span data-address-source></span>
                        </p>
                        <div class="shutter-control">
                            <button class="shutter" type="button" aria-label="Ambil foto" data-take disabled><span>${icon('camera', 23)}</span></button>
                            <span>Ambil foto</span>
                        </div>
                        <div class="camera-buttons" hidden>
                            <button class="btn secondary" type="button" data-retake>${icon('rotate-ccw', 19)} Ambil ulang</button>
                            <button class="btn primary" type="button" data-use>${icon('check', 19)} <span>Gunakan foto</span></button>
                        </div>
                        <button class="btn secondary block" type="button" data-reopen hidden>Coba lagi</button>
                    </div>
                </div>`;

            const find = selector => screen.querySelector(selector);
            const title = find('#camera-title');
            const video = find('video');
            const photo = find('img');
            const take = find('[data-take]');
            const retry = find('[data-reopen]');
            const retake = find('[data-retake]');
            const accept = find('[data-use]');
            const exit = find('[data-close]');
            const hint = find('[data-help]');
            const credit = find('[data-address-credit]');
            const cameraTitle = attendance ? 'Foto istirahat' : 'Kamera kegiatan';
            find('[data-caption]').textContent = label;
            let active = true;
            let stream;
            let watch;
            let position;
            let result;
            let objectUrl;
            let offset = null;
            let locationError = '';

            function message(text, error = false) {
                hint.textContent = text;
                hint.classList.toggle('camera-error', error);
            }

            function stop() {
                stream?.getTracks().forEach(track => track.stop());
                video.srcObject = null;
                stream = null;
                if (watch !== undefined) navigator.geolocation.clearWatch(watch);
                watch = undefined;
            }

            function releasePreview() {
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = null;
                photo.removeAttribute('src');
            }

            function close(value = null) {
                if (!active) return;
                active = false;
                stop();
                releasePreview();
                clearInterval(timer);
                document.removeEventListener('keydown', escape);
                window.removeEventListener('pagehide', pagehide);
                screen.remove();
                back = null;
                document.dispatchEvent(new Event('petugas-camera-change'));
                phone.classList.remove('is-camera');
                app.inert = false;
                theme.content = previousTheme;
                previousFocus?.focus({preventScroll: true});
                resolve(value);
            }

            function escape(event) {
                if (event.key === 'Escape' && !exit.disabled) {
                    event.preventDefault();
                    close();
                }
            }

            const pagehide = () => close();
            const update = () => {
                const fix = result ? result.meta.lat != null : fresh(position);
                find('[data-gps]').textContent = fix ? 'GPS aktif' : locationError ? 'Lokasi belum tersedia' : 'Menunggu GPS';
                find('[data-time]').textContent = labelTime(new Date(Date.now() + (offset ?? 0)));
                find('[data-coords]').textContent = fresh(position) ? coords(position) : locationError || 'Mencari lokasi…';
            };

            async function start() {
                stop();
                releasePreview();
                result = null;
                position = null;
                locationError = '';
                title.textContent = cameraTitle;
                video.hidden = false;
                photo.hidden = true;
                credit.hidden = true;
                find('[data-guides]').hidden = false;
                find('[data-live]').hidden = false;
                find('.camera-buttons').hidden = true;
                find('.shutter-control').hidden = false;
                accept.disabled = retake.disabled = false;
                accept.querySelector('span:last-child').textContent = 'Gunakan foto';
                retry.hidden = true;
                take.disabled = true;
                message('Membuka kamera…');
                update();

                try {
                    if (!isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                        throw new Error('Buka aplikasi melalui HTTPS di browser yang mendukung kamera.');
                    }
                    const opened = await navigator.mediaDevices.getUserMedia({
                        audio: false,
                        video: {facingMode: {ideal: faceRequired ? 'user' : 'environment'}},
                    });
                    if (!active) {
                        opened.getTracks().forEach(track => track.stop());
                        return;
                    }
                    stream = opened;
                    video.srcObject = stream;
                    await video.play();
                    if (!active) return;
                    if (navigator.geolocation) {
                        watch = navigator.geolocation.watchPosition(fix => {
                            position = fix;
                            locationError = '';
                            update();
                        }, error => {
                            locationError = error.code === 1 ? 'Izinkan lokasi presisi untuk situs ini.' : 'Coba di area terbuka.';
                            update();
                        }, {enableHighAccuracy: true, maximumAge: 0, timeout: 16000});
                    } else locationError = 'Lokasi belum tersedia.';
                    take.disabled = false;
                    message('Waktu dan koordinat tercantum pada bukti.');
                } catch (error) {
                    if (!active) return;
                    stop();
                    message(error.name === 'NotAllowedError'
                        ? 'Izinkan kamera di pengaturan browser, lalu coba lagi.' : error.message, true);
                    retry.hidden = false;
                }
            }

            exit.addEventListener('click', () => close());
            retry.addEventListener('click', start);
            retake.addEventListener('click', start);
            take.addEventListener('click', async () => {
                const fix = fresh(position) ? position : null;
                if (attendance && (!fix || fix.coords.accuracy > 100)) {
                    message(locationError || 'Tunggu hingga akurasi GPS mencapai 100 m atau lebih baik.', true);
                    if (locationError) retry.hidden = false;
                    return;
                }
                if (!video.videoWidth || !video.videoHeight || !stream) {
                    message('Kamera belum siap. Coba lagi.', true);
                    return;
                }
                take.disabled = true;
                message('Menyiapkan foto…');
                try {
                    result = await captureFrame(video, fix, offset, faceRequired, attendance);
                    if (!active) return;
                    stop();
                    title.textContent = 'Tinjau foto';
                    objectUrl = URL.createObjectURL(result.blob);
                    photo.src = objectUrl;
                    photo.hidden = false;
                    credit.hidden = !result.address.geoapify;
                    find('[data-address-source]').textContent = result.address.attribution
                        ? ' · ' + result.address.attribution : '';
                    video.hidden = true;
                    find('[data-guides]').hidden = true;
                    find('[data-live]').hidden = true;
                    find('.shutter-control').hidden = true;
                    find('.camera-buttons').hidden = false;
                    retry.hidden = true;
                    update();
                    message(fix ? 'Waktu dan koordinat tercantum pada bukti.' : 'Waktu tercantum pada bukti. Lokasi belum tersedia.');
                } catch (error) {
                    take.disabled = false;
                    message(error.message, true);
                }
            });
            accept.addEventListener('click', async () => {
                if (!result || accept.disabled) return;
                if (!usePhoto) {
                    close(result);
                    return;
                }
                accept.disabled = retake.disabled = exit.disabled = true;
                message('Mengirim foto…');
                try {
                    await usePhoto(result);
                    close(true);
                } catch (error) {
                    message(error.message, true);
                    accept.disabled = error.status === 409;
                    retake.disabled = error.retry || error.status === 409;
                    exit.disabled = false;
                    accept.querySelector('span:last-child').textContent = error.retry ? 'Coba kirim lagi' : 'Gunakan foto';
                }
            });

            app.inert = true;
            phone.classList.add('is-camera');
            theme.content = '#10273f';
            phone.append(screen);
            back = () => { if (!exit.disabled) close(); };
            document.dispatchEvent(new Event('petugas-camera-change'));
            document.addEventListener('keydown', escape);
            window.addEventListener('pagehide', pagehide);
            let timer = setInterval(update, 1000);
            if (clock) void clock().then(value => { offset = value; }).catch(() => {});
            void start();
            exit.focus();
        });
    }

    window.portalCamera = {open, back: () => back?.()};
})();
