export const WEEKDAYS = [
    'Sunday',
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
] as const;

/** Format a rupee amount for display, e.g. "Rs 1,250". */
export function formatPkr(amount: string | number | null | undefined): string {
    const value = Number(amount ?? 0);

    return `Rs ${value.toLocaleString('en-PK', { maximumFractionDigits: 2 })}`;
}

/** Format stock as "3 Box (Dabba) + 5 pcs". */
export function formatStock(
    units: number,
    loose: number,
    unitName = 'units',
): string {
    if (loose === 0) {
        return `${units} ${unitName}`;
    }

    return `${units} ${unitName} + ${loose} pcs`;
}
