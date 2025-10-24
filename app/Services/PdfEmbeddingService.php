<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentEmbedding;
use GuzzleHttp\Client;
use Smalot\PdfParser\Parser;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PdfEmbeddingService
{
    protected Client $httpClient;
    protected Parser $pdfParser;
    protected string $geminiApiKey;
    protected string $geminiEmbedUrl;

    public function __construct()
    {
        $this->httpClient = new Client();
        $this->pdfParser = new Parser();
        $this->geminiApiKey = config('services.gemini.api_key');
        $this->geminiEmbedUrl = config('services.gemini.embed_url', 'https://generativelanguage.googleapis.com/v1beta/models/text-embedding-004:embedContent');
    }

    /**
     * Process PDF dan simpan embeddings ke database
     */
    public function processPdf(Document $document): bool
    {
        try {
            // 1. Extract text dari PDF
            // Gunakan disk 'public' karena Filament upload ke storage/app/public
            $filePath = Storage::disk('public')->path($document->file_path);
            
            if (!Storage::disk('public')->exists($document->file_path)) {
                Log::error("File not found in storage: {$document->file_path}");
                Log::error("Expected full path: {$filePath}");
                Log::error("Checked in disk: public (storage/app/public)");
                return false;
            }

            $pdf = $this->pdfParser->parseFile($filePath);
            $pages = $pdf->getPages();

            // Hapus embeddings lama jika ada (untuk re-processing)
            $document->embeddings()->delete();

            $chunkIndex = 0;

            // 2. Process per halaman
            foreach ($pages as $pageNumber => $page) {
                $pageText = $page->getText();
                
                // Skip halaman kosong
                if (trim($pageText) === '') {
                    continue;
                }

                // 3. Split text menjadi chunks (1000 karakter dengan overlap 100)
                $chunks = $this->splitTextIntoChunks($pageText, 1000, 100);

                foreach ($chunks as $chunkText) {
                    // 4. Generate embedding dari Gemini API
                    $embedding = $this->getEmbedding($chunkText);

                    if ($embedding) {
                        // 5. Simpan ke database dengan cast ::vector untuk pgvector
                        $vectorString = $this->vectorToString($embedding);
                        
                        \DB::connection('pgsql_vector')->table('document_embeddings')->insert([
                            'document_id' => $document->id,
                            'chunk_text' => $chunkText,
                            'chunk_index' => $chunkIndex,
                            'page_number' => $pageNumber + 1,
                            'embedding' => \DB::raw("'{$vectorString}'::vector"), // Cast to vector type
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $chunkIndex++;
                    }
                }
            }

            Log::info("Successfully processed PDF: {$document->title} with {$chunkIndex} chunks");
            return true;

        } catch (\Exception $e) {
            Log::error("Error processing PDF: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Split text into chunks dengan overlap
     */
    protected function splitTextIntoChunks(string $text, int $chunkSize = 1000, int $overlap = 100): array
    {
        $chunks = [];
        $textLength = mb_strlen($text);
        $start = 0;

        while ($start < $textLength) {
            $chunk = mb_substr($text, $start, $chunkSize);
            
            // Pastikan chunk tidak kosong
            if (trim($chunk) !== '') {
                $chunks[] = trim($chunk);
            }

            $start += ($chunkSize - $overlap);
        }

        return $chunks;
    }

    /**
     * Get embedding dari Google Gemini API
     */
    protected function getEmbedding(string $text): ?array
    {
        try {
            $response = $this->httpClient->post($this->geminiEmbedUrl, [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'query' => [
                    'key' => $this->geminiApiKey,
                ],
                'json' => [
                    'model' => 'models/text-embedding-004',
                    'content' => [
                        'parts' => [
                            ['text' => $text]
                        ]
                    ],
                ],
            ]);

            $result = json_decode($response->getBody()->getContents(), true);
            
            return $result['embedding']['values'] ?? null;

        } catch (\Exception $e) {
            Log::error("Error getting embedding: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Convert array vector ke format pgvector string [1.0, 2.0, 3.0]
     */
    protected function vectorToString(array $vector): string
    {
        return '[' . implode(',', $vector) . ']';
    }

    /**
     * Search similar documents menggunakan cosine similarity
     */
    public function searchSimilar(string $query, ?int $bidangId = null, int $limit = 10): array
    {
        try {
            // 1. Get embedding untuk query
            $queryEmbedding = $this->getEmbedding($query);

            if (!$queryEmbedding) {
                return [];
            }

            $vectorString = $this->vectorToString($queryEmbedding);

            // 2. Query PostgreSQL untuk similarity search
            $sql = "
                SELECT 
                    de.document_id,
                    de.chunk_text,
                    de.page_number,
                    de.chunk_index,
                    1 - (de.embedding <=> ?::vector) as similarity
                FROM document_embeddings de
            ";

            $params = [$vectorString];
            $conditions = [];

            // Filter by bidang jika ada (perlu query ke MySQL dulu untuk get document_ids)
            if ($bidangId !== null) {
                // Get document IDs dari MySQL yang sesuai bidang
                $documentIds = \DB::connection('mysql')
                    ->table('documents')
                    ->where('bidang_id', $bidangId)
                    ->pluck('id')
                    ->toArray();

                if (empty($documentIds)) {
                    return [];
                }

                $placeholders = implode(',', array_fill(0, count($documentIds), '?'));
                $conditions[] = "de.document_id IN ($placeholders)";
                $params = array_merge($params, $documentIds);
            }

            if (!empty($conditions)) {
                $sql .= " WHERE " . implode(' AND ', $conditions);
            }

            $sql .= " ORDER BY de.embedding <=> ?::vector LIMIT ?";
            $params[] = $vectorString;
            $params[] = $limit;

            // Query ke PostgreSQL
            $embeddings = \DB::connection('pgsql_vector')->select($sql, $params);

            // Enrich dengan data dari MySQL
            $results = [];
            foreach ($embeddings as $embedding) {
                $document = \DB::connection('mysql')
                    ->table('documents')
                    ->where('id', $embedding->document_id)
                    ->first();

                if ($document) {
                    $results[] = [
                        'document_id' => $embedding->document_id,
                        'title' => $document->title,
                        'file_path' => $document->file_path,
                        'bidang_id' => $document->bidang_id,
                        'chunk_text' => $embedding->chunk_text,
                        'page_number' => $embedding->page_number,
                        'chunk_index' => $embedding->chunk_index,
                        'similarity' => $embedding->similarity,
                    ];
                }
            }

            return $results;

        } catch (\Exception $e) {
            Log::error("Error searching similar documents: " . $e->getMessage());
            return [];
        }
    }
}

