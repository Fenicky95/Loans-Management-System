<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SimpleUploadController extends Controller
{
    public function upload(Request $request)
    {
        try {
            // Basic validation
            if (!$request->hasFile('image')) {
                return response()->json(['error' => 'No file uploaded'], 400);
            }

            $file = $request->file('image');
            
            // Store the file
            $path = $file->store('uploads', 'public');
            
            return response()->json([
                'success' => true,
                'message' => 'File uploaded successfully',
                'path' => $path,
                'url' => '/storage/' . $path
            ]);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}