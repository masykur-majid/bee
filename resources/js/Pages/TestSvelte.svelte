<script>
    // Menangkap data (props) yang dikirim dari Controller/Route Laravel
    let { namaSiswa, waktuMenit } = $props();
</script>

<div class="p-8">
    <h1 class="text-2xl font-bold">Halo, {namaSiswa}!</h1>
    <p class="mt-2">Waktu ujian kamu adalah {waktuMenit} menit.</p>
</div>