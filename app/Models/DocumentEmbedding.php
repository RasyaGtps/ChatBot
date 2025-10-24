<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentEmbedding extends Model
{
    // Gunakan koneksi PostgreSQL untuk vector
    protected $connection = 'pgsql_vector';
    
    protected $fillable = [
        'document_id',
        'chunk_text',
        'chunk_index',
        'page_number',
        'embedding',
    ];

    protected $casts = [
        'embedding' => 'array', // Vector akan disimpan sebagai array
    ];

    // Soft reference ke document (cross-database, tidak bisa foreign key)
    public function document(): BelongsTo
    {
        // Gunakan koneksi MySQL untuk ambil document
        return $this->belongsTo(Document::class)->setConnection('mysql');
    }
}
