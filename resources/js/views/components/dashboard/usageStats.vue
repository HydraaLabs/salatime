<template>
    <main class="content us-content">
        <div class="container-fluid p-0">
            <div class="us-head">
                <div>
                    <h1 class="us-title">{{ $t('usage.title') }}</h1>
                    <p class="us-muted">{{ $t('usage.subtitle') }}</p>
                </div>
                <div class="btn-group" role="group" :aria-label="$t('usage.period')">
                    <button
                        v-for="period in PERIODS" :key="period" type="button"
                        class="btn btn-sm" :class="period === days ? 'btn-success' : 'btn-outline-success'"
                        :aria-pressed="period === days" @click="load(period)"
                    >{{ $t('usage.days', { count: period }) }}</button>
                </div>
            </div>

            <app-loader v-if="loading" />
            <div v-else-if="error" class="us-card" role="alert">
                <strong>{{ $t(`usage.errors.${error}.title`) }}</strong>
                <p class="us-muted">{{ $t(`usage.errors.${error}.text`) }}</p>
                <button type="button" class="btn btn-sm btn-success" @click="load(days)">{{ $t('usage.retry') }}</button>
            </div>

            <template v-else-if="stats">
                <div class="us-totals">
                    <div v-for="name in ['users', 'sessions', 'views']" :key="name" class="us-card">
                        <div class="us-muted">{{ $t(`usage.totals.${name}`) }}</div>
                        <div class="us-big">{{ number(stats.totals[name].current) }}</div>
                        <div class="us-muted">{{ change(stats.totals[name]) }}</div>
                    </div>
                </div>

                <h2 class="us-section">{{ $t('usage.features') }}</h2>
                <div class="us-groups">
                    <button
                        v-for="group in stats.groups" :key="group.key" type="button"
                        class="us-card us-group" :class="{ 'us-group--on': group.key === selected }"
                        :aria-pressed="group.key === selected" @click="selected = group.key"
                    >
                        <span class="us-group__name">{{ $t(`usage.groups.${group.key}`) }}</span>
                        <span class="us-big">{{ number(group.current) }}</span>
                        <span class="us-muted">{{ change(group) }}</span>
                    </button>
                </div>

                <div class="us-card us-chart">
                    <h3 class="us-card__title">{{ $t('usage.per_day', { name: $t(`usage.groups.${selected}`) }) }}</h3>
                    <div class="us-chart__plot">
                        <Bar :data="chartData" :options="chartOptions" role="img" :aria-label="$t('usage.per_day', { name: $t(`usage.groups.${selected}`) })" />
                    </div>
                </div>

                <div class="us-tables">
                    <section v-for="table in tables" :key="table.key" class="us-card">
                        <h3 class="us-card__title">{{ $t(`usage.tables.${table.key}`) }}</h3>
                        <div class="us-scroll">
                            <table class="table table-sm mb-0">
                                <tbody>
                                    <tr v-for="row in table.rows" :key="row.key">
                                        <td>{{ row.label }}</td>
                                        <td class="us-num">{{ number(row.value) }}</td>
                                        <td v-if="table.compare" class="us-num us-muted">{{ change(row.counts, true) }}</td>
                                    </tr>
                                    <tr v-if="!table.rows.length"><td class="us-muted">{{ $t('usage.empty') }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
                <p class="us-muted">{{ $t('usage.note') }}</p>
            </template>
        </div>
    </main>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { useI18n } from "vue-i18n";
import { Bar } from "vue-chartjs";
import { BarElement, CategoryScale, Chart as ChartJS, LinearScale, Tooltip } from "chart.js";
import Axios from "@/services/axios/index.js";
import { urlGenerator } from "@/utilities/urlGenerator.js";

ChartJS.register(BarElement, CategoryScale, LinearScale, Tooltip);

const PERIODS = [7, 28, 90];
const { t, te, locale } = useI18n();
const days = ref(28);
const selected = ref("quran");
const stats = ref(null);
const loading = ref(true);
const error = ref("");
let request = 0;

const load = async (period) => {
    const current = ++request;
    days.value = period;
    loading.value = true;
    error.value = "";
    try {
        const { data } = await Axios.get(urlGenerator("usage-stats/data"), { params: { days: period }, timeout: 40000 });
        if (current === request) stats.value = data.data;
    } catch (failure) {
        if (current !== request) return;
        error.value = failure.response?.data?.code === "not_configured" ? "not_configured" : "unavailable";
    } finally {
        if (current === request) loading.value = false;
    }
};
onMounted(() => load(days.value));

const number = (value) => new Intl.NumberFormat(locale.value).format(value);
const change = ({ current, previous }, short = false) => {
    if (!previous) return current ? t(short ? "usage.new_short" : "usage.new") : "—";
    const ratio = (current - previous) / previous;
    const text = new Intl.NumberFormat(locale.value, { style: "percent", maximumFractionDigits: 0, signDisplay: "exceptZero" }).format(ratio);
    return short ? text : t("usage.change", { change: text });
};
// A screen added to the app later still shows, under its raw name.
const label = (scope, key) => (te(`usage.${scope}.${key}`, "en") ? t(`usage.${scope}.${key}`) : key);

const tables = computed(() => [
    { key: "screens", compare: true, rows: stats.value.screens.map((row) => ({ key: row.key, label: label("screens", row.key), value: row.current, counts: row })) },
    { key: "actions", compare: true, rows: stats.value.actions.map((row) => ({ key: row.key, label: label("actions", row.key), value: row.current, counts: row })) },
    { key: "countries", compare: false, rows: stats.value.countries.map((row) => ({ key: row.key, label: row.key, value: row.users })) },
]);

const shortDate = (date) => new Intl.DateTimeFormat(locale.value, { day: "numeric", month: "short", timeZone: "UTC" }).format(new Date(`${date}T00:00:00Z`));
const chartData = computed(() => ({
    labels: stats.value.dates.map(shortDate),
    datasets: [{
        backgroundColor: "#1a5c38",
        borderRadius: 4,
        maxBarThickness: 28,
        data: stats.value.groups.find((group) => group.key === selected.value)?.daily ?? [],
    }],
}));
const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: "index", intersect: false },
    plugins: { legend: { display: false } },
    scales: {
        x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 16, color: "#6b7c74" } },
        y: { beginAtZero: true, ticks: { precision: 0, color: "#6b7c74" }, grid: { color: "rgba(26, 92, 56, 0.08)" }, border: { display: false } },
    },
};
</script>

<style scoped>
.us-content { padding: 1.75rem 2rem; }
.us-head { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between; margin-bottom: 1.25rem; }
.us-title { font-size: 1.35rem; font-weight: 700; margin: 0; }
.us-muted { color: #6b7c74; font-size: 0.8rem; margin: 0; }
.us-section { font-size: 1rem; font-weight: 700; margin: 1.5rem 0 0.75rem; }
.us-card { background: var(--theme-card, #fff); border: 1px solid rgba(26, 92, 56, 0.12); border-radius: 14px; padding: 1rem 1.15rem; }
.us-card__title { font-size: 0.92rem; font-weight: 700; margin: 0 0 0.75rem; }
.us-card .btn { margin-top: 0.75rem; }
.us-totals { display: grid; gap: 0.75rem; grid-template-columns: repeat(3, 1fr); }
.us-groups { display: grid; gap: 0.75rem; grid-template-columns: repeat(auto-fill, minmax(165px, 1fr)); }
.us-group { display: flex; flex-direction: column; text-align: start; color: inherit; }
.us-group:hover { border-color: #1a5c38; }
.us-group--on { border-color: #1a5c38; box-shadow: inset 0 0 0 1px #1a5c38; }
.us-group__name { font-size: 0.85rem; font-weight: 600; }
.us-big { font-size: 1.6rem; font-weight: 700; line-height: 1.3; }
.us-chart { margin: 0.75rem 0; }
.us-chart__plot { height: 260px; position: relative; }
.us-tables { display: grid; gap: 0.75rem; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); margin-bottom: 0.75rem; align-items: start; }
.us-scroll { max-height: 420px; overflow-y: auto; }
.us-num { text-align: end; font-variant-numeric: tabular-nums; white-space: nowrap; }
@media (max-width: 575px) {
    .us-content { padding: 1rem; }
    .us-totals { grid-template-columns: 1fr; }
    .us-groups { grid-template-columns: repeat(2, 1fr); }
}
</style>
