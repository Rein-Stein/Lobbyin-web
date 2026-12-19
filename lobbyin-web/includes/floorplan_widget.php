<?php
// Reusable interactive floor plan. Required: $floorplanRooms, $floorplanBuildings, optional selected values.
$fpBuilding = (int)($floorplanBuildingId ?? ($floorplanBuildings[0]['id'] ?? 0));
$fpFloor = (int)($floorplanFloor ?? 1);
$fpDate = (string)($floorplanDate ?? date('Y-m-d'));
$fpMode = (string)($floorplanMode ?? 'browse');
?>
<section class="floorplan-widget card" data-floorplan-widget data-mode="<?= e($fpMode) ?>" data-date="<?= e($fpDate) ?>" data-availability-url="<?= e(url('pages/booking_ketersediaan.php')) ?>">
  <div class="floorplan-widget-head">
    <div><span class="eyebrow">PETA LOKASI RUANG</span><h2>Denah Gedung</h2><p class="muted">Pilih gedung dan lantai untuk melihat posisi ruangan.</p></div>
    <div class="floorplan-filters">
      <label>Gedung<select data-fp-building><?php foreach($floorplanBuildings as $g): ?><option value="<?= (int)$g['id'] ?>" <?= $fpBuilding===(int)$g['id']?'selected':'' ?>><?= e($g['nama_gedung']) ?></option><?php endforeach; ?></select></label>
      <label>Lantai<select data-fp-floor><?php for($i=1;$i<=3;$i++): ?><option value="<?= $i ?>" <?= $fpFloor===$i?'selected':'' ?>>Lantai <?= $i ?></option><?php endfor; ?></select></label>
    </div>
  </div>
  <div class="floorplan-canvas-wrap"><svg data-fp-svg viewBox="0 0 820 430" role="img" aria-label="Denah gedung dan ruangan"></svg></div>
  <div class="floorplan-legend"><span><i class="legend-dot available"></i>Tersedia</span><span><i class="legend-dot full"></i>Terisi</span><span><i class="legend-dot selected"></i>Dipilih</span><span><i class="legend-dot neutral"></i>Fasilitas umum</span></div>
  <div class="floorplan-detail" data-fp-detail aria-live="polite">Pilih ruangan pada denah untuk melihat informasi.</div>
  <script type="application/json" data-fp-rooms><?= json_encode($floorplanRooms, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE) ?></script>
</section>
