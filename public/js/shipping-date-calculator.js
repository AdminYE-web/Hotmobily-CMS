window.ShippingDateCalculator = (() => {
    const weekdays = ['日', '月', '火', '水', '木', '金', '土'];

    function calendarDaysFor(days) {
        return Math.max(550, days * 2);
    }

    function calculate(startDate, days, holidays, afterCutoff, calendarDays) {
        if (days === 0) return startDate;

        const date = new Date(startDate + 'T12:00:00Z');
        for (let offset = 0; offset <= calendarDays; offset++, date.setUTCDate(date.getUTCDate() + 1)) {
            if (offset === 0 && afterCutoff) continue;

            const key = date.toISOString().slice(0, 10);
            const weekday = date.getUTCDay();
            const types = holidays.get(key);
            const factoryHoliday = types?.has('type3');
            if (days > 0 && weekday !== 0 && !factoryHoliday) days--;

            if (days === 0 && weekday !== 0 && weekday !== 6 && !factoryHoliday && !types?.has('type2')) {
                return key;
            }
        }

        return null;
    }

    function formatShort(dateKey) {
        const weekday = new Date(dateKey + 'T12:00:00Z').getUTCDay();
        return dateKey.slice(5).replace('-', '/') + '(' + weekdays[weekday] + ')';
    }

    function holidayTypes(holidays) {
        const map = new Map();
        for (const holiday of holidays) {
            const date = String(holiday.holiday_date ?? holiday.date ?? '').slice(0, 10);
            if (!date) continue;
            if (!map.has(date)) map.set(date, new Set());
            map.get(date).add(holiday.holiday_type ?? holiday.type);
        }
        return map;
    }

    return {calendarDaysFor, calculate, formatShort, holidayTypes};
})();
