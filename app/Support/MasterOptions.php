<?php

namespace App\Support;

/**
 * Centralized, zero-query Master Option & Enum Registry.
 * Standardizes dropdown controls across all modules to prevent free-text typos,
 * data inconsistency, and unnecessary database overhead.
 */
class MasterOptions
{
    public const BASE_UOMS = [
        'PCS' => 'PCS (Pcs / Buah)',
        'BOTOL' => 'BOTOL (Botol)',
        'KALENG' => 'KALENG (Kaleng)',
        'BUNGKUS' => 'BUNGKUS (Bungkus)',
        'SACHET' => 'SACHET (Sachet)',
        'POUCH' => 'POUCH (Pouch / Kemasan Refill)',
        'CUP' => 'CUP (Cup / Gelas)',
        'TUBE' => 'TUBE (Tube)',
        'STRIP' => 'STRIP (Strip / Blister)',
        'LITER' => 'LITER (Liter)',
        'ML' => 'ML (Mililiter)',
        'KG' => 'KG (Kilogram)',
        'GRAM' => 'GRAM (Gram)',
        'SAK' => 'SAK (Sak / Karung)',
        'UNIT' => 'UNIT (Unit)',
    ];

    public const PACKAGE_UOMS = [
        'DUS' => 'DUS (Dus)',
        'KARTON' => 'KARTON (Karton)',
        'BOX' => 'BOX (Box / Kotak)',
        'PAK' => 'PAK (Pak)',
        'RENCENG' => 'RENCENG (Renceng)',
        'LUSIN' => 'LUSIN (Lusin)',
        'BAL' => 'BAL (Bal / Ball)',
        'SLOP' => 'SLOP (Slop)',
        'TRAY' => 'TRAY (Tray)',
        'IKAT' => 'IKAT (Ikat)',
        'PETI' => 'PETI (Peti / Krat)',
        'JERIGEN' => 'JERIGEN (Jerigen)',
        'SAK' => 'SAK (Sak / Karung)',
        'PALET' => 'PALET (Palet)',
        'KODI' => 'KODI (Kodi)',
    ];

    public const SUB_CHANNELS = [
        'GT' => [
            'WARUNG' => 'Warung Kelontong',
            'TOKO_KELONTONG' => 'Toko Kelontong',
            'TOKO_SEMBAKO' => 'Toko Sembako',
            'GROSIR' => 'Grosir / Agen Besar',
            'SEMI_GROSIR' => 'Semi Grosir',
            'AGEN' => 'Agen Pasar',
            'HORECA' => 'Hotel, Restoran & Kafe (HORECA)',
            'KOPERASI' => 'Koperasi / Institusi',
        ],
        'MT' => [
            'MINIMARKET' => 'Minimarket Berjejaring',
            'SUPERMARKET' => 'Supermarket',
            'HYPERMARKET' => 'Hypermarket',
            'DC_CHAIN' => 'Distribution Center (DC) Ritel',
            'CONVENIENCE_STORE' => 'Convenience Store',
            'APOTEK_MODERN' => 'Apotek & Health Store Modern',
        ],
    ];

    public const ORDER_TYPES = [
        'GT' => [
            'TAKING_ORDER' => 'Taking Order (Kirim Gudang)',
            'CANVASS' => 'Kanvas (Bawa Stok Armada)',
        ],
        'MT' => [
            'MODERN_TRADE_PO' => 'Modern Trade (PO Resmi Ritel)',
        ],
    ];

    public const CURRENCIES = [
        'IDR' => 'IDR - Rupiah Indonesia (Rp)',
    ];

    public const PAYMENT_TERMS = [
        0 => '0 Hari (Tunai / COD)',
        7 => '7 Hari',
        14 => '14 Hari',
        21 => '21 Hari',
        30 => '30 Hari',
        45 => '45 Hari',
        60 => '60 Hari',
        90 => '90 Hari',
    ];

    public const BANKS = [
        'Bank Central Asia (BCA)' => 'Bank Central Asia (BCA)',
        'Bank Mandiri' => 'Bank Mandiri',
        'Bank Rakyat Indonesia (BRI)' => 'Bank Rakyat Indonesia (BRI)',
        'Bank Negara Indonesia (BNI)' => 'Bank Negara Indonesia (BNI)',
        'Bank Syariah Indonesia (BSI)' => 'Bank Syariah Indonesia (BSI)',
        'Bank CIMB Niaga' => 'Bank CIMB Niaga',
        'Bank Permata' => 'Bank Permata',
        'Bank Danamon' => 'Bank Danamon',
        'Bank OCBC NISP' => 'Bank OCBC NISP',
        'Bank BTN' => 'Bank BTN',
        'Bank Mega' => 'Bank Mega',
        'Bank Panin' => 'Bank Panin',
        'Bank Sinarmas' => 'Bank Sinarmas',
    ];

    public const RETURN_REASONS = [
        'Barang rusak / penyok saat pengiriman' => 'Barang rusak / penyok saat pengiriman',
        'Barang kedaluwarsa atau mendekati expired' => 'Barang kedaluwarsa atau mendekati expired',
        'Kemasan bocor / cacat produksi pabrik' => 'Kemasan bocor / cacat produksi pabrik',
        'Salah kirim produk atau varian' => 'Salah kirim produk atau varian',
        'Kelebihan kirim dari pesanan' => 'Kelebihan kirim dari pesanan',
        'Toko tutup / pesanan dibatalkan penerima' => 'Toko tutup / pesanan dibatalkan penerima',
    ];

    public const OPNAME_REASONS = [
        'MISCOUNT' => 'Salah Hitung Administrasi',
        'DAMAGED' => 'Barang Rusak di Gudang',
        'EXPIRED' => 'Barang Kedaluwarsa',
        'THEFT' => 'Kehilangan / Susut Fisik',
        'FOUND' => 'Temuan Stok Lebih',
    ];

    public const SO_REJECTION_REASONS = [
        'Plafon kredit pelanggan tidak mencukupi' => 'Plafon kredit pelanggan tidak mencukupi',
        'Pelanggan memiliki faktur lewat jatuh tempo' => 'Pelanggan memiliki faktur lewat jatuh tempo',
        'Diskon melebihi batas kewenangan penjualan' => 'Diskon melebihi batas kewenangan penjualan',
        'Stok gudang tidak mencukupi untuk pemenuhan' => 'Stok gudang tidak mencukupi untuk pemenuhan',
        'Nomor PO pelanggan tidak valid atau duplikat' => 'Nomor PO pelanggan tidak valid atau duplikat',
        'Permintaan pembatalan dari pelanggan' => 'Permintaan pembatalan dari pelanggan',
    ];

    public const TRANSFER_REJECTION_REASONS = [
        'Stok gudang asal tidak mencukupi' => 'Stok gudang asal tidak mencukupi',
        'Kapasitas gudang tujuan penuh' => 'Kapasitas gudang tujuan penuh',
        'Salah pemilihan gudang tujuan atau batch' => 'Salah pemilihan gudang tujuan atau batch',
        'Permintaan transfer duplikat' => 'Permintaan transfer duplikat',
        'Armada pengiriman belum tersedia' => 'Armada pengiriman belum tersedia',
    ];

    public const OPNAME_REJECTION_REASONS = [
        'Perlu hitung ulang fisik di gudang' => 'Perlu hitung ulang fisik di gudang',
        'Selisih stok belum dilengkapi berita acara' => 'Selisih stok belum dilengkapi berita acara',
        'Ada transaksi berjalan saat pemeriksaan berlangsung' => 'Ada transaksi berjalan saat pemeriksaan berlangsung',
        'Salah pilih gudang atau periode pemeriksaan' => 'Salah pilih gudang atau periode pemeriksaan',
    ];

    public const WAREHOUSE_TYPES = [
        'CENTRAL_DC' => 'Gudang Pusat / Central DC',
        'BRANCH_MAIN' => 'Gudang Utama Cabang',
        'CANVASS_VAN' => 'Gudang Mobil Kanvas',
        'BAD_STOCK' => 'Gudang Karantina / Bad Stock',
        'TRANSIT' => 'Gudang Transit',
    ];

    public const CHANNELS = [
        'GT' => 'General Trade (GT)',
        'MT' => 'Modern Trade (MT)',
        'WHOLESALE' => 'Wholesale / Grosir Besar',
        'RETAIL' => 'Retail / Eceran',
        'ALL' => 'Semua Segmen / Channel',
    ];

    public const TAX_CATEGORIES = [
        'PPN' => 'Kena PPN (11%)',
        'NON_PPN' => 'Tidak Kena PPN (0%)',
        'PPN_DIBEBASKAN' => 'PPN Dibebaskan (0%)',
    ];

    public const PAYMENT_METHODS = [
        'CASH' => 'Tunai (Cash)',
        'BANK_TRANSFER' => 'Transfer Bank',
        'GIRO' => 'Bilyet Giro / Cek',
        'VIRTUAL_ACCOUNT' => 'Virtual Account',
    ];

    public const DAYS_OF_WEEK = [
        'MONDAY' => 'Senin',
        'TUESDAY' => 'Selasa',
        'WEDNESDAY' => 'Rabu',
        'THURSDAY' => 'Kamis',
        'FRIDAY' => 'Jumat',
        'SATURDAY' => 'Sabtu',
    ];

    public const VISIT_FREQUENCIES = [
        'WEEKLY' => 'Mingguan (Setiap Minggu)',
        'BIWEEKLY' => 'Dua Mingguan (2 Minggu Sekali)',
        'MONTHLY' => 'Bulanan (1 Bulan Sekali)',
    ];

    public const LEDGER_ENTRY_TYPES = [
        'IN' => 'Stok Masuk Pembelian / GRN (IN)',
        'INITIAL_STOCK' => 'Saldo Awal Gudang (INITIAL_STOCK)',
        'OUT' => 'Stok Keluar Pengiriman (OUT)',
        'TRANSFER_OUT' => 'Transfer Keluar (TRANSFER_OUT)',
        'TRANSFER_IN' => 'Transfer Masuk (TRANSFER_IN)',
        'OPNAME_ADJUST_IN' => 'Penyesuaian Opname (+) (OPNAME_ADJUST_IN)',
        'OPNAME_ADJUST_OUT' => 'Penyesuaian Opname (-) (OPNAME_ADJUST_OUT)',
        'RETURN_GOOD_STOCK' => 'Retur Barang Baik (RETURN_GOOD_STOCK)',
        'RETURN_BAD_STOCK' => 'Retur Barang Rusak/Expired (RETURN_BAD_STOCK)',
        'QUARANTINE_OUT' => 'Karantina Keluar ke Bad Stock (QUARANTINE_OUT)',
        'QUARANTINE_IN' => 'Karantina Masuk Bad Stock (QUARANTINE_IN)',
    ];

    public const LEDGER_REFERENCE_TYPES = [
        'INBOUND_GRN' => 'Penerimaan Pembelian (Inbound GRN)',
        'DELIVERY_ORDER' => 'Surat Jalan (Delivery Order)',
        'STOCK_TRANSFER' => 'Transfer Antar-Gudang',
        'STOCK_OPNAME' => 'Pemeriksaan Stok Fisik',
        'SALES_RETURN' => 'Retur Penjualan',
        'EXPIRY_QUARANTINE' => 'Karantina Kadaluwarsa',
        'INITIAL_STOCK' => 'Saldo Awal / Penerimaan',
    ];

    public const GIRO_REJECTION_REASONS = [
        'Saldo rekening penarik tidak mencukupi (Dana Kosong)' => 'Saldo rekening penarik tidak mencukupi (Dana Kosong)',
        'Tanda tangan tidak sesuai spesimen bank' => 'Tanda tangan tidak sesuai spesimen bank',
        'Rekening penarik telah ditutup atau diblokir' => 'Rekening penarik telah ditutup atau diblokir',
        'Warkat giro kedaluwarsa atau rusak/tercoret' => 'Warkat giro kedaluwarsa atau rusak/tercoret',
        'Permintaan pembatalan/stop payment dari penarik' => 'Permintaan pembatalan/stop payment dari penarik',
    ];

    public const TRANSFER_RECONCILIATION_REASONS = [
        'Kerusakan kemasan selama perjalanan (klaim ekspedisi)' => 'Kerusakan kemasan selama perjalanan (klaim ekspedisi)',
        'Selisih hitung muat di gudang asal — perlu kirim susulan' => 'Selisih hitung muat di gudang asal — perlu kirim susulan',
        'Kehilangan parsial saat bongkar muat — ditutup berita acara' => 'Kehilangan parsial saat bongkar muat — ditutup berita acara',
        'Barang rusak dipisahkan untuk pemusnahan / klaim asuransi' => 'Barang rusak dipisahkan untuk pemusnahan / klaim asuransi',
    ];

    public const VISIT_NO_ORDER_REASONS = [
        'TOKO_TUTUP' => 'Toko Tutup Sementara / Libur',
        'OWNER_TIDAK_ADA' => 'Pemilik / PIC Pembelian Tidak di Tempat',
        'STOK_LENGKAP' => 'Stok Barang Toko Masih Mencukupi',
        'TUNGGAKAN_FAKTUR' => 'Fokus Penagihan / Masih Ada Tunggakan',
        'HARGA_KOMPETITOR' => 'Kendala Harga / Promo Kompetitor',
    ];

    public const AUDIT_ENTITY_TYPES = [
        'User' => 'Pengguna',
        'Role' => 'Peran & Hak Akses',
        'Tenant' => 'Perusahaan (Tenant)',
        'SalesQuotation' => 'Penawaran Harga',
        'SalesOrder' => 'Pesanan Penjualan',
        'DeliveryOrder' => 'Surat Jalan',
        'Invoice' => 'Faktur Penjualan',
        'Payment' => 'Pembayaran',
        'SalesReturn' => 'Retur Penjualan',
        'StockTransfer' => 'Transfer Antar-Gudang',
        'StockOpname' => 'Pemeriksaan Stok',
    ];

    public const PROVINCES_AND_CITIES = [
        'DKI Jakarta' => ['Jakarta Pusat', 'Jakarta Utara', 'Jakarta Barat', 'Jakarta Selatan', 'Jakarta Timur', 'Kepulauan Seribu'],
        'Jawa Barat' => ['Bandung', 'Kab. Bandung', 'Bekasi', 'Kab. Bekasi', 'Bogor', 'Kab. Bogor', 'Depok', 'Cimahi', 'Cirebon', 'Karawang', 'Sukabumi', 'Tasikmalaya', 'Purwakarta'],
        'Banten' => ['Tangerang', 'Tangerang Selatan', 'Kab. Tangerang', 'Serang', 'Cilegon', 'Lebak', 'Pandeglang'],
        'Jawa Tengah' => ['Semarang', 'Surakarta (Solo)', 'Magelang', 'Pekalongan', 'Tegal', 'Salatiga', 'Purwokerto / Banyumas', 'Cilacap', 'Kudus', 'Klaten'],
        'DI Yogyakarta' => ['Yogyakarta', 'Sleman', 'Bantul', 'Kulon Progo', 'Gunungkidul'],
        'Jawa Timur' => ['Surabaya', 'Sidoarjo', 'Gresik', 'Malang', 'Kediri', 'Madiun', 'Mojokerto', 'Pasuruan', 'Probolinggo', 'Jember', 'Banyuwangi'],
        'Sumatera Utara' => ['Medan', 'Binjai', 'Deli Serdang', 'Pematangsiantar', 'Tebing Tinggi', 'Kisaran'],
        'Sumatera Barat' => ['Padang', 'Bukittinggi', 'Payakumbuh', 'Solok', 'Pariaman'],
        'Riau' => ['Pekanbaru', 'Dumai', 'Kampar', 'Siak', 'Bengkalis'],
        'Kepulauan Riau' => ['Batam', 'Tanjungpinang', 'Bintan', 'Karimun'],
        'Sumatera Selatan' => ['Palembang', 'Lubuklinggau', 'Prabumulih', 'Pagar Alam', 'Banyuasin'],
        'Lampung' => ['Bandar Lampung', 'Metro', 'Lampung Selatan', 'Lampung Tengah'],
        'Bali' => ['Denpasar', 'Badung', 'Gianyar', 'Tabanan', 'Buleleng'],
        'Kalimantan Barat' => ['Pontianak', 'Singkawang', 'Kubu Raya', 'Ketapang'],
        'Kalimantan Selatan' => ['Banjarmasin', 'Banjarbaru', 'Banjar', 'Tanah Laut'],
        'Kalimantan Timur' => ['Balikpapan', 'Samarinda', 'Bontang', 'Kutai Kartanegara'],
        'Sulawesi Selatan' => ['Makassar', 'Gowa', 'Maros', 'Parepare', 'Palopo'],
        'Sulawesi Utara' => ['Manado', 'Bitung', 'Tomohon', 'Minahasa'],
        'Nusa Tenggara Barat' => ['Mataram', 'Bima', 'Lombok Barat', 'Lombok Tengah'],
        'Nusa Tenggara Timur' => ['Kupang', 'Ende', 'Maumere', 'Labuan Bajo'],
        'Aceh' => ['Banda Aceh', 'Lhokseumawe', 'Langsa', 'Meulaboh'],
        'Jambi' => ['Jambi', 'Sungai Penuh', 'Muaro Jambi'],
        'Bengkulu' => ['Bengkulu', 'Curup'],
        'Kepulauan Bangka Belitung' => ['Pangkalpinang', 'Tanjung Pandan'],
        'Kalimantan Tengah' => ['Palangka Raya', 'Sampit', 'Pangkalan Bun'],
        'Kalimantan Utara' => ['Tarakan', 'Tanjung Selor'],
        'Sulawesi Tengah' => ['Palu', 'Luwuk', 'Poso'],
        'Sulawesi Tenggara' => ['Kendari', 'Baubau', 'Kolaka'],
        'Sulawesi Barat' => ['Mamuju', 'Polewali'],
        'Gorontalo' => ['Gorontalo', 'Limboto'],
        'Maluku' => ['Ambon', 'Tual'],
        'Maluku Utara' => ['Ternate', 'Tidore Kepulauan'],
        'Papua' => ['Jayapura', 'Biak'],
        'Papua Barat' => ['Manokwari', 'Fakfak'],
        'Papua Barat Daya' => ['Sorong'],
        'Papua Selatan' => ['Merauke'],
        'Papua Tengah' => ['Timika / Mimika', 'Nabire'],
        'Papua Pegunungan' => ['Wamena / Jayawijaya'],
    ];

    /**
     * Fetch centralized, cached options from SystemOptionService (merged with defaults & tenant overrides).
     */
    public static function options(string $groupKey): array
    {
        return \App\Domain\System\Services\SystemOptionService::getOptions($groupKey);
    }

    /**
     * Flatten all valid sub-channel codes (including tenant-managed options).
     */
    public static function allSubChannelCodes(): array
    {
        return array_values(array_unique(array_merge(
            array_keys(self::options('sub_channels_gt')),
            array_keys(self::options('sub_channels_mt'))
        )));
    }

    /**
     * Flatten all valid UOM codes (base + packaging, including tenant-managed options).
     */
    public static function allUomCodes(): array
    {
        return array_values(array_unique(array_merge(
            array_keys(self::options('base_uoms')),
            array_keys(self::options('package_uoms'))
        )));
    }

    /**
     * Flatten all Indonesian city names sorted alphabetically.
     */
    public static function allCities(): array
    {
        $cities = [];
        foreach (self::PROVINCES_AND_CITIES as $prov => $list) {
            foreach ($list as $city) {
                $cities[$city] = "{$city} ({$prov})";
            }
        }
        ksort($cities);
        return $cities;
    }

    /**
     * Safely include an existing legacy value in a dropdown map so editing old records never loses data.
     */
    public static function withExisting(array $options, ?string $current): array
    {
        $current = $current !== null ? trim($current) : '';
        if ($current !== '' && !array_key_exists($current, $options) && !array_key_exists(strtoupper($current), $options)) {
            $options = [$current => "{$current} (Data Lama)"] + $options;
        }
        return $options;
    }
}
