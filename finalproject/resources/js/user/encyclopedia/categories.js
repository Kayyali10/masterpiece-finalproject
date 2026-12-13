const categories = new Map([
    ['snake', ['الأفاعي', 'Snakes']],
    ['scorpion', ['العقارب', 'Scorpions']],
    ['spider', ['العناكب', 'Spiders']]
]);

export function categoryLabel(category) {
    const english = document.documentElement.lang === 'en';
    return categories.get(category?.slug)?.[english ? 1 : 0]
        ?? category?.name ?? (english ? 'Wildlife' : 'الحياة البرية');
}
