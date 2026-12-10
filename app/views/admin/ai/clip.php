<?php /** Fenster des Lesezeichens «An VylarisOffers senden». */ ?>
<div class="w-full max-w-md" id="clip" data-save-url="<?= e(url('admin/ai/clip')) ?>" data-new-url="<?= e(url('admin/offers/new')) ?>" data-ready="<?= $ready ? '1' : '0' ?>">
  <div class="card p-6">
    <div class="flex items-center gap-3">
      <span class="grid size-10 place-items-center rounded-lg bg-brand-50 text-xl text-brand-600"><i class="bx bx-bookmark-plus"></i></span>
      <div><h1 class="text-base font-semibold text-slate-900">An <?= e(Brand::name()) ?> senden</h1><p class="text-sm text-slate-500" data-clip-sub>Warte auf die Seite …</p></div>
    </div>
    <?php if (!$ready): ?>
      <p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200">Die KI-Anbindung ist nicht aktiviert (Verwaltung › KI-Assistent).</p>
    <?php else: ?>
    <div class="mt-5 space-y-3" data-clip-body>
      <div class="flex items-center gap-3 text-sm text-slate-600" data-clip-wait><i class="bx bx-loader-alt animate-spin text-xl text-brand-600"></i><span>Daten der Seite werden empfangen …</span></div>
      <p class="hidden text-sm text-slate-500" data-clip-hint>Öffnen Sie dieses Fenster über das Lesezeichen auf der Produktseite. Direkt aufgerufen kann es keine Seite lesen.</p>
      <p class="hidden rounded-lg bg-rose-50 p-3 text-sm text-rose-700 ring-1 ring-rose-200" data-clip-error></p>
      <div class="hidden space-y-3" data-clip-result>
        <div class="flex gap-3">
          <img class="hidden size-20 shrink-0 rounded-lg border border-slate-200 bg-surface object-contain" alt="" data-clip-img>
          <div class="min-w-0"><p class="font-semibold text-slate-900" data-clip-title></p><p class="mt-1 text-sm text-slate-500" data-clip-price></p></div>
        </div>
        <p class="text-sm leading-relaxed text-slate-600" data-clip-desc></p>
        <p class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 ring-1 ring-emerald-200"><i class="bx bx-check-circle align-middle text-lg"></i> In der Zwischenablage gespeichert. Im Offerten-Editor über <strong>«Aus Zwischenablage»</strong> einfügen.</p>
        <div class="flex flex-wrap gap-2">
          <a class="btn btn-primary" data-clip-new target="_blank" rel="noopener"><i class="bx bx-file"></i>Neue Offerte</a>
          <button type="button" class="btn btn-secondary" data-clip-close>Fenster schliessen</button>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
<script src="<?= e(asset('js/clip.js')) ?>" defer></script>
