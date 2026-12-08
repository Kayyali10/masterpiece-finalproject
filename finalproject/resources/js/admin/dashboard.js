
import api from './api';

import { layoutReady } from './layout';

import {

    renderAreaChart,

    renderBarChart,

    renderDonutChart,

    showChartMessage

} from './charts';

import {

    createIcons,

    Users,

    ClipboardList,

    HeartPulse,

    HandHeart,

    Calendar

} from 'lucide';


/* =========================================
   Helper Functions
========================================= */

function setText(id, value) {

    const element = document.getElementById(id);

    if (element) {

        element.textContent = value;

    }

}


function formatNumber(value) {

    if (value === null || value === undefined) {

        return '—';

    }

    const number = Number(value);

    return Number.isFinite(number)

        ? number.toLocaleString('ar-JO')

        : '—';

}


function formatMoney(amount, currency) {

    return new Intl.NumberFormat('ar-JO', {

        style: 'currency',

        currency: currency

    }).format(Number(amount));

}


const statusLabels = new Map([
    ['pending', 'قيد الانتظار'],
    ['under_review', 'قيد المراجعة'],
    ['confirmed', 'مؤكد'],
    ['rejected', 'مرفوض'],
    ['resolved', 'تمت المعالجة'],
    ['reviewed', 'تمت المراجعة'],
    ['closed', 'مغلق'],
    ['paid', 'مدفوع'],
    ['failed', 'فشل الدفع'],
    ['cancelled', 'ملغى'],
    ['refunded', 'مسترد']
]);

const monthNames = new Map([
    ['Jan', 'كانون الثاني'],
    ['Feb', 'شباط'],
    ['Mar', 'آذار'],
    ['Apr', 'نيسان'],
    ['May', 'أيار'],
    ['Jun', 'حزيران'],
    ['Jul', 'تموز'],
    ['Aug', 'آب'],
    ['Sep', 'أيلول'],
    ['Oct', 'تشرين الأول'],
    ['Nov', 'تشرين الثاني'],
    ['Dec', 'كانون الأول']
]);

function formatLabel(value) {

    return statusLabels.get(value) ?? value ?? 'غير معروف';

}


function monthLabel(item) {

    const month = monthNames.get(item.month) ?? item.month;
    const year = Number(item.year).toLocaleString('ar-JO', { useGrouping: false });

    return `${month} ${year}`;

}


function monthlyValues(items) {

    return items.map(item => Number(item.total));

}


function monthlyLabels(items) {

    return items.map(monthLabel);

}


/* =========================================
   Fetch API Data
========================================= */

async function fetchData(endpoint) {

    const response = await api.get(endpoint);

    if (!response.data.success) {

        throw new Error(

            response.data.message ||
            'Unable to retrieve statistics.'

        );

    }

    return response.data.data;

}


/* =========================================
   General Statistics
========================================= */

let speciesDetailsRendered = false;

function renderGeneralStatistics(data) {

    setText(

        'total-users',

        formatNumber(data.total_users)

    );

    setText(

        'total-creature-reports',

        formatNumber(data.total_creature_reports)

    );

    setText(

        'total-bite-reports',

        formatNumber(data.total_bite_reports)

    );

    setText(

        'total-donations',

        formatNumber(data.total_donations)

    );

    setText(

        'total-species',

        formatNumber(data.total_species)

    );

    setText(

        'total-articles',

        formatNumber(data.total_articles)

    );

    if (speciesDetailsRendered) return;

    setText(

        'species-detail',

        `منشور: ${formatNumber(data.published_species)}`

    );

    setText(

        'articles-detail',

        'مقالات الأنواع المسجّلة'

    );

}


/* =========================================
   User Statistics
========================================= */

async function renderUserStatistics(data) {

    setText(

        'users-detail',

        `المستخدمون الجدد هذا الشهر: ${formatNumber(data.new_users_this_month)}`

    );

    await renderBarChart(

        'users-chart',

        monthlyLabels(data.monthly_registrations),

        [

            {

                name: 'المستخدمون الجدد',

                data: monthlyValues(
                    data.monthly_registrations
                )

            }

        ]

    );

}


/* =========================================
   Report Statistics
========================================= */

async function renderReportStatistics(data) {

    const creatureReports = data.creature_reports;

    const biteReports = data.bite_reports;

    const creatureMonthly = creatureReports.monthly_reports;

    const biteMonthly = biteReports.monthly_reports;


    // Cards Information

    setText(

        'creature-reports-detail',

        `عدد الكائنات المبلّغ عنها: ${formatNumber(
            creatureReports.total_creatures_reported
        )}`

    );

    setText(

        'bite-reports-detail',

        `الحالات التي تلقت رعاية طبية: ${formatNumber(
            biteReports.received_medical_care
        )}`

    );


    // Align Months Across Both Series

    const categories = [

        ...new Set([

            ...monthlyLabels(creatureMonthly),

            ...monthlyLabels(biteMonthly)

        ])

    ];

    const creatureValues = new Map(

        creatureMonthly.map(item => [

            monthLabel(item),

            Number(item.total)

        ])

    );

    const biteValues = new Map(

        biteMonthly.map(item => [

            monthLabel(item),

            Number(item.total)

        ])

    );


    // Reports Area Chart

    await renderAreaChart(

        'reports-chart',

        categories,

        [

            {

                name: 'بلاغات الكائنات',

                data: categories.map(month =>

                    creatureValues.get(month) ?? 0

                )

            },

            {

                name: 'بلاغات اللدغات',

                data: categories.map(month =>

                    biteValues.get(month) ?? 0

                )

            }

        ]

    );


    // Reports Distribution

    await renderDonutChart(

        'reports-distribution-chart',

        [

            'بلاغات الكائنات',

            'بلاغات اللدغات'

        ],

        [

            creatureReports.total,

            biteReports.total

        ]

    );

}


/* =========================================
   Species Statistics
========================================= */

async function renderSpeciesStatistics(data) {

    speciesDetailsRendered = true;

    setText(

        'species-detail',

        `منشور: ${formatNumber(data.published_species)} · ` +
        `غير منشور: ${formatNumber(data.unpublished_species)}`

    );

    setText(

        'articles-detail',

        `الأنواع التي لا مقالات لها: ${formatNumber(
            data.species_without_articles
        )}`

    );

    await renderDonutChart(

        'species-chart',

        data.by_category.map(item =>

            item.category ?? 'غير معروف'

        ),

        data.by_category.map(item =>

            Number(item.total)

        )

    );

}


/* =========================================
   Successful Donation Amounts
========================================= */

function renderDonationAmounts(data) {

    const container = document.getElementById(
        'donation-amounts'
    );

    container.replaceChildren();

    const paidAmounts =

        data.amounts_by_currency_and_status.filter(

            item => item.payment_status === 'paid'

        );

    if (!paidAmounts.length) {

        const message = document.createElement('p');

        message.className = 'text-sm text-muted';

        message.textContent =
            'لا توجد تبرعات ناجحة بعد.';

        container.appendChild(message);

        return;

    }

    paidAmounts.forEach(function (item) {

        const card = document.createElement('div');

        card.className = 'donation-amount-card';

        const currency = document.createElement('p');

        currency.className = 'text-sm text-muted';

        currency.textContent = item.currency;

        const amount = document.createElement('h3');

        amount.className = 'donation-amount-value';

        amount.textContent = formatMoney(

            item.total_amount,

            item.currency

        );

        card.append(currency, amount);

        container.appendChild(card);

    });

}


/* =========================================
   Donation Statistics
========================================= */

async function renderDonationStatistics(data) {

    const paidCount = data.by_payment_status.find(

        item => item.payment_status === 'paid'

    )?.total ?? 0;

    setText(

        'donations-detail',

        `العمليات الناجحة: ${formatNumber(paidCount)}`

    );


    // Successful Amounts

    renderDonationAmounts(data);


    // Payment Status Donut Chart

    await renderDonutChart(

        'donation-status-chart',

        data.by_payment_status.map(item =>

            formatLabel(item.payment_status)

        ),

        data.by_payment_status.map(item =>

            Number(item.total)

        ),

        data.by_payment_status.map(item =>

            item.payment_status

        )

    );


    // Monthly Transactions

    await renderBarChart(

        'donations-chart',

        monthlyLabels(data.monthly_donations),

        [

            {

                name: 'عمليات التبرع',

                data: monthlyValues(
                    data.monthly_donations
                )

            }

        ]

    );

}


/* =========================================
   Activity Time
========================================= */

function formatActivityTime(value) {

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {

        return 'تاريخ غير معروف';

    }

    const minutes = Math.floor(

        (Date.now() - date.getTime()) / 60000

    );

    if (minutes < 0) {

        return date.toLocaleString('ar-JO');

    }

    if (minutes < 1) {

        return 'الآن';

    }

    const formatter = new Intl.RelativeTimeFormat(

        'ar-JO',

        { numeric: 'auto' }

    );

    if (minutes < 60) {

        return formatter.format(-minutes, 'minute');

    }

    if (minutes < 1440) {

        return formatter.format(

            -Math.floor(minutes / 60),

            'hour'

        );

    }

    if (minutes < 10080) {

        return formatter.format(

            -Math.floor(minutes / 1440),

            'day'

        );

    }

    return date.toLocaleDateString('ar-JO', {

        month: 'short',

        day: 'numeric',

        year: 'numeric'

    });

}


/* =========================================
   Recent Activities
========================================= */

function renderRecentActivities(data) {

    const activities = [

        // Recent Users

        ...data.latest_users.map(user => ({

            title: 'تسجيل مستخدم جديد',

            description: `انضم \u2068${user.name}\u2069 إلى WildGuard.`,

            icon: 'users',

            createdAt: user.created_at

        })),


        // Recent Creature Reports

        ...data.latest_creature_reports.map(report => ({

            title: 'بلاغ عن كائن جديد',

            description:

                `أبلغ \u2068${report.user?.name || 'مستخدم غير معروف'}\u2069 عن ` +

                `\u2068${report.creature_type ?? 'كائن غير معروف'}\u2069 في ` +

                `\u2068${report.governorate}\u2069. ` +

                `الحالة: ${formatLabel(report.status)}`,

            icon: 'clipboard-list',

            createdAt: report.created_at

        })),


        // Recent Bite Reports

        ...data.latest_bite_reports.map(report => ({

            title: 'بلاغ لدغة جديد',

            description:

                `قدّم \u2068${report.user?.name || 'مستخدم غير معروف'}\u2069 بلاغًا عن لدغة من ` +

                `\u2068${report.creature_type ?? 'كائن غير معروف'}\u2069. ` +

                `الحالة: ${formatLabel(report.status)}`,

            icon: 'heart-pulse',

            createdAt: report.created_at

        })),


        // Recent Donations

        ...data.latest_donations.map(donation => ({

            title: 'عملية تبرع جديدة',

            description:

                `\u2068${donation.user?.name || 'مستخدم غير معروف'}\u2069 — ` +

                `${formatMoney(
                    donation.amount,
                    donation.currency
                )}. ` +

                `الحالة: ${formatLabel(
                    donation.payment_status
                )}`,

            icon: 'hand-heart',

            createdAt: donation.created_at

        }))

    ];


    // Sort Newest First

    activities.sort(function (first, second) {

        return new Date(second.createdAt) -

            new Date(first.createdAt);

    });


    // Display Latest 10 Activities

    const latestActivities = activities.slice(0, 10);

    const container = document.getElementById(
        'recent-activities'
    );

    container.replaceChildren();


    if (!latestActivities.length) {

        const message = document.createElement('p');

        message.className =
            'py-8 text-center text-sm text-muted';

        message.textContent = 'لا توجد أنشطة حديثة بعد.';

        container.appendChild(message);

        return;

    }


    latestActivities.forEach(function (activity) {

        const item = document.createElement('div');

        item.className = 'activity-item';


        // Icon

        const iconWrapper = document.createElement('div');

        iconWrapper.className = 'activity-icon';

        const icon = document.createElement('i');

        icon.setAttribute(

            'data-lucide',

            activity.icon

        );

        icon.className = 'h-5 w-5';

        iconWrapper.appendChild(icon);


        // Content

        const content = document.createElement('div');

        content.className = 'activity-content';

        const title = document.createElement('h3');

        title.className = 'activity-title';

        title.textContent = activity.title;

        const description = document.createElement('p');

        description.className = 'activity-description';

        description.textContent = activity.description;

        content.append(title, description);


        // Time

        const time = document.createElement('span');

        time.className = 'activity-time';

        time.textContent = formatActivityTime(

            activity.createdAt

        );


        item.append(iconWrapper, content, time);

        container.appendChild(item);

    });


    // Initialize Dynamic Icons

    createIcons({

        icons: {

            Users,

            ClipboardList,

            HeartPulse,

            HandHeart,

            Calendar

        }

    });

}


/* =========================================
   Handle Section Errors
========================================= */

function handleSectionError(section, error) {

    console.error(

        `Unable to load ${section}:`,

        error

    );

    switch (section) {

        case 'general':
            if (!speciesDetailsRendered) {
                setText('articles-detail', 'الإحصاءات العامة غير متاحة.');
                setText('species-detail', 'الإحصاءات العامة غير متاحة.');
            }
            break;

        case 'users':

            setText(

                'users-detail',

                'الإحصاءات الإضافية غير متاحة.'

            );

            showChartMessage(

                'users-chart',

                'تعذّر تحميل إحصاءات المستخدمين.'

            );

            break;


        case 'reports':

            setText(

                'creature-reports-detail',

                'الإحصاءات الإضافية غير متاحة.'

            );

            setText(

                'bite-reports-detail',

                'الإحصاءات الإضافية غير متاحة.'

            );

            showChartMessage(

                'reports-chart',

                'تعذّر تحميل إحصاءات البلاغات.'

            );

            showChartMessage(

                'reports-distribution-chart',

                'تعذّر تحميل توزيع البلاغات.'

            );

            break;


        case 'species':

            showChartMessage(

                'species-chart',

                'تعذّر تحميل إحصاءات الأنواع.'

            );

            break;


        case 'donations':

            setText(

                'donations-detail',

                'الإحصاءات الإضافية غير متاحة.'

            );

            setText(

                'donation-amounts',

                'تعذّر تحميل مبالغ التبرعات.'

            );

            showChartMessage(

                'donation-status-chart',

                'تعذّر تحميل حالات التبرعات.'

            );

            showChartMessage(

                'donations-chart',

                'تعذّر تحميل التبرعات الشهرية.'

            );

            break;


        case 'activities':

            setText(

                'recent-activities',

                'تعذّر تحميل آخر الأنشطة.'

            );

            break;

    }

}


/* =========================================
   Initialize Dashboard
========================================= */

async function initializeDashboard() {

    // Wait For Layout

    const result = await layoutReady;

    if (!result) {

        return;

    }


    // Welcome Message

    setText(

        'welcome-message',

        `مرحبًا بعودتك، \u2068${result.admin.name || 'مدير النظام'}\u2069. إليك أحدث الأنشطة اليوم.`

    );


    // Initialize Date Icon

    createIcons({

        icons: { Calendar }

    });


    // Dashboard Sections

    const sections = [
        {
            name: 'general',
            endpoint: '/dashboard',
            render: renderGeneralStatistics
        },

        {

            name: 'users',

            endpoint: '/dashboard/users',

            render: renderUserStatistics

        },

        {

            name: 'reports',

            endpoint: '/dashboard/reports',

            render: renderReportStatistics

        },

        {

            name: 'species',

            endpoint: '/dashboard/species',

            render: renderSpeciesStatistics

        },

        {

            name: 'donations',

            endpoint: '/dashboard/donations',

            render: renderDonationStatistics

        },

        {

            name: 'activities',

            endpoint: '/dashboard/recent-activities',

            render: renderRecentActivities

        }

    ];


    // Load Independent Sections

    await Promise.allSettled(

        sections.map(async function (section) {

            try {

                const data = await fetchData(

                    section.endpoint

                );

                await section.render(data);

            } catch (error) {

                handleSectionError(

                    section.name,

                    error

                );

            }

        })

    );

}


// Start Dashboard

initializeDashboard();
