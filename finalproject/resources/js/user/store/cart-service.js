import api from '../api';

export const signedIn = () => Boolean(sessionStorage.getItem('user_token'));
export function requireUser() {
    if (signedIn()) return true;
    location.assign('/login');
    return false;
}

export const cartEvents = new EventTarget();
let current, pending, mutation, version = 0;
export const snapshot = () => current;
function publish(cart) {
    current = cart;
    cartEvents.dispatchEvent(new Event('change'));
}
export async function loadCart(force = false) {
    if (mutation) return mutation;
    if (pending) return pending;
    if (!force && current) return current;
    const start = version;
    pending = api.get('/cart').then(async ({data}) => {
        if (start === version) publish(data.data);
        else if (mutation) return mutation;
        return current;
    }).finally(() => { pending = null; });
    return pending;
}
export async function loadCount() {
    const start = version;
    const {data} = await api.get('/cart/count');
    return start === version ? data.data.total_quantity : current?.total_quantity;
}
export function changeCart(method, path, data) {
    if (mutation) throw new Error('busy');
    version++;
    mutation = api.request({method, url: '/cart/' + path, data}).then(response => {
        publish(response.data.data);
        return current;
    }).finally(() => { mutation = null; });
    return mutation;
}
export function resetCart(count) {
    version++;
    current = undefined;
    cartEvents.dispatchEvent(new CustomEvent('change', {detail: count}));
}
