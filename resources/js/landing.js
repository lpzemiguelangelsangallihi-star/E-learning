/** Interacciones de la portada y de Sabio. */
document.addEventListener('DOMContentLoaded', () => {
    const hero = document.getElementById('inicio');
    if (!hero) return;
    const root = document.documentElement;
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;

    const phrase = hero.querySelector('[data-landing-phrase]');
    if (phrase && !still) {
        const phrases = [phrase.textContent, 'a tu propio ritmo', 'con la ayuda de Sabio'];
        let index = 0;
        let length = phrases[index].length;
        let erasing = true;

        phrase.classList.add('lp-typing');

        const tick = () => {
            length += erasing ? -1 : 1;
            phrase.textContent = phrases[index].slice(0, length);

            if (erasing && length === 0) {
                index = (index + 1) % phrases.length;
                erasing = false;
                setTimeout(tick, 350);
            } else if (!erasing && length === phrases[index].length) {
                erasing = true;
                setTimeout(tick, 1900);
            } else {
                setTimeout(tick, erasing ? 28 : 60);
            }
        };

        setTimeout(tick, 2300);
    }

    /* Progreso del hero, barra y encabezado */
    const bar = Object.assign(document.createElement('div'), { className: 'lp-progress' });
    document.body.prepend(bar);
    const header = document.querySelector('header.fixed');
    const onScroll = () => {
        const max = root.scrollHeight - innerHeight;
        bar.style.transform = `scaleX(${max > 0 ? scrollY / max : 0})`;
        hero.style.setProperty('--p', Math.min(scrollY / hero.offsetHeight, 1).toFixed(3));
        header?.classList.toggle('is-scrolled', scrollY > 10);
    };
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    /* Iluminación de tarjetas y menú activo */
    document.querySelectorAll(':is(#caracteristicas, #materias, #roles) .grid > *').forEach((card) => card.addEventListener('pointermove', (e) => {
        const r = card.getBoundingClientRect();
        card.style.setProperty('--mx', `${e.clientX - r.left}px`);
        card.style.setProperty('--my', `${e.clientY - r.top}px`);
    }));
    const links = [...document.querySelectorAll('header nav a[href*="#"]')];
    const spy = new IntersectionObserver((es) => es.forEach((e) => {
        if (e.isIntersecting) links.forEach((a) => a.classList.toggle('is-active', a.getAttribute('href').endsWith('#' + e.target.id)));
    }), { rootMargin: '-45% 0px -50% 0px' });
    document.querySelectorAll('section[id]').forEach((s) => spy.observe(s));

    /* Figuritas flotantes */
    const figs = [['fa-atom', 6, 26, 46, 24], ['fa-calculator', 84, 24, 50, 18], ['π', 14, 62, 52, 30], ['fa-flask', 78, 58, 52, 20, 1], ['fa-lightbulb', 92, 40, 46, 26, 1], ['E=mc²', 3, 44, 72, 18]];
    const els = figs.map(([c, l, t, s, d, gold], i) => {
        const el = document.createElement('div');
        el.className = 'lp-fig' + (gold ? ' is-gold' : '');
        el.dataset.depth = d;
        el.style.cssText = `left:${l}%;top:${t}%`;
        const inner = document.createElement('div');
        inner.style.cssText = `width:${s}px;height:${s}px;font-size:${Math.round(s * .38)}px;--d:${i * .5}s;--dur:${6 + (i % 4)}s;--r0:${i % 2 ? 6 : -8}deg;--r1:${i % 2 ? -6 : 8}deg`;
        inner.innerHTML = c.startsWith('fa-') ? `<i class="fa-solid ${c}"></i>` : `<span>${c}</span>`;
        el.append(inner);
        return el;
    });
    hero.prepend(...els);
    if (!still) hero.addEventListener('pointermove', (e) => {
        const r = hero.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
        els.forEach((el) => { const d = +el.dataset.depth; el.style.transform = `translate(${-x * d}px, ${-y * d}px)`; });
    });

    /* Sabio: ojos que siguen el cursor y habla al hacer clic */
    const sabio = document.querySelector('[data-sabio]');
    if (!sabio) return;
    sabio.hidden = false;
    const eyes = [...sabio.querySelectorAll('[data-eye]')];
    addEventListener('pointermove', (e) => eyes.forEach((eye) => {
        const r = eye.getBoundingClientRect(), dx = e.clientX - (r.left + r.width / 2), dy = e.clientY - (r.top + r.height / 2);
        const d = Math.hypot(dx, dy) || 1, f = Math.min(d / 120, 1) * 7;
        eye.querySelectorAll('[data-pupil],[data-pupil-shine]').forEach((el) => { el.style.transform = `translate(${dx / d * f}px, ${dy / d * f}px)`; });
    }), { passive: true });
    const out = sabio.querySelector('[data-sabio-text]');
    let token = 0;
    const say = (msg) => {
        const id = ++token;
        if (still) { out.textContent = msg; return; }
        out.textContent = '';
        let i = 0;
        (function next() { if (id !== token) return; out.textContent = msg.slice(0, ++i); if (i < msg.length) setTimeout(next, 28); })();
    };
    const lines = ['¿Listo para aprender algo nuevo?', 'Matemáticas, física, química… ¡tú eliges!', 'Tu progreso se guarda siempre.', '¡Cada día cuenta! Sigue tu racha.'];
    let k = 0;
    sabio.querySelector('button').addEventListener('click', () => {
        sabio.classList.remove('is-hop'); void sabio.offsetWidth; sabio.classList.add('is-hop');
        say(lines[k++ % lines.length]);
    });
});
