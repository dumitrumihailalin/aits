<?php

namespace App\Models;

use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\Model;

class VisitModel extends Model
{
    protected $table         = 'visits';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['ip_hash', 'page', 'referrer', 'user_agent'];
    protected $useTimestamps = false; // created_at is filled by MySQL (DEFAULT CURRENT_TIMESTAMP)

    /**
     * Records one page view. The IP is stored only as a salted SHA-256 hash (GDPR).
     */
    public function logRequest(IncomingRequest $request): void
    {
        $referrer = $request->getServer('HTTP_REFERER');
        $agent    = $request->getUserAgent()->getAgentString();

        $this->insert([
            'ip_hash'    => hash('sha256', self::salt() . $request->getIPAddress()),
            'page'       => mb_substr('/' . ltrim($request->getPath(), '/'), 0, 255),
            'referrer'   => $referrer ? mb_substr($referrer, 0, 500) : null,
            'user_agent' => $agent !== '' ? mb_substr($agent, 0, 500) : null,
        ]);
    }

    /** total / unici / azi / unici_azi */
    public function stats(): array
    {
        $row = $this->db->query(
            'SELECT COUNT(*)                                  AS total,
                    COUNT(DISTINCT ip_hash)                   AS unici,
                    COALESCE(SUM(created_at >= CURDATE()), 0) AS azi,
                    COUNT(DISTINCT CASE WHEN created_at >= CURDATE() THEN ip_hash END) AS unici_azi
             FROM visits'
        )->getRowArray();

        return array_map('intval', $row ?? ['total' => 0, 'unici' => 0, 'azi' => 0, 'unici_azi' => 0]);
    }

    public function topPages(int $limit = 10): array
    {
        return $this->db->table('visits')
            ->select('page, COUNT(*) AS vizite')
            ->groupBy('page')
            ->orderBy('vizite', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    /**
     * Where visitors came from (last $days days): referrer domain grouped into a
     * friendly source name. Internal navigation (own domain) is left out;
     * no referrer = "Direct".
     */
    public function sources(int $days = 30, int $limit = 10): array
    {
        $rows = $this->db->table('visits')
            ->select("SUBSTRING_INDEX(SUBSTRING_INDEX(referrer, '/', 3), '/', -1) AS host, COUNT(*) AS vizite, COUNT(DISTINCT ip_hash) AS unici", false)
            ->where('created_at >=', date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days')))
            ->groupBy('host')
            ->get()->getResultArray();

        $own    = self::hostOf(base_url());
        $result = [];
        foreach ($rows as $r) {
            $host = self::hostOf((string) $r['host']);
            if ($own !== '' && $host === $own) {
                continue;
            }
            $name = self::sourceName($host);
            $result[$name]['source'] = $name;
            $result[$name]['vizite'] = ($result[$name]['vizite'] ?? 0) + (int) $r['vizite'];
            $result[$name]['unici']  = ($result[$name]['unici'] ?? 0) + (int) $r['unici'];
        }

        usort($result, static fn ($a, $b) => $b['vizite'] <=> $a['vizite']);

        return array_slice(array_values($result), 0, $limit);
    }

    /** Latest external entries (visitor arrived from outside or directly). */
    public function recentEntries(int $limit = 15): array
    {
        $own  = self::hostOf(base_url());
        $rows = $this->select('ip_hash, page, referrer, user_agent, created_at')
            ->orderBy('id', 'DESC')
            ->findAll($limit * 5);

        $out = [];
        foreach ($rows as $r) {
            $host = self::hostOf((string) $r['referrer']);
            if ($own !== '' && $host === $own) {
                continue;
            }
            $r['source'] = self::sourceName($host);
            $out[]       = $r;
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * @param bool $markInternal return "Internal" for navigation inside this site
     */
    public static function sourceName(string $host, bool $markInternal = false): string
    {
        if ($host === '') {
            return 'Direct';
        }
        if ($markInternal && $host === self::hostOf(base_url())) {
            return 'Internal';
        }
        // Matched against whole domain labels (TLD excluded): "google" matches google.ro, www.google.com.
        $map = [
            'google' => 'Google', 'bing' => 'Bing', 'yahoo' => 'Yahoo', 'duckduckgo' => 'DuckDuckGo',
            'yandex' => 'Yandex', 'facebook' => 'Facebook', 'fb' => 'Facebook', 'instagram' => 'Instagram',
            'linkedin' => 'LinkedIn', 'lnkd' => 'LinkedIn', 't' => 'X / Twitter', 'twitter' => 'X / Twitter',
            'x' => 'X / Twitter', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'whatsapp' => 'WhatsApp',
            'chatgpt' => 'ChatGPT', 'openai' => 'ChatGPT',
        ];
        $labels = explode('.', $host);
        array_pop($labels);
        foreach ($labels as $label) {
            if (isset($map[$label])) {
                return $map[$label];
            }
        }

        return $host;
    }

    public static function hostOf(string $urlOrHost): string
    {
        if ($urlOrHost === '') {
            return '';
        }
        $host = str_contains($urlOrHost, '//') ? (string) parse_url($urlOrHost, PHP_URL_HOST) : $urlOrHost;

        return preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', strtolower($host));
    }

    /** Raw referrer hosts (as stored) that map to the given source name. */
    public function rawHostsForSource(string $source): array
    {
        $rows = $this->db->query("SELECT DISTINCT SUBSTRING_INDEX(SUBSTRING_INDEX(referrer, '/', 3), '/', -1) AS host FROM visits WHERE referrer IS NOT NULL AND referrer <> ''")->getResultArray();
        $out  = [];
        foreach ($rows as $r) {
            if (self::sourceName(self::hostOf((string) $r['host']), true) === $source) {
                $out[] = $r['host'];
            }
        }

        return $out;
    }

    private static function salt(): string
    {
        return (string) (env('visits.ipSalt') ?: env('encryption.key') ?: 'aits-visits');
    }
}
