
import ApexCharts from 'apexcharts';


/* =========================================
   Chart Instances
========================================= */

const chartInstances = new Map();
const useArabicCharts = [
    'reports-chart',
    'report-types-chart',
    'species-category-chart',
    'categories-chart',
    'articles-category-chart',
    'monthly-donations-chart',
    'message-status-chart',
    'monthly-revenue-chart',
    'productsByCategoryChart',
    'product-category-chart',
    'orders-status-chart'
].some(id => document.getElementById(id) !== null);
const numberFormatter = new Intl.NumberFormat('ar-JO');


/* =========================================
   Theme Configuration
========================================= */

function getThemeOptions() {

    const isDark = document.documentElement
        .classList.contains('dark');

    return {

        mode: isDark ? 'dark' : 'light',

        foreground: isDark
            ? '#A3BFAE'
            : '#64748B',

        border: isDark
            ? '#345648'
            : '#E2E8F0',

        green: isDark
            ? '#4ADE80'
            : '#16A34A',

        amber: isDark
            ? '#FBBF24'
            : '#D97706',

        surface: isDark
            ? '#19382C'
            : '#FFFFFF',

        palette: isDark

            ? [
                '#4ADE80',
                '#FBBF24',
                '#60A5FA',
                '#A78BFA',
                '#F87171',
                '#2DD4BF'
            ]

            : [
                '#16A34A',
                '#D97706',
                '#2563EB',
                '#7C3AED',
                '#DC2626',
                '#0D9488'
            ]

    };

}


/* =========================================
   Common Chart Options
========================================= */

function getBaseOptions(type, height = 300) {

    const theme = getThemeOptions();

    return {

        chart: {

            type: type,

            height: height,

            fontFamily: useArabicCharts
                ? 'Cairo Variable, sans-serif'
                : 'Outfit Variable, sans-serif',

            ...(useArabicCharts && {
                defaultLocale: 'ar',
                locales: [{
                    name: 'ar',
                    options: {
                        a11y: {
                            legendItem: '{name}، {state}. اضغط مفتاح الإدخال أو المسافة للتبديل.',
                            visible: 'ظاهر',
                            hidden: 'مخفي'
                        }
                    }
                }]
            }),

            background: 'transparent',

            foreColor: theme.foreground,

            toolbar: {
                show: false
            },

            zoom: {
                enabled: false
            },

            parentHeightOffset: 0

        },

        theme: {
            mode: theme.mode
        },

        colors: theme.palette,

        dataLabels: {
            enabled: false
        },

        grid: {

            borderColor: theme.border,

            strokeDashArray: 4

        },

        legend: {

            position: 'bottom',

            fontSize: '13px',

            labels: {
                colors: theme.foreground
            }

        },

        tooltip: {
            theme: theme.mode
        },

        noData: {

            text: useArabicCharts ? 'لا توجد بيانات متاحة' : 'No data available',

            align: 'center',

            verticalAlign: 'middle',

            style: {

                color: theme.foreground,

                fontSize: '14px'

            }

        }

    };

}


/* =========================================
   Chart Message
========================================= */

export function showChartMessage(id, message) {

    const element = document.getElementById(id);

    if (!element) {
        return;
    }

    const previous = chartInstances.get(id);

    if (previous) {

        previous.chart.destroy();

        chartInstances.delete(id);

    }

    element.replaceChildren();

    const text = document.createElement('p');

    text.className = 'dashboard-chart-message';

    text.textContent = message;

    element.appendChild(text);

}


/* =========================================
   Render Chart
========================================= */

async function renderChart(id, options, buildOptions) {

    const element = document.getElementById(id);

    if (!element) {
        return;
    }

    const previous = chartInstances.get(id);

    if (previous) {

        previous.chart.destroy();

        chartInstances.delete(id);

    }

    element.replaceChildren();

    const chart = new ApexCharts(element, options);

    try {

        await chart.render();

        chartInstances.set(id, {

            chart: chart,

            buildOptions: buildOptions

        });

    } catch (error) {

        chart.destroy();

        showChartMessage(id, useArabicCharts ? 'تعذّر عرض الرسم البياني.' : 'Unable to render chart.');

        console.error('Chart error:', id, error);

    }

}


/* =========================================
   Area Chart
========================================= */

export async function renderAreaChart(
    id,
    categories,
    series
) {

    const buildOptions = () => {

        const theme = getThemeOptions();

        return {

            ...getBaseOptions('area', 330),

            series: series,

            colors: [
                theme.green,
                theme.amber
            ],

            stroke: {

                curve: 'smooth',

                width: 2.5

            },

            fill: {

                type: 'gradient',

                gradient: {

                    shadeIntensity: 1,

                    opacityFrom: 0.35,

                    opacityTo: 0.03,

                    stops: [0, 100]

                }

            },

            xaxis: {

                categories: categories,

                axisBorder: {
                    show: false
                },

                axisTicks: {
                    show: false
                }

            },

            yaxis: {

                min: 0,

                decimalsInFloat: 0,
                ...(useArabicCharts && {
                    labels: { formatter: numberFormatter.format }
                })

            },

            tooltip: {

                theme: theme.mode,

                shared: true,

                intersect: false

            }

        };

    };

    await renderChart(
        id,
        buildOptions(),
        buildOptions
    );

}


/* =========================================
   Bar Chart
========================================= */

export async function renderBarChart(
    id,
    categories,
    series
) {

    const buildOptions = () => {

        const theme = getThemeOptions();

        return {

            ...getBaseOptions('bar', 300),

            series: series,

            colors: [theme.green],

            plotOptions: {

                bar: {

                    borderRadius: 5,

                    columnWidth: '45%'

                }

            },

            xaxis: {

                categories: categories,

                axisBorder: {
                    show: false
                },

                axisTicks: {
                    show: false
                }

            },

            yaxis: {

                min: 0,

                decimalsInFloat: 0,
                ...(useArabicCharts && {
                    labels: { formatter: numberFormatter.format }
                })

            }

        };

    };

    await renderChart(
        id,
        buildOptions(),
        buildOptions
    );

}


/* =========================================
   Donut Chart
========================================= */

export async function renderDonutChart(
    id,
    labels,
    values,
    colorKeys = null
) {

    const series = values.map(value => Number(value));

    const total = series.reduce(
        (sum, value) => sum + value,
        0
    );

    if (!series.length || total === 0) {

        showChartMessage(id, useArabicCharts ? 'لا توجد بيانات متاحة' : 'No data available');

        return;

    }

    const buildOptions = () => {

        const theme = getThemeOptions();

        const statusColors = {

            paid: theme.green,
            failed: theme.palette[4],
            cancelled: theme.foreground,
            refunded: theme.palette[2],
            pending: theme.amber

        };

        const colors = colorKeys

            ? colorKeys.map((key, index) =>

                statusColors[key] ||
                theme.palette[index % theme.palette.length]

            )

            : labels.map((label, index) =>

                theme.palette[index % theme.palette.length]

            );

        return {

            ...getBaseOptions('donut', 290),

            series: series,

            labels: labels,

            colors: colors,

            stroke: {

                width: 2,

                colors: [theme.surface]

            },

            plotOptions: {

                pie: {

                    donut: {

                        size: '72%',

                        labels: {

                            show: true,

                            name: {

                                show: true,

                                color: theme.foreground

                            },

                            value: {

                                show: true,

                                color: theme.foreground,
                                ...(useArabicCharts && { formatter: numberFormatter.format })

                            },

                            total: {

                                show: true,

                                showAlways: true,

                                label: useArabicCharts ? 'الإجمالي' : 'Total',

                                color: theme.foreground,

                                formatter: function () {

                                    return useArabicCharts
                                        ? numberFormatter.format(total)
                                        : total.toLocaleString();

                                }

                            }

                        }

                    }

                }

            }

        };

    };

    await renderChart(
        id,
        buildOptions(),
        buildOptions
    );

}


/* =========================================
   Update Charts When Theme Changes
========================================= */

const themeObserver = new MutationObserver(

    function () {

        chartInstances.forEach(function (instance) {

            instance.chart.updateOptions(

                instance.buildOptions(),

                false,

                false,

                false

            ).catch(function (error) {

                console.error(
                    'Chart theme update failed:',
                    error
                );

            });

        });

    }

);

themeObserver.observe(

    document.documentElement,

    {

        attributes: true,

        attributeFilter: ['class']

    }

);
