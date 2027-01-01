document.querySelectorAll('[data-cart-variants]').forEach((form) => {
    const variants = JSON.parse(form.dataset.cartVariants);
    const size = form.querySelector('[data-cart-size]');
    const color = form.querySelector('[data-cart-color]');
    const variantInput = form.elements.variant_id;
    const quantity = form.elements.quantity;
    const hint = form.querySelector('[data-cart-hint]');
    const update = form.querySelector('[data-cart-update]');
    const currentId = variantInput.value;
    const retry = variants.find((variant) => String(variant.id) === form.dataset.retryVariant);

    function showSelection() {
        const selected = variants.find((variant) => variant.size === size.value && variant.color === color.value);
        variantInput.value = selected?.id ?? '';
        update.disabled = !selected;

        if (!selected) {
            hint.textContent = 'Hãy chọn màu cho size này.';
            return;
        }

        const inOtherRow = String(selected.id) === currentId ? 0 : selected.inCart;
        const requested = quantity.valueAsNumber + inOtherRow;
        const stock = selected.available > 0 ? `Có thể đặt ${selected.available} chiếc.` : 'Hiện hết hàng.';
        const merge = inOtherRow > 0 ? ` Giỏ đã có ${inOtherRow} chiếc cùng size và màu. Cập nhật sẽ gộp hai dòng.` : '';
        const shortage = requested > selected.available && selected.available > 0 ? ' Số lượng đã chọn vượt tồn khả dụng.' : '';

        hint.textContent = stock + merge + shortage;
    }

    function showColors(preferredColor) {
        const choices = variants.filter((variant) => variant.size === size.value);
        color.replaceChildren(new Option('Chọn màu', ''));
        color.options[0].disabled = true;
        choices.forEach((variant) => {
            const label = variant.available > 0 ? variant.color : `${variant.color} (hết hàng)`;
            color.add(new Option(label, variant.color));
        });
        color.value = choices.some((variant) => variant.color === preferredColor)
            ? preferredColor
            : '';
        showSelection();
    }

    if (retry) {
        size.value = retry.size;
    }
    showColors(retry?.color ?? color.value);
    size.disabled = false;
    color.disabled = false;
    size.addEventListener('change', () => showColors(color.value));
    color.addEventListener('change', showSelection);
    quantity.addEventListener('input', showSelection);
});
