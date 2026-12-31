<?php
// বাংলা মন্তব্য: ছবির কৃতিত্বের পেজ। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
$icon = fn(string $n): string => '<svg class="ic" aria-hidden="true"><use href="' . url('assets/brand/icons.svg') . '#i-' . $n . '"/></svg>';
?>
<div class="pagehead">
  <div>
    <div class="eyebrow">Sources and licences</div>
    <h1><?= t('credits') ?></h1>
    <p class="lede">Photographs are documentary archive images. They show their original scenes. They are not records of operations on this platform.</p>
  </div>
</div>
<div class="split credits-grid">
  <section class="panel prose" aria-label="Geography credit">
    <h2>Geography</h2>
    <p>Coverage: <?= num($geography['divisions']) ?> divisions, <?= num($geography['districts']) ?> districts, <?= num($geography['upazilas']) ?> upazilas and <?= num($geography['unions']) ?> unions.</p>
    <p>Dataset: <a href="https://github.com/nuhil/bangladesh-geocode">Bangladesh geocode dataset</a> on GitHub, under the MIT licence.</p>
    <p>Official names, BBS codes and coordinates come from Bangladesh Bureau of Statistics geocodes, published by UN OCHA as the Bangladesh Subnational Administrative Boundaries dataset, known as COD AB, under CC BY IGO.</p>
    <p>Bangla names and the union list were collected from bangladesh.gov.bd sources.</p>
    <p>District poster shapes: simplified district boundaries from the bangladesh geocode dataset by nuhil, based on UN OCHA COD AB boundaries, bundled locally in assets geo districts file. The poster is a coverage picture, not an official boundary map.</p>
    <p>Map tiles and map data: OpenStreetMap contributors.</p>
  </section>
  <section class="panel prose" aria-label="Photography credit">
    <h2>Photography</h2>
    <p>Images are used under CC BY, CC BY SA or public domain terms, as stated on each source page. Resized versions keep the same licence.</p>
    <p>Creators include Editorstandard, Wasiul Bahar, Nayeemibnmatiur, Ashraful Islam Shimul, Sumon Mallick, Kayser Ahmad, Owais Al Qarni, Needy Foundation, DFID, Helena Wright, Khokarahman and Press Information Department.</p>
    <p>Full list with source links: <a href="<?= url('assets/images/CREDITS.md') ?>">image credits</a>.</p>
    <p>Reporter evidence and private beneficiary records are never shown as photography.</p>
  </section>
</div>
