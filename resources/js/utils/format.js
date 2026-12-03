const moneyFormatter = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
    minimumFractionDigits: 2,
});

export const formatMoney = (value, currency = 'MXN') => {
    const amount = Number(value ?? 0);

    if (Number.isNaN(amount)) {
        return '—';
    }

    if (currency && currency !== 'MXN') {
        return new Intl.NumberFormat('es-MX', {
            style: 'currency',
            currency,
            minimumFractionDigits: 2,
        }).format(amount);
    }

    return moneyFormatter.format(amount);
};

export const formatNumber = (value, decimals = 0) => {
    const amount = Number(value ?? 0);

    if (Number.isNaN(amount)) {
        return '—';
    }

    return new Intl.NumberFormat('es-MX', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(amount);
};

export const formatDate = (value, options = {}) => {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-MX', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        ...options,
    }).format(date);
};

export const formatDateTime = (value) => formatDate(value, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

export const relativeTime = (value) => {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const diff = date.getTime() - Date.now();
    const minutes = Math.round(diff / 60000);

    if (Math.abs(minutes) < 60) {
        return new Intl.RelativeTimeFormat('es-MX', { numeric: 'auto' }).format(minutes, 'minute');
    }

    const hours = Math.round(minutes / 60);

    if (Math.abs(hours) < 24) {
        return new Intl.RelativeTimeFormat('es-MX', { numeric: 'auto' }).format(hours, 'hour');
    }

    return new Intl.RelativeTimeFormat('es-MX', { numeric: 'auto' }).format(Math.round(hours / 24), 'day');
};

export const isImage = (media) => media?.is_image || String(media?.mime_type ?? '').startsWith('image/');

export const currencyLabel = (currency) => (currency === 'USD' ? 'USD' : 'MXN');
