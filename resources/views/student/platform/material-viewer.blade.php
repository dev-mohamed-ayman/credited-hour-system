<!doctype html>
<html lang="ar" dir="rtl" data-bs-theme="light" data-assets-path="/assets/" data-template="vertical-menu-template">
<head>
    @include('partials.platform.head', ['portalName' => 'منصة الطالب', 'title' => $material->title])
    <style>
        body.pf-viewer { background: #2b2f2d !important; overflow-x: hidden; }
        .pfv-bar { position: sticky; top: 0; z-index: 20; background: var(--pf-green-dark); color: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.3); }
        .pfv-bar__inner { display: flex; align-items: center; gap: .5rem; min-height: 3.75rem; padding: .4rem .75rem; }
        .pfv-title { flex: 1; min-width: 0; }
        .pfv-title strong { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: .98rem; }
        .pfv-title small { color: rgba(255,255,255,.7); display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pfv-btn { width: 2.5rem; height: 2.5rem; border-radius: .7rem; border: 0; background: rgba(255,255,255,.1); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem; flex-shrink: 0; text-decoration: none; }
        .pfv-btn:hover, .pfv-btn:focus-visible { background: rgba(255,255,255,.2); color: #fff; }
        .pfv-btn:disabled { opacity: .4; }
        .pfv-btn--gold { background: linear-gradient(135deg, #ffd700, var(--pf-gold)); color: var(--pf-green-dark); width: auto; padding: 0 .9rem; gap: .35rem; font-size: .9rem; font-weight: 700; }
        .pfv-btn--gold:hover { color: var(--pf-green-dark); }
        .pfv-pager { display: inline-flex; align-items: center; gap: .35rem; background: rgba(255,255,255,.1); border-radius: .7rem; padding: .25rem .5rem; font-size: .9rem; direction: ltr; }
        .pfv-pager input { width: 3rem; text-align: center; border: 0; border-radius: .4rem; padding: .15rem; font-weight: 700; }
        .pfv-tools { display: flex; align-items: center; gap: .35rem; }
        .pfv-pages { padding: 1rem .5rem 6rem; display: flex; flex-direction: column; align-items: center; gap: 1rem; }
        .pfv-page { position: relative; background: #fff; box-shadow: 0 4px 18px rgba(0,0,0,.35); border-radius: 4px; overflow: hidden; max-width: 100%; }
        .pfv-page canvas { display: block; width: 100%; height: 100%; }
        .pfv-page__num { position: absolute; bottom: .4rem; inset-inline-start: .5rem; background: rgba(0,0,0,.55); color: #fff; font-size: .72rem; padding: .1rem .45rem; border-radius: .4rem; direction: ltr; }
        .pfv-page.is-loading::after { content: ""; position: absolute; inset: 0; background: linear-gradient(90deg, #f1f2ef 25%, #fafbf9 37%, #f1f2ef 63%); background-size: 400% 100%; animation: pf-shimmer 1.4s ease infinite; }
        .pfv-state { color: #fff; text-align: center; padding: 4rem 1rem; max-width: 26rem; margin: 0 auto; }
        .pfv-state .progress { height: .5rem; background: rgba(255,255,255,.15); }
        .pfv-state .progress-bar { background: var(--pf-gold); }
        .pfv-fab { position: fixed; bottom: calc(1rem + env(safe-area-inset-bottom)); inset-inline-end: 1rem; z-index: 25; display: flex; flex-direction: column; gap: .5rem; }
        .pfv-fab .pfv-btn { background: var(--pf-green); box-shadow: 0 4px 14px rgba(0,0,0,.35); width: 3rem; height: 3rem; border-radius: 50%; }
        @media (max-width: 767.98px) {
            .pfv-hide-sm { display: none !important; }
            .pfv-pages { padding-inline: .25rem; gap: .6rem; }
        }
        @media (min-width: 768px) { .pfv-fab { display: none; } }
        @media print { body * { display: none !important; visibility: hidden !important; } }
    </style>
</head>
<body class="pf-body pf-viewer pf-noselect" oncontextmenu="return false" ondragstart="return false">
    <header class="pfv-bar">
        <div class="pfv-bar__inner">
            <a href="{{ $backUrl }}" class="pfv-btn" title="رجوع" aria-label="رجوع"><i class="ti tabler-arrow-right"></i></a>
            <div class="pfv-title">
                <strong>{{ $material->title }}</strong>
                <small>{{ $material->course->name }}{{ $material->section_title ? ' · '.$material->section_title : '' }}</small>
            </div>
            <div class="pfv-tools">
                <div class="pfv-pager pfv-hide-sm" aria-label="رقم الصفحة">
                    <input type="number" min="1" id="pfvPageInput" value="1" inputmode="numeric" aria-label="انتقل للصفحة">
                    <span>/ <span id="pfvPageCount">–</span></span>
                </div>
                <button class="pfv-btn pfv-hide-sm" id="pfvZoomOut" title="تصغير" aria-label="تصغير"><i class="ti tabler-zoom-out"></i></button>
                <button class="pfv-btn pfv-hide-sm" id="pfvZoomIn" title="تكبير" aria-label="تكبير"><i class="ti tabler-zoom-in"></i></button>
                <button class="pfv-btn pfv-hide-sm" id="pfvFit" title="ملاءمة العرض" aria-label="ملاءمة العرض"><i class="ti tabler-arrows-horizontal"></i></button>
                <button class="pfv-btn" id="pfvFullscreen" title="ملء الشاشة" aria-label="ملء الشاشة"><i class="ti tabler-maximize"></i></button>
                @if($downloadable)
                    <a href="{{ route('student.materials.download', $material->id) }}" class="pfv-btn pfv-btn--gold" title="تحميل"><i class="ti tabler-download"></i><span class="pfv-hide-sm">تحميل</span></a>
                @endif
            </div>
        </div>
    </header>

    <div id="pfvState" class="pfv-state">
        <div class="spinner-border text-warning mb-3" role="status"></div>
        <p class="mb-2 fw-semibold">جاري تحميل الملف...</p>
        <div class="progress"><div class="progress-bar" id="pfvProgress" style="width: 5%"></div></div>
    </div>
    <div id="pfvPages" class="pfv-pages" aria-live="polite"></div>

    <div class="pfv-fab">
        <button class="pfv-btn" id="pfvZoomInSm" aria-label="تكبير"><i class="ti tabler-plus"></i></button>
        <button class="pfv-btn" id="pfvZoomOutSm" aria-label="تصغير"><i class="ti tabler-minus"></i></button>
    </div>

    @include('partials.platform.scripts')

    <script type="module">
        import * as pdfjsLib from @js(asset('assets/vendor/libs/pdfjs/pdf.min.js'));

        pdfjsLib.GlobalWorkerOptions.workerSrc = @js(asset('assets/vendor/libs/pdfjs/pdf.worker.min.js'));

        const watermarkText = @js($student->name.' • '.$student->username);
        const watermarkDate = @js(now()->format('Y-m-d H:i'));
        const pagesEl = document.getElementById('pfvPages');
        const stateEl = document.getElementById('pfvState');
        const progressEl = document.getElementById('pfvProgress');
        const pageInput = document.getElementById('pfvPageInput');
        const pageCountEl = document.getElementById('pfvPageCount');
        const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);

        let pdf = null;
        let zoom = 1;
        let baseWidth = 0;
        const rendered = new Map();

        const showError = (message) => {
            stateEl.innerHTML = `
                <div class="mb-3" style="font-size:3rem">📄</div>
                <h5 class="text-white fw-bold mb-2">تعذر عرض الملف</h5>
                <p class="mb-4" style="color:rgba(255,255,255,.75)">${message}</p>
                <button class="btn btn-gold" onclick="window.location.reload()">إعادة المحاولة</button>`;
            stateEl.style.display = 'block';
        };

        const availableWidth = () => Math.min(pagesEl.clientWidth - 16, 1000);

        const drawWatermark = (ctx, width, height) => {
            ctx.save();
            ctx.globalAlpha = 0.11;
            ctx.fillStyle = '#144935';
            const fontSize = Math.max(14, Math.round(width / 26));
            ctx.font = `700 ${fontSize}px "El Messiri", sans-serif`;
            ctx.textAlign = 'center';
            ctx.translate(width / 2, height / 2);
            ctx.rotate(-Math.PI / 6);
            const stepY = fontSize * 6;
            const stepX = fontSize * 16;
            for (let y = -height; y <= height; y += stepY) {
                for (let x = -width; x <= width; x += stepX) {
                    ctx.fillText(watermarkText, x + ((y / stepY) % 2 ? stepX / 2 : 0), y);
                    ctx.font = `500 ${Math.round(fontSize * .6)}px "El Messiri", sans-serif`;
                    ctx.fillText(watermarkDate, x + ((y / stepY) % 2 ? stepX / 2 : 0), y + fontSize);
                    ctx.font = `700 ${fontSize}px "El Messiri", sans-serif`;
                }
            }
            ctx.restore();
        };

        const renderPage = async (wrapper) => {
            const number = Number(wrapper.dataset.page);
            const key = `${number}@${zoom}`;
            if (rendered.get(number) === key) { return; }
            rendered.set(number, key);

            try {
                const page = await pdf.getPage(number);
                const unscaled = page.getViewport({scale: 1});
                const cssWidth = baseWidth * zoom;
                const scale = cssWidth / unscaled.width;
                const viewport = page.getViewport({scale: scale * pixelRatio});

                const canvas = document.createElement('canvas');
                canvas.width = Math.floor(viewport.width);
                canvas.height = Math.floor(viewport.height);
                const ctx = canvas.getContext('2d', {alpha: false});

                await page.render({canvasContext: ctx, viewport}).promise;
                if (rendered.get(number) !== key) { return; }
                drawWatermark(ctx, canvas.width, canvas.height);

                wrapper.style.width = `${cssWidth}px`;
                wrapper.style.height = `${cssWidth * unscaled.height / unscaled.width}px`;
                wrapper.querySelector('canvas')?.remove();
                wrapper.prepend(canvas);
                wrapper.classList.remove('is-loading');
            } catch (error) {
                rendered.delete(number);
            }
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) { renderPage(entry.target); }
            });
        }, {rootMargin: '600px 0px'});

        const currentPageObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && entry.intersectionRatio > 0.4) {
                    pageInput.value = entry.target.dataset.page;
                }
            });
        }, {threshold: [0.4]});

        const layoutPages = async () => {
            const first = await pdf.getPage(1);
            const unscaled = first.getViewport({scale: 1});
            baseWidth = availableWidth();
            const cssWidth = baseWidth * zoom;
            const cssHeight = cssWidth * unscaled.height / unscaled.width;

            pagesEl.querySelectorAll('.pfv-page').forEach((wrapper) => {
                wrapper.style.width = `${cssWidth}px`;
                wrapper.style.height = `${cssHeight}px`;
            });
        };

        const buildPages = async () => {
            pagesEl.innerHTML = '';
            for (let number = 1; number <= pdf.numPages; number++) {
                const wrapper = document.createElement('div');
                wrapper.className = 'pfv-page is-loading';
                wrapper.dataset.page = String(number);
                wrapper.id = `pfv-page-${number}`;
                wrapper.innerHTML = `<span class="pfv-page__num">${number} / ${pdf.numPages}</span>`;
                pagesEl.appendChild(wrapper);
                observer.observe(wrapper);
                currentPageObserver.observe(wrapper);
            }
            await layoutPages();
        };

        const rerender = async () => {
            rendered.clear();
            await layoutPages();
            pagesEl.querySelectorAll('.pfv-page').forEach((wrapper) => {
                const rect = wrapper.getBoundingClientRect();
                if (rect.bottom > -600 && rect.top < window.innerHeight + 600) { renderPage(wrapper); }
            });
        };

        const setZoom = (value) => {
            const page = Number(pageInput.value) || 1;
            zoom = Math.min(3, Math.max(0.5, Math.round(value * 100) / 100));
            rerender().then(() => document.getElementById(`pfv-page-${page}`)?.scrollIntoView({block: 'start'}));
        };

        document.getElementById('pfvZoomIn').addEventListener('click', () => setZoom(zoom + 0.25));
        document.getElementById('pfvZoomOut').addEventListener('click', () => setZoom(zoom - 0.25));
        document.getElementById('pfvZoomInSm').addEventListener('click', () => setZoom(zoom + 0.25));
        document.getElementById('pfvZoomOutSm').addEventListener('click', () => setZoom(zoom - 0.25));
        document.getElementById('pfvFit').addEventListener('click', () => setZoom(1));
        document.getElementById('pfvFullscreen').addEventListener('click', () => {
            if (document.fullscreenElement) { document.exitFullscreen?.(); }
            else { document.documentElement.requestFullscreen?.().catch(() => {}); }
        });
        pageInput.addEventListener('change', () => {
            const target = Math.min(Math.max(1, Number(pageInput.value) || 1), pdf?.numPages || 1);
            document.getElementById(`pfv-page-${target}`)?.scrollIntoView({behavior: 'smooth', block: 'start'});
        });

        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => { if (pdf && Math.abs(availableWidth() - baseWidth) > 40) { rerender(); } }, 250);
        });

        document.addEventListener('keydown', (event) => {
            const key = event.key.toLowerCase();
            if ((event.ctrlKey || event.metaKey) && ['s', 'p', 'c', 'a', 'u'].includes(key)) {
                event.preventDefault();
                window.toast('info', @js($downloadable ? 'استخدم زر التحميل لتنزيل الملف.' : 'هذا الملف متاح للعرض فقط داخل المنصة.'));
            }
        });

        try {
            const task = pdfjsLib.getDocument({
                url: @js($streamUrl),
                httpHeaders: {'X-Platform-Viewer': '1'},
                withCredentials: true,
                isEvalSupported: false,
                disableAutoFetch: true,
                enableXfa: false,
            });
            task.onProgress = ({loaded, total}) => {
                if (total) { progressEl.style.width = `${Math.max(5, Math.round(loaded / total * 100))}%`; }
            };
            pdf = await task.promise;
            pageCountEl.textContent = pdf.numPages;
            pageInput.max = pdf.numPages;
            stateEl.style.display = 'none';
            await buildPages();
        } catch (error) {
            const expired = error?.status === 403 || error?.name === 'UnexpectedResponseException';
            showError(expired ? 'انتهت صلاحية رابط العرض. اضغط إعادة المحاولة.' : 'حدثت مشكلة أثناء تحميل الملف. تأكد من اتصالك بالإنترنت ثم أعد المحاولة.');
        }
    </script>
</body>
</html>
