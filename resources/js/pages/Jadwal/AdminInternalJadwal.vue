<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import debounce from 'lodash/debounce';
import { ref, watch } from 'vue';
import { toast } from 'vue3-toastify';

// --- Interface & Props ---
interface Peserta {
    id: number;
    bagian: string;
    nrp: string;
}

interface Jadwal {
    id: number;
    tanggal?: string;
    tanggal_mulai?: string;
    nama_kegiatan?: string;
    detail: { nama_diklat: string } | null;
    nama_pengajar?: string;
    penyelenggara?: string;
    tempat?: string;
    peserta?: Peserta[];
    hlc?: any[];
    eksternal?: any[];
    aksi?: boolean;
    kehadiranHariIni?: Kehadiran | null;
    token_links?: {
        pree?: string | null;
        post?: string | null;
        evaluasi?: string | null;
    };
    user_status?: {
        pree_done?: boolean;
        post_done?: boolean;
    };
    meeting?: {
        id: number;
        link_zoom?: string | null;
    } | null;
}

interface Kehadiran {
    id: number;
    tanggal?: string;
    status?: string;
    jam_masuk?: string;
    jam_keluar?: string;
}

const props = defineProps<{
    jadwalInternal: Jadwal[];
    jadwalHLC: any[];
    jadwalEksternal: any[];
    filters: { search: string };
    templates: any[];
    meet: Jadwal['meeting'];
    today: string;
    auth: {
        user: {
            id: number;
            name: string;
            roles: string | string[]; // <-- allow single or multiple roles
        } | null;
    };
}>();

// --- State ---
const activeTab = ref('internal');
const search = ref(props.filters.search || '');

// --- Functions ---
const formatDate = (date: string) => {
    if (!date) return '-';
    return new Date(date).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
};

// Debounced Search
const performSearch = debounce((value: string) => {
    router.get(
        '/Jadwal',
        { search: value },
        { preserveState: true, replace: true },
    );
}, 500);

watch(search, (newValue) => {
    performSearch(newValue);
});

function goHP() {
    router.get('/NoHP');
}

const dateKey = (dateStr: string) => dateStr.slice(0, 10);

const todayKey = () => {
    return props.today;
};

// helper waktu
const isPelatihanAktif = (tanggalMulai: string, tanggalSelesai: string) => {
    const today = todayKey();

    return today >= dateKey(tanggalMulai) && today <= dateKey(tanggalSelesai);
};

// konfirmasi hadir HLC
// const konfirmasiHLC = (id: number, status: string) => {
//     const action = status === 'Hadir' ? 'Hadir' : 'tolak';
//     if (
//         confirm(
//             `Apakah Anda yakin ingin ${action} keikutsertaan Anda dalam HLC ini?`,
//         )
//     ) {
//         router.post(
//             route('diklat.hlc.admin.konfirmasi-hadir', id),
//             {
//                 status: status,
//             },
//             {
//                 onSuccess: () => {
//                     toast.success(`Anda telah ${action} keikutsertaan Anda!`);
//                 },
//             },
//         );
//     }
// };
// const konfirmasiEksternal = (id: number, status: string) => {
//     const action = status === 'Hadir' ? 'Hadir' : 'tolak';
//     if (
//         confirm(
//             `Apakah Anda yakin ingin ${action} keikutsertaan Anda dalam Eksternal ini?`,
//         )
//     ) {
//         router.post(
//             route('diklat.eksternal.admin.konfirmasi-hadir', id),
//             {
//                 status: status,
//             },
//             {
//                 onSuccess: () => {
//                     toast.success(`Anda telah ${action} keikutsertaan Anda!`);
//                 },
//             },
//         );
//     }
// };

function history() {
    router.get('/JadwalDiklat/Histori');
}
// role
const rawRole = props.auth.user?.roles || [];
const roles = Array.isArray(rawRole) ? rawRole : [rawRole];

const lihatDokumen = (dokumen: string) => {
    window.open(`/storage/${dokumen}`, '_blank');
};

const lihatDokumenEksternal = (id: number) => {
    window.open(
        `/RencanaDiklat/RPT/PN/preview/${id}`,
        '_blank',
        'noopener,noreferrer',
    );
};
const lihatDokumenHLC = (id: number) => {
    window.open(`/HLC/Home/preview/${id}`, '_blank', 'noopener,noreferrer');
};

// helper hari terakhir
const isHariTerakhir = (tanggalSelesai: string) => {
    return todayKey() === dateKey(tanggalSelesai);
};

const belumMulai = (tanggalMulai: string) => {
    return todayKey() < dateKey(tanggalMulai);
};

// function open modal upload bukti

const showUploadModal = ref(false);

const selectedPelatihan = ref<any>(null);

const formUpload = ref({
    dokumen: null as File | null,
});

const jenisUpload = ref<'hlc' | 'eksternal'>('eksternal');
// buka modal
function openModalUpload(data: any, type: 'hlc' | 'eksternal') {
    selectedPelatihan.value = data;
    jenisUpload.value = type;
    showUploadModal.value = true;
}

// tutup modal
function closeUploadModal() {
    showUploadModal.value = false;

    formUpload.value.dokumen = null;

    selectedPelatihan.value = null;
}

// ambil file
function handleFileUpload(event: Event) {
    const target = event.target as HTMLInputElement;

    if (target.files && target.files[0]) {
        formUpload.value.dokumen = target.files[0];
    }
}

// submit upload
// Eksternal
function submitUpload() {
    if (!formUpload.value.dokumen) {
        toast.error('Silakan upload dokumen terlebih dahulu!');
        return;
    }

    const formData = new FormData();

    formData.append('dokumen', formUpload.value.dokumen);

    router.post(
        route('diklat.eksternal.upload-bukti', selectedPelatihan.value.id),
        formData,
        {
            forceFormData: true,

            onSuccess: () => {
                toast.success('Bukti kehadiran berhasil dikirim!');

                closeUploadModal();
            },
        },
    );
}

// HLC
function submitUploadHLC() {
    if (!formUpload.value.dokumen) {
        toast.error('Silakan upload dokumen terlebih dahulu!');
        return;
    }

    const formData = new FormData();

    formData.append('dokumen', formUpload.value.dokumen);

    router.post(
        route('diklat.hlc.upload-bukti', selectedPelatihan.value.id),
        formData,
        {
            forceFormData: true,

            onSuccess: () => {
                toast.success('Bukti kehadiran berhasil dikirim!');

                closeUploadModal();
            },
        },
    );
}

// cek absen hari ini eksternal
const sudahAbsenHariIni = (eks: any) => {
    return !!eks.kehadiran_hari_ini;
};
// cek absen hari ini hlc
const sudahAbsenHariIniHLC = (hlc: any) => {
    return !!hlc.kehadiran_hari_ini;
};

// Eksternal absen hari ini
const absenHariIni = (eks: any) => {
    router.post(
        route('diklat.eksternal.absen', eks.id),
        {},
        {
            onSuccess: () => {
                toast.success('Absen berhasil!');
            },
        },
    );
};

// HLC absen hari ini
const absenHariIniHLC = (hlc: any) => {
    router.post(
        route('diklat.hlc.absen', hlc.id),
        {},
        {
            onSuccess: () => {
                toast.success('Absen berhasil!');
            },
        },
    );
};
</script>

<template>
    <Head title="Jadwal Diklat Saya" />

    <AppLayout>
        <div class="space-y-4 p-4 md:space-y-6 md:p-6 lg:p-8">
            <!-- Header Section -->
            <div class="flex flex-col gap-1">
                <h1
                    class="text-xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-white"
                >
                    Jadwal Diklat Saya
                </h1>
                <p
                    class="text-xs text-slate-500 md:text-sm dark:text-slate-400"
                >
                    Daftar seluruh pelatihan mendatang yang Anda ikuti.
                </p>
            </div>

            <!-- Search & Tabs Container -->
            <div
                class="sticky top-0 z-10 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:relative dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="relative w-full">
                    <span
                        class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"
                    >
                        <svg
                            class="h-4 w-4"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                            />
                        </svg>
                    </span>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari kegiatan..."
                        class="h-10 w-full rounded-xl border border-slate-300 bg-slate-50 pr-4 pl-10 text-sm focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800"
                    />
                </div>

                <!-- Horizontal Tabs: Scrollable on Mobile -->
                <div
                    class="no-scrollbar flex gap-2 overflow-x-auto border-t border-slate-100 pt-3 pb-1 dark:border-slate-800"
                >
                    <button
                        v-for="tab in ['internal', 'hlc', 'eksternal']"
                        :key="tab"
                        @click="activeTab = tab"
                        :class="[
                            'flex-1 rounded-lg px-4 py-2 text-xs font-bold whitespace-nowrap capitalize transition-all sm:flex-none',
                            activeTab === tab
                                ? 'bg-blue-600 text-white shadow-md shadow-blue-500/20'
                                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800',
                        ]"
                    >
                        {{ tab }}
                    </button>
                </div>
            </div>
            <div class="flex gap-3">
                <!-- <button
                    v-if="roles.includes('admin_diklat')"
                    @click="goHP"
                    class="flex w-48 justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 via-cyan-500 to-emerald-400 bg-[length:200%_100%] bg-left py-3 font-semibold text-white shadow-lg transition-all duration-500 hover:scale-[1.01] hover:bg-right"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="24"
                        height="24"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="#ffffff"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="lucide lucide-smartphone-icon lucide-smartphone"
                    >
                        <rect
                            width="14"
                            height="20"
                            x="5"
                            y="2"
                            rx="2"
                            ry="2"
                        />
                        <path d="M12 18h.01" />
                    </svg>
                    Tambah Nomor HP
                </button> -->
                <button
                    class="flex w-28 justify-center gap-2 rounded-xl bg-gradient-to-r from-green-600 via-cyan-500 to-emerald-400 bg-[length:200%_100%] bg-left py-3 font-semibold text-white shadow-lg transition-all duration-500 hover:scale-[1.01] hover:bg-right"
                    @click="history"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="24"
                        height="24"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="#ffffff"
                        stroke-width="1"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="lucide lucide-clipboard-clock-icon lucide-clipboard-clock"
                    >
                        <path d="M16 14v2.2l1.6 1" />
                        <path d="M16 4h2a2 2 0 0 1 2 2v.832" />
                        <path d="M8 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h2" />
                        <circle cx="16" cy="16" r="6" />
                        <rect x="8" y="2" width="8" height="4" rx="1" />
                    </svg>
                    History
                </button>
            </div>

            <!-- Content Area -->
            <div
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <!-- 1. JADWAL INTERNAL -->
                <div v-if="activeTab === 'internal'">
                    <!-- Desktop Table -->
                    <div class="hidden overflow-x-auto md:block">
                        <table
                            v-if="jadwalInternal.length"
                            class="w-full text-left text-sm"
                        >
                            <thead
                                class="bg-slate-50 text-[10px] font-bold tracking-widest text-slate-500 uppercase dark:bg-slate-800/50"
                            >
                                <tr>
                                    <th class="px-6 py-4">Nama Kegiatan</th>
                                    <th class="px-6 py-4">Pengajar</th>
                                    <th class="px-6 py-4">Lokasi</th>
                                    <th class="px-6 py-4">Tanggal</th>
                                    <th class="px-6 py-4">Link</th>
                                    <th class="px-6 py-4">Test</th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-slate-100 dark:divide-slate-800"
                            >
                                <tr
                                    v-for="item in jadwalInternal"
                                    :key="item.id"
                                    class="transition-colors hover:bg-slate-50"
                                >
                                    <td
                                        class="px-6 py-4 font-bold text-blue-600"
                                    >
                                        {{ item.detail?.nama_diklat }}
                                    </td>
                                    <td class="px-6 py-4 font-medium">
                                        {{ item.nama_pengajar }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-500">
                                        {{ item.tempat }}
                                    </td>
                                    <td class="px-6 py-4 font-mono text-xs">
                                        {{ formatDate(item.tanggal!) }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <a
                                            v-if="item.meeting?.link_zoom"
                                            :href="item.meeting.link_zoom"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700"
                                        >
                                            Gabung Zoom
                                        </a>

                                        <span v-else class="text-gray-500"
                                            >-</span
                                        >
                                    </td>
                                    <td class="px-6 py-4">
                                        <!-- Jika pelatihan belum di-start oleh admin -->
                                        <span
                                            v-if="!item.aksi"
                                            class="text-xs text-gray-400 italic"
                                        >
                                            Belum dimulai
                                        </span>

                                        <!-- Jika sudah di-start, tampilkan secara bergantian berdasarkan progress -->
                                        <template v-else>
                                            <!-- 1. Jika Pre-Test belum dikerjakan -->
                                            <a
                                                v-if="
                                                    !item.user_status
                                                        ?.pree_done &&
                                                    item.token_links?.pree
                                                "
                                                :href="item.token_links.pree"
                                                target="_blank"
                                                class="rounded bg-blue-600 px-3 py-1 text-xs text-white shadow-sm hover:bg-blue-700"
                                            >
                                                Mulai Pre-Test
                                            </a>

                                            <!-- 2. Jika Pre-Test sudah, tapi Post-Test belum -->
                                            <a
                                                v-else-if="
                                                    item.user_status
                                                        ?.pree_done &&
                                                    !item.user_status
                                                        ?.post_done &&
                                                    item.token_links?.post
                                                "
                                                :href="item.token_links.post"
                                                target="_blank"
                                                class="rounded bg-emerald-600 px-3 py-1 text-xs text-white shadow-sm hover:bg-emerald-700"
                                            >
                                                Mulai Post-Test
                                            </a>

                                            <!-- 3. Jika Post-Test sudah, lanjut ke Evaluasi -->
                                            <a
                                                v-else-if="
                                                    item.user_status
                                                        ?.post_done &&
                                                    item.token_links?.evaluasi
                                                "
                                                :href="
                                                    item.token_links.evaluasi
                                                "
                                                target="_blank"
                                                class="rounded bg-purple-600 px-3 py-1 text-xs text-white shadow-sm hover:bg-purple-700"
                                            >
                                                Isi Evaluasi
                                            </a>

                                            <!-- 4. Jika semua tahapan telah selesai -->
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600"
                                            >
                                                <svg
                                                    class="h-4 w-4"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M5 13l4 4L19 7"
                                                    />
                                                </svg>
                                                Selesai
                                            </span>
                                        </template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Mobile Card View -->
                    <div
                        class="divide-y divide-slate-100 md:hidden dark:divide-slate-800"
                    >
                        <div
                            v-for="item in jadwalInternal"
                            :key="item.id"
                            class="space-y-3 p-4"
                        >
                            <h4 class="leading-tight font-bold text-blue-600">
                                {{ item.nama_kegiatan }}
                            </h4>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <p
                                        class="text-[10px] font-bold text-slate-400 uppercase"
                                    >
                                        Pengajar
                                    </p>
                                    <p class="font-medium dark:text-slate-300">
                                        {{ item.nama_pengajar }}
                                    </p>
                                </div>
                                <div>
                                    <p
                                        class="text-[10px] font-bold text-slate-400 uppercase"
                                    >
                                        Lokasi
                                    </p>
                                    <p class="font-medium dark:text-slate-300">
                                        {{ item.tempat }}
                                    </p>
                                </div>
                                <div
                                    class="col-span-2 border-t border-slate-50 pt-1"
                                >
                                    <p
                                        class="text-[10px] font-bold text-slate-400 uppercase"
                                    >
                                        Tanggal Pelaksanaan
                                    </p>
                                    <p
                                        class="font-mono text-slate-900 dark:text-white"
                                    >
                                        {{ formatDate(item.tanggal!) }}
                                    </p>
                                </div>
                            </div>
                            <div
                                class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 text-xs dark:border-slate-800"
                            >
                                <div>
                                    <p
                                        class="mb-1 text-[10px] font-bold text-slate-400 uppercase"
                                    >
                                        Link Zoom
                                    </p>
                                    <a
                                        v-if="item.meeting?.link_zoom"
                                        :href="item.meeting.link_zoom"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center rounded-md bg-blue-600 px-3 py-2 font-medium text-white hover:bg-blue-700"
                                    >
                                        Gabung Zoom
                                    </a>
                                    <span v-else class="text-slate-500">-</span>
                                </div>
                                <div>
                                    <p
                                        class="mb-1 text-[10px] font-bold text-slate-400 uppercase"
                                    >
                                        Test
                                    </p>
                                    <span
                                        v-if="!item.aksi"
                                        class="text-xs text-gray-400 italic"
                                    >
                                        Belum dimulai
                                    </span>
                                    <template v-else>
                                        <a
                                            v-if="
                                                !item.user_status?.pree_done &&
                                                item.token_links?.pree
                                            "
                                            :href="item.token_links.pree"
                                            target="_blank"
                                            class="inline-flex rounded bg-blue-600 px-3 py-2 text-xs text-white shadow-sm hover:bg-blue-700"
                                        >
                                            Mulai Pre-Test
                                        </a>
                                        <a
                                            v-else-if="
                                                item.user_status?.pree_done &&
                                                !item.user_status?.post_done &&
                                                item.token_links?.post
                                            "
                                            :href="item.token_links.post"
                                            target="_blank"
                                            class="inline-flex rounded bg-emerald-600 px-3 py-2 text-xs text-white shadow-sm hover:bg-emerald-700"
                                        >
                                            Mulai Post-Test
                                        </a>
                                        <a
                                            v-else-if="
                                                item.user_status?.post_done &&
                                                item.token_links?.evaluasi
                                            "
                                            :href="item.token_links.evaluasi"
                                            target="_blank"
                                            class="inline-flex rounded bg-purple-600 px-3 py-2 text-xs text-white shadow-sm hover:bg-purple-700"
                                        >
                                            Isi Evaluasi
                                        </a>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600"
                                        >
                                            <svg
                                                class="h-4 w-4"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M5 13l4 4L19 7"
                                                />
                                            </svg>
                                            Selesai
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                    <EmptyState v-if="!jadwalInternal.length" />
                </div>

                <div v-if="activeTab === 'hlc'">
                    <!-- DESKTOP VIEW (TABLE) -->
                    <div class="hidden overflow-x-auto md:block">
                        <table
                            v-if="jadwalHLC.length"
                            class="w-full text-left text-sm"
                        >
                            <thead
                                class="bg-slate-50 text-[10px] font-bold tracking-widest text-slate-500 uppercase dark:bg-slate-800/50"
                            >
                                <tr>
                                    <th class="px-6 py-4 text-emerald-600">
                                        Nama Diklat
                                    </th>
                                    <th class="px-6 py-4">Program</th>
                                    <th class="px-6 py-4">Mulai</th>
                                    <th class="px-6 py-4">Aksi / Status</th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-slate-100 dark:divide-slate-800"
                            >
                                <template
                                    v-for="prog in jadwalHLC"
                                    :key="prog.id"
                                >
                                    <tr
                                        v-for="hlc in prog.hlc"
                                        :key="hlc.id"
                                        class="transition-colors hover:bg-slate-50"
                                    >
                                        <td
                                            class="px-6 py-4 font-bold text-emerald-600"
                                        >
                                            {{ hlc.nama_diklat }}
                                        </td>
                                        <td
                                            class="px-6 py-4 text-slate-500 italic"
                                        >
                                            {{ prog.nama_program }}
                                        </td>
                                        <td class="px-6 py-4 font-mono text-xs">
                                            {{ formatDate(hlc.tanggal_mulai) }}
                                        </td>

                                        <!-- Kolom Aksi Desktop -->
                                        <td class="px-6 py-4 font-mono text-xs">
                                            <!-- LOGIKA PESERTA -->
                                            <div v-if="hlc.is_peserta">
                                                <div
                                                    v-if="
                                                        isPelatihanAktif(
                                                            hlc.tanggal_mulai,
                                                            hlc.tanggal_selesai,
                                                        )
                                                    "
                                                >
                                                    <button
                                                        v-if="
                                                            hlc.status ===
                                                                'Setuju' &&
                                                            isHariTerakhir(
                                                                hlc.tanggal_selesai,
                                                            ) &&
                                                            sudahAbsenHariIniHLC(
                                                                hlc,
                                                            )
                                                        "
                                                        @click="
                                                            openModalUpload(
                                                                hlc,
                                                                'hlc',
                                                            )
                                                        "
                                                        class="rounded-lg bg-emerald-600 px-4 py-2 text-white transition hover:bg-emerald-700"
                                                    >
                                                        Upload Bukti
                                                    </button>
                                                    <button
                                                        v-else-if="
                                                            hlc.status ===
                                                                'Setuju' &&
                                                            !sudahAbsenHariIniHLC(
                                                                hlc,
                                                            )
                                                        "
                                                        @click="
                                                            absenHariIniHLC(hlc)
                                                        "
                                                        class="rounded-lg bg-blue-500 px-4 py-2 text-white transition hover:bg-blue-600"
                                                    >
                                                        Absen Hari Ini
                                                    </button>
                                                    <span
                                                        v-else-if="
                                                            hlc.status ===
                                                                'Setuju' &&
                                                            sudahAbsenHariIniHLC(
                                                                hlc,
                                                            )
                                                        "
                                                        class="rounded-full bg-green-100 px-3 py-1.5 text-sm font-medium text-green-700"
                                                        >Sudah Absen Hari
                                                        Ini</span
                                                    >
                                                    <span
                                                        v-else-if="
                                                            hlc.status ===
                                                            'Hadir'
                                                        "
                                                        class="rounded-full bg-amber-100 px-3 py-1.5 text-sm font-medium text-amber-700"
                                                        >Menunggu
                                                        Verifikasi</span
                                                    >
                                                    <span
                                                        v-else-if="
                                                            hlc.status ===
                                                            'approved'
                                                        "
                                                        class="rounded-full bg-green-100 px-3 py-1.5 text-sm font-medium text-green-700"
                                                        >Terverifikasi</span
                                                    >
                                                    <span
                                                        v-else-if="
                                                            hlc.status ===
                                                            'rejected'
                                                        "
                                                        class="rounded-full bg-red-100 px-3 py-1.5 text-sm font-medium text-red-700"
                                                        >Ditolak</span
                                                    >
                                                </div>
                                                <div
                                                    v-else-if="
                                                        belumMulai(
                                                            hlc.tanggal_mulai,
                                                        )
                                                    "
                                                >
                                                    <span
                                                        class="rounded-full bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-500"
                                                        >Belum Waktunya</span
                                                    >
                                                </div>
                                                <div v-else>
                                                    <span
                                                        class="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-600"
                                                        >Pelatihan Selesai</span
                                                    >
                                                </div>
                                            </div>

                                            <!-- LOGIKA ADMIN (TAMPILKAN BADGE ADMIN DI KOLOM AKSI) -->
                                            <div v-else>
                                                <span
                                                    class="inline-flex items-center justify-center rounded-full bg-slate-200 px-3 py-1 text-xs font-bold text-slate-600"
                                                >
                                                    Mode Admin
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- MOBILE VIEW (CARD) - DENGAN NOTIFIKASI ADMIN -->
                    <div
                        class="divide-y divide-slate-100 md:hidden dark:divide-slate-800"
                    >
                        <template v-for="prog in jadwalHLC" :key="prog.id">
                            <div
                                v-for="hlc in prog.hlc"
                                :key="hlc.id"
                                class="space-y-3 p-4"
                            >
                                <!-- Header Card -->
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <div>
                                        <h4
                                            class="text-base leading-tight font-bold text-emerald-600"
                                        >
                                            {{ hlc.nama_diklat }}
                                        </h4>
                                        <p
                                            class="mt-1 text-xs text-slate-500 italic"
                                        >
                                            {{ prog.nama_program }}
                                        </p>
                                    </div>
                                    <button
                                        @click="lihatDokumen(hlc.dokumen)"
                                        class="shrink-0 rounded border border-blue-100 bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-600 active:bg-blue-100"
                                    >
                                        Dokumen
                                    </button>
                                </div>

                                <!-- Info Tanggal -->
                                <div
                                    class="flex items-center gap-2 rounded-lg bg-slate-50 p-2 text-slate-600 dark:bg-slate-800/50"
                                >
                                    <svg
                                        class="h-4 w-4 text-slate-400"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                            stroke-width="2"
                                        />
                                    </svg>
                                    <span class="font-mono text-xs font-bold">{{
                                        formatDate(hlc.tanggal_mulai)
                                    }}</span>
                                </div>

                                <!-- Area Aksi & Status -->
                                <div
                                    class="space-y-3 border-t border-slate-100 pt-2 dark:border-slate-800"
                                >
                                    <!-- LOGIKA PESERTA MOBILE -->
                                    <div
                                        v-if="hlc.is_peserta"
                                        class="space-y-3"
                                    >
                                        <div class="flex flex-col gap-2">
                                            <div
                                                v-if="
                                                    isPelatihanAktif(
                                                        hlc.tanggal_mulai,
                                                        hlc.tanggal_selesai,
                                                    )
                                                "
                                            >
                                                <button
                                                    v-if="
                                                        hlc.status ===
                                                            'Setuju' &&
                                                        isHariTerakhir(
                                                            hlc.tanggal_selesai,
                                                        ) &&
                                                        sudahAbsenHariIniHLC(
                                                            hlc,
                                                        )
                                                    "
                                                    @click="
                                                        openModalUpload(
                                                            hlc,
                                                            'hlc',
                                                        )
                                                    "
                                                    class="w-full rounded-lg bg-emerald-600 py-3 text-sm font-bold text-white shadow-sm active:bg-emerald-700"
                                                >
                                                    Upload Bukti Kehadiran
                                                </button>
                                                <button
                                                    v-else-if="
                                                        hlc.status ===
                                                            'Setuju' &&
                                                        !sudahAbsenHariIniHLC(
                                                            hlc,
                                                        )
                                                    "
                                                    @click="
                                                        absenHariIniHLC(hlc)
                                                    "
                                                    class="w-full rounded-lg bg-blue-600 py-3 text-sm font-bold text-white shadow-sm active:bg-blue-700"
                                                >
                                                    Absen Hari Ini
                                                </button>
                                                <div
                                                    v-else
                                                    class="w-full text-center"
                                                >
                                                    <span
                                                        v-if="
                                                            hlc.status ===
                                                                'Setuju' &&
                                                            sudahAbsenHariIniHLC(
                                                                hlc,
                                                            )
                                                        "
                                                        class="inline-block w-full rounded-full bg-green-100 px-4 py-2 text-sm font-medium text-green-700"
                                                        >Sudah Absen Hari
                                                        Ini</span
                                                    >
                                                    <span
                                                        v-else-if="
                                                            hlc.status ===
                                                            'Hadir'
                                                        "
                                                        class="inline-block w-full rounded-full bg-amber-100 px-4 py-2 text-sm font-medium text-amber-700"
                                                        >Menunggu Verifikasi
                                                        Admin</span
                                                    >
                                                    <span
                                                        v-else-if="
                                                            hlc.status ===
                                                            'approved'
                                                        "
                                                        class="inline-block w-full rounded-full bg-green-100 px-4 py-2 text-sm font-medium text-green-700"
                                                        >Terverifikasi</span
                                                    >
                                                    <span
                                                        v-else-if="
                                                            hlc.status ===
                                                            'rejected'
                                                        "
                                                        class="inline-block w-full rounded-full bg-red-100 px-4 py-2 text-sm font-medium text-red-700"
                                                        >Ditolak</span
                                                    >
                                                </div>
                                            </div>
                                            <div
                                                v-else-if="
                                                    belumMulai(
                                                        hlc.tanggal_mulai,
                                                    )
                                                "
                                                class="text-center"
                                            >
                                                <span
                                                    class="inline-block rounded-full bg-gray-100 px-4 py-2 text-sm font-medium text-gray-500"
                                                    >Belum Waktunya</span
                                                >
                                            </div>
                                            <div v-else class="text-center">
                                                <span
                                                    class="inline-block rounded-full bg-slate-100 px-4 py-2 text-sm font-medium text-slate-600"
                                                    >Pelatihan Selesai</span
                                                >
                                            </div>
                                        </div>
                                    </div>

                                    <!-- LOGIKA ADMIN MOBILE (TAMPILKAN DI SINI) -->
                                    <div v-else class="py-2 text-center">
                                        <span
                                            class="mb-3 inline-block rounded-full bg-slate-200 px-3 py-1 text-xs font-bold text-slate-600"
                                        >
                                            Mode Admin
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <EmptyState v-if="!jadwalHLC.length" />
                    </div>
                </div>

                <!-- 3. JADWAL EKSTERNAL (Logika Serupa untuk Mobile Card) -->
                <div v-if="activeTab === 'eksternal'">
                    <div class="hidden overflow-x-auto md:block">
                        <table
                            v-if="jadwalEksternal.length"
                            class="w-full text-left text-sm"
                        >
                            <thead
                                class="bg-slate-50 text-[10px] font-bold tracking-widest text-slate-500 uppercase dark:bg-slate-800/50"
                            >
                                <tr>
                                    <th class="px-6 py-4 text-purple-600">
                                        Nama Diklat
                                    </th>
                                    <th class="px-6 py-4">Program</th>
                                    <th class="px-6 py-4">Mulai</th>
                                    <th class="px-6 py-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-slate-100 dark:divide-slate-800"
                            >
                                <template
                                    v-for="prog in jadwalEksternal"
                                    :key="prog.id"
                                >
                                    <tr
                                        v-for="eks in prog.eksternal"
                                        :key="eks.id"
                                        class="transition-colors hover:bg-slate-50"
                                    >
                                        <td
                                            class="px-6 py-4 font-bold text-purple-600"
                                        >
                                            <button
                                                @click="
                                                    lihatDokumenEksternal(
                                                        eks.id,
                                                    )
                                                "
                                                class="underline"
                                            >
                                                Lihat Dokumen
                                            </button>
                                        </td>
                                        <td class="px-6 py-4 text-slate-500">
                                            {{ eks.nama_diklat }}
                                        </td>
                                        <td class="px-6 py-4 font-mono text-xs">
                                            {{ formatDate(eks.tanggal_mulai) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono text-xs">
                                            <div v-if="!eks.is_peserta">
                                                <span
                                                    class="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-600"
                                                >
                                                    Mode Admin
                                                </span>
                                            </div>
                                            <div v-else>
                                                <!-- Pelatihan sedang berlangsung -->
                                                <div
                                                    v-if="
                                                        isPelatihanAktif(
                                                            eks.tanggal_mulai,
                                                            eks.tanggal_selesai,
                                                        ) && eks.is_peserta
                                                    "
                                                >
                                                    <!-- Hari terakhir -->
                                                    <button
                                                        v-if="
                                                            eks.status ===
                                                                'Setuju' &&
                                                            isHariTerakhir(
                                                                eks.tanggal_selesai,
                                                            ) &&
                                                            sudahAbsenHariIni(
                                                                eks,
                                                            )
                                                        "
                                                        @click="
                                                            openModalUpload(
                                                                eks,
                                                                'eksternal',
                                                            )
                                                        "
                                                        class="rounded-lg bg-green-500 px-4 py-2 text-white transition hover:bg-green-600"
                                                    >
                                                        Upload Bukti
                                                    </button>

                                                    <!-- Belum absen hari ini -->
                                                    <button
                                                        v-else-if="
                                                            eks.status ===
                                                                'Setuju' &&
                                                            !sudahAbsenHariIni(
                                                                eks,
                                                            )
                                                        "
                                                        @click="
                                                            absenHariIni(eks)
                                                        "
                                                        class="rounded-lg bg-blue-500 px-4 py-2 text-white transition hover:bg-blue-600"
                                                    >
                                                        Absen Hari Ini
                                                    </button>

                                                    <!-- Sudah absen hari ini -->
                                                    <span
                                                        v-else-if="
                                                            eks.status ===
                                                                'Setuju' &&
                                                            sudahAbsenHariIni(
                                                                eks,
                                                            )
                                                        "
                                                        class="rounded-full bg-green-100 px-3 py-1.5 text-sm font-medium text-green-700"
                                                    >
                                                        Sudah Absen Hari Ini
                                                    </span>

                                                    <!-- Sudah upload bukti -->
                                                    <span
                                                        v-else-if="
                                                            eks.status ===
                                                            'Hadir'
                                                        "
                                                        class="rounded-full bg-amber-100 px-3 py-1.5 text-sm font-medium text-amber-700"
                                                    >
                                                        Menunggu Verifikasi
                                                    </span>

                                                    <!-- Sudah diverifikasi -->
                                                    <span
                                                        v-else-if="
                                                            eks.status ===
                                                            'approved'
                                                        "
                                                        class="rounded-full bg-green-100 px-3 py-1.5 text-sm font-medium text-green-700"
                                                    >
                                                        Terverifikasi
                                                    </span>

                                                    <!-- Ditolak -->
                                                    <span
                                                        v-else-if="
                                                            eks.status ===
                                                            'rejected'
                                                        "
                                                        class="rounded-full bg-red-100 px-3 py-1.5 text-sm font-medium text-red-700"
                                                    >
                                                        Ditolak
                                                    </span>
                                                </div>

                                                <!-- Belum mulai -->
                                                <div
                                                    v-else-if="
                                                        belumMulai(
                                                            eks.tanggal_mulai,
                                                        )
                                                    "
                                                >
                                                    <span
                                                        class="rounded-full bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-500"
                                                    >
                                                        Belum Waktunya
                                                    </span>
                                                </div>

                                                <!-- Pelatihan selesai -->
                                                <div v-else>
                                                    <span
                                                        class="rounded-full bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-600"
                                                    >
                                                        Pelatihan Selesai
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <!-- Mobile Card View -->
                    <div
                        class="divide-y divide-slate-100 md:hidden dark:divide-slate-800"
                    >
                        <template
                            v-for="prog in jadwalEksternal"
                            :key="prog.id"
                        >
                            <div
                                v-for="eks in prog.eksternal"
                                :key="eks.id"
                                class="space-y-2 p-4"
                            >
                                <h4
                                    class="leading-tight font-bold text-purple-600"
                                >
                                    {{ eks.nama_diklat }}
                                </h4>
                                <div
                                    class="mt-2 flex items-center justify-between"
                                >
                                    <span
                                        class="text-xs font-medium text-slate-500"
                                        >{{ eks.penyelenggara }}</span
                                    >
                                    <span
                                        class="rounded bg-purple-50 px-2 py-0.5 font-mono text-xs font-bold text-purple-600"
                                        >{{
                                            formatDate(eks.tanggal_mulai)
                                        }}</span
                                    >
                                    <button
                                        @click="lihatDokumenEksternal(eks.id)"
                                        class="shrink-0 rounded border border-blue-100 bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-600 active:bg-blue-100"
                                    >
                                        Dokumen
                                    </button>
                                </div>

                                <!-- Area Aksi & Status -->
                                <div
                                    class="space-y-3 border-t border-slate-100 pt-2 dark:border-slate-800"
                                >
                                    <!-- LOGIKA PESERTA MOBILE -->
                                    <div
                                        v-if="eks.is_peserta"
                                        class="space-y-3"
                                    >
                                        <div class="flex flex-col gap-2">
                                            <div
                                                v-if="
                                                    isPelatihanAktif(
                                                        eks.tanggal_mulai,
                                                        eks.tanggal_selesai,
                                                    )
                                                "
                                            >
                                                <button
                                                    v-if="
                                                        eks.status ===
                                                            'Setuju' &&
                                                        isHariTerakhir(
                                                            eks.tanggal_selesai,
                                                        ) &&
                                                        sudahAbsenHariIni(eks)
                                                    "
                                                    @click="
                                                        openModalUpload(
                                                            eks,
                                                            'eksternal',
                                                        )
                                                    "
                                                    class="w-full rounded-lg bg-emerald-600 py-3 text-sm font-bold text-white shadow-sm active:bg-emerald-700"
                                                >
                                                    Upload Bukti Kehadiran
                                                </button>
                                                <button
                                                    v-else-if="
                                                        eks.status ===
                                                            'Setuju' &&
                                                        !sudahAbsenHariIni(eks)
                                                    "
                                                    @click="absenHariIni(eks)"
                                                    class="w-full rounded-lg bg-blue-600 py-3 text-sm font-bold text-white shadow-sm active:bg-blue-700"
                                                >
                                                    Absen Hari Ini
                                                </button>
                                                <div
                                                    v-else
                                                    class="w-full text-center"
                                                >
                                                    <span
                                                        v-if="
                                                            eks.status ===
                                                                'Setuju' &&
                                                            sudahAbsenHariIni(
                                                                eks,
                                                            )
                                                        "
                                                        class="inline-block w-full rounded-full bg-green-100 px-4 py-2 text-sm font-medium text-green-700"
                                                        >Sudah Absen Hari
                                                        Ini</span
                                                    >
                                                    <span
                                                        v-else-if="
                                                            eks.status ===
                                                            'Hadir'
                                                        "
                                                        class="inline-block w-full rounded-full bg-amber-100 px-4 py-2 text-sm font-medium text-amber-700"
                                                        >Menunggu Verifikasi
                                                        Admin</span
                                                    >
                                                    <span
                                                        v-else-if="
                                                            eks.status ===
                                                            'approved'
                                                        "
                                                        class="inline-block w-full rounded-full bg-green-100 px-4 py-2 text-sm font-medium text-green-700"
                                                        >Terverifikasi</span
                                                    >
                                                    <span
                                                        v-else-if="
                                                            eks.status ===
                                                            'rejected'
                                                        "
                                                        class="inline-block w-full rounded-full bg-red-100 px-4 py-2 text-sm font-medium text-red-700"
                                                        >Ditolak</span
                                                    >
                                                </div>
                                            </div>
                                            <div
                                                v-else-if="
                                                    belumMulai(
                                                        eks.tanggal_mulai,
                                                    )
                                                "
                                                class="text-center"
                                            >
                                                <span
                                                    class="inline-block rounded-full bg-gray-100 px-4 py-2 text-sm font-medium text-gray-500"
                                                    >Belum Waktunya</span
                                                >
                                            </div>
                                            <div v-else class="text-center">
                                                <span
                                                    class="inline-block rounded-full bg-slate-100 px-4 py-2 text-sm font-medium text-slate-600"
                                                    >Pelatihan Selesai</span
                                                >
                                            </div>
                                        </div>
                                    </div>

                                    <!-- LOGIKA ADMIN MOBILE (TAMPILKAN DI SINI) -->
                                    <div v-else class="py-2 text-center">
                                        <span
                                            class="mb-3 inline-block rounded-full bg-slate-200 px-3 py-1 text-xs font-bold text-slate-600"
                                        >
                                            Mode Admin
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <EmptyState v-if="!jadwalEksternal.length" />
                </div>
            </div>
        </div>

        <!-- Modal Upload Bukti -->
        <div
            v-if="showUploadModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        >
            <div
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900"
            >
                <!-- Header -->
                <div class="mb-5">
                    <h2
                        class="text-lg font-bold text-slate-900 dark:text-white"
                    >
                        Upload Bukti Kehadiran
                    </h2>

                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Upload file PDF/JPG sebagai bukti mengikuti pelatihan.
                    </p>
                </div>

                <!-- Nama Pelatihan -->
                <div class="mb-4 rounded-xl bg-slate-100 p-3 dark:bg-slate-800">
                    <p
                        class="text-sm font-semibold text-slate-700 dark:text-slate-200"
                    >
                        {{
                            selectedPelatihan?.nama_diklat ||
                            selectedPelatihan?.nama_program
                        }}
                    </p>
                </div>

                <!-- Upload -->
                <div class="mb-6">
                    <label
                        class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-300"
                    >
                        File Bukti
                    </label>

                    <input
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        @change="handleFileUpload"
                        class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-blue-600 file:px-4 file:py-2 file:text-white hover:file:bg-blue-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                    />

                    <p class="mt-2 text-xs text-slate-400">
                        Format: PDF, JPG, JPEG, PNG • Maks 2MB
                    </p>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-3">
                    <button
                        @click="closeUploadModal"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        Batal
                    </button>

                    <button
                        @click="
                            jenisUpload === 'hlc'
                                ? submitUploadHLC()
                                : submitUpload()
                        "
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
                    >
                        Upload Bukti
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Menghilangkan scrollbar pada tab horizontal mobile */
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
