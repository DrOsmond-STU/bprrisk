<script setup>
/* Rekap per kantor (Kantor Pusat & Kantor Cabang) dengan baris total konsolidasi; nama kantor membuka tampilan kantor itu. */
import { Link } from '@inertiajs/vue3';
import { fmt } from '../lib/format';
defineProps({ data: { type: Object, required: true }, href: { type: String, default: '/dashboard' } });
</script>
<template>
  <div class="card-b flush tbl-wrap">
    <table class="tbl office-tbl">
      <thead><tr><th>Kantor</th><th class="num">Risiko aktif</th><th class="num">Tinggi+</th><th class="num">Eskalasi</th><th class="num">Rata-rata residual</th><th>Eksposur residual</th><th class="num">Insiden {{ data.year }}</th><th class="num">Kerugian</th><th class="num">KRI waspada/kritis</th><th class="num">AP terlambat</th></tr></thead>
      <tbody>
        <tr v-for="o in data.rows" :key="o.key">
          <td class="t-main"><Link :href="`${href}?office=${o.key}`" class="code-link">{{ o.name }}</Link><div class="t-sub">{{ o.type === 'hq' ? 'Kantor Pusat' : 'Kantor Cabang' }} · {{ o.units }} unit</div></td>
          <td class="num">{{ o.risks }}</td>
          <td class="num"><b v-if="o.high" style="color:var(--bad-ink)">{{ o.high }}</b><span v-else class="muted">0</span></td>
          <td class="num">{{ o.escalate }}</td>
          <td class="num">{{ o.avg || '—' }}</td>
          <td style="min-width:170px"><div class="row" style="gap:8px;align-items:center"><span class="mono" style="min-width:64px">{{ fmt.short(o.exposure) }}</span><span class="bar" style="flex:1;height:6px;background:var(--line);border-radius:4px;overflow:hidden"><i :style="`display:block;height:100%;width:${o.share}%;background:var(--accent)`"></i></span><span class="hint" style="min-width:42px;text-align:right">{{ o.share }}%</span></div></td>
          <td class="num">{{ o.incidents }}<span v-if="o.incidents_open" class="hint"> ({{ o.incidents_open }} terbuka)</span></td>
          <td class="num" style="white-space:nowrap">{{ o.loss ? fmt.short(o.loss) : '—' }}</td>
          <td class="num">{{ o.kri_alert }}</td>
          <td class="num"><b v-if="o.plans_overdue" style="color:var(--bad-ink)">{{ o.plans_overdue }}</b><span v-else class="muted">0</span></td>
        </tr>
      </tbody>
      <tfoot><tr style="font-weight:700"><td>Konsolidasi</td><td class="num">{{ data.total.risks }}</td><td class="num">{{ data.total.high }}</td><td class="num">{{ data.total.escalate }}</td><td class="num">{{ data.total.avg || '—' }}</td><td><span class="mono">{{ fmt.short(data.total.exposure) }}</span></td><td class="num">{{ data.total.incidents }}</td><td class="num" style="white-space:nowrap">{{ data.total.loss ? fmt.short(data.total.loss) : '—' }}</td><td class="num">{{ data.total.kri_alert }}</td><td class="num">{{ data.total.plans_overdue }}</td></tr></tfoot>
    </table>
  </div>
</template>
