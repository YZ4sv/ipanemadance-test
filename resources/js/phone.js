export const PHONE_PATTERN = /^\+7\d{10}$/;

export function normalizePhoneInput(value) {
    const raw = String(value ?? '');
    const digits = raw.replace(/\D+/g, '');

    if (digits.startsWith('8') && digits.length <= 11) {
        return `+7${digits.slice(1, 11)}`;
    }

    if (digits.startsWith('7')) {
        return `+${digits.slice(0, 11)}`;
    }

    if (digits.length === 0) {
        return raw.startsWith('+') ? '+' : '';
    }

    return `+7${digits.slice(0, 10)}`;
}

export function isValidPhone(value) {
    return PHONE_PATTERN.test(String(value ?? ''));
}

export const PHONE_HINT = 'Введите телефон в формате +7XXXXXXXXXX';
