@if ($errors->any())
  <div class="rounded-lg border border-rose-300 bg-rose-50 text-rose-800 text-xs font-semibold p-3">
    <ul class="list-disc pl-4 space-y-0.5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
  </div>
@endif
