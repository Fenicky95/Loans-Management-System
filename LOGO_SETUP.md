# Logo Setup Instructions

## For Proper Logo Display in PDFs on All Computers

### Option 1: Place Logo File (Recommended)
1. Save your logo as `logo.png` (PNG format recommended for best quality)
2. Copy it to: `public/images/logo.png`
3. The app will automatically find and use it in all PDF documents

### Option 2: Embed Logo as Base64 (Guaranteed Availability)
If you want the logo to ALWAYS work even if the file is missing:

1. Convert your logo to base64:
   - Run: `php artisan tinker`
   - Execute: `echo 'data:image/png;base64,' . base64_encode(file_get_contents('C:\\Users\\felic\\Downloads\\logo.png'));`
   - Copy the entire output string

2. Open `resources/views/receipts/loan.blade.php`
3. Find this line:
   ```php
   $logoDataUrl = 'data:image/png;base64,iVBORw0KGgo...';
   ```
4. Replace the base64 string with your logo's base64 string from step 1

5. Repeat for `resources/views/contracts/loan.blade.php`

### Current Behavior
- The app searches for logo in multiple locations
- If found, uses the actual logo file
- If not found, uses a tiny placeholder
- You should replace the placeholder with your real logo's base64

### Testing
After setup, test by:
1. Printing a receipt or contract
2. Check that logo appears correctly
3. Build the app: `php artisan native:build`
4. Install on another computer and verify logo still appears

### Font Issues Fix
If text is cut off in PDFs:
- The app uses "DejaVu Sans" font which is included with Dompdf
- Make sure `storage/fonts` directory exists (created automatically)
- Font cache files will be generated there on first PDF render
