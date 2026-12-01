<script setup>
import { ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import Icon from '../../Components/Icon.vue';
const props = defineProps({ status: String });
const form = useForm({ email: '', password: '' });
const show = ref(false);
const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>
<template>
  <Head title="Masuk" />
  <div class="login">
    <section class="brandside">
      <div class="brand"><span class="brand-mark" aria-hidden="true"><i v-for="(k, i) in ['l', 'm', 'h', 'm', 'h', 'vh', 'h', 'vh', 'vh']" :key="i" :style="`background:var(--lv-${k})`"></i></span><span><b>BPR RISK</b><small>MANAJEMEN SISTEM · <span class="nw">POJK 13/POJK.03/2015</span> · <span class="nw">POJK 23/POJK.03/2018</span></small></span></div>
      <div class="claim">
        <div class="comply" aria-label="Standar dan regulasi yang dipenuhi"><span><Icon name="shield" :size="14" />ISO 31000:2018</span><span><Icon name="book" :size="14" />POJK 13/POJK.03/2015 (BPR)</span><span><Icon name="book" :size="14" />POJK 23/POJK.03/2018 (BPR Syariah)</span></div>
        <h2>Manajemen risiko terintegrasi untuk Bank Perekonomian Rakyat, sesuai ketentuan OJK.</h2>
        <p>Risk register, matriks & evaluasi, mitigasi, kontrol, KRI, insiden, profil risiko semesteran, kajian produk dan aktivitas baru, persetujuan berjenjang, dan pelaporan — dalam satu platform.</p>
        <div class="reg">
          <h3>Sesuai ketentuan OJK untuk BPR dan BPR Syariah</h3>
          <p><span class="nw">POJK 13/POJK.03/2015</span> tentang Penerapan Manajemen Risiko bagi BPR dan <span class="nw">POJK 23/POJK.03/2018</span> tentang Penerapan Manajemen Risiko bagi BPRS. Selain proses ISO 31000, aplikasi ini mengikuti ketentuan tersebut:</p>
          <ul>
            <li><b>Empat pilar penerapan</b> — pengawasan aktif Direksi &amp; Dewan Komisaris; kebijakan, prosedur &amp; limit; proses dan sistem informasi manajemen risiko; pengendalian intern</li>
            <li><b>Jenis risiko sesuai POJK</b> — kredit, operasional, kepatuhan, likuiditas, reputasi, stratejik, serta imbal hasil dan investasi bagi BPR Syariah</li>
            <li><b>Profil risiko semesteran</b> — risiko inheren × kualitas penerapan manajemen risiko (KPMR), 5 peringkat, dan peringkat komposit</li>
            <li><b>Kajian produk &amp; aktivitas baru</b>, SKMR/Pejabat Eksekutif MR, Komite Manajemen Risiko, dan Dewan Pengawas Syariah</li>
          </ul>
        </div>
      </div>
    </section>
    <section class="formside">
      <form class="lcard" novalidate @submit.prevent="submit">
        <h1>Masuk ke BPR RISK MANAJEMEN SISTEM</h1>
        <p class="sub">Sistem manajemen risiko BPR &amp; BPR Syariah<br><span class="nw">POJK 13/POJK.03/2015</span> · <span class="nw">POJK 23/POJK.03/2018</span></p>
        <div v-if="status" class="alert-box info" role="status" style="margin-bottom:14px">{{ status }}</div>
        <div v-if="form.errors.email || form.errors.password" class="alert-box bad" role="alert" style="margin-bottom:14px">{{ form.errors.email || form.errors.password }}</div>
        <div class="field"><label for="email">Alamat email</label><input id="email" v-model="form.email" class="inp" type="email" autocomplete="username" inputmode="email" required autofocus maxlength="160"></div>
        <div class="field"><label for="pass">Kata sandi</label>
          <div class="row" style="gap:6px"><input id="pass" v-model="form.password" class="inp" :type="show ? 'text' : 'password'" autocomplete="current-password" required style="flex:1"><button type="button" class="icon-btn c-cyan" :aria-label="show ? 'Sembunyikan' : 'Tampilkan'" @click="show = !show"><Icon name="search" /></button></div>
        </div>
        <div style="height:6px"></div>
        <button class="btn full c-blue" type="submit" :disabled="form.processing">{{ form.processing ? 'Memeriksa…' : 'Masuk' }}</button>
        <p class="foot">Akses hanya untuk pengguna terdaftar. Lupa kata sandi? Hubungi administrator BPR RISK MANAJEMEN SISTEM di organisasi Anda. Setiap percobaan masuk dicatat.</p>
      </form>
    </section>
  </div>
</template>
