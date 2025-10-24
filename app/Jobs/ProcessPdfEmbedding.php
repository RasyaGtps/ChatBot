<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\PdfEmbeddingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPdfEmbedding implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $tries = 3;
    public $timeout = 300; // 5 minutes

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Document $document
    ) {}

    /**
     * Execute the job.
     */
    public function handle(PdfEmbeddingService $service): void
    {
        try {
            Log::info("Starting PDF embedding for document ID: {$this->document->id}");
            
            $success = $service->processPdf($this->document);
            
            if ($success) {
                Log::info("Successfully embedded PDF document ID: {$this->document->id}");
            } else {
                Log::warning("Failed to embed PDF document ID: {$this->document->id}");
                $this->fail('PDF embedding failed');
            }
            
        } catch (\Exception $e) {
            Log::error("Error embedding PDF document ID: {$this->document->id} - " . $e->getMessage());
            $this->fail($e);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Job failed for document ID: {$this->document->id} - " . $exception->getMessage());
    }
}
