<?php

namespace App\Support;

use App\Domain\Sales\Exceptions\CreditLimitExceededException;
use App\Domain\Sales\Exceptions\CustomerInactiveException;
use App\Domain\Sales\Exceptions\InsufficientStockException;
use App\Domain\Sales\Exceptions\OverdueInvoiceBlockedException;
use App\Domain\Sales\Exceptions\PriceNotFoundException;
use Carbon\Exceptions\InvalidFormatException;
use DivisionByZeroError;
use ErrorException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use PDOException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use TypeError;

class HumanError
{
    public const GENERIC_MESSAGE = 'Terjadi kendala saat memproses permintaan. Silakan periksa kembali isian formulir Anda atau coba beberapa saat lagi.';

    /**
     * Convert technical system errors, model exceptions, and SQL errors
     * into clean, user-friendly Indonesian messages.
     */
    public static function translate(Throwable $e, ?string $prefix = null): string
    {
        $message = self::resolveMessage($e);

        if ($prefix) {
            $prefix = self::sanitizeText($prefix);
            return "{$prefix}: {$message}";
        }

        return $message;
    }

    public static function sanitizeText(string $text): string
    {
        $replacements = [
            'Terjadi kesalahan sistem' => 'Perhatian',
            'kesalahan sistem' => 'kendala',
            'Sales Order' => 'Pesanan',
            'sales order' => 'pesanan',
            'Delivery Order' => 'Surat Jalan',
            'delivery order' => 'surat jalan',
            'Stock Opname' => 'Pemeriksaan Stok',
            'Stock Transfer' => 'Pengiriman Antar-Gudang',
            'Price List' => 'Daftar Harga',
            'price list' => 'daftar harga',
            'base UOM' => 'satuan dasar',
            'UOM' => 'satuan',
            'Grand Total' => 'Total Belanja',
            'DIBLOKIR' => 'tertunda',
            'PENDING_APPROVAL' => 'Menunggu Persetujuan',
            'CONVERTED_TO_SO' => 'Sudah Menjadi Pesanan',
            'RECEIVED_PARTIAL' => 'Diterima Sebagian',
            'IN_PROGRESS' => 'Sedang Berjalan',
            'IN_TRANSIT' => 'Dalam Perjalanan',
            'DISPATCHED' => 'Sedang Dikirim',
            'PREPARED' => 'Disiapkan',
            'DELIVERED' => 'Sudah Diterima',
            'SUBMITTED' => 'Diajukan',
            'APPROVED' => 'Disetujui',
            'REJECTED' => 'Ditolak',
            'COMPLETED' => 'Selesai',
            'CANCELLED' => 'Dibatalkan',
            'POSTED' => 'Sudah Diposting',
            'EXPIRED' => 'Kedaluwarsa',
            'DRAFT' => 'Draf',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }

    protected static function resolveMessage(Throwable $e): string
    {
        // Unwrap NotFoundHttpException wrapping ModelNotFoundException (Laravel 11)
        if ($e instanceof NotFoundHttpException && $e->getPrevious() instanceof ModelNotFoundException) {
            $e = $e->getPrevious();
        }

        if ($e instanceof ModelNotFoundException) {
            $model = class_basename($e->getModel());
            return match ($model) {
                'Customer' => 'Data pelanggan tidak ditemukan atau sudah tidak aktif di perusahaan ini.',
                'Product' => 'Data produk tidak ditemukan dalam katalog barang.',
                'ProductUnit' => 'Satuan produk yang dipilih tidak valid atau belum terdaftar.',
                'PriceList' => 'Data daftar harga tidak ditemukan.',
                'SalesOrder' => 'Data pesanan penjualan tidak ditemukan dalam sistem.',
                'DeliveryOrder' => 'Data Surat Jalan tidak ditemukan.',
                'Invoice' => 'Data faktur tagihan tidak ditemukan.',
                'Payment' => 'Data penerimaan pembayaran tidak ditemukan.',
                'Warehouse' => 'Data gudang tidak ditemukan atau tidak aktif.',
                'Branch' => 'Data cabang operasional tidak ditemukan.',
                'SalesQuotation' => 'Data surat penawaran harga tidak ditemukan.',
                'StockTransfer' => 'Data pengiriman antar-gudang tidak ditemukan.',
                'StockOpname' => 'Data pemeriksaan stok fisik tidak ditemukan.',
                'SalesReturn' => 'Data pengembalian barang (retur) tidak ditemukan.',
                'User' => 'Data pengguna tidak ditemukan.',
                'Role' => 'Data peran pengguna tidak ditemukan.',
                'Tenant' => 'Data perusahaan tidak ditemukan.',
                'LandingSlide' => 'Data slide beranda tidak ditemukan.',
                default => 'Data yang Anda cari tidak ditemukan di dalam sistem.',
            };
        }

        if ($e instanceof PriceNotFoundException) {
            return $e->getMessage() ?: 'Harga barang belum diatur di daftar harga untuk satuan yang dipilih.';
        }

        if ($e instanceof InsufficientStockException) {
            return $e->getMessage() ?: 'Jumlah stok di gudang tidak mencukupi untuk memenuhi pesanan atau pengiriman ini.';
        }

        if ($e instanceof CreditLimitExceededException) {
            return $e->getMessage() ?: 'Total pesanan melebihi sisa batas kredit pelanggan ini.';
        }

        if ($e instanceof CustomerInactiveException) {
            return $e->getMessage() ?: 'Status pelanggan saat ini sedang tidak aktif sehingga belum dapat memproses transaksi.';
        }

        if ($e instanceof OverdueInvoiceBlockedException) {
            return $e->getMessage() ?: 'Pesanan belum dapat disetujui karena pelanggan masih memiliki tagihan yang lewat jatuh tempo.';
        }

        if ($e instanceof InvalidFormatException) {
            return 'Format tanggal yang Anda masukkan tidak valid. Mohon periksa kembali pilihan tanggal.';
        }

        if ($e instanceof QueryException) {
            $sqlMsg = strtolower($e->getMessage());
            if (str_contains($sqlMsg, 'foreign key') || str_contains($sqlMsg, 'restrict') || str_contains($sqlMsg, '23503')) {
                return 'Data tidak dapat dihapus atau diubah karena masih terhubung dengan data transaksi lainnya.';
            }
            if (str_contains($sqlMsg, 'unique') || str_contains($sqlMsg, 'duplicate') || str_contains($sqlMsg, '23505')) {
                return 'Data tidak dapat disimpan karena kode atau nomor yang sama sudah terdaftar di dalam sistem.';
            }
            if (str_contains($sqlMsg, 'connection') || str_contains($sqlMsg, 'timeout') || str_contains($sqlMsg, 'refused')) {
                return 'Koneksi ke server data sedang mengalami gangguan sementara. Silakan coba beberapa saat lagi.';
            }
            return 'Data tidak dapat disimpan karena data serupa sudah ada atau data terkait belum lengkap.';
        }

        // Never leak internal PHP engine / database / cache errors
        if ($e instanceof TypeError
            || $e instanceof ErrorException
            || $e instanceof DivisionByZeroError
            || $e instanceof PDOException
            || $e instanceof \BadMethodCallException
            || str_contains(get_class($e), 'RedisException')) {
            return self::GENERIC_MESSAGE;
        }

        $raw = trim((string) $e->getMessage());
        if ($raw === '') {
            return self::GENERIC_MESSAGE;
        }

        // Sanitize technical system jargon & English framework internals
        $technicalPatterns = [
            'SQLSTATE',
            'No query results for model',
            'Call to undefined',
            'Class ',
            'Undefined variable',
            'Undefined array key',
            'Attempt to read property',
            'must be of type',
            'Division by zero',
            'Connection refused',
            'syntax error',
            'App\\Domain',
            'App\\Models',
            'App\\Http',
            'Illuminate\\',
            'Symfony\\',
            'PDO::',
        ];

        foreach ($technicalPatterns as $pattern) {
            if (stripos($raw, $pattern) !== false) {
                return self::GENERIC_MESSAGE;
            }
        }

        return self::sanitizeText($raw);
    }
}
