(function () {
    const section = document.querySelector('.buy-kit-section');
    if (!section) return;

    const chipsWrap = section.querySelector('#main-sizes');
    const totalEl   = section.querySelector('#kit-total-price');
    const buyBtn    = section.querySelector('#kit-buy-btn');
    const mainPrice = section.querySelector('.kit-main-price');

    const parsePrice = s => parseFloat(String(s).replace(/[^\d,.]/g, '').replace(',', '.')) || 0;
    const fmt        = n => n.toLocaleString('ru-RU');

    function getSelectedMain() {
        if (!chipsWrap) {
            const p = section.querySelector('.kit-main-product');
            return p ? { id: p.dataset.id, price: parsePrice(mainPrice?.textContent) } : null;
        }
        const chip = chipsWrap.querySelector('.size-chip.active');
        return chip
            ? { id: chip.dataset.id, size: chip.dataset.size, price: parsePrice(chip.dataset.price) }
            : null;
    }

    function recalc() {
        let total = 0;
        const main = getSelectedMain();
        if (main) total += main.price;
        section.querySelectorAll('.kit-accessory-item:not(.removed)').forEach(el => {
            total += parsePrice(el.dataset.price);
        });
        if (totalEl) totalEl.textContent = fmt(total) + ' руб.';
    }

    if (chipsWrap) {
        chipsWrap.addEventListener('click', e => {
            const chip = e.target.closest('.size-chip');
            if (!chip || chip.disabled) return;
            chipsWrap.querySelectorAll('.size-chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            if (mainPrice) mainPrice.textContent = fmt(parsePrice(chip.dataset.price));
            recalc();
        });
    }

    section.querySelectorAll('.kit-remove-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const item = btn.closest('.kit-accessory-item');
            item.classList.add('removed');
            setTimeout(() => item.remove(), 250);
            recalc();
        });
    });

    if (buyBtn) {
        buyBtn.addEventListener('click', async () => {
            const main = getSelectedMain();
            if (!main) return;

            const accIds = [...section.querySelectorAll('.kit-accessory-item:not(.removed)')]
                .map(el => el.dataset.id);

            buyBtn.disabled = true;
            const txt = buyBtn.querySelector('.kit-buy-text');
            if (txt) txt.textContent = 'Добавляем…';

            try {
                const res = await fetch('/unipro-kit.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-UNIPRO-Kit': '1',
                    },
                    body: JSON.stringify({ ids: [main.id, ...accIds] }),
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Ошибка набора');

                for (const item of data.items) {
                    if (typeof window.uniproAddToCart === 'function') {
                        await window.uniproAddToCart(item.id);
                    } else {
                        await fetch(data.cart.url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                [data.cart.header]: '1',
                            },
                            body: JSON.stringify({ action: 'add', id: item.id }),
                        });
                    }
                }

                if (txt) txt.textContent = `Добавлено ✓ (${data.items.length} шт)`;
            } catch (e) {
                console.error('Kit add error', e);
                if (txt) txt.textContent = 'Ошибка';
            } finally {
                setTimeout(() => {
                    buyBtn.disabled = false;
                    if (txt) txt.textContent = 'Купить набор';
                }, 1800);
            }
        });
    }

    recalc();
})();