<?php
/**
 * Generates a Google Ads Editor import file (CSV, UTF-8) for AitsAI search campaigns.
 *
 *   php marketing/google-ads/generate.php [dailyBudget]
 *
 * One Search campaign per language/market, 4 ad groups each (on-premise ERP,
 * ERP software, offline ERP, AI ERP), phrase + exact keywords, campaign-level
 * negative keywords and one Responsive Search Ad per ad group.
 * Every campaign is created PAUSED, so nothing is spent until you enable it.
 * Ad schedule: Monday–Friday 09:00–16:00 (account time zone).
 *
 * Import: Google Ads Editor → Account → Import → From file… → choose the CSV
 * → review the changes → Post. Adjust budgets, then enable the campaigns you want.
 */

$dailyBudget = $argv[1] ?? '5';           // per campaign, in the account currency
$out         = __DIR__ . '/aitsai-search-campaigns.csv';

// Ads run Monday–Friday, 09:00–16:00 in the account time zone (set the account to Bucharest = UTC+2, UTC+3 in summer)
$adSchedule = implode(';', array_map(static fn ($d) => "({$d}[09:00-16:00])", ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']));

$groups = ['onprem' => 'ERP On-Premise', 'software' => 'ERP Software', 'offline' => 'ERP Offline', 'ai' => 'ERP AI'];

// lang => [location, keywords per group, common headlines, group headline, descriptions, path1, path2, negatives]
$M = [
 'ro' => ['Romania',
   ['onprem' => ['erp on premise', 'erp instalat pe server', 'erp pe serverul propriu', 'software erp on premise', 'erp self hosted'],
    'software' => ['program erp', 'software erp', 'erp pentru firme', 'sistem erp', 'erp romania', 'program de gestiune firma'],
    'offline' => ['erp offline', 'program gestiune offline', 'erp fara internet', 'software gestiune offline'],
    'ai' => ['erp cu ai', 'erp inteligenta artificiala', 'software erp ai', 'erp cu asistent ai']],
   ['AitsAI – ERP pentru firme', 'ERP instalat pe serverul tău', '18 module incluse în pachet', 'Datele rămân la tine', 'Funcționează și offline', 'Fără abonament pe utilizator', 'Integrare AI inclusă', 'Backup automat al datelor', 'Cere o ofertă gratuită', 'Răspuns în 1 zi lucrătoare'],
   ['onprem' => 'ERP On-Premise pentru firme', 'software' => 'Program ERP complet', 'offline' => 'ERP care merge fără internet', 'ai' => 'ERP cu inteligență artificială'],
   ['AitsAI: ERP modular instalat pe serverul firmei tale. Datele rămân sub controlul tău.',
    'Autentificare, permisiuni, export, sincronizare, backup și AI – toate într-un pachet.',
    'Lucrezi online și offline. Fără taxe lunare pe utilizator. Cere acum o ofertă.',
    'Analiză gratuită, implementare pe serverul tău și suport dedicat. Răspundem în 24h.'],
   'erp', 'on-premise',
   ['gratuit', 'gratis', 'crack', 'curs', 'tutorial', 'job', 'joburi', 'angajare', 'salariu', 'licenta', 'ce este', 'definitie', 'pdf']],
 'en' => ['United Kingdom',
   ['onprem' => ['on premise erp', 'self hosted erp', 'on premise erp software', 'erp on own server', 'local erp software'],
    'software' => ['erp software', 'erp system for business', 'business management software', 'erp for small business', 'erp solution'],
    'offline' => ['offline erp', 'erp without internet', 'offline business software', 'offline erp software'],
    'ai' => ['ai erp', 'erp with ai', 'ai powered erp', 'erp artificial intelligence']],
   ['AitsAI – ERP for Companies', 'ERP Installed on Your Server', '18 Modules Included', 'Your Data Stays With You', 'Works Online and Offline', 'No Per-User Subscription', 'AI Integration Included', 'Automatic Database Backups', 'Request a Free Quote', 'Reply Within 1 Business Day'],
   ['onprem' => 'On-Premise ERP Software', 'software' => 'Complete ERP Software', 'offline' => 'ERP That Works Offline', 'ai' => 'AI-Powered ERP System'],
   ['AitsAI is a modular ERP installed on your own server. Your data stays under your control.',
    'Login, permissions, exports, database sync, backups and AI – all in one ERP package.',
    'Work online and offline. No monthly per-user fees. Request your quote today.',
    'Free analysis, installation on your server and dedicated support. We reply within 24h.'],
   'erp', 'on-premise',
   ['free', 'crack', 'course', 'tutorial', 'job', 'jobs', 'salary', 'career', 'what is', 'definition', 'pdf', 'open source']],
 'de' => ['Germany',
   ['onprem' => ['on premise erp', 'erp on premise software', 'erp eigener server', 'selbst gehostetes erp', 'lokale erp software'],
    'software' => ['erp software', 'erp system', 'erp für unternehmen', 'erp für kmu', 'unternehmenssoftware'],
    'offline' => ['offline erp', 'erp ohne internet', 'offline warenwirtschaft', 'erp offline software'],
    'ai' => ['ki erp', 'erp mit ki', 'erp künstliche intelligenz', 'ki gestütztes erp']],
   ['AitsAI – ERP für Firmen', 'ERP auf Ihrem eigenen Server', '18 Module inklusive', 'Ihre Daten bleiben bei Ihnen', 'Online und offline nutzbar', 'Kein Abo pro Benutzer', 'KI-Integration inklusive', 'Automatische Backups', 'Kostenloses Angebot anfordern', 'Antwort in 1 Werktag'],
   ['onprem' => 'On-Premise-ERP-Software', 'software' => 'Komplette ERP-Software', 'offline' => 'ERP, das offline funktioniert', 'ai' => 'ERP mit KI-Unterstützung'],
   ['AitsAI ist ein modulares ERP auf Ihrem eigenen Server. Ihre Daten bleiben bei Ihnen.',
    'Login, Rechte, Export, Datenbank-Sync, Backups und KI – alles in einem ERP-Paket.',
    'Online und offline arbeiten. Keine monatlichen Gebühren pro Benutzer. Jetzt anfragen.',
    'Kostenlose Analyse, Installation auf Ihrem Server und Support. Antwort in 24 Stunden.'],
   'erp', 'on-premise',
   ['kostenlos', 'gratis', 'crack', 'kurs', 'tutorial', 'job', 'jobs', 'gehalt', 'was ist', 'definition', 'pdf', 'open source']],
 'fr' => ['France',
   ['onprem' => ['erp on premise', 'erp sur site', 'logiciel erp sur serveur', 'erp auto hébergé', 'erp installé en local'],
    'software' => ['logiciel erp', 'erp pour entreprise', 'progiciel de gestion intégré', 'erp pme', 'logiciel de gestion entreprise'],
    'offline' => ['erp hors ligne', 'logiciel de gestion hors ligne', 'erp sans internet', 'erp offline'],
    'ai' => ['erp avec ia', 'erp intelligence artificielle', 'logiciel erp ia', 'erp ia']],
   ['AitsAI – ERP pour entreprises', 'ERP installé sur votre serveur', '18 modules inclus', 'Vos données restent chez vous', 'En ligne et hors ligne', 'Sans abonnement par usager', 'Intégration IA incluse', 'Sauvegardes automatiques', 'Demandez un devis gratuit', 'Réponse sous 1 jour ouvré'],
   ['onprem' => 'Logiciel ERP sur site', 'software' => 'Logiciel ERP complet', 'offline' => 'ERP qui marche hors ligne', 'ai' => 'ERP avec IA intégrée'],
   ['AitsAI est un ERP modulaire installé sur votre serveur. Vos données restent chez vous.',
    'Connexion, droits, export, synchronisation, sauvegardes et IA dans un seul pack ERP.',
    'Travaillez en ligne et hors ligne. Aucun frais mensuel par utilisateur. Devis rapide.',
    'Analyse gratuite, installation sur votre serveur et support dédié. Réponse sous 24 h.'],
   'erp', 'sur-site',
   ['gratuit', 'crack', 'cours', 'tutoriel', 'emploi', 'salaire', 'définition', 'c\'est quoi', 'pdf', 'open source']],
 'it' => ['Italy',
   ['onprem' => ['erp on premise', 'erp installato su server', 'gestionale on premise', 'erp self hosted', 'gestionale su server aziendale'],
    'software' => ['software erp', 'gestionale aziendale', 'erp per aziende', 'erp pmi', 'sistema erp'],
    'offline' => ['erp offline', 'gestionale offline', 'gestionale senza internet', 'software gestionale offline'],
    'ai' => ['erp con ai', 'gestionale con intelligenza artificiale', 'erp intelligenza artificiale', 'software erp ai']],
   ['AitsAI – ERP per aziende', 'ERP installato sul tuo server', '18 moduli inclusi', 'I tuoi dati restano a te', 'Funziona online e offline', 'Nessun canone per utente', 'Integrazione AI inclusa', 'Backup automatici', 'Richiedi un preventivo', 'Risposta in 1 giorno'],
   ['onprem' => 'Gestionale ERP on-premise', 'software' => 'Software ERP completo', 'offline' => 'ERP che funziona offline', 'ai' => 'Gestionale ERP con AI'],
   ['AitsAI è un ERP modulare installato sul tuo server. I tuoi dati restano sotto controllo.',
    'Accesso, permessi, export, sincronizzazione, backup e AI in un unico pacchetto ERP.',
    'Lavora online e offline. Nessun canone mensile per utente. Richiedi subito un\'offerta.',
    'Analisi gratuita, installazione sul tuo server e supporto dedicato. Risposta in 24 ore.'],
   'erp', 'on-premise',
   ['gratis', 'gratuito', 'crack', 'corso', 'tutorial', 'lavoro', 'offerte di lavoro', 'stipendio', 'cos\'è', 'definizione', 'pdf', 'open source']],
 'es' => ['Spain',
   ['onprem' => ['erp on premise', 'erp en servidor propio', 'software erp on premise', 'erp autoalojado', 'erp instalado en local'],
    'software' => ['software erp', 'erp para empresas', 'sistema erp', 'erp para pymes', 'software de gestión empresarial'],
    'offline' => ['erp offline', 'erp sin internet', 'software de gestión offline', 'programa de gestión sin conexión'],
    'ai' => ['erp con ia', 'erp inteligencia artificial', 'software erp con ia', 'erp ia']],
   ['AitsAI – ERP para empresas', 'ERP instalado en tu servidor', '18 módulos incluidos', 'Tus datos se quedan contigo', 'Funciona online y offline', 'Sin cuota por usuario', 'Integración de IA incluida', 'Backups automáticos', 'Pide tu presupuesto gratis', 'Respuesta en 1 día hábil'],
   ['onprem' => 'Software ERP on-premise', 'software' => 'Software ERP completo', 'offline' => 'ERP que funciona sin internet', 'ai' => 'ERP con IA integrada'],
   ['AitsAI es un ERP modular instalado en tu propio servidor. Tus datos, bajo tu control.',
    'Acceso, permisos, exportación, sincronización, backups e IA en un solo paquete ERP.',
    'Trabaja online y offline. Sin cuotas mensuales por usuario. Pide tu presupuesto hoy.',
    'Análisis gratuito, instalación en tu servidor y soporte dedicado. Respuesta en 24 h.'],
   'erp', 'on-premise',
   ['gratis', 'crack', 'curso', 'tutorial', 'empleo', 'trabajo', 'sueldo', 'qué es', 'definición', 'pdf', 'open source']],
 'el' => ['Greece',
   ['onprem' => ['erp on premise', 'erp σε δικό σας server', 'λογισμικό erp on premise', 'erp εγκατάσταση σε server'],
    'software' => ['λογισμικό erp', 'πρόγραμμα erp', 'erp για επιχειρήσεις', 'εμπορικό πρόγραμμα', 'σύστημα erp'],
    'offline' => ['erp offline', 'πρόγραμμα διαχείρισης offline', 'erp χωρίς internet'],
    'ai' => ['erp με ai', 'erp τεχνητή νοημοσύνη', 'λογισμικό erp ai']],
   ['AitsAI – ERP για επιχειρήσεις', 'ERP στον δικό σας server', '18 ενότητες στο πακέτο', 'Τα δεδομένα μένουν σε εσάς', 'Λειτουργεί online και offline', 'Χωρίς συνδρομή ανά χρήστη', 'Ενσωμάτωση AI στο πακέτο', 'Αυτόματα αντίγραφα ασφαλείας', 'Ζητήστε δωρεάν προσφορά', 'Απάντηση σε 1 εργάσιμη'],
   ['onprem' => 'Λογισμικό ERP on-premise', 'software' => 'Ολοκληρωμένο λογισμικό ERP', 'offline' => 'ERP που δουλεύει offline', 'ai' => 'ERP με τεχνητή νοημοσύνη'],
   ['Το AitsAI είναι αρθρωτό ERP στον δικό σας server. Τα δεδομένα σας μένουν υπό έλεγχο.',
    'Σύνδεση, δικαιώματα, εξαγωγές, συγχρονισμός, backup και AI σε ένα πακέτο ERP.',
    'Δουλέψτε online και offline. Χωρίς μηνιαία χρέωση ανά χρήστη. Ζητήστε προσφορά.',
    'Δωρεάν ανάλυση, εγκατάσταση στον server σας και υποστήριξη. Απάντηση σε 24 ώρες.'],
   'erp', 'on-premise',
   ['δωρεάν', 'crack', 'μάθημα', 'εργασία', 'θέσεις εργασίας', 'μισθός', 'τι είναι', 'ορισμός', 'pdf']],
 'bg' => ['Bulgaria',
   ['onprem' => ['erp on premise', 'erp на собствен сървър', 'on premise erp софтуер', 'erp инсталиран на сървър'],
    'software' => ['erp софтуер', 'erp система', 'erp за фирми', 'софтуер за управление на фирма', 'erp за малък бизнес'],
    'offline' => ['офлайн erp', 'erp без интернет', 'офлайн софтуер за управление'],
    'ai' => ['erp с ai', 'erp изкуствен интелект', 'ai erp софтуер']],
   ['AitsAI – ERP за фирми', 'ERP на вашия сървър', '18 модула в пакета', 'Данните остават при вас', 'Работи онлайн и офлайн', 'Без абонамент на потребител', 'AI интеграция в пакета', 'Автоматични резервни копия', 'Поискайте безплатна оферта', 'Отговор до 1 работен ден'],
   ['onprem' => 'On-premise ERP софтуер', 'software' => 'Пълен ERP софтуер', 'offline' => 'ERP, който работи офлайн', 'ai' => 'ERP с изкуствен интелект'],
   ['AitsAI е модулна ERP система на вашия сървър. Данните ви остават под ваш контрол.',
    'Вход, права, експорт, синхронизация, архиви и AI – всичко в един ERP пакет.',
    'Работете онлайн и офлайн. Без месечни такси на потребител. Поискайте оферта днес.',
    'Безплатен анализ, инсталация на вашия сървър и поддръжка. Отговор до 24 часа.'],
   'erp', 'on-premise',
   ['безплатно', 'crack', 'курс', 'работа', 'обяви за работа', 'заплата', 'какво е', 'определение', 'pdf']],
 'tr' => ['Turkey',
   ['onprem' => ['on premise erp', 'şirket içi erp', 'kendi sunucunuzda erp', 'on premise erp yazılımı', 'yerel erp yazılımı'],
    'software' => ['erp yazılımı', 'erp programı', 'şirketler için erp', 'kobi erp', 'işletme yönetim yazılımı'],
    'offline' => ['çevrimdışı erp', 'internetsiz erp', 'offline erp', 'offline işletme yazılımı'],
    'ai' => ['yapay zeka erp', 'yapay zekalı erp', 'ai erp yazılımı', 'erp yapay zeka']],
   ['AitsAI – Şirketler için ERP', 'ERP kendi sunucunuzda', '18 modül pakete dahil', 'Verileriniz sizde kalır', 'Çevrimiçi ve çevrimdışı', 'Kullanıcı başı abonelik yok', 'Yapay zekâ entegrasyonu', 'Otomatik veritabanı yedeği', 'Ücretsiz teklif isteyin', '1 iş gününde yanıt'],
   ['onprem' => 'Şirket içi ERP yazılımı', 'software' => 'Eksiksiz ERP yazılımı', 'offline' => 'İnternetsiz çalışan ERP', 'ai' => 'Yapay zekâ destekli ERP'],
   ['AitsAI, kendi sunucunuza kurulan modüler bir ERP\'dir. Verileriniz kontrolünüzde kalır.',
    'Giriş, yetkiler, dışa aktarma, senkronizasyon, yedekleme ve yapay zekâ tek pakette.',
    'Çevrimiçi ve çevrimdışı çalışın. Kullanıcı başı aylık ücret yok. Hemen teklif isteyin.',
    'Ücretsiz analiz, sunucunuza kurulum ve özel destek. 24 saat içinde yanıt veriyoruz.'],
   'erp', 'on-premise',
   ['ücretsiz', 'bedava', 'crack', 'kurs', 'eğitim', 'iş ilanı', 'maaş', 'nedir', 'tanım', 'pdf']],
];

// ── Validate Google's limits ─────────────────────────────
$errors = [];
foreach ($M as $lang => [$loc, $kw, $heads, $gHead, $descs, $p1, $p2, $neg]) {
    foreach (array_merge($heads, array_values($gHead)) as $h) {
        if (mb_strlen($h) > 30) { $errors[] = "$lang headline " . mb_strlen($h) . ": $h"; }
    }
    foreach ($descs as $d) {
        if (mb_strlen($d) > 90) { $errors[] = "$lang description " . mb_strlen($d) . ": $d"; }
    }
    foreach ([$p1, $p2] as $p) {
        if (mb_strlen($p) > 15) { $errors[] = "$lang path: $p"; }
    }
    if (count(array_unique(array_merge($heads, array_values($gHead)))) !== count($heads) + count($gHead)) {
        $errors[] = "$lang duplicate headlines";
    }
}
if ($errors) {
    fwrite(STDERR, "Limits exceeded:\n  " . implode("\n  ", $errors) . "\n");
    exit(1);
}

// ── Build rows ───────────────────────────────────────────
$cols = array_merge(
    ['Campaign', 'Campaign Type', 'Campaign Status', 'Budget', 'Budget type', 'Bid Strategy Type', 'Networks', 'Languages', 'Location', 'Ad Schedule',
     'Ad Group', 'Ad Group Status', 'Keyword', 'Criterion Type', 'Status', 'Ad type'],
    array_map(static fn ($i) => "Headline $i", range(1, 15)),
    array_map(static fn ($i) => "Description $i", range(1, 4)),
    ['Path 1', 'Path 2', 'Final URL']
);
$row = static function (array $v) use ($cols): array {
    return array_map(static fn ($c) => $v[$c] ?? '', $cols);
};

$rows = [];
$stats = ['campaigns' => 0, 'groups' => 0, 'keywords' => 0, 'negatives' => 0, 'ads' => 0];
foreach ($M as $lang => [$loc, $kw, $heads, $gHead, $descs, $p1, $p2, $neg]) {
    $campaign = 'AitsAI – Search – ' . strtoupper($lang) . ' – ' . $loc;
    $url      = "https://alinitservices.com/{$lang}";

    $rows[] = $row(['Campaign' => $campaign, 'Campaign Type' => 'Search', 'Campaign Status' => 'Paused',
        'Budget' => $dailyBudget, 'Budget type' => 'Daily', 'Bid Strategy Type' => 'Maximize clicks',
        'Networks' => 'Google search', 'Languages' => $lang, 'Location' => $loc, 'Ad Schedule' => $adSchedule]);
    $stats['campaigns']++;

    foreach ($neg as $n) {
        $rows[] = $row(['Campaign' => $campaign, 'Keyword' => $n, 'Criterion Type' => 'Negative Phrase']);
        $stats['negatives']++;
    }

    foreach ($groups as $g => $gName) {
        $adGroup = $gName;
        $rows[] = $row(['Campaign' => $campaign, 'Ad Group' => $adGroup, 'Ad Group Status' => 'Enabled']);
        $stats['groups']++;

        foreach ($kw[$g] as $k) {
            foreach (['Phrase', 'Exact'] as $type) {
                $rows[] = $row(['Campaign' => $campaign, 'Ad Group' => $adGroup, 'Keyword' => $k, 'Criterion Type' => $type, 'Status' => 'Enabled']);
                $stats['keywords']++;
            }
        }

        $ad = ['Campaign' => $campaign, 'Ad Group' => $adGroup, 'Ad type' => 'Responsive search ad', 'Status' => 'Enabled',
               'Path 1' => $p1, 'Path 2' => $p2, 'Final URL' => $url];
        foreach (array_merge([$gHead[$g]], $heads) as $i => $h) {
            $ad['Headline ' . ($i + 1)] = $h;
        }
        foreach ($descs as $i => $d) {
            $ad['Description ' . ($i + 1)] = $d;
        }
        $rows[] = $row($ad);
        $stats['ads']++;
    }
}

$fh = fopen($out, 'w');
fwrite($fh, "\xEF\xBB\xBF");
fputcsv($fh, $cols, ',', '"', '');
foreach ($rows as $r) {
    fputcsv($fh, $r, ',', '"', '');
}
fclose($fh);

echo "Written " . basename($out) . " — " . json_encode($stats) . ", daily budget per campaign: {$dailyBudget}\n";
