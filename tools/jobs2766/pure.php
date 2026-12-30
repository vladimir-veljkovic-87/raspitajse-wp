<?php
use Raspitajse\Search\Criteria;
use Raspitajse\Search\Page;

require __DIR__.'/../../wp-content/plugins/raspitajse-job-search/Search.php';
function check($ok) {
    if (!$ok) throw new Exception('check failed at '.debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,1)[0]['line']);
}
$day = '2026-12-30';
$row = ['id'=>1,'published'=>true,'protected'=>false,'filled'=>false,'expiry'=>[],
    'locations'=>['split'=>'Split'],'title'=>"Čačak \t  ПОСАО %_",'reference'=>1,'publishedAt'=>$day,'address'=>'Beograd'];
foreach (['','čaČak  посао','%_', 'ПОСАО'] as $term) {
    check((new Criteria($term,'split','1',['split']))->accepts($row,$day));
}
foreach (['Cacak','Beograd','%a','_a'] as $term) {
    check(!(new Criteria($term,'','1',[]))->accepts($row,$day));
}
$c = new Criteria('','','1',[]);
foreach ([['published'=>false],['protected'=>true],['filled'=>true],['expiry'=>['2026-12-29']],
          ['expiry'=>['2027-02-29']],['expiry'=>[$day,'2027-02-01']],['expiry'=>['invalid']]] as $change) {
    check(!$c->accepts($change+$row,$day));
}
check($c->accepts(['expiry'=>[$day,$day]]+$row,$day));
check(!(new Criteria('','parent','1',['parent']))->accepts($row,$day));
foreach ([['','','0'],['','','01'],['','','1001'],['','alien','1'],[[],'','1'],["\xff",'','1'],[str_repeat('ć',101),'','1']] as $args) {
    try { new Criteria(...[...$args,[]]); check(false); } catch (InvalidArgumentException $e) {}
}
new Criteria(str_repeat('ž',100),'','1000',[]);
foreach ([0,1,10,11] as $n) {
    $rows = [];
    for ($i=$n;$i>0;$i--) $rows[] = ['id'=>$i]+$row;
    $p = Page::collect($rows,$c,$day);
    check($p->total===$n && count($p->items)===min(10,$n) && $p->pages===(int)ceil($n/10));
    try {
        $next = Page::collect($rows,new Criteria('','','2',[]),$day);
        check($n===11 && array_column($next->items,'id')===[1]);
    } catch (OutOfRangeException $e) { check($n<=10); }
}
echo "PASS pure\n";
