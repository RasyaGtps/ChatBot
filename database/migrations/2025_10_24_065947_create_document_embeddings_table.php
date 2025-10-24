<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Gunakan koneksi PostgreSQL untuk vector
        $connection = 'pgsql_vector';
        
        // Enable pgvector extension
        DB::connection($connection)->statement('CREATE EXTENSION IF NOT EXISTS vector');
        
        Schema::connection($connection)->create('document_embeddings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id'); // Reference ke MySQL documents table
            $table->text('chunk_text'); // Text chunk yang di-embed
            $table->integer('chunk_index'); // Urutan chunk
            $table->integer('page_number')->nullable(); // Halaman PDF
            $table->timestamps();
            
            // NOTE: Tidak bisa pakai foreign key karena cross-database
            // document_id adalah soft reference ke mysql.documents.id
            
            // Index untuk query cepat
            $table->index(['document_id', 'chunk_index']);
        });
        

        DB::connection($connection)->statement('ALTER TABLE document_embeddings ADD COLUMN embedding vector(768)');
        
        // Create index untuk similarity search (HNSW lebih cepat dari IVFFlat)
        DB::connection($connection)->statement('CREATE INDEX document_embeddings_embedding_idx ON document_embeddings USING hnsw (embedding vector_cosine_ops)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('pgsql_vector')->dropIfExists('document_embeddings');
        // Note: We don't drop the extension in case other tables use it
    }
};
