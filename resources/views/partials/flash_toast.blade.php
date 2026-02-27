@php
    $flashSuccess = session('success');
    $flashError = session('error');
@endphp
@if($flashSuccess || $flashError)
<div id="flashToast" class="fixed top-4 right-4 z-9999 transition-opacity duration-500">
    <div class="shadow-lg rounded-md px-4 py-3 border {{ $flashError ? 'bg-red-50 border-red-300 text-red-800' : 'bg-green-50 border-green-300 text-green-800' }}">
        <div class="flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 {{ $flashError ? 'text-red-600' : 'text-green-600' }}" viewBox="0 0 20 20" fill="currentColor">
                @if($flashError)
                    <path fill-rule="evenodd" d="M18 10A8 8 0 11.002 10 8 8 0 0118 10zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 102 0v-3a1 1 0 10-2 0z" clip-rule="evenodd" />
                @else
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 10-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                @endif
            </svg>
            <div class="font-semibold text-sm">{{ $flashError ?: $flashSuccess }}</div>
            <button type="button" class="ml-2 text-xs text-gray-600 hover:text-gray-800" onclick="document.getElementById('flashToast')?.classList.add('opacity-0'); setTimeout(()=>document.getElementById('flashToast')?.remove(), 500);">Dismiss</button>
        </div>
    </div>
</div>
<script>
    setTimeout(function(){
        var el = document.getElementById('flashToast');
        if (!el) return;
        el.classList.add('opacity-0');
        setTimeout(function(){ try { el.remove(); } catch(e){} }, 600);
    }, 2500);
</script>
@endif
