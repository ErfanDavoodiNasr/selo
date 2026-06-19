export function generateStrongPassword() {
    const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    const lower = 'abcdefghijkmnopqrstuvwxyz';
    const digits = '23456789';
    const symbols = '!@#$%^&*_-+=?';
    const all = upper + lower + digits + symbols;
    const bytes = new Uint32Array(18);
    crypto.getRandomValues(bytes);
    const chars = [
        upper[bytes[0] % upper.length],
        lower[bytes[1] % lower.length],
        digits[bytes[2] % digits.length],
        symbols[bytes[3] % symbols.length],
        ...Array.from(bytes.slice(4), (value) => all[value % all.length]),
    ];
    for (let i = chars.length - 1; i > 0; i--) {
        const j = bytes[i % bytes.length] % (i + 1);
        [chars[i], chars[j]] = [chars[j], chars[i]];
    }
    return chars.join('');
}
