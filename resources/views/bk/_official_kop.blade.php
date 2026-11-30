<div class="relative pb-2.5" style="font-family: 'Times New Roman', Times, serif;">
    <div class="flex items-start justify-between gap-2">
        <!-- Logo Asli STIN (Kiri) -->
        <div class="w-[86px] shrink-0 pt-0.5">
            <img src="{{ asset('images/logo-stin.png') }}"
                 alt="Logo Sekolah Tinggi Intelijen Negara"
                 class="w-[84px] h-[84px] object-contain">
        </div>

        <!-- Teks Kop Tengah -->
        <div class="flex-1 text-center font-bold uppercase text-black leading-[1.45] text-[12pt] px-2">
            <p>UNIT BIMBINGAN KONSELING</p>
            <p>SEKOLAH TINGGI INTELIJEN NEGARA</p>
            <p>NO: <span {{ $letterNumberAttribute ?? 'data-print-letter-number' }}>{{ $letterNumber }}</span></p>
        </div>

        <!-- Kotak RAHASIA (Kanan Atas) -->
        <div class="w-[96px] shrink-0 flex justify-end">
            <div class="border border-black bg-white px-2.5 py-0.5 text-[12pt] font-bold text-black tracking-wide leading-tight">
                RAHASIA
            </div>
        </div>
    </div>

    <!-- Garis Bawah Tebal 3pt Sesuai Kop -->
    <div class="mt-2.5 w-full bg-black" style="height: 3pt;"></div>
</div>
