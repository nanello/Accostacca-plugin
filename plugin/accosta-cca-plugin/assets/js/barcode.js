(function () {
    'use strict';
    window.GPBarcode = function (target, code) {
        const patterns = window.GP_BARCODE_PATTERNS;
        if (!patterns || !/^[A-Z0-9-]+$/.test(code)) {
            target.textContent = code;
            return;
        }
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');
        let x = 10;
        for (const char of '*' + code + '*') {
            Array.from(patterns[char]).forEach((width, i) => {
                const w = width === 'w' ? 2 : 1;
                if (i % 2 === 0) {
                    const rect = document.createElementNS(ns, 'rect');
                    rect.setAttribute('x', x); rect.setAttribute('y', 10);
                    rect.setAttribute('width', w); rect.setAttribute('height', 65);
                    svg.appendChild(rect);
                }
                x += w;
            });
            x++;
        }
        svg.setAttribute('viewBox', `0 0 ${x + 10} 85`);
        svg.setAttribute('role', 'img'); svg.setAttribute('aria-label', code);
        svg.style.cssText = 'display:block;width:100%;max-width:560px;margin:auto;background:white;fill:black';
        target.replaceChildren(svg);
    };
}());
