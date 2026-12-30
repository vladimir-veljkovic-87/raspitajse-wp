<?php
if(PHP_SAPI!=='cli') exit;
$markets=[
 ['Zaliv Fenjera','Split','Hrvatska','hotel uz šetalište','recepcija i terasa rade od maja do septembra'],
 ['Vrt Severac','Subotica','Srbija','voćnjak i hladnjača','berba počinje čim jutarnja rosa ispari'],
 ['Mlin Breza','Mostar','BiH','pekara na pijaci','prva isporuka za gradske prodavnice kreće u šest'],
 ['Jezerska Jedra','Ohrid','Severna Makedonija','centar za sportove na vodi','oprema se izdaje porodicama i školskim grupama'],
 ['Borova Staza','Zlatibor','Srbija','planinski apartmani','najviše smena gostiju očekujemo vikendom'],
 ['Kamen i Konac','Rijeka','Hrvatska','radionica za tende','montaže se obavljaju na terasama duž obale'],
 ['Rečni Sanduk','Brčko','BiH','distributivni centar','roba se razvrstava po rutama do prodavnica'],
 ['Trs i Zvono','Kavadarci','Severna Makedonija','vinograd','radimo u manjim ekipama tokom jesenje berbe'],
 ['Dunavska Scena','Novi Sad','Srbija','letnja festivalska bina','publika ulazi kroz tri odvojena prolaza'],
 ['Plava Kašika','Pula','Hrvatska','porodični restoran','dnevni meni menjamo prema ulovu'],
 ['Oblak na Vrhu','Jahorina','BiH','ski hotel','tokom zime grupe dolaze autobusima u talasima'],
 ['Crvena Korpa','Resen','Severna Makedonija','zasad jabuka','plodove za preradu odvajamo od konzumnih'],
 ['Pšenični Sat','Niš','Srbija','zanatska pekara','snabdevamo izletničke grupe tokom proleća'],
 ['Talasi Kvarca','Zadar','Hrvatska','kajak klub','izlete organizujemo u zavisnosti od vetra'],
 ['Kuće Paprati','Bihać','BiH','bungalovi kraj reke','do objekata se stiže pešačkim stazama'],
 ['Platno Vardar','Skoplje','Severna Makedonija','pogon za zaštitne nadstrešnice','letnje narudžbine stižu od ugostitelja'],
 ['Pruga Banaćana','Zrenjanin','Srbija','magacin semenske robe','sezona setve donosi povećan broj isporuka'],
 ['Grozd Svitanja','Ilok','Hrvatska','vinograd na padini','različite sorte beremo po posebnom kalendaru'],
 ['Svetla Vrbasa','Banja Luka','BiH','festival na otvorenom','svake večeri nastupa drugi ansambl'],
 ['Miris Dunje','Bitolj','Severna Makedonija','bistro u pešačkoj zoni','u sezoni otvaramo dodatnu baštu']
];
$roles=[
 ['Hotelijerstvo','Recepcioner|Dočekujete goste, proveravate rezervacije i predajete ključeve.','Pomoćnik za doručak|Dopunjavate švedski sto i označavate alergene.','Portir|Preuzimate prtljag i vodite evidenciju ostavljenih stvari.'],
 ['Voćarstvo','Berač voća|Berete zrele plodove i pažljivo punite gajbice.','Sortirač voća|Razvrstavate plodove po veličini i uklanjate oštećene.','Paker|Merite pune kutije i lepite deklaracije.'],
 ['Pekarstvo','Pekar|Mesite testo po recepturi i pratite temperaturu peći.','Prodavac peciva|Izlažete pecivo i primate narudžbine za sledeći dan.','Pomoćnik u pekari|Pripremate plehove i odmeravate brašno.'],
 ['Sport','Izdavalac opreme|Podešavate prsluke i beležite vreme povratka opreme.','Vodič za kajak|Vodite ture na vodi uz obaveznu licencu i bezbednosni brifing.','Serviser opreme|Proveravate ventile i menjate dotrajale trake.'],
 ['Smeštaj','Sobarica|Menjate posteljinu i proveravate inventar pre dolaska gostiju.','Domar|Otklanjate male kvarove i beležite zahteve za servis.','Radnik u vešeraju|Razvrstavate veš i pripremate komplete peškira.'],
 ['Montaža','Monter tendi|U paru postavljate nosače i proveravate zatezanje platna.','Krojač platna|Prenosite mere sa nacrta i šijete ojačane rubove.','Magacioner alata|Izdajete alat ekipama i proveravate povrat.'],
 ['Logistika','Komisionar|Skenirate artikle i slažete ih prema otpremnici.','Viljuškarista|Uz važeću dozvolu premeštate označene palete.','Dispečer|Usklađujete termine utovara sa vozačima.'],
 ['Vinogradarstvo','Berač grožđa|Odsecate zdrave grozdove i odvajate oštećene bobice.','Radnik u podrumu|Perete sudove i vodite dnevnik prijema grožđa.','Kontrolor prijema|Merite masu grožđa i obeležavate svaku partiju.'],
 ['Događaji','Redar publike|Usmeravate goste i proveravate ulaznice skenerom.','Tehničar bine|Povezujete rasvetu prema planu tehničkog rukovodioca.','Koordinator volontera|Delite raspored i vodite evidenciju pauza.'],
 ['Ugostiteljstvo','Konobar|Preuzimate porudžbine i usklađujete posluženje sa kuhinjom.','Kuvar|Pripremate dnevna jela i kontrolišete zalihe namirnica.','Pomoćni kuvar|Perete povrće i pripremate priloge po nalogu šefa.']
];
function actor764($i){
 global $markets;
 if($i<20)return ['employer',$markets[$i][0],sprintf('rs764e%02d',$i+1)];
 $n=$i-20;
 $a=explode(' ','Ana Bojan Vera Luka Mina Stefan Sara Petar Dunja Viktor')[$n%10];
 $b=explode(' ','Lipan Javor Borin Kalin Bukva Kesten Zorin Vidar Dunav Vrelo')[intdiv($n,10)];
 return ['candidate',"$a $b",sprintf('rs764c%03d',$n+1)];
}
function details764($i,$base){
 global $markets,$roles;
 $k=$i%20;
 [$company,$city,$country,$place,$context]=$markets[$k];
 $row=$roles[$k%10];
 $r=intdiv($i,20)+1;
 [$role,$work]=explode('|',$row[$r]);
 $shift=['06–14 h','08–16 h','14–22 h','dve smene po dogovoru'][($i+$r)%4];
 $stay=['Obezbeđena dvokrevetna soba bez doplate.','Smeštaj nije uključen. Organizovan je lokalni prevoz.','Smeštaj u zajedničkom apartmanu uz doplatu 80 EUR mesečno.'][($i+$k)%3];
 $xp=($r==2||$k%10===5)?'Potrebno je iskustvo od najmanje jedne sezone.':'Početnicima pružamo praktičnu obuku.';
 $pay=($country==='Hrvatska'?1150:740)+($i*37%340);
 $until=gmdate('Y-m-d',strtotime($base.' +'.(45+($i*11%95)).' days'));
 $title="$role – $city";
 $text="<p><strong>$company · $city, $country</strong> — $place. U sezoni $context.</p><p>$work $xp</p><p>Smene: $shift. Mesečna neto zarada u protivvrednosti $pay EUR. $stay</p><p>Rok prijave: $until. Navedite kada možete da počnete. Za rad u inostranstvu proverite uslove dozvole pre dolaska.</p><p>Demonstracioni oglas · nema stvarnog zapošljavanja.</p>";
 return [$title,$text,$city,$row[0],$role,$until,$pay,$shift];
}
