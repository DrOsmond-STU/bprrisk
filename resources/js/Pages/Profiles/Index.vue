<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PageHead from '../../Components/PageHead.vue';
import Pagination from '../../Components/Pagination.vue';
import CrudModal from '../../Components/CrudModal.vue';
import ConfirmButton from '../../Components/ConfirmButton.vue';
import Pill from '../../Components/Pill.vue';
import Kpi from '../../Components/Kpi.vue';
import Chart from '../../Components/Chart.vue';
import { fmt } from '../../lib/format';
const props = defineProps({ profiles: Object, bank: Object, types: Array, ratings: Object, due: Object, latest: Object, trend: Array, semesters: Object, can: Object });
const RLV = { 1: 'l', 2: 'lm', 3: 'm', 4: 'h', 5: 'vh' };
const newModal = ref(false);
const newFields = computed(() => [{ key: 'year', label: 'Tahun', type: 'number', required: true, default: props.due.year, min: 2000, max: 2100 }, { key: 'semester', label: 'Posisi', type: 'select', options: props.semesters, empty: '', required: true, default: props.due.semester }, { key: 'assessor', label: 'Penyusun', hint: 'SKMR / Pejabat Eksekutif manajemen risiko' }, { key: 'assessed_at', label: 'Tanggal penilaian', type: 'date' }]);
const typeLabel = (k) => props.types.find((t) => t.key === k)?.label || k;
const rating = (v) => (v ? `${v} · ${props.ratings.level[v]}` : '—');
const trendChart = computed(() => (props.trend.length ? { tooltip: { trigger: 'axis' }, grid: { left: 36, right: 12, top: 16, bottom: 28 }, xAxis: { type: 'category', data: props.trend.map((t) => t.label) }, yAxis: { type: 'value', min: 1, max: 5, interval: 1, inverse: true }, series: [{ type: 'line', name: 'Peringkat komposit', data: props.trend.map((t) => t.composite), symbolSize: 8 }] } : null));
</script>
<template>
  <Head title="Profil Risiko" />
  <PageHead :kicker="`Tata Kelola · ${bank.regulation.code}`" title="Profil Risiko" :sub="`Penilaian semesteran (posisi akhir Juni dan akhir Desember) atas risiko inheren dan kualitas penerapan manajemen risiko (KPMR) setiap jenis risiko ${bank.type_label}, sebagai dasar laporan profil risiko kepada OJK.`">
    <button v-if="can.write" type="button" class="btn c-green" @click="newModal = true"><Icon name="plus" />Penilaian baru</button>
  </PageHead>
  <div class="kpis">
    <Kpi label="Peringkat komposit terakhir" :value="latest?.composite ? rating(latest.composite) : '—'" :level="latest?.composite ? RLV[latest.composite] : undefined" :sub="latest ? latest.label : 'belum ada penilaian final'" />
    <Kpi :label="`Profil risiko posisi ${due.label}`" :value="due.profile ? (due.profile.status === 'final' ? 'Final' : 'Draf') : 'Belum disusun'" :level="due.profile?.status === 'final' ? 'l' : 'h'" sub="posisi semester terakhir yang sudah berakhir" />
    <Kpi label="Jenis bank" :value="bank.type === 'bprs' ? 'BPR Syariah' : 'BPR'" :sub="`${bank.regulation.code}`" />
    <Kpi label="Kelompok penerapan" :value="bank.large ? 'Penuh' : 'Bertahap'" :sub="bank.modal_inti ? `modal inti ${fmt.money(bank.modal_inti)}` : 'isi modal inti di Pengaturan Organisasi'" />
  </div>
  <div class="s-grid">
    <div class="card" style="grid-column:span 8"><div class="card-b flush tbl-wrap"><table class="tbl"><thead><tr><th>Posisi</th><th>Penyusun</th><th>Komposit</th><th>Status</th><th>Dibahas Direksi/Dekom</th><th>Disampaikan ke OJK</th><th></th></tr></thead><tbody>
      <tr v-for="p in profiles.data" :key="p.id"><td class="t-main"><Link :href="`/risk-profiles/${p.id}`" class="code-link">{{ p.semester === 1 ? 'Juni' : 'Desember' }} {{ p.year }}</Link><div class="t-sub">{{ p.bank_type === 'bprs' ? 'BPR Syariah' : 'BPR' }}</div></td><td class="t-sub">{{ p.assessor || p.creator?.name || '—' }}<div class="hint">{{ fmt.date(p.assessed_at) }}</div></td>
        <td><span v-if="p.composite_final || p.composite_rating" class="lv" :class="`lv-${RLV[p.composite_final || p.composite_rating]}`"><i></i>{{ rating(p.composite_final || p.composite_rating) }}</span><span v-else class="muted">—</span></td>
        <td><Pill :value="p.status === 'final' ? 'Final' : 'Draf'" :tone="p.status === 'final' ? 'ok' : 'warn'" /></td>
        <td class="t-sub">{{ p.board_reviewed_at ? fmt.date(p.board_reviewed_at) : (p.status === 'final' ? 'belum' : '—') }}</td>
        <td><span v-if="p.reported_at" class="t-sub">{{ fmt.date(p.reported_at) }}<div class="hint">{{ p.report_ref }}</div></span><span v-else-if="p.status === 'final'" class="pill warn">belum disampaikan</span><span v-else class="muted">—</span></td>
        <td><span class="row" style="justify-content:flex-end"><Link :href="`/risk-profiles/${p.id}`" class="btn sm c-blue">{{ p.status === 'draft' && can.write ? 'Nilai' : 'Lihat' }}</Link><ConfirmButton v-if="can.delete && p.status === 'draft'" :href="`/risk-profiles/${p.id}`" /></span></td></tr>
      <tr v-if="!profiles.data.length"><td colspan="7" class="hint">Belum ada penilaian profil risiko. Buat penilaian untuk posisi {{ due.label }}.</td></tr>
    </tbody></table></div><Pagination :data="profiles" /></div>
    <div class="card" style="grid-column:span 4"><div class="card-h"><h3>Tren peringkat komposit</h3><span class="sub">1 = Low · 5 = High</span></div><div class="card-b"><Chart v-if="trendChart" :option="trendChart" height="220px" /><p v-else class="hint">Belum ada penilaian final.</p></div></div>
    <div class="card" style="grid-column:span 6"><div class="card-h"><h3>Jenis risiko yang dinilai</h3><span class="sub">{{ bank.type_label }}</span></div><div class="card-b flush tbl-wrap"><table class="tbl"><thead><tr><th>Kode</th><th>Jenis risiko</th><th>Kewajiban</th><th>Terakhir</th></tr></thead><tbody>
      <tr v-for="t in types" :key="t.key"><td class="mono">{{ t.code }}</td><td class="t-main wrap">{{ t.label }}<div class="t-sub">{{ t.desc }}</div></td><td><Pill :value="t.mandatory ? 'Wajib' : 'Bertahap'" :tone="t.mandatory ? 'ok' : 'warn'" /><div class="hint">{{ t.phase === 'all' ? 'seluruh bank' : 'modal inti ≥ ambang' }}</div></td>
        <td>{{ rating(latest?.items.find((i) => i.risk_type === t.key)?.level) }}</td></tr>
    </tbody></table></div></div>
    <div class="card" style="grid-column:span 6"><div class="card-h"><h3>Matriks tingkat risiko</h3><span class="sub">inheren × KPMR</span></div><div class="card-b flush tbl-wrap"><table class="tbl"><thead><tr><th>Inheren \ KPMR</th><th v-for="(n, k) in ratings.kpmr" :key="k" class="num" :title="n">{{ k }}</th></tr></thead><tbody>
      <tr v-for="(row, i) in ratings.matrix" :key="i"><td class="t-sub" style="white-space:nowrap">{{ i }} · {{ ratings.inherent[i] }}</td><td v-for="(v, k) in row" :key="k" class="num"><span class="score" :class="`lv-${RLV[v]}`">{{ v }}</span></td></tr>
    </tbody></table><p class="hint" style="padding:8px 12px">KPMR: {{ Object.entries(ratings.kpmr).map(([k, v]) => `${k} ${v}`).join(' · ') }}. Matriks bawaan dapat disesuaikan di konfigurasi server agar sama dengan lampiran SEOJK yang berlaku.</p></div></div>
  </div>
  <CrudModal :show="newModal" title="Penilaian profil risiko baru" :fields="newFields" :item="null" url="/risk-profiles" method="post" @close="newModal = false" />
</template>
