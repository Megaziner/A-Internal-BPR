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
        canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error('Foto tidak dapat disiapkan.')), 'image/jpeg', quality);
    });
    const coords = p => `${p.coords.latitude.toFixed(5)}, ${p.coords.longitude.toFixed(5)} · ±${Math.round(p.coords.accuracy)} m`;
    const fresh = p => p && Math.abs(Date.now() - p.timestamp) <= 25000 && p.coords.accuracy > 0;

    async function captureFrame(video, position, offset, faceRequired) {
        const now = new Date();
        const date = new Date(+now + (offset ?? 0));
        const canvas = document.createElement('canvas');
        const aspect = video.clientWidth / video.clientHeight;
        const cropWidth = Math.min(video.videoWidth, video.videoHeight * aspect);
        const cropHeight = cropWidth / aspect;
        const scale = Math.min(1, 1280 / Math.max(cropWidth, cropHeight));
        canvas.width = Math.round(cropWidth * scale);
        canvas.height = Math.round(cropHeight * scale);
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, (video.videoWidth - cropWidth) / 2, (video.videoHeight - cropHeight) / 2,
            cropWidth, cropHeight, 0, 0, canvas.width, canvas.height);
        const face = faceRequired ? await jpg(canvas, .86) : null;
        const stamp = offset === null ? [labelTime(date)] : ['Network: ' + labelTime(date), 'Local: ' + labelTime(now)];
        stamp.push(position ? coords(position) : 'Lokasi belum tersedia');
        const font = Math.max(12, Math.round(canvas.width / 37));
        const height = font * 1.3;
        const left = font;
        const right = canvas.width - font;
        const top = canvas.height - height * (stamp.length + .7);
        ctx.font = font + 'px sans-serif';
        ctx.textAlign = 'right';
        ctx.fillStyle = '#071728B8';
        ctx.fillRect(0, top, canvas.width, canvas.height - top);
        ctx.fillStyle = '#fff';
        stamp.forEach((line, index) => ctx.fillText(line, right, top + height * (index + 1), right - left));
        let blob = await jpg(canvas, .85);
        if (blob.size > 1500 * 1024) blob = await jpg(canvas, .65);
        if (blob.size > 1500 * 1024) throw new Error('Ukuran foto terlalu besar. Ambil foto ulang.');
        const meta = {source: 'camera', captured_at: date.toISOString()};
        if (position) Object.assign(meta, {
            lat: position.coords.latitude, lon: position.coords.longitude,
            accuracy: position.coords.accuracy, fix_at: new Date(position.timestamp + (offset ?? 0)).toISOString(),
        });
        return {blob, face, meta};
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
                try {
                    result = await captureFrame(video, fix, offset, faceRequired);
                    if (!active) return;
                    stop();
                    title.textContent = 'Tinjau foto';
                    objectUrl = URL.createObjectURL(result.blob);
                    photo.src = objectUrl;
                    photo.hidden = false;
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
