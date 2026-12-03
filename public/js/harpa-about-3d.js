/**
 * HARPA — Animasi 3D Interaktif Logo & Deskripsi (Three.js Lokal)
 * - Three.js dimuat malas (lazy import) saat hover/klik pertama agar halaman tetap ringan.
 * - Saat logo HARPA diklik, ikon 3D melaju maju ke depan kamera dengan efek spring,
 *   lalu panel deskripsi & fungsi HARPA terbuka halus.
 * - Mendukung drag putar 360°, parallax pointer, klik untuk animasi spin, dan fallback non-WebGL.
 */

const THREE_URL = new URL('./three.module.min.js', import.meta.url).href;

let threePromise = null;
let THREE = null;

function loadThree() {
    if (!threePromise) {
        threePromise = import(THREE_URL).then((mod) => {
            THREE = mod;
            return mod;
        });
    }
    return threePromise;
}

function easeOutBack(t) {
    const c1 = 1.55;
    const c3 = c1 + 1;
    return 1 + c3 * Math.pow(t - 1, 3) + c1 * Math.pow(t - 1, 2);
}

function easeOutCubic(t) {
    return 1 - Math.pow(1 - t, 3);
}

function createRoundedSquareShape(width, height, radius) {
    const s = new THREE.Shape();
    const x = -width / 2;
    const y = -height / 2;
    s.moveTo(x + radius, y);
    s.lineTo(x + width - radius, y);
    s.quadraticCurveTo(x + width, y, x + width, y + radius);
    s.lineTo(x + width, y + height - radius);
    s.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
    s.lineTo(x + radius, y + height);
    s.quadraticCurveTo(x, y + height, x, y + height - radius);
    s.lineTo(x, y + radius);
    s.quadraticCurveTo(x, y, x + radius, y);
    return s;
}

function createCapsuleSegment(p1, p2, radius, material) {
    const dir = new THREE.Vector3().subVectors(p2, p1);
    const len = dir.length();
    const geom = new THREE.CylinderGeometry(radius, radius, len, 18, 1);
    const mesh = new THREE.Mesh(geom, material);
    mesh.position.copy(p1).add(p2).multiplyScalar(0.5);
    mesh.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), dir.normalize());
    return mesh;
}

function createSoftShadowTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 128;
    canvas.height = 128;
    const ctx = canvas.getContext('2d');
    const grad = ctx.createRadialGradient(64, 64, 4, 64, 64, 60);
    grad.addColorStop(0, 'rgba(21, 128, 61, 0.30)');
    grad.addColorStop(0.55, 'rgba(21, 128, 61, 0.11)');
    grad.addColorStop(1, 'rgba(21, 128, 61, 0)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 128, 128);
    const tex = new THREE.CanvasTexture(canvas);
    tex.needsUpdate = true;
    return tex;
}

function buildHarpaLogoGroup() {
    const root = new THREE.Group();

    // 1. Badan squircle biru HARPA (beveled extrude 3D)
    const shape = createRoundedSquareShape(2.12, 2.12, 0.48);
    const bodyGeom = new THREE.ExtrudeGeometry(shape, {
        depth: 0.34,
        bevelEnabled: true,
        bevelThickness: 0.11,
        bevelSize: 0.095,
        bevelSegments: 8,
        curveSegments: 24,
    });
    bodyGeom.center();

    const bodyMat = new THREE.MeshPhysicalMaterial({
        color: 0x15803d,
        emissive: 0x0a3d1f,
        emissiveIntensity: 0.24,
        roughness: 0.20,
        metalness: 0.12,
        clearcoat: 0.92,
        clearcoatRoughness: 0.12,
    });
    const bodyMesh = new THREE.Mesh(bodyGeom, bodyMat);
    root.add(bodyMesh);

    // Bingkai aksen tipis di bagian belakang (indah saat diputar 360°)
    const backRingGeom = new THREE.TorusGeometry(0.68, 0.032, 16, 48);
    const backRingMat = new THREE.MeshPhysicalMaterial({
        color: 0x6ee7b7,
        emissive: 0x10b981,
        emissiveIntensity: 0.25,
        roughness: 0.25,
        metalness: 0.35,
    });
    const backRing = new THREE.Mesh(backRingGeom, backRingMat);
    backRing.position.z = -0.29;
    root.add(backRing);

    // 2. Ikon panah tren naik putih 3D (M3 17l6-6 4 4 8-8 + M17 7h4v4)
    const arrowGroup = new THREE.Group();
    const arrowMat = new THREE.MeshPhysicalMaterial({
        color: 0xf8faf9,
        emissive: 0xd1fae5,
        emissiveIntensity: 0.24,
        roughness: 0.14,
        metalness: 0.06,
        clearcoat: 0.75,
        clearcoatRoughness: 0.10,
    });

    const mapSvg = (sx, sy, z = 0.315) => new THREE.Vector3((sx - 12) * 0.068, (12 - sy) * 0.068, z);
    const tubeR = 0.072;
    const jointGeom = new THREE.SphereGeometry(tubeR * 1.03, 18, 18);

    const pts = [
        mapSvg(3, 17),
        mapSvg(9, 11),
        mapSvg(13, 15),
        mapSvg(21, 7),
    ];

    for (let i = 0; i < pts.length - 1; i++) {
        arrowGroup.add(createCapsuleSegment(pts[i], pts[i + 1], tubeR, arrowMat));
    }
    pts.forEach((p) => {
        const j = new THREE.Mesh(jointGeom, arrowMat);
        j.position.copy(p);
        arrowGroup.add(j);
    });

    // Kepala panah: (17,7) -> (21,7) dan (21,7) -> (21,11)
    const headLeft = mapSvg(17, 7);
    const headTip = mapSvg(21, 7);
    const headBottom = mapSvg(21, 11);
    arrowGroup.add(createCapsuleSegment(headLeft, headTip, tubeR, arrowMat));
    arrowGroup.add(createCapsuleSegment(headTip, headBottom, tubeR, arrowMat));
    [headLeft, headBottom].forEach((p) => {
        const j = new THREE.Mesh(jointGeom, arrowMat);
        j.position.copy(p);
        arrowGroup.add(j);
    });

    root.add(arrowGroup);

    // 3. Cincin orbit data tipis & titik harga melayang (simbol pemantauan & deteksi anomali)
    const orbitGroup = new THREE.Group();

    const ring1 = new THREE.Mesh(
        new THREE.TorusGeometry(1.66, 0.014, 12, 80),
        new THREE.MeshBasicMaterial({ color: 0x15803d, transparent: true, opacity: 0.24 })
    );
    ring1.rotation.set(Math.PI * 0.36, Math.PI * 0.14, 0);
    orbitGroup.add(ring1);

    const ring2 = new THREE.Mesh(
        new THREE.TorusGeometry(1.94, 0.011, 12, 80),
        new THREE.MeshBasicMaterial({ color: 0x34d399, transparent: true, opacity: 0.24 })
    );
    ring2.rotation.set(-Math.PI * 0.28, Math.PI * 0.22, Math.PI * 0.15);
    orbitGroup.add(ring2);

    const nodePalette = [0x15803d, 0x10b981, 0x34d399, 0xf59e0b, 0x059669, 0x10b981];
    const nodes = [];
    nodePalette.forEach((hex, idx) => {
        const angle = (idx / nodePalette.length) * Math.PI * 2;
        const radius = idx % 2 === 0 ? 1.66 : 1.94;
        const sphere = new THREE.Mesh(
            new THREE.SphereGeometry(idx % 3 === 1 ? 0.068 : 0.052, 16, 16),
            new THREE.MeshStandardMaterial({
                color: hex,
                emissive: hex,
                emissiveIntensity: 0.45,
                roughness: 0.25,
            })
        );
        sphere.userData = {
            angle,
            radius,
            speed: idx % 2 === 0 ? 0.42 : -0.34,
            tiltX: idx % 2 === 0 ? Math.PI * 0.36 : -Math.PI * 0.28,
            tiltY: idx % 2 === 0 ? Math.PI * 0.14 : Math.PI * 0.22,
            phase: idx * 1.1,
        };
        orbitGroup.add(sphere);
        nodes.push(sphere);
    });

    return { root, arrowGroup, orbitGroup, ring1, ring2, nodes };
}

class HarpaAbout3DController {
    constructor(modalEl) {
        this.modal = modalEl;
        this.dialogEl = modalEl.querySelector('#harpa-modal-dialog');
        this.tabButtons = modalEl.querySelectorAll('[data-harpa-tab]');
        this.panelTentang = modalEl.querySelector('#harpa-panel-tentang');
        this.panelStruktur = modalEl.querySelector('#harpa-panel-struktur');
        this.panelPresentasi = modalEl.querySelector('#harpa-panel-presentasi');
        this.activeTab = 'tentang';
        this.lpObserver = null;
        this.stageWrap = modalEl.querySelector('#harpa-3d-stage-wrap');
        this.canvasHost = modalEl.querySelector('#harpa-3d-canvas');
        this.fallbackEl = modalEl.querySelector('#harpa-3d-fallback');

        this.isOpen = false;
        this.initialized = false;
        this.webglFailed = false;
        this.rafId = null;
        this.closeTimer = null;

        this.scene = null;
        this.camera = null;
        this.renderer = null;
        this.logoParts = null;
        this.shadowPlane = null;

        // Status animasi
        this.animMode = 'idle'; // 'enter' | 'idle' | 'exit'
        this.animStart = 0;
        this.clockStart = 0;
        this.spinBoost = 0;
        this.pulseBoost = 0;

        // Interaksi pointer (parallax + drag 360°)
        this.pointerX = 0;
        this.pointerY = 0;
        this.isDragging = false;
        this.dragMoved = false;
        this.lastClientX = 0;
        this.lastClientY = 0;
        this.userRotY = 0;
        this.userRotX = 0;
        this.velY = 0;
        this.velX = 0;

        this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.bindEvents();
    }

    bindEvents() {
        // Trigger buka dari logo di navbar & halaman login
        const triggers = document.querySelectorAll('[data-harpa-about]');
        triggers.forEach((el) => {
            el.addEventListener('pointerenter', () => {
                loadThree().catch(() => {});
            }, { passive: true });

            el.addEventListener('click', (e) => {
                e.preventDefault();
                this.open(el);
            });
        });

        // Tombol tutup & klik backdrop
        this.modal.querySelectorAll('[data-harpa-close]').forEach((el) => {
            el.addEventListener('click', () => this.close());
        });

        // Perpindahan tab Tentang HARPA (3D) <-> Struktur (Logic Map) <-> Presentasi (Landing Page)
        this.tabButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetTab = btn.dataset.harpaTab || 'tentang';
                this.switchTab(targetTab);
            });
        });

        // Tombol lompat tab internal (mis. dari Presentasi -> Struktur)
        this.modal.querySelectorAll('[data-harpa-goto-tab]').forEach((el) => {
            el.addEventListener('click', () => {
                const targetTab = el.dataset.harpaGotoTab || 'tentang';
                this.switchTab(targetTab);
            });
        });

        // Smooth scroll internal di dalam panel Presentasi
        this.modal.querySelectorAll('[data-harpa-scroll-to]').forEach((el) => {
            el.addEventListener('click', () => {
                const selector = el.dataset.harpaScrollTo;
                if (!selector || !this.panelPresentasi) return;
                const target = this.panelPresentasi.querySelector(selector);
                if (!target) return;
                target.scrollIntoView({
                    behavior: this.reducedMotion || this.isLiteMode() ? 'auto' : 'smooth',
                    block: 'start',
                });
            });
        });

        // Tutup dengan tombol Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
            }
        });

        // Parallax di seluruh area dialog
        this.modal.addEventListener('pointermove', (e) => {
            if (!this.isOpen) return;
            const rect = this.modal.getBoundingClientRect();
            this.pointerX = ((e.clientX - rect.left) / Math.max(1, rect.width) - 0.5) * 2;
            this.pointerY = ((e.clientY - rect.top) / Math.max(1, rect.height) - 0.5) * 2;
        }, { passive: true });

        // Drag untuk memutar ikon 3D secara bebas
        if (this.stageWrap) {
            this.stageWrap.addEventListener('pointerdown', (e) => {
                if (!this.isOpen) return;
                this.isDragging = true;
                this.dragMoved = false;
                this.lastClientX = e.clientX;
                this.lastClientY = e.clientY;
                this.stageWrap.classList.add('is-grabbing');
            });

            window.addEventListener('pointermove', (e) => {
                if (!this.isDragging) return;
                const dx = e.clientX - this.lastClientX;
                const dy = e.clientY - this.lastClientY;
                if (Math.abs(dx) + Math.abs(dy) > 4) {
                    this.dragMoved = true;
                }
                this.velY = dx * 0.011;
                this.velX = dy * 0.008;
                this.userRotY += this.velY;
                this.userRotX = Math.max(-0.75, Math.min(0.75, this.userRotX + this.velX));
                this.lastClientX = e.clientX;
                this.lastClientY = e.clientY;
            }, { passive: true });

            window.addEventListener('pointerup', () => {
                if (!this.isDragging) return;
                this.isDragging = false;
                this.stageWrap.classList.remove('is-grabbing');
                if (!this.dragMoved) {
                    this.triggerCelebrationSpin();
                }
            });
        }

        window.addEventListener('resize', () => {
            if (this.isOpen) this.resizeRenderer();
        }, { passive: true });
    }

    isLiteMode() {
        return document.documentElement.classList.contains('harpa-lite');
    }

    async ensureScene() {
        if (this.isLiteMode()) {
            if (this.fallbackEl) {
                this.fallbackEl.style.display = 'flex';
            }
            if (this.canvasHost) {
                this.canvasHost.style.display = 'none';
            }
            return;
        }
        if (this.canvasHost) {
            this.canvasHost.style.display = 'flex';
        }
        if (this.initialized || this.webglFailed) return;
        try {
            await loadThree();

            const scene = new THREE.Scene();

            const width = Math.max(220, this.canvasHost.clientWidth || 320);
            const height = Math.max(220, this.canvasHost.clientHeight || 340);

            const camera = new THREE.PerspectiveCamera(36, width / height, 0.1, 40);
            camera.position.set(0, 0.06, 6.2);

            const renderer = new THREE.WebGLRenderer({
                antialias: true,
                alpha: true,
                powerPreference: 'high-performance',
            });
            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
            renderer.setSize(width, height);
            renderer.outputColorSpace = THREE.SRGBColorSpace;
            renderer.toneMapping = THREE.ACESFilmicToneMapping;
            renderer.toneMappingExposure = 1.08;

            this.canvasHost.innerHTML = '';
            this.canvasHost.appendChild(renderer.domElement);

            // Pencahayaan studio Clean Light
            const hemi = new THREE.HemisphereLight(0xffffff, 0xcbd5e1, 1.35);
            scene.add(hemi);

            const keyLight = new THREE.DirectionalLight(0xffffff, 1.85);
            keyLight.position.set(3.8, 5.2, 6.0);
            scene.add(keyLight);

            const fillLight = new THREE.DirectionalLight(0xa7f3d0, 1.15);
            fillLight.position.set(-4.5, -1.2, 4.0);
            scene.add(fillLight);

            const rimLight = new THREE.DirectionalLight(0xecfdf5, 1.35);
            rimLight.position.set(0.5, 3.2, -5.0);
            scene.add(rimLight);

            // Bangun logo 3D HARPA
            const parts = buildHarpaLogoGroup();
            scene.add(parts.orbitGroup);
            scene.add(parts.root);

            // Bayangan kontak lembut di bawah ikon
            const shadowTex = createSoftShadowTexture();
            const shadowPlane = new THREE.Mesh(
                new THREE.PlaneGeometry(2.6, 2.6),
                new THREE.MeshBasicMaterial({ map: shadowTex, transparent: true, opacity: 0.72, depthWrite: false })
            );
            shadowPlane.rotation.x = -Math.PI / 2;
            shadowPlane.position.set(0, -1.62, 0);
            scene.add(shadowPlane);

            this.scene = scene;
            this.camera = camera;
            this.renderer = renderer;
            this.logoParts = parts;
            this.shadowPlane = shadowPlane;
            this.initialized = true;

            if (this.fallbackEl) {
                this.fallbackEl.style.display = 'none';
            }
        } catch (err) {
            this.webglFailed = true;
            if (this.fallbackEl) {
                this.fallbackEl.style.display = 'flex';
            }
        }
    }

    resizeRenderer() {
        if (!this.renderer || !this.camera || !this.canvasHost) return;
        const width = Math.max(200, this.canvasHost.clientWidth);
        const height = Math.max(200, this.canvasHost.clientHeight);
        this.camera.aspect = width / height;
        this.camera.updateProjectionMatrix();
        this.renderer.setSize(width, height);
    }

    triggerCelebrationSpin() {
        this.spinBoost += Math.PI * 2;
        this.pulseBoost = 1.0;
    }

    initPresentasiReveal() {
        if (!this.panelPresentasi) return;
        const items = this.panelPresentasi.querySelectorAll('.lp-reveal');
        if (!items.length) return;

        if (this.reducedMotion || this.isLiteMode() || typeof IntersectionObserver === 'undefined') {
            items.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        if (this.lpObserver) {
            this.lpObserver.disconnect();
        }

        this.lpObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        this.lpObserver.unobserve(entry.target);
                    }
                });
            },
            {
                root: this.panelPresentasi,
                threshold: 0.12,
                rootMargin: '0px 0px -24px 0px',
            }
        );

        items.forEach((el) => {
            if (!el.classList.contains('is-visible')) {
                this.lpObserver.observe(el);
            }
        });
    }

    switchTab(tabName) {
        let validTab = 'tentang';
        if (tabName === 'struktur' && this.panelStruktur) {
            validTab = 'struktur';
        } else if (tabName === 'presentasi' && this.panelPresentasi) {
            validTab = 'presentasi';
        }
        this.activeTab = validTab;

        const isTentang = this.activeTab === 'tentang';
        const isStruktur = this.activeTab === 'struktur';
        const isPresentasi = this.activeTab === 'presentasi';

        this.tabButtons.forEach((btn) => {
            const aktif = btn.dataset.harpaTab === this.activeTab;
            btn.classList.toggle('is-active', aktif);
            btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
        });

        if (this.dialogEl) {
            this.dialogEl.classList.toggle('is-tab-struktur', isStruktur || isPresentasi);
        }
        if (this.panelTentang) {
            this.panelTentang.hidden = !isTentang;
        }
        if (this.panelStruktur) {
            this.panelStruktur.hidden = !isStruktur;
        }
        if (this.panelPresentasi) {
            this.panelPresentasi.hidden = !isPresentasi;
        }

        if (!isTentang) {
            // Hentikan loop 3D saat tab non-3D aktif agar hemat GPU
            this.stopLoop();
            if (isPresentasi && this.panelPresentasi) {
                this.panelPresentasi.scrollTop = 0;
                this.initPresentasiReveal();
            }
        } else if (this.isOpen) {
            this.ensureScene().then(() => {
                if (!this.isOpen || this.activeTab !== 'tentang') return;
                this.resizeRenderer();
                this.pulseBoost = 0.65;
                this.startLoop();
            });
        }
    }

    async open(triggerEl) {
        if (this.closeTimer) {
            clearTimeout(this.closeTimer);
            this.closeTimer = null;
        }

        this.lastTrigger = triggerEl || null;
        this.isOpen = true;
        this.switchTab('tentang');
        this.modal.hidden = false;
        this.modal.classList.remove('is-closing');
        document.body.classList.add('has-harpa-modal');

        // Reset rotasi pengguna agar animasi masuk selalu dramatis & bersih
        this.userRotY = 0;
        this.userRotX = 0;
        this.velY = 0;
        this.velX = 0;
        this.spinBoost = 0;
        this.pulseBoost = 0;

        // Paksa reflow lalu aktifkan transisi CSS
        void this.modal.offsetWidth;
        this.modal.classList.add('is-open');

        await this.ensureScene();
        if (!this.isOpen) return;

        if (this.isLiteMode()) {
            this.stopLoop();
            return;
        }

        this.resizeRenderer();

        if (this.initialized && this.logoParts) {
            this.animMode = this.reducedMotion ? 'idle' : 'enter';
            this.animStart = performance.now();
            this.clockStart = this.animStart;

            if (!this.reducedMotion) {
                // Mulai dari jauh di belakang agar ikon benar-benar "maju" ke arah layar
                this.logoParts.root.position.set(0, -0.15, -8.5);
                this.logoParts.root.scale.setScalar(0.32);
                this.logoParts.root.rotation.set(0.35, -Math.PI * 1.15, -0.18);
                this.logoParts.orbitGroup.scale.setScalar(0.2);
            } else {
                this.logoParts.root.position.set(0, 0, 0);
                this.logoParts.root.scale.setScalar(1);
                this.logoParts.root.rotation.set(0.06, 0.14, 0);
                this.logoParts.orbitGroup.scale.setScalar(1);
            }

            this.startLoop();
        }
    }

    close() {
        if (!this.isOpen) return;
        this.isOpen = false;
        this.modal.classList.remove('is-open');
        this.modal.classList.add('is-closing');
        document.body.classList.remove('has-harpa-modal');

        if (this.initialized && !this.reducedMotion) {
            this.animMode = 'exit';
            this.animStart = performance.now();
        }

        this.closeTimer = setTimeout(() => {
            this.stopLoop();
            this.modal.hidden = true;
            this.modal.classList.remove('is-closing');
            if (this.lastTrigger && typeof this.lastTrigger.focus === 'function') {
                this.lastTrigger.focus({ preventScroll: true });
            }
        }, 260);
    }

    startLoop() {
        if (this.rafId !== null) return;
        const tick = (now) => {
            this.rafId = requestAnimationFrame(tick);
            this.renderFrame(now);
        };
        this.rafId = requestAnimationFrame(tick);
    }

    stopLoop() {
        if (this.rafId !== null) {
            cancelAnimationFrame(this.rafId);
            this.rafId = null;
        }
    }

    renderFrame(now) {
        if (!this.renderer || !this.scene || !this.camera || !this.logoParts) return;

        const { root, arrowGroup, orbitGroup, ring1, ring2, nodes } = this.logoParts;
        const elapsedSec = (now - this.clockStart) / 1000;

        // Inersia drag
        if (!this.isDragging) {
            this.velY *= 0.92;
            this.velX *= 0.92;
            this.userRotY += this.velY;
            this.userRotX = Math.max(-0.75, Math.min(0.75, this.userRotX + this.velX));
        }

        // Peluruhan spin klik & denyut maju
        if (Math.abs(this.spinBoost) > 0.002) {
            const step = this.spinBoost * 0.11;
            this.userRotY += step;
            this.spinBoost -= step;
        }
        if (this.pulseBoost > 0.002) {
            this.pulseBoost *= 0.90;
        } else {
            this.pulseBoost = 0;
        }

        const floatY = this.reducedMotion ? 0 : Math.sin(elapsedSec * 1.9) * 0.09;
        const targetParallaxY = this.pointerX * 0.26;
        const targetParallaxX = this.pointerY * 0.18;

        if (this.animMode === 'enter') {
            const rawT = Math.min(1, (now - this.animStart) / 760);
            const spring = easeOutBack(rawT);
            const smooth = easeOutCubic(rawT);

            // Ikon melaju maju dari z = -8.5 menuju z = 0 (sedikit overshoot maju ke +0.5 lalu menetap di 0)
            root.position.z = -8.5 + 8.5 * spring;
            root.position.y = -0.15 * (1 - smooth) + floatY * smooth;
            root.scale.setScalar(0.32 + 0.68 * spring);

            root.rotation.y = -Math.PI * 1.15 * (1 - smooth) + (0.14 + targetParallaxY) * smooth;
            root.rotation.x = 0.35 * (1 - smooth) + (0.04 + targetParallaxX) * smooth;
            root.rotation.z = -0.18 * (1 - smooth);

            // Panah sedikit melompat keluar lalu menempel mantap
            arrowGroup.position.z = Math.sin(rawT * Math.PI) * 0.22;

            // Orbit mekar mengikuti ikon
            orbitGroup.scale.setScalar(0.2 + 0.8 * spring);

            if (rawT >= 1) {
                this.animMode = 'idle';
                arrowGroup.position.z = 0;
            }
        } else if (this.animMode === 'exit') {
            const rawT = Math.min(1, (now - this.animStart) / 240);
            const ease = easeOutCubic(rawT);
            root.position.z = -5.0 * ease;
            root.scale.setScalar(Math.max(0.2, 1 - 0.55 * ease));
            root.rotation.y += 0.09;
            orbitGroup.scale.setScalar(Math.max(0.2, 1 - 0.6 * ease));
        } else {
            // Mode diam interaktif: melayang halus + merespons pointer + drag + klik pulse
            const targetZ = this.pulseBoost * 0.55;
            root.position.z += (targetZ - root.position.z) * 0.16;
            root.position.y += (floatY - root.position.y) * 0.14;
            const targetScale = 1 + this.pulseBoost * 0.08;
            root.scale.x += (targetScale - root.scale.x) * 0.16;
            root.scale.y = root.scale.x;
            root.scale.z = root.scale.x;

            const idleBreath = this.reducedMotion ? 0 : Math.sin(elapsedSec * 0.85) * 0.14;
            const desiredRotY = 0.14 + idleBreath + targetParallaxY + this.userRotY;
            const desiredRotX = 0.04 + targetParallaxX + this.userRotX;

            root.rotation.y += (desiredRotY - root.rotation.y) * 0.12;
            root.rotation.x += (desiredRotX - root.rotation.x) * 0.12;
            root.rotation.z += (0 - root.rotation.z) * 0.12;
            arrowGroup.position.z = this.pulseBoost * 0.14;
        }

        // Gerak cincin orbit & titik data
        if (!this.reducedMotion) {
            ring1.rotation.z = elapsedSec * 0.22;
            ring2.rotation.z = -elapsedSec * 0.17;
            nodes.forEach((node) => {
                const d = node.userData;
                const a = d.angle + elapsedSec * d.speed;
                const x = Math.cos(a) * d.radius;
                const y = Math.sin(a) * d.radius;
                // Proyeksikan ke bidang miring cincin
                const v = new THREE.Vector3(x, y, 0);
                v.applyEuler(new THREE.Euler(d.tiltX, d.tiltY, 0));
                v.y += Math.sin(elapsedSec * 2 + d.phase) * 0.04;
                node.position.copy(v);
            });
        }

        // Bayangan lembut ikut skala ketinggian ikon
        if (this.shadowPlane) {
            const s = Math.max(0.4, (1.0 - floatY * 0.8) * root.scale.x);
            this.shadowPlane.scale.set(s, s, 1);
            this.shadowPlane.material.opacity = Math.max(0, 0.72 * root.scale.x);
        }

        this.renderer.render(this.scene, this.camera);
    }
}

function initHarpaAbout3D() {
    const modalEl = document.getElementById('harpa-about-modal');
    if (!modalEl) return;
    new HarpaAbout3DController(modalEl);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHarpaAbout3D);
} else {
    initHarpaAbout3D();
}
