(function () {
  'use strict';

  var dictionaries = {
    en: {
      language: 'Choose language', apps: 'Apps', health: 'Health', education: 'Education', wallet: 'Wallet', entertainment: 'Entertainment',
      heroHealth: 'Health.', heroEducation: 'Education.', heroWallet: 'Wallet.', heroEntertainment: 'Entertainment.',
      tagline: 'Live. Learn. Earn. Explore. Protect.', intro: 'Everything you need to grow, create and discover—connected in one ecosystem.', explore: 'Dialer',
      healthHeadline: 'Live your best life.', healthCopy: 'Mind, body and soul. Everything you need to feel better every day.',
      educationHeadline: 'Knowledge without limits.', educationCopy: 'Learn anything. Anywhere. Unlock your potential across every subject.',
      walletHeadline: 'Spend, earn and cash out.', walletCopy: 'Your bit$, purchases and verified creator earnings in one customer-friendly wallet.',
      entertainmentHeadline: 'Explore what moves you.', entertainmentCopy: 'Watch, listen, create and discover something new across the Beyond universe.',
      dailyFrench: 'French phrase of the day', dailyVerse: 'Bible verse of the day', practice: 'Practice now →', read: 'Read & listen →'
    },
    fr: {
      language: 'Choisir la langue', apps: 'Apps', health: 'Santé', education: 'Éducation', wallet: 'Portefeuille', entertainment: 'Divertissement',
      heroHealth: 'Santé.', heroEducation: 'Éducation.', heroWallet: 'Portefeuille.', heroEntertainment: 'Divertissement.',
      tagline: 'Vivre. Apprendre. Gagner. Explorer. Protéger.', intro: 'Tout ce qu’il vous faut pour grandir, créer et découvrir—réuni dans un seul écosystème.', explore: 'Composeur',
      healthHeadline: 'Vivez pleinement.', healthCopy: 'L’esprit, le corps et l’âme. Tout pour vous sentir mieux chaque jour.',
      educationHeadline: 'Le savoir sans limites.', educationCopy: 'Apprenez partout et développez votre potentiel dans chaque domaine.',
      walletHeadline: 'Dépensez, gagnez et retirez.', walletCopy: 'Vos bit$, achats et revenus de créateur vérifiés dans un portefeuille simple.',
      entertainmentHeadline: 'Explorez ce qui vous inspire.', entertainmentCopy: 'Regardez, écoutez, créez et découvrez tout l’univers Beyond.',
      dailyFrench: 'Expression française du jour', dailyVerse: 'Verset biblique du jour', practice: 'Pratiquer →', read: 'Lire et écouter →'
    },
    ht: {
      language: 'Chwazi lang', apps: 'Aplikasyon', health: 'Sante', education: 'Edikasyon', wallet: 'Bous', entertainment: 'Divètisman',
      heroHealth: 'Sante.', heroEducation: 'Edikasyon.', heroWallet: 'Bous.', heroEntertainment: 'Divètisman.',
      tagline: 'Viv. Aprann. Touche. Eksplore. Pwoteje.', intro: 'Tout sa ou bezwen pou grandi, kreye epi dekouvri—konekte nan yon sèl ekosistèm.', explore: 'Klavye telefòn',
      healthHeadline: 'Viv pi bon lavi ou.', healthCopy: 'Lespri, kò ak nanm. Tout sa ou bezwen pou santi ou pi byen chak jou.',
      educationHeadline: 'Konesans san limit.', educationCopy: 'Aprann nenpòt kote epi devlope kapasite ou nan tout sijè.',
      walletHeadline: 'Depanse, touche epi retire.', walletCopy: 'bit$, acha ak revni kreyatè verifye ou yo nan yon sèl bous fasil.',
      entertainmentHeadline: 'Eksplore sa ki enspire ou.', entertainmentCopy: 'Gade, koute, kreye epi dekouvri nouvo bagay nan linivè Beyond lan.',
      dailyFrench: 'Fraz franse jounen an', dailyVerse: 'Vèsè Bib jounen an', practice: 'Pratike →', read: 'Li epi koute →'
    },
    es: {
      language: 'Elegir idioma', apps: 'Aplicaciones', health: 'Salud', education: 'Educación', wallet: 'Billetera', entertainment: 'Entretenimiento',
      heroHealth: 'Salud.', heroEducation: 'Educación.', heroWallet: 'Billetera.', heroEntertainment: 'Entretenimiento.',
      tagline: 'Vive. Aprende. Gana. Explora. Protege.', intro: 'Todo lo que necesitas para crecer, crear y descubrir—conectado en un solo ecosistema.', explore: 'Marcador',
      healthHeadline: 'Vive tu mejor vida.', healthCopy: 'Mente, cuerpo y alma. Todo para sentirte mejor cada día.',
      educationHeadline: 'Conocimiento sin límites.', educationCopy: 'Aprende en cualquier lugar y desarrolla tu potencial en cada materia.',
      walletHeadline: 'Gasta, gana y retira.', walletCopy: 'Tus bit$, compras e ingresos verificados de creador en una sola billetera.',
      entertainmentHeadline: 'Explora lo que te inspira.', entertainmentCopy: 'Mira, escucha, crea y descubre algo nuevo en el universo Beyond.',
      dailyFrench: 'Frase francesa del día', dailyVerse: 'Versículo bíblico del día', practice: 'Practicar →', read: 'Leer y escuchar →'
    },
    de: {
      language: 'Sprache wählen', apps: 'Apps', health: 'Gesundheit', education: 'Bildung', wallet: 'Geldbörse', entertainment: 'Unterhaltung',
      heroHealth: 'Gesundheit.', heroEducation: 'Bildung.', heroWallet: 'Geldbörse.', heroEntertainment: 'Unterhaltung.',
      tagline: 'Leben. Lernen. Verdienen. Entdecken. Schützen.', intro: 'Alles, was Sie zum Wachsen, Gestalten und Entdecken brauchen – vereint in einem Ökosystem.', explore: 'Wählfeld',
      healthHeadline: 'Leben Sie Ihr bestes Leben.', healthCopy: 'Geist, Körper und Seele. Alles für Ihr tägliches Wohlbefinden.',
      educationHeadline: 'Wissen ohne Grenzen.', educationCopy: 'Lernen Sie überall und entfalten Sie Ihr Potenzial in jedem Fach.',
      walletHeadline: 'Ausgeben, verdienen und auszahlen.', walletCopy: 'Ihre bit$, Einkäufe und Einnahmen in einer praktischen Geldbörse.',
      entertainmentHeadline: 'Entdecken Sie, was Sie bewegt.', entertainmentCopy: 'Sehen, hören, gestalten und entdecken Sie das Beyond-Universum.',
      dailyFrench: 'Französischer Satz des Tages', dailyVerse: 'Bibelvers des Tages', practice: 'Jetzt üben →', read: 'Lesen & anhören →'
    },
    pt: {
      language: 'Escolher idioma', apps: 'Aplicativos', health: 'Saúde', education: 'Educação', wallet: 'Carteira', entertainment: 'Entretenimento',
      heroHealth: 'Saúde.', heroEducation: 'Educação.', heroWallet: 'Carteira.', heroEntertainment: 'Entretenimento.',
      tagline: 'Viver. Aprender. Ganhar. Explorar. Proteger.', intro: 'Tudo o que você precisa para crescer, criar e descobrir — conectado em um só ecossistema.', explore: 'Discador',
      healthHeadline: 'Viva sua melhor vida.', healthCopy: 'Mente, corpo e alma. Tudo o que você precisa para se sentir melhor todos os dias.',
      educationHeadline: 'Conhecimento sem limites.', educationCopy: 'Aprenda em qualquer lugar e desenvolva seu potencial em todas as áreas.',
      walletHeadline: 'Gaste, ganhe e resgate.', walletCopy: 'Seus bit$, compras e ganhos em uma carteira simples e prática.',
      entertainmentHeadline: 'Explore o que te move.', entertainmentCopy: 'Assista, ouça, crie e descubra novidades no universo Beyond.',
      dailyFrench: 'Frase francesa do dia', dailyVerse: 'Versículo bíblico do dia', practice: 'Praticar agora →', read: 'Ler e ouvir →'
    },
    zh: {
      language: '选择语言', apps: '应用', health: '健康', education: '教育', wallet: '钱包', entertainment: '娱乐',
      heroHealth: '健康。', heroEducation: '教育。', heroWallet: '钱包。', heroEntertainment: '娱乐。',
      tagline: '生活。学习。收获。探索。保护。', intro: '成长、创造与发现所需的一切——汇聚于统一生态系统。', explore: '拨号器',
      healthHeadline: '活出精彩人生。', healthCopy: '身心与灵魂。助您每天保持最佳状态。',
      educationHeadline: '知识无界。', educationCopy: '随时随地学习，发掘您在各个领域的潜能。',
      walletHeadline: '消费、赚取与提现。', walletCopy: '您的 bit$、购物与创作者收益，尽在一个便捷钱包中。',
      entertainmentHeadline: '探索激发灵感的世界。', entertainmentCopy: '在 Beyond 宇宙中观看、倾听、创造与探索新事物。',
      dailyFrench: '每日法语短句', dailyVerse: '每日圣经金句', practice: '立即练习 →', read: '阅读与聆听 →'
    },
    ja: {
      language: '言語を選択', apps: 'アプリ', health: '健康', education: '教育', wallet: 'ウォレット', entertainment: 'エンタメ',
      heroHealth: '健康。', heroEducation: '教育。', heroWallet: 'ウォレット。', heroEntertainment: 'エンタメ。',
      tagline: '生きる。学ぶ。稼ぐ。探索する。守る。', intro: '成長、創造、発見に必要なすべてを、ひとつのエコシステムに。', explore: 'ダイヤラー',
      healthHeadline: '最高の毎日を生きる。', healthCopy: '心、体、精神。毎日を健やかに過ごすためのすべてがここに。',
      educationHeadline: '無限の知識。', educationCopy: 'いつでも、どこでも。あらゆる分野であなたの可能性を広げます。',
      walletHeadline: '使う、稼ぐ、引き出す。', walletCopy: 'bit$、購入履歴、クリエイター収益をひとつの使いやすいウォレットで。',
      entertainmentHeadline: '心を動かす世界を探索。', entertainmentCopy: 'Beyondの世界で観て、聴いて、創り、新しい発見を。',
      dailyFrench: '今日のフランス語フレーズ', dailyVerse: '今日の聖書の言葉', practice: '今すぐ練習 →', read: '読む＆聴く →'
    }
  };

  var bindings = [
    ['.nav a[href="#health"]','health'], ['.nav a[href="#education"]','education'], ['.nav a[href="#wallet"]','wallet'], ['.nav a[href="#entertainment"]','entertainment'],
    ['.hero h1 .h','heroHealth'], ['.hero h1 .e','heroEducation'], ['.hero h1 .f','heroWallet'], ['.hero h1 .x','heroEntertainment'],
    ['.hero .tagline','tagline'], ['.hero .intro','intro'], ['.hero-actions .ghost .hero-dialer-label','explore'],
    ['.world.health h3','healthHeadline'], ['.world.health .world-copy>p','healthCopy'],
    ['.world.education h3','educationHeadline'], ['.world.education .world-copy>p','educationCopy'],
    ['.world.wallet h3','walletHeadline'], ['.world.wallet .world-copy>p','walletCopy'],
    ['.world.entertainment h3','entertainmentHeadline'], ['.world.entertainment .world-copy>p','entertainmentCopy'],
    ['.daily-demo.french .daily-demo-kicker','dailyFrench'], ['.daily-demo.verse .daily-demo-kicker','dailyVerse'],
    ['.daily-demo.french .daily-demo-action','practice'], ['.daily-demo.verse .daily-demo-action','read']
  ];

  var commonTranslations = {
    fr: {
      'Home':'Accueil','Beyond Apps':'Applications Beyond','App Store':'Applications Beyond','Apps':'Applications',
      'Sign in':'Connexion','Sign out':'Déconnexion','Create account':'Créer un compte','Dashboard':'Tableau de bord',
      'Profile':'Profil','Settings':'Paramètres','Notifications':'Notifications','Wallet':'Portefeuille','Search':'Rechercher',
      'Learn more':'En savoir plus','Back':'Retour','Save':'Enregistrer','Cancel':'Annuler','Continue':'Continuer',
      'Email':'E-mail','Password':'Mot de passe','Forgot password?':'Mot de passe oublié ?','Remember me':'Se souvenir de moi',
      'Open':'Ouvrir','Launch':'Lancer','Language':'Langue','Theme':'Thème','Store':'Marché','Market':'Marché','Marketplace':'Marché',
      'Academy':'Académie','TV':'Télé','Games':'Jeux','What’s New':'Nouveautés','Beyond Academy':'Académie Beyond',
      'Investor Brief':'Dossier Investisseurs','Investor & Partner Brief':'Dossier Investisseurs & Partenaires','Investors':'Investisseurs',
      'Thesis':'Thèse','5 Pillars':'5 Piliers','Four pillars. One compounding relationship.':'Cinq piliers. Une relation qui se renforce.',
      'Five pillars. One compounding relationship.':'Cinq piliers. Une relation qui se renforce.',
      'Business Model':'Modèle économique','Milestones':'Jalons','Ways to Support':'Façons de soutenir','Ways to Support & Invest →':'Façons de soutenir & investir →',
      'Explore Products':'Découvrir les produits','Explore 7 Cloud OS Flavors':'Explorer les 7 éditions Cloud OS','Monthly Newsletter':'Lettre d’information mensuelle',
      'Useful apps.':'Des applications utiles.','A shared operating foundation.':'Une fondation opérationnelle partagée.',
      'BIT connects 5 core pillars — health, education, wallet & creator commerce, entertainment, and cybersecurity protection — through Beyond ID. The platform foundation is now proven across 7 independent Cloud OS VM flavors on Google Cloud, the custom Beyond Web Player, and Jaguar Runtime 3.0 model-neutral AI.':'BIT connecte 5 piliers fondamentaux — santé, éducation, portefeuille et commerce de créateurs, divertissement et cybersécurité — via Beyond ID. La fondation de la plateforme est désormais éprouvée sur 7 déclinaisons de machines virtuelles Cloud OS sur Google Cloud, le lecteur Beyond Web et l’IA Jaguar Runtime 3.0 neutre.',
      '7 OS Flavors':'7 éditions d’OS','Jaguar 3.0':'Jaguar 3.0','1 Identity':'1 Identité','Monthly Cadence':'Cadence Mensuelle',
      'Health, Education, Wallet, Entertainment, and Protection unified under Beyond ID':'Santé, Éducation, Portefeuille, Divertissement et Protection unifiés sous Beyond ID',
      'Independent Google Cloud UEFI VMs for Gaming, Sentinel, Core, Home, Creator, Academy, Cyber':'Machines virtuelles UEFI indépendantes Google Cloud : Gaming, Sentinel, Core, Home, Creator, Academy, Cyber',
      'Model-neutral AI runtime with prompt routing across Gemma, Qwen 2.5, Llama 3.2, DeepSeek, Phi':'Moteur d’IA neutre avec routage de requêtes entre Gemma, Qwen 2.5, Llama 3.2, DeepSeek et Phi',
      'Unified Beyond ID, wallet, bit$ rewards, and 45-second HMAC Cloud Run session gateway':'Beyond ID unifié, portefeuille, récompenses bit$ et passerelle Cloud Run HMAC en 45 secondes',
      'Transitioned release notes to a monthly newsletter dispatch starting Nov 1, 2026':'Notes de version transformées en newsletter mensuelle à compter du 1er nov. 2026',
      'The platform thesis':'La thèse de la plateforme','Connect the apps to the environment people work in.':'Connecter les applications à l’environnement de travail quotidien.',
      '01 · THE OPPORTUNITY':'01 · L’OPPORTUNITÉ','Start with useful apps.':'Commencer par des applications utiles.','Extend into daily workspaces.':'S’étendre aux espaces de travail quotidiens.',
      '02 · THE WEDGE':'02 · LE LEVIER','Working apps, native development and model-neutral AI.':'Applications concrètes, développement natif et IA neutre.',
      '03 · THE FOUNDATION':'03 · LA FONDATION','One relationship across products.':'Une relation unique à travers tous les produits.',
      'The engagement loop':'La boucle d’engagement','Wellness creates habit, education builds competence, commerce rewards participation, entertainment sustains attention, and protection secures user trust across the entire ecosystem.':'Le bien-être crée l’habitude, l’éducation forge la compétence, le commerce récompense la participation, le divertissement maintient l’attention et la protection garantit la confiance.',
      '01 · LIVE':'01 · VIVRE','Build a habit':'Créer une habitude','02 · LEARN':'02 · APPRENDRE','Make progress':'Progresser','03 · EARN':'03 · GAGNER','Create value':'Créer de la valeur',
      '04 · EXPLORE':'04 · EXPLORER','Stay engaged':'Rester engagé','05 · PROTECT':'05 · PROTÉGER','Safeguard privacy':'Protéger sa vie privée',
      'Business-model design':'Modèle économique','Consumer utility. Creator commerce. Cloud infrastructure.':'Utilité grand public. Commerce de créateurs. Infrastructure cloud.',
      'Execution & Milestones':'Exécution & Jalons','Validate Cloud OS. Measure adoption. Expand deliberately.':'Valider le Cloud OS. Mesurer l’adoption. Croître méthodiquement.',
      'Ways to Support · Partner · Build':'Façons de soutenir · Partenaire · Bâtir','Four ways to back the vision.':'Quatre façons de soutenir la vision.',
      'Invest in BIT Platform':'Investir dans la plateforme BIT','Charitable Donations & Grants':'Dons caritatifs & Subventions','Contribute Code & Content':'Contribuer au code & aux contenus','Work & Join the Team':'Travailler & Rejoindre l’équipe',
      'Discuss Equity Investment →':'Discuter d’un investissement en capital →','Support Through Giving →':'Soutenir par un don →','Join Contributor Program →':'Rejoindre le programme contributeurs →','Apply / Inquire About Roles →':'Postuler / Se renseigner sur les postes →',
      'Founder conversation':'Échanger avec les fondateurs','Let’s build what’s next together.':'Construisons l’avenir ensemble.','Schedule Founder Call →':'Planifier un appel avec les fondateurs →',
      'Building the Next Generation Operating Foundation.':'Construire la fondation informatique de nouvelle génération.',
      'Read Investor Brief →':'Lire le dossier investisseurs →','What’s New & Newsletter':'Nouveautés & Newsletter'
    },
    ht: {
      'Home':'Akèy','Beyond Apps':'Aplikasyon Beyond','App Store':'Aplikasyon Beyond','Apps':'Aplikasyon',
      'Sign in':'Konekte','Sign out':'Dekonekte','Create account':'Kreye kont','Dashboard':'Tablo kontwòl',
      'Profile':'Pwofil','Settings':'Paramèt','Notifications':'Notifikasyon','Wallet':'Bous','Search':'Chèche',
      'Learn more':'Aprann plis','Back':'Retounen','Save':'Sove','Cancel':'Anile','Continue':'Kontinye',
      'Email':'Imèl','Password':'Modpas','Forgot password?':'Ou bliye modpas?','Remember me':'Sonje mwen',
      'Open':'Louvri','Launch':'Lanse','Language':'Lang','Theme':'Tèm','Store':'Mache','Market':'Mache','Marketplace':'Mache',
      'Academy':'Akademi','TV':'Televizyon','Games':'Jwèt','What’s New':'Sa ki nouvo','Beyond Academy':'Akademi Beyond',
      'Investor Brief':'Dosye Envestisè','Investor & Partner Brief':'Dosye Envestisè ak Patnè','Investors':'Envestisè',
      'Thesis':'Tèz','5 Pillars':'5 Poto','Four pillars. One compounding relationship.':'Senk poto. Yon sèl relasyon k ap ranfòse.',
      'Five pillars. One compounding relationship.':'Senk poto. Yon sèl relasyon k ap ranfòse.',
      'Business Model':'Modèl Biznis','Milestones':'Jalon yo','Ways to Support':'Fason pou Sipòte','Ways to Support & Invest →':'Fason pou Sipòte ak Envesti →',
      'Explore Products':'Eksplore Pwodwi yo','Explore 7 Cloud OS Flavors':'Eksplore 7 Vèsyon Cloud OS','Monthly Newsletter':'Bilten Mansyèl',
      'Useful apps.':'Aplikasyon ki itil.','A shared operating foundation.':'Yon fondasyon operasyonèl pataje.',
      'BIT connects 5 core pillars — health, education, wallet & creator commerce, entertainment, and cybersecurity protection — through Beyond ID. The platform foundation is now proven across 7 independent Cloud OS VM flavors on Google Cloud, the custom Beyond Web Player, and Jaguar Runtime 3.0 model-neutral AI.':'BIT konekte 5 poto fondamantal — sante, edikasyon, bous ak komès kreyatè, divètisman, ak pwoteksyon sibèsekirite — atravè Beyond ID. Fondasyon platfòm nan verifye sou 7 vèsyon machin vityèl Cloud OS endepandan sou Google Cloud, lektè Beyond Web pèsonalize a, ak AI Jaguar Runtime 3.0 net.',
      '7 OS Flavors':'7 Vèsyon OS','Jaguar 3.0':'Jaguar 3.0','1 Identity':'1 Idantite','Monthly Cadence':'Kadans Mansyèl',
      'Health, Education, Wallet, Entertainment, and Protection unified under Beyond ID':'Sante, Edikasyon, Bous, Divètisman, ak Pwoteksyon inifye anba Beyond ID',
      'Independent Google Cloud UEFI VMs for Gaming, Sentinel, Core, Home, Creator, Academy, Cyber':'Machin vityèl UEFI endepandan sou Google Cloud pou Gaming, Sentinel, Core, Home, Creator, Academy, Cyber',
      'Model-neutral AI runtime with prompt routing across Gemma, Qwen 2.5, Llama 3.2, DeepSeek, Phi':'Mootè AI net ak routaj demann sou Gemma, Qwen 2.5, Llama 3.2, DeepSeek, Phi',
      'Unified Beyond ID, wallet, bit$ rewards, and 45-second HMAC Cloud Run session gateway':'Beyond ID inifye, bous, rekonpans bit$, ak pasrèl sesyon Cloud Run HMAC 45 segonn',
      'Transitioned release notes to a monthly newsletter dispatch starting Nov 1, 2026':'Nòt vèsyon yo tounen yon bilten mansyèl kòmanse 1ye novanm 2026',
      'The platform thesis':'Tèz platfòm nan','Connect the apps to the environment people work in.':'Konekte aplikasyon yo ak anviwònman travay moun yo.',
      '01 · THE OPPORTUNITY':'01 · OPÒTINITE A','Start with useful apps.':'Kòmanse ak aplikasyon ki itil.','Extend into daily workspaces.':'Pwolonje nan espas travay chak jou.',
      '02 · THE WEDGE':'02 · LEVYE A','Working apps, native development and model-neutral AI.':'Aplikasyon k ap travay, devlopman natif natal ak AI net.',
      '03 · THE FOUNDATION':'03 · FONDASYON AN','One relationship across products.':'Yon sèl relasyon atravè tout pwodwi yo.',
      'The engagement loop':'Bouk angajman an','Wellness creates habit, education builds competence, commerce rewards participation, entertainment sustains attention, and protection secures user trust across the entire ecosystem.':'Byennèt kreye abitid, edikasyon kreye konpetans, komès rekonpanse patisipasyon, divètisman kenbe atansyon, epi pwoteksyon garanti konfyans.',
      '01 · LIVE':'01 · VIV','Build a habit':'Bati yon abitid','02 · LEARN':'02 · APRANN','Make progress':'Fè pwogrè','03 · EARN':'03 · TOUCHE','Create value':'Kreye valè',
      '04 · EXPLORE':'04 · EKSPLORE','Stay engaged':'Rete angaje','05 · PROTECT':'05 · PWOTEJE','Safeguard privacy':'Pwoteje vi prive',
      'Business-model design':'Modèl Biznis','Consumer utility. Creator commerce. Cloud infrastructure.':'Itilite konsomatè. Komès kreyatè. Enfrastrikti cloud.',
      'Execution & Milestones':'Egzekisyon ak Jalon yo','Validate Cloud OS. Measure adoption. Expand deliberately.':'Valide Cloud OS. Mezi adopsyon. Grandi metodikman.',
      'Ways to Support · Partner · Build':'Fason pou Sipòte · Patnè · Bati','Four ways to back the vision.':'Kat fason pou sipòte vizyon an.',
      'Invest in BIT Platform':'Envesti nan Platfòm BIT','Charitable Donations & Grants':'Donasyon Karitatif ak Sibvansyon','Contribute Code & Content':'Kontribye Kòd ak Kontni','Work & Join the Team':'Travay ak Rantre nan Ekip la',
      'Discuss Equity Investment →':'Diskite sou Envestisman Ekite →','Support Through Giving →':'Sipòte pa Donasyon →','Join Contributor Program →':'Rantre nan Pwogram Kontribitè →','Apply / Inquire About Roles →':'Postile / Mande Enfòmasyon sou Wòl →',
      'Founder conversation':'Konvèsasyon ak Fondatè yo','Let’s build what’s next together.':'Ann bati lavni an ansanm.','Schedule Founder Call →':'Pran Randevou ak Fondatè yo →',
      'Building the Next Generation Operating Foundation.':'Bati fondasyon enfòmatik pwochen jenerasyon an.',
      'Read Investor Brief →':'Li dosye envestisè a →','What’s New & Newsletter':'Sa ki nouvo ak Bilten'
    },
    es: {
      'Home':'Inicio','Beyond Apps':'Aplicaciones Beyond','App Store':'Aplicaciones Beyond','Apps':'Aplicaciones',
      'Sign in':'Iniciar sesión','Sign out':'Cerrar sesión','Create account':'Crear cuenta','Dashboard':'Panel',
      'Profile':'Perfil','Settings':'Configuración','Notifications':'Notificaciones','Wallet':'Billetera','Search':'Buscar',
      'Learn more':'Más información','Back':'Volver','Save':'Guardar','Cancel':'Cancelar','Continue':'Continuar',
      'Email':'Correo electrónico','Password':'Contraseña','Forgot password?':'¿Olvidaste tu contraseña?','Remember me':'Recordarme',
      'Open':'Abrir','Launch':'Iniciar','Language':'Idioma','Theme':'Tema','Store':'Mercado','Market':'Mercado','Marketplace':'Mercado',
      'Academy':'Academia','TV':'TV','Games':'Juegos','What’s New':'Novedades','Beyond Academy':'Academia Beyond',
      'Investor Brief':'Informe para Inversores','Investor & Partner Brief':'Informe para Inversores y Socios','Investors':'Inversores',
      'Thesis':'Tesis','5 Pillars':'5 Pilares','Four pillars. One compounding relationship.':'Cinco pilares. Una relación que se potencia.',
      'Five pillars. One compounding relationship.':'Cinco pilares. Una relación que se potencia.',
      'Business Model':'Modelo de negocio','Milestones':'Hitos','Ways to Support':'Formas de apoyar','Ways to Support & Invest →':'Formas de apoyar e invertir →',
      'Explore Products':'Explorar productos','Explore 7 Cloud OS Flavors':'Explorar las 7 ediciones de Cloud OS','Monthly Newsletter':'Boletín mensual',
      'Useful apps.':'Aplicaciones útiles.','A shared operating foundation.':'Una base operativa compartida.',
      'BIT connects 5 core pillars — health, education, wallet & creator commerce, entertainment, and cybersecurity protection — through Beyond ID. The platform foundation is now proven across 7 independent Cloud OS VM flavors on Google Cloud, the custom Beyond Web Player, and Jaguar Runtime 3.0 model-neutral AI.':'BIT conecta 5 pilares fundamentales — salud, educación, billetera y comercio de creadores, entretenimiento y ciberseguridad — a través de Beyond ID. La base de la plataforma está probada en 7 ediciones de máquinas virtuales Cloud OS en Google Cloud, el reproductor Beyond Web personalizado y la IA neutral Jaguar Runtime 3.0.',
      '7 OS Flavors':'7 Ediciones de SO','Jaguar 3.0':'Jaguar 3.0','1 Identity':'1 Identidad','Monthly Cadence':'Cadencia mensual',
      'Health, Education, Wallet, Entertainment, and Protection unified under Beyond ID':'Salud, Educación, Billetera, Entretenimiento y Protección unificados bajo Beyond ID',
      'Independent Google Cloud UEFI VMs for Gaming, Sentinel, Core, Home, Creator, Academy, Cyber':'Máquinas virtuales UEFI independientes en Google Cloud: Gaming, Sentinel, Core, Home, Creator, Academy, Cyber',
      'Model-neutral AI runtime with prompt routing across Gemma, Qwen 2.5, Llama 3.2, DeepSeek, Phi':'Motor de IA neutral con enrutamiento de consultas entre Gemma, Qwen 2.5, Llama 3.2, DeepSeek y Phi',
      'Unified Beyond ID, wallet, bit$ rewards, and 45-second HMAC Cloud Run session gateway':'Beyond ID unificado, billetera, recompensas bit$ y pasarela de sesión Cloud Run HMAC en 45 segundos',
      'Transitioned release notes to a monthly newsletter dispatch starting Nov 1, 2026':'Notas de versión convertidas en un boletín mensual a partir del 1 de nov. de 2026',
      'The platform thesis':'La tesis de la plataforma','Connect the apps to the environment people work in.':'Conectar las aplicaciones con el entorno de trabajo diario.',
      '01 · THE OPPORTUNITY':'01 · LA OPORTUNIDAD','Start with useful apps.':'Empezar con aplicaciones útiles.','Extend into daily workspaces.':'Extender a los espacios de trabajo diarios.',
      '02 · THE WEDGE':'02 · LA CUÑA','Working apps, native development and model-neutral AI.':'Aplicaciones operativas, desarrollo nativo e IA neutral.',
      '03 · THE FOUNDATION':'03 · LA BASE','One relationship across products.':'Una sola relación a través de todos los productos.',
      'The engagement loop':'El ciclo de interacción','Wellness creates habit, education builds competence, commerce rewards participation, entertainment sustains attention, and protection secures user trust across the entire ecosystem.':'El bienestar crea hábitos, la educación forja competencias, el comercio recompensa la participación, el entretenimiento mantiene la atención y la protección asegura la confianza.',
      '01 · LIVE':'01 · VIVIR','Build a habit':'Crear un hábito','02 · LEARN':'02 · APRENDER','Make progress':'Avanzar y progresar','03 · EARN':'03 · GANAR','Create value':'Crear valor',
      '04 · EXPLORE':'04 · EXPLORAR','Stay engaged':'Mantenerse activo','05 · PROTECT':'05 · PROTEGER','Safeguard privacy':'Proteger la privacidad',
      'Business-model design':'Diseño del modelo de negocio','Consumer utility. Creator commerce. Cloud infrastructure.':'Utilidad de consumo. Comercio de creadores. Infraestructura cloud.',
      'Execution & Milestones':'Ejecución e Hitos','Validate Cloud OS. Measure adoption. Expand deliberately.':'Validar Cloud OS. Medir la adopción. Crecer metódicamente.',
      'Ways to Support · Partner · Build':'Formas de apoyar · Colaborar · Construir','Four ways to back the vision.':'Cuatro formas de respaldar la visión.',
      'Invest in BIT Platform':'Invertir en la plataforma BIT','Charitable Donations & Grants':'Donaciones benéficas y subvenciones','Contribute Code & Content':'Contribuir con código y contenido','Work & Join the Team':'Trabajar y unirse al equipo',
      'Discuss Equity Investment →':'Hablar sobre inversión en capital →','Support Through Giving →':'Apoyar mediante donación →','Join Contributor Program →':'Unirse al programa de colaboradores →','Apply / Inquire About Roles →':'Postular / Consultar puestos →',
      'Founder conversation':'Conversación con fundadores','Let’s build what’s next together.':'Construyamos el futuro juntos.','Schedule Founder Call →':'Agendar llamada con fundadores →',
      'Building the Next Generation Operating Foundation.':'Construyendo la base operativa de próxima generación.',
      'Read Investor Brief →':'Leer el informe para inversores →','What’s New & Newsletter':'Novedades y Boletín'
    },
    de: {
      'Home':'Startseite','Beyond Apps':'Beyond Apps','App Store':'Beyond Apps','Apps':'Apps',
      'Sign in':'Anmelden','Sign out':'Abmelden','Create account':'Konto erstellen','Dashboard':'Übersicht',
      'Profile':'Profil','Settings':'Einstellungen','Notifications':'Benachrichtigungen','Wallet':'Geldbörse','Search':'Suchen',
      'Learn more':'Mehr erfahren','Back':'Zurück','Save':'Speichern','Cancel':'Abbrechen','Continue':'Fortfahren',
      'Email':'E-Mail','Password':'Passwort','Forgot password?':'Passwort vergessen?','Remember me':'Angemeldet bleiben',
      'Open':'Öffnen','Launch':'Starten','Language':'Sprache','Theme':'Design','Store':'Markt','Market':'Markt','Marketplace':'Marktplatz',
      'Academy':'Akademie','TV':'Fernsehen','Games':'Spiele','What’s New':'Neuigkeiten','Beyond Academy':'Beyond Akademie',
      'Investor Brief':'Investoren-Briefing','Investor & Partner Brief':'Investoren- & Partner-Briefing','Investors':'Investoren',
      'Thesis':'These','5 Pillars':'5 Säulen','Four pillars. One compounding relationship.':'Fünf Säulen. Eine sich verstärkende Beziehung.',
      'Five pillars. One compounding relationship.':'Fünf Säulen. Eine sich verstärkende Beziehung.',
      'Business Model':'Geschäftsmodell','Milestones':'Meilensteine','Ways to Support':'Möglichkeiten zur Unterstützung','Ways to Support & Invest →':'Unterstützen & Investieren →',
      'Explore Products':'Produkte entdecken','Explore 7 Cloud OS Flavors':'7 Cloud-OS-Editionen entdecken','Monthly Newsletter':'Monatlicher Newsletter',
      'Useful apps.':'Nützliche Apps.','A shared operating foundation.':'Ein gemeinsames Betriebssystem-Fundament.',
      'BIT connects 5 core pillars — health, education, wallet & creator commerce, entertainment, and cybersecurity protection — through Beyond ID. The platform foundation is now proven across 7 independent Cloud OS VM flavors on Google Cloud, the custom Beyond Web Player, and Jaguar Runtime 3.0 model-neutral AI.':'BIT verbindet 5 Kernsäulen — Gesundheit, Bildung, Geldbörse & Schöpfer-Handel, Unterhaltung und Cybersicherheit — über Beyond ID. Das Fundament umfasst 7 unabhängige Cloud-OS-Editionen auf Google Cloud, den Beyond Web Player und Jaguar Runtime 3.0 KI.',
      '7 OS Flavors':'7 OS-Editionen','Jaguar 3.0':'Jaguar 3.0','1 Identity':'1 Identität','Monthly Cadence':'Monatliche Kadenz',
      'Health, Education, Wallet, Entertainment, and Protection unified under Beyond ID':'Gesundheit, Bildung, Geldbörse, Unterhaltung und Sicherheit vereint unter Beyond ID',
      'Independent Google Cloud UEFI VMs for Gaming, Sentinel, Core, Home, Creator, Academy, Cyber':'Unabhängige Google Cloud UEFI-VMs für Gaming, Sentinel, Core, Home, Creator, Academy, Cyber',
      'Model-neutral AI runtime with prompt routing across Gemma, Qwen 2.5, Llama 3.2, DeepSeek, Phi':'Modellneutrale KI-Laufzeit mit Prompt-Routing über Gemma, Qwen 2.5, Llama 3.2, DeepSeek, Phi',
      'Unified Beyond ID, wallet, bit$ rewards, and 45-second HMAC Cloud Run session gateway':'Einheitliche Beyond ID, Wallet, bit$-Belohnungen und 45-Sekunden-HMAC-Sitzungsgateway',
      'Transitioned release notes to a monthly newsletter dispatch starting Nov 1, 2026':'Release Notes ab 1. Nov. 2026 als monatlicher Newsletter für verlässliche Investorenberichte',
      'The platform thesis':'Die Plattform-These','Connect the apps to the environment people work in.':'Verbinden Sie die Apps mit der täglichen Arbeitsumgebung.',
      '01 · THE OPPORTUNITY':'01 · DIE CHANCE','Start with useful apps.':'Mit nützlichen Apps beginnen.','Extend into daily workspaces.':'In tägliche Arbeitsbereiche erweitern.',
      '02 · THE WEDGE':'02 · DER HEBEL','Working apps, native development and model-neutral AI.':'Praxiserprobte Apps, native Entwicklung und neutrale KI.',
      '03 · THE FOUNDATION':'03 · DAS FUNDAMENT','One relationship across products.':'Eine einheitliche Beziehung über alle Produkte.',
      'The engagement loop':'Der Interaktionskreislauf','Wellness creates habit, education builds competence, commerce rewards participation, entertainment sustains attention, and protection secures user trust across the entire ecosystem.':'Wohlbefinden schafft Gewohnheit, Bildung fördert Kompetenz, Handel belohnt Beteiligung, Unterhaltung bindet Aufmerksamkeit und Schutz sichert Vertrauen.',
      '01 · LIVE':'01 · LEBEN','Build a habit':'Gewohnheit aufbauen','02 · LEARN':'02 · LERNEN','Make progress':'Fortschritt erzielen','03 · EARN':'03 · VERDIENEN','Create value':'Wert schaffen',
      '04 · EXPLORE':'04 · ENTDECKEN','Stay engaged':'Aktiv bleiben','05 · PROTECT':'05 · SCHÜTZEN','Safeguard privacy':'Privatsphäre wahren',
      'Business-model design':'Geschäftsmodell-Design','Consumer utility. Creator commerce. Cloud infrastructure.':'Verbrauchernutzen. Schöpfer-Handel. Cloud-Infrastruktur.',
      'Execution & Milestones':'Umsetzung & Meilensteine','Validate Cloud OS. Measure adoption. Expand deliberately.':'Cloud OS validieren. Akzeptanz messen. Gezielt expandieren.',
      'Ways to Support · Partner · Build':'Möglichkeiten der Unterstützung · Partnerschaft · Aufbau','Four ways to back the vision.':'Vier Wege, die Vision zu unterstützen.',
      'Invest in BIT Platform':'In die BIT-Plattform investieren','Charitable Donations & Grants':'Gemeinnützige Spenden & Förderungen','Contribute Code & Content':'Code & Inhalte beitragen','Work & Join the Team':'Mitarbeiten & Team verstärken',
      'Discuss Equity Investment →':'Eigenkapital-Investition besprechen →','Support Through Giving →':'Durch Spenden unterstützen →','Join Contributor Program →':'Als Contributor beitreten →','Apply / Inquire About Roles →':'Bewerben / Stellen anfragen →',
      'Founder conversation':'Gespräch mit den Gründern','Let’s build what’s next together.':'Lassen Sie uns gemeinsam die Zukunft bauen.','Schedule Founder Call →':'Gespräch mit Gründern vereinbaren →',
      'Building the Next Generation Operating Foundation.':'Das Betriebssystem-Fundament der nächsten Generation.',
      'Read Investor Brief →':'Investoren-Briefing lesen →','What’s New & Newsletter':'Neuigkeiten & Newsletter'
    },
    pt: {
      'Home':'Início','Beyond Apps':'Aplicativos Beyond','App Store':'Aplicativos Beyond','Apps':'Aplicativos',
      'Sign in':'Entrar','Sign out':'Sair','Create account':'Criar conta','Dashboard':'Painel',
      'Profile':'Perfil','Settings':'Configurações','Notifications':'Notificações','Wallet':'Carteira','Search':'Buscar',
      'Learn more':'Saiba mais','Back':'Voltar','Save':'Salvar','Cancel':'Cancelar','Continue':'Continuar',
      'Email':'E-mail','Password':'Senha','Forgot password?':'Esqueceu a senha?','Remember me':'Lembrar de mim',
      'Open':'Abrir','Launch':'Iniciar','Language':'Idioma','Theme':'Tema','Store':'Mercado','Market':'Mercado','Marketplace':'Mercado',
      'Academy':'Academia','TV':'TV','Games':'Jogos','What’s New':'Novidades','Beyond Academy':'Academia Beyond',
      'Investor Brief':'Dossiê de Investidores','Investor & Partner Brief':'Dossiê de Investidores e Parceiros','Investors':'Investidores',
      'Thesis':'Tese','5 Pillars':'5 Pilares','Four pillars. One compounding relationship.':'Cinco pilares. Uma relação que se potencializa.',
      'Five pillars. One compounding relationship.':'Cinco pilares. Uma relação que se potencializa.',
      'Business Model':'Modelo de Negócio','Milestones':'Marcos','Ways to Support':'Formas de Apoiar','Ways to Support & Invest →':'Maneiras de Apoiar e Investir →',
      'Explore Products':'Explorar Produtos','Explore 7 Cloud OS Flavors':'Explorar 7 Edições do Cloud OS','Monthly Newsletter':'Boletim Mensal',
      'Useful apps.':'Aplicativos úteis.','A shared operating foundation.':'Uma base operacional compartilhada.',
      'BIT connects 5 core pillars — health, education, wallet & creator commerce, entertainment, and cybersecurity protection — through Beyond ID. The platform foundation is now proven across 7 independent Cloud OS VM flavors on Google Cloud, the custom Beyond Web Player, and Jaguar Runtime 3.0 model-neutral AI.':'A BIT conecta 5 pilares fundamentais — saúde, educação, carteira e comércio de criadores, entretenimento e proteção de cibersegurança — via Beyond ID. Base comprovada em 7 VMs independentes do Cloud OS no Google Cloud, player Beyond Web e IA neutra Jaguar Runtime 3.0.',
      '7 OS Flavors':'7 Edições de SO','Jaguar 3.0':'Jaguar 3.0','1 Identity':'1 Identidade','Monthly Cadence':'Cadência Mensal',
      'Health, Education, Wallet, Entertainment, and Protection unified under Beyond ID':'Saúde, Educação, Carteira, Entretenimento e Proteção unificados sob o Beyond ID',
      'Independent Google Cloud UEFI VMs for Gaming, Sentinel, Core, Home, Creator, Academy, Cyber':'VMs UEFI independentes no Google Cloud para Gaming, Sentinel, Core, Home, Creator, Academy, Cyber',
      'Model-neutral AI runtime with prompt routing across Gemma, Qwen 2.5, Llama 3.2, DeepSeek, Phi':'Runtime de IA neutro com roteamento entre Gemma, Qwen 2.5, Llama 3.2, DeepSeek e Phi',
      'Unified Beyond ID, wallet, bit$ rewards, and 45-second HMAC Cloud Run session gateway':'Beyond ID unificado, carteira, recompensas bit$ e gateway de sessão Cloud Run HMAC de 45 segundos',
      'Transitioned release notes to a monthly newsletter dispatch starting Nov 1, 2026':'Notas de versão convertidas em boletim mensal a partir de 1º de nov. de 2026',
      'The platform thesis':'A tese da plataforma','Connect the apps to the environment people work in.':'Conecte os aplicativos ao ambiente de trabalho diário.',
      '01 · THE OPPORTUNITY':'01 · A OPORTUNIDADE','Start with useful apps.':'Comece com aplicativos úteis.','Extend into daily workspaces.':'Estenda para os espaços de trabalho diários.',
      '02 · THE WEDGE':'02 · O DIFERENCIAL','Working apps, native development and model-neutral AI.':'Aplicativos reais, desenvolvimento nativo e IA neutra.',
      '03 · THE FOUNDATION':'03 · A BASE','One relationship across products.':'Um relacionamento único através de todos os produtos.',
      'The engagement loop':'O ciclo de engajamento','Wellness creates habit, education builds competence, commerce rewards participation, entertainment sustains attention, and protection secures user trust across the entire ecosystem.':'Bem-estar cria hábito, educação gera competência, comércio recompensa participação, entretenimento mantém atenção e segurança assegura confiança.',
      '01 · LIVE':'01 · VIVER','Build a habit':'Criar um hábito','02 · LEARN':'02 · APRENDER','Make progress':'Fazer progresso','03 · EARN':'03 · GANHAR','Create value':'Criar valor',
      '04 · EXPLORE':'04 · EXPLORAR','Stay engaged':'Manter-se engajado','05 · PROTECT':'05 · PROTEGER','Safeguard privacy':'Proteger a privacidade',
      'Business-model design':'Design do Modelo de Negócio','Consumer utility. Creator commerce. Cloud infrastructure.':'Utilidade ao consumidor. Comércio de criadores. Infraestrutura cloud.',
      'Execution & Milestones':'Execução e Marcos','Validate Cloud OS. Measure adoption. Expand deliberately.':'Validar o Cloud OS. Medir adoção. Expandir estrategicamente.',
      'Ways to Support · Partner · Build':'Formas de Apoiar · Colaborar · Construir','Four ways to back the vision.':'Quatro maneiras de apoiar a visão.',
      'Invest in BIT Platform':'Investir na Plataforma BIT','Charitable Donations & Grants':'Doações de Caridade e Bolsas','Contribute Code & Content':'Contribuir com Código e Conteúdo','Work & Join the Team':'Trabalhar e Fazer Parte da Equipe',
      'Discuss Equity Investment →':'Discutir Investimento em Capital →','Support Through Giving →':'Apoiar com Doação →','Join Contributor Program →':'Entrar no Programa de Contribuidores →','Apply / Inquire About Roles →':'Candidatar-se / Consultar Vagas →',
      'Founder conversation':'Conversa com os Fundadores','Let’s build what’s next together.':'Vamos construir o futuro juntos.','Schedule Founder Call →':'Agendar Chamada com Fundadores →',
      'Building the Next Generation Operating Foundation.':'Construindo a base de sistemas operacionais de próxima geração.',
      'Read Investor Brief →':'Ler Dossiê de Investidores →','What’s New & Newsletter':'Novidades e Boletim'
    },
    zh: {
      'Home':'首页','Beyond Apps':'Beyond 应用','App Store':'Beyond 应用','Apps':'应用',
      'Sign in':'登录','Sign out':'退出','Create account':'创建账户','Dashboard':'控制面板',
      'Profile':'个人资料','Settings':'设置','Notifications':'通知','Wallet':'钱包','Search':'搜索',
      'Learn more':'了解更多','Back':'返回','Save':'保存','Cancel':'取消','Continue':'继续',
      'Email':'电子邮件','Password':'密码','Forgot password?':'忘记密码？','Remember me':'记住我',
      'Open':'打开','Launch':'启动','Language':'语言','Theme':'主题','Store':'市场','Market':'市场','Marketplace':'交易市场',
      'Academy':'学院','TV':'电视','Games':'游戏','What’s New':'最新动态','Beyond Academy':'Beyond 学院',
      'Investor Brief':'投资者简报','Investor & Partner Brief':'投资者与合作伙伴简报','Investors':'投资者',
      'Thesis':'愿景理念','5 Pillars':'5 大支柱','Four pillars. One compounding relationship.':'五大支柱。不断增进的生态关系。',
      'Five pillars. One compounding relationship.':'五大支柱。不断增进的生态关系。',
      'Business Model':'商业模式','Milestones':'里程碑','Ways to Support':'支持方式','Ways to Support & Invest →':'支持与投资方式 →',
      'Explore Products':'探索产品生态','Explore 7 Cloud OS Flavors':'探索 7 种云操作系统版本','Monthly Newsletter':'每月通讯',
      'Useful apps.':'实用的应用程序。','A shared operating foundation.':'共享的操作系统基石。',
      'BIT connects 5 core pillars — health, education, wallet & creator commerce, entertainment, and cybersecurity protection — through Beyond ID. The platform foundation is now proven across 7 independent Cloud OS VM flavors on Google Cloud, the custom Beyond Web Player, and Jaguar Runtime 3.0 model-neutral AI.':'BIT 通过 Beyond ID 连接健康、教育、钱包与创作者商业、娱乐以及网络安全保护五大核心支柱。平台基石现已在 Google Cloud 上的 7 个独立云操作系统虚机、Beyond Web 播放器和 Jaguar 3.0 中立 AI 引擎上得到充分验证。',
      '7 OS Flavors':'7 种操作系统版本','Jaguar 3.0':'Jaguar 3.0','1 Identity':'1 个统一身份','Monthly Cadence':'按月发布节奏',
      'Health, Education, Wallet, Entertainment, and Protection unified under Beyond ID':'健康、教育、钱包、娱乐与保护在 Beyond ID 下实现统一',
      'Independent Google Cloud UEFI VMs for Gaming, Sentinel, Core, Home, Creator, Academy, Cyber':'Google Cloud 上用于游戏、哨兵、核心、家庭、创作者、学院、网络安全的独立 UEFI 虚拟机',
      'Model-neutral AI runtime with prompt routing across Gemma, Qwen 2.5, Llama 3.2, DeepSeek, Phi':'中立 AI 运行时，支持在 Gemma、Qwen 2.5、Llama 3.2、DeepSeek、Phi 间智能提示词路由',
      'Unified Beyond ID, wallet, bit$ rewards, and 45-second HMAC Cloud Run session gateway':'统一的 Beyond ID、钱包、bit$ 奖励与 45 秒 HMAC Cloud Run 会话网关',
      'Transitioned release notes to a monthly newsletter dispatch starting Nov 1, 2026':'自 2026 年 11 月 1 日起，发布说明正式升级为每月精选通讯',
      'The platform thesis':'平台愿景','Connect the apps to the environment people work in.':'将应用程序无缝连接到人们日常工作的操作环境中。',
      '01 · THE OPPORTUNITY':'01 · 时代机遇','Start with useful apps.':'始于实用应用。','Extend into daily workspaces.':'拓展至日常工作空间。',
      '02 · THE WEDGE':'02 · 战略切入点','Working apps, native development and model-neutral AI.':'落地应用、原生开发与中立 AI。',
      '03 · THE FOUNDATION':'03 · 生态基石','One relationship across products.':'跨产品的单一用户信任纽带。',
      'The engagement loop':'生态闭环','Wellness creates habit, education builds competence, commerce rewards participation, entertainment sustains attention, and protection secures user trust across the entire ecosystem.':'健康养成习惯，教育铸就能力，商业回馈参与，娱乐保持活跃，保护守护信任。',
      '01 · LIVE':'01 · 生活','Build a habit':'养成习惯','02 · LEARN':'02 · 学习','Make progress':'持续进阶','03 · EARN':'03 · 收益','Create value':'创造价值',
      '04 · EXPLORE':'04 · 探索','Stay engaged':'保持活跃','05 · PROTECT':'05 · 保护','Safeguard privacy':'保护隐私',
      'Business-model design':'商业模式架构','Consumer utility. Creator commerce. Cloud infrastructure.':'消费者实用性。创作者经济。云端基础设施。',
      'Execution & Milestones':'执行与里程碑','Validate Cloud OS. Measure adoption. Expand deliberately.':'验证云操作系统。衡量用户采用。稳健有序扩张。',
      'Ways to Support · Partner · Build':'支持 · 合作 · 共建','Four ways to back the vision.':'支持愿景的四种途径。',
      'Invest in BIT Platform':'投资 BIT 平台','Charitable Donations & Grants':'慈善捐赠与资助','Contribute Code & Content':'贡献代码与内容','Work & Join the Team':'加入团队与工作机会',
      'Discuss Equity Investment →':'洽谈股权投资 →','Support Through Giving →':'通过捐赠支持 →','Join Contributor Program →':'加入贡献者计划 →','Apply / Inquire About Roles →':'申请职位 / 咨询工作机会 →',
      'Founder conversation':'与创始人对话','Let’s build what’s next together.':'携手共创计算新未来。','Schedule Founder Call →':'预约创始人交流 →',
      'Building the Next Generation Operating Foundation.':'打造下一代计算操作系统基石。',
      'Read Investor Brief →':'阅读投资者简报 →','What’s New & Newsletter':'最新动态与通讯'
    },
    ja: {
      'Home':'ホーム','Beyond Apps':'Beyond アプリ','App Store':'Beyond アプリ','Apps':'アプリ',
      'Sign in':'ログイン','Sign out':'ログアウト','Create account':'アカウント作成','Dashboard':'ダッシュボード',
      'Profile':'プロフィール','Settings':'設定','Notifications':'通知','Wallet':'ウォレット','Search':'検索',
      'Learn more':'詳細を見る','Back':'戻る','Save':'保存','Cancel':'キャンセル','Continue':'続ける',
      'Email':'メールアドレス','Password':'パスワード','Forgot password?':'パスワードをお忘れですか？','Remember me':'ログイン状態を保持',
      'Open':'開く','Launch':'起動','Language':'言語','Theme':'テーマ','Store':'マーケット','Market':'マーケット','Marketplace':'マーケットプレイス',
      'Academy':'アカデミー','TV':'TV','Games':'ゲーム','What’s New':'最新情報','Beyond Academy':'Beyond アカデミー',
      'Investor Brief':'投資家向け概要','Investor & Partner Brief':'投資家・パートナー向け概要','Investors':'投資家情報',
      'Thesis':'理念・ビジョン','5 Pillars':'5つの柱','Four pillars. One compounding relationship.':'5つの柱。相乗効果を生む関係。',
      'Five pillars. One compounding relationship.':'5つの柱。相乗効果を生む関係。',
      'Business Model':'ビジネスモデル','Milestones':'マイルストーン','Ways to Support':'支援方法','Ways to Support & Invest →':'支援と投資の方法 →',
      'Explore Products':'プロダクトを見る','Explore 7 Cloud OS Flavors':'7つのCloud OSエディションを見る','Monthly Newsletter':'月刊ニュースレター',
      'Useful apps.':'実用的なアプリ。','A shared operating foundation.':'共有された運用基盤。',
      'BIT connects 5 core pillars — health, education, wallet & creator commerce, entertainment, and cybersecurity protection — through Beyond ID. The platform foundation is now proven across 7 independent Cloud OS VM flavors on Google Cloud, the custom Beyond Web Player, and Jaguar Runtime 3.0 model-neutral AI.':'BITはBeyond IDを通じて健康、教育、ウォレット＆クリエイターコマース、エンタメ、セキュリティの5大柱を統合。Google Cloud上の7つのCloud OS仮想マシン、Beyond Web Player、中立AI Jaguar Runtime 3.0により実証されています。',
      '7 OS Flavors':'7つのOSエディション','Jaguar 3.0':'Jaguar 3.0','1 Identity':'1つの統合ID','Monthly Cadence':'月刊発行ペース',
      'Health, Education, Wallet, Entertainment, and Protection unified under Beyond ID':'Beyond IDのもとに健康・教育・ウォレット・エンタメ・保護を統合',
      'Independent Google Cloud UEFI VMs for Gaming, Sentinel, Core, Home, Creator, Academy, Cyber':'Gaming、Sentinel、Core、Home、Creator、Academy、Cyber向けの独立したGoogle Cloud UEFI仮想マシン',
      'Model-neutral AI runtime with prompt routing across Gemma, Qwen 2.5, Llama 3.2, DeepSeek, Phi':'Gemma、Qwen 2.5、Llama 3.2、DeepSeek、Phiにわたるモデル中立なAIプロンプトルーティング',
      'Unified Beyond ID, wallet, bit$ rewards, and 45-second HMAC Cloud Run session gateway':'統合Beyond ID、ウォレット、bit$リワード、45秒HMAC Cloud Runセッションゲートウェイ',
      'Transitioned release notes to a monthly newsletter dispatch starting Nov 1, 2026':'2026年11月1日よりリリースノートを月刊ニュースレターへ移行し定期報告を実施',
      'The platform thesis':'プラットフォームの理念','Connect the apps to the environment people work in.':'アプリをユーザーの日々の作業環境へと直結。',
      '01 · THE OPPORTUNITY':'01 · 市場機会','Start with useful apps.':'実用的なアプリから開始。','Extend into daily workspaces.':'日常の作業空間へと拡張。',
      '02 · THE WEDGE':'02 · 成長の足がかり','Working apps, native development and model-neutral AI.':'稼働するアプリ、ネイティブ開発、中立的AI。',
      '03 · THE FOUNDATION':'03 · 共通の基盤','One relationship across products.':'全製品を結ぶひとつの信頼関係。',
      'The engagement loop':'エンゲージメントループ','Wellness creates habit, education builds competence, commerce rewards participation, entertainment sustains attention, and protection secures user trust across the entire ecosystem.':'健康が習慣を生み、教育が能力を高め、商取引が貢献に報い、エンタメが関心を引きつけ、保護が信頼を守ります。',
      '01 · LIVE':'01 · ライフ','Build a habit':'習慣の定着','02 · LEARN':'02 · 学び','Make progress':'スキルの向上','03 · EARN':'03 · 収益','Create value':'価値の創出',
      '04 · EXPLORE':'04 · 探索','Stay engaged':'長期利用の維持','05 · PROTECT':'05 · セキュリティ','Safeguard privacy':'プライバシーの保護',
      'Business-model design':'ビジネスモデル設計','Consumer utility. Creator commerce. Cloud infrastructure.':'消費者実用性。クリエイター経済。クラウド基盤。',
      'Execution & Milestones':'実行計画とマイルストーン','Validate Cloud OS. Measure adoption. Expand deliberately.':'Cloud OSの検証。利用定着の測定。計画的拡大。',
      'Ways to Support · Partner · Build':'支援・パートナーシップ・開発への参加','Four ways to back the vision.':'ビジョンを支援する4つの方法。',
      'Invest in BIT Platform':'BITプラットフォームへの投資','Charitable Donations & Grants':'慈善寄付および助成金','Contribute Code & Content':'コードとコンテンツの貢献','Work & Join the Team':'採用・チームへの参加',
      'Discuss Equity Investment →':'出資・資本提携の相談 →','Support Through Giving →':'寄付・助成による支援 →','Join Contributor Program →':'コントリビューターに参加 →','Apply / Inquire About Roles →':'採用情報の問い合わせ・応募 →',
      'Founder conversation':'創業者との対話','Let’s build what’s next together.':'共に次世代の計算環境を築きましょう。','Schedule Founder Call →':'創業者とのミーティングを予約 →',
      'Building the Next Generation Operating Foundation.':'次世代コンピューティング運用基盤の構築。',
      'Read Investor Brief →':'投資家向け概要を読む →','What’s New & Newsletter':'最新情報＆ニュースレター'
    }
  };


  // Homepage copy follows the locale picker order: French, Haitian Creole,
  // Spanish, German, Portuguese, Chinese and Japanese.
  var homepageCopy = {
  "Protection": [
    "Protection",
    "Pwoteksyon",
    "Protección",
    "Schutz",
    "Proteção",
    "防护",
    "保護"
  ],
  "Connected apps · BIT OS in development": [
    "Applications connectées · BIT OS en développement",
    "Aplikasyon konekte · BIT OS ap devlope",
    "Aplicaciones conectadas · BIT OS en desarrollo",
    "Vernetzte Apps · BIT OS in Entwicklung",
    "Aplicativos conectados · BIT OS em desenvolvimento",
    "互联应用 · BIT OS 开发中",
    "連携アプリ · BIT OS 開発中"
  ],
  "Powered by Beyond-1 Jaguar Runtime AI": [
    "Propulsé par Beyond-1 Jaguar Runtime AI",
    "Fonksyone ak Beyond-1 Jaguar Runtime AI",
    "Con tecnología de Beyond-1 Jaguar Runtime AI",
    "Unterstützt durch Beyond-1 Jaguar Runtime AI",
    "Com tecnologia Beyond-1 Jaguar Runtime AI",
    "由 Beyond-1 Jaguar Runtime AI 提供支持",
    "Beyond-1 Jaguar Runtime AI 搭載"
  ],
  "Preview BIT OS editions": [
    "Aperçu des éditions BIT OS",
    "Gade edisyon BIT OS yo",
    "Vista previa de las ediciones de BIT OS",
    "BIT OS-Editionen ansehen",
    "Prévia das edições do BIT OS",
    "预览 BIT OS 版本",
    "BIT OS エディションのプレビュー"
  ],
  "Preview previous edition": [
    "Voir l’édition précédente",
    "Gade edisyon anvan an",
    "Ver la edición anterior",
    "Vorherige Edition ansehen",
    "Ver edição anterior",
    "预览上一版本",
    "前のエディションを表示"
  ],
  "Preview next edition": [
    "Voir l’édition suivante",
    "Gade pwochen edisyon an",
    "Ver la edición siguiente",
    "Nächste Edition ansehen",
    "Ver próxima edição",
    "预览下一版本",
    "次のエディションを表示"
  ],
  "Open BIT OS {edition}": [
    "Ouvrir BIT OS {edition}",
    "Louvri BIT OS {edition}",
    "Abrir BIT OS {edition}",
    "BIT OS {edition} öffnen",
    "Abrir BIT OS {edition}",
    "打开 BIT OS {edition}",
    "BIT OS {edition} を開く"
  ],
  "{edition} preview": [
    "Aperçu de {edition}",
    "Apèsi sou {edition}",
    "Vista previa de {edition}",
    "Vorschau auf {edition}",
    "Prévia de {edition}",
    "预览 {edition}",
    "{edition} のプレビュー"
  ],
  "{edition} theme saved!": [
    "Thème {edition} enregistré !",
    "Tèm {edition} anrejistre!",
    "¡Tema {edition} guardado!",
    "Design {edition} gespeichert!",
    "Tema {edition} salvo!",
    "已保存 {edition} 主题",
    "{edition} テーマを保存しました"
  ],
  "{edition} selected for this visit": [
    "{edition} pour cette visite",
    "{edition} pou vizit sa a",
    "{edition} para esta visita",
    "{edition} für diesen Besuch",
    "{edition} para esta visita",
    "本次使用 {edition}",
    "今回は {edition} を使用します"
  ],
  "EXPLORE THE ECOSYSTEM": [
    "EXPLORER L’ÉCOSYSTÈME",
    "DEKOUVRI EKOSISTÈM NAN",
    "EXPLORA EL ECOSISTEMA",
    "ÖKOSYSTEM ENTDECKEN",
    "EXPLORE O ECOSSISTEMA",
    "探索生态系统",
    "エコシステムを探索"
  ],
  "Start with what you need": [
    "Commencez par ce dont vous avez besoin",
    "Kòmanse ak sa ou bezwen",
    "Empieza por lo que necesitas",
    "Was brauchst du heute?",
    "Comece pelo que você precisa",
    "从你的需求开始",
    "必要なものから始めよう"
  ],
  "Choose a course, check your wallet, or open your phone line.": [
    "Choisissez un cours, consultez votre portefeuille ou accédez à votre ligne téléphonique.",
    "Chwazi yon kou, tcheke bous ou oswa ouvri liy telefòn ou.",
    "Elige un curso, consulta tu cartera o accede a tu línea telefónica.",
    "Wähle einen Kurs, prüfe dein Wallet oder öffne deinen Telefonanschluss.",
    "Escolha um curso, consulte sua carteira ou acesse sua linha telefônica.",
    "选择课程、查看钱包或使用电话服务。",
    "講座を選ぶ、ウォレットを確認する、電話回線を開く。"
  ],
  "Browse apps and services across BIT.": [
    "Parcourez les applications et services de BIT.",
    "Gade aplikasyon ak sèvis BIT yo.",
    "Explora las aplicaciones y los servicios de BIT.",
    "Entdecke Apps und Dienste von BIT.",
    "Explore os aplicativos e serviços da BIT.",
    "浏览 BIT 应用和服务。",
    "BIT のアプリとサービスを探す。"
  ],
  "Explore wellness and health tools.": [
    "Découvrez les outils de santé et de bien-être.",
    "Dekouvri zouti pou sante ak byennèt.",
    "Descubre herramientas de salud y bienestar.",
    "Entdecke Werkzeuge für Gesundheit und Wohlbefinden.",
    "Explore ferramentas de saúde e bem-estar.",
    "探索健康管理工具。",
    "健康管理ツールを探す。"
  ],
  "Find courses and learning paths.": [
    "Trouvez des cours et des parcours de formation.",
    "Jwenn kou ak pwogram aprantisaj.",
    "Encuentra cursos e itinerarios de aprendizaje.",
    "Finde Kurse und Lernpfade.",
    "Encontre cursos e trilhas de aprendizagem.",
    "查找课程和学习路径。",
    "講座と学習コースを探す。"
  ],
  "Manage your identity, account, and wallet.": [
    "Gérez votre identité, votre compte et votre portefeuille.",
    "Jere idantite w, kont ou ak bous ou.",
    "Gestiona tu identidad, cuenta y cartera.",
    "Verwalte Identität, Konto und Wallet.",
    "Gerencie sua identidade, conta e carteira.",
    "管理身份、账户和钱包。",
    "ID、アカウント、ウォレットを管理する。"
  ],
  "Explore streams, channels, and shows.": [
    "Découvrez les directs, chaînes et émissions.",
    "Dekouvri difizyon an dirèk, chanèl ak emisyon.",
    "Explora transmisiones, canales y programas.",
    "Entdecke Streams, Kanäle und Sendungen.",
    "Explore transmissões, canais e programas.",
    "探索直播、频道和节目。",
    "配信、チャンネル、番組を探す。"
  ],
  "Open the dialer and manage your line.": [
    "Ouvrez le clavier téléphonique et gérez votre ligne.",
    "Louvri klavye telefòn nan epi jere liy ou.",
    "Abre el marcador y gestiona tu línea.",
    "Öffne das Wählfeld und verwalte deinen Anschluss.",
    "Abra o discador e gerencie sua linha.",
    "打开拨号盘并管理线路。",
    "ダイヤル画面で電話回線を管理する。"
  ],
  "Prices and access to services are subject to change without notice.": [
    "Les prix et l’accès aux services peuvent changer sans préavis.",
    "Pri ak aksè nan sèvis yo ka chanje san avètisman.",
    "Los precios y el acceso a los servicios pueden cambiar sin previo aviso.",
    "Preise und Zugang zu Diensten können sich ohne Vorankündigung ändern.",
    "Os preços e o acesso aos serviços podem mudar sem aviso prévio.",
    "价格和服务访问权限可能会更改，恕不另行通知。",
    "料金およびサービスの利用条件は予告なく変更される場合があります。"
  ]
};
  ['fr','ht','es','de','pt','zh','ja'].forEach(function (locale, index) {
    var translations = commonTranslations[locale];
    Object.keys(homepageCopy).forEach(function (source) {
      var template = homepageCopy[source][index];
      if (source.indexOf('{edition}') === -1) {
        translations[source] = template;
        return;
      }
      ['Core','Home','Touché','Academy','Gaming','Sentinel','Creator','Cyber'].forEach(function (edition) {
        var key = source.replace('{edition}', edition);
        var value = template.replace('{edition}', edition);
        translations[key] = value;
        if (source.indexOf('Open ') === 0) translations[key + ' →'] = value + ' →';
      });
    });
    translations['Protection.'] = translations.Protection + (locale === 'zh' || locale === 'ja' ? '。' : '.');
    ['Health','Education','Wallet','Entertainment','Protection'].forEach(function (name) {
      var label = dictionaries[locale][name.toLowerCase()] || translations[name];
      translations[name] = label;
      translations[name.toUpperCase()] = label;
    });
  });

  var textSources = typeof WeakMap === 'function' ? new WeakMap() : null;

  function translateCommon(locale) {
    var translations = commonTranslations[locale] || {};
    var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    var textNodes = [];
    var current;
    while ((current = walker.nextNode())) textNodes.push(current);
    for (var index = 0; index < textNodes.length; index += 1) {
      var textNode = textNodes[index];
      var parent = textNode.parentElement;
      if (!parent || parent.closest('script,style,code,pre,[data-no-translate],[contenteditable="true"]')) continue;
      var sourceText = textSources && textSources.has(textNode) ? textSources.get(textNode) : textNode.nodeValue;
      if (textSources && !textSources.has(textNode)) textSources.set(textNode, sourceText);
      var sourceTrimmed = (sourceText || '').trim();
      if (!sourceTrimmed) continue;
      var translated = locale === 'en' ? sourceTrimmed : (translations[sourceTrimmed] || translations[sourceTrimmed.replace(/\s+/g, " ")] || sourceTrimmed);
      if (textNode.nodeValue !== sourceText.replace(sourceTrimmed, translated)) {
        textNode.nodeValue = sourceText.replace(sourceTrimmed, translated);
      }
    }
    var placeholders = document.querySelectorAll('input[placeholder],textarea[placeholder]');
    for (var item = 0; item < placeholders.length; item += 1) {
      var field = placeholders[item];
      var source = field.getAttribute('data-i18n-placeholder') || field.getAttribute('placeholder');
      if (!field.hasAttribute('data-i18n-placeholder')) field.setAttribute('data-i18n-placeholder', source);
      field.setAttribute('placeholder', locale === 'en' ? source : (translations[source] || source));
    }
    var attributed = document.querySelectorAll('[aria-label],[title]');
    for (var attributeIndex = 0; attributeIndex < attributed.length; attributeIndex += 1) {
      var element = attributed[attributeIndex];
      ['aria-label', 'title'].forEach(function (attribute) {
        if (!element.hasAttribute(attribute)) return;
        var sourceAttribute = 'data-i18n-' + attribute;
        var original = element.getAttribute(sourceAttribute) || element.getAttribute(attribute);
        if (!element.hasAttribute(sourceAttribute)) element.setAttribute(sourceAttribute, original);
        element.setAttribute(attribute, locale === 'en' ? original : (translations[original] || original));
      });
    }
  }

  function apply(locale) {
    var dictionary = dictionaries[locale] || dictionaries.en;
    var appStoreLabels = { en: 'Beyond Apps', fr: 'Applications Beyond', ht: 'Aplikasyon Beyond', es: 'Aplicaciones Beyond', de: 'Beyond Apps', pt: 'Aplicativos Beyond', zh: 'Beyond 应用', ja: 'Beyond アプリ' };
    var root = document.documentElement;
    if (!root) return;
    root.lang = locale;
    root.dataset.locale = locale;
    bindings.forEach(function (binding) {
      document.querySelectorAll(binding[0]).forEach(function (node) { var value = dictionary[binding[1]]; if (value && node.textContent !== value) node.textContent = value; });
    });
    document.querySelectorAll('.bos-apps-toggle').forEach(function (button) { var value = dictionary.apps + ' ▾'; if (button.textContent !== value) button.textContent = value; });
    document.querySelectorAll('.bos-locale').forEach(function (label) { label.title = dictionary.language; });
    document.querySelectorAll('.bos-locale-picker').forEach(function (picker) {
      picker.setAttribute('aria-label', dictionary.language);
      if (picker.value !== locale) {
        for (var i = 0; i < picker.options.length; i++) {
          if (picker.options[i].value === locale) { picker.value = locale; break; }
        }
      }
    });
    var appStoreLabelsEl = document.querySelectorAll('.bos-app-store .bos-app-store-label, .bos-app-store .bos-app-store-label-full, .bos-app-store .bos-app-store-label-mobile');
    if (appStoreLabelsEl.length > 1) {
      for (var i = 1; i < appStoreLabelsEl.length; i++) { appStoreLabelsEl[i].remove(); }
    }
    var appLabelValue = appStoreLabels[locale] || appStoreLabels.en;
    var primaryLabel = document.querySelector('.bos-app-store .bos-app-store-label, .bos-app-store-label-full');
    if (primaryLabel && primaryLabel.textContent !== appLabelValue) primaryLabel.textContent = appLabelValue;

    document.querySelectorAll('#beyond-os-shell .bos-home-label').forEach(function (label) { if (label.textContent !== 'BEYOND IMAGINATION TECHNOLOGY') label.textContent = 'BEYOND IMAGINATION TECHNOLOGY'; });
    translateCommon(locale);
  }

  function selectedLocale() {
    var supported = Object.keys(dictionaries);
    try {
      var param = (new URLSearchParams(window.location.search)).get('lang') || (new URLSearchParams(window.location.search)).get('locale');
      if (param && supported.indexOf(param) !== -1) {
        try {
          localStorage.setItem('beyond-locale', param);
          document.cookie = 'beyond_locale=' + encodeURIComponent(param) + '; path=/; max-age=31536000';
        } catch (error) {}
        return param;
      }
      var saved = localStorage.getItem('beyond-locale');
      if (supported.indexOf(saved) !== -1) return saved;
    } catch (error) {}
    if (document.body && document.body.classList.contains('home-page')) {
      var preferences = navigator.languages && navigator.languages.length ? navigator.languages : [navigator.language];
      for (var i = 0; i < preferences.length; i++) {
        var language = (preferences[i] || '').toLowerCase().split(/[-_]/)[0];
        if (supported.indexOf(language) !== -1) return language;
      }
    }
    return 'en';
  }

  document.addEventListener('beyond:locale-change', function (event) {
    var locale = event.detail && event.detail.locale || 'en';
    var url = new URL(window.location.href);
    ['lang','locale'].forEach(function (key) {
      if (url.searchParams.has(key)) url.searchParams.set(key, locale);
    });
    if (url.href !== window.location.href) window.history.replaceState(window.history.state, '', url.href);
    apply(locale);
  });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { apply(selectedLocale()); });
  else apply(selectedLocale());
  if (typeof MutationObserver === 'function') {
    var localeRefresh = 0;
    var observeLocaleRoot = function () {
      var root = document.documentElement;
      if (!root || root.nodeType !== 1) return;
      var observer = new MutationObserver(function () {
        clearTimeout(localeRefresh);
        localeRefresh = setTimeout(function () { apply(document.documentElement.dataset.locale || selectedLocale()); }, 50);
      });
      try {
        observer.observe(root, { childList: true, subtree: true });
      } catch (error) {
        observer.disconnect();
      }
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', observeLocaleRoot, { once: true });
    else observeLocaleRoot();
  }
})();
