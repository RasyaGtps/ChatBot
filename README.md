# 📚 Chatbot Novra - Document Management System

Sistem manajemen dokumen berbasis Laravel dengan fitur PDF embedding menggunakan Google Gemini AI dan pgvector untuk semantic search.

---

## 🎯 **Fitur Utama**

- ✅ **Multi-Database Architecture**: MySQL (data utama) + PostgreSQL (vector embeddings)
- ✅ **Role-Based Access Control**: Kepala Sekolah & Admin dengan Filament Shield
- ✅ **Department Management**: Bidang-based document access
- ✅ **PDF Embedding**: Otomatis extract & embed PDF menggunakan Gemini AI
- ✅ **Semantic Search**: Search dokumen berdasarkan makna, bukan keyword
- ✅ **Queue System**: Async PDF processing
- ✅ **Modern Admin Panel**: Filament 3.x

---

## 📋 **Requirements**

- PHP >= 8.2
- Composer
- Node.js & NPM
- MySQL >= 8.0
- PostgreSQL >= 14 (dengan pgvector extension)
- Google Gemini API Key

---

## 🚀 **Installation**

### **1. Clone & Install Dependencies**

```bash
# Clone repository
git clone https://github.com/RasyaGtps/ChatBot
cd chatbotnovra

# Install PHP dependencies
composer install

# Install Node dependencies
npm install
```

### **2. Environment Setup**

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### **3. Configure Environment Variables**

Edit file `.env`:

```env
# Application
APP_NAME="Chatbot Novra"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# MySQL Database (Data Utama)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=chatbotnovra
DB_USERNAME=root
DB_PASSWORD=your_mysql_password

# PostgreSQL Database (Vector Embeddings)
PGSQL_VECTOR_HOST=127.0.0.1
PGSQL_VECTOR_PORT=5432
PGSQL_VECTOR_DATABASE=chatbotnovra_vector
PGSQL_VECTOR_USERNAME=postgres
PGSQL_VECTOR_PASSWORD=your_postgres_password

# Google Gemini API
GEMINI_API_KEY=your-gemini-api-key-here

# Queue (untuk PDF processing)
QUEUE_CONNECTION=database
```

### **4. Setup Databases**

#### **MySQL:**
```bash
# Login ke MySQL
mysql -u root -p

# Buat database
CREATE DATABASE chatbotnovra CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

#### **PostgreSQL dengan pgvector:**

**Option 1: Docker (Recommended)**
```bash
docker run --name postgres-vector \
  -e POSTGRES_PASSWORD=your_password \
  -e POSTGRES_DB=chatbotnovra_vector \
  -p 5432:5432 \
  -d pgvector/pgvector:pg16
```

**Option 2: Manual Install**
```bash
# Ubuntu/Debian
sudo apt install postgresql-14 postgresql-14-pgvector

# macOS
brew install postgresql@14 pgvector

# Login dan enable extension
psql -U postgres
CREATE DATABASE chatbotnovra_vector;
\c chatbotnovra_vector
CREATE EXTENSION vector;
\q
```

### **5. Run Migrations**

```bash
# Migrate semua database (MySQL + PostgreSQL)
php artisan migrate

# Output:
# - MySQL: users, bidangs, documents, permissions, dll
# - PostgreSQL: document_embeddings dengan vector column
```

### **6. Setup Roles & Permissions**

```bash
# Generate Shield permissions
php artisan shield:generate --all --panel=admin

# Seed database dengan roles & users default
php artisan db:seed

# Output:
# ✅ 3 Bidang created: IT & Technology, Finance & Accounting, Human Resources
# ✅ 3 Users created: Kepala Sekolah, Admin Finance, Admin HR
# ✅ 2 Roles: kepala_sekolah, admin
# ✅ Permissions assigned
```

### **7. Build Assets**

```bash
# Compile frontend assets
npm run build

# Or untuk development
npm run dev
```

### **8. Storage Link**

```bash
# Create symbolic link untuk file uploads
php artisan storage:link
```

---

## 👥 **Default Users**

Setelah seeding, 3 user sudah tersedia:

| Email | Password | Role | Bidang | Access |
|-------|----------|------|---------|---------|
| `kepsek@example.com` | `password` | Kepala Sekolah | IT & Technology | Full access (semua menu & dokumen) |
| `finance@example.com` | `password` | Admin | Finance & Accounting | Document (bidang sendiri) |
| `hr@example.com` | `password` | Admin | Human Resources | Document (bidang sendiri) |

**Login URL:** `http://localhost:8000/admin/login`

---

## 🔐 **Role & Permission Structure**

### **1. Kepala Sekolah** (Super Admin)
- ✅ Manage Users
- ✅ Manage Bidang
- ✅ Manage Roles & Permissions
- ✅ View & Manage ALL Documents (semua bidang)

### **2. Admin**
- ✅ View & Manage Documents (hanya bidang sendiri)
- ❌ No access ke Users, Bidang, Roles

---

## 🎨 **Cara Menambah Role Baru**

### **1. Buat Role via Shield:**

```bash
# Login sebagai Kepala Sekolah
# Buka menu: Admin Panel > Roles
# Klik: Create Role

# Isi form:
# - Name: guru
# - Guard: web
# - Permissions: Pilih permissions yang dibutuhkan
```

### **2. Assign Role ke User:**

```bash
# Via Tinker
php artisan tinker

use App\Models\User;
use Spatie\Permission\Models\Role;

$user = User::find(1);
$user->assignRole('guru');

# Atau buat user baru
$user = User::create([
    'name' => 'Guru Matematika',
    'email' => 'guru@example.com',
    'password' => bcrypt('password'),
    'bidang_id' => 1, // IT & Technology
]);
$user->assignRole('guru');
```

### **3. Custom Permissions:**

Edit `database/seeders/RolePermissionSeeder.php`:

```php
public function run(): void
{
    // Buat role baru
    $guruRole = Role::firstOrCreate([
        'name' => 'guru',
        'guard_name' => 'web'
    ]);

    // Assign permissions
    $permissions = Permission::whereIn('name', [
        'view_any_document',
        'view_document',
    ])->get();
    
    $guruRole->syncPermissions($permissions);
}
```

Lalu jalankan:
```bash
php artisan db:seed --class=RolePermissionSeeder
```

---

## 📄 **Upload & Embedding PDF**

### **1. Via Admin Panel:**

1. Login sebagai Admin atau Kepala Sekolah
2. Buka menu **Documents**
3. Klik **Create**
4. Isi form:
   - **Title**: Nama dokumen
   - **Description**: Deskripsi (optional)
   - **File**: Upload PDF file
5. Klik **Create**
6. PDF akan otomatis di-process di background

### **2. Monitoring Queue:**

```bash
# Jalankan queue worker di terminal terpisah
php artisan queue:work --queue=default --tries=3

# Output:
# Processing: App\Jobs\ProcessPdfEmbedding
# Processed:  App\Jobs\ProcessPdfEmbedding ✅ DONE
```

### **3. Check Embeddings:**

```bash
php artisan tinker

# Count total embeddings
DB::connection('pgsql_vector')->table('document_embeddings')->count();

# Per document
DB::connection('pgsql_vector')
    ->table('document_embeddings')
    ->selectRaw('document_id, COUNT(*) as chunks')
    ->groupBy('document_id')
    ->get();
```

---

## 🔍 **Semantic Search (Cara Pakai)**

```php
use App\Services\PdfEmbeddingService;

$service = new PdfEmbeddingService();

// Search dengan filter bidang user
$results = $service->searchSimilar(
    query: 'apa itu API dengan Swagger?',
    bidangId: auth()->user()->bidang_id,
    limit: 5
);

foreach ($results as $result) {
    echo "Document: {$result['title']}\n";
    echo "Page: {$result['page_number']}\n";
    echo "Text: {$result['chunk_text']}\n";
    echo "Similarity: {$result['similarity']}\n\n";
}
```

---

## 🛠️ **Troubleshooting**

### **1. Error: "SQLSTATE[HY000] Connection refused (PostgreSQL)"**

**Solusi:**
```bash
# Check PostgreSQL berjalan
sudo systemctl status postgresql

# Start PostgreSQL
sudo systemctl start postgresql

# Check port
sudo netstat -plnt | grep 5432
```

### **2. Error: "Extension vector does not exist"**

**Solusi:**
```bash
# Login ke PostgreSQL
psql -U postgres -d chatbotnovra_vector

# Enable extension
CREATE EXTENSION vector;

# Verify
\dx
```

### **3. Error: "File not found" saat embedding**

**Solusi:**
```bash
# Pastikan symbolic link ada
php artisan storage:link

# Check file di storage/app/public/documents
ls -la storage/app/public/documents
```

### **4. Queue tidak jalan**

**Solusi:**
```bash
# Check jobs table
php artisan queue:monitor

# Restart queue worker
php artisan queue:restart
php artisan queue:work --queue=default --tries=3

# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

### **5. Permissions tidak muncul di Roles menu**

**Solusi:**
```bash
# Clear cache
php artisan optimize:clear
php artisan cache:forget spatie.permission.cache

# Regenerate permissions
php artisan shield:generate --all --panel=admin

# Hard refresh browser
# Windows/Linux: Ctrl + Shift + R
# Mac: Cmd + Shift + R
```

---

## 🧹 **Maintenance Commands**

```bash
# Clear all caches
php artisan optimize:clear

# Clear specific cache
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Rebuild autoload
composer dump-autoload

# Rebuild Filament assets
php artisan filament:assets --force
```

---

## 📊 **Database Structure**

### **MySQL Tables:**
- `users` - User accounts dengan `bidang_id`
- `bidangs` - Departments/Divisions
- `documents` - Document metadata (title, description, file_path, file_type, bidang_id)
- `roles` - Spatie roles
- `permissions` - Spatie permissions
- `model_has_roles` - User-role assignments
- `role_has_permissions` - Role-permission assignments

### **PostgreSQL Tables:**
- `document_embeddings` - Vector embeddings
  - `document_id` (foreign reference ke MySQL)
  - `chunk_text` (text yang di-embed)
  - `chunk_index` (urutan chunk)
  - `page_number` (halaman PDF)
  - `embedding` (vector[768] - Gemini embedding)

---

## 🔄 **Development Workflow**

```bash
# 1. Start development server
php artisan serve

# 2. Start queue worker (terminal baru)
php artisan queue:work

# 3. Watch assets (terminal baru)
npm run dev

# 4. Access application
# http://localhost:8000/admin/login
```

---

## 📖 **Documentation**

Untuk setup multi-database lebih detail, baca: `MULTI_DATABASE_SETUP.md`

---

## 🤝 **Contributing**

1. Fork repository
2. Create feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to branch (`git push origin feature/AmazingFeature`)
5. Open Pull Request

---

## 📝 **License**

This project is licensed under the MIT License.

---

## 🆘 **Support**

Jika ada pertanyaan atau issue, silakan buat issue di repository ini.

---

**Built with ❤️ using Laravel, Filament, PostgreSQL, and Google Gemini AI**
