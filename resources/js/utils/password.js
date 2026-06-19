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
    return chars.sort(() => crypto.getRandomValues(new Uint32Array(1))[0] - 2147483648).join('');
}
