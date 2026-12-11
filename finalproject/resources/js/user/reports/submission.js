// Retain only a digest and a random key while the outcome of a submission is uncertain.
const pending = new Map();

function randomKey() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

export async function prepareSubmission(kind, data) {
    if (!crypto.subtle) {
        const fields = Array.from(data);
        const previous = pending.get(kind);
        const same = previous && fields.length === previous.fields.length && fields.every(
            ([name, value], i) => previous.fields[i][0] === name && previous.fields[i][1] === value
        );
        const key = same ? previous.key : randomKey();
        pending.set(kind, { key, fields });
        data.set('submission_key', key);
        return () => pending.delete(kind);
    }
    const parts = [];
    for (const [name, value] of data) {
        const content = value instanceof File
            ? Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256', await value.arrayBuffer())))
            : value;
        parts.push([name, content]);
    }
    const input = new TextEncoder().encode(JSON.stringify(parts));
    const digest = Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256', input))).join('.');
    const storageKey = 'pending-report-' + kind;
    let receipt = pending.get(kind);
    try { receipt = JSON.parse(sessionStorage.getItem(storageKey)) ?? receipt; } catch {}
    if (receipt?.digest !== digest) receipt = { digest, key: randomKey() };
    pending.set(kind, receipt);
    try { sessionStorage.setItem(storageKey, JSON.stringify(receipt)); } catch {}
    data.set('submission_key', receipt.key);
    return () => {
        pending.delete(kind);
        try { sessionStorage.removeItem(storageKey); } catch {}
    };
}
