<?php

namespace App\Filament\Resources\DocumentResource\Pages;

use App\Filament\Resources\DocumentResource;
use App\Jobs\ProcessPdfEmbedding;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;

class EditDocument extends EditRecord
{
    protected static string $resource = DocumentResource::class;
    protected bool $fileChanged = false;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['file_path']) && $data['file_path'] !== $this->record->file_path) {
            $extension = pathinfo($data['file_path'], PATHINFO_EXTENSION);
            $data['file_type'] = strtoupper($extension);
            $this->fileChanged = true;
        }
        
        return $data;
    }

    protected function afterSave(): void
    {
        // Re-embed PDF jika file diganti (async via queue)
        if ($this->fileChanged && $this->record->file_type === 'PDF') {
            try {
                // Dispatch job ke queue
                ProcessPdfEmbedding::dispatch($this->record);
                
                Log::info("PDF re-embedding job dispatched for document ID: {$this->record->id}");
                
                Notification::make()
                    ->title('PDF sedang diproses ulang untuk embedding')
                    ->info()
                    ->body('Dokumen berhasil diperbarui! Embedding baru akan selesai dalam beberapa saat.')
                    ->send();
                    
            } catch (\Exception $e) {
                Log::error("Failed to dispatch PDF re-embedding job for document ID: {$this->record->id} - " . $e->getMessage());
                
                Notification::make()
                    ->title('Error saat memproses PDF')
                    ->danger()
                    ->body('Dokumen tersimpan, tetapi gagal memulai proses embedding.')
                    ->send();
            }
        }
    }
}
