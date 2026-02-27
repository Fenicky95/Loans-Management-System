<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SetupLogo extends Command
{
    protected $signature = 'logo:setup {source?}';
    protected $description = 'Setup logo for PDF documents';

    public function handle()
    {
        $source = $this->argument('source');
        
        // If no source provided, look for it in common locations
        if (!$source) {
            $candidates = [
                'C:\\Users\\felic\\Downloads\\logo.png',
                'C:\\Users\\felic\\Downloads\\logo.gif',
                base_path('logo.png'),
                base_path('logo.gif'),
            ];
            
            foreach ($candidates as $candidate) {
                if (file_exists($candidate)) {
                    $source = $candidate;
                    $this->info("Found logo at: {$source}");
                    break;
                }
            }
            
            if (!$source) {
                $this->error('No logo file found. Please specify path:');
                $this->info('Usage: php artisan logo:setup "C:\\path\\to\\logo.png"');
                return 1;
            }
        }
        
        if (!file_exists($source)) {
            $this->error("Logo file not found: {$source}");
            return 1;
        }
        
        // Copy to public/images
        $destination = public_path('images/logo.png');
        File::ensureDirectoryExists(dirname($destination));
        File::copy($source, $destination);
        
        $this->info("✓ Copied logo to: {$destination}");
        
        // Generate base64 for embedding
        try {
            $base64 = base64_encode(file_get_contents($source));
            $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));
            $mime = $ext === 'png' ? 'image/png' : 'image/gif';
            $dataUrl = "data:{$mime};base64,{$base64}";
            
            $this->info("\n✓ Logo copied successfully!");
            $this->info("\nOptional: For guaranteed availability, embed this base64 string:");
            $this->info("─────────────────────────────────────────────────────────────");
            $this->line(substr($dataUrl, 0, 200) . '...');
            $this->info("─────────────────────────────────────────────────────────────");
            $this->info("\nFull base64 saved to: storage/logs/logo-base64.txt");
            
            file_put_contents(storage_path('logs/logo-base64.txt'), $dataUrl);
            
        } catch (\Exception $e) {
            $this->warn("Could not generate base64: " . $e->getMessage());
        }
        
        $this->info("\n✓ Setup complete! Your logo will now appear in all PDF documents.");
        
        return 0;
    }
}
