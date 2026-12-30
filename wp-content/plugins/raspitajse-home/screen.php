<?php
defined('ABSPATH') || exit;
$icon = static function ($key) {
    $paths = [
        'pin'=>'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0M15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
        'bag'=>'M3 7h18v14H3zM8 7V4h8v3M3 12q9 5 18 0M12 13v3',
        'arrow'=>'M3 12h18m-7-7 7 7-7 7',
        'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
        'menu'=>'M3 5h18M3 12h18M3 19h18',
    ];
    echo '<svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="'.$paths[$key].'"/></svg>';
};
$account = static function () use ($links) {
    foreach ($links as $label=>$url) {
        echo '<a href="'.esc_url($url).'">'.esc_html($label).'</a>';
    }
};
?>
<!doctype html>
<html lang="sr-Latn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head() ?>
</head>
<body <?php body_class('rs-home') ?>>
<?php wp_body_open() ?>
<a class="skip" href="#main">Pređi na sadržaj</a>
<header><nav class="wrap" aria-label="Glavna navigacija">
<a class="brand" href="<?= esc_url(home_url('/')) ?>">RASPITAJ<span>SE</span></a>
<a href="<?= esc_url($jobs) ?>" <?= !$front?'aria-current="page"':'' ?>>Poslovi</a>
<?php if ($links): ?><div class="account"><?php $account() ?></div>
<details><summary aria-label="Meni"><?php $icon('menu') ?></summary><div><?php $account() ?></div></details><?php endif ?>
</nav></header>
<main id="main">
<section class="intro <?= $front?'coast':'list' ?>"><div class="wrap">
<?php if ($front): ?>
<h1>Sezonski poslovi<br>i rad u <span>inostranstvu</span></h1>
<?php else: ?><h1>Poslovi</h1><?php endif ?>
<?php if ($data): ?>
<form action="<?= esc_url(strtok($jobs,'?')) ?>" method="get" role="search">
<?php if (wp_parse_url($jobs,PHP_URL_QUERY)): ?>
<input type="hidden" name="page_id" value="<?= (int)$id ?>">
<?php endif ?>
<label><?php $icon('bag') ?><span>Naslov oglasa
<input name="naslov" placeholder="Npr. Recepcioner" value="<?= esc_attr($data['criteria']->title) ?>"></span></label>
<label><?php $icon('pin') ?><span>Lokacija
<select name="grad"><option value="">Sve lokacije</option>
<?php foreach ($data['catalog'] as $slug=>$name): ?>
<option value="<?= esc_attr($slug) ?>" <?= selected($data['criteria']->location,$slug,false) ?>><?= esc_html($name) ?></option>
<?php endforeach ?>
</select></span></label>
<button><?php $icon('search') ?><?= $front?'Pronađite poslove':'Pretraži' ?></button>
</form>
<p>Samo naslov i tačna lokacija. Najnoviji prvo, bez prednosti istaknutih.</p>
<?php elseif ($id): ?>
<h2 role="alert"><?= [400=>'Proverite filtere i broj strane.',404=>'Ova strana ne postoji.',503=>'Oglasi trenutno nisu dostupni.'][$status] ?></h2>
<?php endif ?>
<?php if (!$front): ?><a href="<?= esc_url($jobs) ?>">Obriši filtere</a><?php endif ?>
<?php if (!$id || $status === 503): ?><a href="<?= esc_url($archive) ?>">Otvori arhivu poslova</a><?php endif ?>
</div></section>
<?php if ($data): ?>
<section class="wrap results">
<div class="heading">
<?php if ($front): ?><h2>Najnoviji poslovi</h2><a href="<?= esc_url($jobs) ?>">Svi poslovi <?php $icon('arrow') ?></a>
<?php else: ?><h2>Broj rezultata <b><?= $data['page']->total ?></b></h2><?php endif ?>
</div>
<?php if (!$data['items']): ?><p>Nema oglasa za ovaj izbor. Probajte kasnije ili promenite filtere.</p><?php endif ?>
<div class="cards">
<?php foreach ($data['items'] as $item): ?>
<article data-job="<?= (int)$item['id'] ?>"><a href="<?= esc_url($item['url']) ?>">
<div class="meta"><?php $icon('pin') ?><?= esc_html($item['location'] ?: 'Lokacija nije navedena') ?></div>
<h3><?= esc_html($item['title'] ?: 'Oglas') ?></h3>
<div class="bottom"><time datetime="<?= esc_attr($item['date']) ?>">Objavljeno <?= esc_html(implode('. ',array_reverse(explode('-',$item['date'])))) ?>.</time><?php $icon('arrow') ?></div>
</a></article>
<?php endforeach ?>
</div>
<?php if (!$front && $data['page']->pages>1):
    $page = $data['page'];
    $filters = ['naslov'=>urlencode($data['criteria']->title),'grad'=>urlencode($data['criteria']->location)];
?>
<nav class="pages" aria-label="Stranice">
<?php foreach ([-1=>'Prethodna',0=>"$page->number / $page->pages",1=>'Sledeća'] as $step=>$label):
    $n = $page->number+$step;
    if (!$step): ?><span aria-current="page"><?= esc_html($label) ?></span>
    <?php elseif ($n>0 && $n<=$page->pages): ?>
<a href="<?= esc_url(add_query_arg($filters+['strana'=>$n],$jobs)) ?>"><?= esc_html($label) ?></a>
    <?php endif;
endforeach ?>
</nav>
<?php endif ?>
</section>
<?php endif ?>
</main>
<?php wp_footer() ?>
</body></html>
