<?php
defined('ABSPATH') || exit;
$reset = add_query_arg('page_id', $id, $url);
?>
<header><nav><a href="<?= esc_url($url) ?>">‹ &nbsp; Početna</a><strong>raspitajse<span>.</span></strong></nav></header>
<main>
<section class="hero">
<h1>Poslovi</h1>
<p>Pretraga samo po naslovu i tačnoj lokaciji. Najnoviji oglasi su prvi, bez prednosti istaknutih.</p>
<form role="search" action="<?= esc_url($url) ?>" method="get">
<input type="hidden" name="page_id" value="<?= (int)$id ?>">
<label>Naslov oglasa<input name="naslov" placeholder="Npr. Recepcioner" value="<?= esc_attr($criteria?->title ?? '') ?>"></label>
<label>Lokacija<select name="grad"><option value="">Sve lokacije</option>
<?php foreach ($catalog as $slug => $name): ?>
<option value="<?= esc_attr($slug) ?>" <?= selected($criteria?->location, $slug, false) ?>><?= esc_html($name) ?></option>
<?php endforeach ?>
</select></label>
<button>Pretraži</button>
</form>
<a class="reset" href="<?= esc_url($reset) ?>">Obriši filtere</a>
</section>
<?php if ($status !== 200): ?>
<h2 role="alert"><?= [400=>'Proverite filtere i broj strane.',404=>'Ova strana ne postoji.',503=>'Oglasi trenutno nisu dostupni. Pokušajte kasnije.'][$status] ?></h2>
<?php else: ?>
<h2>Broj rezultata <b><?= $page->total ?></b></h2>
<?php if (!$page->total): ?><p>Nema oglasa za ovaj izbor. Probajte kraći naslov ili drugu lokaciju.</p><?php endif ?>
<?php foreach ($page->items as $item): ?>
<article data-job="<?= $item['id'] ?>">
<a href="<?= esc_url(get_permalink($item['reference'])) ?>">
<h3><?= esc_html($item['title'] ?: 'Oglas') ?></h3>
<div><strong><?= esc_html($item['location'] ?: 'Lokacija nije navedena') ?></strong>
<time datetime="<?= esc_attr($item['date']) ?>">Objavljeno <?= esc_html(implode('. ', array_reverse(explode('-', $item['date'])))) ?>.</time></div>
<span aria-hidden="true">→</span></a></article>
<?php endforeach ?>
<?php if ($page->pages > 1): ?>
<nav aria-label="Stranice">
<?php foreach ([-1=>'Prethodna',0=>"$page->number / $page->pages",1=>'Sledeća'] as $step => $label):
    $n = $page->number + $step;
    if (!$step): ?><span aria-current="page"><?= esc_html($label) ?></span>
    <?php elseif ($n > 0 && $n <= $page->pages): ?>
<a href="<?= esc_url(add_query_arg(['naslov'=>urlencode($criteria->title),'grad'=>urlencode($criteria->location),'strana'=>$n],$reset)) ?>"><?= esc_html($label) ?></a>
    <?php endif;
endforeach ?>
</nav>
<?php endif; endif ?>
</main>
