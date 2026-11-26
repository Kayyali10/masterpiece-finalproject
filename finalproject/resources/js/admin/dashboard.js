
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

        ? number.toLocaleString('en-US')

        : '—';

}


function formatMoney(amount, currency) {

    return new Intl.NumberFormat('en-US', {

        style: 'currency',

        currency: currency

    }).format(Number(amount));

}


function formatLabel(value) {

    return String(value ?? 'Unknown')

        .replace(/[_-]/g, ' ')

        .replace(/\b\w/g, letter =>

            letter.toUpperCase()

        );

}


function monthLabel(item) {

    return `${item.month} ${item.year}`;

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

    setText(

        'species-detail',

        `${formatNumber(data.published_species)} published`

    );

    setText(

        'articles-detail',

        'Species articles in the database'

    );

}


/* =========================================
   User Statistics
========================================= */

async function renderUserStatistics(data) {

    setText(

        'users-detail',

        `${formatNumber(data.new_users_this_month)} new this month`

    );

    await renderBarChart(

        'users-chart',

        monthlyLabels(data.monthly_registrations),

        [

            {

                name: 'New Users',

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

        `${formatNumber(
            creatureReports.total_creatures_reported
        )} creatures reported`

    );

    setText(

        'bite-reports-detail',

        `${formatNumber(
            biteReports.received_medical_care
        )} received medical care`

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

                name: 'Creature Reports',

                data: categories.map(month =>

                    creatureValues.get(month) ?? 0

                )

            },

            {

                name: 'Bite Reports',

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

            'Creature Reports',

            'Bite Reports'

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

    setText(

        'species-detail',

        `${formatNumber(data.published_species)} published · ` +
        `${formatNumber(data.unpublished_species)} unpublished`

    );

    setText(

        'articles-detail',

        `${formatNumber(
            data.species_without_articles
        )} species without articles`

    );

    await renderDonutChart(

        'species-chart',

        data.by_category.map(item =>

            formatLabel(item.category)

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
            'No successful donations yet.';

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

        `${formatNumber(paidCount)} successful transactions`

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

                name: 'Donation Transactions',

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

        return 'Unknown date';

    }

    const minutes = Math.floor(

        (Date.now() - date.getTime()) / 60000

    );

    if (minutes < 0) {

        return date.toLocaleString('en-US');

    }

    if (minutes < 1) {

        return 'Just now';

    }

    const formatter = new Intl.RelativeTimeFormat(

        'en',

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

    return date.toLocaleDateString('en-US', {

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

            title: 'New User Registered',

            description: `${user.name} joined WildGuard.`,

            icon: 'users',

            createdAt: user.created_at

        })),


        // Recent Creature Reports

        ...data.latest_creature_reports.map(report => ({

            title: 'New Creature Report',

            description:

                `${report.user?.name || 'Unknown user'} reported ` +

                `${formatLabel(report.creature_type)} in ` +

                `${report.governorate}. ` +

                `Status: ${formatLabel(report.status)}`,

            icon: 'clipboard-list',

            createdAt: report.created_at

        })),


        // Recent Bite Reports

        ...data.latest_bite_reports.map(report => ({

            title: 'New Bite Report',

            description:

                `${report.user?.name || 'Unknown user'} submitted ` +

                `a bite report involving ` +

                `${formatLabel(report.creature_type)}. ` +

                `Status: ${formatLabel(report.status)}`,

            icon: 'heart-pulse',

            createdAt: report.created_at

        })),


        // Recent Donations

        ...data.latest_donations.map(donation => ({

            title: 'New Donation Transaction',

            description:

                `${donation.user?.name || 'Unknown user'} — ` +

                `${formatMoney(
                    donation.amount,
                    donation.currency
                )}. ` +

                `Status: ${formatLabel(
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

        message.textContent = 'No recent activities yet.';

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

        case 'users':

            setText(

                'users-detail',

                'Additional statistics unavailable'

            );

            showChartMessage(

                'users-chart',

                'Unable to load user statistics.'

            );

            break;


        case 'reports':

            setText(

                'creature-reports-detail',

                'Additional statistics unavailable'

            );

            setText(

                'bite-reports-detail',

                'Additional statistics unavailable'

            );

            showChartMessage(

                'reports-chart',

                'Unable to load report statistics.'

            );

            showChartMessage(

                'reports-distribution-chart',

                'Unable to load reports distribution.'

            );

            break;


        case 'species':

            showChartMessage(

                'species-chart',

                'Unable to load species statistics.'

            );

            break;


        case 'donations':

            setText(

                'donations-detail',

                'Additional statistics unavailable'

            );

            setText(

                'donation-amounts',

                'Unable to load donation amounts.'

            );

            showChartMessage(

                'donation-status-chart',

                'Unable to load donation statuses.'

            );

            showChartMessage(

                'donations-chart',

                'Unable to load monthly donations.'

            );

            break;


        case 'activities':

            setText(

                'recent-activities',

                'Unable to load recent activities.'

            );

            break;

    }

}


/* =========================================
   Initialize Dashboard
========================================= */

async function initializeDashboard() {

    // Wait For Authentication

    const result = await layoutReady;

    if (!result) {

        return;

    }


    // Welcome Message

    setText(

        'welcome-message',

        `Welcome back, ${result.admin.name || 'Admin'}! ` +

        `Here's what's happening today.`

    );


    // General Dashboard Statistics

    renderGeneralStatistics(result.dashboard);


    // Initialize Date Icon

    createIcons({

        icons: { Calendar }

    });


    // Dashboard Sections

    const sections = [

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
