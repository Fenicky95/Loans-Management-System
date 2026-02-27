<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $meta['title'] ?? 'Report' }}</title>
    <style>
    /* Reduce top margin so header sits higher on the page */
    @page { margin: 20px 30px 60px 30px; }

        @font-face {
            font-family: 'Inter';
            font-style: normal;
            font-weight: 400;
            src: url('{{ str_replace('\\', '/', resource_path('fonts/Inter-Regular.ttf')) }}') format('truetype');
        }

        @font-face {
            font-family: 'Inter';
            font-style: normal;
            font-weight: 600;
            src: url('{{ str_replace('\\', '/', resource_path('fonts/Inter-Bold.ttf')) }}') format('truetype');
        }

        body { font-family: 'Inter', DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { font-family: 'Inter', DejaVu Sans, sans-serif; font-size: 18px; font-weight: 600; margin: 0 0 8px; }
        h2 { font-family: 'Inter', DejaVu Sans, sans-serif; font-size: 14px; font-weight: 600; margin: 10px 0 6px; }
        .meta { font-size: 11px; color: #444; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; }
        th { background: #f0f0f0; text-align: left; }
        tfoot td { font-weight: bold; }
        .right { text-align: right; }
        .center { text-align: center; }
    .nowrap { white-space: nowrap; }
    .tight th, .tight td { padding: 4px 6px; font-size: 11px; }

    /* Header helper to align report title block horizontally with the logo on page 1 */
    .header-inline {
        /* Center the header text while keeping it aligned beside the logo */
        text-align: center;
        margin-top: 80px;
        /* Pull up to the logo row and reserve equal side margins so centering is page-centered */
        margin: -100px 160px 10px 160px;
    }

    /* Footer container (empty; drawing handled via DomPDF script) */
    .pdf-footer { position: fixed; left: 0; right: 0; bottom: 0; height: 40px; }
        /* CSS counters for total pages can be unreliable in DomPDF; using PHP page_text instead */
        .clearfix:after { content: ""; display: table; clear: both; }
    </style>
</head>
<body>
    @php
        $tz = 'America/Cayman';
        $formatDateOnly = function ($val) use ($tz) {
            try {
                if ($val instanceof \DateTimeInterface) {
                    return (new \Carbon\Carbon($val))->timezone($tz)->format('F d, Y');
                }
                if (is_string($val) && strlen($val)) {
                    return \Carbon\Carbon::parse($val, $tz)->timezone($tz)->format('F d, Y');
                }
            } catch (\Throwable $e) { /* ignore */ }
            return is_string($val) ? $val : '';
        };
    @endphp

    @php
        // Resolve logo path with fallback for packaged apps
        $logoDataUrl = null;
        $logoPath = null;
        
        // Try to find logo in various locations (supports both dev and packaged app)
        $searchPaths = [
            public_path('images/logo.png'),
            public_path('images/logo.gif'),
            public_path('images/rm-loans-logo.png'),
            public_path('images/rm-loans-logo.gif'),
            base_path('public/images/logo.png'),
            base_path('resources/images/logo.png'),
        ];
        
        foreach ($searchPaths as $candidate) {
            if (file_exists($candidate)) { 
                $logoPath = $candidate; 
                break; 
            }
        }
        
        if ($logoPath) {
            try {
                $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
                $mime = $ext === 'png' ? 'image/png' : 'image/gif';
                $logoDataUrl = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
            } catch (\Throwable $e) {
                \Log::warning('Failed to load logo from path', ['path' => $logoPath, 'error' => $e->getMessage()]);
            }
        }
        
        // Fallback: embedded default logo
        if (!$logoDataUrl) {
            $logoDataUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
        }
    @endphp

    {{-- Logo removed from PDF reports --}}

    @yield('content')

    <div class="pdf-footer"></div>
    <script type="text/php">
        if (isset($pdf)) {
            $w = $pdf->get_width();
            $h = $pdf->get_height();
            $font = $fontMetrics->getFont('DejaVu Sans', 'normal');
            $size = 10;

            // Draw both left and right texts on the same baseline
            $leftText = 'Print Date: ';
            try {
                $tz = 'America/Cayman';
                $gen = isset($meta['generated_at']) ? new \Carbon\Carbon($meta['generated_at']) : new \Carbon\Carbon();
                $leftText .= $gen->timezone($tz)->format('F d, Y');
            } catch (\Throwable $e) {
                $leftText .= date('F d, Y');
            }

            $rightText = 'Page {PAGE_NUM} of {PAGE_COUNT}';
            // Baseline Y coordinate for both strings: bring up a bit so it's visible but below content
            $pxToPt = 0.75; // 1px ~= 0.75pt
            $offsetPx = 24; // distance from bottom in pixels (raised so full text is visible across viewers)
            $y = $h - ($offsetPx * $pxToPt);
            // Left side near left page margin
            $pdf->page_text(30, $y, $leftText, $font, $size, [0,0,0]);
            // Right side aligned to right margin using text width
            $tw = $fontMetrics->getTextWidth($rightText, $font, $size);
            $pdf->page_text($w - 30 - $tw, $y, $rightText, $font, $size, [0,0,0]);

            // Draw a horizontal rule exactly 1px above the text baseline
                // Draw a horizontal rule a little above the TOP of the text (avoid overlap)
                $fh = $fontMetrics->getFontHeight($font, $size); // total line height in points
                $gapPxAboveTop = 2; // ~2px above top of text
                $lineY = $y - $fh - ($gapPxAboveTop * $pxToPt);
            if (method_exists($pdf, 'line')) {
                $pdf->line(30, $lineY, $w - 30, $lineY, [0,0,0], 1);
            }
        }
    </script>
</body>
</html>
