/* Al Nassim — interactions du site public (sans dépendance de build). */
(function () {
    'use strict';

    const $ = (sel, ctx = document) => ctx.querySelector(sel);
    const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
    const csrfFavori = document.querySelector('meta[name="csrf-favori"]')?.content;
    const iso = (d) => d ? `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}` : '';
    const dh = (n) => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(Math.round(n)) + ' DH';
    const fp = window.flatpickr;
    if (fp && fp.l10ns && fp.l10ns.fr) { fp.localize(fp.l10ns.fr); }

    /* ---------- Carrousels des cartes logement */
    $$('.listing-card').forEach((card) => {
        const slides = $('.slides', card);
        if (!slides) return;
        const dots = $$('.dots span', card);
        const update = () => {
            const i = Math.round(slides.scrollLeft / slides.clientWidth);
            dots.forEach((d, k) => d.classList.toggle('on', k === i));
        };
        slides.addEventListener('scroll', () => requestAnimationFrame(update), { passive: true });
        $$('.nav-arrow', card).forEach((btn) => btn.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            slides.scrollBy({ left: (btn.classList.contains('next') ? 1 : -1) * slides.clientWidth });
        }));
    });

    /* ---------- Favoris */
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-favori]');
        if (!btn) return;
        e.preventDefault(); e.stopPropagation();
        try {
            const res = await fetch(btn.dataset.url, { method: 'POST', headers: { 'X-CSRF-Token': csrfFavori || '', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (res.status === 401 && data.url) { window.location.href = data.url; return; }
            if (!res.ok) throw new Error(data.erreur || 'erreur');
            $$(`[data-favori="${btn.dataset.favori}"]`).forEach((b) => {
                const icon = $('i', b);
                icon.className = data.favori ? 'bi bi-heart-fill' : 'bi bi-heart';
                b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop');
                b.setAttribute('aria-pressed', data.favori ? 'true' : 'false');
                const label = $('.label', b); if (label) label.textContent = data.favori ? 'Enregistré' : 'Enregistrer';
            });
            const counter = $('#favoris-count');
            if (counter) { counter.textContent = data.total; counter.hidden = data.total === 0; }
            if (!data.favori && btn.closest('[data-favori-page]')) { btn.closest('.col').remove(); }
        } catch (err) {
            console.error(err);
        }
    });

    /* ---------- Stepper voyageurs */
    $$('[data-stepper]').forEach((wrap) => {
        const input = $('input', wrap);
        const out = $('output', wrap);
        const min = +input.min || 1, max = +input.max || 30;
        const sync = () => {
            out.textContent = input.value;
            $('[data-dec]', wrap).disabled = +input.value <= min;
            $('[data-inc]', wrap).disabled = +input.value >= max;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };
        $('[data-dec]', wrap).addEventListener('click', () => { input.value = Math.max(min, +input.value - 1); sync(); });
        $('[data-inc]', wrap).addEventListener('click', () => { input.value = Math.min(max, +input.value + 1); sync(); });
        sync();
    });
    $$('[data-voyageurs-label]').forEach((label) => {
        const input = document.getElementById(label.dataset.voyageursLabel);
        const upd = () => { const n = +input.value; label.textContent = n + (n > 1 ? ' voyageurs' : ' voyageur'); };
        input?.addEventListener('change', upd); if (input) upd();
    });
    $$('.dropdown-menu[data-keep-open]').forEach((m) => m.addEventListener('click', (e) => e.stopPropagation()));

    /* ---------- Sélecteur de dates de la barre de recherche */
    $$('[data-search-dates]').forEach((form) => {
        if (!fp) return;
        const a = $('input[name="arrivee"]', form), d = $('input[name="depart"]', form);
        const showA = $('[data-show="arrivee"]', form), showD = $('[data-show="depart"]', form);
        const fmt = (s) => s ? new Date(s + 'T00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }) : '';
        const render = () => { showA.value = fmt(a.value); showD.value = fmt(d.value); };
        const picker = fp(showA, {
            mode: 'range', minDate: 'today', showMonths: window.innerWidth > 768 ? 2 : 1, disableMobile: true,
            defaultDate: a.value && d.value ? [a.value, d.value] : null,
            positionElement: showA.closest('.field'),
            onChange(sel) { a.value = iso(sel[0]); d.value = sel[1] ? iso(sel[1]) : ''; render(); },
            onClose(sel) { if (sel.length === 1) { a.value = d.value = ''; render(); } },
        });
        showD.addEventListener('click', () => picker.open());
        $$('.field', form).forEach((f) => f.addEventListener('click', (e) => { if (f.contains(showA) || f.contains(showD)) { if (e.target !== showA) picker.open(); } }));
        render();
    });

    /* ---------- Réservation : calendrier + calcul du prix */
    const booking = $('#booking');
    if (booking && fp) {
        const cfg = JSON.parse(booking.dataset.config);
        const a = $('input[name="arrivee"]', booking), d = $('input[name="depart"]', booking);
        const showA = $('#show-arrivee'), showD = $('#show-depart');
        const lines = $('#price-lines'), btn = $('#btn-reserver'), hint = $('#booking-hint');
        const fmt = (s) => s ? new Date(s + 'T00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '';
        const disable = cfg.reserve.map((p) => ({ from: p.from, to: p.to }));

        const overlaps = (start, end) => cfg.reserve.some((p) => {
            const f = new Date(p.from + 'T00:00'), t = new Date(p.to + 'T00:00');
            return start <= t && end > f;
        });

        const compute = () => {
            showA.value = fmt(a.value); showD.value = fmt(d.value);
            if (!a.value || !d.value) {
                lines.hidden = true; btn.disabled = false; btn.textContent = 'Vérifier la disponibilité';
                btn.dataset.mode = 'dates'; hint.textContent = 'Aucun montant ne vous sera débité pour le moment';
                return;
            }
            const nuits = Math.round((new Date(d.value) - new Date(a.value)) / 86400000);
            const sous = cfg.prix * nuits;
            const taux = nuits >= 28 ? cfg.bareme.mois : (nuits >= 7 ? cfg.bareme.semaine : 0);
            const reduc = sous * taux;
            const service = (sous - reduc) * cfg.bareme.service;
            const total = sous - reduc + cfg.menage + service;
            lines.innerHTML = `
                <div><span class="u">${dh(cfg.prix)} x ${nuits} nuit${nuits > 1 ? 's' : ''}</span><span>${dh(sous)}</span></div>
                ${reduc > 0 ? `<div class="discount"><span>Réduction ${nuits >= 28 ? 'au mois' : 'à la semaine'} (-${Math.round(taux * 100)} %)</span><span>-${dh(reduc)}</span></div>` : ''}
                ${cfg.menage > 0 ? `<div><span class="u">Frais de ménage</span><span>${dh(cfg.menage)}</span></div>` : ''}
                <div><span class="u">Frais de service Al Nassim</span><span>${dh(service)}</span></div>
                <div class="total"><span>Total</span><span>${dh(total)}</span></div>`;
            lines.hidden = false;
            btn.dataset.mode = 'submit';
            btn.textContent = cfg.instantane ? 'Réserver' : 'Demander à réserver';
            hint.textContent = nuits > cfg.bareme.nuitsMax ? `Séjour limité à ${cfg.bareme.nuitsMax} nuits` : 'Aucun montant ne vous sera débité pour le moment';
            btn.disabled = nuits > cfg.bareme.nuitsMax;
        };

        const picker = fp(showA, {
            mode: 'range', minDate: 'today', showMonths: window.innerWidth > 992 ? 2 : 1, disableMobile: true, disable,
            positionElement: $('.booking-grid', booking), defaultDate: a.value && d.value ? [a.value, d.value] : null,
            onChange(sel, _s, inst) {
                if (sel.length === 2 && overlaps(sel[0], sel[1])) {
                    inst.clear(); a.value = d.value = '';
                    hint.textContent = 'Cette période contient des nuits déjà réservées.';
                    compute(); hint.textContent = 'Cette période contient des nuits déjà réservées.';
                    return;
                }
                a.value = iso(sel[0]); d.value = sel[1] ? iso(sel[1]) : '';
                if (sel.length === 2) compute();
            },
            onClose(sel) { if (sel.length < 2) { a.value = d.value = ''; compute(); } },
        });
        showD.addEventListener('click', () => picker.open());
        btn.addEventListener('click', (e) => {
            if (btn.dataset.mode !== 'submit') { e.preventDefault(); picker.open(); }
        });
        // Dates pré-remplies mais indisponibles : on les retire.
        if (a.value && d.value && overlaps(new Date(a.value + 'T00:00'), new Date(d.value + 'T00:00'))) { a.value = d.value = ''; picker.clear(); }
        compute();

        $$('[data-open-calendar]').forEach((el) => el.addEventListener('click', (e) => {
            e.preventDefault(); booking.scrollIntoView({ behavior: 'smooth', block: 'center' }); setTimeout(() => picker.open(), 350);
        }));
    }

    /* ---------- Cartes (Leaflet / OpenStreetMap) */
    const L = window.L;
    const tiles = (map) => L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>', maxZoom: 19,
    }).addTo(map);

    const mapResultats = $('#map-resultats');
    if (L && mapResultats) {
        const points = JSON.parse(mapResultats.dataset.points || '[]');
        const map = L.map(mapResultats, { scrollWheelZoom: true, zoomControl: true });
        tiles(map);
        const markers = [];
        points.forEach((p) => {
            const m = L.marker([p.lat, p.lng], {
                icon: L.divIcon({ className: 'leaflet-div-icon no-bg', html: `<span class="price-marker">${dh(p.prix)}</span>`, iconSize: null }),
            }).addTo(map);
            m.bindPopup(`<a href="${p.url}" class="map-popup d-block text-reset">${p.photo ? `<img src="${p.photo}" alt="">` : ''}
                <div class="p"><div class="fw-bold">${p.titre.replace(/</g, '&lt;')}</div><div class="text-muted">${p.type} · ${p.ville}</div>
                <div class="mt-1"><b>${dh(p.prix)}</b> / nuit ${p.note ? `· <i class="bi bi-star-fill"></i> ${p.note.toFixed(2).replace('.', ',')}` : ''}</div></div></a>`, { closeButton: false });
            markers.push(m);
        });
        if (markers.length) {
            map.fitBounds(L.featureGroup(markers).getBounds().pad(0.15), { maxZoom: 13 });
        } else {
            map.setView([31.8, -7.1], 5);
        }
        // Survol d'une carte = mise en avant du prix sur la carte.
        $$('[data-map-index]').forEach((el) => {
            const m = markers[+el.dataset.mapIndex];
            if (!m) return;
            el.addEventListener('mouseenter', () => m.getElement()?.querySelector('.price-marker')?.classList.add('on'));
            el.addEventListener('mouseleave', () => m.getElement()?.querySelector('.price-marker')?.classList.remove('on'));
        });
        const toggle = $('#toggle-map');
        toggle?.addEventListener('click', () => {
            const col = $('#map-wrapper');
            col.classList.toggle('d-none');
            toggle.innerHTML = col.classList.contains('d-none') ? '<i class="bi bi-map"></i> Afficher la carte' : '<i class="bi bi-list-ul"></i> Afficher la liste';
            if (!col.classList.contains('d-none')) { setTimeout(() => map.invalidateSize(), 50); col.scrollIntoView({ behavior: 'smooth' }); }
        });
    }

    $$('[data-map-point]').forEach((el) => {
        if (!L) return;
        const [lat, lng] = el.dataset.mapPoint.split(',').map(Number);
        const map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], +(el.dataset.zoom || 14));
        tiles(map);
        if (el.dataset.exact) {
            L.marker([lat, lng]).addTo(map);
        } else {
            L.circle([lat, lng], { radius: 450, color: '#E0393E', fillColor: '#E0393E', fillOpacity: .15, weight: 2 }).addTo(map);
            L.marker([lat, lng], { icon: L.divIcon({ className: 'leaflet-div-icon no-bg', html: '<span class="brand-mark" style="width:44px;height:44px;transform:translate(-50%,-50%)"><i class="bi bi-house-heart-fill"></i></span>', iconSize: null }) }).addTo(map);
        }
    });

    /* ---------- Galerie plein écran */
    $$('[data-lightbox]').forEach((el) => el.addEventListener('click', (e) => {
        e.preventDefault();
        const modalEl = $('#lightbox');
        if (!modalEl || !window.bootstrap) return;
        const carousel = window.bootstrap.Carousel.getOrCreateInstance($('#lightbox-carousel', modalEl));
        carousel.to(+el.dataset.lightbox || 0);
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }));

    /* ---------- Partage */
    $$('[data-share]').forEach((btn) => btn.addEventListener('click', async () => {
        const data = { title: document.title, url: window.location.href.split('?')[0] };
        try {
            if (navigator.share) { await navigator.share(data); return; }
            await navigator.clipboard.writeText(data.url);
            const old = btn.innerHTML; btn.innerHTML = '<i class="bi bi-check2"></i> Lien copié';
            setTimeout(() => { btn.innerHTML = old; }, 1800);
        } catch (_) { /* partage annulé */ }
    }));

    /* ---------- Filtres : envoi automatique du tri */
    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));

    /* ---------- Flash : disparition automatique */
    $$('.flash-stack .alert').forEach((al) => setTimeout(() => window.bootstrap?.Alert.getOrCreateInstance(al).close(), 6000));

    /* ---------- Apparition au défilement */
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => entries.forEach((en) => {
            if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
        }), { threshold: .12 });
        $$('.reveal').forEach((el) => io.observe(el));
    } else {
        $$('.reveal').forEach((el) => el.classList.add('in'));
    }
})();
