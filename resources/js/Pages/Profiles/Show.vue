<script setup>
import { computed, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PageHead from '../../Components/PageHead.vue';
import Field from '../../Components/Field.vue';
import Kpi from '../../Components/Kpi.vue';
import { fmt } from '../../lib/format';
const props = defineProps({ profile: Object, items: Array, live: Object, previous: Object, ratings: Object, pillars: Object, regulation: Object, can: Object });
const RLV = { 1: 'l', 2: 'lm', 3: 'm', 4: 'h', 5: 'vh' };
const p = computed(() => props.profile);
const initial = (x, items) => ({ assessor: x.assessor || '', assessed_at: x.assessed_at ? String(x.assessed_at).slice(0, 10) : '', conclusion: x.conclusion || '', composite_final: x.composite_final, composite_reason: x.composite_reason || '',
  items: items.map((i) => ({ id: i.id, inherent_rating: i.inherent_rating, kpmr_rating: i.kpmr_rating, weight: i.weight, inherent_analysis: i.inherent_analysis || '', kpmr_analysis: i.kpmr_analysis || '' })) });
const form = useForm(initial(props.profile, props.items));
// sinkronkan form setelah simpan/finalisasi (props diperbarui server)
watch(() => [props.profile, props.items], ([x, items]) => { const v = initial(x, items); Object.assign(form, v); form.defaults(v); });
const row = (id) => form.items.find((i) => i.id === id);
const levelOf = (inh, kpmr) => (inh && kpmr ? props.ratings.matrix[inh]?.[kpmr] ?? null : null);
const liveLevel = (it) => (props.can.edit ? levelOf(row(it.id).inherent_rating, row(it.id).kpmr_rating) : it.level);
const composite = computed(() => {
  let s = 0; let w = 0;
  for (const it of props.items) { const lv = liveLevel(it); const wt = Number(props.can.edit ? row(it.id).weight : it.weight) || 0; if (lv && wt > 0) { s += lv * wt; w += wt; } }
  return w ? Math.max(1, Math.min(5, Math.round(s / w))) : null;
});
const rating = (v, scale = 'level') => (v ? `${v} · ${props.ratings[scale][v]}` : '—');
const filled = computed(() => props.items.filter((it) => liveLevel(it)).length);
const reg = (it) => (props.can.edit && props.live ? props.live[it.risk_type] : it.register) || null;
const save = () => form.put(`/risk-profiles/${p.value.id}/items`, { preserveScroll: true });
const finalize = () => { if (confirm('Finalkan profil risiko? Penilaian tidak dapat diubah lagi.')) form.put(`/risk-profiles/${p.value.id}/items`, { preserveScroll: true, onSuccess: () => router.post(`/risk-profiles/${p.value.id}/finalize`, {}, { preserveScroll: true }) }); };
const gov = useForm({ board_reviewed_at: props.profile.board_reviewed_at ? String(props.profile.board_reviewed_at).slice(0, 10) : '', board_review_note: props.profile.board_review_note || '', reported_at: props.profile.reported_at ? String(props.profile.reported_at).slice(0, 10) : '', report_ref: props.profile.report_ref || '' });
const saveGov = () => gov.put(`/risk-profiles/${p.value.id}/governance`, { preserveScroll: true });
const opts = (scale) => Object.fromEntries(Object.entries(props.ratings[scale]).map(([k, v]) => [k, `${k} · ${v}`]));
</script>
<template>
  <Head :title="p.label" />
  <PageHead :kicker="`Profil Risiko · ${regulation.code}`" :title="p.label" :sub="p.status === 'final' ? `Difinalkan ${fmt.datetime(p.finalized_at)}` : 'Draf — nilai peringkat risiko inheren dan KPMR setiap jenis risiko beserta analisisnya, tetapkan peringkat komposit, lalu finalkan.'">
    <Link href="/risk-profiles" class="btn ghost c-indigo">Kembali</Link>
    <a :href="`/risk-profiles/${p.id}/pdf`" class="btn c-orange"><Icon name="file" />PDF</a>
    <button v-if="can.edit" type="button" class="btn c-blue" :disabled="form.processing" @click="save">Simpan</button>
    <button v-if="can.edit" type="button" class="btn c-green" :disabled="form.processing" @click="finalize">Finalkan</button>
  </PageHead>
  <div class="kpis">
    <Kpi label="Peringkat komposit (perhitungan)" :value="rating(composite)" :level="composite ? RLV[composite] : undefined" sub="rata-rata tertimbang tingkat risiko" />
    <Kpi label="Peringkat komposit ditetapkan" :value="rating(can.edit ? form.composite_final : (p.composite_final || p.composite_rating))" :level="(can.edit ? form.composite_final : p.composite_final) ? RLV[can.edit ? form.composite_final : p.composite_final] : undefined" :sub="previous ? `sebelumnya ${rating(previous.composite)} (${previous.label})` : 'belum ada profil final sebelumnya'" />
    <Kpi label="Jenis risiko dinilai" :value="`${filled}/${items.length}`" :level="filled === items.length ? 'l' : 'm'" />
    <Kpi label="Status" :value="p.status === 'final' ? 'Final' : 'Draf'" :level="p.status === 'final' ? 'l' : 'm'" :sub="p.bank_type === 'bprs' ? 'BPR Syariah' : 'BPR'" />
  </div>
  <div class="s-grid">
    <div class="card" style="grid-column:span 7"><div class="card-h"><h3>Ringkasan tingkat risiko</h3></div><div class="card-b flush tbl-wrap"><table class="tbl"><thead><tr><th>Jenis risiko</th><th>Inheren</th><th>KPMR</th><th>Tingkat risiko</th><th>Sebelumnya</th></tr></thead><tbody>
      <tr v-for="it in items" :key="it.id"><td class="t-main">{{ it.meta.label }}<span v-if="!it.mandatory" class="pill warn" style="margin-left:6px">bertahap</span></td>
        <td>{{ rating(can.edit ? row(it.id).inherent_rating : it.inherent_rating, 'inherent') }}</td><td>{{ rating(can.edit ? row(it.id).kpmr_rating : it.kpmr_rating, 'kpmr') }}</td>
        <td><span v-if="liveLevel(it)" class="lv" :class="`lv-${RLV[liveLevel(it)]}`"><i></i>{{ rating(liveLevel(it)) }}</span><span v-else class="muted">—</span></td>
        <td class="t-sub">{{ it.previous ? rating(it.previous) : '—' }}<span v-if="it.previous && liveLevel(it) && it.previous !== liveLevel(it)" :style="`color:var(${liveLevel(it) > it.previous ? '--bad-ink' : '--ok-ink'})`"> {{ liveLevel(it) > it.previous ? '▲ memburuk' : '▼ membaik' }}</span></td></tr>
    </tbody></table></div></div>
    <div class="card" style="grid-column:span 5"><div class="card-h"><h3>Informasi & penetapan komposit</h3></div><div class="card-b form-grid">
      <Field v-model="form.assessor" label="Penyusun" :disabled="!can.edit" /><Field v-model="form.assessed_at" type="date" label="Tanggal penilaian" :disabled="!can.edit" />
      <Field v-model.number="form.composite_final" type="select" label="Peringkat komposit ditetapkan" :options="opts('level')" empty="Sama dengan perhitungan" :disabled="!can.edit" span />
      <Field v-model="form.composite_reason" type="textarea" label="Alasan penetapan (wajib bila berbeda dari perhitungan)" :rows="2" :disabled="!can.edit" span />
    </div></div>
  </div>
  <div v-for="it in items" :key="it.id" class="card">
    <div class="card-h"><h3><span class="mono muted" style="margin-right:6px">{{ it.meta.code }}</span>{{ it.meta.label }}</h3><span class="sub">{{ it.mandatory ? 'wajib dinilai' : 'penerapan bertahap (opsional)' }}</span></div>
    <div class="card-b">
      <p class="hint" style="margin-top:0">{{ it.meta.desc }}</p>
      <div v-if="reg(it)" class="row" style="gap:8px;flex-wrap:wrap;margin-bottom:10px">
        <span class="pill">Risk Register: {{ reg(it).risks }} risiko aktif</span><span class="pill" :class="reg(it).above_tolerance ? 'bad' : 'ok'">{{ reg(it).above_tolerance }} melampaui toleransi</span><span class="pill">skor residual tertinggi {{ reg(it).max_score || '—' }}</span><span v-if="reg(it).exposure" class="pill">eksposur residual {{ fmt.money(reg(it).exposure) }}</span><span v-if="reg(it).incidents" class="pill warn">{{ reg(it).incidents }} insiden 6 bln · kerugian {{ fmt.money(reg(it).loss) }}</span>
      </div>
      <p v-else class="hint">Belum ada risiko aktif di Risk Register yang dipetakan ke jenis risiko ini (melalui taksonomi berkode {{ it.meta.code }}).</p>
      <div class="s-grid" style="gap:14px">
        <div style="grid-column:span 6">
          <h4 style="margin:0 0 6px">Risiko inheren</h4>
          <ul class="hint" style="margin:0 0 8px;padding-left:18px"><li v-for="x in it.meta.inherent" :key="x">{{ x }}</li></ul>
          <div class="form-grid"><Field v-if="can.edit" v-model.number="row(it.id).inherent_rating" type="select" label="Peringkat inheren" :options="opts('inherent')" empty="—" /><div v-else><div class="hint">Peringkat inheren</div><b>{{ rating(it.inherent_rating, 'inherent') }}</b></div>
            <Field v-if="can.edit" v-model.number="row(it.id).weight" type="number" label="Bobot komposit" min="0" step="0.5" /><div v-else><div class="hint">Bobot komposit</div><b>{{ it.weight }}</b></div></div>
          <Field v-if="can.edit" v-model="row(it.id).inherent_analysis" type="textarea" label="Analisis risiko inheren" :rows="4" span /><p v-else class="fg2 wrap" style="white-space:pre-line">{{ it.inherent_analysis || '—' }}</p>
        </div>
        <div style="grid-column:span 6">
          <h4 style="margin:0 0 6px">Kualitas penerapan manajemen risiko (KPMR)</h4>
          <ul class="hint" style="margin:0 0 8px;padding-left:18px"><li v-for="(x, k) in pillars" :key="k">{{ x }}</li></ul>
          <Field v-if="can.edit" v-model.number="row(it.id).kpmr_rating" type="select" label="Peringkat KPMR" :options="opts('kpmr')" empty="—" /><div v-else><div class="hint">Peringkat KPMR</div><b>{{ rating(it.kpmr_rating, 'kpmr') }}</b></div>
          <Field v-if="can.edit" v-model="row(it.id).kpmr_analysis" type="textarea" label="Analisis KPMR (per pilar)" :rows="4" span /><p v-else class="fg2 wrap" style="white-space:pre-line">{{ it.kpmr_analysis || '—' }}</p>
        </div>
      </div>
    </div>
  </div>
  <div class="card"><div class="card-h"><h3>Kesimpulan dan rencana tindak</h3></div><div class="card-b"><Field v-if="can.edit" v-model="form.conclusion" type="textarea" label="Kesimpulan profil risiko dan langkah perbaikan" :rows="4" /><p v-else class="fg2 wrap" style="white-space:pre-line">{{ p.conclusion || '—' }}</p></div></div>
  <div v-if="p.status === 'final'" class="card"><div class="card-h"><h3>Tindak lanjut: pembahasan dan penyampaian ke OJK</h3><span class="sub">pengawasan aktif Direksi & Dewan Komisaris · pelaporan profil risiko</span></div><div class="card-b">
    <div class="form-grid">
      <Field v-model="gov.board_reviewed_at" type="date" label="Tanggal dibahas Direksi & Dewan Komisaris" :disabled="!can.govern" :error="gov.errors.board_reviewed_at" />
      <Field v-model="gov.reported_at" type="date" label="Tanggal disampaikan ke OJK" :disabled="!can.govern" :error="gov.errors.reported_at" />
      <Field v-model="gov.board_review_note" type="textarea" label="Hasil pembahasan / arahan Direksi & Dewan Komisaris" :rows="3" :disabled="!can.govern" :error="gov.errors.board_review_note" span />
      <Field v-model="gov.report_ref" label="Nomor surat / referensi penyampaian" :disabled="!can.govern" :error="gov.errors.report_ref" span />
    </div>
    <div class="row between" style="margin-top:10px"><span class="hint">Batas waktu dan tata cara penyampaian mengikuti ketentuan OJK yang berlaku.</span><button v-if="can.govern" type="button" class="btn c-green" :disabled="gov.processing" @click="saveGov">Simpan tindak lanjut</button></div>
  </div></div>
  <div v-if="form.errors && Object.keys(form.errors).length" class="alert-box bad"><Icon name="alert" /><span>{{ Object.values(form.errors)[0] }}</span></div>
</template>
