<?php

namespace App\Filament\Resources\DocumentResource\Pages;

use App\Filament\Resources\DocumentResource;
use App\Jobs\ProcessPdfEmbedding;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;

class CreateDocument extends CreateRecord
{
    protected static string $resource = DocumentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['bidang_id'] = Auth::user()->bidang_id;
        
        if (isset($data['file_path'])) {
            $extension = pathinfo($data['file_path'], PATHINFO_EXTENSION);
            $data['file_type'] = strtoupper($extension);
        }
        
        return $data;
    }

    protected function afterCreate(): void
    {
        // Auto-embed PDF setelah upload (async via queue)
        if ($this->record->file_type === 'PDF') {
            try {
                // Dispatch job ke queue (background processing)
                ProcessPdfEmbedding::dispatch($this->record);
                
                Log::info("PDF embedding job dispatched for document ID: {$this->record->id}");
                
                Notification::make()
                    ->title('PDF sedang diproses untuk embedding')
                    ->info()
                    ->body('Dokumen berhasil diupload! Embedding akan selesai dalam beberapa saat.')
                    ->send();
                    
            } catch (\Exception $e) {
                Log::error("Failed to dispatch PDF embedding job for document ID: {$this->record->id} - " . $e->getMessage());
                
                Notification::make()
                    ->title('Error saat memproses PDF')
                    ->danger()
                    ->body('Dokumen tersimpan, tetapi gagal memulai proses embedding.')
                    ->send();
            }
        }
    }
}
