# 🗄️ Multi-Database Setup: MySQL + PostgreSQL

## 📋 **Arsitektur Database**

Aplikasi ini menggunakan **2 database berbeda**:

### 1️⃣ **MySQL** - Database Utama
- **Koneksi**: `mysql` (default)
- **Digunakan untuk**:
  - `users` - Data user
  - `bidangs` - Data bidang/department
  - `documents` - Metadata dokumen (title, description, file_path, dll)
  - `roles`, `permissions` - Spatie permission
  - Semua table Laravel default (migrations, sessions, jobs, dll)

### 2️⃣ **PostgreSQL + pgvector** - Vector Database
- **Koneksi**: `pgsql_vector`
- **Digunakan untuk**:
  - `document_embeddings` - Text chunks + vector embeddings (768 dimensi)
  - Similarity search dengan pgvector

---

## ⚙️ **Setup Prerequisites**

### 1. Install MySQL
```bash
# Windows: Download dari https://dev.mysql.com/downloads/installer/
# Linux
sudo apt install mysql-server

# macOS
brew install mysql
```

### 2. Install PostgreSQL dengan pgvector
```bash
# Cara termudah: Docker
docker run --name postgres-vector \
  -e POSTGRES_PASSWORD=your_password \
  -e POSTGRES_DB=chatbotnovra_vector \
  -p 5432:5432 \
  -d pgvector/pgvector:pg16

# Atau install manual
# Ubuntu/Debian
sudo apt install postgresql-16 postgresql-16-pgvector

# macOS
brew install postgresql@16 pgvector

# Windows
# Download dari: https://www.postgresql.org/download/windows/
# Install pgvector: https://github.com/pgvector/pgvector/releases
```

### 3. Buat Database

**MySQL:**
```sql
mysql -u root -p
CREATE DATABASE chatbotnovra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**PostgreSQL:**
```sql
psql -U postgres
CREATE DATABASE chatbotnovra_vector;
\c chatbotnovra_vector
CREATE EXTENSION vector;
\q
```

---

## 🔧 **Konfigurasi Laravel**

### 1. Update `.env`

```env
# MySQL - Database Utama
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=chatbotnovra
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

# PostgreSQL - Vector Database
PGSQL_VECTOR_HOST=127.0.0.1
PGSQL_VECTOR_PORT=5432
PGSQL_VECTOR_DATABASE=chatbotnovra_vector
PGSQL_VECTOR_USERNAME=postgres
PGSQL_VECTOR_PASSWORD=your_postgres_password

# Google Gemini API untuk Embedding
GEMINI_API_KEY=your-gemini-api-key
```

### 2. Verifikasi `config/database.php`

File ini sudah dikonfigurasi dengan 2 koneksi:

```php
'default' => env('DB_CONNECTION', 'mysql'), // Default tetap MySQL

'connections' => [
    'mysql' => [
        'driver' => 'mysql',
        'host' => env('DB_HOST', '127.0.0.1'),
        'database' => env('DB_DATABASE', 'chatbotnovra'),
        // ...
    ],
    
    'pgsql_vector' => [
        'driver' => 'pgsql',
        'host' => env('PGSQL_VECTOR_HOST', '127.0.0.1'),
        'database' => env('PGSQL_VECTOR_DATABASE', 'chatbotnovra_vector'),
        // ...
    ],
],
```

---

## 🚀 **Migration & Setup**

### 1. Test Koneksi
```bash
# Test koneksi MySQL (default)
php artisan db:monitor

# Test koneksi PostgreSQL
php artisan tinker
>>> DB::connection('pgsql_vector')->select('SELECT version();');
```

### 2. Migrate Database

**MySQL** (default migrations):
```bash
php artisan migrate
```

**PostgreSQL** (vector embeddings):
```bash
php artisan migrate --path=database/migrations/2025_10_24_065947_create_document_embeddings_table.php
```

Atau migrate sekaligus (otomatis detect koneksi):
```bash
php artisan migrate
```

### 3. Seed Data
```bash
php artisan db:seed
```

### 4. Clear Cache
```bash
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
composer dump-autoload
```

---

## 📊 **Cara Kerja Cross-Database**

### Flow Upload PDF:

```
1. User upload PDF via Filament
   ↓
2. MYSQL: Simpan metadata ke `documents` table
   - id: 1
   - title: "Financial Report 2024"
   - file_path: "documents/xyz.pdf"
   - bidang_id: 2
   ↓
3. PdfEmbeddingService::processPdf()
   - Extract text dari PDF
   - Split jadi chunks (1000 char)
   - Generate embedding via Gemini API
   ↓
4. POSTGRESQL: Simpan ke `document_embeddings`
   - document_id: 1 (soft reference ke MySQL)
   - chunk_text: "..."
   - embedding: [0.1, 0.2, ..., 0.768]
```

### Flow Search:

```
1. User query: "apa itu anggaran operasional?"
   ↓
2. Generate embedding dari query (Gemini API)
   ↓
3. POSTGRESQL: Similarity search
   SELECT * FROM document_embeddings
   ORDER BY embedding <=> query_embedding
   LIMIT 10
   ↓
4. Dapat document_id: [1, 5, 7]
   ↓
5. MYSQL: Get metadata dokumen
   SELECT * FROM documents WHERE id IN (1, 5, 7)
   ↓
6. Return hasil dengan metadata lengkap
```

---

## 💻 **Cara Pakai di Code**

### Akses Model Biasa (Auto Detect)

```php
// Otomatis pakai MySQL
$document = Document::find(1);

// Otomatis pakai PostgreSQL
$embeddings = DocumentEmbedding::where('document_id', 1)->get();

// Eloquent relationship (cross-database)
$document = Document::with('embeddings')->find(1);
```

### Query Builder Manual

```php
// MySQL
$documents = DB::connection('mysql')
    ->table('documents')
    ->where('bidang_id', 2)
    ->get();

// PostgreSQL
$embeddings = DB::connection('pgsql_vector')
    ->table('document_embeddings')
    ->where('document_id', 1)
    ->get();
```

### Search dengan PdfEmbeddingService

```php
use App\Services\PdfEmbeddingService;

$service = new PdfEmbeddingService();

// Search dengan filter bidang
$results = $service->searchSimilar(
    query: 'apa itu neural network?',
    bidangId: auth()->user()->bidang_id,
    limit: 5
);

// Hasil sudah include data dari MySQL + PostgreSQL
foreach ($results as $result) {
    echo $result['title'];        // dari MySQL
    echo $result['chunk_text'];   // dari PostgreSQL
    echo $result['similarity'];   // dari PostgreSQL
}
```

---

## 🔍 **Debug & Monitoring**

### Check Data di MySQL
```bash
php artisan tinker
>>> DB::connection('mysql')->table('documents')->count();
>>> Document::all();
```

### Check Data di PostgreSQL
```bash
php artisan tinker
>>> DB::connection('pgsql_vector')->table('document_embeddings')->count();
>>> DocumentEmbedding::all();
```

### Raw SQL Query
```bash
# MySQL
mysql -u root -p chatbotnovra
SELECT * FROM documents LIMIT 5;

# PostgreSQL
psql -U postgres -d chatbotnovra_vector
SELECT document_id, chunk_index, page_number FROM document_embeddings LIMIT 5;
```

### Check Vector Extension
```sql
-- Di PostgreSQL
\dx
-- Harus muncul: vector | 0.x.x | public | vector data type and ivfflat and hnsw access methods
```

---

## ⚠️ **Catatan Penting**

### 1. Foreign Key Constraints
❌ **TIDAK BISA** pakai foreign key constraint cross-database:
```php
// SALAH - Akan error
$table->foreign('document_id')
      ->references('id')
      ->on('documents');
```

✅ **GUNAKAN** soft reference:
```php
// BENAR - Hanya index, tanpa FK
$table->unsignedBigInteger('document_id');
$table->index('document_id');
```

### 2. Transactions
❌ **TIDAK BISA** transaction cross-database:
```php
// SALAH - Tidak atomic
DB::beginTransaction();
Document::create([...]); // MySQL
DocumentEmbedding::create([...]); // PostgreSQL
DB::commit(); // Hanya commit 1 database
```

✅ **GUNAKAN** try-catch dengan manual rollback:
```php
try {
    $document = Document::create([...]);
    
    try {
        DocumentEmbedding::create([...]);
    } catch (\Exception $e) {
        $document->delete(); // Manual rollback
        throw $e;
    }
} catch (\Exception $e) {
    // Handle error
}
```

### 3. Backup Strategy
Backup **KEDUA** database:
```bash
# MySQL
mysqldump -u root -p chatbotnovra > mysql_backup.sql

# PostgreSQL
pg_dump -U postgres chatbotnovra_vector > postgres_backup.sql
```

---

## 🐛 **Troubleshooting**

### Error: "Connection refused" PostgreSQL
```bash
# Check service running
sudo systemctl status postgresql

# Start service
sudo systemctl start postgresql

# Check port
sudo netstat -plnt | grep 5432
```

### Error: "Extension vector does not exist"
```sql
-- Login as superuser
psql -U postgres -d chatbotnovra_vector

-- Enable extension
CREATE EXTENSION vector;

-- Verify
SELECT * FROM pg_extension WHERE extname = 'vector';
```

### Error: "SQLSTATE[08006] Connection refused"
- Check host, port, username, password di `.env`
- Pastikan PostgreSQL accept connections dari 127.0.0.1
- Edit `postgresql.conf`: `listen_addresses = '*'`
- Edit `pg_hba.conf`: tambah `host all all 127.0.0.1/32 md5`

### Migration Tidak Jalan
```bash
# Specify koneksi
php artisan migrate --database=pgsql_vector

# Atau migrate manual
php artisan tinker
>>> Artisan::call('migrate', ['--path' => 'database/migrations/2025_10_24_065947_create_document_embeddings_table.php']);
```

---

## 📚 **Resources**

- [Laravel Multi-Database](https://laravel.com/docs/11.x/database#multiple-database-connections)
- [pgvector Documentation](https://github.com/pgvector/pgvector)
- [Google Gemini Embedding API](https://ai.google.dev/api/embeddings)

---

## 🎯 **Best Practices**

1. ✅ Selalu specify connection saat query manual
2. ✅ Use Eloquent untuk model operations (auto-detect connection)
3. ✅ Monitor query performance (N+1 problem di cross-database)
4. ✅ Cache hasil search jika memungkinkan
5. ✅ Implement queue untuk embedding (async processing)
6. ✅ Regular backup kedua database
7. ✅ Monitor disk space PostgreSQL (vector data besar)

---

**Happy Coding! 🚀**

