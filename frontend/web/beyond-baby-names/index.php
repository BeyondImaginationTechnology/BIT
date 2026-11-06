<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/ecosystem.php';
$wallet = beyond_nav_bootstrap('Beyond Baby Names');
$names = [
 ['name'=>'Aaliyah','style'=>'Girl','origin'=>'Arabic','meaning'=>'Exalted and noble','pronunciation'=>'ah-LEE-yah','vibes'=>['Graceful','Modern'],'popularity'=>86],
 ['name'=>'Amara','style'=>'Girl','origin'=>'Igbo','meaning'=>'Grace','pronunciation'=>'ah-MAR-ah','vibes'=>['Global','Gentle'],'popularity'=>72],
 ['name'=>'Ari','style'=>'Unisex','origin'=>'Hebrew','meaning'=>'Lion','pronunciation'=>'AR-ee','vibes'=>['Short','Bold'],'popularity'=>69],
 ['name'=>'Aurora','style'=>'Girl','origin'=>'Latin','meaning'=>'Dawn','pronunciation'=>'uh-ROAR-uh','vibes'=>['Celestial','Romantic'],'popularity'=>91],
 ['name'=>'Caleb','style'=>'Boy','origin'=>'Hebrew','meaning'=>'Faithful','pronunciation'=>'KAY-leb','vibes'=>['Biblical','Classic'],'popularity'=>82],
 ['name'=>'Cassian','style'=>'Boy','origin'=>'Latin','meaning'=>'Hollow','pronunciation'=>'CASH-un','vibes'=>['Rare','Literary'],'popularity'=>34],
 ['name'=>'Celeste','style'=>'Girl','origin'=>'Latin','meaning'=>'Heavenly','pronunciation'=>'seh-LEST','vibes'=>['Celestial','Elegant'],'popularity'=>53],
 ['name'=>'Elio','style'=>'Boy','origin'=>'Italian','meaning'=>'Sun','pronunciation'=>'EH-lee-oh','vibes'=>['Bright','Rare'],'popularity'=>42],
 ['name'=>'Elodie','style'=>'Girl','origin'=>'French','meaning'=>'Foreign riches','pronunciation'=>'EL-oh-dee','vibes'=>['French','Musical'],'popularity'=>38],
 ['name'=>'Elsa','style'=>'Girl','origin'=>'German','meaning'=>'Pledged to God','pronunciation'=>'EL-sah','vibes'=>['Vintage','Brave'],'popularity'=>48],
 ['name'=>'Ezra','style'=>'Unisex','origin'=>'Hebrew','meaning'=>'Helper','pronunciation'=>'EZ-rah','vibes'=>['Biblical','Gentle'],'popularity'=>93],
 ['name'=>'Imani','style'=>'Unisex','origin'=>'Swahili','meaning'=>'Faith','pronunciation'=>'ee-MAH-nee','vibes'=>['Spiritual','Global'],'popularity'=>45],
 ['name'=>'Isla','style'=>'Girl','origin'=>'Scottish','meaning'=>'Island','pronunciation'=>'EYE-lah','vibes'=>['Nature','Soft'],'popularity'=>96],
 ['name'=>'Jude','style'=>'Unisex','origin'=>'Latin','meaning'=>'Praised','pronunciation'=>'JOOD','vibes'=>['Classic','Cool'],'popularity'=>77],
 ['name'=>'Kai','style'=>'Unisex','origin'=>'Hawaiian','meaning'=>'Sea','pronunciation'=>'KYE','vibes'=>['Nature','Short'],'popularity'=>89],
 ['name'=>'Levi','style'=>'Boy','origin'=>'Hebrew','meaning'=>'Joined in harmony','pronunciation'=>'LEE-vye','vibes'=>['Biblical','Warm'],'popularity'=>97],
 ['name'=>'Lina','style'=>'Girl','origin'=>'Arabic','meaning'=>'Tender','pronunciation'=>'LEE-nah','vibes'=>['Soft','International'],'popularity'=>61],
 ['name'=>'Luca','style'=>'Unisex','origin'=>'Italian','meaning'=>'Bringer of light','pronunciation'=>'LOO-kah','vibes'=>['Bright','Modern'],'popularity'=>94],
 ['name'=>'Luna','style'=>'Girl','origin'=>'Latin','meaning'=>'Moon','pronunciation'=>'LOO-nah','vibes'=>['Celestial','Dreamy'],'popularity'=>98],
 ['name'=>'Maeve','style'=>'Girl','origin'=>'Irish','meaning'=>'She who intoxicates','pronunciation'=>'MAYV','vibes'=>['Mythic','Strong'],'popularity'=>84],
 ['name'=>'Maelle','style'=>'Girl','origin'=>'Breton','meaning'=>'Princess','pronunciation'=>'mah-EL','vibes'=>['French','Rare'],'popularity'=>31],
 ['name'=>'Malia','style'=>'Girl','origin'=>'Hawaiian','meaning'=>'Beloved','pronunciation'=>'mah-LEE-ah','vibes'=>['Warm','Global'],'popularity'=>58],
 ['name'=>'Mika','style'=>'Unisex','origin'=>'Japanese','meaning'=>'Beautiful fragrance','pronunciation'=>'MEE-kah','vibes'=>['Modern','Gentle'],'popularity'=>43],
 ['name'=>'Milo','style'=>'Boy','origin'=>'German','meaning'=>'Merciful','pronunciation'=>'MY-loh','vibes'=>['Playful','Vintage'],'popularity'=>88],
 ['name'=>'Nadia','style'=>'Girl','origin'=>'Slavic','meaning'=>'Hope','pronunciation'=>'NAH-dee-ah','vibes'=>['Hopeful','Classic'],'popularity'=>55],
 ['name'=>'Noah','style'=>'Unisex','origin'=>'Hebrew','meaning'=>'Rest and comfort','pronunciation'=>'NOH-ah','vibes'=>['Biblical','Peaceful'],'popularity'=>100],
 ['name'=>'Nova','style'=>'Unisex','origin'=>'Latin','meaning'=>'New','pronunciation'=>'NOH-vah','vibes'=>['Celestial','Bold'],'popularity'=>75],
 ['name'=>'Orion','style'=>'Boy','origin'=>'Greek','meaning'=>'Rising in the sky','pronunciation'=>'oh-RYE-un','vibes'=>['Celestial','Mythic'],'popularity'=>51],
 ['name'=>'Sacha','style'=>'Unisex','origin'=>'French','meaning'=>'Defender','pronunciation'=>'SAH-shah','vibes'=>['French','Artistic'],'popularity'=>36],
 ['name'=>'Sage','style'=>'Unisex','origin'=>'Latin','meaning'=>'Wise','pronunciation'=>'SAYJ','vibes'=>['Nature','Calm'],'popularity'=>79],
 ['name'=>'Selah','style'=>'Girl','origin'=>'Hebrew','meaning'=>'Pause and reflect','pronunciation'=>'SEE-lah','vibes'=>['Biblical','Peaceful'],'popularity'=>47],
 ['name'=>'Sol','style'=>'Unisex','origin'=>'Spanish','meaning'=>'Sun','pronunciation'=>'SOHL','vibes'=>['Bright','Short'],'popularity'=>28],
 ['name'=>'Theo','style'=>'Boy','origin'=>'Greek','meaning'=>'Gift of God','pronunciation'=>'THEE-oh','vibes'=>['Classic','Warm'],'popularity'=>92],
 ['name'=>'Zaylen','style'=>'Boy','origin'=>'Modern','meaning'=>'Calm strength','pronunciation'=>'ZAY-len','vibes'=>['Modern','Rare'],'popularity'=>25],
 ['name'=>'Zuri','style'=>'Girl','origin'=>'Swahili','meaning'=>'Beautiful','pronunciation'=>'ZOO-ree','vibes'=>['Bright','Global'],'popularity'=>67],
 // French & Francophone Heritage Collection
 ['name'=>'Amélie','style'=>'Girl','origin'=>'French','meaning'=>'Hardworking, beloved, and sweet','pronunciation'=>'ah-may-LEE','vibes'=>['French','Romantic'],'popularity'=>68],
 ['name'=>'Antoine','style'=>'Boy','origin'=>'French','meaning'=>'Priceless and highly praiseworthy','pronunciation'=>'ahn-TWAHN','vibes'=>['French','Classic'],'popularity'=>74],
 ['name'=>'Augustin','style'=>'Boy','origin'=>'French','meaning'=>'Venerable, stately, and majestic','pronunciation'=>'oh-goos-TAN','vibes'=>['French','Literary'],'popularity'=>58],
 ['name'=>'Baptiste','style'=>'Boy','origin'=>'French','meaning'=>'One who brings renewal and peace','pronunciation'=>'bah-TEEST','vibes'=>['French','Classic'],'popularity'=>65],
 ['name'=>'Camille','style'=>'Unisex','origin'=>'French','meaning'=>'Noble attendant of pure heart','pronunciation'=>'kah-MEEY','vibes'=>['French','Classic'],'popularity'=>82],
 ['name'=>'Céline','style'=>'Girl','origin'=>'French','meaning'=>'Heavenly serenity and sky','pronunciation'=>'say-LEEN','vibes'=>['French','Celestial'],'popularity'=>61],
 ['name'=>'Chloé','style'=>'Girl','origin'=>'French','meaning'=>'Young blooming green sprout','pronunciation'=>'kloh-AY','vibes'=>['French','Bright'],'popularity'=>87],
 ['name'=>'Clément','style'=>'Boy','origin'=>'French','meaning'=>'Gentle, merciful, and composed','pronunciation'=>'klay-MAHN','vibes'=>['French','Gentle'],'popularity'=>59],
 ['name'=>'Étienne','style'=>'Boy','origin'=>'French','meaning'=>'Crown of noble achievement','pronunciation'=>'ay-tee-EN','vibes'=>['French','Literary'],'popularity'=>52],
 ['name'=>'Gabriel','style'=>'Boy','origin'=>'French','meaning'=>'God is my steady strength','pronunciation'=>'gah-bree-EL','vibes'=>['French','Biblical'],'popularity'=>95],
 ['name'=>'Juliette','style'=>'Girl','origin'=>'French','meaning'=>'Youthful, gentle, and radiant','pronunciation'=>'zhoo-lee-ET','vibes'=>['French','Romantic'],'popularity'=>88],
 ['name'=>'Loïc','style'=>'Boy','origin'=>'Breton','meaning'=>'Famed and courageous champion','pronunciation'=>'loh-EEK','vibes'=>['French','Modern'],'popularity'=>44],
 ['name'=>'Louis','style'=>'Boy','origin'=>'French','meaning'=>'Famous and revered protector','pronunciation'=>'loo-EE','vibes'=>['French','Classic'],'popularity'=>93],
 ['name'=>'Lucien','style'=>'Boy','origin'=>'French','meaning'=>'Luminous bringer of dawn','pronunciation'=>'loo-see-AN','vibes'=>['French','Bright'],'popularity'=>54],
 ['name'=>'Manon','style'=>'Girl','origin'=>'French','meaning'=>'Beloved star of the sea','pronunciation'=>'mah-NOHN','vibes'=>['French','Vintage'],'popularity'=>76],
 ['name'=>'Margot','style'=>'Girl','origin'=>'French','meaning'=>'Precious and luminous pearl','pronunciation'=>'mar-GOH','vibes'=>['French','Classic'],'popularity'=>79],
 ['name'=>'Mathilde','style'=>'Girl','origin'=>'French','meaning'=>'Mighty and noble in gentle strength','pronunciation'=>'mah-TEELD','vibes'=>['French','Strong'],'popularity'=>63],
 ['name'=>'Mireille','style'=>'Girl','origin'=>'Provençal','meaning'=>'To admire with heartfelt wonder','pronunciation'=>'mee-RAY','vibes'=>['French','Musical'],'popularity'=>37],
 ['name'=>'Raphaël','style'=>'Boy','origin'=>'French','meaning'=>'Healing warmth of God','pronunciation'=>'rah-fah-EL','vibes'=>['French','Artistic'],'popularity'=>91],
 ['name'=>'Solène','style'=>'Girl','origin'=>'French','meaning'=>'Solemn dignity and golden sun','pronunciation'=>'soh-LEN','vibes'=>['French','Bright'],'popularity'=>47],
 ['name'=>'Théo','style'=>'Boy','origin'=>'French','meaning'=>'Divine gift of wonder','pronunciation'=>'tay-OH','vibes'=>['French','Warm'],'popularity'=>85],
 ['name'=>'Altagracia','style'=>'Girl','origin'=>'Caribbean (Dominican)','meaning'=>'High grace and protection','pronunciation'=>'ahl-tah-GRAH-see-ah','vibes'=>['Spiritual','Graceful'],'popularity'=>63],
 ['name'=>'Anacaona','style'=>'Girl','origin'=>'Caribbean (Taíno)','meaning'=>'Golden flower','pronunciation'=>'ah-nah-kah-OH-nah','vibes'=>['Mythic','Nature'],'popularity'=>46],
 ['name'=>'Belizaire','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Courageous soldier of grace','pronunciation'=>'beh-lee-ZAIR','vibes'=>['Brave','Literary'],'popularity'=>39],
 ['name'=>'Brielle','style'=>'Girl','origin'=>'Caribbean (Barbadian)','meaning'=>'God is my strength','pronunciation'=>'bree-EL','vibes'=>['Modern','Graceful'],'popularity'=>78],
 ['name'=>'Cassandra','style'=>'Girl','origin'=>'Caribbean (Bahamian)','meaning'=>'Shining upon humanity','pronunciation'=>'kuh-SAN-druh','vibes'=>['Bright','Classic'],'popularity'=>71],
 ['name'=>'Cedella','style'=>'Girl','origin'=>'Caribbean (Jamaican)','meaning'=>'Gentle melody and soul','pronunciation'=>'seh-DEL-uh','vibes'=>['Musical','Warm'],'popularity'=>52],
 ['name'=>'Dantor','style'=>'Girl','origin'=>'Caribbean (Haitian)','meaning'=>'Steadfast fiercely loving protector','pronunciation'=>'dahn-TOHR','vibes'=>['Mythic','Strong'],'popularity'=>35],
 ['name'=>'Dayana','style'=>'Girl','origin'=>'Caribbean (Cuban)','meaning'=>'Luminous and divine','pronunciation'=>'dah-YAH-nah','vibes'=>['Bright','Romantic'],'popularity'=>69],
 ['name'=>'Dieunor','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Honoring God with dignity','pronunciation'=>'dyuh-NOR','vibes'=>['Spiritual','Rare'],'popularity'=>38],
 ['name'=>'Eliezer','style'=>'Boy','origin'=>'Caribbean (Puerto Rican)','meaning'=>'God has helped','pronunciation'=>'el-ee-EH-zehr','vibes'=>['Biblical','Warm'],'popularity'=>66],
 ['name'=>'Emmanuela','style'=>'Girl','origin'=>'Caribbean (Haitian)','meaning'=>'God is with us always','pronunciation'=>'eh-mahn-WEH-lah','vibes'=>['Spiritual','Graceful'],'popularity'=>58],
 ['name'=>'Evens','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Bearer of good tidings','pronunciation'=>'ee-VENZ','vibes'=>['Modern','Short'],'popularity'=>44],
 ['name'=>'Fabienne','style'=>'Girl','origin'=>'Caribbean (Haitian)','meaning'=>'Prosperous grower','pronunciation'=>'fah-bee-EN','vibes'=>['French','Elegant'],'popularity'=>48],
 ['name'=>'Guarionex','style'=>'Boy','origin'=>'Caribbean (Taíno)','meaning'=>'Brave chieftain and protector','pronunciation'=>'gwah-ree-oh-NEKS','vibes'=>['Mythic','Bold'],'popularity'=>30],
 ['name'=>'Ilouise','style'=>'Girl','origin'=>'Caribbean (Haitian)','meaning'=>'Radiant warrior of peace','pronunciation'=>'ee-loo-EEZ','vibes'=>['Rare','Gentle'],'popularity'=>33],
 ['name'=>'Jean-Luc','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'God is gracious bringer of light','pronunciation'=>'zhahn-LOOK','vibes'=>['French','Bright'],'popularity'=>62],
 ['name'=>'Joaquín','style'=>'Boy','origin'=>'Caribbean (Cuban)','meaning'=>'Lifted and established','pronunciation'=>'hwah-KEEN','vibes'=>['Classic','Bold'],'popularity'=>80],
 ['name'=>'Kaiso','style'=>'Unisex','origin'=>'Caribbean (Trinidadian)','meaning'=>'Bravo celebration of song','pronunciation'=>'KYE-soh','vibes'=>['Musical','Bright'],'popularity'=>41],
 ['name'=>'Kevon','style'=>'Boy','origin'=>'Caribbean (Trinidadian)','meaning'=>'Beloved and handsome birth','pronunciation'=>'KEE-vahn','vibes'=>['Modern','Warm'],'popularity'=>57],
 ['name'=>'Koral','style'=>'Girl','origin'=>'Caribbean','meaning'=>'Precious jewel of the sea','pronunciation'=>'kor-AHL','vibes'=>['Nature','Short'],'popularity'=>61],
 ['name'=>'Leandre','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Lion of the free spirit','pronunciation'=>'lay-AHN-druh','vibes'=>['French','Bold'],'popularity'=>45],
 ['name'=>'Louvens','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Praiseworthy newborn light','pronunciation'=>'loo-VENZ','vibes'=>['Rare','Modern'],'popularity'=>37],
 ['name'=>'Lucila','style'=>'Girl','origin'=>'Caribbean (Dominican)','meaning'=>'Clear radiant illumination','pronunciation'=>'loo-SEE-lah','vibes'=>['Bright','Soft'],'popularity'=>59],
 ['name'=>'Mackenzy','style'=>'Unisex','origin'=>'Caribbean (Haitian)','meaning'=>'Child of wise council','pronunciation'=>'mah-KEN-zee','vibes'=>['Modern','Warm'],'popularity'=>60],
 ['name'=>'Marley','style'=>'Unisex','origin'=>'Caribbean (Jamaican)','meaning'=>'Pleasant seaside meadow','pronunciation'=>'MAR-lee','vibes'=>['Musical','Warm'],'popularity'=>85],
 ['name'=>'Maxence','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Greatest nobility','pronunciation'=>'mahk-SAHNS','vibes'=>['French','Rare'],'popularity'=>42],
 ['name'=>'Mayaguez','style'=>'Unisex','origin'=>'Caribbean (Puerto Rican)','meaning'=>'Clear waters flowing free','pronunciation'=>'mah-yah-GWEZ','vibes'=>['Nature','Rare'],'popularity'=>29],
 ['name'=>'Mirlande','style'=>'Girl','origin'=>'Caribbean (Haitian)','meaning'=>'Admirable song of peace','pronunciation'=>'meer-LAHND','vibes'=>['French','Gentle'],'popularity'=>40],
 ['name'=>'Nesta','style'=>'Unisex','origin'=>'Caribbean (Jamaican)','meaning'=>'Pure and honest traveler','pronunciation'=>'NES-tuh','vibes'=>['Musical','Short'],'popularity'=>54],
 ['name'=>'Nixon','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Victory of perseverance','pronunciation'=>'NIK-sun','vibes'=>['Modern','Bold'],'popularity'=>50],
 ['name'=>'Oceana','style'=>'Girl','origin'=>'Caribbean','meaning'=>'Daughter of the deep blue ocean','pronunciation'=>'oh-shee-AH-nah','vibes'=>['Nature','Celestial'],'popularity'=>67],
 ['name'=>'Rohan','style'=>'Boy','origin'=>'Caribbean (Trinidadian)','meaning'=>'Ascending on a noble path','pronunciation'=>'ROH-hahn','vibes'=>['Global','Warm'],'popularity'=>65],
 ['name'=>'Roseline','style'=>'Girl','origin'=>'Caribbean (Haitian)','meaning'=>'Tender gentle blooming rose','pronunciation'=>'rohz-LEEN','vibes'=>['Vintage','Graceful'],'popularity'=>53],
 ['name'=>'Sannite','style'=>'Girl','origin'=>'Caribbean (Haitian)','meaning'=>'Honoring Sanité Bélair hero of freedom','pronunciation'=>'sah-NEET','vibes'=>['Brave','Mythic'],'popularity'=>34],
 ['name'=>'Shomari','style'=>'Boy','origin'=>'Caribbean (Jamaican)','meaning'=>'Powerful guardian','pronunciation'=>'shoh-MAR-ee','vibes'=>['Global','Bold'],'popularity'=>47],
 ['name'=>'Soraia','style'=>'Girl','origin'=>'Caribbean','meaning'=>'Jewel of the starry sky','pronunciation'=>'soh-RYE-ah','vibes'=>['Celestial','Romantic'],'popularity'=>56],
 ['name'=>'Taina','style'=>'Girl','origin'=>'Caribbean (Taíno)','meaning'=>'Good noble and gentle people','pronunciation'=>'tah-EE-nah','vibes'=>['Nature','Gentle'],'popularity'=>63],
 ['name'=>'Thalía','style'=>'Girl','origin'=>'Caribbean (Cuban)','meaning'=>'To flourish and blossom','pronunciation'=>'tah-LEE-ah','vibes'=>['Graceful','Musical'],'popularity'=>75],
 ['name'=>'Toussaint','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'All Saints hero of liberty','pronunciation'=>'too-SAHN','vibes'=>['Brave','Literary'],'popularity'=>46],
 ['name'=>'Trevor','style'=>'Boy','origin'=>'Caribbean (Barbadian)','meaning'=>'From the great homestead','pronunciation'=>'TREH-ver','vibes'=>['Classic','Warm'],'popularity'=>70],
 ['name'=>'Valentin','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Strong healthy and loving','pronunciation'=>'vah-lahn-TAN','vibes'=>['French','Classic'],'popularity'=>55],
 ['name'=>'Windward','style'=>'Unisex','origin'=>'Caribbean','meaning'=>'Toward the fresh ocean breeze','pronunciation'=>'WIND-werd','vibes'=>['Nature','Rare'],'popularity'=>24],
 ['name'=>'Woodley','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Meadow in the forest','pronunciation'=>'WOOD-lee','vibes'=>['Nature','Modern'],'popularity'=>43],
 ['name'=>'Wyclef','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Dweller at the wide cliff','pronunciation'=>'WYE-klef','vibes'=>['Musical','Modern'],'popularity'=>49],
 ['name'=>'Xaymaca','style'=>'Unisex','origin'=>'Caribbean (Taíno)','meaning'=>'Land of wood and water','pronunciation'=>'zay-MAH-kah','vibes'=>['Nature','Mythic'],'popularity'=>31],
 ['name'=>'Yanique','style'=>'Girl','origin'=>'Caribbean (Jamaican)','meaning'=>'God is especially gracious','pronunciation'=>'yah-NEEK','vibes'=>['Modern','Graceful'],'popularity'=>51],
 ['name'=>'Yolette','style'=>'Girl','origin'=>'Caribbean (Haitian)','meaning'=>'Violet flower of modest grace','pronunciation'=>'yoh-LET','vibes'=>['French','Soft'],'popularity'=>38],
 ['name'=>'Yovens','style'=>'Boy','origin'=>'Caribbean (Haitian)','meaning'=>'Youthful vibrant morning','pronunciation'=>'yoh-VENZ','vibes'=>['Modern','Rare'],'popularity'=>36],
 ['name'=>'Zaïre','style'=>'Unisex','origin'=>'Caribbean (Haitian)','meaning'=>'River that swallows all rivers','pronunciation'=>'zah-EER','vibes'=>['Global','Nature'],'popularity'=>44],
 ['name'=>'Zulma','style'=>'Girl','origin'=>'Caribbean (Cuban)','meaning'=>'Peaceful calm waters','pronunciation'=>'ZOOL-mah','vibes'=>['Soft','Peaceful'],'popularity'=>42],
];
$origins = array_values(array_unique(array_column($names, 'origin'))); sort($origins);
?><!doctype html>
<html lang="en">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
 <meta name="theme-color" content="#12091d">
 <meta name="description" content="Discover meaningful baby names, build a private shortlist, and match with your partner.">
 <meta property="og:title" content="Beyond Baby Names">
 <meta property="og:description" content="Find the name. Build the future—together.">
 <meta property="og:image" content="/beyond-baby-names/assets/app-icon.png">
 <link rel="manifest" href="/beyond-baby-names/manifest.webmanifest">
 <link rel="icon" href="/beyond-baby-names/assets/app-icon.png">
 <link rel="apple-touch-icon" href="/beyond-baby-names/assets/app-icon.png">
 <title>Beyond Baby Names | Find the name together</title>
 <style>
 :root{color-scheme:dark;--ink:#100719;--panel:#1b1028;--panel2:#251438;--text:#fffaff;--muted:#bbaec7;--line:#ffffff18;--blue:#1b8cff;--purple:#7740ef;--pink:#f23dc5;--gradient:linear-gradient(135deg,var(--blue),var(--purple) 52%,var(--pink));--shadow:0 28px 70px #08010c99}*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:radial-gradient(circle at 85% 2%,#b22d9e2e,transparent 30rem),radial-gradient(circle at 10% 28%,#225bcb22,transparent 34rem),var(--ink);color:var(--text);font:500 16px/1.5 Inter,ui-rounded,"SF Pro Rounded",system-ui,sans-serif}button,input,select{font:inherit}button{color:inherit}button:focus-visible,input:focus-visible,select:focus-visible{outline:3px solid #67adff;outline-offset:2px}.app{width:min(1180px,calc(100% - 28px));margin:auto;padding:28px 0 110px}.topbar{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:8px 0 26px}.brand{display:flex;align-items:center;gap:12px;color:#fff;text-decoration:none}.brand img{width:50px;height:50px;border-radius:15px;box-shadow:0 12px 28px #693eff55}.brand strong{display:block;font-size:1.05rem}.brand small{display:block;color:var(--muted);font-size:.72rem;letter-spacing:.11em}.top-actions{display:flex;align-items:center;gap:9px}
 .lang-switcher{display:inline-flex;padding:3px;border:1px solid var(--line);border-radius:999px;background:#ffffff08;gap:3px}
 .lang-btn{border:0;background:transparent;padding:6px 12px;border-radius:999px;font-size:.78rem;font-weight:900;color:var(--muted);cursor:pointer;transition:.15s}
 .lang-btn.active{background:var(--gradient);color:#fff;box-shadow:0 4px 14px #693eff44}
 .collection-pills{display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap}
 .collection-pill{border:1px solid var(--line);border-radius:999px;padding:8px 14px;background:#ffffff08;color:var(--text);font-size:.82rem;font-weight:800;cursor:pointer;transition:.15s}
 .collection-pill.active{background:var(--gradient);border-color:transparent;color:#fff}.pill,.icon-button,.action{border:1px solid var(--line);background:#ffffff0a;border-radius:999px;cursor:pointer}.pill{padding:10px 15px;font-weight:800}.pill.primary,.action.primary{border:0;background:var(--gradient);box-shadow:0 12px 30px #693eff45}.hero{position:relative;display:grid;grid-template-columns:minmax(0,1.2fr) minmax(280px,.8fr);gap:40px;align-items:center;min-height:570px;padding:clamp(30px,6vw,74px);border:1px solid var(--line);border-radius:38px;background:linear-gradient(145deg,#211036e8,#140b22e8);overflow:hidden;box-shadow:var(--shadow)}.hero:before{content:"";position:absolute;width:500px;height:500px;border-radius:50%;right:-150px;top:-190px;background:var(--gradient);filter:blur(20px);opacity:.42}.eyebrow{display:inline-flex;align-items:center;gap:8px;color:#f5b3e6;font-size:.74rem;font-weight:900;letter-spacing:.15em}.hero h1{position:relative;max-width:760px;margin:15px 0 18px;font-size:clamp(3.4rem,8vw,7rem);line-height:.85;letter-spacing:-.075em}.hero h1 span{background:var(--gradient);-webkit-background-clip:text;background-clip:text;color:transparent}.hero p{max-width:620px;margin:0;color:#ded3e6;font-size:clamp(1rem,2vw,1.2rem)}.hero-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:28px}.action{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:50px;padding:0 20px;text-decoration:none;font-weight:900}.phone{position:relative;justify-self:center;width:270px;aspect-ratio:.52;border:8px solid #efe7f4;border-radius:44px;padding:12px;background:#100719;transform:rotate(5deg);box-shadow:0 35px 80px #0009}.phone:after{content:"";position:absolute;left:50%;top:8px;translate:-50%;width:85px;height:18px;border-radius:99px;background:#160b21}.mini-card{height:100%;padding:28px 18px 18px;border-radius:30px;background:var(--gradient);display:flex;flex-direction:column;text-align:center}.mini-card .tiny{font-size:.65rem;font-weight:900;letter-spacing:.1em}.mini-card h2{margin:auto 0 0;font-size:2.7rem;letter-spacing:-.06em}.mini-card p{font-size:.84rem}.mini-actions{display:flex;justify-content:center;gap:10px;margin-top:auto}.mini-actions span{display:grid;place-items:center;width:48px;height:48px;border-radius:50%;background:#ffffff25;font-size:1.15rem}.section-tabs{position:sticky;z-index:20;top:12px;display:flex;gap:5px;width:max-content;max-width:100%;margin:24px auto;padding:6px;border:1px solid var(--line);border-radius:999px;background:#160c21e8;backdrop-filter:blur(20px);overflow:auto}.tab{border:0;background:transparent;border-radius:999px;padding:10px 16px;white-space:nowrap;cursor:pointer;color:var(--muted);font-weight:850}.tab.active{background:#fff;color:#1b0b26}.view{display:none}.view.active{display:block}.section-head{display:flex;justify-content:space-between;align-items:end;gap:20px;margin:42px 0 18px}.section-head h2{margin:0;font-size:clamp(2rem,5vw,3.6rem);letter-spacing:-.055em}.section-head p{margin:0;color:var(--muted)}.discover-layout{display:grid;grid-template-columns:300px 1fr;gap:18px}.filters,.panel{border:1px solid var(--line);border-radius:26px;background:#ffffff08}.filters{position:sticky;top:90px;height:max-content;padding:20px}.field{display:grid;gap:7px;margin-bottom:15px}.field label{font-size:.72rem;font-weight:900;letter-spacing:.09em;color:var(--muted)}.field input,.field select{width:100%;height:48px;border:1px solid var(--line);border-radius:13px;padding:0 13px;background:#0e0717;color:#fff}.segmented{display:grid;grid-template-columns:repeat(2,1fr);gap:7px}.filter-button,.vibe{border:1px solid var(--line);border-radius:12px;padding:9px;background:#ffffff08;cursor:pointer;font-weight:800}.filter-button.active,.vibe.active{background:var(--gradient);border-color:transparent}.vibe-wrap{display:flex;flex-wrap:wrap;gap:7px}.vibe{border-radius:999px;padding:7px 10px;font-size:.8rem}.for-you{margin-bottom:20px;padding:23px}.recommendations{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.recommendation,.name-card{position:relative;border:1px solid var(--line);border-radius:22px;background:linear-gradient(145deg,#2f1a43,#1b1028);cursor:pointer}.recommendation{min-height:200px;padding:18px;display:flex;flex-direction:column}.recommendation:first-child{background:linear-gradient(145deg,#7740ef,#f23dc5)}.tag{font-size:.67rem;font-weight:900;letter-spacing:.1em;color:#dcd0e6}.recommendation h3{margin:auto 0 0;font-size:2rem;letter-spacing:-.04em}.recommendation p,.name-card p{margin:2px 0;color:var(--muted)}.recommendation:first-child p{color:#fff}.heart{position:absolute;right:13px;top:13px;display:grid;place-items:center;width:40px;height:40px;padding:0;border:1px solid var(--line);border-radius:50%;background:#ffffff10;cursor:pointer;font-size:1.2rem}.heart.saved{background:#fff;color:var(--pink)}.results-head{display:flex;justify-content:space-between;align-items:center;margin:26px 0 12px}.results-head h3{font-size:1.5rem;margin:0}.results{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px}.name-card{min-height:150px;padding:19px}.name-card h3{font-size:1.65rem;margin:30px 0 1px}.name-card .vibes{display:flex;gap:6px;margin-top:10px}.name-card .vibes span{padding:4px 8px;border-radius:999px;background:#ffffff0b;font-size:.7rem}.empty{grid-column:1/-1;padding:70px 20px;text-align:center;color:var(--muted)}.swipe-shell{display:grid;grid-template-columns:minmax(320px,520px) minmax(260px,360px);justify-content:center;gap:24px;align-items:center}.swipe-card{position:relative;min-height:570px;padding:30px;border:1px solid #ffffff44;border-radius:36px;background:var(--gradient);box-shadow:0 38px 85px #541a7866;display:flex;flex-direction:column;text-align:center;overflow:hidden}.swipe-card:after{content:"✦";position:absolute;right:26px;top:60px;font-size:7rem;opacity:.12}.swipe-card .topline{display:flex;justify-content:space-between;text-align:left}.swipe-card .name-symbol{margin:auto auto 10px;font-size:3.5rem}.swipe-card h2{margin:0;font-size:clamp(4rem,9vw,6rem);line-height:1;letter-spacing:-.07em}.swipe-card .meaning{font-size:1.35rem;font-weight:850;color:#fff}.swipe-card .pronounce{color:#ffffffbb}.swipe-vibes{display:flex;justify-content:center;gap:7px}.swipe-vibes span{padding:7px 11px;border-radius:999px;background:#ffffff1f;font-size:.78rem;font-weight:850}.swipe-controls{display:grid;gap:11px}.swipe-control{display:flex;align-items:center;gap:13px;border:1px solid var(--line);border-radius:18px;padding:12px;background:#ffffff08;cursor:pointer;text-align:left}.swipe-control b{display:grid;place-items:center;width:50px;height:50px;border-radius:50%;background:#ffffff12;font-size:1.3rem}.swipe-control.love b{background:var(--pink)}.swipe-control.maybe b{background:var(--blue)}.swipe-control span small{display:block;color:var(--muted)}.decision-count{padding:16px;text-align:center;color:var(--muted)}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.stat{padding:22px 12px;border:1px solid var(--line);border-radius:22px;background:#ffffff07;text-align:center}.stat strong{display:block;font-size:2rem}.stat span{font-size:.75rem;color:var(--muted)}.favorite-grid,.match-grid,.twin-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.short-card{padding:20px;border:1px solid var(--line);border-radius:22px;background:#ffffff07}.short-card h3{margin:8px 0 0;font-size:1.7rem}.short-card p{margin:0;color:var(--muted)}.twin-grid{margin-top:12px}.twin-card{padding:20px;border-radius:22px;background:linear-gradient(145deg,#23123a,#ffffff09);border:1px solid var(--line)}.twin-card strong{font-size:1.35rem}.twin-card p{color:var(--muted)}.couple-hero{display:grid;grid-template-columns:1fr 1fr;gap:18px}.couple-copy,.couple-code{padding:30px}.couple-copy h2{font-size:clamp(2.5rem,5vw,4.8rem);line-height:.92;letter-spacing:-.06em;margin:8px 0 15px}.couple-copy p{color:var(--muted)}.couple-code label{display:block;color:var(--muted);font-size:.75rem;font-weight:900;letter-spacing:.1em}.partner-input{width:100%;border:0;border-bottom:1px solid var(--line);padding:12px 0;background:none;color:#fff;font-size:1.5rem;font-weight:800}.code-button{width:100%;display:flex;justify-content:space-between;margin-top:18px;padding:18px;border:1px solid var(--line);border-radius:16px;background:#ffffff08;cursor:pointer;font-family:ui-monospace,monospace;font-weight:900}.match-banner{display:none;margin:20px 0;padding:22px;border-radius:22px;background:var(--gradient);text-align:center}.match-banner.show{display:block;animation:pop .45s ease}.match-banner h3{font-size:2rem;margin:0}.bottom-nav{display:none}.modal{width:min(560px,calc(100% - 28px));border:1px solid var(--line);border-radius:30px;padding:0;background:#170b25;color:#fff;box-shadow:var(--shadow)}.modal::backdrop{background:#050108c7;backdrop-filter:blur(10px)}.modal-inner{padding:24px}.modal-hero{padding:36px 20px;border-radius:23px;background:var(--gradient);text-align:center}.modal-hero h2{font-size:3.8rem;line-height:1;margin:0;letter-spacing:-.06em}.modal-hero p{color:#fff}.modal-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:14px 0}.modal-meta{padding:14px;border-radius:16px;background:#ffffff09}.modal-meta small{display:block;color:var(--muted)}.close{float:right;border:0;background:none;font-size:1.5rem;cursor:pointer}.toast{position:fixed;z-index:50;left:50%;bottom:28px;translate:-50% 100px;padding:12px 18px;border-radius:999px;background:#fff;color:#210d2d;font-weight:900;opacity:0;transition:.25s}.toast.show{translate:-50% 0;opacity:1}@keyframes pop{from{transform:scale(.94);opacity:0}to{transform:scale(1);opacity:1}}@media(max-width:900px){.hero{grid-template-columns:1fr;min-height:auto}.phone{display:none}.discover-layout{grid-template-columns:1fr}.filters{position:static}.recommendations,.favorite-grid,.match-grid,.twin-grid{grid-template-columns:repeat(2,1fr)}.swipe-shell,.couple-hero{grid-template-columns:1fr}.swipe-controls{grid-template-columns:repeat(3,1fr)}.swipe-control{display:grid;justify-items:center;text-align:center}.swipe-control span small{display:none}}@media(max-width:620px){.app{width:min(100% - 18px,1180px);padding-top:12px}.topbar{padding-bottom:14px}.brand small,.top-actions .pill:not(.primary){display:none}.hero{min-height:510px;padding:28px 22px;border-radius:28px}.hero h1{font-size:3.8rem}.section-tabs{display:none}.view{display:none;padding-bottom:72px}.section-head{margin-top:28px}.discover-layout{display:block}.filters{margin-bottom:14px}.recommendations,.results,.favorite-grid,.match-grid,.twin-grid{grid-template-columns:1fr}.recommendations{display:flex;overflow:auto}.recommendation{min-width:220px}.swipe-card{min-height:480px;padding:22px}.swipe-controls{grid-template-columns:repeat(3,1fr);gap:7px}.swipe-control{padding:8px}.swipe-control b{width:45px;height:45px}.stats{gap:7px}.stat{padding:16px 6px}.couple-copy,.couple-code{padding:22px}.bottom-nav{position:fixed;z-index:30;display:grid;grid-template-columns:repeat(4,1fr);left:8px;right:8px;bottom:max(8px,env(safe-area-inset-bottom));padding:7px;border:1px solid var(--line);border-radius:22px;background:#160c21ee;backdrop-filter:blur(20px)}.bottom-nav button{border:0;background:none;padding:7px 2px;color:var(--muted);font-size:.67rem;font-weight:800}.bottom-nav button b{display:block;font-size:1.15rem}.bottom-nav button.active{color:#fff}.toast{bottom:95px}}
 </style>
 <style>
 .family-lab{display:grid;grid-template-columns:minmax(0,1fr) minmax(280px,1fr);gap:24px;align-items:end;margin-top:18px;padding:24px;background:linear-gradient(135deg,#7740ef33,#ffffff08)}
 .family-lab h3{margin:6px 0 2px;font-size:1.8rem}.family-lab p{margin:0;color:var(--muted)}
 .family-lab label{display:block;margin-bottom:5px;color:var(--muted);font-size:.7rem;font-weight:900;letter-spacing:.1em}
 .family-lab-inputs{display:grid;grid-template-columns:1fr 1fr;gap:12px}
 .family-card{padding-left:82px}.initials{position:absolute;left:18px;top:50%;translate:0 -50%;display:grid;place-items:center;width:48px;height:48px;border-radius:15px;background:var(--gradient);font-weight:900}.family-card .tag{display:block}
 .sync-status{margin:18px 0 0;padding:11px 14px;border:1px solid var(--line);border-radius:14px;background:#ffffff08;color:var(--muted);font-size:.78rem;font-weight:800}.sync-status.live{color:#bdf8d5;border-color:#54db9455;background:#1f8e5222}.join-space{display:grid;gap:10px;margin-top:24px;padding-top:22px;border-top:1px solid var(--line)}.join-space .pill{justify-self:start}.couple-code button:disabled{cursor:wait;opacity:.6}
 @media(max-width:620px){.family-lab{grid-template-columns:1fr}.family-lab-inputs{grid-template-columns:1fr}.family-card{padding-left:82px}}
 </style>
</head>
<body>
<?=beyond_shell_markup('Beyond Baby Names',$wallet)?>
<main class="app">
 <header class="topbar">
  <a class="brand" href="#discover" data-nav="discover"><img src="/beyond-baby-names/assets/app-icon.png" alt="Beyond Baby Names"><span><strong>Beyond Baby Names</strong><small data-i18n="brandTag">FIND THE NAME · BUILD THE FUTURE</small></span></a>
  <div class="top-actions">
   <div class="lang-switcher" role="group" aria-label="Langue / Language">
     <button class="lang-btn active" type="button" data-lang="en">EN</button>
     <button class="lang-btn" type="button" data-lang="fr">FR 🇫🇷</button>
   </div>
   <button class="pill" type="button" id="preferencesButton" data-i18n="tunePicks">Tune my picks</button>
   <button class="pill primary" type="button" data-nav="swipe" data-i18n="startSwiping">Start swiping</button>
  </div>
 </header>
 <section class="hero" aria-labelledby="hero-title">
  <div><span class="eyebrow" data-i18n="heroEyebrow">✦ SMART NAME DISCOVERY</span><h1 id="hero-title" data-i18n="heroTitle">Find the name.<br><span>Build the future.</span></h1><p data-i18n="heroDesc">Discover meaningful names across cultures, learn the story behind every choice, and find the one you both love.</p><div class="hero-actions"><button class="action primary" type="button" data-nav="swipe" data-i18n="heroSwipeBtn">Swipe names <span>→</span></button><button class="action" type="button" data-nav="discover" data-i18n="heroExploreBtn">Explore the library</button></div></div>
  <div class="phone" aria-hidden="true"><div class="mini-card"><span class="tiny" data-i18n="todayDiscovery">TODAY'S DISCOVERY</span><h2>Luna</h2><p>Moon · Latin</p><div class="mini-actions"><span>×</span><span>♡</span><span>♥</span></div></div></div>
 </section>
 <nav class="section-tabs" aria-label="App sections"><button class="tab active" data-nav="discover" data-i18n="navDiscover">✦ Discover</button><button class="tab" data-nav="swipe" data-i18n="navSwipe">▣ Swipe</button><button class="tab" data-nav="favorites" data-i18n="navFavorites">♥ Favorites</button><button class="tab" data-nav="couple" data-i18n="navCouple">♟ Together</button></nav>

 <section class="view active" id="view-discover" data-view="discover">
  <header class="section-head"><div><span class="eyebrow" data-i18n="discoverEyebrow">PERSONALIZED FOR YOU</span><h2 data-i18n="discoverTitle">Discover a name with a story.</h2></div><p id="discoverSummary"></p></header>
  <div class="collection-pills" role="group" aria-label="Collections de prénoms">
    <button type="button" class="collection-pill active" data-collection="" data-i18n="allOrigins">All Origins</button>
    <button type="button" class="collection-pill" data-collection="french">🇫🇷 <span data-i18n="frenchNames">French Names</span></button>
    <button type="button" class="collection-pill" data-collection="caribbean">🌴 <span data-i18n="caribbeanNames">Caribbean</span></button>
    <button type="button" class="collection-pill" data-collection="classic">✨ <span data-i18n="classicNames">Classic & Timeless</span></button>
  </div>
  <div class="discover-layout">
   <aside class="filters" aria-label="Name filters">
    <div class="field"><label for="search" data-i18n="searchLabel">SEARCH</label><input id="search" type="search" placeholder="Name, meaning, origin…"></div>
    <div class="field"><label data-i18n="styleLabel">STYLE</label><div class="segmented" id="styleFilters"><button class="filter-button active" data-style="" data-i18n="styleAll">All</button><button class="filter-button" data-style="Girl" data-i18n="styleGirl">Girl</button><button class="filter-button" data-style="Boy" data-i18n="styleBoy">Boy</button><button class="filter-button" data-style="Unisex" data-i18n="styleUnisex">Unisex</button></div></div>
    <div class="field"><label for="origin" data-i18n="originLabel">ORIGIN</label><select id="origin"><option value="" data-i18n="originAll">Every origin</option><?php foreach($origins as $origin):?><option><?=htmlspecialchars($origin,ENT_QUOTES,'UTF-8')?></option><?php endforeach;?></select></div>
    <div class="field"><label data-i18n="vibeLabel">YOUR VIBE</label><div class="vibe-wrap" id="vibeFilters"></div></div>
    <button class="action primary" type="button" id="surprise" style="width:100%" data-i18n="surpriseBtn">Surprise me ✦</button>
   </aside>
   <div>
    <section class="panel for-you"><div class="results-head"><div><span class="eyebrow" data-i18n="smartPicksEyebrow">SMART PICKS</span><h3 data-i18n="smartPicksTitle">Made for you</h3></div><button class="pill" type="button" id="refreshPicks" data-i18n="refreshBtn">Refresh</button></div><div class="recommendations" id="recommendations"></div></section>
    <div class="results-head"><h3 data-i18n="exploreTitle">Explore names</h3><span id="count"></span></div><div class="results" id="results"></div>
   </div>
  </div>
 </section>

 <section class="view" id="view-swipe" data-view="swipe">
  <header class="section-head"><div><span class="eyebrow" data-i18n="swipeEyebrow">SWIPE · MATCH · DISCOVER</span><h2 data-i18n="swipeTitle">Trust the feeling.</h2></div><p data-i18n="swipeDesc">Pass, save for later, or love it.</p></header>
  <div class="match-banner" id="matchBanner"><span data-i18n="matchBannerTag">♥ YOU BOTH LOVE</span><h3 id="matchName">Luna is a match!</h3></div>
  <div class="swipe-shell"><article class="swipe-card" id="swipeCard"></article><div><div class="swipe-controls"><button class="swipe-control" data-choice="pass"><b>×</b><span><strong data-i18n="passLabel">Pass</strong><small data-i18n="passDesc">Not this one</small></span></button><button class="swipe-control maybe" data-choice="maybe"><b>◆</b><span><strong data-i18n="maybeLabel">Maybe</strong><small data-i18n="maybeDesc">Save for later</small></span></button><button class="swipe-control love" data-choice="love"><b>♥</b><span><strong data-i18n="loveLabel">Love</strong><small data-i18n="loveDesc">Add to favorites</small></span></button></div><div class="decision-count" id="decisionCount"></div><button class="pill" id="resetDeck" type="button" style="width:100%" data-i18n="resetDeck">Reset reviewed names</button></div></div>
 </section>

 <section class="view" id="view-favorites" data-view="favorites">
  <header class="section-head"><div><span class="eyebrow" data-i18n="favEyebrow">YOUR PRIVATE SHORTLIST</span><h2 data-i18n="favTitle">The names that stayed with you.</h2></div><p data-i18n="favDesc">Saved only on this device.</p></header>
  <div class="stats" id="favoriteStats"></div>
  <section class="panel family-lab"><div><span class="eyebrow" data-i18n="familyEyebrow">FIRST + MIDDLE + SURNAME</span><h3 data-i18n="familyTitle">Hear the whole name.</h3><p data-i18n="familyDesc">Try pairing a middle and family name to preview rhythm, initials, and flow. It stays private on this device.</p></div><div class="family-lab-inputs"><div><label for="middleName" data-i18n="middleNameLabel">MIDDLE NAME</label><input class="partner-input" id="middleName" placeholder="Enter middle name" autocomplete="additional-name"></div><div><label for="familyName" data-i18n="familyNameLabel">FAMILY NAME</label><input class="partner-input" id="familyName" placeholder="Enter surname" autocomplete="family-name"></div></div></section>
  <div class="favorite-grid" id="favoritesGrid" style="margin-top:18px"></div>
  <header class="section-head"><div><span class="eyebrow" data-i18n="twinEyebrow">DOUBLE THE JOY</span><h2 data-i18n="twinTitle">Twin pair ideas.</h2></div><p data-i18n="twinDesc">Balanced combinations from your list.</p></header><div class="twin-grid" id="twinGrid"></div>
 </section>

 <section class="view" id="view-couple" data-view="couple">
  <header class="section-head"><div><span class="eyebrow" data-i18n="coupleEyebrow">COUPLE MODE</span><h2 data-i18n="coupleTitle">Better decisions, together.</h2></div><p data-i18n="coupleDesc">Only shared loves become matches.</p></header>
  <div class="couple-hero"><section class="panel couple-copy"><span class="eyebrow" data-i18n="coupleCopyEyebrow">PRIVATE BY DESIGN</span><h2 data-i18n="coupleCopyTitle">Name it<br>together.</h2><p data-i18n="coupleCopyDesc">Your private list stays hidden. Only names you both independently love are revealed as matches.</p><div class="stats" id="coupleStats"></div><p class="sync-status" id="coupleStatus" role="status">Local preview · create a private space to sync</p></section><section class="panel couple-code"><label for="partnerName" data-i18n="partnerNameLabel">YOUR NAME</label><input class="partner-input" id="partnerName" value="My partner" autocomplete="name"><button class="action primary" type="button" id="createCouple" style="width:100%;margin-top:18px" data-i18n="createSpaceBtn">Create private couple space</button><label style="margin-top:24px" data-i18n="coupleCodeLabel">YOUR COUPLE CODE</label><button class="code-button" type="button" id="copyCode"><span id="coupleCode">BBN-LOVE1</span><span data-i18n="copyCodeBtn">Copy ⧉</span></button><div class="join-space"><label for="joinCode" data-i18n="joinLabel">JOIN YOUR PARTNER</label><input class="partner-input" id="joinCode" placeholder="BBN-XXXX-XXXX-XXXX-XXXX" autocapitalize="characters" autocomplete="off"><button class="pill" type="button" id="joinCouple" data-i18n="joinBtn">Join space</button></div><p style="color:var(--muted);font-size:.78rem" data-i18n="couplePrivacy">Your session credential stays in this browser tab. Individual choices are never shown to your partner.</p></section></div>
  <header class="section-head"><div><span class="eyebrow" data-i18n="sharedFavEyebrow">SHARED FAVORITES</span><h2 data-i18n="sharedFavTitle">Your matches.</h2></div></header><div class="match-grid" id="matchesGrid"></div>
 </section>
</main>

<nav class="bottom-nav" aria-label="Mobile app navigation"><button class="active" data-nav="discover"><b>✦</b><span data-i18n="navDiscover">Discover</span></button><button data-nav="swipe"><b>▣</b><span data-i18n="navSwipe">Swipe</span></button><button data-nav="favorites"><b>♥</b><span data-i18n="navFavorites">Favorites</span></button><button data-nav="couple"><b>♟</b><span data-i18n="navCouple">Together</span></button></nav>
<dialog class="modal" id="nameModal"><div class="modal-inner"><button class="close" id="closeModal" aria-label="Close">×</button><div id="modalContent"></div></div></dialog>
<dialog class="modal" id="preferencesModal"><div class="modal-inner"><button class="close" id="closePreferences" aria-label="Close">×</button><span class="eyebrow" data-i18n="tuneModalEyebrow">TUNE YOUR PICKS</span><h2 style="font-size:2.5rem;margin:.5rem 0" data-i18n="tuneModalTitle">What feels like you?</h2><p style="color:var(--muted)" data-i18n="tuneModalDesc">Choose a few qualities. Recommendations update instantly.</p><div class="vibe-wrap" id="preferenceVibes"></div><button class="action primary" id="savePreferences" style="width:100%;margin-top:22px" data-i18n="tuneModalSave">Update my picks</button></div></dialog>
<div class="toast" id="toast" role="status"></div>
<script>
const names=<?=json_encode($names,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
const allVibes=[...new Set(names.flatMap(name=>name.vibes))].sort();
const storageKey='beyond-baby-names-v1';
const coupleSessionKey='beyond-baby-names-couple-session';
const langStorageKey='beyond-baby-names-lang';

const i18n = {
  en: {
    brandTag: 'FIND THE NAME · BUILD THE FUTURE',
    tunePicks: 'Tune my picks',
    startSwiping: 'Start swiping',
    heroEyebrow: '✦ SMART NAME DISCOVERY',
    heroTitle: 'Find the name.<br><span>Build the future.</span>',
    heroDesc: 'Discover meaningful names across cultures, learn the story behind every choice, and find the one you both love.',
    heroSwipeBtn: 'Swipe names <span>→</span>',
    heroExploreBtn: 'Explore the library',
    todayDiscovery: "TODAY'S DISCOVERY",
    navDiscover: '✦ Discover',
    navSwipe: '▣ Swipe',
    navFavorites: '♥ Favorites',
    navCouple: '♟ Together',
    discoverEyebrow: 'PERSONALIZED FOR YOU',
    discoverTitle: 'Discover a name with a story.',
    allOrigins: 'All Origins',
    frenchNames: 'French Names',
    caribbeanNames: 'Caribbean',
    classicNames: 'Classic & Timeless',
    searchLabel: 'SEARCH',
    searchPlaceholder: 'Name, meaning, origin…',
    styleLabel: 'STYLE',
    styleAll: 'All',
    styleGirl: 'Girl',
    styleBoy: 'Boy',
    styleUnisex: 'Unisex',
    originLabel: 'ORIGIN',
    originAll: 'Every origin',
    vibeLabel: 'YOUR VIBE',
    surpriseBtn: 'Surprise me ✦',
    smartPicksEyebrow: 'SMART PICKS',
    smartPicksTitle: 'Made for you',
    refreshBtn: 'Refresh',
    exploreTitle: 'Explore names',
    emptyDiscover: 'No names match those filters. Try a different feeling.',
    namesCount: n => `${n} name${n === 1 ? '' : 's'}`,
    namesToExplore: n => `${n} name${n === 1 ? '' : 's'} to explore`,
    swipeEyebrow: 'SWIPE · MATCH · DISCOVER',
    swipeTitle: 'Trust the feeling.',
    swipeDesc: 'Pass, save for later, or love it.',
    matchBannerTag: '♥ YOU BOTH LOVE',
    matchBannerMsg: name => `${name} is a match!`,
    emptySwipe: 'You reviewed every name.<br>Reset the deck to begin again.',
    passLabel: 'Pass',
    passDesc: 'Not this one',
    maybeLabel: 'Maybe',
    maybeDesc: 'Save for later',
    loveLabel: 'Love',
    loveDesc: 'Add to favorites',
    decisionCount: (r, m) => `${r} reviewed · ${m} matches`,
    resetDeck: 'Reset reviewed names',
    favEyebrow: 'YOUR PRIVATE SHORTLIST',
    favTitle: 'The names that stayed with you.',
    favDesc: 'Saved only on this device.',
    statSaved: 'SAVED',
    statMatches: 'MATCHES',
    statOrigins: 'ORIGINS',
    familyEyebrow: 'FIRST + MIDDLE + SURNAME',
    familyTitle: 'Hear the whole name.',
    familyDesc: 'Try pairing a middle and family name to preview rhythm, initials, and flow. It stays private on this device.',
    middleNameLabel: 'MIDDLE NAME',
    middleNamePlaceholder: 'Enter middle name',
    familyNameLabel: 'FAMILY NAME',
    familyNamePlaceholder: 'Enter surname',
    emptyFav: 'Your shortlist is waiting. Love a name while browsing or swiping.',
    twinEyebrow: 'DOUBLE THE JOY',
    twinTitle: 'Twin pair ideas.',
    twinDesc: 'Balanced combinations from your list.',
    twinTag: 'A BALANCED PAIR',
    emptyTwin: 'Save at least two names to unlock twin pair ideas.',
    coupleEyebrow: 'COUPLE MODE',
    coupleTitle: 'Better decisions, together.',
    coupleDesc: 'Only shared loves become matches.',
    coupleCopyEyebrow: 'PRIVATE BY DESIGN',
    coupleCopyTitle: 'Name it<br>together.',
    coupleCopyDesc: 'Your private list stays hidden. Only names you both independently love are revealed as matches.',
    statYou: 'YOU',
    statPartner: 'PARTNER',
    statusLocal: 'Local preview · create or join a private space to sync',
    statusLive: m => `Secure sync active · ${m} of 2 members joined`,
    partnerNameLabel: 'YOUR NAME',
    createSpaceBtn: 'Create private couple space',
    createSpaceDifferentBtn: 'Create a different couple space',
    coupleCodeLabel: 'YOUR COUPLE CODE',
    copyCodeBtn: 'Copy ⧉',
    joinLabel: 'JOIN YOUR PARTNER',
    joinBtn: 'Join space',
    couplePrivacy: 'Your session credential stays in this browser tab. Individual choices are never shown to your partner.',
    sharedFavEyebrow: 'SHARED FAVORITES',
    sharedFavTitle: 'Your matches.',
    emptyCouple: 'Keep swiping. Shared favorites will appear here—without revealing the rest of either shortlist.',
    modalOrigin: 'ORIGIN',
    modalStyle: 'STYLE',
    modalPreview: 'FULL-NAME PREVIEW',
    modalFeeling: 'The feeling',
    modalSaved: '♥ Saved to favorites',
    modalLove: '♡ Love this name',
    tuneModalEyebrow: 'TUNE YOUR PICKS',
    tuneModalTitle: 'What feels like you?',
    tuneModalDesc: 'Choose a few qualities. Recommendations update instantly.',
    tuneModalSave: 'Update my picks',
    toastSaved: n => `${n} saved`,
    toastRemoved: n => `${n} removed`,
    toastResetDeck: 'Swipe deck reset',
    toastCopied: 'Couple code copied',
    toastCreateFirst: 'Create or join a couple space first',
    toastEnterInvite: 'Enter your partner’s invite code',
    toastSpaceCreated: 'Private couple space created',
    toastSpaceJoined: 'Couple space joined',
    toastPicksUpdated: 'Your picks are updated'
  },
  fr: {
    brandTag: 'TROUVEZ LE PRÉNOM · BÂTISSEZ L\'AVENIR',
    tunePicks: 'Affiner mes choix',
    startSwiping: 'Commencer le swipe',
    heroEyebrow: '✦ DÉCOUVERTE INTELLIGENTE DE PRÉNOMS',
    heroTitle: 'Trouvez le prénom.<br><span>Bâtissez l\'avenir.</span>',
    heroDesc: 'Découvrez des prénoms inspirants à travers les cultures, plongez dans leur histoire et trouvez celui qui vous fera vibrer à deux.',
    heroSwipeBtn: 'Balayer les prénoms <span>→</span>',
    heroExploreBtn: 'Explorer la bibliothèque',
    todayDiscovery: 'DÉCOUVERTE DU JOUR',
    navDiscover: '✦ Découvrir',
    navSwipe: '▣ Swipe',
    navFavorites: '♥ Favoris',
    navCouple: '♟ En couple',
    discoverEyebrow: 'PERSONNALISÉ POUR VOUS',
    discoverTitle: 'Découvrez un prénom qui a une histoire.',
    allOrigins: 'Toutes les origines',
    frenchNames: 'Prénoms français',
    caribbeanNames: 'Caraïbes',
    classicNames: 'Classiques & Intemporels',
    searchLabel: 'RECHERCHE',
    searchPlaceholder: 'Prénom, signification, origine…',
    styleLabel: 'STYLE',
    styleAll: 'Tous',
    styleGirl: 'Fille',
    styleBoy: 'Garçon',
    styleUnisex: 'Mixte',
    originLabel: 'ORIGINE',
    originAll: 'Toutes les origines',
    vibeLabel: 'VOS VIBES',
    surpriseBtn: 'Surprenez-moi ✦',
    smartPicksEyebrow: 'SUGGESTIONS DU JOUR',
    smartPicksTitle: 'Pour vous',
    refreshBtn: 'Actualiser',
    exploreTitle: 'Explorer les prénoms',
    emptyDiscover: 'Aucun prénom ne correspond à ces critères. Essayez une autre vibration.',
    namesCount: n => `${n} prénom${n > 1 ? 's' : ''}`,
    namesToExplore: n => `${n} prénom${n > 1 ? 's' : ''} à explorer`,
    swipeEyebrow: 'BALAYEZ · ASSOCIEZ · DÉCOUVREZ',
    swipeTitle: 'Faites confiance au coup de cœur.',
    swipeDesc: 'Passez, gardez pour plus tard, ou coup de cœur.',
    matchBannerTag: '♥ VOUS AIMEZ TOUS LES DEUX',
    matchBannerMsg: name => `${name} est un match !`,
    emptySwipe: 'Vous avez exploré tous les prénoms.<br>Réinitialisez la sélection pour recommencer.',
    passLabel: 'Passer',
    passDesc: 'Pas celui-ci',
    maybeLabel: 'Peut-être',
    maybeDesc: 'Pour plus tard',
    loveLabel: 'Coup de cœur',
    loveDesc: 'Ajouter aux favoris',
    decisionCount: (r, m) => `${r} examinés · ${m} correspondances`,
    resetDeck: 'Réinitialiser les prénoms revus',
    favEyebrow: 'VOTRE SÉLECTION PRIVÉE',
    favTitle: 'Les prénoms qui vous touchent.',
    favDesc: 'Enregistré uniquement sur cet appareil.',
    statSaved: 'FAVORIS',
    statMatches: 'MATCHS',
    statOrigins: 'ORIGINES',
    familyEyebrow: 'PRÉNOM + 2E PRÉNOM + NOM',
    familyTitle: 'Écoutez le prénom complet.',
    familyDesc: 'Associez un deuxième prénom et un nom de famille pour tester le rythme, les initiales et la fluidité. Tout reste privé sur cet appareil.',
    middleNameLabel: 'DEUXIÈME PRÉNOM',
    middleNamePlaceholder: 'Ex : Marie, Paul...',
    familyNameLabel: 'NOM DE FAMILLE',
    familyNamePlaceholder: 'Ex : Martin, Dubois...',
    emptyFav: 'Votre sélection est vide. Aimez un prénom en parcourant ou en balayant.',
    twinEyebrow: 'DOUBLE BONHEUR',
    twinTitle: 'Idées de duos & jumeaux.',
    twinDesc: 'Combinaisons équilibrées issues de vos favoris.',
    twinTag: 'DUO ÉQUILIBRÉ',
    emptyTwin: 'Enregistrez au moins deux prénoms pour débloquer des idées de duos.',
    coupleEyebrow: 'MODE COUPLE',
    coupleTitle: 'De meilleures décisions, ensemble.',
    coupleDesc: 'Seuls les coups de cœur partagés deviennent des matchs.',
    coupleCopyEyebrow: 'CONFIDENTIALITÉ TOTALE',
    coupleCopyTitle: 'Choisissez<br>ensemble.',
    coupleCopyDesc: 'Votre liste privée reste masquée. Seuls les prénoms que vous aimez tous les deux indépendamment sont révélés.',
    statYou: 'VOUS',
    statPartner: 'PARTENAIRE',
    statusLocal: 'Aperçu local · créez ou rejoignez un espace pour synchroniser',
    statusLive: m => `Synchronisation sécurisée active · ${m} sur 2 membres connectés`,
    partnerNameLabel: 'VOTRE NOM',
    createSpaceBtn: 'Créer un espace privé à deux',
    createSpaceDifferentBtn: 'Créer un autre espace à deux',
    coupleCodeLabel: 'VOTRE CODE COUPLE',
    copyCodeBtn: 'Copier ⧉',
    joinLabel: 'REJOINDRE VOTRE PARTENAIRE',
    joinBtn: 'Rejoindre l\'espace',
    couplePrivacy: 'Vos identifiants de session restent dans cet onglet. Vos choix individuels ne sont jamais visibles par votre partenaire.',
    sharedFavEyebrow: 'COUPS DE CŒUR PARTAGÉS',
    sharedFavTitle: 'Vos matchs.',
    emptyCouple: 'Continuez à balayer. Les coups de cœur partagés apparaîtront ici sans dévoiler le reste de vos listes.',
    modalOrigin: 'ORIGINE',
    modalStyle: 'STYLE',
    modalPreview: 'APERÇU DU NOM COMPLET',
    modalFeeling: 'L\'esprit du prénom',
    modalSaved: '♥ Enregistré dans les favoris',
    modalLove: '♡ Coup de cœur pour ce prénom',
    tuneModalEyebrow: 'AFFINEZ VOS CHOIX',
    tuneModalTitle: 'Qu\'est-ce qui vous inspire ?',
    tuneModalDesc: 'Choisissez quelques tonalités. Les suggestions s\'adaptent immédiatement.',
    tuneModalSave: 'Enregistrer mes choix',
    toastSaved: n => `${n} enregistré`,
    toastRemoved: n => `${n} retiré`,
    toastResetDeck: 'File de balayage réinitialisée',
    toastCopied: 'Code couple copié',
    toastCreateFirst: 'Créez ou rejoignez un espace couple d\'abord',
    toastEnterInvite: 'Entrez le code d\'invitation de votre partenaire',
    toastSpaceCreated: 'Espace privé créé avec succès',
    toastSpaceJoined: 'Espace couple rejoint',
    toastPicksUpdated: 'Vos suggestions ont été mises à jour'
  }
};

let currentLang = (new URLSearchParams(location.search).get('lang') === 'fr' ? 'fr' : (localStorage.getItem(langStorageKey) || 'en'));
function t(key, ...args) {
  const dict = i18n[currentLang] || i18n.en;
  const entry = dict[key] || i18n.en[key] || key;
  return typeof entry === 'function' ? entry(...args) : entry;
}

const defaults={favorites:[],choices:{},vibes:['Rare','Gentle'],partnerLikes:['Luna','Ezra','Kai','Elsa','Amélie','Antoine','Raphaël'],partnerName:currentLang==='fr'?'Mon partenaire':'My partner',middleName:'',familyName:'',coupleCode:''};
let state={...defaults,...readState()},activeStyle='',activeVibes=[],swipeName=null,pickOffset=0,currentCollection='';
let coupleSession=readCoupleSession();
const $=selector=>document.querySelector(selector),$$=selector=>[...document.querySelectorAll(selector)];
function readState(){try{return JSON.parse(localStorage.getItem(storageKey)||'{}')}catch{return {}}}
function persist(){localStorage.setItem(storageKey,JSON.stringify(state))}
function readCoupleSession(){try{return JSON.parse(sessionStorage.getItem(coupleSessionKey)||'{}')}catch{return {}}}
function persistCoupleSession(){sessionStorage.setItem(coupleSessionKey,JSON.stringify(coupleSession))}
async function couplesRequest(action,payload={},authenticated=false){const headers={'Content-Type':'application/json','Accept':'application/json'};if(authenticated&&coupleSession.memberToken)headers.Authorization=`Bearer ${coupleSession.memberToken}`;const response=await fetch('/beyond-baby-names/api/couples.php',{method:'POST',headers,credentials:'same-origin',body:JSON.stringify({action,...payload})});const data=await response.json().catch(()=>({error:'invalid_response'}));if(!response.ok)throw new Error(data.error||`request_failed_${response.status}`);return data}
function coupleError(error){const labels=currentLang==='fr'?{invalid_invite_code:'Vérifiez le code et réessayez.',invite_not_found:'Ce code est invalide ou expiré.',couple_space_full:'Cet espace couple compte déjà deux membres.',join_rate_limited:'Trop de tentatives. Veuillez patienter dix minutes.',invalid_or_expired_member_token:'Cette session a expiré. Créez ou rejoignez à nouveau l\'espace.'}:{invalid_invite_code:'Check the invite code and try again.',invite_not_found:'That invite is invalid or expired.',couple_space_full:'That couple space already has two members.',join_rate_limited:'Too many attempts. Please wait ten minutes.',invalid_or_expired_member_token:'This session expired. Create or join the space again.'};return labels[error.message]||(currentLang==='fr'?'Impossible de connecter le mode couple. Vos choix locaux sont conservés.':'Couple Mode could not connect. Your local choices are still safe.')}
async function syncExistingChoices(){const picks={...state.choices};state.favorites.forEach(name=>{picks[name]='love'});if(Object.keys(picks).length)await couplesRequest('savePicks',{picks},true)}
async function loadCoupleState(){if(!coupleSession.memberToken)return;const data=await couplesRequest('state',{},true);coupleSession={...coupleSession,memberCount:data.memberCount,matches:data.matches||[]};for(const pick of data.ownPicks||[]){state.choices[pick.name]=pick.decision;if(pick.decision==='love'&&!state.favorites.includes(pick.name))state.favorites.push(pick.name)}persist();persistCoupleSession();renderAll()}
async function createCoupleSpace(){const button=$('#createCouple');button.disabled=true;try{const data=await couplesRequest('create',{displayName:state.partnerName});coupleSession={memberToken:data.memberToken,coupleId:data.coupleId,memberCount:1,matches:[]};state.coupleCode=data.inviteCode;persist();persistCoupleSession();await syncExistingChoices();await loadCoupleState();toast(t('toastSpaceCreated'))}catch(error){toast(coupleError(error))}finally{button.disabled=false;renderCouple()}}
async function joinCoupleSpace(){const button=$('#joinCouple'),inviteCode=$('#joinCode').value.trim();if(!inviteCode){toast(t('toastEnterInvite'));return}button.disabled=true;try{const data=await couplesRequest('join',{inviteCode,displayName:state.partnerName});coupleSession={memberToken:data.memberToken,coupleId:data.coupleId,memberCount:2,matches:[]};state.coupleCode=inviteCode.toUpperCase();persist();persistCoupleSession();await syncExistingChoices();await loadCoupleState();toast(t('toastSpaceJoined'))}catch(error){toast(coupleError(error))}finally{button.disabled=false;renderCouple()}}
async function syncPick(name,decision){if(!coupleSession.memberToken)return;try{await couplesRequest('savePick',{name,decision},true);await loadCoupleState()}catch(error){toast(coupleError(error))}}
function escapeHTML(value){return String(value).replace(/[&<>'"]/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[char]))}
function isFavorite(name){return state.favorites.includes(name)}
function toast(message){const el=$('#toast');el.textContent=message;el.classList.add('show');clearTimeout(toast.timer);toast.timer=setTimeout(()=>el.classList.remove('show'),1800)}
function toggleFavorite(name,event){event?.stopPropagation();const saving=!isFavorite(name);state.favorites=saving?[...state.favorites,name]:state.favorites.filter(item=>item!==name);if(saving){state.choices[name]='love'}else if(state.choices[name]==='love'){delete state.choices[name]}persist();renderAll();syncPick(name,saving?'love':'pass');toast(saving?t('toastSaved',name):t('toastRemoved',name))}
function nav(view){$$('[data-view]').forEach(el=>el.classList.toggle('active',el.dataset.view===view));$$('[data-nav]').forEach(el=>el.classList.toggle('active',el.dataset.nav===view));history.replaceState(null,'',`#${view}`);if(view==='swipe')renderSwipe();if(view==='favorites')renderFavorites();if(view==='couple')renderCouple();scrollTo({top:innerWidth<620?520:640,behavior:'smooth'})}
$$('[data-nav]').forEach(button=>button.addEventListener('click',event=>{event.preventDefault();nav(button.dataset.nav)}));
function score(name){const vibeScore=name.vibes.filter(vibe=>state.vibes.includes(vibe)).length*30;const origins=names.filter(item=>state.favorites.includes(item.name)).map(item=>item.origin);return vibeScore+(origins.includes(name.origin)?18:0)+name.popularity/5}
function recommendations(){return [...names].sort((a,b)=>score(b)-score(a)).slice(pickOffset,pickOffset+3).concat([...names].sort((a,b)=>score(b)-score(a)).slice(0,Math.max(0,pickOffset+3-names.length))).slice(0,3)}
function localizedStyle(style){if(currentLang!=='fr')return style.toUpperCase();const map={Girl:'FILLE',Boy:'GARÇON',Unisex:'MIXTE'};return map[style]||style.toUpperCase()}
function isFrenchItem(item){return item.origin==='French'||item.origin==='Breton'||item.origin==='Provençal'||(Array.isArray(item.vibes)&&item.vibes.includes('French'))}
function isCaribbeanItem(item){return ['Haitian Creole','Caribbean','Trinidadian','Cuban','Dominican','Jamaican'].includes(item.origin)||(Array.isArray(item.vibes)&&item.vibes.includes('Caribbean'))}
function isClassicItem(item){return Array.isArray(item.vibes)&&(item.vibes.includes('Classic')||item.vibes.includes('Timeless')||item.vibes.includes('Vintage'))}
function filteredNames(){
  const query=$('#search').value.trim().toLowerCase(),origin=$('#origin').value;
  return names.filter(name=>{
    if(currentCollection==='french'&&!isFrenchItem(name))return false;
    if(currentCollection==='caribbean'&&!isCaribbeanItem(name))return false;
    if(currentCollection==='classic'&&!isClassicItem(name))return false;
    return (!query||[name.name,name.meaning,name.origin,...name.vibes].join(' ').toLowerCase().includes(query))&&(!activeStyle||name.style===activeStyle)&&(!origin||name.origin===origin)&&(!activeVibes.length||name.vibes.some(v=>activeVibes.includes(v)));
  });
}
function heartButton(name){return `<button class="heart ${isFavorite(name.name)?'saved':''}" type="button" data-heart="${escapeHTML(name.name)}" aria-label="${isFavorite(name.name)?(currentLang==='fr'?'Retirer':'Remove'):(currentLang==='fr'?'Enregistrer':'Save')} ${escapeHTML(name.name)}">${isFavorite(name.name)?'♥':'♡'}</button>`}
function bindCards(scope=document){scope.querySelectorAll('[data-name]').forEach(card=>card.addEventListener('click',()=>openName(card.dataset.name)));scope.querySelectorAll('[data-heart]').forEach(button=>button.addEventListener('click',event=>toggleFavorite(button.dataset.heart,event)))}
function renderDiscover(){
  const list=filteredNames();
  $('#count').textContent=t('namesCount',list.length);
  $('#discoverSummary').textContent=t('namesToExplore',list.length);
  $('#results').innerHTML=list.length?list.map(name=>`<article class="name-card" data-name="${escapeHTML(name.name)}">${heartButton(name)}<span class="tag">${escapeHTML(name.origin.toUpperCase())} · ${escapeHTML(localizedStyle(name.style))}</span><h3>${escapeHTML(name.name)}</h3><p>${escapeHTML(name.meaning)}</p><div class="vibes">${name.vibes.map(v=>`<span>${escapeHTML(v)}</span>`).join('')}</div></article>`).join(''):`<div class="empty">${t('emptyDiscover')}</div>`;
  $('#recommendations').innerHTML=recommendations().map(name=>`<article class="recommendation" data-name="${escapeHTML(name.name)}">${heartButton(name)}<span class="tag">${escapeHTML(name.origin.toUpperCase())}</span><h3>${escapeHTML(name.name)}</h3><p>${escapeHTML(name.meaning)}</p></article>`).join('');
  bindCards($('#view-discover'));
}
function renderVibes(){
  $('#vibeFilters').innerHTML=allVibes.map(v=>`<button type="button" class="vibe ${activeVibes.includes(v)?'active':''}" data-filter-vibe="${escapeHTML(v)}">${escapeHTML(v)}</button>`).join('');
  $('#preferenceVibes').innerHTML=allVibes.map(v=>`<button type="button" class="vibe ${state.vibes.includes(v)?'active':''}" data-pref-vibe="${escapeHTML(v)}">${escapeHTML(v)}</button>`).join('');
  $$('[data-filter-vibe]').forEach(button=>button.addEventListener('click',()=>{const v=button.dataset.filterVibe;activeVibes=activeVibes.includes(v)?activeVibes.filter(item=>item!==v):[...activeVibes,v];if(activeVibes.includes(v)&&!state.vibes.includes(v)){state.vibes=[...state.vibes,v];persist()}pickOffset=0;renderVibes();renderDiscover()}));
  $$('[data-pref-vibe]').forEach(button=>button.addEventListener('click',()=>{const v=button.dataset.prefVibe;state.vibes=state.vibes.includes(v)?state.vibes.filter(item=>item!==v):[...state.vibes,v];pickOffset=0;persist();renderVibes();renderDiscover()}));
}
function nextSwipe(){const available=names.filter(name=>!state.choices[name.name]);swipeName=available[0]||null}
function renderSwipe(){
  nextSwipe();
  const card=$('#swipeCard');
  if(!swipeName){card.innerHTML=`<div class="empty" style="margin:auto;color:#fff">${t('emptySwipe')}</div>`}else{card.innerHTML=`<div class="topline"><span class="tag">${escapeHTML(swipeName.origin.toUpperCase())}</span><span>${escapeHTML(localizedStyle(swipeName.style))}</span></div><div class="name-symbol">✦</div><h2>${escapeHTML(swipeName.name)}</h2><p class="meaning">${escapeHTML(swipeName.meaning)}</p><p class="pronounce">${escapeHTML(swipeName.pronunciation)}</p><div class="swipe-vibes">${swipeName.vibes.map(v=>`<span>${escapeHTML(v)}</span>`).join('')}</div>`}
  $('#decisionCount').textContent=t('decisionCount',Object.keys(state.choices).length,matches().length);
}
function choose(choice){if(!swipeName)return;const chosenName=swipeName.name;state.choices[chosenName]=choice;if(choice==='love'&&!isFavorite(chosenName))state.favorites.push(chosenName);const matched=!coupleSession.memberToken&&choice==='love'&&state.partnerLikes.includes(chosenName);persist();if(matched){$('#matchName').textContent=t('matchBannerMsg',chosenName);$('#matchBanner').classList.add('show');setTimeout(()=>$('#matchBanner').classList.remove('show'),3200)}renderAll();syncPick(chosenName,choice)}
$$('[data-choice]').forEach(button=>button.addEventListener('click',()=>choose(button.dataset.choice)));
function matches(){return coupleSession.memberToken?names.filter(name=>(coupleSession.matches||[]).includes(name.name)):names.filter(name=>state.favorites.includes(name.name)&&state.partnerLikes.includes(name.name))}
function twinPairs(favorites){const pairs=[];for(let i=0;i<favorites.length;i++)for(let j=i+1;j<favorites.length;j++){const a=favorites[i],b=favorites[j],shared=a.vibes.some(v=>b.vibes.includes(v)),balanced=Math.abs(a.name.length-b.name.length)<=2;if(shared||balanced)pairs.push([a,b])}return pairs.slice(0,6)}
function fullName(name){const middle=(state.middleName||'').trim(),family=(state.familyName||'').trim();return [name.name,middle,family].filter(Boolean).join(' ')}
function initials(name){return fullName(name).split(/\s+/).filter(Boolean).map(part=>part[0]||'').join('').toUpperCase()}
function nameFlow(name){
  const middle=(state.middleName||'').trim(),family=(state.familyName||'').trim();
  const isFr=currentLang==='fr';
  if(!middle&&!family)return isFr?'Ajoutez un deuxième prénom ou nom de famille pour entendre la cadence.':'Add a middle or family name to hear the complete rhythm.';
  const firstCount=name.name.replace(/[^\p{L}]/gu,'').length,middleCount=middle.replace(/[^\p{L}]/gu,'').length,familyCount=family.replace(/[^\p{L}]/gu,'').length;
  if(middle&&family){
    if(middleCount>=6&&familyCount>=6)return isFr?'Cadence noble avec un tempo riche en trois temps':'Stately cadence with a rich three-part rhythm';
    if(firstCount<=4&&middleCount<=5)return isFr?'Ouverture vive avec une terminaison solide':'Crisp opening with a grounded finish';
    return isFr?'Harmonie équilibrée à travers chaque syllabe':'Balanced three-part cadence across every syllable';
  }
  if(middle){
    const delta=Math.abs(firstCount-middleCount);
    if(delta<=2)return isFr?'Équilibre parfait entre les deux prénoms':'Harmonious two-name balance';
    return firstCount<middleCount?(isFr?'Attaque courte avec un milieu mélodieux':'Short lead with a lyrical middle'):(isFr?'Attaque affirmée avec une suite douce':'Strong lead with a gentle middle');
  }
  const delta=Math.abs(firstCount-familyCount);
  if(delta<=2)return isFr?'Rythme régulier et fluide':'Balanced, even rhythm';
  return firstCount<familyCount?(isFr?'Prénom percutant, retombée chantante':'Crisp first name, flowing finish'):(isFr?'Prénom expressif, finale sobre':'Expressive first name, concise finish');
}
function renderFavorites(){
  const favorites=names.filter(name=>state.favorites.includes(name.name)),pairs=twinPairs(favorites);
  $('#middleName').value=state.middleName||'';
  $('#familyName').value=state.familyName||'';
  $('#favoriteStats').innerHTML=`<div class="stat"><strong>${favorites.length}</strong><span>${t('statSaved')}</span></div><div class="stat"><strong>${matches().length}</strong><span>${t('statMatches')}</span></div><div class="stat"><strong>${new Set(favorites.map(n=>n.origin)).size}</strong><span>${t('statOrigins')}</span></div>`;
  $('#favoritesGrid').innerHTML=favorites.length?favorites.map(name=>`<article class="short-card family-card" data-name="${escapeHTML(name.name)}">${heartButton(name)}<span class="initials">${escapeHTML(initials(name))}</span><span class="tag">${escapeHTML(name.origin.toUpperCase())}</span><h3>${escapeHTML(fullName(name))}</h3><p>${escapeHTML(nameFlow(name))}</p></article>`).join(''):`<div class="empty">${t('emptyFav')}</div>`;
  $('#twinGrid').innerHTML=pairs.length?pairs.map(([a,b])=>`<article class="twin-card"><span class="tag">${t('twinTag')}</span><strong>${escapeHTML(a.name)} + ${escapeHTML(b.name)}</strong><p>${escapeHTML(a.meaning)} · ${escapeHTML(b.meaning)}</p></article>`).join(''):`<div class="empty">${t('emptyTwin')}</div>`;
  bindCards($('#view-favorites'));
}
function coupleCode(){return coupleSession.memberToken&&state.coupleCode?state.coupleCode:(currentLang==='fr'?'Créer un espace pour obtenir le code':'Create space to get code')}
function renderCouple(){
  const shared=matches(),live=Boolean(coupleSession.memberToken),members=live?(coupleSession.memberCount||1):state.partnerLikes.length;
  $('#partnerName').value=state.partnerName;
  $('#coupleCode').textContent=coupleCode();
  $('#createCouple').textContent=live?t('createSpaceDifferentBtn'):t('createSpaceBtn');
  $('#coupleStatus').textContent=live?t('statusLive',members):t('statusLocal');
  $('#coupleStatus').classList.toggle('live',live);
  $('#coupleStats').innerHTML=`<div class="stat"><strong>${state.favorites.length}</strong><span>${t('statYou')}</span></div><div class="stat"><strong>${live?Math.max(0,members-1):members}</strong><span>${t('statPartner')}</span></div><div class="stat"><strong>${shared.length}</strong><span>${t('statMatches')}</span></div>`;
  $('#matchesGrid').innerHTML=shared.length?shared.map(name=>`<article class="short-card" data-name="${escapeHTML(name.name)}"><span class="tag">${t('matchBannerTag')}</span><h3>${escapeHTML(name.name)}</h3><p>${escapeHTML(name.meaning)} · ${escapeHTML(name.origin)}</p></article>`).join(''):`<div class="empty">${t('emptyCouple')}</div>`;
  bindCards($('#view-couple'));
}
function openName(nameValue){
  const name=names.find(item=>item.name===nameValue);
  if(!name)return;
  const isFr=currentLang==='fr';
  const hasExtra=(state.middleName||'').trim()||(state.familyName||'').trim();
  const preview=hasExtra?`<div class="modal-meta" style="margin-top:14px"><small>${t('modalPreview')}</small><strong>${escapeHTML(fullName(name))}</strong><p>${escapeHTML(initials(name))} · ${escapeHTML(nameFlow(name))}</p></div>`:'';
  const desc=isFr
    ?`${escapeHTML(name.name)} dégage une énergie ${escapeHTML(name.vibes.join(' et ').toLowerCase())}. Ses origines ${escapeHTML(name.origin)} et sa signification — « ${escapeHTML(name.meaning)} » — en font une histoire remarquable.`
    :`${escapeHTML(name.name)} carries a ${escapeHTML(name.vibes.join(' and ').toLowerCase())} spirit. Its ${escapeHTML(name.origin)} roots and meaning—${escapeHTML(name.meaning.toLowerCase())}—give it a story worth sharing.`;
  $('#modalContent').innerHTML=`<div class="modal-hero"><h2>${escapeHTML(name.name)}</h2><p>${escapeHTML(name.pronunciation)}</p><strong>${escapeHTML(name.meaning)}</strong></div><div class="modal-grid"><div class="modal-meta"><small>${t('modalOrigin')}</small><strong>${escapeHTML(name.origin)}</strong></div><div class="modal-meta"><small>${t('modalStyle')}</small><strong>${escapeHTML(localizedStyle(name.style))}</strong></div></div>${preview}<h3>${t('modalFeeling')}</h3><div class="vibe-wrap">${name.vibes.map(v=>`<span class="vibe active">${escapeHTML(v)}</span>`).join('')}</div><p style="color:var(--muted)">${desc}</p><button class="action primary" id="modalFavorite" style="width:100%">${isFavorite(name.name)?t('modalSaved'):t('modalLove')}</button>`;
  $('#modalFavorite').onclick=event=>{toggleFavorite(name.name,event);openName(name.name)};
  $('#nameModal').showModal();
}
function applyLanguage(lang){
  currentLang=lang;
  localStorage.setItem(langStorageKey,lang);
  $$('.lang-btn').forEach(b=>b.classList.toggle('active',b.dataset.lang===lang));
  $$('[data-i18n]').forEach(el=>{
    const key=el.dataset.i18n;
    if(key&&i18n[lang]&&i18n[lang][key]!==undefined){
      if(typeof i18n[lang][key]==='string')el.innerHTML=i18n[lang][key];
    }
  });
  $('#search').placeholder=t('searchPlaceholder');
  $('#middleName').placeholder=t('middleNamePlaceholder');
  $('#familyName').placeholder=t('familyNamePlaceholder');
  const optAll=$('#origin').querySelector('option[value=""]');
  if(optAll)optAll.textContent=t('originAll');
  renderAll();
}
function renderAll(){renderDiscover();renderSwipe();renderFavorites();renderCouple()}
$$('.lang-btn').forEach(btn=>btn.addEventListener('click',()=>{applyLanguage(btn.dataset.lang)}));
$$('.collection-pill').forEach(pill=>pill.addEventListener('click',()=>{
  currentCollection=pill.dataset.collection;
  $$('.collection-pill').forEach(p=>p.classList.toggle('active',p===pill));
  renderDiscover();
}));
$('#search').addEventListener('input',renderDiscover);$('#origin').addEventListener('change',renderDiscover);$$('[data-style]').forEach(button=>button.addEventListener('click',()=>{activeStyle=button.dataset.style;$$('[data-style]').forEach(item=>item.classList.toggle('active',item===button));renderDiscover()}));
$('#surprise').addEventListener('click',()=>openName(names[Math.floor(Math.random()*names.length)].name));$('#refreshPicks').addEventListener('click',()=>{pickOffset=(pickOffset+3)%names.length;renderDiscover()});$('#resetDeck').addEventListener('click',()=>{state.choices={};persist();renderSwipe();toast(t('toastResetDeck'))});
$('#partnerName').addEventListener('change',event=>{state.partnerName=event.target.value.trim()||(currentLang==='fr'?'Mon partenaire':'My partner');persist();renderCouple()});$('#copyCode').addEventListener('click',async()=>{if(!coupleSession.memberToken||!state.coupleCode){toast(t('toastCreateFirst'));return}await navigator.clipboard.writeText(state.coupleCode);toast(t('toastCopied'))});$('#createCouple').addEventListener('click',createCoupleSpace);$('#joinCouple').addEventListener('click',joinCoupleSpace);
$('#middleName').addEventListener('input',event=>{state.middleName=event.target.value.trim();persist();renderFavorites()});
$('#familyName').addEventListener('input',event=>{state.familyName=event.target.value.trim();persist();renderFavorites()});
$('#closeModal').onclick=()=>$('#nameModal').close();$('#preferencesButton').onclick=()=>$('#preferencesModal').showModal();$('#closePreferences').onclick=()=>$('#preferencesModal').close();$('#savePreferences').onclick=()=>{$('#preferencesModal').close();renderDiscover();toast(t('toastPicksUpdated'))};
renderVibes();
applyLanguage(currentLang);
const initial=location.hash.slice(1);if(['discover','swipe','favorites','couple'].includes(initial))nav(initial);
if(coupleSession.memberToken)loadCoupleState().catch(error=>{toast(coupleError(error));coupleSession={};persistCoupleSession();renderCouple()});
if('serviceWorker' in navigator)navigator.serviceWorker.register('/beyond-baby-names/service-worker.js').catch(()=>{});
</script>
<script src="/assets/js/visitor-analytics.js" defer></script>
</body>
</html>
