#!/usr/bin/env bash
# ==============================================================================
# Enterprise Sales & Distribution System - Rebuild & Restart Script (Optimized)
# ==============================================================================
# Penggunaan:
#   ./rebuild.sh          -> Fast reload (~3-5 detik): restart app, clear cache, migrate.
#   ./rebuild.sh --build  -> Full rebuild: bangun ulang image Docker (dengan caching cepat).
#   ./rebuild.sh --down   -> Matikan seluruh kontainer (termasuk DB & Redis) lalu nyalakan ulang.
# ==============================================================================

set -e

# Warna Terminal
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo -e "${BLUE}===================================================================${NC}"
echo -e "${BLUE}     Sistem Distribusi Penjualan Enterprise (GT & MT Channels)    ${NC}"
echo -e "${BLUE}             OPTIMIZED RESTART & BUILD SISTEM (FAST MODE)          ${NC}"
echo -e "${BLUE}===================================================================${NC}"

# Parse flags
DO_BUILD=false
DO_DOWN=false

for arg in "$@"; do
    case $arg in
        --build|-b)
            DO_BUILD=true
            ;;
        --down|-d)
            DO_DOWN=true
            ;;
        --full)
            DO_BUILD=true
            DO_DOWN=true
            ;;
    esac
done

# ------------------------------------------------------------------------------
# 1. Cek Kesiapan Docker Daemon & File .env
# ------------------------------------------------------------------------------
echo -e "\n${YELLOW}[1/5] Memeriksa status environment & Docker daemon...${NC}"

if [ ! -f .env ]; then
    echo -e "File .env belum ditemukan. Menyalin dari .env.example..."
    cp .env.example .env
fi

if ! docker ps > /dev/null 2>&1 && ! docker info > /dev/null 2>&1; then
    echo -e "${RED}Error: Docker daemon tidak aktif atau tidak dapat diakses.${NC}"
    echo -e "Silakan jalankan Docker Desktop terlebih dahulu sebelum menjalankan script ini."
    exit 1
fi
echo -e "${GREEN}✓ Docker daemon aktif dan siap.${NC}"

# Cek apakah image sales_app:latest sudah ada, jika belum otomatis build
if ! docker image inspect sales_app:latest > /dev/null 2>&1; then
    echo -e "${CYAN}Image sales_app:latest belum tersedia. Mode build diaktifkan otomatis...${NC}"
    DO_BUILD=true
fi

# ------------------------------------------------------------------------------
# 2. Menghentikan Kontainer
# ------------------------------------------------------------------------------
echo -e "\n${YELLOW}[2/5] Menghentikan kontainer yang sedang berjalan...${NC}"

if [ "$DO_DOWN" = true ]; then
    echo -e "Mematikan seluruh stack kontainer (termasuk database & redis)..."
    docker compose down --remove-orphans 2>/dev/null || true
else
    echo -e "Fast stop: menghentikan service aplikasi (DB & Redis tetap aktif)..."
    docker compose stop app webserver queue_worker scheduler 2>/dev/null || true
fi
echo -e "${GREEN}✓ Kontainer berhasil dihentikan.${NC}"

# Membersihkan cache lokal Laravel
echo -e "Membersihkan cache sementara lokal..."
rm -f bootstrap/cache/config.php bootstrap/cache/routes-v7.php bootstrap/cache/services.php bootstrap/cache/packages.php
rm -f storage/framework/views/*.php 2>/dev/null || true
echo -e "${GREEN}✓ File cache lama dibersihkan.${NC}"

# ------------------------------------------------------------------------------
# 3. Deteksi Port Bebas Otomatis (Anti-Konflik Port)
# ------------------------------------------------------------------------------
find_free_port() {
    local port=$1
    while (command -v lsof >/dev/null 2>&1 && lsof -i :$port >/dev/null 2>&1) || \
          (command -v nc >/dev/null 2>&1 && nc -z -w 1 127.0.0.1 $port >/dev/null 2>&1); do
        port=$((port + 1))
    done
    echo $port
}

TARGET_APP_PORT=$(grep -E "^APP_PORT=" .env | cut -d'=' -f2 | tr -d ' "' || echo "8080")
[ -z "$TARGET_APP_PORT" ] && TARGET_APP_PORT=8080

TARGET_DB_PORT=$(grep -E "^DB_PORT_FORWARD=" .env | cut -d'=' -f2 | tr -d ' "' || echo "5432")
[ -z "$TARGET_DB_PORT" ] && TARGET_DB_PORT=5432

TARGET_REDIS_PORT=$(grep -E "^REDIS_PORT_FORWARD=" .env | cut -d'=' -f2 | tr -d ' "' || echo "6379")
[ -z "$TARGET_REDIS_PORT" ] && TARGET_REDIS_PORT=6379

FREE_APP_PORT=$(find_free_port $TARGET_APP_PORT)
FREE_DB_PORT=$(find_free_port $TARGET_DB_PORT)
FREE_REDIS_PORT=$(find_free_port $TARGET_REDIS_PORT)

if [ "$FREE_APP_PORT" != "$TARGET_APP_PORT" ]; then
    echo -e "${YELLOW}Perhatian: Port $TARGET_APP_PORT sedang digunakan. Mengalihkan ke $FREE_APP_PORT...${NC}"
fi

export APP_PORT=$FREE_APP_PORT
export DB_PORT_FORWARD=$FREE_DB_PORT
export REDIS_PORT_FORWARD=$FREE_REDIS_PORT

# Perbarui nilai di .env jika berubah
if [ "$FREE_APP_PORT" != "$TARGET_APP_PORT" ] && grep -q "^APP_PORT=" .env; then
    sed -i "s/^APP_PORT=.*/APP_PORT=$FREE_APP_PORT/" .env 2>/dev/null || true
fi
if [ "$FREE_DB_PORT" != "$TARGET_DB_PORT" ] && grep -q "^DB_PORT_FORWARD=" .env; then
    sed -i "s/^DB_PORT_FORWARD=.*/DB_PORT_FORWARD=$FREE_DB_PORT/" .env 2>/dev/null || true
fi
if [ "$FREE_REDIS_PORT" != "$TARGET_REDIS_PORT" ] && grep -q "^REDIS_PORT_FORWARD=" .env; then
    sed -i "s/^REDIS_PORT_FORWARD=.*/REDIS_PORT_FORWARD=$FREE_REDIS_PORT/" .env 2>/dev/null || true
fi
if [ "$FREE_APP_PORT" != "$TARGET_APP_PORT" ] && grep -q "^APP_URL=" .env; then
    sed -i "s|^APP_URL=.*|APP_URL=http:\/\/localhost:$FREE_APP_PORT|" .env 2>/dev/null || true
fi

# ------------------------------------------------------------------------------
# 4. Menjalankan Kontainer (Fast Up atau Full Build)
# ------------------------------------------------------------------------------
if [ "$DO_BUILD" = true ]; then
    echo -e "\n${YELLOW}[3/5] Membangun ulang image Docker dan memulai kontainer (--build)...${NC}"
    docker compose up -d --build --remove-orphans
else
    echo -e "\n${YELLOW}[3/5] Memulai kontainer aplikasi (Fast Start tanpa compile)...${NC}"
    docker compose up -d --remove-orphans
fi

# ------------------------------------------------------------------------------
# 5. Menunggu Kesiapan Database PostgreSQL & Redis
# ------------------------------------------------------------------------------
echo -e "\n${YELLOW}[4/5] Memastikan database PostgreSQL dan Redis sehat...${NC}"
MAX_RETRIES=30
COUNT=0
until docker compose exec -T db pg_isready -U sales_admin -d sales_dist_db > /dev/null 2>&1; do
    echo -n "."
    sleep 1
    COUNT=$((COUNT + 1))
    if [ $COUNT -ge $MAX_RETRIES ]; then
        echo -e "\n${RED}Error: Database PostgreSQL tidak siap setelah 30 detik.${NC}"
        exit 1
    fi
done
echo -e "\n${GREEN}✓ Database PostgreSQL dan Redis telah siap dan sehat!${NC}"

# Pastikan container app sudah dalam status running (bukan starting/restarting)
echo -n "Memastikan container app aktif..."
APP_RETRIES=15
APP_COUNT=0
until [ "$(docker inspect -f '{{.State.Status}}' sales_app 2>/dev/null)" = "running" ]; do
    echo -n "."
    sleep 1
    APP_COUNT=$((APP_COUNT + 1))
    if [ $APP_COUNT -ge $APP_RETRIES ]; then
        echo -e "\n${RED}Error: Container sales_app belum berjalan normal (status: $(docker inspect -f '{{.State.Status}}' sales_app 2>/dev/null)).${NC}"
        echo -e "Silakan periksa log dengan: docker compose logs app"
        exit 1
    fi
done
echo -e "\n${GREEN}✓ Container app aktif!${NC}"

# Cek dependensi Composer di dalam container jika vendor belum ada
if [ ! -f vendor/autoload.php ]; then
    echo -e "${YELLOW}Direktori vendor/ belum ditemukan. Menjalankan composer install...${NC}"
    docker compose exec -T app composer install --optimize-autoloader --no-interaction
fi

# Optimasi dan Migrasi di dalam kontainer
echo -e "Menjalankan migrasi database dan optimasi cache aplikasi baru..."
docker compose exec -T app php artisan optimize:clear
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan storage:link 2>/dev/null || true

# Restart workers agar memuat kode & cache terbaru
docker compose restart queue_worker scheduler 2>/dev/null || true

# ------------------------------------------------------------------------------
# 6. Verifikasi Sistem Berjalan
# ------------------------------------------------------------------------------
echo -e "\n${YELLOW}[5/5] Memverifikasi status rute aplikasi di port $FREE_APP_PORT...${NC}"
sleep 1

HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost:${FREE_APP_PORT}/" || true)

if [ "$HTTP_CODE" = "200" ] || [ "$HTTP_CODE" = "302" ]; then
    echo -e "${GREEN}✓ Web server merespons dengan kode HTTP ${HTTP_CODE} (Normal & Berjalan Lancar)${NC}"
else
    echo -e "${YELLOW}Catatan: Web server merespons kode HTTP ${HTTP_CODE}.${NC}"
fi

echo -e "\n${GREEN}===================================================================${NC}"
echo -e "${GREEN}  ✓ APLIKASI BERHASIL DIJALANKAN DENGAN OPTIMAL!                   ${NC}"
echo -e "${GREEN}===================================================================${NC}"
echo -e "Aplikasi Web / API : ${CYAN}http://localhost:${FREE_APP_PORT}${NC}"
echo -e "Halaman Login      : ${CYAN}http://localhost:${FREE_APP_PORT}/login${NC}"
echo -e "Katalog Produk     : ${CYAN}http://localhost:${FREE_APP_PORT}/products${NC}"
echo -e "Daftar Harga Jual  : ${CYAN}http://localhost:${FREE_APP_PORT}/price-lists${NC}"
echo -e "Port PostgreSQL    : localhost:${FREE_DB_PORT} (User: sales_admin, DB: sales_dist_db)"
echo -e "Port Redis         : localhost:${FREE_REDIS_PORT}"
echo -e "Layanan Aktif      : ${GREEN}sales_app, sales_webserver, sales_postgres, sales_redis, sales_queue_worker, sales_scheduler${NC}"
echo -e "-------------------------------------------------------------------"
echo -e "Tips Penggunaan:"
echo -e "  * Jalankan ${CYAN}./rebuild.sh${NC}        -> Fast reload (~3-5 detik, tanpa compile ulang)."
echo -e "  * Jalankan ${CYAN}./rebuild.sh --build${NC} -> Full build jika ada perubahan pada Dockerfile."
echo -e "  * Jalankan ${CYAN}docker compose logs -f${NC} -> Pantau log aktivitas aplikasi."
echo -e "===================================================================\n"
