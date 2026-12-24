import { createIcons, ShoppingCart, Check, LoaderCircle } from 'lucide';
import { el, storeText as t } from './components';
import { fly } from './landing-motion';

function labelButton(button, state) {
    button.dataset.state = state;
    button.setAttribute('aria-busy', String(state === 'pending'));
    const icon = el('i');
    icon.dataset.lucide = state === 'pending' ? 'loader-circle' : state === 'added' ? 'check' : 'shopping-cart';
    const caption = state === 'pending' ? t('جارٍ الإضافة…', 'Adding…')
        : state === 'added' ? t('تمت الإضافة للسلة', 'Added to Cart')
        : t('أضف إلى السلة', 'Add to Cart');
    button.replaceChildren(icon, caption);
    createIcons({root: button, icons: {ShoppingCart, Check, LoaderCircle}, attrs: {'aria-hidden': 'true'}});
}

// Keep duplicate product controls in sync while the existing cart request runs.
export function createCartFeedback(root, onChange = () => {}) {
    const pending = new Set();

    function prepare(button, product) {
        button.dataset.product = String(product.id);
        button.dataset.available = String(!button.disabled);
        button.disabled ||= pending.has(String(product.id));
        button.setAttribute('aria-live', 'polite');
        labelButton(button, 'idle');
    }

    function onState(button, state) {
        const id = button.dataset.product;
        clearTimeout(button.restore);
        const busy = state === 'pending';
        if (busy) pending.add(id);
        else pending.delete(id);
        for (const other of root.querySelectorAll('[data-product]')) {
            if (other.dataset.product === id) other.disabled = busy || other.dataset.available === 'false';
        }
        labelButton(button, state);
        onChange(button, state);
        if (state === 'added') {
            fly(button);
            button.restore = setTimeout(() => labelButton(button, 'idle'), 1800);
        }
    }

    return {prepare, onState, isPending: product => pending.has(String(product.id))};
}
