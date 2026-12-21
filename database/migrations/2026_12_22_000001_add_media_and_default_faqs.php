<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promos', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('description');
        });

        Schema::table('testimonials', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('content');
        });

        // FAQ awal sebagai contoh yang bisa diubah di menu FAQ. Hanya diisi jika tabelnya kosong atau
        // hanya berisi satu FAQ contoh dari seeder lama (yang lalu digantikan oleh daftar ini).
        $existing = DB::table('faqs')->pluck('question');
        $onlySeeded = $existing->count() === 1 && $existing->first() === 'Apakah harus membuat akun untuk memesan?';

        if ($existing->isEmpty() || $onlySeeded) {
            if ($onlySeeded) {
                DB::table('faqs')->delete();
            }
            $now = now();

            foreach ([
                ['Apakah saya perlu membuat akun untuk memesan?', 'Tidak perlu. Pilih mobil, isi form pemesanan, lalu kirim. Anda akan mendapat kode booking untuk mengecek status kapan saja.'],
                ['Bagaimana cara memesan mobil?', "Buka halaman Armada, pilih mobil dan jadwal, lalu isi form pemesanan. Admin akan memeriksa pengajuan Anda dan menghubungi lewat WhatsApp. Setelah disetujui, Anda akan mendapat tautan untuk membayar."],
                ['Bagaimana cara mengecek status pemesanan?', 'Buka menu Cek Pemesanan, lalu isi kode booking dan nomor WhatsApp yang Anda pakai saat memesan.'],
                ['Apa bedanya lepas kunci dan dengan sopir?', 'Lepas kunci berarti Anda mengemudi sendiri dan perlu mengunggah KTP dan SIM. Dengan sopir berarti mobil dikemudikan sopir kami, dengan biaya sopir per hari yang tertera di halaman pemesanan.'],
                ['Bagaimana cara membayar?', 'Setelah pemesanan disetujui, Anda bisa transfer ke rekening yang tertera lalu mengunggah bukti di halaman pembayaran, atau membayar tunai di tempat. Besaran DP dan batas waktunya tertera di bagian Ketentuan Rental Mobil.'],
                ['Bagaimana jika saya terlambat mengembalikan mobil?', 'Keterlambatan melewati batas toleransi dikenai denda per jam sesuai bagian Ketentuan Rental Mobil. Hubungi kami lebih awal jika ingin memperpanjang sewa.'],
                ['Bisakah saya memperpanjang sewa?', 'Bisa, selama mobil belum dipesan pelanggan lain setelah jadwal Anda. Hubungi Admin lewat WhatsApp sebelum jadwal selesai.'],
                ['Bagaimana jika saya ingin membatalkan pemesanan?', 'Hubungi kami secepatnya lewat WhatsApp. Pembatalan dan pengembalian dana mengikuti ketentuan yang berlaku saat pemesanan Anda disetujui.'],
            ] as $i => [$question, $answer]) {
                DB::table('faqs')->insert([
                    'question' => $question, 'answer' => $answer, 'sort_order' => $i + 1, 'is_published' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('testimonials', fn (Blueprint $table) => $table->dropColumn('photo_path'));
        Schema::table('promos', fn (Blueprint $table) => $table->dropColumn('image_path'));
    }
};
