const TIME_ZONE = 'Asia/Bangkok';

const dateTimeFormatter = new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: TIME_ZONE,
});

const timeFormatter = new Intl.DateTimeFormat('en-GB', {
    timeStyle: 'short',
    timeZone: TIME_ZONE,
});

/** Format an ISO date in store time, e.g. "29 Dec 2026, 21:05". */
export function formatDateTime(iso: string): string {
    return dateTimeFormatter.format(new Date(iso));
}

/** Format the time of an ISO date in store time, e.g. "21:05". */
export function formatTime(iso: string): string {
    return timeFormatter.format(new Date(iso));
}
